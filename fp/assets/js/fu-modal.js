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
    fillIfEmpty('fu-next-appt', val('first-appt-date'));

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

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', wire);
  else wire();
  window.FP_FU_MODAL = { prefill: prefill };
})();
