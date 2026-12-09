/* =============================================================================
   consult-guide.js - "Complete this patient" guide (7 Dec 2026)
   -----------------------------------------------------------------------------
   Once the vital signs are saved, a guide bar opens under the consultation
   stepper. It lists every stage that has no green check yet - with its count
   of missing required fields, or "no data" when nothing has been entered - and
   a Continue button that opens the next unfinished stage and puts the cursor
   in its first empty required field. It follows the stepper live: a stage
   leaves the list as soon as its check appears, and when everything required
   is done the button becomes "Complete Consultation".

   Transfer is listed as optional: it is only for clients being sent elsewhere,
   so Continue never takes the nurse there and it does not count as a step left.

   Reads the stepper's own state (the .completed class and the amber badges set
   by updateConsultationTabCompletion in consultation.js), so the guide and the
   stepper can never disagree. Changes nothing in the form or the database.
   ============================================================================= */
(function () {
  'use strict';

  var OPTIONAL = { transfer: true };
  var open = false;
  var openFor = null;          // patient the guide was opened for
  var bar = null;

  function stages() {
    return Array.prototype.slice.call(document.querySelectorAll('#consult-stepper .stage'));
  }
  function stageLabel(btn) {
    var b = btn.querySelector('.stage-info b');
    return b ? b.textContent.trim() : btn.dataset.stage;
  }
  function stageMissing(btn) {
    var badge = btn.querySelector('.stage-badge.warn');
    if (!badge) return null;
    var n = parseInt(badge.textContent, 10);
    return isNaN(n) ? '!' : n;
  }
  function pending() {
    return stages().filter(function (b) { return !b.classList.contains('completed'); }).map(function (b) {
      return { key: b.dataset.stage, num: (b.querySelector('.stage-num') || {}).textContent || '',
               label: stageLabel(b), missing: stageMissing(b), optional: !!OPTIONAL[b.dataset.stage] };
    });
  }
  function currentPatient() { return window.FP_CURRENT_PATIENT_ID || null; }

  /* required, relevant, still-empty fields of one stage - same rules as the stepper badges */
  function missingFieldsOf(stageKey) {
    if (typeof CONSULT_STAGES === 'undefined') return [];
    var st = CONSULT_STAGES.find(function (s) { return s.key === stageKey; });
    if (!st) return [];
    var out = [];
    st.panes.forEach(function (paneKey) {
      var pane = document.querySelector('#page-consultation .fp-form-pane[data-tab="' + paneKey + '"]');
      if (!pane) return;
      pane.querySelectorAll('.field').forEach(function (f) {
        if (f.querySelector('label.req') && f.querySelector('input, select, textarea')
            && (typeof isConsultFieldRelevant !== 'function' || isConsultFieldRelevant(f))
            && typeof requiredControlValue === 'function' && !requiredControlValue(f)) out.push(f);
      });
    });
    return out;
  }

  function goTo(stageKey) {
    if (typeof activateStage !== 'function') return;
    activateStage(stageKey);
    var first = missingFieldsOf(stageKey)[0];
    if (!first) return;
    try {
      if (typeof CONSULT_VIEW_MODE !== 'undefined' && CONSULT_VIEW_MODE === 'focus' && typeof stageSectionPairs === 'function') {
        var pairs = stageSectionPairs(stageKey);
        var i = pairs.findIndex(function (p) { return p.body.contains(first); });
        if (i > -1) showFocusSection(stageKey, i);
      }
      if (typeof expandSectionFor === 'function') expandSectionFor(first);
    } catch (e) { /* layout helpers are a convenience */ }
    setTimeout(function () {
      first.scrollIntoView({ behavior: 'smooth', block: 'center' });
      var c = first.querySelector('input, select, textarea');
      if (c) c.focus({ preventScroll: true });
    }, 60);
  }

  function nextTarget(list) {
    var active = (document.querySelector('#consult-stepper .stage.active') || {}).dataset;
    active = active ? active.stage : null;
    var req = list.filter(function (s) { return !s.optional; });
    if (!req.length) return null;
    /* the first unfinished stage AFTER the one on screen, else the first one overall */
    var order = stages().map(function (b) { return b.dataset.stage; });
    var ai = order.indexOf(active);
    var after = req.filter(function (s) { return order.indexOf(s.key) > ai; });
    var cur = req.find(function (s) { return s.key === active; });
    if (cur && typeof cur.missing === 'number' && cur.missing > 0) return cur;   // finish this one first
    return after[0] || req[0];
  }

  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function render() {
    if (!open) return;
    if (openFor !== currentPatient()) { hide(); return; }       // another client was opened
    if (!bar) {
      bar = document.createElement('div');
      bar.id = 'fp-consult-guide';
      bar.setAttribute('role', 'status');
      var stepper = document.getElementById('consult-stepper');
      if (!stepper) return;
      stepper.parentNode.insertBefore(bar, stepper.nextSibling);
      bar.addEventListener('click', onClick);
    }
    var list = pending();
    var req = list.filter(function (s) { return !s.optional; });
    var next = nextTarget(list);
    var chips = list.map(function (s) {
      var tag = s.optional ? 'optional' : (s.missing === null ? 'no data' : s.missing + ' missing');
      return '<button type="button" class="fcg-chip' + (s.optional ? ' opt' : '') + '" data-go="' + esc(s.key) + '">' +
             '<span class="fcg-n">' + esc(s.num) + '</span>' + esc(s.label) + '<span class="fcg-tag">' + esc(tag) + '</span></button>';
    }).join('');
    var head = req.length
      ? '<b>Complete this patient</b><span class="fcg-sub">' + req.length + ' step' + (req.length === 1 ? '' : 's') + ' without a check mark</span>'
      : '<b>All steps checked</b><span class="fcg-sub">ready to complete the consultation</span>';
    var action = next
      ? '<button type="button" class="fcg-go" data-go="' + esc(next.key) + '">Continue: ' + esc(next.label) + ' ›</button>'
      : '<button type="button" class="fcg-go done" data-complete="1">Complete Consultation</button>';
    bar.className = req.length ? '' : 'all-done';
    bar.innerHTML =
      '<div class="fcg-head">' + head + '</div>' +
      '<div class="fcg-chips">' + chips + '</div>' +
      '<div class="fcg-actions">' + action +
      '<button type="button" class="fcg-x" data-close="1" title="Hide this guide" aria-label="Hide">×</button></div>';
  }

  function onClick(e) {
    var t = e.target.closest('button');
    if (!t) return;
    if (t.dataset.close) { hide(); return; }
    if (t.dataset.complete) { var cb = document.getElementById('consult-complete-btn'); if (cb) cb.click(); return; }
    if (t.dataset.go) goTo(t.dataset.go);
  }

  function show() {
    open = true;
    openFor = currentPatient();
    render();
  }
  function hide() {
    open = false;
    if (bar) { bar.remove(); bar = null; }
  }

  /* follow the stepper: badges, checks and the active stage all live there */
  function watch() {
    var stepper = document.getElementById('consult-stepper');
    if (!stepper || stepper.dataset.guideWatch) return;
    stepper.dataset.guideWatch = '1';
    var queued = false;
    new MutationObserver(function () {
      if (!open || queued) return;
      queued = true;
      setTimeout(function () { queued = false; render(); }, 80);
    }).observe(stepper, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
  }

  /* ---- Next button (7 Dec 2026) ------------------------------------------
     "Next" used to walk every stage in order, including the ones already
     checked. Within a stage it still pages through the sections (focus view);
     when it leaves the stage it now jumps to the next stage WITHOUT a check
     mark (the optional Transfer excepted), at its first empty required field.
     With nothing left unchecked it says so and points at Complete
     Consultation instead of moving on. */
  function nextUnchecked() {
    var order = stages();
    var active = (document.querySelector('#consult-stepper .stage.active') || {}).dataset;
    var ai = order.findIndex(function (b) { return active && b.dataset.stage === active.stage; });
    var open = function (b) { return !b.classList.contains('completed') && !OPTIONAL[b.dataset.stage]; };
    var after = order.slice(ai + 1).filter(open);
    var before = order.slice(0, Math.max(ai, 0)).filter(open);
    var hit = after[0] || before[0];
    return hit ? hit.dataset.stage : null;
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-tab-next]');
    if (!btn || typeof activateStage !== 'function') return;
    var stage = (document.querySelector('#consult-stepper .stage.active') || {}).dataset;
    stage = stage ? stage.stage : null;
    if (!stage) return;
    /* still sections left in this stage: let the normal Next page to the next one */
    try {
      if (typeof CONSULT_VIEW_MODE !== 'undefined' && CONSULT_VIEW_MODE === 'focus' && typeof stageSectionPairs === 'function') {
        var idx = (typeof CONSULT_FOCUS !== 'undefined' && CONSULT_FOCUS[stage]) || 0;
        if (idx < stageSectionPairs(stage).length - 1) return;
      }
    } catch (err) { return; }

    e.preventDefault();
    e.stopImmediatePropagation();
    var target = nextUnchecked();
    if (!target || target === stage) {
      if (target === stage) { goTo(stage); return; }        /* only this one is left: to its first empty field */
      if (typeof showConsultationToast === 'function') {
        showConsultationToast('Every step is checked - press Complete Consultation to finish.', 'success');
      }
      var cb = document.getElementById('consult-complete-btn');
      if (cb) {
        cb.classList.remove('fcg-pulse'); void cb.offsetWidth; cb.classList.add('fcg-pulse');
        cb.focus({ preventScroll: true });
      }
      return;
    }
    if (typeof CONSULT_FOCUS !== 'undefined') CONSULT_FOCUS[target] = 0;
    goTo(target);
  }, true);

  document.addEventListener('fp:vitals-saved', function () {
    watch();
    show();
    /* straight on to the next unfinished step, as if the nurse pressed Continue */
    var n = nextTarget(pending());
    if (n && n.key !== 'vitals') setTimeout(function () { goTo(n.key); }, 150);
  });
  document.addEventListener('DOMContentLoaded', watch);

  var st = document.createElement('style');
  st.textContent =
    '#fp-consult-guide{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:8px 0 4px;padding:9px 12px;' +
      'border:1px solid #bfd6f6;background:var(--primary-light,#e1ecf9);border-radius:10px;font-size:13.5px}' +
    '#fp-consult-guide.all-done{border-color:#b7e3c4;background:#e9f7ee}' +
    '#fp-consult-guide .fcg-head{display:flex;flex-direction:column;line-height:1.25;min-width:150px}' +
    '#fp-consult-guide .fcg-head b{color:#0f172a;font-size:14px}' +
    '#fp-consult-guide .fcg-sub{color:#475569;font-size:12px}' +
    '#fp-consult-guide .fcg-chips{display:flex;gap:6px;flex-wrap:wrap;flex:1}' +
    '#fp-consult-guide .fcg-chip{display:inline-flex;align-items:center;gap:6px;border:1px solid #c9d8ee;background:#fff;' +
      'border-radius:999px;padding:3px 10px 3px 4px;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer}' +
    '#fp-consult-guide .fcg-chip:hover{border-color:var(--primary,#2c7be5)}' +
    '#fp-consult-guide .fcg-chip.opt{color:#64748b;border-style:dashed}' +
    '#fp-consult-guide .fcg-n{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:50%;' +
      'background:var(--primary,#2c7be5);color:#fff;font-size:11px}' +
    '#fp-consult-guide .fcg-chip.opt .fcg-n{background:#94a3b8}' +
    '#fp-consult-guide .fcg-tag{font-weight:600;font-size:11px;color:#b45309;background:#fff4e0;border-radius:999px;padding:0 7px}' +
    '#fp-consult-guide .fcg-chip.opt .fcg-tag{color:#64748b;background:#f1f5f9}' +
    '#fp-consult-guide .fcg-actions{display:flex;align-items:center;gap:6px;margin-left:auto}' +
    '#fp-consult-guide .fcg-go{border:0;border-radius:8px;padding:7px 14px;font-weight:700;font-size:13px;cursor:pointer;' +
      'background:var(--primary,#2c7be5);color:#fff;white-space:nowrap}' +
    '#fp-consult-guide .fcg-go.done{background:#16a34a}' +
    '@keyframes fcgPulse{0%{box-shadow:0 0 0 0 rgba(22,163,74,.55)}100%{box-shadow:0 0 0 14px rgba(22,163,74,0)}}' +
    '#consult-complete-btn.fcg-pulse{animation:fcgPulse .9s ease-out 3}' +
    '#fp-consult-guide .fcg-x{border:0;background:transparent;font-size:20px;line-height:1;color:#64748b;cursor:pointer;padding:2px 6px}';
  document.head.appendChild(st);

  window.FP_CONSULT_GUIDE = { show: function () { watch(); show(); }, hide: hide, render: render };
})();
