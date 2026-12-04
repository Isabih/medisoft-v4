/* =============================================================================
   api.js - Backend integration layer (PHP/MySQL or demo data)
   -----------------------------------------------------------------------------
   Feature scripts call these functions instead of calling fetch() directly.
   Demo data remains the default so the UI works before MySQL is connected.
   When the backend is ready, set USE_BACKEND_API to true and keep response
   mapping here instead of changing the NCD workflow screens.
   ----------------------------------------------------------------------------- */

const API_BASE = 'api';
// Flip to true once MySQL is loaded and an admin exists. Can also be toggled at
// runtime in the console: window.HEARTS360_USE_BACKEND = true.
let USE_BACKEND_API = true;
function backendEnabled() {
  return typeof window !== 'undefined' && window.HEARTS360_USE_BACKEND !== undefined
    ? !!window.HEARTS360_USE_BACKEND
    : USE_BACKEND_API;
}

/* ------------------------------------------------------------------ auth ---
   Token + CSRF are kept in memory (not localStorage, to limit XSS exposure).
   After login the cookie also carries the session for same-origin requests. */
let AUTH_TOKEN = null;
let CSRF_TOKEN = null;
let CURRENT_USER = null;

// Restore a Bearer token saved at login so it survives page navigation/reload.
// sessionStorage (not localStorage) keeps it scoped to the browser tab/session.
try { AUTH_TOKEN = sessionStorage.getItem('hearts_token') || null; } catch (e) { /* storage unavailable */ }

async function login(email, password) {
  const res = await apiCall('POST', API_BASE + '/auth.php?action=login', { email, password });
  if (res.ok && res.data && res.data.data) {
    AUTH_TOKEN = res.data.data.token || null;
    CSRF_TOKEN = res.data.data.csrf || null;
    CURRENT_USER = res.data.data.user || null;
    try { if (AUTH_TOKEN) sessionStorage.setItem('hearts_token', AUTH_TOKEN); } catch (e) {}
  }
  return res;
}
async function logout() {
  const res = await apiCall('POST', API_BASE + '/auth.php?action=logout', {});
  AUTH_TOKEN = CSRF_TOKEN = CURRENT_USER = null;
  try { sessionStorage.removeItem('hearts_token'); } catch (e) {}
  return res;
}
async function fetchCurrentUser() {
  const res = await apiCall('GET', API_BASE + '/auth.php?action=me');
  CURRENT_USER = res.ok && res.data ? res.data.data : null;
  return CURRENT_USER;
}

async function getBackend(endpoint, fallback) {
  if (!backendEnabled()) return fallback;
  const result = await apiCall('GET', API_BASE + '/' + endpoint);
  if (!result.ok) {
    // 2026-09-23: no blocking popup. apiCallRaw has already retried; the screen
    // keeps its fallback and the error goes quietly to the server log.
    if (window.ncdReportError) window.ncdReportError('read', endpoint + ' -> ' + (result.status || 'network') + ' ' + (result.error || ''));
  }
  return result.ok && result.data ? result.data.data ?? result.data : fallback;
}

/* ----------------------------------------------------- response mapping ---
   Backend endpoints return named-column objects; several legacy renderers
   (worklist, patients) consume positional arrays. These adapters translate
   API objects into the exact array shape the existing UI expects, so the
   backend can be switched on WITHOUT rewriting those renderers. */
function initials(name) {
  return String(name || '').split(/\s+/).filter(Boolean).slice(0, 2)
    .map(w => w[0].toUpperCase()).join('') || '';
}
function ageFromDob(dob) {
  if (!dob) return '';
  const d = new Date(dob); if (isNaN(d)) return '';
  return Math.floor((Date.now() - d.getTime()) / 3.15576e10);
}
function sexLetter(sex) {
  const s = String(sex || '').toLowerCase();
  return s.startsWith('f') ? 'F' : s.startsWith('m') ? 'M' : '?';
}
function vitalCellFromRow(r) {
  if (r.systolic_bp && r.diastolic_bp) return { cls: bpClass(r.systolic_bp, r.diastolic_bp), txt: r.systolic_bp + ' / ' + r.diastolic_bp + ' mmHg' };
  const bs = r.blood_glucose || r.rbs_mg_dl || r.fbs_mg_dl;
  if (bs) return { cls: bs >= 200 ? 'high' : 'ok', txt: 'BS ' + bs + ' mg/dL' };
  return { cls: '', txt: '' };
}
function bpClass(sys, dia) { return (sys >= 140 || dia >= 90) ? 'high' : 'ok'; }
function statusBadge(status) {
  const map = {
    booked: ['b-waiting', ' Booked'], arrived: ['b-arrived', ' Arrived'],
    in_lab: ['b-lab', ' In lab'], result_ready: ['b-results', ' Results ready'],
    completed: ['b-done', ' Visit completed'], missed: ['b-waiting', ' Missed'],
    cancelled: ['b-waiting', ' Cancelled'], rescheduled: ['b-waiting', ' Rescheduled'],
  };
  return map[status] || ['b-waiting', status || ''];
}
// Derive a display condition string from whatever the API attached.
function conditionFromRow(r) {
  if (Array.isArray(r.conditions) && r.conditions.length) {
    return r.conditions.map(c => c.display_name || c).join(' + ');
  }
  // conditions_text is the active problem list joined by the worklist/patients
  // endpoints (GROUP_CONCAT of condition_catalog.name).
  return r.conditions_text || r.ncd_diagnoses || r.condition || r.condition_display || '';
}

function shortTime(value) {
  const s = String(value || '').trim();
  if (!s) return '';
  const m = s.match(/(\d{1,2}):(\d{2})(?::\d{2})?/);
  if (!m) return s;
  return String(m[1]).padStart(2, '0') + ':' + m[2];
}

function sexAgeFromRow(r) {
  const sexValue = sexLetter(r.gender || r.sex || r.patient_sex || r.sex_code);
  const ageValue = ageFromDob(r.date_of_birth || r.dob || r.birth_date || r.birthdate || '') || (r.age != null && r.age !== '' ? String(r.age) : '');
  const sex = sexValue && sexValue !== '?' ? sexValue : '';
  return [sex, ageValue].filter(Boolean).join('  ') || ageValue || sex || '';
}

function patientSexLabel(value) {
  const s = String(value == null ? '' : value).trim().toLowerCase();
  if (s === '1' || s === 'm' || s === 'male') return 'Male';
  if (s === '2' || s === 'f' || s === 'female') return 'Female';
  return '';
}

function patientAgeFromRow(r) {
  const raw = r.age;
  if (raw != null && raw !== '') {
    const text = String(raw).trim();
    if (/^\d+$/.test(text)) return text;
    const parsed = new Date(text);
    if (!isNaN(parsed)) {
      return String(Math.max(0, Math.floor((Date.now() - parsed.getTime()) / 3.15576e10)));
    }
    return text;
  }
  return ageFromDob(r.date_of_birth || r.dob || r.birth_date || r.birthdate || '');
}

function patientSexAgeFromRow(r) {
  const sex = patientSexLabel(r.gender || r.sex || r.patient_sex || r.sex_code);
  const age = patientAgeFromRow(r);
  return [sex, age].filter(Boolean).join('  ') || age || sex || '—';
}

