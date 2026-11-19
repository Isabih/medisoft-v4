/* =============================================================================
   mat-api.js — the Medisoft data layer for the Maternity Dashboard (6 Oct 2026).
   Replaces the reference app's api.js (localhost/maternity). Same method names, so
   mat-dash.js (the reference app.js) runs unchanged on Medisoft data:
     bootstrap()   -> care/api/maternity_register.php  (read only; the reference contract)
     fuBootstrap() -> an empty follow-up log (Medisoft has no CHW/SMS follow-up log)
     every write   -> refused with a message: those facts are recorded in the woman's
                      maternity record (decision 6 Oct: deep links, not duplicate forms)
   ========================================================================== */
window.MATData = { patients: [], facility: '', facilities: [] };

const MATApi = (() => {
  const REGISTER = 'api/maternity_register.php';
  const RECORD = '../maternity/maternity.php';
  const today = () => { const n = new Date(); return new Date(n.getTime() - n.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };

  async function bootstrap() {
    let res;
    try { res = await fetch(REGISTER + '?x=' + Date.now(), { credentials: 'same-origin' }); }
    catch (e) { throw new Error('Cannot reach the Medisoft server.'); }
    if (res.status === 401) throw new Error('Your Medisoft session has expired — log in again.');
    const text = await res.text();
    let body; try { body = JSON.parse(text); } catch (e) { throw new Error('The register API did not return JSON (HTTP ' + res.status + ').'); }
    if (body.status !== 'success') throw new Error(body.message || 'The register could not be read.');
    return { facility: body.facility || '', facilities: body.facility ? [body.facility] : [], patients: body.patients || [], user: { name: '', role: '' }, counts: body.counts, window: body.window, asOf: body.asOf };
  }

  /** Where a fact is recorded in Medisoft — the dashboard never writes. */
  function recordUrl(patientId, tab) {
    const hash = { delivery: '#v-delivery', referral: '#v-discharge', pnc: '#v-postnatals', appt: '#v-postnatals', fp: '#v-postpartum' }[tab] || '';
    return RECORD + '?client_id=' + encodeURIComponent(patientId) + '&service=5&date=' + today() + hash;
  }
  const refuse = (what, patientId, tab) => Promise.reject(new Error(what + ' is recorded in her maternity record, not here — open the record.'));

  return {
    bootstrap,
    health: () => bootstrap().then((b) => ({ ok: true, ancWomen: b.patients.length })),
    recordUrl,
    recordDelivery: (pid) => refuse('A delivery', pid, 'delivery'),
    recordReferral: (pid) => refuse('A transfer', pid, 'referral'),
    recordPncVisit: (pid) => refuse('A postnatal check', pid, 'pnc'),
    setPncAppointment: (pid) => refuse('The next consultation date', pid, 'appt'),
    setFpEnrollment: (pid) => refuse('Family planning', pid, 'fp'),
    fuBootstrap: () => Promise.resolve({ followups: {}, chwAssignments: {} }),
    addFollowup: () => Promise.reject(new Error('Follow-up actions are not kept in Medisoft yet.')),
    assignChw: () => Promise.reject(new Error('CHW assignment is not kept in Medisoft yet.')),
    closeChw: () => Promise.reject(new Error('CHW assignment is not kept in Medisoft yet.')),
    queueSms: () => Promise.reject(new Error('SMS is not connected in Medisoft yet.')),
  };
})();
