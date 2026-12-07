/* =============================================================================
   error-guard.js - backend errors are handled, not shown (2026-09-23)
   -----------------------------------------------------------------------------
   Loaded before api.js. Three jobs:

   1. REPORT, don't interrupt. Every backend or script error is sent quietly to
      api/client-log.php (it lands in the server error log tagged
      [hearts360-client], where db/errorlog.php and bin/ubuntu/probe.php find it)
      and kept in window.NCD_ERRORS for the developer console. Nothing blocks
      the screen.

   2. ALERTS that are really error reports ("Backend Error on ...", "Failed to
      ...", "Could not ...") no longer open a blocking dialog:
        - a failed READ is silent - the screen keeps what it had / shows empty;
        - a failed SAVE shows a small toast for a few seconds. This one stays
          visible on purpose: in a clinical record a nurse must never believe a
          prescription or appointment was saved when it was not.
      Ordinary prompts ("Select at least one condition", "No patient selected")
      still use a normal alert - they are instructions, not errors.

   3. Nothing else: retries live in api.js (apiCallRaw), where the request is.
   ============================================================================= */
(function () {
  'use strict';

  var LOG_URL = 'api/client-log.php';
  var sent = {}, queue = [], timer = null;
  window.NCD_ERRORS = window.NCD_ERRORS || [];

  /* ---- 1. quiet reporting (batched, de-duplicated, never throws) ---- */
  function report(kind, detail) {
    try {
      var item = { kind: kind, detail: String(detail || '').slice(0, 800), page: location.hash || location.pathname, at: new Date().toISOString() };
      window.NCD_ERRORS.push(item);
      if (window.NCD_ERRORS.length > 200) window.NCD_ERRORS.shift();
      if (window.console && console.warn) console.warn('[ncd] ' + kind + ': ' + item.detail);
      var key = kind + '|' + item.detail;
      if (sent[key]) return;                 // same error once per page load
      sent[key] = 1;
      queue.push(item);
      clearTimeout(timer);
      timer = setTimeout(flush, 1500);
    } catch (e) { /* reporting must never become an error itself */ }
  }
  function flush() {
    if (!queue.length) return;
    var batch = queue.splice(0, 20);
    try {
      var body = JSON.stringify({ errors: batch });
      if (navigator.sendBeacon) { navigator.sendBeacon(LOG_URL, new Blob([body], { type: 'application/json' })); }
      else { fetch(LOG_URL, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, credentials: 'same-origin', keepalive: true }).catch(function () {}); }
    } catch (e) {}
  }
  window.addEventListener('pagehide', flush);
  window.ncdReportError = report;

  /* ---- a small toast, only for saves that did not go through ---- */
  var box = null;
  function toast(text) {
    try {
      if (!box) {
        box = document.createElement('div');
        box.setAttribute('role', 'status');
        box.setAttribute('aria-live', 'polite');
        box.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:99999;max-width:360px;display:flex;flex-direction:column;gap:8px;pointer-events:none';
        document.body.appendChild(box);
      }
      var t = document.createElement('div');
      t.style.cssText = 'background:#1e293b;color:#fff;border-left:4px solid #f59e0b;border-radius:8px;padding:10px 14px;font:13px/1.35 system-ui,sans-serif;box-shadow:0 6px 18px rgba(15,23,42,.25);opacity:0;transition:opacity .2s';
      t.textContent = text;
      box.appendChild(t);
      requestAnimationFrame(function () { t.style.opacity = '1'; });
      setTimeout(function () { t.style.opacity = '0'; setTimeout(function () { t.remove(); }, 250); }, 6000);
    } catch (e) {}
  }
  window.ncdToast = toast;
  /* a save that failed even after api.js retried it: logged, and a short toast */
  window.ncdSaveFailed = function (detail) { report('write', detail); toast(saveText()); };

  /* ---- 2. alerts that are error reports ---- */
  var nativeAlert = window.alert ? window.alert.bind(window) : function () {};
  var READ_ERR  = /^backend error on |could not load|could not reach the server to load/i;
  var WRITE_ERR = /^(error:|failed to |could not (save|create|send|remove|update|reach the server to (save|create))|server error|database unavailable|failed\b)/i;
  window.alert = function (msg) {
    var m = String(msg == null ? '' : msg);
    if (READ_ERR.test(m)) { report('read', m); return; }                       // silent
    if (WRITE_ERR.test(m) || /could not save|may not persist/i.test(m)) {
      report('write', m);
      toast(saveText());
      return;
    }
    return nativeAlert(m);                                                      // instructions keep their dialog
  };
  function saveText() {
    var L = (window.ncdCurrentLanguage && window.ncdCurrentLanguage()) || 'en';
    return { fr: "Non enregistré - réessayez dans un instant.",
             rw: 'Ntibyabitswe - ongera ugerageze mu kanya.' }[L] || 'Not saved - please try again in a moment.';
  }

  /* ---- script errors: logged, never shown ---- */
  window.addEventListener('error', function (e) {
    if (e && e.message) report('script', e.message + (e.filename ? ' @ ' + e.filename.split('/').pop() + ':' + e.lineno : ''));
  });
  window.addEventListener('unhandledrejection', function (e) {
    var r = e && e.reason;
    report('promise', r && r.message ? r.message : String(r));
    try { e.preventDefault(); } catch (x) {}
  });
})();

/* =============================================================================
   Selected visit date on EVERY module request (2026-09-28)
   -----------------------------------------------------------------------------
   The worklist can be parked on any day. api.js already adds visit_date to the
   writes it sends, but several screens call fetch('api/...') directly (acts,
   consultations, insurance, trends...) and all reads went out without it, so
   the server filled in its own today. Here every request to this module's
   api/ folder carries ?visit_date=<selected day>: writes are stored on that
   day and "today's" lists (acts, labs, POC tests, diagnoses, complaints,
   consumables) show that day's records. Requests elsewhere are untouched.
   ========================================================================== */
(function () {
  if (!window.fetch || window.__ncdVisitDateFetch) { return; }
  window.__ncdVisitDateFetch = true;
  var nativeFetch = window.fetch.bind(window);
  function selectedDay() {
    try {
      var d = (typeof window.getWorklistDate === 'function') ? String(window.getWorklistDate() || '') : '';
      return /^\d{4}-\d{2}-\d{2}$/.test(d) ? d : '';
    } catch (e) { return ''; }
  }
  window.fetch = function (input, init) {
    try {
      var day = selectedDay();
      var url = (typeof input === 'string') ? input : (input && input.url) || '';
      if (day && typeof input === 'string' && /(^|\/)api\/[^?#]*\.php/.test(url) && !/[?&]visit_date=/.test(url)) {
        var u = new URL(url, window.location.href);
        if (u.origin === window.location.origin) {
          u.searchParams.set('visit_date', day);
          input = u.pathname + u.search + u.hash;
        }
      }
    } catch (e) { /* never block a request because of this */ }
    return nativeFetch(input, init);
  };
})();