function cleanClientIdentifier(value) {
  const raw = String(value || '').trim();
  if (!raw) return '';
  const compact = raw.replace(/\s+/g, ' ').trim();
  const numericTail = compact.match(/(\d{3,})$/);
  if (numericTail) return numericTail[1];
  return compact.replace(/^[^A-Za-z0-9]+/, '').replace(/^MS-/i, '');
}
// Map one worklist/patient API object  the
// [ava,name,id,phone,vClass,vital,badgeCls,badgeTxt,next,condition] array.
function mapPatientObjectToRow(r) {
  const v = vitalCellFromRow(r);
  // effective_status reflects reception orientation / vitals (arrival), falling
  // back to the raw appointment status, then care status.
  const eff = r.effective_status || r.appointment_status || r.care_status;
  const [badgeCls, badgeTxt] = statusBadge(eff);
  const arrived = ['arrived', 'in_lab', 'result_ready', 'completed'].includes(eff);
  const arrival = shortTime(r.arrival_time || r.scheduled_at || r.appointment_time);
  const sexAge = sexAgeFromRow(r);
  const code = cleanClientIdentifier(r.patient_code || r.medisoft_patient_id || '');
  const meta = [sexAge, code].filter(Boolean).join('  ') || code;
  const medisoftId = r.medisoft_patient_id || r.client_id || '';
  const enrolled = (r.is_medisoft_enrolled == null || r.is_medisoft_enrolled === '') ? '' : r.is_medisoft_enrolled;
  const row = [initials(r.full_name), r.full_name, meta, r.phone || '', v.cls, v.txt, badgeCls, badgeTxt,
    arrival, conditionFromRow(r),
    r.patient_id || r.id || '', (r.patient_code || code || ''), r.visit_type || '', r.national_id || '',
    r.appointment_id || '', arrived, medisoftId, enrolled,
    // 18-20: date context, only populated by the register-wide (?q=) search.
    r.last_visit_date || '', r.next_appointment_date || '', r.last_appointment_date || ''];
  return row;
}
function mapRowsToCohort(rows, summaryLabel) {
  const list = Array.isArray(rows) ? rows : [];
  return { summary: summaryLabel || ('Showing ' + list.length + ' patients'), rows: list.map(mapPatientObjectToRow) };
}

async function postBackend(endpoint, payload, fallback = { ok: true }) {
  if (!backendEnabled()) {
    console.info('[' + endpoint + '] demo mode - payload would be sent here', payload || {});
    return fallback;
  }
  return apiCall('POST', API_BASE + '/' + endpoint, payload || {});
}

async function patchBackend(endpoint, payload, fallback = { ok: true }) {
  if (!backendEnabled()) {
    console.info('[' + endpoint + '] demo mode - patch would be sent here', payload || {});
    return fallback;
  }
  return apiCall('PATCH', API_BASE + '/' + endpoint, payload || {});
}

async function deleteBackend(endpoint, fallback = { ok: true }) {
  if (!backendEnabled()) {
    console.info('[' + endpoint + '] demo mode - delete would be sent here');
    return fallback;
  }
  return apiCall('DELETE', API_BASE + '/' + endpoint);
}

function extractPatientCode(...values) {
  for (const value of values) {
    const text = String(value || '');
    const ms = text.match(/\bMS-(\d{3,})\b/i);
    if (ms) return ms[1];
    const plain = text.match(/\b(\d{3,})\b/);
    if (plain) return plain[1];
  }
  return null;
}

function currentPatientCode(payload = {}) {
  return payload.patient_code ||
    payload.patientCode ||
    extractPatientCode(
      payload.patient,
      payload.patient_summary,
      document.getElementById('c-sub')?.textContent,
      document.getElementById('m-sub')?.textContent,
      window.lastPatientRow?.textContent
    );
}

function normalizeEncounterPayload(payload = {}) {
  const status = payload.encounter_status || payload.status || 'draft';
  return {
    patient_id: payload.patient_id || payload.patientId || null,
    patient_code: currentPatientCode(payload),
    appointment_id: payload.appointment_id || payload.appointmentId || null,
    encounter_type: payload.encounter_type || 'ncd_followup',
    encounter_status: status === 'closed' ? 'closed' : 'draft',
    control_status: payload.control_status || 'unknown',
    clinician_note: payload.clinician_note || payload.note || null,
    encounter_date: payload.encounter_date || null,
    closed_at: payload.closed_at || payload.closedAt || null,
    checklist: payload.checklist || []
  };
}

function normalizeAppointmentPayload(payload = {}) {
  return {
    patient_id: payload.patient_id || payload.patientId || null,
    patient_code: currentPatientCode(payload),
    encounter_id: payload.encounter_id || payload.encounterId || null,
    appointment_date: payload.appointment_date || payload.date || payload.nextVisit || null,
    appointment_time: payload.appointment_time || payload.time || null,
    visit_type: payload.visit_type || 'ncd_followup',
    reason: payload.reason || null,
    instructions: payload.instructions || null,
    planned_labs: Array.isArray(payload.planned_labs) ? payload.planned_labs : [],
    status: payload.status || 'booked',
    reminder_status: payload.reminder_status || 'pending'
  };
}

/* ========================================================================
   READ endpoints
   ======================================================================== */

function worklistScopeQS(opts) {
  opts = opts || {};
  let qs = '';
  if (opts.facility_id) qs += '&facility_id=' + encodeURIComponent(opts.facility_id);
  if (opts.district) qs += '&district=' + encodeURIComponent(opts.district);
  return qs;
}

async function fetchCohorts(date, opts) {
  const rows = await getBackend('worklist.php?date=' + encodeURIComponent(date || '') + worklistScopeQS(opts), null);
  const all = Array.isArray(rows) ? rows : [];
  // 2026-09-28: the day's list is the patients of THIS DAY (same as the
  // calendar). Medisoft clients from earlier days still waiting for NCD
  // enrolment (is_backlog = 1) appear only under "New Clients".
  const isBacklog = (r) => Number((r && r.is_backlog) || 0) === 1;
  const list = all.filter(r => !isBacklog(r));
  
  const sub = (pred, label) =>
    mapRowsToCohort(list.filter(pred), 'Showing {n} patients  ' + label);
  const fix = (c) => Object.assign({}, c, { summary: c.summary.replace('{n}', c.rows.length) });
  
  return {
    today: fix(mapRowsToCohort(list, 'Showing {n} patients')),
    new: fix(mapRowsToCohort(all.filter(function (r) {
      if (isBacklog(r)) return true;   // waiting for enrolment since an earlier visit
      var cs = String((r && r.care_status) || '').toLowerCase();
      var hasLocal = !!(r && (r.patient_id || r.id));
      var enrolled = Number((r && r.has_local_enrollment) || 0) === 1;
      return (!hasLocal) || (!enrolled) || cs === '' || cs === 'new' || cs === 'pending' || cs === 'unknown';
    }), 'Showing {n} patients  New Clients pending NCD enrollment (this day and the last 30 days)')),
    raised: fix(sub(r => r.visit_type === 'bp_confirmation', 'screened with raised BP, awaiting confirmation visit')),
    raisedBs: fix(sub(r => r.visit_type === 'bs_confirmation', 'screened with raised BS, awaiting confirmation')),
    controlled: fix(sub(r => r.control_status === 'controlled', "today's appointments with latest status controlled")),
    uncontrolled: fix(sub(r => r.control_status === 'uncontrolled', "today's appointments with latest status uncontrolled  review needed")),
  };
}

