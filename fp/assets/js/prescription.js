/* =============================================================================
   assets/js/prescription.js - Medication / prescription, backed by `products`
   -----------------------------------------------------------------------------
   THE BUG THIS FIXES
   ------------------
   "Drug & presentation" was a free-text box. A nurse typed a drug name, a price
   and a quantity, and none of it was a real drug: no prod_id, no tarification
   price, no stock check, and nothing reached `orders`. The row was collected by
   readRows('drug-body') into fp_consultation_rows as JSON when the consultation
   was completed - a note about a prescription, not a prescription. The pharmacy
   never saw it, the client was never charged, and stock never moved.

   WHAT IT USES INSTEAD - all of it already existed
   ------------------------------------------------
   api/billing.php is the module's one billing door and already knows drugs:
     GET  ?view=search&kind=med   searches `products` (description, full_desc)
                                  and returns prod_id, tarification price for
                                  THIS client's insurance, and stock.
     POST items:[{kind:'med', id:prod_id, quantity, posology, duration}]
                                  writes orders (type='med'), decrements
                                  products.qtty, writes the host's posologies
                                  row and an encounters row for RHIE, and logs
                                  to fp_billed_acts.
   Nothing new was needed on the server. The prescription table simply stopped
   inventing its own drugs and started using that door.

   Re-prescribing the same product on the same date UPDATES the existing order
   line (billing.php dedupes on client+item+type+date and adjusts stock by the
   difference), so pressing the button twice cannot double-bill or double-issue.

   WHY A BUTTON AND NOT AUTOSAVE
   ------------------------------
   Every other save in this module is silent because it records an observation.
   This one takes money from a client and stock from a shelf. A half-typed drug
   name must never bill anything, so it is confirmed deliberately - the same
   reasoning the Billing panel's "Confirm & bill" already follows.
   ============================================================================= */
