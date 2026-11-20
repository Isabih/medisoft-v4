/* =============================================================================
   anc-api.js — the Medisoft data layer for the ANC Dashboard / Appointments / Reports (6 Oct 2026).
   Replaces the reference app's api.js (localhost/anc). Same method names, so anc-dash.js (the
   reference app.js) runs unchanged on Medisoft data:
     bootstrap()    -> care/api/anc_dashboard.php   (read only; the reference patients[] contract)
     fuBootstrap()  -> care/api/anc_followup.php?action=log
     addFollowup / assignChw / closeChw / queueSms / reschedule -> POST care/api/anc_followup.php
                       (tables anc_fu_actions · anc_chw_assignments · anc_sms_queue — anc/db/2026-10-anc-followup-log.sql)
     recordUrl()    -> the woman's ANC record (cpn/cpn.php) on a given sub-tab — the facts themselves
                       (visits, vitals, labs, next visit) are recorded there, never here.
   ========================================================================== */
window.ANCData = { patients: [], facility: '', facilities: [] };

const ANCApi = (() => {
  const REGISTER = 'api/anc_dashboard.php';
  const FOLLOWUP = 'api/anc_followup.php';
  const RECORD = '../cpn/cpn.php';
  const today = () => { const n = new Date(); return new Date(n.getTime() - n.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

  async function call(url, options) {
    let res;
    try { res = await fetch(url, Object.assign({ credentials: 'same-origin' }, options || {})); }
    catch (e) { throw new Error('Cannot reach the Medisoft server.'); }
    if (res.status === 401) throw new Error('Your Medisoft session has expired — log in again.');
    const text = await res.text();
    let body; try { body = JSON.parse(text); } catch (e) { throw new Error('The server did not return JSON (HTTP ' + res.status + ').'); }
    if (!res.ok || body.status === 'error') throw new Error(body.message || ('HTTP ' + res.status));
    return body;
  }
  const post = (action, payload) => call(FOLLOWUP + '?action=' + action, {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload || {}),
  });

  async function bootstrap(date) {
    // the reference's /bootstrap carried the follow-up log too; here it is a second, non-fatal call
    const dateParam = date ? '&date=' + encodeURIComponent(date) : '';
    const [body, fu] = await Promise.all([call(REGISTER + '?x=' + Date.now() + dateParam), fuBootstrap().catch(() => ({ followups: {}, chwAssignments: {}, missing: true }))]);
    return { facility: body.facility || '', facilities: body.facility ? [body.facility] : [], patients: body.patients || [],
             user: { name: (window.HZ_USER || ''), role: '' }, counts: body.counts, window: body.window, asOf: body.asOf,
             followups: fu.followups || {}, chwAssignments: fu.chwAssignments || {}, missing: !!fu.missing };
  }
  const fuBootstrap = () => call(FOLLOWUP + '?action=log&x=' + Date.now());

  /** Where a fact is recorded in Medisoft: the woman's ANC record, on a sub-tab. */
  function recordUrl(patientId, tab) {
    const hash = { patient: '#tab-patient', consultation: '#tab-consultation', investigation: '#tab-investigation', treatment: '#tab-treatment',
                   followup: '#tab-followup', appt: '#tab-followup', vaccination: '#tab-vaccination', discharge: '#tab-discharge' }[tab] || '';
    return RECORD + '?client_id=' + encodeURIComponent(patientId) + '&service=2&date=' + today() + hash;
  }

  /** Today's consultation for a woman in the queue (the care modal on cpn.php). */
  const careUrl = (patientId, date) => RECORD + '?service=2&client_id=' + encodeURIComponent(patientId) + '&date=' + encodeURIComponent(date || today());

  return {
    bootstrap, careUrl,
    health: () => bootstrap().then((b) => ({ ok: true, women: b.patients.length })),
    recordUrl,
    fuBootstrap,
    addFollowup: (patientId, type, outcome, note) => post('add', { patientId, type, outcome, note }),
    assignChw: (patientId, chw, note) => post('chw', { patientId, chw, note }),
    closeChw: (patientId) => post('chw_close', { patientId }),
    queueSms: (patientId, to, phone, text) => post('sms', { patientId, to, phone, text }),
    reschedule: (patientId, date) => post('reschedule', { patientId, date }),
  };
})();