async function updateNcdConditions(payload) {
  if (!backendEnabled()) return { ok: true };
  return apiCall('PATCH', API_BASE + '/ncd-enrollment.php', payload || {});
}

// Register-wide patient search. NOT scoped to any date: use this whenever the
// user is looking for a patient rather than reading a day's queue.
async function fetchWorklistWalkins(query) {
  if (!backendEnabled()) {
    const all = (typeof PATIENTS !== 'undefined' && PATIENTS.all && PATIENTS.all.rows) ? PATIENTS.all.rows : [];
    const t = String(query || '').toLowerCase();
    return all.filter(r => (r[1] + ' ' + r[3]).toLowerCase().includes(t));
  }
  const rows = await getBackend('worklist.php?q=' + encodeURIComponent(query || ''), null);
  return (Array.isArray(rows) ? rows : []).map(mapPatientObjectToRow);
}

// Reception orientation / arrival: mark a patient present in NCD today.
// source: 'reception' (booked patient checked in) or 'walk_in' (unscheduled).
// Backend endpoint: POST api/visit-checkins.php
async function checkInPatient(patientId, appointmentId, source) {
  if (!backendEnabled()) return { ok: true, arrived: true };
  return apiCall('POST', API_BASE + '/visit-checkins.php', {
    patient_id: patientId,
    appointment_id: appointmentId || null,
    source: source || (appointmentId ? 'reception' : 'walk_in')
  });
}

function careStatusBadge(s) {
  const map = {
    active: ['ok', 'Under care'], dropped_out: ['high', 'Lost to follow-up'],
    lost_to_follow_up: ['high', 'Lost to follow-up'], transferred: ['', 'Transferred'],
    deceased: ['', 'Deceased'],
  };
  return map[s] || ['', s || ''];
}
function shortDate(dt) {
  if (!dt) return '';
  const d = new Date(String(dt).replace(' ', 'T'));
  return isNaN(d) ? '' : d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}
// Map a patient list object  the patients-page row:
// [ava, name, "sex  age", phone, dx, badgeCls, badgeTxt, lastVisit, code, facility, control_status, care_status]
function mapPatientListRow(r) {
  const [badgeCls, badgeTxt] = careStatusBadge(r.care_status);
  const sexAge = patientSexAgeFromRow(r);
  const code = cleanClientIdentifier(r.patient_code || r.medisoft_patient_id || '');
  return [initials(r.full_name), r.full_name, sexAge, r.phone || '', conditionFromRow(r) || '—', badgeCls, badgeTxt,
    shortDate(r.last_visit_at), code || r.patient_code || '', r.facility_name || '',
    /* r[10]: reading status (controlled | uncontrolled | no_recent_reading | new); older servers send control_status only */
    r.reading_status || r.control_status || 'unknown', r.care_status || '', r.id || '', r.medisoft_patient_id || '',
    // r[14]: NCD registration date as raw ISO (YYYY-MM-DD) - the earliest ncds
    // record per client, same derivation as the control-status grace period.
    String(r.registered_on || '').slice(0, 10)];
}

// Full patients-page view (rows + stats + summary) for a diagnosis key.
async function fetchPatientsView(dx) {
  dx = dx || 'all';
  if (!backendEnabled()) return PATIENTS[dx] || PATIENTS.all;
  // One request, not two (performance plan step 1, 2026-09-05): the list
  // response now carries `stats` computed from the same server-side pass.
  // The separate ?summary=1 call is kept only as a fallback for an older
  // server that does not attach them.
  const listRes = await apiCall('GET', API_BASE + '/patients.php?dx=' + encodeURIComponent(dx));
  const list = listRes.ok && listRes.data ? (listRes.data.data ?? listRes.data) : null;
  const inlineStats = listRes.ok && listRes.data && listRes.data.stats && typeof listRes.data.stats === 'object'
    ? listRes.data.stats : null;
  if (!Array.isArray(list)) {
    return {
      rows: [],
      title: PATIENTS[dx] ? PATIENTS[dx].title : 'Patients',
      summary: 'Showing 0 patients',
      stats: {
        active: 0, inactive: 0, controlled: 0, uncontrolled: 0,
        lost: 0, transferred: 0, deceased: 0,
        under_confirmation: 0, recently_enrolled: 0, no_recent_reading: 0,
        missed_appt: 0, not_seen_6m: 0, high_risk: 0, total: 0,
      },
    };
  }
  const stats = inlineStats
    || (await getBackend('patients.php?summary=1&dx=' + encodeURIComponent(dx), null)) || {};
  const rows = list.map(mapPatientListRow);
  // Registered per cohort (all/htn/dm/asthma/hf) computed server-side by the
  // shared cohort rule - the disease-tab badges read these, never a word match.
  const cohortCounts = listRes.data && listRes.data.cohort_counts && typeof listRes.data.cohort_counts === 'object'
    ? listRes.data.cohort_counts : null;
  return {
    rows,
    cohort_counts: cohortCounts,
    title: PATIENTS[dx] ? PATIENTS[dx].title : 'Patients',
    summary: 'Showing ' + rows.length + ' patients',
    stats: {
      active: stats.active || 0, inactive: stats.inactive || 0,
      controlled: stats.controlled || 0, uncontrolled: stats.uncontrolled || 0,
      lost: stats.lost || 0, transferred: stats.transferred || 0, deceased: stats.deceased || 0,
      under_confirmation: stats.under_confirmation || 0,
      // Enrolled < 3 months ago: in care but not yet assessable for control.
      // patients.js subtracts this from the control-% denominator, mirroring
      // the HTN facility dashboard's grace period.
      recently_enrolled: stats.recently_enrolled || 0,
      no_recent_reading: stats.no_recent_reading || 0,
      missed_appt: stats.missed_appt || 0,
      not_seen_6m: stats.not_seen_6m || 0,
      high_risk: stats.high_risk || 0, total: stats.total || 0,
    },
  };
}

// Server-side patient search (name / phone / code) within a diagnosis.
async function fetchPatientsSearch(dx, q) {
  if (!backendEnabled()) {
    const demo = (PATIENTS[dx] || PATIENTS.all || { rows: [] }).rows || [];
    const t = String(q || '').toLowerCase();
    return demo.filter(r => (r[1] + ' ' + r[3]).toLowerCase().includes(t));
  }
  const rows = await getBackend('patients.php?dx=' + encodeURIComponent(dx || 'all') + '&q=' + encodeURIComponent(q || ''), null);
  return (rows || []).map(mapPatientListRow);
}

async function fetchWorklistSummary(date, opts) {
  // Backend endpoint: GET api/worklist-summary.php?date=YYYY-MM-DD[&facility_id=&district=]
  return getBackend('worklist-summary.php?date=' + encodeURIComponent(date || '') + worklistScopeQS(opts), null);
}

async function fetchPatientsByDiagnosis(dx) {
  // Backend endpoint: GET api/patients.php?dx={diagnosis}
  // Demo shape: PATIENTS object used by patients.js.
  if (!backendEnabled()) return PATIENTS;
  const rows = await getBackend('patients.php?dx=' + encodeURIComponent(dx || 'all'), null);
  if (!rows) return PATIENTS;
  return { summary: 'Showing ' + rows.length + ' patients', rows: rows.map(mapPatientObjectToRow) };
}