(function () {
  'use strict';

  function $(id) { return document.getElementById(id); }
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function money(n) { return 'Frw ' + Number(n || 0).toLocaleString(); }

  /* Show the nurse WHERE her letters matched. With a tarification full of
     near-identical names ("Salbutamol 2mg" / "Salbutamol syrup" / "Salbutamol
     inhaler"), the matched fragment is what makes the list scannable. Split on
     the raw string, escape each piece, then join - escaping first would mean
     searching for "&" inside "&amp;". */
  function highlight(label, q) {
    var text = String(label == null ? '' : label);
    var needle = String(q || '').trim();
    if (needle.length < 2) return esc(text);
    var at = text.toLowerCase().indexOf(needle.toLowerCase());
    if (at < 0) return esc(text);
    return esc(text.slice(0, at)) +
           '<mark class="rx-hit">' + esc(text.slice(at, at + needle.length)) + '</mark>' +
           esc(text.slice(at + needle.length));
  }

  /* Stock, said in colour. A nurse scanning this list needs to know what she
     can dispense TODAY before she reads anything else - the price is secondary
     to whether the shelf has it. Unknown stock says nothing rather than
     guessing "available". */
  function stockBadge(stock) {
    if (stock === null || stock === undefined || stock === '') return '';
    var n = Number(stock);
    if (!isFinite(n)) return '';
    var tone = n <= 0 ? 'out' : (n <= 5 ? 'low' : 'ok');
    var text = n <= 0 ? 'out of stock'
             : (n <= 5 ? 'only ' + n + ' left' : n.toLocaleString() + ' in stock');
    return '<span class="rx-stock ' + tone + '">' + text + '</span>';
  }

  /* .repeater-table is `overflow: hidden` so its rounded corners clip its cell
     backgrounds - which also clips this dropdown at the row boundary. Opening
     the table's overflow only while a list is showing keeps the corners at rest
     and lets the list escape when it needs to. */
  function openBox(tr) {
    var box = tr.querySelector('.billing-search-results');
    if (box) box.classList.remove('hidden');
    var table = tr.closest('table');
    if (table) table.classList.add('rx-open');
  }

  function closeBox(tr) {
    var box = tr && tr.querySelector('.billing-search-results');
    if (box) box.classList.add('hidden');
    var table = tr && tr.closest('table');
    if (!table) return;
    var stillOpen = table.querySelector('.billing-search-results:not(.hidden)');
    if (!stillOpen) table.classList.remove('rx-open');
  }

  /* =============================================================================
     Dosing: propose the regimen, then compute what to dispense
     -----------------------------------------------------------------------------
     Frequency and Duration were free text next to a quantity the nurse worked out
     in her head. That is the arithmetic a dispensing error is made of: "1 x 3 /
     day for 5 days" is 15 tablets, and nothing on screen checked whether the 1 she
     typed in Qty agreed with the regimen she wrote beside it.

     So both fields now PROPOSE the standard regimens (a datalist, not a select -
     an unusual prescription must stay writable), the module reads what she wrote,
     and it shows the calculation in words underneath:

         read as 1 x 3 / day for 5 days = 15 tablets

     Showing the reading is the safety valve. A parser can misread; a parser whose
     reading is invisible misreads silently, and this one moves stock and money.
     When it cannot be sure it says so and proposes nothing at all - a blank
     proposal is safe, a confident wrong one is not.

     It NEVER overwrites a quantity the nurse typed herself. If her number and the
     regimen disagree, it says so and leaves her number alone: she may be splitting
     a pack, dispensing what is on the shelf, or continuing an existing supply.
     ============================================================================= */

  var FREQ_PROPOSALS = [
    '1 x 1 / day', '1 x 2 / day', '1 x 3 / day', '1 x 4 / day',
    '2 x 1 / day', '2 x 2 / day', '2 x 3 / day', '1/2 x 2 / day',
    'Every 6 hours', 'Every 8 hours', 'Every 12 hours',
    'Once a week', 'Single dose (STAT)', 'As needed (PRN)'
  ];
  var DURATION_PROPOSALS = [
    '3 days', '5 days', '7 days', '10 days', '14 days', '21 days',
    '1 month', '2 months', '3 months', 'Continuous'
  ];

  /* Reads "1 x 2 / day", "BD", "twice daily", "every 8 hours", "once a week",
     "STAT". Returns {units, perDay} or {units, totalDoses} for a one-off, or
     null when the text is not a regimen this can count (PRN above all: "as
     needed" has no quantity by definition). */
  function parseFrequency(raw) {
    var t = String(raw || '').toLowerCase().trim()
              .replace(/\u00bd/g, '1/2').replace(/\s+/g, ' ');
    if (!t) return null;
    if (/\bprn\b|as needed|as required|si besoin/.test(t)) return null;

    function amount(x) {
      if (/^1\/2$|^half$/.test(x)) return 0.5;
      if (/^1\/4$/.test(x)) return 0.25;
      var n = parseFloat(x);
      return isFinite(n) && n > 0 ? n : null;
    }

    /* "1 x 2 / day", "2x3", "1/2 x 2 per day" - the convention already in use. */
    var m = t.match(/^(\d+(?:\.\d+)?|1\/2|1\/4)\s*[x\u00d7*]\s*(\d+)\s*(?:\/|per|a)?\s*(?:day|d|jour|daily)?\s*$/);
    if (m) {
      var u = amount(m[1]), per = parseInt(m[2], 10);
      if (u && per > 0 && per <= 12) return { units: u, perDay: per };
    }

    /* "3 times a day", "3x daily" */
    m = t.match(/^(\d+)\s*(?:x|times?)\s*(?:a|per)?\s*(?:day|daily|d)$/);
    if (m) { var p2 = parseInt(m[1], 10); if (p2 > 0 && p2 <= 12) return { units: 1, perDay: p2 }; }

    /* "every 8 hours", "q8h", "8 hourly" */
    m = t.match(/^(?:every|q)\s*(\d+)\s*(?:h|hr|hrs|hours?|hourly)$/) ||
        t.match(/^(\d+)\s*hourly$/);
    if (m) {
      var h = parseInt(m[1], 10);
      if (h > 0 && h <= 24) return { units: 1, perDay: 24 / h };
    }

    /* Latin abbreviations and their words. */
    if (/^(od|qd|once (a )?(day|daily)|1\/day|daily)$/.test(t))        return { units: 1, perDay: 1 };
    if (/^(bd|bid|twice (a )?(day|daily))$/.test(t))                   return { units: 1, perDay: 2 };
    if (/^(tds|tid|three times (a )?(day|daily))$/.test(t))            return { units: 1, perDay: 3 };
    if (/^(qds|qid|four times (a )?(day|daily))$/.test(t))             return { units: 1, perDay: 4 };
    if (/^(once (a )?week|weekly|1 x 1 \/ week)$/.test(t))             return { units: 1, perDay: 1 / 7 };

    /* A single dose is not a rate - it is one event. */
    if (/\bstat\b|single dose|once only|one dose/.test(t))            return { units: 1, totalDoses: 1 };

    return null;
  }

  /** Reads "5 days", "2 weeks", "1 month", "7". Returns days, or null. */
  function parseDuration(raw) {
    var t = String(raw || '').toLowerCase().trim().replace(/\s+/g, ' ');
    if (!t) return null;
    /* "Continuous" / "long term" is a real answer, and it has no total. */
    if (/continuous|long ?term|ongoing|indefinite|chronic/.test(t)) return null;

    var m = t.match(/^(\d+(?:\.\d+)?)\s*(day|days|d|jour|jours|week|weeks|wk|semaine|semaines|month|months|mo|mois|year|years|an|ans)?$/);
    if (!m) return null;
    var n = parseFloat(m[1]);
    if (!isFinite(n) || n <= 0) return null;
    var unit = m[2] || 'day';
    if (/^(week|weeks|wk|semaine|semaines)$/.test(unit))   return n * 7;
    if (/^(month|months|mo|mois)$/.test(unit))             return n * 30;
    if (/^(year|years|an|ans)$/.test(unit))                return n * 365;
    return n;
  }

  /* The whole calculation for one row: what was read, and what it comes to. */
  function doseMath(tr) {
    return doseFrom(tr.querySelector('.rx-freq').value, tr.querySelector('.rx-duration').value);
  }

  /* The arithmetic with no DOM around it, so the billing panel can ask the same
     question of its own two boxes. ONE dosing brain, two screens: a second copy
     would drift, and the copy that drifted would be the one moving stock. */
  function doseFrom(freqText, durText) {
    freqText = String(freqText == null ? '' : freqText);
    durText  = String(durText  == null ? '' : durText);
    var freq = parseFrequency(freqText);
    if (!freq) return { ok: false, freqText: freqText, durText: durText };

    /* A single dose needs no duration. */
    if (freq.totalDoses) {
      return { ok: true, qty: Math.ceil(freq.units * freq.totalDoses),
               how: 'read as a single dose' };
    }
    var days = parseDuration(durText);
    if (!days) {
      /* "Continuous" is a real answer to the duration question - it just has no
         total. Saying "add a duration" to a nurse who did add one is worse than
         saying nothing. */
      var openEnded = /continuous|long ?term|ongoing|indefinite|chronic/i.test(durText);
      return { ok: false, freqText: freqText, durText: durText,
               haveFreq: true, openEnded: openEnded };
    }

    var exact = freq.units * freq.perDay * days;
    /* Round UP: a course must not be short by a dose, and stock moves in whole
       units even when a dose is half a tablet. */
    var qty = Math.max(1, Math.ceil(exact - 1e-9));
    var perDayText = freq.perDay === 1 / 7 ? 'once a week'
                   : (freq.units + ' \u00d7 ' + (Math.round(freq.perDay * 100) / 100) + ' / day');
    return {
      ok: true, qty: qty,
      how: 'read as ' + perDayText + ' for ' + (Math.round(days * 10) / 10) +
           (days === 1 ? ' day' : ' days'),
      rounded: qty !== exact
    };
  }

  /* Fill the quantity when it is still the module's to fill, and always show
     the reading. */
  function refreshDose(tr) {
    var qtyInput = tr.querySelector('.rx-qty');
    var note = tr.querySelector('.rx-calc');
    if (!qtyInput || !note) return;

    /* The dose form only - "Vial 150mg/ml" counts in vials, not in
       "vial 150mg/mls". First word of the UOM, which is how the tarification
       writes it ("Tablet, 100s", "Capsule, 100s", "Vial 150mg/ml"). */
    var uom = (tr.querySelector('.rx-uom').value || '')
                .split(',')[0].trim().split(/\s+/)[0].toLowerCase();
    function units(n) {
      var w = uom || 'unit';
      return n === 1 ? w : (/s$/.test(w) ? w : w + 's');
    }
    /* A quantity the shelf cannot meet is the one thing worth saying twice. */
    function shortfall(n) {
      var st = tr.dataset.stock;
      if (st === '' || st === undefined) return '';
      var have = Number(st);
      return (isFinite(have) && n > have) ? ' \u2014 only ' + have + ' in stock' : '';
    }
    var m = doseMath(tr);

    if (!m.ok) {
      tr.classList.remove('rx-qty-proposed', 'rx-qty-disagrees');
      /* A number this module put there is no longer supported by anything on
         the row - leaving it would let a stale proposal be billed. A number the
         nurse typed is hers and stays. */
      if (tr.dataset.qtyTouched !== '1') qtyInput.value = '';
      note.className = 'rx-calc';
      note.textContent = (m.freqText || '').trim() === ''
        ? ''
        : (m.openEnded ? 'Open-ended - enter the quantity to supply now.'
        : (m.haveFreq  ? 'Add a duration to work out the quantity.'
                       : 'Quantity not calculated from this - enter it yourself.'));
      refreshStockWarning(tr);
      return;
    }

    if (tr.dataset.qtyTouched !== '1') {
      qtyInput.value = String(m.qty);
      tr.classList.add('rx-qty-proposed');
      tr.classList.remove('rx-qty-disagrees');
      note.className = 'rx-calc proposed';
      note.textContent = m.how + ' = ' + m.qty + ' ' + units(m.qty) +
                         (m.rounded ? ' (rounded up)' : '') + shortfall(m.qty);
    } else {
      /* Her number stands. Say what the regimen comes to and let her decide -
         she may be splitting a pack or continuing an existing supply. */
      var typed = Number(qtyInput.value || 0);
      var agrees = typed === m.qty;
      tr.classList.remove('rx-qty-proposed');
      tr.classList.toggle('rx-qty-disagrees', !agrees);
      note.className = 'rx-calc' + (agrees ? ' proposed' : ' disagrees');
      note.textContent = (agrees
        ? m.how + ' = ' + m.qty + ' ' + units(m.qty)
        : m.how + ' = ' + m.qty + ' ' + units(m.qty) + ' - you entered ' + typed) +
        shortfall(typed);
    }
    refreshStockWarning(tr);
  }

  function ctxPatient() { return window.FP_CURRENT_PATIENT_ID || null; }
  function ctxDate() {
    var el = $('consult-date');
    return (el && el.value) || new Date().toISOString().slice(0, 10);
  }
  function live() { return !!window.FP_API && FP_API.mode !== 'static'; }

  /* ---- the row -------------------------------------------------------------
     Price and UOM are READ-ONLY and come from the product. A nurse typing a
     price is a billing error waiting to happen: the tarification already knows
     what this client's insurance pays. */
  function rowHtml(idx) {
    return '' +
      '<td>' + idx + '</td>' +
      '<td>' +
        '<div class="billing-search-wrap rx-search">' +
          '<input type="text" class="rx-drug" autocomplete="off" placeholder="Search medications...">' +
          '<div class="billing-search-results hidden"></div>' +
        '</div>' +
      '</td>' +
      '<td><input type="text" class="rx-freq" list="rx-freq-list" placeholder="e.g. 1 x 2 / day"></td>' +
      '<td><input type="text" class="rx-duration" list="rx-duration-list" placeholder="e.g. 5 days"></td>' +
      '<td><select class="rx-form"><option>Tablet</option><option>Capsule</option><option>Injection</option><option>Cream</option><option>Syrup</option><option>Other</option></select></td>' +
      '<td><input type="text" class="rx-price" readonly tabindex="-1" placeholder="-"></td>' +
      '<td><input type="number" class="rx-qty" min="1" step="1" value="1">' +
          '<small class="rx-calc"></small></td>' +
      '<td><input type="text" class="rx-uom" readonly tabindex="-1" placeholder="-"></td>' +
      '<td><input type="text" class="rx-comment" placeholder="Comment"></td>' +
      '<td><button class="rm-btn" type="button" title="Remove">&#10005;</button></td>';
  }

  /* A row only counts as a prescription once a real product is bound to it. */
  function bindProduct(tr, p) {
    tr.dataset.prodId = String(p.id);
    tr.dataset.price  = String(p.price || 0);
    tr.dataset.stock  = (p.stock == null ? '' : String(p.stock));
    tr.querySelector('.rx-drug').value  = p.label + (p.detail ? ' - ' + p.detail : '');
    tr.querySelector('.rx-price').value = p.price != null ? Number(p.price).toLocaleString() : '';
    tr.querySelector('.rx-uom').value   = p.detail || '';
    tr.classList.add('rx-bound');
    /* Picking a product answers the "not matched to a product" error, so the
       mark goes now rather than surviving until the next save attempt. */
    tr.classList.remove('rx-unbound', 'rx-missing');
    /* The product supplies the unit word the calculation counts in. */
    refreshDose(tr);
    setStatus('');
  }

  /* Editing the name after picking a product unbinds it: the text and the
     prod_id must never disagree, or the nurse bills a drug she did not choose. */
  function unbindProduct(tr) {
    if (!tr.dataset.prodId) return;
    delete tr.dataset.prodId;
    delete tr.dataset.price;
    delete tr.dataset.stock;
    tr.querySelector('.rx-price').value = '';
    tr.querySelector('.rx-uom').value = '';
    tr.classList.remove('rx-bound');
    tr.classList.add('rx-unbound');
    refreshStockWarning(tr);
  }

  function refreshStockWarning(tr) {
    var stock = tr.dataset.stock === '' || tr.dataset.stock == null ? null : Number(tr.dataset.stock);
    var qty = Number(tr.querySelector('.rx-qty').value || 0);
    var short = stock !== null && qty > stock;
    tr.classList.toggle('rx-short', short);
    var drug = tr.querySelector('.rx-drug');
    drug.title = short ? 'Only ' + stock + ' in stock' : '';
  }

  function wireRow(tr) {
    var drug = tr.querySelector('.rx-drug');
    var box  = tr.querySelector('.billing-search-results');
    var qty  = tr.querySelector('.rx-qty');
    if (!drug || !box) return;
    tr.classList.add('rx-unbound');

    var timer = null;
    drug.addEventListener('input', function () {
      unbindProduct(tr);
      window.clearTimeout(timer);
      timer = window.setTimeout(function () { search(tr, drug.value); }, 250);
    });
    drug.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeBox(tr);
    });
    box.addEventListener('mousedown', function (e) {
      /* mousedown, not click: blur would hide the list before click lands. */
      var btn = e.target.closest('button[data-idx]');
      if (!btn) return;
      e.preventDefault();
      var items = [];
      try { items = JSON.parse(box.dataset.items || '[]'); } catch (err) { items = []; }
      var p = items[+btn.getAttribute('data-idx')];
      if (p) bindProduct(tr, p);
      closeBox(tr);
    });
    drug.addEventListener('blur', function () {
      window.setTimeout(function () { closeBox(tr); }, 120);
    });
    /* Typing in Qty makes it hers: from then on the calculation reports rather
       than writes. Clearing the box hands it back to the calculation. */
    qty.addEventListener('input', function () {
      tr.dataset.qtyTouched = qty.value.trim() === '' ? '0' : '1';
      refreshDose(tr);
    });
    ['rx-freq', 'rx-duration'].forEach(function (cls) {
      var el = tr.querySelector('.' + cls);
      if (!el) return;
      el.addEventListener('input', function () { refreshDose(tr); });
      el.addEventListener('change', function () { refreshDose(tr); });
    });
  }

  function search(tr, q) {
    var box = tr.querySelector('.billing-search-results');
    q = String(q || '').trim();
    if (!live() || !ctxPatient()) {
      box.innerHTML = '<div class="empty">Select a client first - prices depend on her insurance.</div>';
      openBox(tr);
      return;
    }
    if (q.length < 2) { closeBox(tr); box.innerHTML = ''; return; }

    /* Say something immediately. A silent gap between the keystroke and the
       reply reads as a dead field, which is exactly how the free-text version
       used to feel. */
    box.innerHTML = '<div class="empty rx-searching">Searching the tarification for "' + esc(q) + '"...</div>';
    openBox(tr);

    FP_API.searchBillableItems(ctxPatient(), q, 'med')
      .then(function (res) {
        var items = (res && res.items) || [];
        if (!items.length) {
          box.innerHTML = '<div class="empty">No medication matches "' + esc(q) + '".' +
            '<small>Names come from the Medisoft tarification (products) - try a shorter fragment.</small></div>';
        } else {
          box.innerHTML = items.map(function (p, i) {
            var n = (p.stock === null || p.stock === undefined) ? null : Number(p.stock);
            var out = n !== null && n <= 0;
            var low = n !== null && n > 0 && n <= 5;
            var cls = 'rx-opt' + (out ? ' rx-out' : (low ? ' rx-low' : ''));
            return '<button type="button" class="' + cls + '" data-idx="' + i + '">' +
              '<span class="rx-opt-main">' +
                '<span class="rx-opt-name">' + highlight(p.label, q) + '</span>' +
                '<small>' + esc(p.detail || 'medication') + stockBadge(p.stock) + '</small>' +
              '</span>' +
              '<b>' + money(p.price) + '</b></button>';
          }).join('');
          box.dataset.items = JSON.stringify(items);
        }
        openBox(tr);
      })
      .catch(function (err) {
        box.innerHTML = '<div class="empty">' + esc((err && err.message) || 'Search failed') + '</div>';
        openBox(tr);
      });
  }

  /* ---- rows the nurse has actually filled in -------------------------------- */
  function rows() {
    return [].slice.call(document.querySelectorAll('#drug-body tr:not(.no-data)'));
  }
  function rowIsEmpty(tr) {
    var drug = tr.querySelector('.rx-drug');
    return !tr.dataset.prodId && (!drug || drug.value.trim() === '');
  }

  function setStatus(text, tone) {
    var el = $('rx-status');
    if (!el) return;
    el.textContent = text || '';
    el.className = 'obs-save-status' + (tone ? ' ' + tone : '');
  }

  /* ---- prescribe ----------------------------------------------------------- */
  function prescribe() {
    if (!live()) { setStatus('The demo copy has no pharmacy behind it.', 'warn'); return; }
    var pid = ctxPatient();
    if (!pid) { setStatus('Select a client before prescribing.', 'warn'); return; }

    var all = rows().filter(function (tr) { return !rowIsEmpty(tr); });
    if (!all.length) { setStatus('Add a medication first.', 'warn'); return; }

    /* A typed name that was never matched to a product is the whole bug this
       section was built to fix - refuse it by name rather than billing nothing. */
    var unbound = all.filter(function (tr) { return !tr.dataset.prodId; });
    if (unbound.length) {
      unbound.forEach(function (tr) { tr.classList.add('rx-missing'); });
      unbound[0].querySelector('.rx-drug').focus();
      setStatus(unbound.length === 1
        ? 'Pick "' + (unbound[0].querySelector('.rx-drug').value.trim() || 'the drug') +
          '" from the list so it matches a real product - typed names cannot be dispensed.'
        : unbound.length + ' rows are not matched to a product yet - pick each from the list.', 'bad');
      return;
    }
    all.forEach(function (tr) { tr.classList.remove('rx-missing'); });

    /* A blank quantity used to fall through as 1. For a drug that is a
       dispensing error, so it is refused by name like an unmatched product. */
    var noQty = all.filter(function (tr) {
      return !(Number(tr.querySelector('.rx-qty').value) > 0);
    });
    if (noQty.length) {
      noQty.forEach(function (tr) { tr.classList.add('rx-missing'); });
      noQty[0].querySelector('.rx-qty').focus();
      setStatus('Enter a quantity for ' +
        (noQty[0].querySelector('.rx-drug').value.trim() || 'each medication') +
        ' - the regimen written beside it does not give one.', 'bad');
      return;
    }

    var items = all.map(function (tr) {
      return {
        kind: 'med',
        id: Number(tr.dataset.prodId),
        quantity: Math.max(1, Number(tr.querySelector('.rx-qty').value || 1)),
        posology: tr.querySelector('.rx-freq').value.trim(),
        duration: tr.querySelector('.rx-duration').value.trim(),
        source: 'manual'
      };
    });

    var btn = $('rx-save-btn');
    if (btn) btn.disabled = true;
    setStatus('Prescribing...');

    FP_API.confirmBilling({ patient_id: pid, date: ctxDate(), items: items })
      .then(function (res) {
        var lines = (res && res.results) || [];
        var n = lines.length || items.length;
        setStatus(n + ' medication' + (n === 1 ? '' : 's') +
                  ' on her Medisoft prescription and invoice for ' + ctxDate() + '.', 'ok');
        return loadOnFile();
      })
      .catch(function (err) {
        setStatus('NOT prescribed: ' + ((err && err.message) || 'the server rejected it') +
                  ' - nothing was billed and no stock moved.', 'bad');
      })
      .then(function () { if (btn) btn.disabled = false; });
  }

  /* ---- what is already prescribed today ------------------------------------ */
  function renderOnFile(lines, state) {
    var host = $('rx-onfile');
    if (!host) return;
    if (!live()) { host.innerHTML = ''; return; }
    if (!ctxPatient()) {
      host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty">Select a client first.</div>';
      return;
    }
    if (state === 'loading') {
      host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Reading...</div>';
      return;
    }
    if (state === 'failed') {
      host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty bad">Could not read today\'s prescription. Nothing has been lost.</div>';
      return;
    }
    if (!lines || !lines.length) {
      host.innerHTML = '<div class="pof-head">On file <span class="pof-when">' + esc(fpRecDate(ctxDate())) + '</span></div>' +
        '<div class="pof-empty">Nothing prescribed for this visit yet.</div>';
      return;
    }
    var total = lines.reduce(function (s, l) { return s + l.quantity * l.unitPrice; }, 0);
    host.innerHTML =
      '<div class="pof-head">On file <span class="pof-when">' + esc(fpRecDate(ctxDate())) + '</span>' +
      '<span class="pof-ok">billed</span><span class="pof-count">' + lines.length +
      ' medication' + (lines.length === 1 ? '' : 's') + '</span></div>' +
      '<div class="pof-cols" style="grid-template-columns:minmax(0,340px);">' +
        '<div class="pof-col">' +
          lines.map(function (l) {
            var sub = [l.quantity > 1 ? '× ' + l.quantity : '', l.posology, l.duration]
                        .filter(Boolean).join(' · ');
            return '<div class="pof-row pof-row-long"><span>' + esc(l.label) + '</span><b>' +
                   (sub ? esc(sub) + ' &mdash; ' : '') + money(l.quantity * l.unitPrice) + '</b></div>';
          }).join('') +
          '<div class="pof-row"><span>Total</span><b>' + money(total) + '</b></div>' +
        '</div>' +
      '</div>';
  }

  function loadOnFile() {
    if (!live()) { renderOnFile(null); return Promise.resolve(); }
    var pid = ctxPatient();
    if (!pid) { renderOnFile(null); return Promise.resolve(); }
    renderOnFile(null, 'loading');
    return Promise.resolve()
      .then(function () {
        return FP_API.getBillingSuggestions({ patient_id: pid, date: ctxDate() });
      })
      .then(function (res) {
        var billed = (res && res.billedToday) || [];
        renderOnFile(billed.filter(function (l) { return l.kind === 'med'; }));
      })
      .catch(function () { renderOnFile(null, 'failed'); });
  }

  /* One datalist for the table, not one per row: the proposals are the same
     everywhere and duplicate ids would be the audit finding of the week. */
  function ensureProposalLists() {
    if ($('rx-freq-list')) return;
    var host = document.createElement('div');
    host.className = 'hidden';
    host.innerHTML =
      '<datalist id="rx-freq-list">' +
        FREQ_PROPOSALS.map(function (o) { return '<option value="' + esc(o) + '">'; }).join('') +
      '</datalist>' +
      '<datalist id="rx-duration-list">' +
        DURATION_PROPOSALS.map(function (o) { return '<option value="' + esc(o) + '">'; }).join('') +
      '</datalist>';
    document.body.appendChild(host);
  }

  function wire() {
    ensureProposalLists();
    var btn = $('rx-save-btn');
    if (btn && !btn.dataset.rxBound) {
      btn.dataset.rxBound = '1';
      btn.addEventListener('click', prescribe);
    }
    var cd = $('consult-date');
    if (cd && !cd.dataset.rxBound) {
      cd.dataset.rxBound = '1';
      /* The invoice is per date, so the card follows it. */
      cd.addEventListener('change', function () { loadOnFile(); });
    }
    /* Rows already on the page (a restored draft) still need their search. */
    rows().forEach(function (tr) {
      if (tr.dataset.rxWired) return;
      tr.dataset.rxWired = '1';
      wireRow(tr);
    });
    loadOnFile();
  }


  /* ===========================================================================
     Consumables - the same fault, the same door
     ---------------------------------------------------------------------------
     "Item code" was a free-text box, exactly as "Drug & presentation" was: no
     `consommables.id`, no price, no stock check, and nothing reaching `orders`.
     The row went into fp_consultation_rows as JSON at completion and the store
     never knew a swab had left the shelf.

     api/billing.php already bills consumables - kind 'consumable', which writes
     the order line and decrements consommables.qtty, the same movement the host
     makes itself. So this binds to that, exactly as the prescription does.

     Two things the real table decided (db/check-consumables.php):
       * `code` is populated on every row (UNSPSC-style, "42152508ICB001"), and
         the form's column is literally "Item code" - so it is shown under the
         name and billing.php now searches it as well.
       * `full_desc` holds the placeholder "no comment" on all 36 rows, so the
         UOM box is NOT filled from it. A field populated from a placeholder is
         worse than an empty one; UOM stays the nurse's own note.
     =========================================================================== */

  function consRowHtml(idx) {
    return '' +
      '<td>' + idx + '</td>' +
      '<td>' +
        '<div class="billing-search-wrap rx-search">' +
          '<input type="text" class="cons-item" autocomplete="off" placeholder="Search consumables or code...">' +
          '<div class="billing-search-results hidden"></div>' +
        '</div>' +
        '<small class="cons-meta"></small>' +
      '</td>' +
      /* Date, UOM and Comment removed 2026-09-11 at the centre's request - see
         the comment beside the <th>s in index.html. Kept here, commented, so
         the column and its cell come back together:
           '<td><input type="date" class="cons-date"></td>' +
           '<td><input type="text" class="cons-uom" placeholder="e.g. box, piece"></td>' +
           '<td><input type="text" class="cons-comment" placeholder="Comment"></td>' +
         Everything below still checks whether .cons-date exists rather than
         assuming it does, so restoring the column needs no other change. */
      '<td><input type="number" class="cons-qty" min="1" step="1" value="1"></td>' +
      '<td><button class="rm-btn" type="button" title="Remove">&#10005;</button></td>';
  }

  function consBind(tr, c) {
    tr.dataset.consId = String(c.id);
    tr.dataset.price  = String(c.price || 0);
    tr.dataset.stock  = (c.stock == null ? '' : String(c.stock));
    tr.querySelector('.cons-item').value = c.label;
    tr.classList.add('rx-bound');
    tr.classList.remove('rx-unbound', 'rx-missing');
    consMeta(tr, c);
    consStock(tr);
    setConsStatus('');
  }

  /* The code, the price and the stock, under the name. The table has no price
     column and adding one would break its shape - but a nurse about to bill
     something is entitled to see what it costs. */
  function consMeta(tr, c) {
    var el = tr.querySelector('.cons-meta');
    if (!el) return;
    if (!c) { el.textContent = ''; el.className = 'cons-meta'; return; }
    var bits = [];
    if (c.code) bits.push('<span class="cons-code">' + esc(c.code) + '</span>');
    bits.push(money(c.price) + ' each');
    el.innerHTML = bits.join(' · ');
    el.className = 'cons-meta bound';
  }

  function consUnbind(tr) {
    if (!tr.dataset.consId) return;
    delete tr.dataset.consId;
    delete tr.dataset.price;
    delete tr.dataset.stock;
    tr.classList.remove('rx-bound');
    tr.classList.add('rx-unbound');
    consMeta(tr, null);
    consStock(tr);
  }

  function consStock(tr) {
    var stock = tr.dataset.stock === '' || tr.dataset.stock == null ? null : Number(tr.dataset.stock);
    var qty = Number(tr.querySelector('.cons-qty').value || 0);
    var short = stock !== null && qty > stock;
    tr.classList.toggle('rx-short', short);
    tr.querySelector('.cons-item').title = short ? 'Only ' + stock + ' in stock' : '';
  }

  function consSearch(tr, q) {
    var box = tr.querySelector('.billing-search-results');
    q = String(q || '').trim();
    if (!live() || !ctxPatient()) {
      box.innerHTML = '<div class="empty">Select a client first - prices depend on her insurance.</div>';
      openBox(tr);
      return;
    }
    if (q.length < 2) { closeBox(tr); box.innerHTML = ''; return; }

    box.innerHTML = '<div class="empty rx-searching">Searching consumables for "' + esc(q) + '"...</div>';
    openBox(tr);

    FP_API.searchBillableItems(ctxPatient(), q, 'consumable')
      .then(function (res) {
        var items = (res && res.items) || [];
        if (!items.length) {
          box.innerHTML = '<div class="empty">No consumable matches "' + esc(q) + '".' +
            '<small>Names and codes come from the Medisoft tarification (consommables).</small></div>';
        } else {
          box.innerHTML = items.map(function (c, i) {
            var n = (c.stock === null || c.stock === undefined) ? null : Number(c.stock);
            var out = n !== null && n <= 0;
            var low = n !== null && n > 0 && n <= 5;
            return '<button type="button" class="rx-opt' + (out ? ' rx-out' : (low ? ' rx-low' : '')) +
              '" data-idx="' + i + '">' +
              '<span class="rx-opt-main">' +
                '<span class="rx-opt-name">' + highlight(c.label, q) + '</span>' +
                '<small>' + (c.code ? '<span class="cons-code">' + highlight(c.code, q) + '</span>' : '') +
                stockBadge(c.stock) + '</small>' +
              '</span>' +
              '<b>' + money(c.price) + '</b></button>';
          }).join('');
          box.dataset.items = JSON.stringify(items);
        }
        openBox(tr);
      })
      .catch(function (err) {
        box.innerHTML = '<div class="empty">' + esc((err && err.message) || 'Search failed') + '</div>';
        openBox(tr);
      });
  }

  function consWireRow(tr) {
    var item = tr.querySelector('.cons-item');
    var box  = tr.querySelector('.billing-search-results');
    var qty  = tr.querySelector('.cons-qty');
    var date = tr.querySelector('.cons-date');
    if (!item || !box) return;
    tr.classList.add('rx-unbound');
    /* Only when the Date column is present: an item is used on the day of the
       visit unless she says otherwise. */
    if (date && !date.value) date.value = ctxDate();

    var timer = null;
    item.addEventListener('input', function () {
      consUnbind(tr);
      window.clearTimeout(timer);
      timer = window.setTimeout(function () { consSearch(tr, item.value); }, 250);
    });
    item.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeBox(tr); });
    box.addEventListener('mousedown', function (e) {
      var btn = e.target.closest('button[data-idx]');
      if (!btn) return;
      e.preventDefault();
      var items = [];
      try { items = JSON.parse(box.dataset.items || '[]'); } catch (err) { items = []; }
      var c = items[+btn.getAttribute('data-idx')];
      if (c) consBind(tr, c);
      closeBox(tr);
    });
    item.addEventListener('blur', function () {
      window.setTimeout(function () { closeBox(tr); }, 120);
    });
    qty.addEventListener('input', function () { consStock(tr); });
  }

  function consRows() {
    return [].slice.call(document.querySelectorAll('#consumable-body tr:not(.no-data)'));
  }

  function setConsStatus(text, tone) {
    var el = $('cons-status');
    if (!el) return;
    el.textContent = text || '';
    el.className = 'obs-save-status' + (tone ? ' ' + tone : '');
  }

  function issueConsumables() {
    if (!live()) { setConsStatus('The demo copy has no store behind it.', 'warn'); return; }
    var pid = ctxPatient();
    if (!pid) { setConsStatus('Select a client before issuing.', 'warn'); return; }

    var all = consRows().filter(function (tr) {
      return tr.dataset.consId || tr.querySelector('.cons-item').value.trim() !== '';
    });
    if (!all.length) { setConsStatus('Add a consumable first.', 'warn'); return; }

    var unbound = all.filter(function (tr) { return !tr.dataset.consId; });
    if (unbound.length) {
      unbound.forEach(function (tr) { tr.classList.add('rx-missing'); });
      unbound[0].querySelector('.cons-item').focus();
      setConsStatus(unbound.length === 1
        ? 'Pick "' + (unbound[0].querySelector('.cons-item').value.trim() || 'the item') +
          '" from the list so it matches a real consumable - typed names cannot leave the store.'
        : unbound.length + ' rows are not matched to a consumable yet - pick each from the list.', 'bad');
      return;
    }
    all.forEach(function (tr) { tr.classList.remove('rx-missing'); });

    var noQty = all.filter(function (tr) { return !(Number(tr.querySelector('.cons-qty').value) > 0); });
    if (noQty.length) {
      noQty.forEach(function (tr) { tr.classList.add('rx-missing'); });
      noQty[0].querySelector('.cons-qty').focus();
      setConsStatus('Enter a quantity for ' +
        (noQty[0].querySelector('.cons-item').value.trim() || 'each consumable') + '.', 'bad');
      return;
    }

    /* An invoice in Medisoft belongs to a day, and billing.php dedupes per
       (item, date). With the Date column removed everything files under the
       consultation date - which is what every row held anyway. If the column
       comes back, each row's own date is honoured again and one call is made
       per date; the grouping below does not care either way. */
    var byDate = {};
    all.forEach(function (tr) {
      var cell = tr.querySelector('.cons-date');
      var d = (cell && cell.value) || ctxDate();
      (byDate[d] = byDate[d] || []).push({
        kind: 'consumable',
        id: Number(tr.dataset.consId),
        quantity: Math.max(1, Number(tr.querySelector('.cons-qty').value || 1)),
        source: 'manual'
      });
    });

    var btn = $('cons-save-btn');
    if (btn) btn.disabled = true;
    setConsStatus('Issuing...');

    var dates = Object.keys(byDate);
    Promise.all(dates.map(function (d) {
      return FP_API.confirmBilling({ patient_id: pid, date: d, items: byDate[d] });
    }))
      .then(function () {
        var n = all.length;
        setConsStatus(n + ' consumable' + (n === 1 ? '' : 's') + ' issued and billed' +
          (dates.length > 1 ? ' across ' + dates.length + ' dates.' : ' for ' + dates[0] + '.'), 'ok');
        return consLoadOnFile();
      })
      .catch(function (err) {
        setConsStatus('NOT issued: ' + ((err && err.message) || 'the server rejected it') +
          ' - nothing was billed and no stock moved.', 'bad');
      })
      .then(function () { if (btn) btn.disabled = false; });
  }

  function consRenderOnFile(lines, state) {
    var host = $('cons-onfile');
    if (!host) return;
    if (!live()) { host.innerHTML = ''; return; }
    if (!ctxPatient()) {
      host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Select a client first.</div>';
      return;
    }
    if (state === 'loading') {
      host.innerHTML = '<div class="pof-head">On file</div><div class="pof-empty">Reading...</div>';
      return;
    }
    if (state === 'failed') {
      host.innerHTML = '<div class="pof-head">On file</div>' +
        '<div class="pof-empty bad">Could not read today’s consumables. Nothing has been lost.</div>';
      return;
    }
    if (!lines || !lines.length) {
      host.innerHTML = '<div class="pof-head">On file <span class="pof-when">' + esc(fpRecDate(ctxDate())) + '</span></div>' +
        '<div class="pof-empty">Nothing issued for this visit yet.</div>';
      return;
    }
    var total = lines.reduce(function (s, l) { return s + l.quantity * l.unitPrice; }, 0);
    host.innerHTML =
      '<div class="pof-head">On file <span class="pof-when">' + esc(fpRecDate(ctxDate())) + '</span>' +
      '<span class="pof-ok">billed</span><span class="pof-count">' + lines.length +
      ' item' + (lines.length === 1 ? '' : 's') + '</span></div>' +
      '<div class="pof-cols" style="grid-template-columns:minmax(0,340px);"><div class="pof-col">' +
        lines.map(function (l) {
          return '<div class="pof-row pof-row-long"><span>' + esc(l.label) + '</span><b>' +
                 (l.quantity > 1 ? '× ' + l.quantity + ' — ' : '') +
                 money(l.quantity * l.unitPrice) + '</b></div>';
        }).join('') +
        '<div class="pof-row"><span>Total</span><b>' + money(total) + '</b></div>' +
      '</div></div>';
  }

  function consLoadOnFile() {
    if (!live()) { consRenderOnFile(null); return Promise.resolve(); }
    var pid = ctxPatient();
    if (!pid) { consRenderOnFile(null); return Promise.resolve(); }
    consRenderOnFile(null, 'loading');
    return Promise.resolve()
      .then(function () { return FP_API.getBillingSuggestions({ patient_id: pid, date: ctxDate() }); })
      .then(function (res) {
        var billed = (res && res.billedToday) || [];
        consRenderOnFile(billed.filter(function (l) { return l.kind === 'consumable'; }));
      })
      .catch(function () { consRenderOnFile(null, 'failed'); });
  }

  function consWire() {
    var btn = $('cons-save-btn');
    if (btn && !btn.dataset.consBound) {
      btn.dataset.consBound = '1';
      btn.addEventListener('click', issueConsumables);
    }
    var cd = $('consult-date');
    if (cd && !cd.dataset.consBound) {
      cd.dataset.consBound = '1';
      cd.addEventListener('change', function () { consLoadOnFile(); });
    }
    consRows().forEach(function (tr) {
      if (tr.dataset.consWired) return;
      tr.dataset.consWired = '1';
      consWireRow(tr);
    });
    consLoadOnFile();
  }

  window.FP_CONS = {
    rowHtml: consRowHtml,
    wireRow: function (tr) { tr.dataset.consWired = '1'; consWireRow(tr); },
    loadOnFile: consLoadOnFile,
    issue: issueConsumables,
    wire: consWire
  };

  window.FP_RX = {
    /* Shared with billing.js - see doseFrom(). */
    doseFrom: doseFrom,
    highlight: highlight,
    stockBadge: stockBadge,
    freqProposals: function () { return FREQ_PROPOSALS.slice(); },
    durationProposals: function () { return DURATION_PROPOSALS.slice(); },
    ensureProposalLists: ensureProposalLists,
    rowHtml: rowHtml,
    wireRow: function (tr) { tr.dataset.rxWired = '1'; wireRow(tr); },
    loadOnFile: loadOnFile,
    prescribe: prescribe,
    wire: wire
  };
})();
