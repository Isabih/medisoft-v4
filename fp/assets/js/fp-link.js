/* =============================================================================
   fp-link.js - "Start consultation" for FP-registered clients (screen side)
   -----------------------------------------------------------------------------
   The FP registration form is the full Medisoft registration (fp-register.js ->
   api/registry.php): the client is created in the Medisoft patients register,
   in the FP tables and in today's FP queue in one go. Nothing is left to
   complete, so this file only has to open the consultation:

     FPLink.start(row, btn)   "Start consultation" on an FP Registrations row:
                              puts the client in today's FP queue (if she is not
                              there yet) and opens the consultation.
     FPLink.open(client)      open the consultation for the `client` object the
                              registration (or start) answer carries.

   A registration made by an OLDER version of this feature that never reached
   Medisoft is answered with a clear message (409 not_linked): register the
   client again with the full form and the old entry is completed.

   Endpoint: api/registry-link.php.
   ============================================================================= */
(function (global) {
  'use strict';

  function toast(msg, kind) { if (typeof global.showToast === 'function') global.showToast(msg, kind || 'success'); }

  /* keeps the HTTP status and the error body (a 409 carries a code) */
  function call(method, path, body) {
    var opt = { method: method, credentials: 'same-origin', headers: {} };
    if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch('api/' + path, opt).then(function (r) {
      if (r.status === 401 && typeof global.fpSessionExpired === 'function') global.fpSessionExpired();
      return r.json().catch(function () { return null; }).then(function (j) {
        return { status: r.status, ok: r.ok && !!j && j.ok !== false, body: j || {} };
      });
    }).catch(function () { return { status: 0, ok: false, body: { error: 'Could not reach the server.' } }; });
  }

  function refreshRegistrations() {
    if (typeof global.fprLoad === 'function' && global.FPR_STATE) { global.FPR_STATE.loading = false; global.fprLoad(); }
  }

  function open(c) {
    if (!c || typeof global.openConsultationFor !== 'function') return;
    global.openConsultationFor({
      patientId: c.patientId, upid: c.upid, name: c.name, age: c.age, sex: c.sex,
      contact: c.contact, visitCode: c.visitCode
    });
  }

  function start(row, btn) {
    if (!row || !row.id) return Promise.resolve();
    if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.textContent = 'Opening…'; }
    function done() { if (btn) { btn.disabled = false; btn.textContent = btn.dataset.label || 'Start consultation'; } }
    return call('POST', 'registry-link.php?action=start', { id: row.id }).then(function (res) {
      done();
      if (!res.ok) { toast(res.body.error || 'Could not start the consultation.', 'error'); return; }
      var c = res.body.data || {};
      var q = c.queue || {};
      toast(c.name + (q.queued ? ' added to today\'s FP queue (#' + q.token + ').' : ' is already in today\'s FP queue (#' + q.token + ').'), 'success');
      refreshRegistrations();
      open(c);
    });
  }

  global.FPLink = { start: start, open: open };
})(window);