async function fetchPatientDetail(patientId) {
  // Backend endpoint: GET api/patients.php?id={id or MS patient code}
  return getBackend('patients.php?id=' + encodeURIComponent(patientId || ''), null);
}

/* --------------------------------------------------------------- calendar ---
   Map the appointments.visit_type enum to the 5 colored buckets the calendar
   grid/legend uses, plus human labels for the day-detail panel. */
const CAL_VISIT_BUCKET = {
  ncd_followup: 'ncd', ncd_followup_lab_review: 'ncd', lab_review: 'lab',
  bp_confirmation: 'bp', bs_confirmation: 'bp',
  refill: 'rx', urgent: 'urg',
  transfer_review: 'ncd', counselling: 'ncd',
};
const CAL_VISIT_LABEL = {
  ncd_followup: 'NCD follow-up', ncd_followup_lab_review: 'NCD follow-up & lab review', lab_review: 'Lab review',
  bp_confirmation: 'BP confirmation', bs_confirmation: 'BS confirmation',
  refill: 'Medication refill', urgent: 'Urgent / walk-in',
  transfer_review: 'Transfer review', counselling: 'Counselling',
};
function calVisitBucket(vt) { return CAL_VISIT_BUCKET[vt] || 'ncd'; }
function calVisitLabel(vt) { return CAL_VISIT_LABEL[vt] || (vt ? String(vt).replace(/_/g, ' ') : 'Visit'); }
function calYmd(d) {
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
// Monday..Sunday window containing `d` (clinic week), as YYYY-MM-DD bounds.
function calWeekBounds(d) {
  const base = new Date(d.getFullYear(), d.getMonth(), d.getDate());
  const dow = base.getDay();               // 0=Sun..6=Sat
  const offsetToMon = (dow + 6) % 7;       // days since Monday
  const start = new Date(base); start.setDate(base.getDate() - offsetToMon);
  const end = new Date(start); end.setDate(start.getDate() + 6);
  return { weekStart: calYmd(start), weekEnd: calYmd(end) };
}

// Aggregate raw appointment rows into the calendar's view model:
//   { month, counts:{day:{ncd,lab,bp,rx,urg}}, appointments:{day:[appt]}, kpis }
function buildCalendarView(rows, yyyymm) {
  const counts = {};
  const appointments = {};
  const today = new Date();
  const todayStr = calYmd(today);
  const { weekStart, weekEnd } = calWeekBounds(today);
  let kToday = 0, kWeek = 0, kMissed = 0, kArrived = 0;
  const types = {};
  (Array.isArray(rows) ? rows : []).forEach(r => {
    const dateStr = String(r.appointment_date || '').slice(0, 10);
    const day = parseInt(dateStr.slice(8, 10), 10);
    if (!day) return;
    const bucket = calVisitBucket(r.visit_type);
    counts[day] = counts[day] || { ncd: 0, lab: 0, bp: 0, rx: 0, urg: 0 };
    counts[day][bucket]++;
    const age = ageFromDob(r.date_of_birth);
    const meta = [sexLetter(r.sex) + (age ? '' + age : ''), r.patient_code].filter(Boolean).join('  ');
    const [badgeCls, badgeTxt] = statusBadge(r.status);
    (appointments[day] = appointments[day] || []).push({
      time: String(r.appointment_time || '').slice(0, 5) || '',
      name: r.full_name || r.patient_code || 'Patient',
      initials: initials(r.full_name),
      meta,
      code: r.patient_code || '',
      patientId: r.patient_id || r.id || null,
      apptId: r.id || null,
      typeLabel: calVisitLabel(r.visit_type) + (r.conditions_text ? '  ' + r.conditions_text : ''),
      status: r.status || 'booked',
      badgeCls, badgeTxt,
      slotCls: bucket === 'ncd' ? '' : bucket,
    });
    if (dateStr === todayStr) { kToday++; types[r.visit_type] = 1; if (r.status === 'arrived') kArrived++; }
    if (dateStr >= weekStart && dateStr <= weekEnd) { kWeek++; if (r.status === 'missed') kMissed++; }
  });
  Object.keys(appointments).forEach(d => appointments[d].sort((a, b) => a.time.localeCompare(b.time)));
  return {
    month: yyyymm || todayStr.slice(0, 7),
    counts, appointments,
    kpis: { today: kToday, week: kWeek, missed: kMissed, arrivedToday: kArrived, todayTypes: Object.keys(types).length },
    demo: false,
  };
}

// Normalized month view for the Calendar page. Falls back to demo data
// (calData/dayAppointments) when the backend is off or unreachable.
async function fetchCalendar(yyyymm) {
  // Backend endpoint: GET api/appointments.php?month=YYYY-MM  { ok, data:[rows] }
  if (!backendEnabled()) {
    return { month: yyyymm || null, counts: calData, appointments: dayAppointments, kpis: null, demo: true };
  }
  const rows = await getBackend('appointments.php?month=' + encodeURIComponent(yyyymm || ''), null);
  if (!Array.isArray(rows)) {
    return { month: yyyymm || null, counts: (typeof calData !== 'undefined' ? calData : {}), appointments: (typeof dayAppointments !== 'undefined' ? dayAppointments : {}), kpis: null, demo: true };
  }
  return buildCalendarView(rows, yyyymm);
}

async function fetchClosures(yyyymm) {
  // Backend endpoint: GET api/appointments.php?action=closures&month=YYYY-MM
  //    { month, closures:{ day:int  reason }, working_days:[0..6] }
  if (!backendEnabled()) return { closures: {}, working_days: [1, 2, 3, 4, 5] };
  return getBackend('appointments.php?action=closures&month=' + encodeURIComponent(yyyymm || ''),
    { closures: {}, working_days: [1, 2, 3, 4, 5] });
}

// Roll a proposed date BACK to the latest open clinic day on/before it (closures/
// holidays/non-working days) so a review never falls after the medication supply
// runs out. GET api/appointments.php?action=prev_open_day&date=YYYY-MM-DD
//    { date, shifted, reason }.  Falls back to the input date when backend is off.
async function fetchPrevOpenDay(date) {
  if (!backendEnabled()) return { date: date || '', shifted: false, reason: null };
  return getBackend('appointments.php?action=prev_open_day&date=' + encodeURIComponent(date || ''),
    { date: date || '', shifted: false, reason: null });
}

async function fetchDashboard(months) {
  // Live aggregate powering the whole Dashboard page (HTN / Diabetes / Overdue).
  // GET api/dashboard.php?months=12  { htn, dm, overdue, trend, totals, updated_at }.
  // Returns null in demo mode / on failure so dashboard.js keeps the static markup.
  return getBackend('dashboard.php?months=' + encodeURIComponent(months || 12), null);
}

async function triggerRealtimeSync() {
  if (!backendEnabled()) return null;
  try {
    return await getBackend('realtime-sync.php', null);
  } catch (e) {
    return null;
  }
}

async function fetchHmisReport(yyyymm, from, to) {
  // Backend endpoint: GET api/reports-hmis.php?month=YYYY-MM[&from=YYYY-MM-DD&to=YYYY-MM-DD]
  let qs = 'reports-hmis.php?month=' + encodeURIComponent(yyyymm || '');
  if (from) qs += '&from=' + encodeURIComponent(from);
  if (to) qs += '&to=' + encodeURIComponent(to);
  return getBackend(qs, null);
}

async function fetchFollowUpList(cohort) {
  // Backend endpoint: GET api/followup.php?issue={key}  (rows only)
  return getBackend('followup.php?issue=' + encodeURIComponent(cohort || 'all'), null);
}

// Full queue payload incl. true cohort/status totals  { data, counts, total, ... }.
// Returns null when the backend is disabled/unreachable so the page can fall back.
async function fetchFollowUpQueue(cohort, limit) {
  if (!backendEnabled()) return null;
  const qs = 'issue=' + encodeURIComponent(cohort || 'all') + '&limit=' + encodeURIComponent(limit || 600);
  const res = await apiCall('GET', API_BASE + '/followup.php?' + qs);
  return res && res.ok && res.data ? res.data : null;
}

async function fetchHieRecords(patientId) {
  // Backend endpoint: GET api/hie-records.php?patient_id={id}
  return getBackend('hie-records.php?patient_id=' + encodeURIComponent(patientId || ''), null);
}

// Build the patient query-string from {id, code} or a raw id/code.
function patientQuery(patient) {
  if (patient && typeof patient === 'object') {
    if (patient.id) return 'patient_id=' + encodeURIComponent(patient.id);
    if (patient.code) return 'patient_code=' + encodeURIComponent(patient.code);
    return '';
  }
  var v = String(patient || '');
  return /^MS-/i.test(v) ? 'patient_code=' + encodeURIComponent(v) : 'patient_id=' + encodeURIComponent(v);
}

// Patient vitals history (newest first). Returns [] in demo mode / on failure.
async function fetchVitals(patient, encounterId) {
  if (!backendEnabled()) return [];
  var qs = patientQuery(patient);
  if (!qs) return [];
  if (encounterId) qs += '&encounter_id=' + encodeURIComponent(encounterId);
  var rows = await getBackend('vitals.php?' + qs, null);
  return Array.isArray(rows) ? rows : [];
}

// Aggregate patient overview snapshot for the Care modal's Overview tab.
// Backend: GET api/patient-overview.php?patient_id|patient_code=...  { ok, data:{...} }
// Returns the full overview object, or null in demo mode / on failure so the
// frontend falls back to the condition-derived demo snapshot.
async function fetchPatientOverview(patient) {
  if (!backendEnabled()) return null;
  var qs = patientQuery(patient);
  if (!qs) return null;
  var data = await getBackend('patient-overview.php?' + qs, null);
  return (data && typeof data === 'object' && data.patient) ? data : null;
}

// Patient diagnoses (problem list / encounter diagnoses, newest first).
// Backend: GET api/diagnoses.php?patient_id|patient_code=...   { ok, data:[rows] }
// Returns [] in demo mode / on failure so the Diagnosis tab falls back to context demo.
async function fetchDiagnoses(patient) {
  if (!backendEnabled()) return [];
  var qs = patientQuery(patient);
  if (!qs) return [];
  var rows = await getBackend('diagnoses.php?' + qs, null);
  return Array.isArray(rows) ? rows : [];
}

// Persist a single diagnosis immediately  POST api/diagnoses.php.
// Used by the Diagnosis tab so "+ Add" saves to the DB right away (does not wait
// for encounter close). Returns a flat { ok, id } (the backend nests id under
// data, so we unwrap it here). In demo mode returns a stub so the UI keeps working.
async function saveDiagnosis(payload) {
  if (!backendEnabled()) return { ok: true, id: null };
  var res = await apiCall('POST', API_BASE + '/diagnoses.php', payload || {});
  var id = (res && res.data && (res.data.id != null)) ? res.data.id : null;
  return { ok: !!(res && res.ok), id: id, error: res && res.error };
}

// Carry the patient's chronic NCD problem list into today's visit.
// Backend records each condition against the encounter AND puts it on the
// Medisoft insurance file (diag_client), idempotently. Returns
// { ok, carried:[...], warnings:[...] } — warnings list conditions that did NOT
// reach the insurance file, so the tab can flag them.
async function carryForwardDiagnoses(patient) {
  if (!backendEnabled()) return { ok: true, carried: [], warnings: [] };
  const payload = {
    patient_id: (patient && patient.id) || null,
    patient_code: (patient && patient.code) || null,
    encounter_id: (patient && patient.encounterId) || null,
  };
  const res = await apiCall('POST', API_BASE + '/diagnoses.php?action=carry_forward', payload);
  const d = (res && res.data) || {};
  if (d.encounter_id && patient && !patient.encounterId) patient.encounterId = d.encounter_id;
  return { ok: !!(res && res.ok), carried: d.carried || [], warnings: d.warnings || [], error: res && res.error };
}

// Soft-delete (void) a diagnosis row  DELETE api/diagnoses.php?id=
async function voidDiagnosis(id, reason) {
  if (!backendEnabled()) return { ok: true };
  var qs = 'id=' + encodeURIComponent(id);
  if (reason) qs += '&reason=' + encodeURIComponent(reason);
  return apiCall('DELETE', API_BASE + '/diagnoses.php?' + qs);
}

// Update an existing diagnosis (e.g. confirm SuspectedActive, mark Resolved) 
// PATCH api/diagnoses.php. fields may include diagnosis_status, severity, etc.
async function updateDiagnosis(id, fields) {
  if (!backendEnabled()) return { ok: true };
  var body = Object.assign({ id: id }, fields || {});
  return apiCall('PATCH', API_BASE + '/diagnoses.php', body);
}

/* --------------------------------------------------------------- medications ---
   Formulary catalog, patient prescription history, and live prescribing. The
   Medication tab uses these so it behaves like the Diagnosis tab: history loads
   from the DB and "Send to pharmacy" persists immediately (status
   pending_dispensing) instead of waiting for encounter close. */

// Formulary/catalog (no patient)  [{ id, medication_name, default_dose, pack_size,
// default_form, default_route, default_frequency }]. [] in demo mode / on failure.
async function fetchMedicationCatalog() {
  if (!backendEnabled()) return [];
  var rows = await getBackend('medications.php', null);
  return Array.isArray(rows) ? rows : [];
}

// Live medication stock balances from the ledger.
// Backend: GET api/medication-stock.php  [{ medication_id, medication_name,
// reorder_level, on_hand, batch_no, expiry_date, status }]. [] in demo/on failure.
async function fetchMedicationStock() {
  if (!backendEnabled()) return [];
  var rows = await getBackend('medication-stock.php', null);
  return Array.isArray(rows) ? rows : [];
}

// Live consumable stock (catalog + ledger balance), used by the Stock Visibility
// page for lab supplies. Optional category filter, e.g. ['reagent','sampling'].
// Backend: GET api/consumables.php[?categories=a,b]  [{ consumable_id, code,
// consumable_name, unit, default_qty, reorder_level, category, on_hand, status }].
// Returns [] in demo mode / on failure.
async function fetchConsumableStock(categories) {
  if (!backendEnabled()) return [];
  var qs = (Array.isArray(categories) && categories.length)
    ? '?categories=' + encodeURIComponent(categories.join(','))
    : '';
  var rows = await getBackend('consumables.php' + qs, null);
  return Array.isArray(rows) ? rows : [];
}

// Search the live Medisoft product catalogue (kinyinya.products) by name.
// GET api/medisoft-products.php?q=  [{ prod_id, name, unit_price, insured, on_hand }].
async function searchMedisoftProducts(q) {
  if (!backendEnabled()) return [];
  if (!q || String(q).trim().length < 2) return [];
  var rows = await getBackend('medisoft-products.php?q=' + encodeURIComponent(q), null);
  return Array.isArray(rows) ? rows : [];
}

// Dispense a prescription from the nurse's kit (or pharmacy)  POST
// api/medication-dispensing.php. Decrements stock and flips the order status.
// Returns { ok, id, status, available, error }  `available` is set on a stock block.
async function dispenseMedication(prescriptionId, qty) {
  if (!backendEnabled()) return { ok: true, status: 'dispensed' };
  var res = await apiCall('POST', API_BASE + '/medication-dispensing.php', { prescription_id: prescriptionId, dispensed_quantity: qty });
  var d = (res && res.data) ? res.data : {};
  return {
    ok: !!(res && res.ok),
    id: (d.id != null) ? d.id : null,
    status: d.status || null,
    available: d.available,
    error: res && res.error
  };
}

// Patient prescription history (newest first), with readable catalog names.
async function fetchPrescriptions(patient) {
  if (!backendEnabled()) return [];
  var qs = patientQuery(patient);
  if (!qs) return [];
  if (patient && patient.includeAllPrescriptions) qs += '&include_all=1';
  var rows = await getBackend('medications.php?' + qs + '&nurse_only=1', null);
  return Array.isArray(rows) ? rows : [];
}

// Persist one prescription immediately  POST api/medications.php.
// Returns flat { ok, id, encounter_id } (unwrapped from the nested response).
async function savePrescription(payload) {
  if (!backendEnabled()) return { ok: true, id: null, encounter_id: null };
  var method = payload.id ? 'PATCH' : 'POST';
  var res = await apiCall(method, API_BASE + '/medications.php', payload || {});
  var data = (res && res.data) ? res.data : {};
  var medisoft = data.medisoft || {};
  return {
    ok: !!(res && res.ok),
    id: (data.id != null) ? data.id : null,
    encounter_id: (data.encounter_id != null) ? data.encounter_id : null,
    error: res && res.error,
    medisoft: {
      status: medisoft.status || null,
      message: medisoft.message || null,
      reason: medisoft.reason || null,
      order_id: medisoft.order_id || null
    }
  };
}

/* ----------------------------------------------------------- consumables ---
   Medication-related consumables (syringes, swabs, strips). Catalog carries
   live stock; usage is recorded per encounter and decrements the ledger. */
async function fetchConsumableCatalog(categories, q) {
  if (!backendEnabled()) return [];
  var ep = 'consumables.php?categories=' + encodeURIComponent(categories || '');
  if (q) ep += '&q=' + encodeURIComponent(q);
  var rows = await getBackend(ep, null);
  return Array.isArray(rows) ? rows : [];
}
async function fetchEncounterConsumables(patient) {
  if (!backendEnabled()) return { encounter_id: null, data: [] };
  var qs = patientQuery(patient);
  if (!qs) return { encounter_id: null, data: [] };
  var res = await apiCall('GET', API_BASE + '/consumables.php?' + qs);
  var d = (res && res.data) ? res.data : {};
  return { encounter_id: d.encounter_id || null, data: Array.isArray(d.data) ? d.data : [] };
}
async function saveConsumable(payload) {
  if (!backendEnabled()) return { ok: true, id: null, encounter_id: null };
  var res = await apiCall('POST', API_BASE + '/consumables.php', payload || {});
  var d = (res && res.data) ? res.data : {};
  var avail = (d.context && d.context.available != null) ? d.context.available : d.available;
  return { ok: !!(res && res.ok), id: d.id != null ? d.id : null, encounter_id: d.encounter_id || null, available: avail, error: res && res.error };
}
async function voidConsumable(id) {
  if (!backendEnabled()) return { ok: true };
  return apiCall('DELETE', API_BASE + '/consumables.php?id=' + encodeURIComponent(id));
}

// Per-visit medication counselling note (stored on the encounter).
// GET api/medications.php?action=counselling  { encounter_id, counselling_note }.
async function fetchCounsellingNote(patient) {
  if (!backendEnabled()) return { counselling_note: null, encounter_id: null };
  var qs = patientQuery(patient);
  if (!qs) return { counselling_note: null, encounter_id: null };
  var res = await apiCall('GET', API_BASE + '/medications.php?action=counselling&' + qs);
  var d = (res && res.data) ? res.data : {};
  return { counselling_note: d.counselling_note || '', encounter_id: d.encounter_id || null };
}
// POST api/medications.php?action=counselling  saves the note, returns { ok, encounter_id }.
async function saveCounsellingNote(payload) {
  if (!backendEnabled()) return { ok: true, encounter_id: null };
  var res = await apiCall('POST', API_BASE + '/medications.php?action=counselling', payload || {});
  var d = (res && res.data) ? res.data : {};
  return { ok: !!(res && res.ok), encounter_id: d.encounter_id || null, error: res && res.error };
}

// Update fields on an existing prescription (e.g. record a non-dispense reason) 
// PATCH api/medications.php. `fields` may include non_dispense_reason, dose, etc.
async function updatePrescription(id, fields) {
  if (!backendEnabled()) return { ok: true };
  return apiCall('PATCH', API_BASE + '/medications.php', Object.assign({ id: id }, fields || {}));
}

// Soft-delete (void / cancel) a prescription  DELETE api/medications.php?id=
async function voidPrescription(id, reason) {
  if (!backendEnabled()) return { ok: true };
  var qs = 'id=' + encodeURIComponent(id);
  if (reason) qs += '&reason=' + encodeURIComponent(reason);
  return apiCall('DELETE', API_BASE + '/medications.php?' + qs);
}

// Per-visit clinical impression / assessment note.
// GET api/diagnoses.php?action=assessment  { impression_note, encounter_id }.
async function fetchDiagnosisAssessment(patient) {
  var empty = { impression_note: null, encounter_id: null };
  if (!backendEnabled()) return empty;
  var qs = patientQuery(patient);
  if (!qs) return empty;
  if (patient && patient.encounterId) qs += '&encounter_id=' + encodeURIComponent(patient.encounterId);
  var res = await apiCall('GET', API_BASE + '/diagnoses.php?action=assessment&' + qs);
  return (res && res.data) ? res.data : empty;
}

// Save the impression note (upsert)  POST api/diagnoses.php?action=assessment.
async function saveDiagnosisAssessment(payload) {
  if (!backendEnabled()) return { ok: true };
  return apiCall('POST', API_BASE + '/diagnoses.php?action=assessment', payload || {});
}

/* ========================================================================
   WRITE endpoints
   ======================================================================== */

async function saveEncounter(payload) {
  // Backend endpoint: POST api/encounters.php
  var body = normalizeEncounterPayload(payload);
  // encounter_date is honoured by the endpoint (COALESCE(:encounter_date,NOW())),
  // so a draft saved on a back-dated worklist lands on the right day too.
  if (body && !body.encounter_date) {
    var vd = currentVisitDate();
    var today = (typeof window.getWorklistToday === 'function') ? window.getWorklistToday() : '';
    // Only when genuinely back-dated. On today we leave it unset so the server
    // keeps NOW() and the real clock time is preserved.
    if (vd && today && vd < today) { body.encounter_date = vd + ' 12:00:00'; }
  }
  return postBackend('encounters.php', body);
}

// The date the clinical record should be written against. The worklist can be
// parked on any day, so a visit closed while viewing 14 Aug must be stored as
// 14 Aug, not as the server's today. Returns '' when the worklist module is not
// loaded, which leaves the backend on its NOW() default.
function currentVisitDate() {
  try {
    return (typeof window.getWorklistDate === 'function') ? (window.getWorklistDate() || '') : '';
  } catch (e) { return ''; }
}

// Transactional visit finalize  POST api/encounters.php?action=close
async function closeEncounterBackend(payload) {
  // visit_date is added by apiCall for every write; nothing extra needed here.
  return postBackend('encounters.php?action=close', payload || {});
}

async function createAppointment(payload) {
  // Backend endpoint: POST api/appointments.php
  return postBackend('appointments.php', normalizeAppointmentPayload(payload));
}

// Update / reschedule an existing appointment  PATCH api/appointments.php
async function updateAppointment(payload) {
  return patchBackend('appointments.php', payload || {});
}

// Latest/upcoming appointment for a patient -> GET api/appointments.php?patient_id=
// Used by the Next Appointment tab to repopulate on modal reopen.
async function fetchPatientNextAppointment(patient) {
  if (!backendEnabled()) return null;
  patient = patient || {};
  var ref = patient.id || patient.patient_id || patient.code || patient.patient_code;
  if (!ref) return null;
  var key = patient.id ? 'patient_id' : 'patient_code';
  var res = await getBackend('appointments.php?' + key + '=' + encodeURIComponent(ref), null);
  // getBackend returns the unwrapped data payload (the appointment row or null).
  return (res && res.appointment_date) ? res : null;
}

async function sendFollowUpSms(payload = {}) {
  // Backend endpoint: POST api/followup.php
  return postBackend('followup.php', {
    patient_ids: payload.patient_ids || payload.patientIds || [],
    issue_type: payload.issue_type || payload.issue || 'other',
    template: payload.template || payload.message || null,
    outreach_status: payload.outreach_status || 'texted-manually'
  });
}

async function updateFollowUpEvent(payload = {}) {
  // Backend endpoint: PATCH api/followup.php
  return patchBackend('followup.php', payload);
}

async function submitHmisReport(payload) {
  // Backend endpoint: POST api/reports-hmis.php
  return postBackend('reports-hmis.php', payload);
}

async function saveSettings(payload) {
  // Backend endpoint: POST api/settings.php
  return postBackend('settings.php', payload);
}

async function loadSettings() {
  // Backend endpoint: GET api/settings.php 
  //   { settings:{key:val}, settings_rows, conditions, medications, lab_tests }
  return getBackend('settings.php', {
    settings: {}, settings_rows: [], conditions: [], medications: [], lab_tests: []
  });
}

async function createPatient(payload) {
  // Backend endpoint: POST api/patients.php
  return postBackend('patients.php', payload);
}

// Update a patient's care status (and, for deaths, the death detail) 
// PATCH api/patients.php. Accepts {id} or {patient_code}; the profile modal only
// carries the MS- code, which the backend resolves to the internal id.
async function updatePatientCareStatus(payload) {
  return patchBackend('patients.php', payload || {});
}

// Save pregnancy / contraception flags for a patient  PATCH api/patients.php.
// `fields` = { pregnancy_status?, on_contraception? }. Accepts the care-modal
// patient object ({id|code}) and resolves whichever identifier is present.
async function savePatientFlags(patient, fields) {
  const p = patient || {};
  const payload = Object.assign({}, fields || {});
  if (p.id) payload.id = p.id; else if (p.code) payload.patient_code = p.code;
  return patchBackend('patients.php', payload);
}

// Record a patient's death from the patient profile (no encounter required).
// payload: { patient_code|id, date_of_death, death_report_source, death_cause? }
async function markPatientDeceased(payload) {
  return updatePatientCareStatus(Object.assign({ care_status: 'deceased' }, payload || {}));
}

// Normalise a vitals form object  DB-column payload (drops blanks).
function normalizeVitalsPayload(payload = {}) {
  var out = {
    patient_id: payload.patient_id || payload.patientId || null,
    patient_code: payload.patient_code || payload.patientCode || null,
    encounter_id: payload.encounter_id || payload.encounterId || null
  };
  ['systolic_bp', 'diastolic_bp', 'pulse', 'temperature_c', 'weight_kg', 'height_cm',
   'spo2', 'fbs_mg_dl', 'rbs_mg_dl', 'respiratory_rate', 'waist_cm', 'pain_score', 'clinical_note', 'measured_at'
  ].forEach(function (k) {
    if (payload[k] !== undefined && payload[k] !== null && payload[k] !== '') out[k] = payload[k];
  });
  if (payload.force_new) out.force_new = true;
  return out;
}

// Save (upsert) vitals for the current encounter  POST api/vitals.php
async function saveVitals(payload) {
  var body = normalizeVitalsPayload(payload);
  // Vitals autosave before the encounter is closed, so it needs the same
  // clinical date; without this a back-dated visit's vitals land on today.
  if (body) {
    var vd = currentVisitDate();
    var today = (typeof window.getWorklistToday === 'function') ? window.getWorklistToday() : '';
    if (vd && today && vd < today) {
      if (!body.measured_at) { body.measured_at = vd + ' 12:00:00'; }
      // vitals.php creates the encounter when none is open, so it needs the
      // date too — otherwise the encounter row is stamped today and the whole
      // visit hangs off the wrong day.
      if (!body.visit_date) { body.visit_date = vd; }
    }
  }
  return postBackend('vitals.php', body);
}

// Complaints for the patient's current encounter. Returns the full GET response
// ({data, encounter_id, no_complaints_today}) in demo mode as an empty shell.
async function fetchComplaints(patient) {
  var empty = { data: [], encounter_id: null, no_complaints_today: null };
  if (!backendEnabled()) return empty;
  var qs = patientQuery(patient);
  if (!qs) return empty;
  // Prefer the encounter the care session already resolved (e.g. from vitals),
  // so complaints read/write the same encounter even if it's already closed.
  if (patient && patient.encounterId) qs += '&encounter_id=' + encodeURIComponent(patient.encounterId);
  var res = await apiCall('GET', API_BASE + '/complaints.php?' + qs);
  return (res && res.ok && res.data) ? res.data : empty;
}

// Replace-sync the full complaint set for an encounter  POST api/complaints.php?action=replace
async function syncComplaints(payload) {
  return postBackend('complaints.php?action=replace', payload || {});
}

/* ----------------------------------------------------------------- labs --- */
// Active lab test catalog (id, code, display_name, sample_type, unit).
async function fetchLabCatalog() {
  if (!backendEnabled()) return [];
  var res = await apiCall('GET', API_BASE + '/lab-tests.php?t=' + Date.now());
  return (res && res.ok && res.data && res.data.data) ? res.data.data : [];
}

// The patient's lab orders + tests + results (one row per ordered test).
async function fetchLabOrders(patient) {
  if (!backendEnabled()) return [];
  var qs = patientQuery(patient);
  if (!qs) return [];
  if (patient && patient.encounterId) qs += '&encounter_id=' + encodeURIComponent(patient.encounterId);
  var res = await apiCall('GET', API_BASE + '/lab-tests.php?' + qs);
  return (res && res.ok && res.data && res.data.data) ? res.data.data : [];
}

// Replace-sync the encounter's ordered tests  POST api/lab-tests.php?action=sync
async function syncLabOrders(payload) {
  return postBackend('lab-tests.php?action=sync', payload || {});
}

// Remove a single ordered test (no result yet)  DELETE api/lab-tests.php?order_test_id=
// Remove an ordered test. opts.force cancels a test that already has a result
// (the result is preserved; the request is marked cancelled and the Medisoft
// charge reversed). opts.reason is recorded in the audit log.
async function removeLabOrderTest(orderTestId, opts) {
  var qs = 'order_test_id=' + encodeURIComponent(orderTestId);
  if (opts && opts.force) qs += '&force=1';
  if (opts && opts.reason) qs += '&reason=' + encodeURIComponent(opts.reason);
  return apiCall('DELETE', API_BASE + '/lab-tests.php?' + qs);
}

// Full lab state for the patient's encounter: { data:[orders], no_labs_today, lab_note }.
async function fetchLabState(patient) {
  var empty = { data: [], no_labs_today: null, lab_note: null };
  if (!backendEnabled()) return empty;
  var qs = patientQuery(patient);
  if (!qs) return empty;
  if (patient && patient.encounterId) qs += '&encounter_id=' + encodeURIComponent(patient.encounterId);
  qs += '&today=1'; // Lab Tests tab shows only this visit's labs (ordered/resulted today).
  var res = await apiCall('GET', API_BASE + '/lab-tests.php?' + qs);
  return (res && res.ok && res.data) ? res.data : empty;
}

// Enter/update a result for an ordered test  POST api/lab-results.php
async function saveLabResult(payload) {
  return postBackend('lab-results.php', payload || {});
}

// Nurse rapid / point-of-care results (rapid_tests).
async function fetchRapidTests(patient) {
  if (!backendEnabled()) return [];
  var qs = patientQuery(patient);
  if (!qs) return [];
  if (patient && patient.encounterId) qs += '&encounter_id=' + encodeURIComponent(patient.encounterId);
  qs += '&today=1'; // POC list shows only this visit's point-of-care results (performed today).
  var res = await apiCall('GET', API_BASE + '/rapid-tests.php?' + qs);
  return (res && res.ok && res.data && res.data.data) ? res.data.data : [];
}
async function saveRapidTest(payload) { return postBackend('rapid-tests.php', payload || {}); }
async function deleteRapidTest(id) { return apiCall('DELETE', API_BASE + '/rapid-tests.php?id=' + encodeURIComponent(id)); }

// Edit a specific vitals row  PATCH api/vitals.php
async function updateVitals(payload) {
  return patchBackend('vitals.php', payload);
}

/* Concurrent identical GETs are collapsed into one request.
   Several pages kick off two independent loads of the same view at once - the
   Patients page asks for the register and, in the same tick, asks again to
   compute the tab counts; Calendar and Follow-up do the equivalent. Neither had
   populated its cache yet, so the browser issued two identical requests and the
   server ran the same multi-second query twice. Keyed by method+url and cleared
   as soon as the request settles, so this only ever merges requests that were
   genuinely in flight together - it is not a response cache and cannot serve
   stale data. */
var IN_FLIGHT_GETS = {};

async function apiCall(method, url, body) {
  // Report activity to the page-switch loader (loader.js). Counting here, at
  // the single choke point, is what lets the indicator hide exactly when the
  // new page's data has arrived — no per-page wiring needed.
  var L = window.AppLoader;
  if (L && L.begin) { L.begin(); }
  try {
    if (method === 'GET') {
      var key = 'GET ' + url;
      if (IN_FLIGHT_GETS[key]) { return await IN_FLIGHT_GETS[key]; }
      var pending = apiCallRaw(method, url, body);
      IN_FLIGHT_GETS[key] = pending;
      try { return await pending; }
      finally { delete IN_FLIGHT_GETS[key]; }
    }
    return await apiCallRaw(method, url, body);
  } finally {
    if (L && L.end) { L.end(); }
  }
}

/* Automatic retry (2026-09-23), twice for a read, once for a write. Retried:
   the request never left (network error) or the server was unavailable
   (502/503/504), and for reads also a 500 with no JSON body (a crash). A write's
   500 / 422 means the server ran it and refused, so it is never repeated - that
   could double an order or an appointment. */
async function apiCallRaw(method, url, body) {
  const isRead = method === 'GET';
  const waits = isRead ? [400, 1200] : [700];
  let last = null;
  for (let attempt = 0; attempt <= waits.length; attempt++) {
    last = await apiCallOnce(method, url, body);
    if (last.ok || last.status === 401 || last.status === 403) return last;
    const s = last.status || 0;
    // 0 / 502 / 503 / 504: the server was not reached or was busy - worth another try.
    // A read's 500 is retried only when no JSON came back (a crash); a 500 that
    // explains itself ("table not found") will not change a second later.
    const retryable = s === 0 || s === 502 || s === 503 || s === 504 || (isRead && s >= 500 && last.data == null);
    if (!retryable || attempt === waits.length) break;
    await new Promise(r => setTimeout(r, waits[attempt]));
  }
  if (window.ncdReportError && !isRead) window.ncdReportError('write', method + ' ' + url.split('/').pop() + ' -> ' + (last.status || 'network') + ' ' + (last.error || ''));
  return last;
}

async function apiCallOnce(method, url, body) {
  try {
    // Every write carries the clinical date the user is working on. Done here,
    // at the single choke point, so no endpoint can be forgotten: any INSERT
    // that wants the visit date can read visit_date from the body.
    if (method !== 'GET' && body && typeof body === 'object' && !Array.isArray(body)) {
      if (!body.visit_date) {
        var vd = currentVisitDate();
        if (vd) { body = Object.assign({}, body, { visit_date: vd }); }
      }
    }
    const headers = { 'Content-Type': 'application/json' };
    if (AUTH_TOKEN) headers['Authorization'] = 'Bearer ' + AUTH_TOKEN;
    // CSRF only needed for cookie-based, state-changing requests.
    if (CSRF_TOKEN && !AUTH_TOKEN && method !== 'GET') headers['X-CSRF-Token'] = CSRF_TOKEN;
    const res = await fetch(url, {
      method,
      headers,
      credentials: 'same-origin',
      body: body ? JSON.stringify(body) : undefined
    });
    const data = await res.json().catch(() => null);
    if (res.status === 401) {
      // Medisoft session gone (logged out elsewhere / expired): back to Medisoft's
      // login. The module has no login of its own (2026-09-22).
      CURRENT_USER = null;
      if (!window.__ncdAuthRedirect) {
        window.__ncdAuthRedirect = true;
        try { sessionStorage.removeItem('hearts_token'); } catch (e) {}
        window.location.href = '../login.php';
      }
    }
    if (res.status === 403 && data && data.context && data.context.code === 'role') {
      console.warn('[ncd] role refused:', data.error);
    }
    if (!res.ok) return { ok: false, status: res.status, error: data?.error || 'HTTP ' + res.status, data };
    return { ok: data?.ok !== false, data };
  } catch (err) {
    return { ok: false, status: 0, error: err.message };
  }
}
