/* fp/assets/js/transfer.js - the "Transfer" stage of the Family Planning consultation (16 Nov 2026).
   Same two transfers as the other services (OPD, HEARTS360):
   - Internal transfer: service to send the client to + a reason -> APIs/opd/internal_transfer.php (puts the client in that
     service's queue for the visit date and logs it); sender = Family Planning (service 4).
   - E-transfer: the OPD referral form (transfert/referral_embed.php), opened over this page; it saves through
     transfert/api/insert_referral.php exactly like OPD. */
(function () {
  'use strict';
  var FROM_SERVICE = 4, EXCLUDED = [4, 12, 16, 17];
  var loaded = false, busy = false;
  function $(id) { return document.getElementById(id); }
  function client() { return window.FP_CURRENT_PATIENT_ID || ''; }
  function visitDate() {
    var v = $('consult-date') && $('consult-date').value;
    return v || (typeof fpTodayISO === 'function' ? fpTodayISO() : new Date().toISOString().slice(0, 10));
  }
  function msg(text, kind) {
    var m = $('fpx-msg'); if (!m) return;
    m.hidden = !text; m.textContent = text || '';
    m.className = 'fpx-msg ' + (kind === 'err' ? 'err' : 'ok');
  }
  function who() {
    var w = $('fpx-client'); if (!w) return;
    var n = ($('consult-client-name') && $('consult-client-name').textContent || '').trim();
    w.textContent = client() ? [n, 'Patient ID ' + client()].filter(Boolean).join(' · ') : 'No client selected yet';
  }
  function loadServices() {
    if (loaded) return Promise.resolve();
    return fetch('../app/api/get_services.php', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
      var rows = (res && res.data || []).filter(function (s) { return EXCLUDED.indexOf(Number(s.id)) < 0; })
        .sort(function (a, b) { return String(a.service).localeCompare(String(b.service)); });
      $('fpx-to').innerHTML = '<option value="">Select Service</option>' + rows.map(function (s) {
        return '<option value="' + Number(s.id) + '">' + String(s.service).replace(/[&<>"]/g, '') + '</option>';
      }).join('');
      loaded = true;
    });
  }
  function submit() {
    if (busy) return;
    var to = $('fpx-to').value, reason = $('fpx-reason').value.trim();
    if (!client()) { msg('Choose a client first.', 'err'); return; }
    if (!to) { msg('Choose the service to send this client to.', 'err'); return; }
    if (!reason) { msg('A reason is required for every transfer.', 'err'); return; }
    var body = new URLSearchParams({ client_id: String(client()), from_service_id: String(FROM_SERVICE), to_service_id: to, transfer_date: visitDate(), reason: reason });
    var go = $('fpx-go'); busy = true; go.disabled = true; msg('Saving...', 'ok');
    fetch('../APIs/opd/internal_transfer.php', { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        busy = false; go.disabled = false;
        if (res && res.status === 'success') { msg(res.message || 'The client was sent to the other service.', 'ok'); $('fpx-reason').value = ''; }
        else msg('Transfer NOT done: ' + ((res && res.message) || 'the server refused it.'), 'err');
      })
      .catch(function () { busy = false; go.disabled = false; msg('Transfer NOT done: the server could not be reached.', 'err'); });
  }
  function closeRef() { var o = $('fpxRefOv'); if (o) o.remove(); document.body.style.overflow = ''; }
  function openRef() {
    if (!client()) { alert('Choose a client first.'); return; }
    closeRef();
    var ov = document.createElement('div');
    ov.id = 'fpxRefOv';
    ov.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(15,23,42,.55);';
    var fr = document.createElement('iframe');
    fr.title = 'E-transfer';
    fr.src = '../transfert/referral_embed.php?client_id=' + encodeURIComponent(client()) + '&date=' + encodeURIComponent(visitDate()) + '&service=' + FROM_SERVICE;
    fr.style.cssText = 'width:100%;height:100%;border:0;background:transparent;';
    ov.appendChild(fr);
    document.body.appendChild(ov);
    document.body.style.overflow = 'hidden';
  }
  window.addEventListener('message', function (ev) {
    if (ev.origin !== window.location.origin || !ev.data || !ev.data.hzReferral) return;
    if (ev.data.hzReferral === 'closed') closeRef();
    if (ev.data.hzReferral === 'saved') setTimeout(closeRef, 1200);
  });
  document.addEventListener('click', function (e) {
    var t = e.target; if (!t || !t.closest) return;
    if (t.closest('#fpx-go')) { submit(); return; }
    if (t.closest('#fpx-eref')) { openRef(); return; }
    if (t.closest('#consult-stepper .stage[data-stage="transfer"]')) {
      who(); msg('');
      loadServices().catch(function () { msg('The list of services could not be loaded.', 'err'); });
    }
  });
  document.addEventListener('DOMContentLoaded', function () { who(); });
})();
