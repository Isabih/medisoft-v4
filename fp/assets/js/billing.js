/* =============================================================================
   billing.js - "Billable items" panel (inside "Method decision and plan")
   -----------------------------------------------------------------------------
   Proposes the Medisoft medical ACTS, CONSUMABLES and MEDICATIONS that follow from the
   method decision (rules in fp_method_acts, served by api/billing.php),
   priced for the client's insurance (acts) or at the flat tarification price
   (consumables), lets the nurse tick / untick, change quantities, add ANY
   other act or consumable, and confirm them in bulk. Confirming writes the
   lines to the host `orders` table - the same table the Medisoft
   consultation screen bills through - so the cashier, the lab and the
   insurance invoices see them like any other line. Consumables also
   decrement the host stock, as the host screen does.

   Nothing is billed automatically: only the explicit "Confirm & bill"
   button writes. Completing the consultation later attaches the lines
   billed today to that consultation (fp_billed_acts.consultation_id).

   Demo / standalone copy (FP_API.mode === 'static'): the tarification and
   insurance live in Medisoft, so the panel shows an explanatory note and
   stays inert.

   Rendering rule: every backend string that reaches innerHTML goes through
   fpEsc() (helpers.js).
   ============================================================================= */

(function () {
  'use strict';

  /* state for the current consultation */
  let ROWS = [];             /* [{kind, id, label, type, price, stock, quantity, reason, source, billed, selected}] */
  let CONTEXT = null;        /* last suggest() response */
  let LAST_KEY = '';         /* patient|upid|method|type|date - avoids refetching the same thing */
  let SEARCH_TIMER = null;
  let SEARCH_KIND = 'all';
  let BUSY = false;

  const $ = id => document.getElementById(id);
  const money = n => (typeof fmtFr === 'function') ? fmtFr(n) : 'Frw ' + Math.round(n || 0).toLocaleString();
  const esc = v => (typeof fpEsc === 'function') ? fpEsc(v) : String(v == null ? '' : v);
  const keyOf = r => r.kind + ':' + r.id;

  function currentContext() {
    const val = id => $(id)?.value || '';
    let upidTxt = ($('consult-client-upid')?.textContent || '').trim();
    if (upidTxt === 'HLC-PAT-2025-668644' || upidTxt === '-') upidTxt = '';   /* prototype placeholder, not a patient */
    return {
      patientId: window.FP_CURRENT_PATIENT_ID || null,
      upid: upidTxt,
      method: val('chosen-method'),
      consultType: val('cons-type'),
      date: val('consult-date') || (typeof fpTodayISO === 'function' ? fpTodayISO() : new Date().toISOString().slice(0, 10))
    };
  }
  const hasClient = ctx => !!(ctx.patientId || ctx.upid);

  function setNote(text, tone) {
    const n = $('billing-note');
    if (!n) return;
    if (!text) { n.classList.add('hidden'); n.textContent = ''; return; }
    n.className = 'billing-note' + (tone ? ' ' + tone : '');
    n.innerHTML = text;
    n.classList.remove('hidden');
  }
  function setStatus(text) { const s = $('billing-status'); if (s) s.textContent = text || ''; }
  function setInsurance(insu) {
    const el = $('billing-insurance');
    if (!el) return;
    if (!insu) { el.textContent = 'Insurance: -'; return; }
    el.innerHTML = '· ' + esc(insu.name) + '<small>acts priced on column ' + esc(String(insu.priceColumn || '').toUpperCase()) + '</small>';
  }

  /* ---- rendering ---------------------------------------------------------- */
  function render() {
    const body = $('billing-body');
    if (!body) return;
    const ctx = currentContext();
    if (!ROWS.length) {
      if (!hasClient(ctx)) {
        body.innerHTML = '<div class="billing-empty">No Medisoft client loaded - nothing to price.' +
          '<button type="button" class="btn btn-sm btn-blue" id="billing-choose-client">Choose client</button></div>';
      } else {
        body.innerHTML = '<div class="billing-empty">' + esc((!ctx.consultType && !ctx.method)
          ? 'Choose a method to see the proposed acts and consumables.'
          : 'Nothing proposed for this decision - add an act or consumable below if something billable was done.') + '</div>';
      }
      updateTotal();
      return;
    }
    body.innerHTML = ROWS.map((r, i) => {
      const billed = !!r.billed;
      const lineTotal = r.quantity * r.price;
      const badge = billed
        ? '<span class="billing-badge billed">' + (typeof fpIcon === 'function' ? fpIcon('check', 11) : '✓') + ' Billed</span>'
        : (r.price === 0 ? '<span class="billing-badge free">No tariff</span>' : '<span class="billing-badge pending">Not billed</span>');
      const why = billed
        ? 'On the invoice (qty ' + r.billed.quantity + ' × ' + money(r.billed.unitPrice) + ')'
        : (r.reason || (r.source === 'manual' ? 'added by the nurse' : ''));
      const stock = ((r.kind === 'consumable' || r.kind === 'med') && r.stock !== null && r.stock !== undefined) ? ' · stock ' + Number(r.stock).toLocaleString() : '';
      const kindTag = chipHtml(r.kind, r.type);
      const poso = r.kind === 'med'
        ? (billed
            ? '<span class="billing-poso-txt">' + esc([r.billed.posology, r.billed.duration ? r.billed.duration + ' d' : ''].filter(Boolean).join(' · ')) + '</span>'
            : '<span class="billing-poso"><input type="text" class="billing-posology" data-i="' + i + '" list="rx-freq-list" placeholder="dose, e.g. 1x3/day" value="' + esc(r.posology || '') + '" aria-label="Posology">' +
              /* text, not number, so "1 month" and "Continuous" can be proposed
                 the same way they are in the prescription table. parseDuration
                 still reads a bare number as days, so anything already typed
                 keeps working. */
              '<input type="text" class="billing-duration" data-i="' + i + '" list="rx-duration-list" placeholder="days" value="' + esc(r.duration || '') + '" aria-label="Duration"></span>' +
              /* The reading is a sibling of the two boxes, not a third child of
                 them: .billing-label already wraps, so it gets a line of its own
                 without making the inputs wrap and stretch. */
              '<span class="billing-dose-read" data-read="' + i + '"></span>')
        : '';
      return '<div class="billing-row' + (billed ? ' billed' : '') + '" data-i="' + i + '">' +
        '<input type="checkbox" class="billing-pick" data-i="' + i + '"' + (r.selected ? ' checked' : '') + (billed ? ' disabled' : '') + ' aria-label="Select ' + esc(r.label) + '">' +
        '<div class="billing-label" title="' + esc(r.label + (why ? ' - ' + why : '') + stock) + '"><b>' + esc(r.label) + '</b>' + kindTag +
          (r.source === 'manual' ? '<span class="kind manual">added</span>' : '') +
          '<span class="billing-why">' + esc(why) + esc(stock) + '</span>' + poso + '</div>' +
        '<input type="number" min="1" max="' + (r.kind === 'med' ? 999 : 99) + '" class="billing-qty" data-i="' + i + '" value="' + r.quantity + '"' + (billed ? ' disabled' : '') + ' aria-label="Quantity">' +
        '<div class="num"><small>' + (r.quantity > 1 ? r.quantity + ' × ' + money(r.price) + ' = ' : '') + '</small><b>' + money(lineTotal) + '</b></div>' +
        badge +
        /* Two different ✕. On a line that is NOT yet billed it drops the row
           from the proposal - nothing has happened yet. On a billed line it
           takes the line back OFF Medisoft's invoice, which is a real change,
           so it is styled as a delete and asks first. A line billed by another
           service shows no button at all: canDelete comes from the API, which
           refuses those anyway - better not to offer what will be refused. */
        (billed
          ? (r.billed.canDelete
              ? '<button type="button" class="billing-unbill" data-i="' + i + '" title="Remove this line from the invoice" aria-label="Remove ' + esc(r.label) + ' from the invoice">🗑</button>'
              : '<span class="billing-locked" title="Billed by another service - remove it there">🔒</span>')
          : '<button type="button" class="billing-remove" data-i="' + i + '" title="Remove from the list" aria-label="Remove">✕</button>') +
      '</div>';
    }).join('');
    updateTotal();
    refreshAllDoses();
  }

  /* Take a billed line back off Medisoft's invoice. The row is NOT removed
     from the list - it returns to "Not billed", which is the truth: the item
     is still proposed, it is just no longer on the bill. Re-confirming it
     restores the same order row rather than creating a second one. */
  async function unbill(line, btn) {
    const r = line;
    if (!r || !r.orderId || r.canDelete === false) return;
    const qty = r.quantity, unit = r.unitPrice;
    const msg = 'Remove this line from the invoice?\n\n' + r.label +
      '\n' + qty + ' × ' + money(unit) + ' = ' + money(qty * unit) +
      ((r.kind === 'consumable' || r.kind === 'med') ? '\n\n' + qty + ' will go back into stock.' : '') +
      '\n\nThe line is kept in the record, marked removed.';
    if (!confirm(msg)) return;

    const prev = btn.textContent;
    btn.disabled = true; btn.textContent = '…';
    try {
      const ctx = currentContext();
      const res = await FP_API.deleteBillingLine({
        patient_id: ctx.patientId || '', upid: ctx.upid, date: ctx.date,
        order_id: r.orderId
      });
      if (res && res.demo) { setNote('Demo mode - nothing was changed.', ''); btn.disabled = false; btn.textContent = prev; return; }
      setNote('Removed from the invoice: ' + esc(r.label) +
        (res && res.stockReturned ? ' · ' + res.stockReturned + ' back in stock' : ''), 'ok');
      await refresh(true);
    } catch (err) {
      btn.disabled = false; btn.textContent = prev;
      setNote('Could not remove the line: ' + esc(err.message), 'error');
    }
  }

  /* ---- dosing ------------------------------------------------------------
     The same arithmetic the prescription table uses, asked of the two boxes on
     a medication row here: FP_RX.doseFrom() is the single implementation. What
     this adds is the BILLING consequence - the quantity it proposes is what
     moves stock and charges the client, so the reading is printed next to it
     rather than left implicit. A parser whose reading is invisible misreads
     silently. -------------------------------------------------------------- */
  /* The dose form only - products.full_desc is how the tarification writes it
     ("Tablet, 100s", "Vial 150mg/ml"), so the first word of it counts in
     tablets and vials rather than in "vial 150mg/mls". Same rule as
     prescription.js; when the product carries no full_desc, fall back to
     naming the form out of the label before giving up on "units". */
  const DOSE_FORMS = ['tablet', 'capsule', 'syrup', 'suspension', 'vial', 'ampoule', 'injection',
                      'suppository', 'sachet', 'cream', 'ointment', 'drop', 'patch', 'pessary', 'gel'];
  /* ---- what kind of thing is this line? ----------------------------------
     Five kinds share these lists and they are not interchangeable: a
     consumable moves stock, a medication moves stock AND needs a regimen, a
     lab test goes to the laboratory, an act is just billed. The word was
     already there in grey; what was missing was being able to tell them apart
     without reading it. The word itself stays in the host's vocabulary
     ("soins", "laboratoire") - only the colour is new. */
  function typeChip(kind, type) {
    const t = String(type || '').toLowerCase();
    if (kind === 'consumable') return { cls: 'consumable', text: 'consumable' };
    if (kind === 'med')        return { cls: 'med', text: 'medication' };
    if (t === 'consultation')  return { cls: 'consultation', text: type };
    if (t === 'soins')         return { cls: 'soins', text: type };
    if (t === 'laboratoire')   return { cls: 'lab', text: type };
    return { cls: 'other', text: type || 'act' };
  }
  function chipHtml(kind, type) {
    const c = typeChip(kind, type);
    return '<span class="kind ' + c.cls + '">' + esc(c.text) + '</span>';
  }

  function unitWord(r, n) {
    let w = String(r.detail || '').split(',')[0].trim().split(/\s+/)[0].toLowerCase();
    if (!w) {
      const hit = DOSE_FORMS.find(f => new RegExp('\\b' + f, 'i').test(String(r.label || '')));
      w = hit || 'unit';
    }
    return n === 1 ? w : (/s$/.test(w) ? w : w + 's');
  }

  function refreshDose(i) {
    const r = ROWS[i];
    if (!r || r.kind !== 'med') return;
    const note = document.querySelector('#billing-body [data-read="' + i + '"]');
    const qtyInput = document.querySelector('#billing-body .billing-qty[data-i="' + i + '"]');
    if (!note || !qtyInput || !window.FP_RX || typeof FP_RX.doseFrom !== 'function') return;

    const short = n => (r.stock !== null && r.stock !== undefined && isFinite(Number(r.stock)) && n > Number(r.stock))
      ? ' \u2014 only ' + Number(r.stock).toLocaleString() + ' in stock' : '';

    const m = FP_RX.doseFrom(r.posology || '', r.duration || '');

    if (!m.ok) {
      /* Clear a number this module put there - a stale proposal from a regimen
         that no longer says so would still be billed. Hers stays. */
      if (!r.qtyTouched) { qtyInput.value = ''; r.quantity = 0; }
      note.className = 'billing-dose-read';
      note.textContent = String(m.freqText || '').trim() === '' ? ''
        : (m.openEnded ? 'Open-ended - enter the quantity to supply now.'
        : (m.haveFreq  ? 'Add a duration to work out the quantity.'
                       : 'Quantity not calculated from this - enter it yourself.'));
      updateTotal();
      return;
    }

    if (!r.qtyTouched) {
      qtyInput.value = String(m.qty);
      r.quantity = m.qty;
      note.className = 'billing-dose-read proposed';
      note.textContent = m.how + ' = ' + m.qty + ' ' + unitWord(r, m.qty) +
                         (m.rounded ? ' (rounded up)' : '') + short(m.qty);
    } else {
      const typed = Number(qtyInput.value || 0);
      const agrees = typed === m.qty;
      note.className = 'billing-dose-read ' + (agrees ? 'proposed' : 'disagrees');
      note.textContent = m.how + ' = ' + m.qty + ' ' + unitWord(r, m.qty) +
                         (agrees ? '' : ' - you entered ' + typed) + short(typed);
    }
    updateTotal();
  }

  function refreshAllDoses() {
    if (window.FP_RX && typeof FP_RX.ensureProposalLists === 'function') FP_RX.ensureProposalLists();
    ROWS.forEach((r, i) => { if (r.kind === 'med') refreshDose(i); });
  }

  function updateTotal() {
    const sel = ROWS.filter(r => r.selected && !r.billed);
    const total = sel.reduce((s, r) => s + r.quantity * r.price, 0);
    const t = $('billing-total');
    if (t) t.textContent = money(total) + (sel.length ? ' · ' + sel.length : '');
    const btn = $('billing-confirm');
    if (btn) btn.disabled = BUSY || !sel.length || !(window.FP_API && FP_API.mode !== 'static');
    const all = $('billing-select-all');
    if (all) {
      const open = ROWS.filter(r => !r.billed);
      all.checked = open.length > 0 && open.every(r => r.selected);
      all.indeterminate = open.some(r => r.selected) && !all.checked;
      all.disabled = !open.length;
    }
  }

  function summary() {
    return {
      billed: ROWS.filter(r => r.billed).length,
      selected: ROWS.filter(r => r.selected && !r.billed).length,
      total: ROWS.filter(r => r.selected && !r.billed).reduce((s, r) => s + r.quantity * r.price, 0)
    };
  }

  /* ---- data ---------------------------------------------------------------- */
  async function refresh(force) {
    const panel = $('billing-panel');
    if (!panel) return;

    if (!window.FP_API || FP_API.mode === 'static') {
      panel.classList.add('demo');
      setInsurance(null);
      setNote('Billing works inside Medisoft only (tarification + insurance live there); shown here for layout.', '');
      ROWS = []; render();
      return;
    }
    panel.classList.remove('demo');

    const ctx = currentContext();
    if (!hasClient(ctx)) {
      setInsurance(null); setNote('', ''); setStatus(''); ROWS = []; CONTEXT = null; LAST_KEY = ''; render();
      return;
    }
    const key = [ctx.patientId, ctx.upid, ctx.method, ctx.consultType, ctx.date].join('|');
    if (!force && key === LAST_KEY) return;
    LAST_KEY = key;

    setStatus('Loading...');
    try {
      const data = await FP_API.getBillingSuggestions({
        patient_id: ctx.patientId || '', upid: ctx.upid, method: ctx.method, consult_type: ctx.consultType, date: ctx.date
      });
      if (!data) return;
      CONTEXT = data;
      if (!window.FP_CURRENT_PATIENT_ID && data.patientId) window.FP_CURRENT_PATIENT_ID = data.patientId;
      setInsurance(data.insurance);

      const billedByKey = {};
      (data.billedToday || []).forEach(b => { billedByKey[b.kind + ':' + b.id] = b; });
      const asBilled = b => b ? { orderId: b.orderId, quantity: b.quantity, unitPrice: b.unitPrice,
                                  posology: b.posology || '', duration: b.duration || '',
                                  canDelete: b.canDelete !== false } : null;

      /* keep manual additions the nurse already made for this patient/date */
      const manual = ROWS.filter(r => r.source === 'manual');
      ROWS = (data.suggested || []).map(s => ({
        kind: s.kind, id: s.id, label: s.label, type: s.type, insured: s.insured, price: s.price, stock: s.stock,
        detail: s.detail || '',
        quantity: s.quantity || 1, reason: s.reason, source: 'suggested',
        billed: s.billed || null, selected: !s.billed && !!s.autoSelect
      }));
      manual.forEach(m => {
        if (ROWS.some(r => keyOf(r) === keyOf(m))) return;
        m.billed = asBilled(billedByKey[keyOf(m)]);
        if (m.billed) m.selected = false;
        ROWS.push(m);
      });

      const nBilled = ROWS.filter(r => r.billed).length;
      const nSel = ROWS.filter(r => r.selected && !r.billed).length;
      if (!ROWS.length) setNote('', '');
      else if (nBilled === ROWS.length) setNote('Everything proposed is already on today\'s invoice.', 'ok');
      else if (nSel) setNote('<b>' + nSel + '</b> pre-selected from the method' +
        (data.consultTypeAssumed ? ' (no consultation type yet - assuming a new initiation)' : '') +
        (data.currentMethod ? ' · client currently on <b>' + esc(data.currentMethod.label || data.currentMethod.key) + '</b>' : '') + '.', '');
      else setNote('Optional items proposed - tick what was actually done.', '');
      const nToday = (data.billedToday || []).length;
      setStatus(nToday ? nToday + ' line' + (nToday > 1 ? 's' : '') + ' already on the invoice for ' + data.date : 'Nothing billed yet for ' + data.date);
      render();
      renderBilledToday(data.billedToday || []);
    } catch (err) {
      setStatus('');
      setNote('Could not load the proposed items: ' + esc(err.message), 'error');
      ROWS = []; render();
    }
  }

  /* ---- everything already on the invoice today (all services) ------------- */
  let TODAY_LINES = {};        /* orderId -> line, for the delete handler */

  function renderBilledToday(lines) {
    const wrap = $('billing-today-wrap'), box = $('billing-today'), cnt = $('billing-today-count');
    if (!wrap || !box) return;
    TODAY_LINES = {};
    lines.forEach(b => { if (b.orderId) TODAY_LINES[b.orderId] = b; });
    const listed = new Set(ROWS.map(keyOf));
    const rest = lines.filter(b => !listed.has(b.kind + ':' + b.id));
    if (cnt) cnt.textContent = '(' + lines.length + ')';
    wrap.classList.toggle('hidden', !lines.length);
    box.innerHTML = lines.map(b => {
      const poso = b.kind === 'med' && (b.posology || b.duration) ? ' · ' + [b.posology, b.duration ? b.duration + ' d' : ''].filter(Boolean).join(', ') : '';
      /* Same rule as the proposal rows: FP may take back only its own lines,
         so a line billed by another service is shown with a lock, not a bin. */
      const act = b.canDelete === false
        ? '<span class="billing-locked" title="Billed by another service - remove it there">🔒</span>'
        : '<button type="button" class="billing-unbill" data-order="' + esc(b.orderId) +
          '" title="Remove this line from the invoice" aria-label="Remove ' + esc(b.label) + ' from the invoice">🗑</button>';
      return '<div class="billing-today-row t-' + typeChip(b.kind, b.type).cls + '"><span><b>' + esc(b.label) + '</b> ' + chipHtml(b.kind, b.type) + esc(poso) + '</span>' +
        '<span class="num">' + (b.quantity > 1 ? b.quantity + ' × ' + money(b.unitPrice) + ' = ' : '') + money(b.quantity * b.unitPrice) + '</span>' +
        act + '</div>';
    }).join('');
    /* keep it collapsed unless it is the only information on screen */
    if (!ROWS.length && lines.length) wrap.open = true;
    void rest;
  }

  /* ---- add any other act / consumable ------------------------------------- */
  async function search(q) {
    const box = $('billing-search-results');
    if (!box) return;
    const ctx = currentContext();
    if (!hasClient(ctx) || !window.FP_API || FP_API.mode === 'static') { box.classList.add('hidden'); return; }
    q = String(q || '').trim();
    if (q.length < 2) { box.classList.add('hidden'); box.innerHTML = ''; return; }
    try {
      const res = await FP_API.searchBillableItems(ctx.patientId || ('upid:' + ctx.upid), q, SEARCH_KIND);
      const items = (res && res.items) || [];
      if (!items.length) {
        box.innerHTML = '<div class="empty">No ' + (SEARCH_KIND === 'all' ? 'act, consumable or medication' : (SEARCH_KIND === 'med' ? 'medication' : SEARCH_KIND)) + ' matches "' + esc(q) + '".' +
          (SEARCH_KIND !== 'all' ? '<small>Try the "All" filter, or another spelling - names come from the Medisoft tarification.</small>' : '<small>Names come from the Medisoft tarification - try a shorter fragment.</small>') + '</div>';
      } else {
        const billedKeys = new Set((CONTEXT?.billedToday || []).map(b => b.kind + ':' + b.id));
        box.innerHTML = items.map((a, i) => {
          const have = ROWS.some(r => keyOf(r) === a.kind + ':' + a.id);
          const onInv = billedKeys.has(a.kind + ':' + a.id);
          /* highlight() and stockBadge() are the prescription list's, exported
             on FP_RX - the two dropdowns that search the same tarification
             should not colour it two different ways. */
          const hl = (window.FP_RX && FP_RX.highlight) ? FP_RX.highlight(a.label, q) : esc(a.label);
          const stock = (a.kind === 'consumable' || a.kind === 'med') && window.FP_RX && FP_RX.stockBadge
            ? FP_RX.stockBadge(a.stock) : '';
          const cls = ['bs-' + typeChip(a.kind, a.type).cls];
          if (onInv) cls.push('on-invoice');
          return '<button type="button" data-idx="' + i + '"' + (have ? ' disabled' : '') +
            ' class="' + cls.join(' ') + '">' +
            '<span>' + hl + '<small>' + chipHtml(a.kind, a.type) +
            (a.kind === 'med' && a.detail ? ' ' + esc(a.detail) : '') + stock +
            (have ? ' <i class="bs-note">already listed</i>'
                  : (onInv ? ' <i class="bs-note">already on today\'s invoice</i>' : '')) +
            '</small></span><b>' + money(a.price) + '</b></button>';
        }).join('');
        box.dataset.items = JSON.stringify(items);
      }
      box.classList.remove('hidden');
    } catch (err) {
      box.innerHTML = '<div class="empty">' + esc(err.message) + '</div>';
      box.classList.remove('hidden');
    }
  }

  function addItem(a) {
    if (ROWS.some(r => keyOf(r) === a.kind + ':' + a.id)) return;
    const billed = (CONTEXT?.billedToday || []).find(b => b.kind === a.kind && b.id === a.id);
    ROWS.push({
      kind: a.kind, id: a.id, label: a.label, type: a.type, insured: a.insured, price: a.price, stock: a.stock,
      detail: a.detail || '',
      quantity: 1, reason: a.kind === 'med' ? (a.detail || 'added by the nurse') : 'added by the nurse', source: 'manual', posology: '', duration: '',
      billed: billed ? { orderId: billed.orderId, quantity: billed.quantity, unitPrice: billed.unitPrice, posology: billed.posology || '', duration: billed.duration || '' } : null,
      selected: !billed
    });
    render();
    const input = $('billing-search');
    if (input) input.value = '';
    $('billing-search-results')?.classList.add('hidden');
  }

  /* ---- confirm ------------------------------------------------------------- */
  /* ---- what a line needs before it can go on an invoice ------------------
     A medication without a dose and a duration is not a prescription, and a
     line without a quantity is not a charge - yet both used to reach
     Medisoft, the quantity silently becoming 1. These are checked at
     "Confirm & bill" rather than while typing, because a half-filled row is a
     normal state until the moment it is sent.

     Duration is NOT required for a single dose: "Single dose (STAT)" has no
     duration, and demanding days for it would force a nonsense number into
     the record. The parser already answers that question - a frequency that
     computes with no duration at all is a single dose. --------------------- */
  function rowGaps(r) {
    const gaps = [];
    if (r.kind === 'med') {
      if (!String(r.posology || '').trim()) gaps.push({ field: 'posology', label: 'a dose' });
      const singleDose = !!(window.FP_RX && FP_RX.doseFrom && FP_RX.doseFrom(r.posology || '', '').ok);
      if (!singleDose && !String(r.duration || '').trim()) gaps.push({ field: 'duration', label: 'a duration' });
    }
    if (!(Number(r.quantity) > 0)) gaps.push({ field: 'qty', label: 'a quantity' });
    return gaps;
  }

  function clearGapMarks() {
    document.querySelectorAll('#billing-body .is-missing').forEach(el => el.classList.remove('is-missing'));
    document.querySelectorAll('#billing-body .billing-row.has-gap').forEach(el => el.classList.remove('has-gap'));
  }

  /** true when everything selected is complete; otherwise marks and explains. */
  function checkBeforeBilling(sel) {
    clearGapMarks();
    const bad = sel.map(r => ({ r, i: ROWS.indexOf(r), gaps: rowGaps(r) })).filter(x => x.gaps.length);
    if (!bad.length) return true;

    let firstEl = null;
    bad.forEach(({ i, gaps }) => {
      document.querySelector('#billing-body .billing-row[data-i="' + i + '"]')?.classList.add('has-gap');
      gaps.forEach(g => {
        const sel2 = g.field === 'qty' ? '.billing-qty' : (g.field === 'posology' ? '.billing-posology' : '.billing-duration');
        const el = document.querySelector('#billing-body ' + sel2 + '[data-i="' + i + '"]');
        if (el) { el.classList.add('is-missing'); if (!firstEl) firstEl = el; }
      });
    });

    /* Name the row and what it needs - "fill in the required fields" would
       leave her hunting for which of five rows. */
    const list = ws => ws.length <= 1 ? (ws[0] || '')
                 : ws.slice(0, -1).join(', ') + ' and ' + ws[ws.length - 1];
    const say = bad.map(({ r, gaps }) =>
      esc(r.label) + ' needs ' + list(gaps.map(g => g.label))).join('; ');
    setNote('Nothing was billed - ' + say + '.', 'error');
    if (typeof showToast === 'function') {
      showToast(bad.length === 1 ? 'One line is incomplete' : bad.length + ' lines are incomplete', 'error');
    }
    firstEl?.focus();
    firstEl?.scrollIntoView({ block: 'nearest' });
    return false;
  }

  async function confirmSelected() {
    const ctx = currentContext();
    const sel = ROWS.filter(r => r.selected && !r.billed);
    if (!sel.length || !hasClient(ctx)) return;
    if (!checkBeforeBilling(sel)) return;
    const total = sel.reduce((s, r) => s + r.quantity * r.price, 0);
    const insu = CONTEXT?.insurance?.name || '-';
    const bodyHtml =
      'Added to the client\'s Medisoft invoice for <b>' + esc(ctx.date) + '</b> (insurance: <b>' + esc(insu) + '</b>).' +
      '<div class="confirm-summary">' +
        sel.map(r => '<div><span>' + esc(r.label) + (r.quantity > 1 ? ' × ' + r.quantity : '') +
          (r.kind === 'consumable' ? ' <small>(consumable)</small>' : '') +
          (r.kind === 'med' ? ' <small>(' + esc([r.posology, r.duration ? r.duration + ' d' : ''].filter(Boolean).join(', ') || 'medication') + ')</small>' : '') +
          '</span><b>' + money(r.quantity * r.price) + '</b></div>').join('') +
        '<div><span>Total</span><b>' + money(total) + '</b></div>' +
      '</div>';
    let yes = true;
    if (typeof fpConfirm === 'function') {
      yes = await fpConfirm({ title: 'Confirm billing', bodyHtml, confirmLabel: 'Bill ' + sel.length + ' item' + (sel.length > 1 ? 's' : ''), tone: 'success' });
    }
    if (!yes) return;

    BUSY = true; updateTotal(); setStatus('Sending to the invoice...');
    try {
      const res = await FP_API.confirmBilling({
        patient_id: ctx.patientId || '', upid: ctx.upid, date: ctx.date,
        items: sel.map(r => ({ kind: r.kind, id: r.id, quantity: r.quantity, source: r.source, posology: r.posology || '', duration: r.duration || '' }))
      });
      const n = (res && res.count) || sel.length;
      if (typeof showToast === 'function') showToast(n + ' item' + (n > 1 ? 's' : '') + ' billed - ' + money(res?.total ?? total), 'success');
      BUSY = false;
      await refresh(true);
    } catch (err) {
      BUSY = false;
      setStatus('');
      setNote('Billing failed - nothing was written: ' + esc(err.message), 'error');
      if (typeof showToast === 'function') showToast('Billing failed: ' + err.message, 'error');
      updateTotal();
    }
  }

  /* ---- wiring -------------------------------------------------------------- */
  function wire() {
    const panel = $('billing-panel');
    if (!panel || panel.dataset.bound) return;
    panel.dataset.bound = '1';

    ['chosen-method', 'cons-type', 'consult-date'].forEach(id => {
      $(id)?.addEventListener('change', () => refresh(false));
    });

    panel.addEventListener('change', e => {
      const pick = e.target.closest('.billing-pick');
      if (pick) { const r = ROWS[+pick.dataset.i]; if (r) r.selected = pick.checked; updateTotal(); return; }
      const qty = e.target.closest('.billing-qty');
      if (qty) {
        const r = ROWS[+qty.dataset.i];
        if (r) {
          /* Same rule as the `input` handler above, and it has to be repeated
             here: `change` fires after `input`, so coercing a blank box to 1
             in this branch alone would undo the refusal a moment later. */
          const raw = String(qty.value).trim();
          r.qtyTouched = raw !== '';
          r.quantity = raw === '' ? 0 : Math.max(1, Math.min(r.kind === 'med' ? 999 : 99, parseInt(raw, 10) || 1));
          render();
        }
        return;
      }
      if (e.target.id === 'billing-select-all') {
        ROWS.forEach(r => { if (!r.billed) r.selected = e.target.checked; });
        render();
      }
    });
    panel.addEventListener('input', e => {
      const qty = e.target.closest('.billing-qty');
      if (qty) {
        const r = ROWS[+qty.dataset.i];
        if (r) {
          /* The moment she types here the box is hers: the calculation stops
             writing and starts reporting. Clearing it hands it back. */
          const raw = String(qty.value).trim();
          r.qtyTouched = raw !== '';
          /* A blank box means NO quantity, not one. It used to fall through as
             1 - the same hole the prescription table had - so an empty field
             quietly billed a unit and moved stock for it. 0 here is what the
             confirm gate below refuses by name. */
          r.quantity = raw === '' ? 0 : Math.max(1, Math.min(r.kind === 'med' ? 999 : 99, parseInt(raw, 10) || 1));
          updateTotal();
          if (r.kind === 'med') refreshDose(+qty.dataset.i);
        }
        return;
      }
      const marked = e.target.closest('.is-missing');
      if (marked) {
        marked.classList.remove('is-missing');
        if (!marked.closest('.billing-row')?.querySelector('.is-missing')) {
          marked.closest('.billing-row')?.classList.remove('has-gap');
        }
      }
      const po = e.target.closest('.billing-posology');
      if (po) { const r = ROWS[+po.dataset.i]; if (r) { r.posology = po.value; refreshDose(+po.dataset.i); } return; }
      const du = e.target.closest('.billing-duration');
      if (du) { const r = ROWS[+du.dataset.i]; if (r) { r.duration = du.value; refreshDose(+du.dataset.i); } }
    });
    panel.addEventListener('click', e => {
      if (e.target.closest('#billing-choose-client')) { $('changeConsultClientBtn')?.click(); return; }
      const rm = e.target.closest('.billing-remove');
      if (rm) { ROWS.splice(+rm.dataset.i, 1); render(); return; }
      const un = e.target.closest('.billing-unbill');
      if (un) {
        /* Two lists can raise this: the proposal rows (data-i into ROWS) and
           the "Already on today's invoice" list (data-order, which is not in
           ROWS at all - those are lines from any service). Both resolve to the
           same descriptor so there is one delete path, not two. */
        if (un.dataset.order) {
          unbill(TODAY_LINES[un.dataset.order], un);
        } else {
          const r = ROWS[+un.dataset.i];
          if (r && r.billed) unbill({ label: r.label, kind: r.kind, quantity: r.billed.quantity,
                                      unitPrice: r.billed.unitPrice, orderId: r.billed.orderId,
                                      canDelete: r.billed.canDelete }, un);
        }
        return;
      }
      const kindBtn = e.target.closest('#billing-kind button');
      if (kindBtn) {
        SEARCH_KIND = kindBtn.dataset.kind || 'all';
        panel.querySelectorAll('#billing-kind button').forEach(b => b.classList.toggle('active', b === kindBtn));
        const input = $('billing-search');
        if (input && input.value.trim().length >= 2) search(input.value);
        return;
      }
      const hit = e.target.closest('#billing-search-results button[data-idx]');
      if (hit) {
        let items = [];
        try { items = JSON.parse($('billing-search-results').dataset.items || '[]'); } catch (err) {}
        const a = items[+hit.dataset.idx];
        if (a) addItem(a);
      }
    });
    $('billing-confirm')?.addEventListener('click', confirmSelected);

    const input = $('billing-search');
    if (input) {
      input.addEventListener('input', () => {
        window.clearTimeout(SEARCH_TIMER);
        SEARCH_TIMER = window.setTimeout(() => search(input.value), 220);
      });
      input.addEventListener('focus', () => { if (input.value.trim().length >= 2) search(input.value); });
      input.addEventListener('keydown', e => { if (e.key === 'Escape') $('billing-search-results')?.classList.add('hidden'); });
    }
    document.addEventListener('click', e => {
      if (!e.target.closest('.billing-search-wrap')) $('billing-search-results')?.classList.add('hidden');
    });

    if (typeof hydrateIcons === 'function') hydrateIcons(panel);
    refresh(false);

    /* Safety net for entry points that set the client before this script's
       hook is in place (deep link on first load, draft resume): refresh(false)
       is keyed on patient|method|type|date, so it costs nothing while nothing
       changed and never repeats a request. */
    window.setInterval(() => {
      const page = $('page-consultation');
      if (page && !page.classList.contains('hidden') && page.offsetParent !== null) refresh(false);
    }, 2000);
  }

  /* When the consultation client changes, the panel must follow. */
  function hookClientChanges() {
    if (typeof window.setConsultationClient !== 'function' || window.setConsultationClient._billingHooked) return;
    const orig = window.setConsultationClient;
    const wrapped = function () {
      const out = orig.apply(this, arguments);
      ROWS = []; LAST_KEY = ''; CONTEXT = null;
      window.setTimeout(() => refresh(true), 0);
      return out;
    };
    wrapped._billingHooked = true;
    window.setConsultationClient = wrapped;
  }

  document.addEventListener('DOMContentLoaded', () => {
    window.setTimeout(() => { hookClientChanges(); wire(); }, 0);
  });

  window.FP_BILLING = { refresh: () => refresh(true), summary, addItem };
})();
