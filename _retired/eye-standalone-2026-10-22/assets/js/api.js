/* =============================================================================
   api.js - Eye-care data-access layer (the one seam between the screens and eye/api/*.php)
   -----------------------------------------------------------------------------
   Same transport rules as fp/assets/js/api.js: every verb funnels through _send/_unwrap, the body is read as
   TEXT and parsed here (a PHP notice printed before the JSON would otherwise show only "Unexpected token '<'"),
   a 401 raises the sign-in banner, and the real server message reaches the screen.

   (The registration form, client-register.js, has its own small transport because it needs the HTTP status of a 409.)
   Unlike FP there is no demo mode: Eye-care exists only inside Medisoft, against the real database.
   ============================================================================= */

var EYE_API = {
  base: 'api',

  async _unwrap(res, path) {
    if (res.status === 401) {
      if (typeof window.eySessionExpired === 'function') window.eySessionExpired();
      var e401 = new Error('Medisoft session expired - sign in again'); e401.code = 'auth'; throw e401;
    }
    var text = await res.text();
    var body;
    try { body = JSON.parse(text); }
    catch (e) {
      var plain = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
      var detail = plain ? plain.slice(0, 180) + (plain.length > 180 ? '...' : '') : 'empty response';
      throw new Error('api/' + path.split('?')[0] + ' returned an error page (HTTP ' + res.status + '): ' + detail);
    }
    if (!body.ok) { var err = new Error(body.error || 'API error'); err.code = body.code || null; err.status = res.status; throw err; }
    return body.data;
  },

  async _send(path, method, payload) {
    var opts = { method: method, credentials: 'same-origin' };
    if (payload !== undefined) { opts.headers = { 'Content-Type': 'application/json' }; opts.body = JSON.stringify(payload); }
    var res;
    try { res = await fetch(this.base + '/' + path, opts); }
    catch (e) { throw new Error('The server could not be reached'); }
    return this._unwrap(res, path);
  },
  _get(path) { return this._send(path, 'GET'); },
  _post(path, payload) { return this._send(path, 'POST', payload || {}); },

  /* ---- reads ---- */
  session()                { return this._get('session.php'); },
  catalogue()              { return this._get('catalogue.php'); },
  worklist(date)           { return this._get('worklist.php?date=' + encodeURIComponent(date)); },
  client(patientId, date)  { return this._get('client.php?patient_id=' + encodeURIComponent(patientId) + '&date=' + encodeURIComponent(date)); },
  record(patientId, date)  { return this._get('visit.php?patient_id=' + encodeURIComponent(patientId) + '&date=' + encodeURIComponent(date)); },
  register(from, to)       { return this._get('register.php?from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to)); },
  patients(q)              { return this._get('patients.php?q=' + encodeURIComponent(q)).then(function (d) { return d.rows || []; }); },
  list(p)                  { return this._get('list.php?' + Object.keys(p).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&')); },
  dashboard(month)         { return this._get('dashboard.php?month=' + encodeURIComponent(month)); },
  appointments(month)      { return this._get('appointments.php?month=' + encodeURIComponent(month)); },
  appointmentsFor(patientId, date) { return this._get('appointments.php?patient_id=' + encodeURIComponent(patientId) + '&date=' + encodeURIComponent(date)); },

  /* ---- writes (each answers the whole record) ---- */
  saveField(patientId, date, field, value) { return this._post('visit.php', { patient_id: patientId, date: date, action: 'field', field: field, value: value }); },
  saveComplaints(patientId, date, complaints, other) { return this._post('complaints.php', { patient_id: patientId, date: date, complaints: complaints, other_symptoms: other }); },
  saveAssessment(patientId, date, items)   { return this._post('assessment.php', { patient_id: patientId, date: date, items: items }); },
  complete(patientId, date)                { return this._post('visit.php', { patient_id: patientId, date: date, action: 'complete' }); },
  reopen(patientId, date)                  { return this._post('visit.php', { patient_id: patientId, date: date, action: 'reopen' }); },
  addToQueue(patientId)                    { return this._post('queue.php', { patient_id: patientId }); },
  bookAppointment(patientId, visitDate, date, type, note) { return this._post('appointments.php', { action: 'book', patient_id: patientId, visit_date: visitDate, date: date, type: type, note: note }); },
  clearAppointment(patientId, visitDate)   { return this._post('appointments.php', { action: 'clear', patient_id: patientId, visit_date: visitDate }); },
  rescheduleAppointment(id, date)          { return this._post('appointments.php', { action: 'reschedule', id: id, date: date }); },
  appointmentStatus(id, status)            { return this._post('appointments.php', { action: 'status', id: id, status: status }); }
};

/* Signed out: one banner, once (same wording as the FP module). */
window.eySessionExpired = function () {
  if (document.getElementById('ey-auth-banner')) return;
  var b = document.createElement('div');
  b.id = 'ey-auth-banner';
  b.className = 'ey-auth-banner';
  b.setAttribute('role', 'alert');
  b.innerHTML = '<b>Your Medisoft session has expired.</b> Nothing more can be saved until you sign in again. ' +
    '<a href="../index.php" target="_blank" rel="noopener">Sign in</a> in a new tab, then come back here and press Refresh.';
  document.body.insertBefore(b, document.body.firstChild);
};
