/* =============================================================================
   api.js - FP data-access layer (backend bridge)
   -----------------------------------------------------------------------------
   Single seam between the UI and its data. Two modes:

     'static' (default) - resolves from the demo arrays in data.js.
                          The app behaves exactly as the prototype.
     'php'              - fetches /fp/api/*.php (PHP + MySQL backend,
                          schema in sql/fp_schema.sql).

   Switch via DevTools:  localStorage.setItem('live:fp-api-mode', 'php')
   (or 'demo:fp-api-mode' in the standalone copy); reload.
   Or set FP_API.mode = 'php' before shipping.

   MIGRATION RULE: page renderers must call FP_API.* for data instead of
   touching FP_* globals directly. The worklist/dashboard/fp-list renderers
   still read the globals today - Phase 2 of the backend plan rewires them
   one page at a time through these functions (shapes are identical).
   ============================================================================= */

/* Per-copy storage namespace: the live module (/hie/...) and the standalone
   demo copy share the SAME localhost origin, so raw localStorage keys leak
   between them (a demo draft popping up in the live module and vice versa).
   Every fp-* key goes through fpStoreKey() to keep the two copies apart.
   The live copy is marked by <meta name="medisoft-app" content="live"> in index.html (or
   window.MEDISOFT_LIVE = true); the old "/hie/" URL prefix still counts too. A standalone demo
   copy has none of these. The URL guess alone broke as soon as Medisoft was installed under
   another path (e.g. /rhie-medisoft-v-2026/fp/), which silently put the module in demo mode:
   the old New Client form with no insurance, and no FP Registrations page. */
var FP_IS_LIVE = window.MEDISOFT_LIVE === true ||
                 !!document.querySelector('meta[name="medisoft-app"][content="live"]') ||
                 location.pathname.indexOf('/hie/') > -1;
var FP_STORE_PREFIX = FP_IS_LIVE ? 'live:' : 'demo:';
function fpStoreKey(key) { return FP_STORE_PREFIX + key; }
window.fpStoreKey = fpStoreKey;

