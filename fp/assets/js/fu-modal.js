/* =============================================================================
   fu-modal.js - "Add follow-up visit" helpers (7 Dec 2026)
   -----------------------------------------------------------------------------
   The modal is opened, saved and reset by wireFollowupModal() in consultation.js
   (unchanged: it reads every field by id). This file only:
     1. fills in what the form already knows when the modal opens - the client
        and the signed-in practitioner (shown in the header), today's weight and
        blood pressure from Vitals & Trends, her previous method, the method
        chosen in Decision and the first appointment date. Fields the nurse has
        already filled are never overwritten;
     2. sums up the folded physical / gynecological exam ("Normal" or what is
        abnormal) and opens it by itself when something abnormal is recorded;
     3. checks the required fields before the save runs. The form said "All
        required fields must be filled" but saved anything, empty or not.
   ============================================================================= */
(function () {
  'use strict';

  var REQUIRED = [
    ['fu-visit-date', 'visiting date'],
    ['fu-prac-name', 'practitioner'],
    ['fu-weight', 'weight'],
    ['fu-bp-sys', 'BP systolic'],
    ['fu-bp-dia', 'BP diastolic'],
    ['fu-method-prov', 'method provided']
  ];
  var EXAM = [['fua-liver', 'Liver'], ['fua-breasts', 'Breasts'], ['fua-legs', 'Legs'],
              ['fu-vulva', 'Vulva'], ['fu-cervical', 'Cervical'], ['fu-uterus', 'Uterus']];

  function $(id) { return document.getElementById(id); }
  function val(id) { var e = $(id); return e ? String(e.value || '').trim() : ''; }
  function fillIfEmpty(id, v) {
    var e = $(id);
    if (!e || v === null || v === undefined || String(v).trim() === '') return false;
    if (String(e.value || '').trim() !== '') return false;
    e.value = String(v).trim();
    return true;
  }
  function txt(id) { var e = $(id); return e ? String(e.textContent || '').trim() : ''; }
  function selectedText(id) {
    var s = $(id);
    if (!s || !s.value || s.selectedIndex < 0) return '';
    return String(s.options[s.selectedIndex].text || '').trim();
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  /* ---- 1. prefill ------------------------------------------------------- */
  function prefill() {
    var sess = window.FP_SESSION || {};
    fillIfEmpty('fu-prac-name', sess.name);
    fillIfEmpty('fua-practitioner', sess.userId);
    /* only ask for the practitioner when the session could not say who it is */
    var pracWrap = $('fu-prac-wrap');
    if (pracWrap) pracWrap.classList.toggle('hidden', !!val('fu-prac-name'));

    /* today's measurements, as recorded in Vitals & Trends */
    var got = 0;
    got += fillIfEmpty('fu-weight', val('vs-weight')) ? 1 : 0;
    got += fillIfEmpty('fu-bp-sys', val('vs-bp-sys')) ? 1 : 0;
    got += fillIfEmpty('fu-bp-dia', val('vs-bp-dia')) ? 1 : 0;
    var hint = $('fu-vitals-hint');
    if (hint) hint.textContent = got ? 'from today\'s vital signs - check before saving' : '';

    /* the method: what she was on, and what was decided today */
    var rec = (typeof CONSULT_CLIENT_RECORD !== 'undefined' && CONSULT_CLIENT_RECORD) || {};
    fillIfEmpty('fua-prev-method', rec.methodLabel);
    var chosen = selectedText('chosen-method');
    var product = selectedText('method-product');
    fillIfEmpty('fu-method-prov', chosen ? chosen + (product ? ' - ' + product : '') : rec.methodLabel);
    /* only a date still ahead of this visit: an old first appointment is not her next one */
    var firstAppt = val('first-appt-date'), visitDay = val('fu-visit-date');
    if (firstAppt && (!visitDay || firstAppt > visitDay)) fillIfEmpty('fu-next-appt', firstAppt);

    /* the header line: who, and seen by whom */
    var name = val('fu-patient-name') || txt('consult-client-name');
    var upid = val('fu-patient-upid') || txt('consult-client-upid');
    var who = $('fu-modal-who');
    if (who) {
      var parts = [];
      if (name && name !== 'No client selected') parts.push('<b>' + esc(name) + '</b>');
      if (upid && upid !== '-') parts.push(esc(upid));
      if (val('fu-prac-name')) parts.push('seen by ' + esc(val('fu-prac-name')));
      who.innerHTML = (parts.length ? parts.join(' · ') + ' — ' : '') + 'fields marked * are required.';
    }

    clearErrors();
    syncExam(true);
  }

  /* ---- 2. folded exam ---------------------------------------------------- */
  function abnormalExam() {
    var out = EXAM.filter(function (p) { return val(p[0]) === 'Abnormal'; }).map(function (p) { return p[1]; });
    if (val('fu-gyn-others')) out.push('other findings');
    return out;
  }
  function syncExam(onOpen) {
    var sum = $('fu-exam-sum'), box = $('fu-exam');
    if (!sum || !box) return;
    var bad = abnormalExam();
    sum.textContent = bad.length ? 'Recorded: ' + bad.join(', ') : 'Normal - open only if something was found';
    sum.classList.toggle('bad', bad.length > 0);
    if (onOpen) box.open = bad.length > 0;
  }

  /* ---- 3. required check -------------------------------------------------- */
  function fieldOf(id) { var e = $(id); return e ? e.closest('.field') : null; }
  function clearErrors() {
    REQUIRED.forEach(function (r) { var f = fieldOf(r[0]); if (f) f.classList.remove('has-validation-error'); });
    var err = $('fu-modal-err'); if (err) err.textContent = '';
  }
  function checkRequired(e) {
    var missing = REQUIRED.filter(function (r) { return !val(r[0]); });
    /* 7 Dec 2026: a next appointment on or before the visit itself is a typing slip (one was filed for 20/10/2026
       on a visit of 07/12/2026), and it would put her straight on the overdue list */
    var vd = val('fu-visit-date'), na = val('fu-next-appt');
    if (!missing.length && vd && na && na <= vd) {
      e.preventDefault();
      e.stopImmediatePropagation();
      clearErrors();
      var f = fieldOf('fu-next-appt'); if (f) f.classList.add('has-validation-error');
      var er = $('fu-modal-err'); if (er) er.textContent = 'The next appointment must be after the visiting date.';
      var na_el = $('fu-next-appt'); if (na_el) na_el.focus();
      return;
    }
    if (!missing.length) { clearErrors(); return; }
    /* stop the save in consultation.js: the visit is not added or filed */
    e.preventDefault();
    e.stopImmediatePropagation();
    clearErrors();
    missing.forEach(function (r) { var f = fieldOf(r[0]); if (f) f.classList.add('has-validation-error'); });
    if (missing.some(function (r) { return r[0] === 'fu-prac-name'; })) {
      var w = $('fu-prac-wrap'); if (w) w.classList.remove('hidden');
    }
    var err = $('fu-modal-err');
    if (err) err.textContent = 'Fill in: ' + missing.map(function (r) { return r[1]; }).join(', ') + '.';
    var first = $(missing[0][0]);
    if (first) { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); first.focus({ preventScroll: true }); }
  }

  function wire() {
    var add = $('fu-add-row-btn'), save = $('fu-save'), modal = $('followupRowModal');
    if (!add || !save || !modal || modal.dataset.fuHelp) return;
    modal.dataset.fuHelp = '1';
    /* after consultation.js has copied the client into the modal and opened it */
    add.addEventListener('click', function () { setTimeout(prefill, 0); });
    /* capture: runs before the save handler, so a missing field stops it */
    save.addEventListener('click', checkRequired, true);
    modal.addEventListener('input', function (e) {
      var f = e.target.closest('.field');
      if (f) f.classList.remove('has-validation-error');
    });
    modal.addEventListener('change', function (e) {
      var f = e.target.closest('.field');
      if (f) f.classList.remove('has-validation-error');
      if (e.target.closest('#fu-exam')) syncExam(false);
    });
  }

  /* ---- 4. today's visit in the Follow-up scheduling table (7 Dec 2026) ----
     The table listed only follow-up visits on file and rows added by hand, so a
     client seen today showed "No Data" although her vitals, method and next
     appointment were already done. Today's consultation is now shown as a row,
     built live from the form. It is display only: it carries the fu-history
     class, which every follow-up save and count already skips, so it is never
     filed as a follow-up visit. Hidden when a follow-up dated today exists. */
  function todayRowData() {
    if (!window.FP_CURRENT_PATIENT_ID) return null;
    var date = val('consult-date');
    if (!date) return null;
    var w = val('vs-weight'), s = val('vs-bp-sys'), d = val('vs-bp-dia');
    var chosen = selectedText('chosen-method'), product = selectedText('method-product');
    var period = val('method-period');
    var method = chosen ? chosen + (product ? ' - ' + product : '') : '';
    var type = selectedText('cons-type') || val('cons-type');
    if (!w && !s && !method) return null;            // nothing done yet
    return {
      date: date,
      prac: (window.FP_SESSION && FP_SESSION.name) || '',
      weight: w ? w + ' kg' : '-',
      bp: (s || d) ? (s || '?') + '/' + (d || '?') : '-',
      obs: type ? 'Consultation: ' + type : 'Consultation',
      method: method ? method + (period ? ' · ' + period : '') : '-',
      next: val('first-appt-date')
    };
  }
  function shownDate(iso) { return iso ? ((typeof fpRecDate === 'function') ? fpRecDate(iso) : iso) : '-'; }
  function renderTodayRow() {
    var tbody = $('fu-list-body');
    if (!tbody) return;
    var old = tbody.querySelector('tr.fu-today');
    if (old) old.remove();
    var t = todayRowData();
    if (t) {
      /* a follow-up for today already on file, or added in this consultation: that row says it */
      var day = shownDate(t.date);
      var dup = Array.prototype.some.call(tbody.querySelectorAll('tr:not(.no-data)'), function (r) {
        var c = r.children[1];
        return c && (c.textContent.trim() === day || c.textContent.trim() === t.date);
      });
      if (!dup) {
        tbody.querySelectorAll('tr.no-data').forEach(function (r) { r.remove(); });
        var tr = document.createElement('tr');
        tr.className = 'fu-history fu-today';
        tr.title = 'This consultation, as entered so far - not a follow-up visit';
        tr.innerHTML = '<td></td><td>' + esc(day) + '</td><td>' + esc(t.prac || '-') + '</td><td>' + esc(t.weight) +
          '</td><td>' + esc(t.bp) + '</td><td>-</td><td>' + esc(t.obs) + '</td><td>' + esc(t.method) +
          '</td><td>' + esc(shownDate(t.next)) + '</td><td><span class="fu-today-tag">today</span></td>';
        /* after the visits on file, before the rows added by hand */
        var hist = tbody.querySelectorAll('tr.fu-history');
        var anchor = hist.length ? hist[hist.length - 1].nextSibling : tbody.firstChild;
        tbody.insertBefore(tr, anchor);
      }
    }
    if (!tbody.children.length) {
      tbody.innerHTML = '<tr class="no-data"><td colspan="10" class="no-data">No Data - click "Add Row" to schedule a follow-up.</td></tr>';
    }
    if (typeof fuRenumber === 'function') fuRenumber();
  }
  var todayTimer = null;
  function queueToday() { clearTimeout(todayTimer); todayTimer = setTimeout(renderTodayRow, 250); }

  function wireToday() {
    /* re-add it whenever the table is rebuilt from the server */
    if (typeof window.renderFollowupTable === 'function' && !window.renderFollowupTable.__today) {
      var orig = window.renderFollowupTable;
      window.renderFollowupTable = function () { var r = orig.apply(this, arguments); renderTodayRow(); return r; };
      window.renderFollowupTable.__today = true;
    }
    var page = $('page-consultation');
    if (page) {
      page.addEventListener('change', queueToday);
      page.addEventListener('input', function (e) {
        if (e.target && /^(vs-|method-period|first-appt-date|consult-date)/.test(e.target.id || '')) queueToday();
      });
    }
    var stepper = $('consult-stepper');
    if (stepper) stepper.addEventListener('click', queueToday);
    var save = $('fu-save');
    if (save) save.addEventListener('click', function () { setTimeout(renderTodayRow, 50); });
    var st = document.createElement('style');
    st.textContent = '#fu-list-body tr.fu-today td{background:#fffbeb;color:#92400e}' +
      '#fu-list-body .fu-today-tag{display:inline-block;font-size:10.5px;font-weight:700;letter-spacing:.3px;text-transform:uppercase;' +
      'color:#b45309;background:#fef3c7;border-radius:999px;padding:1px 8px;white-space:nowrap}';
    document.head.appendChild(st);
    renderTodayRow();
  }

  /* ---- 5. FP card (7 Dec 2026) -------------------------------------------
     The paper card's sections 10 Conclusion and 11 Checking and Follow-up
     (fp/forms/fp-card.html), opened from the button on the Follow-up
     scheduling title and filled in from what this consultation holds: the
     method decision, the provider, and her follow-up visits (those on file,
     then the ones added in this consultation but not filed yet). */
  var MATRIX_TO_CARD = { pc: 'pill', pp: 'pill', inj: 'inject', imp: 'implant', cu: 'iud', lng: 'iud',
                         mao: 'natural', mama: 'natural', col: 'natural', bar: 'condom', ccv: 'perm' };
  function cardEligible() {
    var text = val('eligible-methods-text');
    if (!text) return [];
    var cols = window.METHOD_COLS || [];
    var out = [];
    text.split('|').forEach(function (part) {
      var name = part.trim().toLowerCase();
      var col = cols.find(function (c) { return String(c.full).toLowerCase() === name; });
      var k = col && MATRIX_TO_CARD[col.key];
      if (k && out.indexOf(k) < 0) out.push(k);
    });
    return out;
  }
  function cardVisit(f) {
    f = f || {};
    var bp = (f['fu-bp-sys'] || f['fu-bp-dia']) ? (f['fu-bp-sys'] || '?') + '/' + (f['fu-bp-dia'] || '?') : '';
    var dash = function (x) { return x && x !== '-' ? x : ''; };
    return {
      visit_date: f['fu-visit-date'] || '', complaints: f['fua-complaints'] || '',
      weight: f['fu-weight'] ? f['fu-weight'] + ' kg' : '', bp: bp,
      liver: f['fua-liver'] || '', breast: f['fua-breasts'] || '', legs: f['fua-legs'] || '',
      vulva: dash(f['fu-vulva']), cervical: dash(f['fu-cervical']), uterus: dash(f['fu-uterus']), others: f['fu-gyn-others'] || '',
      observations: [f['fu-observations'], f['fua-conclusion']].filter(Boolean).join(' - '),
      method: [f['fu-method-prov'], dash(f['fua-method-period'])].filter(Boolean).join(' - '),
      next_appointment: f['fu-next-appt'] || ''
    };
  }
  function cardData(onFile) {
    var sess = window.FP_SESSION || {};
    var chosenKey = val('chosen-method');
    var name = txt('consult-client-name'), upid = txt('consult-client-upid');
    var visits = (onFile || []).map(function (v) { return v.fields || {}; });
    /* rows added in this consultation and not on file yet */
    document.querySelectorAll('#fu-list-body tr:not(.fu-history):not(.no-data)').forEach(function (tr) {
      if (tr.dataset.fuId || !tr.dataset.fu) return;
      try { visits.push(JSON.parse(tr.dataset.fu)); } catch (e) { /* not a visit row */ }
    });
    visits.sort(function (a, b) { return String(a['fu-visit-date'] || '').localeCompare(String(b['fu-visit-date'] || '')); });
    var post = sess.post ? String(sess.post) : '';
    return {
      who: (name && name !== 'No client selected' ? name : '') + (upid && upid !== '-' ? ' · ' + upid : ''),
      chosen: MATRIX_TO_CARD[chosenKey] || '',
      eligible: cardEligible(),
      offered: selectedText('method-offered'),
      prescriptionDate: val('method-init-date') || val('consult-date'),
      provider: sess.name || '',
      qualification: post ? post.charAt(0).toUpperCase() + post.slice(1) : '',
      firstAppt: val('first-appt-date'),
      visits: visits.map(cardVisit)
    };
  }
  function openCard() {
    var modal = $('fpCardModal'), frame = $('fp-card-frame'), note = $('fp-card-note');
    if (!modal || !frame) return;
    var name = txt('consult-client-name');
    var client = $('fp-card-client');
    if (client) client.textContent = name && name !== 'No client selected' ? '- ' + name : '';
    if (note) note.textContent = 'Reading her follow-up visits...';
    modal.classList.add('open');
    var pid = window.FP_CURRENT_PATIENT_ID;
    var visitsP = (pid && window.FP_API && FP_API.mode !== 'static' && FP_API.getFollowupVisits)
      ? FP_API.getFollowupVisits(pid).then(function (r) { return (r && r.visits) || []; }).catch(function () { return null; })
      : Promise.resolve([]);
    var live = !!(window.FP_API && FP_API.mode !== 'static');
    /* the signed-in provider's name, qualification and drawn signature (users table) */
    var provP = live ? FP_API._get('provider.php').catch(function () { return null; }) : Promise.resolve(null);
    /* the chief complaints recorded in this consultation, for a follow-up line of the same day left without any */
    var consultDate = val('consult-date');
    var complP = (live && pid && FP_API.getComplaints)
      ? FP_API.getComplaints(pid, consultDate).then(function (r) {
          return ((r && (r.rows || r)) || []).map(function (x) { return x && x.label; }).filter(Boolean);
        }).catch(function () { return []; })
      : Promise.resolve([]);
    var loaded = new Promise(function (resolve) {
      frame.onload = function () { resolve(); };
      frame.src = 'forms/fp-card.html?v=20261207c&t=' + Date.now();
    });
    Promise.all([visitsP, loaded, provP, complP]).then(function (res) {
      var onFile = res[0], prov = res[2], compl = res[3] || [];
      var data = cardData(onFile || []);
      if (prov) {
        if (prov.name) data.provider = prov.name;
        if (prov.qualification) data.qualification = prov.qualification;
        data.signature = prov.signature || '';
        data.signatureNote = prov.signature ? '' : 'No signature on file for ' + (prov.name || 'this user') + ' - sign by hand after printing.';
      }
      if (compl.length) {
        data.visits.forEach(function (v) {
          if (!v.complaints && v.visit_date === consultDate) v.complaints = compl.join(', ');
        });
      }
      try { frame.contentWindow.fpCardFill(data); } catch (e) { if (note) note.textContent = 'Could not fill the card in: ' + e.message; return; }
      if (note) {
        note.textContent = onFile === null
          ? 'Her follow-up visits could not be read - the rest is filled in.'
          : data.visits.length + ' follow-up visit' + (data.visits.length === 1 ? '' : 's') + ' filled in. Changes here are not saved - print the card when it is complete.';
      }
    });
  }
  function wireCard() {
    var btn = $('fp-card-btn'), modal = $('fpCardModal');
    if (!btn || !modal || modal.dataset.cardWired) return;
    modal.dataset.cardWired = '1';
    btn.addEventListener('click', openCard);
    var close = function () { modal.classList.remove('open'); };
    ['fp-card-close', 'fp-card-close2'].forEach(function (id) { var b = $(id); if (b) b.addEventListener('click', close); });
    var pr = $('fp-card-print');
    if (pr) pr.addEventListener('click', function () {
      var f = $('fp-card-frame');
      try { f.contentWindow.focus(); f.contentWindow.print(); } catch (e) { /* nothing loaded */ }
    });
  }

  function boot() { wire(); wireToday(); wireCard(); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
  window.FP_FU_MODAL = { prefill: prefill, renderToday: renderTodayRow, openCard: openCard };
})();
