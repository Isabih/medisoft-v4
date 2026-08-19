/* =============================================================================
   ANC Worklists — api.js
   The browser's only link to the PHP backend. Everything the app knows about
   HTTP lives here; app.js calls these methods and never touches fetch().

   Replaces the old assets/js/data.js: `ANCData` starts empty and is filled by
   ANCApi.bootstrap() at start-up, keeping the exact same shapes so logic.js is
   unchanged.
   ========================================================================== */

/** Populated by app.js during boot. Same structure the old data.js exported. */
window.ANCData = { patients: [], facility: '', facilities: [] };

const ANCApi = (() => {
  // Resolve /ANC/api/ from wherever index.html is served, so the module works
  // under any folder name without configuration.
  const BASE = window.location.pathname.replace(/\/[^/]*$/, '/') + 'api/';

  // Pretty URLs need mod_rewrite. If the first attempt comes back as anything
  // but JSON we assume rewriting is off and fall back to index.php?r=... for
  // the rest of the session.
  let prettyUrls = true;

  const routeUrl = (route, pretty) =>
    pretty ? BASE + route : BASE + 'index.php?r=' + encodeURIComponent(route);

  async function request(route, options) {
    const modes = prettyUrls ? [true, false] : [false];
    let lastError = null;

    for (const pretty of modes) {
      const url = routeUrl(route, pretty);
      let res;
      try {
        res = await fetch(url, options);
      } catch (networkError) {
        throw new Error(
          'Cannot reach the server at ' + url + '. Is Apache running in XAMPP?'
        );
      }

      const text = await res.text();
      let body;
      try {
        body = JSON.parse(text);
      } catch (notJson) {
        // Apache answered instead of the API (404 page, PHP notice, …).
        lastError = new Error(
          'The API did not return JSON (HTTP ' + res.status + ' from ' + url + ').'
        );
        if (pretty) { prettyUrls = false; continue; }   // retry without rewriting
        throw lastError;
      }

      const message = (body && body.error && body.error.message) || ('HTTP ' + res.status);

      // The request reached PHP but the rewrite gave it a path it could not
      // route. The query-string form always resolves, so try that before
      // giving up — otherwise a rewrite quirk looks like a dead backend.
      if (pretty && res.status === 404 && /No API route matches/i.test(message)) {
        prettyUrls = false;
        lastError = new Error(message);
        continue;
      }

      if (!pretty) prettyUrls = false;                  // remember what worked
      if (!res.ok) throw new Error(message);
      return body;
    }

    throw lastError || new Error('The request could not be completed.');
  }

  const post = (route, payload) => request(route, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload || {}),
  });

  return {
    /** Everything the app needs to render: register, follow-up log, identity. */
    bootstrap: () => request('bootstrap'),

    health: () => request('health'),

    /** Log a follow-up action. Resolves to the stored action. */
    addFollowup: (patientId, type, outcome, note) =>
      post('followups', { patientId, type, outcome, note }),

    /** Assign a CHW. Resolves to { assignment, action }. */
    assignChw: (patientId, chw, note) =>
      post('chw-assignments', { patientId, chw, note }),

    /** Close the open CHW assignment. Resolves to { action }. */
    closeChw: (patientId) =>
      post('chw-assignments/' + encodeURIComponent(patientId) + '/close', {}),

    /** Queue an SMS. Resolves to { smsId, action }. */
    queueSms: (patientId, to, phone, text) =>
      post('sms', { patientId, to, phone, text }),

    /** Move a woman's next appointment. Resolves to { patientId, nextVisit }. */
    reschedule: (patientId, date) =>
      post('appointments', { patientId, date }),
  };
})();