var FP_API = {
  base: 'api',
  mode: (function () {
    /* Inside Medisoft (FP_IS_LIVE) the live backend is the default;
       standalone demo copies stay static. localStorage always wins. */
    var fallback = FP_IS_LIVE ? 'php' : 'static';
    try { return localStorage.getItem(FP_STORE_PREFIX + 'fp-api-mode') || fallback; }
    catch (e) { return fallback; }
  })(),

  /* ---- transport ----
     Every verb funnels through _send/_unwrap so the 401 handling and the
     envelope check exist once.

     _unwrap reads the body as TEXT and parses it itself, rather than calling
     res.json(). A PHP notice, warning or fatal is printed as HTML in front of
     the JSON, and res.json() then throws "Unexpected token '<', "<br /> <b>"...
     is not valid JSON" - which is what the nurse saw, and which says nothing
     about what went wrong. Parsing here means the real message (or at least the
     HTTP status and the first line of the failure) reaches the UI instead. */
  async _unwrap(res, path) {
    if (res.status === 401) {
      if (typeof window.fpSessionExpired === 'function') fpSessionExpired();
      throw new Error('Medisoft session expired - sign in again');
    }
    const text = await res.text();
    let body;
    try {
      body = JSON.parse(text);
    } catch (e) {
      /* Not JSON: surface what the server actually said, tags stripped and
         trimmed to something a person can read and repeat back. */
      const plain = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
      const detail = plain ? plain.slice(0, 180) + (plain.length > 180 ? '...' : '')
                           : 'empty response';
      throw new Error('api/' + path.split('?')[0] + ' returned an error page (HTTP ' +
                      res.status + '): ' + detail);
    }
    if (!body.ok) throw new Error(body.error || 'API error');
    return body.data;
  },

  async _send(path, method, payload) {
    const opts = { method: method };
    if (payload !== undefined) {
      opts.headers = { 'Content-Type': 'application/json' };
      opts.body = JSON.stringify(payload);
    }
    return this._unwrap(await fetch(this.base + '/' + path, opts), path);
  },

  async _get(path)           { return this._send(path, 'GET'); },
  async _post(path, payload) { return this._send(path, 'POST', payload || {}); },
  async _patch(path, payload){ return this._send(path, 'PATCH', payload || {}); },
  async _delete(path)        { return this._send(path, 'DELETE'); },

  /* ---- reads (shapes identical to the static datasets) ---- */
  async getReference() {
    if (this.mode === 'static') return FP_REF;
    return this._get('reference.php');
  },
  async getClients(params) {
    if (this.mode === 'static') return FP_CLIENTS;
    const q = new URLSearchParams(params || {}).toString();
    return this._get('clients.php' + (q ? '?' + q : ''));
  },
  async getTodayVisits() {
    if (this.mode === 'static') return FP_TODAY_VISITS;
    return this._get('worklist.php?view=today');
  },
  async getKpis(month) {
    if (this.mode === 'static') return fpMonthlyKpis(month);
    return this._get('worklist.php?view=kpis&month=' + encodeURIComponent(month));
  },
  async getDeliveries(month) {
    if (this.mode === 'static') return fpDeliveriesInMonth(month);
    /* postpartum view returns only fp_status='none'; for the full month list
       the KPI endpoint carries the counts - extend when maternity lands. */
    return this._get('worklist.php?view=postpartum&month=' + encodeURIComponent(month));
  },
  async getUpcoming() {
    if (this.mode === 'static') return fpUpcomingAppointments();
    return this._get('worklist.php?view=upcoming');
  },
  async getMissed(month) {
    if (this.mode === 'static') {
      return FP_MISSED_APPTS.filter(m => m.missedDate.indexOf(month) === 0);
    }
    return this._get('worklist.php?view=missed&month=' + encodeURIComponent(month));
  },
  async getStock() {
    if (this.mode === 'static') return FP_STOCK;
    return this._get('worklist.php?view=stock');
  },

  /* One patient as the HOST holds them - clients.php already resolves the
     residence ids (patients.district / sector / cellule / village) through
     districts_client / provinces / sectors_client / cells_client / villages
     and returns them as `residence`. */
  async getClient(patientId) {
    if (this.mode === 'static') {
      return (window.FP_CLIENTS || []).find(c => c.patientId === patientId) || null;
    }
    return this._get('clients.php?patient_id=' + encodeURIComponent(patientId));
  },

  /* `date` selects the DAY whose readings to return (vital_sign.date); the
     endpoint defaults to today when it is omitted. The consultation passes the
     date the nurse is working on, so a back-dated visit reads that day's
     record rather than today's. */
  async getTriageVitals(patientId, date) {
    if (this.mode === 'static') return { hasVitals: false };
    return this._get('vitals.php?patient_id=' + encodeURIComponent(patientId) +
                     (date ? '&date=' + encodeURIComponent(date) : ''));
  },

  /* ---- Vitals & Trends stage (api/vitals.php, api/vitals-trends.php) ----
     saveVitals writes to Medisoft's `vital_sign` under the PF service, so the
     reading lands in the patient's Medisoft file, not only in this module.
     getVitalsTrends returns { bp:[...], sugar:[...], meta:{...} }, newest
     first; the chart reverses each series to plot oldest -> newest. */
  async saveVitals(payload) {
    if (this.mode === 'static') return { saved: 0, demo: true };
    return this._post('vitals.php', payload);
  },

  async getVitalsTrends(patientId) {
    if (this.mode === 'static') return { bp: [], sugar: [] };
    return this._get('vitals-trends.php?patient_id=' + encodeURIComponent(patientId));
  },

  async getSession() {
    if (this.mode === 'static') return null;
    return this._get('session.php');
  },

  async getDashboard(month) {
    if (this.mode === 'static') return FP_DASHBOARD;
    return this._get('dashboard.php?month=' + encodeURIComponent(month || new Date().toISOString().slice(0, 7)));
  },

  async getFollowupActions(upid) {
    if (this.mode === 'static') return [];
    return this._get('followups.php?upid=' + encodeURIComponent(upid));
  },

  /* ---- HMIS monthly report (api/hmis.php) ---- */
  async getHmisReport(month) {
    if (this.mode === 'static') return null;
    return this._get('hmis.php?month=' + encodeURIComponent(month));
  },

  /* ---- HIV care status of one client, for eligibility row C13 (api/hiv-status.php) ---- */
  async hivStatus(patientId) {
    if (this.mode === 'static') return { found: false };
    return this._get('hiv-status.php?patient_id=' + encodeURIComponent(patientId));
  },

  /* ---- HIV positive FP clients report (api/hiv-positive.php) ---- */
  async hivPositive(month) {
    if (this.mode === 'static') return { rows: [], summary: { totalClients: 0, totalConsultations: 0, byMethod: {}, byCategory: {} }, monthLabel: month };
    return this._get('hiv-positive.php?month=' + encodeURIComponent(month));
  },

  /* ---- appointment book (api/appointments.php) ---- */
  async getAppointments(month) {
    /* Static/demo mode has no appointment book - the page says so rather than
       inventing bookings. */
    if (this.mode === 'static') return null;
    return this._get('appointments.php?month=' + encodeURIComponent(month || new Date().toISOString().slice(0, 7)));
  },
  async rescheduleAppointment(id, date) {
    if (this.mode === 'static') return { demo: true };
    return this._post('appointments.php', { id: id, date: date });
  },
  async setAppointmentStatus(id, status) {
    if (this.mode === 'static') return { demo: true };
    return this._post('appointments.php', { id: id, status: status });
  },

  /* ---- client overview for the peek drawer (api/overview.php) ---- */
  async getClientOverview(patientId, upid) {
    if (this.mode === 'static') return null;
    const q = patientId ? 'patient_id=' + encodeURIComponent(patientId) : 'upid=' + encodeURIComponent(upid || '');
    return this._get('overview.php?' + q);
  },

  /* ---- billing bridge (api/billing.php) ---- */
  async getBillingSuggestions(params) {
    /* static/demo mode: no tarification, no insurance - the panel explains */
    if (this.mode === 'static') return null;
    const q = new URLSearchParams(params || {}).toString();
    return this._get('billing.php?view=suggest&' + q);
  },
  async searchBillableItems(patientId, q, kind) {
    if (this.mode === 'static') return { items: [] };
    const who = String(patientId).indexOf('upid:') === 0
      ? 'upid=' + encodeURIComponent(String(patientId).slice(5))
      : 'patient_id=' + encodeURIComponent(patientId);
    return this._get('billing.php?view=search&' + who + '&kind=' + encodeURIComponent(kind || 'all') + '&q=' + encodeURIComponent(q));
  },
  /* ---- labs (api/labs.php) ---- */
  _who(patientId) {
    return String(patientId).indexOf('upid:') === 0
      ? 'upid=' + encodeURIComponent(String(patientId).slice(5))
      : 'patient_id=' + encodeURIComponent(patientId);
  },
  async getLabCatalog(patientId, q) {
    if (this.mode === 'static') return { acts: [], quick: [] };
    return this._get('labs.php?view=catalog&' + this._who(patientId) + (q ? '&q=' + encodeURIComponent(q) : ''));
  },
  async getLabOrders(patientId, date) {
    if (this.mode === 'static') return { today: [], earlier: [] };
    return this._get('labs.php?view=orders&' + this._who(patientId) + '&date=' + encodeURIComponent(date));
  },
  async saveLabResult(payload) {
    if (this.mode === 'static') return { demo: true };
    return this._post('labs.php', payload);
  },

  async confirmBilling(payload) {
    if (this.mode === 'static') return { queued: false, demo: true };
    return this._post('billing.php', payload);
  },

  /** Take one line back off today's invoice. Soft delete - see api/billing.php. */
  async deleteBillingLine(payload) {
    if (this.mode === 'static') return { removed: false, demo: true };
    return this._post('billing.php', Object.assign({ action: 'delete' }, payload));
  },

  async searchAllPatients(q) {
    /* Enroll flow: searches the WHOLE Medisoft register, not just FP */
    if (this.mode === 'static') return [];
    return this._get('clients.php?any=1&q=' + encodeURIComponent(q));
  },

  /* ---- writes ---- */
  async createClient(client) {
    if (this.mode === 'static') return { id: Date.now(), upid: client.upid };
    return this._post('clients.php', client);
  },

  /* The client's standing details (education level, profession, marital status,
     catchment). Until now these only reached fp_enrollments if the nurse
     completed the whole consultation; filed here as soon as they are chosen so
     an abandoned visit does not make the next one start blank again. Updates an
     existing enrollment only - it never enrols anyone as a side effect. */
  async updateClientDetails(patientId, details) {
    if (this.mode === 'static') return { updated: 0 };
    return this._patch('clients.php', Object.assign({ patientId: patientId }, details || {}));
  },

  /* ---- diagnoses (api/diagnoses.php -> Medisoft diags / diag_client) ---- */
  async searchDiagnoses(q) {
    if (this.mode === 'static') return { results: [] };
    return this._get('diagnoses.php?q=' + encodeURIComponent(q));
  },

  async getDiagnoses(patientId, date) {
    if (this.mode === 'static') return { rows: [] };
    return this._get('diagnoses.php?patient_id=' + encodeURIComponent(patientId) +
                     (date ? '&date=' + encodeURIComponent(date) : ''));
  },

  async recordDiagnosis(payload) {
    if (this.mode === 'static') return { created: false, demo: true };
    return this._post('diagnoses.php', payload);
  },

  async removeDiagnosis(id, patientId) {
    if (this.mode === 'static') return { removed: 0 };
    return this._delete('diagnoses.php?id=' + encodeURIComponent(id) +
                        '&patient_id=' + encodeURIComponent(patientId));
  },

  /* ---- chief complaint (api/complaints.php -> Medisoft plaintes / vital_sign, vital_id 9) ---- */
  async searchComplaints(q) {
    if (this.mode === 'static') return { results: [] };
    return this._get('complaints.php?q=' + encodeURIComponent(q));
  },

  async getComplaints(patientId, date) {
    if (this.mode === 'static') return { rows: [] };
    return this._get('complaints.php?patient_id=' + encodeURIComponent(patientId) +
                     (date ? '&date=' + encodeURIComponent(date) : ''));
  },

  async recordComplaint(payload) {
    if (this.mode === 'static') return { created: false, demo: true };
    return this._post('complaints.php', payload);
  },

  async removeComplaint(id, patientId) {
    if (this.mode === 'static') return { removed: 0 };
    return this._delete('complaints.php?id=' + encodeURIComponent(id) +
                        '&patient_id=' + encodeURIComponent(patientId));
  },

  /* Consultation history for one client, newest first. Each row carries both
     the canonical family (chosenMethod: pill / iud / ...) and the exact matrix
     choice with its product (matrixChosen + chosenLabel: "Copper IUD",
     "Injectables - Depo-Provera"), so the Decision stage can show what was
     actually decided and re-apply it without guessing which IUD was meant. */
  async getConsultationHistory(patientId) {
    if (this.mode === 'static') return [];
    return this._get('consultations.php?patient_id=' + encodeURIComponent(patientId));
  },

  /* ---- reproductive / obstetric context (api/obstetric.php) ----
     Saved by a button, as a whole block, into fp_obstetric_history - one row
     per client. `ready:false` means migration 008 has not run. */
  async getObstetric(patientId) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._get('obstetric.php?patient_id=' + encodeURIComponent(patientId));
  },

  async saveObstetric(patientId, fields) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._post('obstetric.php', { patientId: patientId, fields: fields || {} });
  },

  /* ---- clinical screening (api/clinical.php) ----
     Examination, focused observations, risk screening, medical history and
     counseling - five sections of the form, one row per client in
     fp_clinical_screening. `ready:false` means migration 011 has not run. */
  async getClinical(patientId) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._get('clinical.php?patient_id=' + encodeURIComponent(patientId));
  },

  async saveClinical(patientId, fields) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._post('clinical.php', { patientId: patientId, fields: fields || {} });
  },

  /* ---- this visit's lab request framing (api/lab-request.php) ----
     Priority, sample type and notes, in fp_lab_requests - keyed by patient AND
     DATE, because they describe one request rather than the client. */
  /* ---- follow-up visits (api/followup-visit.php) ----
     Saved when the nurse presses "Save follow-up", not when the consultation is
     completed. Returns the row's id, which the completion payload carries so
     the visit is LINKED rather than inserted a second time. */
  /* ---- started but never completed (api/unfinished.php) ----
     Clients with FP work saved against them and no completed consultation
     since. They are deliberately absent from the register list, so they need
     their own question asked. */
  async getUnfinished() {
    if (this.mode === 'static') return { clients: [], count: 0 };
    return this._get('unfinished.php?limit=5000');   /* 11 Dec 2026: every one, so the chip shows the real number */
  },

  /* ---- sent to the PF service, no method yet (api/no-method.php) ---- */
  async getNoMethod() {
    if (this.mode === 'static') return { clients: [], count: 0 };
    return this._get('no-method.php?limit=5000');    /* 11 Dec 2026: every one, so the chip shows the real number */
  },

  async getFollowupVisits(patientId) {
    if (this.mode === 'static') return { ready: false, visits: [] };
    return this._get('followup-visit.php?patient_id=' + encodeURIComponent(patientId));
  },

  async saveFollowupVisit(patientId, id, fields) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._post('followup-visit.php',
                      { patientId: patientId, id: id || 0, fields: fields || {} });
  },

  async getLabRequest(patientId, date) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    if (!date) return { ready: true, fields: {} };
    return this._get('lab-request.php?patient_id=' + encodeURIComponent(patientId) +
                     '&date=' + encodeURIComponent(date));
  },

  /* ---- the WHO MEC matrix, autosaved (api/eligibility.php) ----
     The working copy in fp_eligibility_working, keyed by patient AND date. The
     WHOLE answer set is sent every time: an answer can be retracted, and a
     dropped deletion would leave a phantom criterion in the record. */
  async getEligibility(patientId, date) {
    if (this.mode === 'static') return { ready: false, answers: {} };
    if (!date) return { ready: true, answers: {} };
    return this._get('eligibility.php?patient_id=' + encodeURIComponent(patientId) +
                     '&date=' + encodeURIComponent(date));
  },

  async saveEligibility(patientId, date, answers) {
    if (this.mode === 'static') return { ready: false, answers: {} };
    return this._post('eligibility.php',
                      { patientId: patientId, date: date, answers: answers || {} });
  },

  async saveLabRequest(patientId, date, fields) {
    if (this.mode === 'static') return { ready: false, fields: {} };
    return this._post('lab-request.php',
                      { patientId: patientId, date: date, fields: fields || {} });
  },

  async saveConsultation(payload) {
    if (this.mode === 'static') {
      /* Offline/demo mode: queue locally so nothing is lost. The queue is
         flushed by flushPendingConsultations() once the backend is live. */
      try {
        const key = fpStoreKey('fp-pending-consultations');
        const q = JSON.parse(localStorage.getItem(key) || '[]');
        q.push(payload);
        localStorage.setItem(key, JSON.stringify(q));
      } catch (e) { /* storage full - demo only */ }
      return { queued: true };
    }
    return this._post('consultations.php', payload);
  },

  async saveFollowupAction(upid, action) {
    if (this.mode === 'static') return { saved: 'local' };
    return this._post('followups.php', { upid: upid, action: action });
  },

  async restock(code, qty) {
    if (this.mode === 'static') return { ok: true };
    return this._post('stock.php', { code: code, qty: qty });
  },

  async flushPendingConsultations() {
    if (this.mode === 'static') return { flushed: 0 };
    const key = fpStoreKey('fp-pending-consultations');
    let q = [];
    try { q = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {}
    let flushed = 0;
    for (const payload of q) {
      try { await this._post('consultations.php', payload); flushed++; }
      catch (e) { break; /* keep the rest queued */ }
    }
    try { localStorage.setItem(key, JSON.stringify(q.slice(flushed))); } catch (e) {}
    return { flushed };
  },

  /* ---- consultation form -> backend payload ------------------------------- */
  collectConsultationPayload() {
    const val = id => document.getElementById(id)?.value || '';
    const txt = id => document.getElementById(id)?.textContent || '';

    /* Full form snapshot: every identified control on the page */
    const fields = {};
    /* The follow-up modal is a sibling of the consultation page, not a child, so
       its controls were outside this snapshot entirely - nine of them, including
       a REQUIRED practitioner field, answered by the nurse and kept nowhere.
       Its "Save" builds a summary row for the follow-ups table (nine columns);
       everything it does not put in that row used to end with the modal. */
    document.querySelectorAll(
        '#page-consultation input[id], #page-consultation select[id], #page-consultation textarea[id],' +
        '#followupRowModal input[id], #followupRowModal select[id], #followupRowModal textarea[id]')
      .forEach(c => {
        if (c.type === 'checkbox' || c.type === 'radio') { fields[c.id] = c.checked; return; }
        if (String(c.value).trim() !== '') fields[c.id] = c.value;
      });

    /* Repeater tables (ids from index.html) */
    const readRows = tbodyId => {
      const out = [];
      document.querySelectorAll('#' + tbodyId + ' tr:not(.empty-row):not(.no-data)').forEach(tr => {
        const cells = [...tr.querySelectorAll('td')].map(td => {
          const input = td.querySelector('input, select, textarea');
          return input ? input.value : td.textContent.trim();
        });
        if (cells.length) out.push(cells);
      });
      return out;
    };

    return {
      client: {
        upid: txt('consult-client-upid'),
        name: txt('consult-client-name'),
        patientId: window.FP_CURRENT_PATIENT_ID || null
      },
      visitCode: window.FP_CURRENT_VISIT_CODE || null,
      meta: {
        consultDate:     val('consult-date') || (typeof fpTodayISO === 'function' ? fpTodayISO() : new Date().toISOString().slice(0, 10)),
        consultType:     val('cons-type'),
        pathway:         val('vasec-tubal') === 'Yes' ? 'permanent' : 'reversible',
        pregnancyStatus: val('pregnancy-status'),
        breastfeeding:   val('breastfeeding') || null,
        chosenMethod:    val('chosen-method'),
        methodOffered:   val('method-offered'),
        userCategory:    (document.querySelector('input[name="user_category"]:checked') || {}).value || null,
        methodInitDate:  val('method-init-date'),
        firstApptDate:   val('first-appt-date'),
        cautionNote:     val('method-caution-note'),
        bmi:             parseFloat(val('vs-bmi')) || null,
        bpSys:           parseInt(val('vs-bp-sys'), 10) || null,
        bpDia:           parseInt(val('vs-bp-dia'), 10) || null
      },
      fields: fields,
      eligibility: (typeof getEligAnswers === 'function') ? getEligAnswers() : {},
      rows: {
        diagnosis:   readRows('diagnosis-body'),
        drug:        readRows('drug-body'),
        consumable:  readRows('consumable-body'),
        exam_result: readRows('exam-results-body'),
        lab:         (window.FP_LABS && typeof FP_LABS.snapshotRows === 'function') ? FP_LABS.snapshotRows() : []
      },
      /* A follow-up row carries its saved record: `id` so consultations.php
         LINKS the existing fp_followups row instead of inserting a second one,
         and the named fields so nothing depends on re-parsing the display text
         ("62 kg" back into a weight). A row with neither - an older draft - is
         still sent as the nine text cells the server has always understood. */
      followups: [...document.querySelectorAll('#fu-list-body tr:not(.no-data):not(.fu-history)')]   /* 7 Dec 2026: visits on file are listed, not re-sent */.map(tr => {
        let saved = null;
        try { saved = tr.dataset.fu ? JSON.parse(tr.dataset.fu) : null; } catch (e) { saved = null; }
        const cells = [...tr.querySelectorAll('td')].slice(0, 9).map(td => td.textContent.trim());
        if (!saved) return cells;
        return {
          id:           Number(tr.dataset.fuId || 0) || undefined,
          visitDate:    saved['fu-visit-date'] || '',
          practitioner: saved['fu-prac-name'] || '',
          weight:       saved['fu-weight'] || '',
          bp:           [saved['fu-bp-sys'], saved['fu-bp-dia']].filter(Boolean).join('/'),
          gyn:          cells[5] || '',
          observations: saved['fu-observations'] || '',
          method:       saved['fu-method-prov'] || '',
          next:         saved['fu-next-appt'] || ''
        };
      }),
      nextAppointment: val('first-appt-date') || null,
      savedAt: new Date().toISOString()
    };
  }
};

window.FP_API = FP_API;
