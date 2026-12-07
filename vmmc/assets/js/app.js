/* VMMC Management - standalone module (Generic VMMC Form, Nov-2026 revision) */
const API = 'api/index.php';
const state = { records: [], clients: [], worklist: [] };
const today = () => new Date().toISOString().slice(0, 10);

async function api(route, opts) {
  const res = await fetch(`${API}?route=${route}`, opts);
  const j = await res.json().catch(() => null);
  if (!j || j.ok === false) throw new Error((j && j.error) || `HTTP ${res.status}`);
  return j;
}
function toast(msg, bad) {
  const t = document.getElementById('toast');
  t.textContent = msg; t.style.background = bad ? '#be123c' : '#0f172a'; t.style.display = 'block';
  setTimeout(() => { t.style.display = 'none'; }, 3500);
}
const esc = (v) => String(v ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
const listText = (v) => Array.isArray(v) ? v.join(' | ') : (v ?? '');

/* ─────────────── Form field definitions (template order) ─────────────── */
const OPT = {
  vmmcEntryPoint: ['1. Static facility (walk-in)','2. Outreach / mobile clinic','3. VMMC campaign','4. Referred from other service (HTS, OPD, ANC partner)','5. Peer / community mobilizer referral','6. Other, specify'],
  contraScreen: ['1. None','2. Bleeding disorder / anticoagulants','3. Active genital infection or ulcer','4. Anatomical abnormality (hypospadias, chordee…)','5. Uncontrolled chronic illness','6. Other, specify'],
  circMethod: ['1. Surgical - dorsal slit','2. Surgical - forceps-guided','3. Surgical - sleeve resection','4. Device - PrePex','5. Device - other, specify'],
  anesthesia: ['1. Local - dorsal penile nerve block','2. Local - ring block','3. Local - eutectic cream (EMLA)','4. Other, specify'],
  aeSeverity: ['1. None','2. Moderate adverse event','3. Severe adverse event'],
  aeType: ['1. Bleeding','2. Infection','3. Hematoma','4. Wound dehiscence','5. Excessive swelling / edema','6. Device-related problem','7. Excessive pain','8. Other, specify'],
  woundCheck: ['1. Normal healing','2. Mild reaction - managed on site','3. Requires intervention / referral'],
  healed: ['1. Fully healed','2. Healing in progress','3. Complicated - referred'],
  tetanus: ['1. Given today','2. Already vaccinated','3. Not given - contraindicated','4. Not given - refused'],
  eligVmmc: ['1. Eligible - male, age 10-49','2. Not eligible - under 10 years','3. Not eligible - 50+ years','4. Not eligible - medical contraindication','5. Not eligible - baseline HIV positive','6. Pending assessment','7. Not eligible - not male (VMMC is for males)'],
  vmmcOutcome: ['1. Circumcised - healed, discharged','2. Circumcised - under follow-up','3. Not circumcised - referred to HIV care','4. Not circumcised - contraindicated','5. Referred out','6. Lost to follow-up','7. Died'],
  vmmcVisit: ['1. First contact / counselling','2. Procedure day','3. Post-op review (day 2)','4. Device removal (day 7)','5. Healing check (6 weeks)','6. Exit visit'],
  prevHiv: ['N - Negative','P - Positive','Inc - Inconclusive','UK - Unknown'],
  hivResult: ['N - Negative','P - Positive','Inc - Inconclusive'],
  tResult: ['N - Negative','P - Positive','Inv - Invalid'],
  t1Name: ['Determine HIV 1/2 ED','First Response HIV 1-2.0','SD BIOLINE HIV 1/2','Other, specify'],
  t2Name: ['Stat-Pak HIV 1/2+O','First Response HIV 1-2.0','Other, specify'],
  t3Name: ['Uni-Gold HIV','Other, specify'],
  verifResult: ['1. Confirmed - both kits reactive (2nd draw)','2. Discordant - refer to NRL'],
  finalResult: ['N - Negative','P - Positive','I - Inconclusive (retest in 14 days)'],
  consent: ['1. Consented','2. Refused'],
  referral: ['1. HIV Care / ART enrollment','2. HTS - repeat testing','3. STI treatment','4. Surgical review / urology','5. TB evaluation','6. FP services','7. Other, specify','8. None'],
  retestPlan: ['1. No retest needed','2. Retest in 14 days (inconclusive)','3. Retest at 6 weeks','4. Retest at 3 months'],
  clientOutcome: ['1. Circumcised - healed, discharged','2. Circumcised - under follow-up','3. Not circumcised - referred to HIV care','4. Not circumcised - contraindicated','5. Referred out','6. Lost to follow-up','7. Died'],
  yn: ['Y - Yes','N - No'],
  ynu: ['Y - Yes','N - No','UK - Unknown'],
  yndk: ['Y - Yes','N - No','DK - Do not know'],
  yn3: ['1. Yes','2. No','3. Do not know'],
  tbSymptoms: ['1. Current cough','2. Fever','3. Night sweats','4. Weight loss','5. None'],
};

/* Lab exam catalog (Laboratory tab - orders sent to the laboratory service) */
const LAB_EXAMS = {
  eligExams: [
    'HIV 1/2 rapid test (point-of-care)',
    'HBsAg (Hepatitis B)',
    'Syphilis (VDRL/RPR)',
    'Blood group & Rh',
    'Hemoglobin / CBC',
    'Bleeding time / clotting profile',
    'TB screening (if symptomatic)',
    'CD4 count (if HIV positive)',
    'Other, specify'
  ]
};
const LAB_RESULT_OPTS = ['', 'Requested', 'Done - Negative', 'Done - Positive', 'Done - Normal', 'Done - Abnormal', 'Pending', 'Not done'];

const SECTIONS = [
  { tab: 'profile', title: 'Client profile & pre-procedure assessment / Profil et évaluation', fields: [
    ['vmmcVisitDate','Visit date / Date de visite','date'],
    ['vmmcVisitType','Visit type / Type de visite','select','vmmcVisit'],
    ['vmmcEntryPoint','Entry point / Point d\'entrée','select','vmmcEntryPoint'],
    ['vmmcCurrentAge','Current age (yrs) / Âge actuel','number'],
    ['vmmcEligibility','VMMC eligibility (MoH: male 10-49y, no contraindication) / Admissibilité','select','eligVmmc'],
    ['vmmcContraScreen','Contraindication screening / Contre-indications','multiselect','contraScreen'],
    ['vmmcEverTested','Ever tested for HIV before? / Déjà testé','select','yn3'],
    ['vmmcLastTestDate','Date of last HIV test / Date du dernier test','date'],
    ['vmmcLastTestResult','Result of last HIV test / Résultat précédent','select','prevHiv'],
    ['vmmcHivTestOffered','HIV testing offered today (mandatory pre-VMMC) / Test VIH proposé','select','yn'],
    ['vmmcConsent','Consent for HIV testing & VMMC / Consentement','select','consent'],
    ['vmmcT1Name','T1 - First test (Determine or equivalent)','select','t1Name'],
    ['vmmcT1Lot','T1 kit lot number / Lot T1'],
    ['vmmcT1Expiry','T1 kit expiry / Expiration T1','date'],
    ['vmmcT1Result','T1 result / Résultat T1','select','tResult'],
    ['vmmcT2Name','T2 - Second test (Stat-Pak or equivalent)','select','t2Name'],
    ['vmmcT2Lot','T2 kit lot number / Lot T2'],
    ['vmmcT2Expiry','T2 kit expiry / Expiration T2','date'],
    ['vmmcT2Result','T2 result / Résultat T2','select','tResult'],
    ['vmmcT3Name','T3 - Tie-breaker (Uni-Gold)','select','t3Name'],
    ['vmmcT3Lot','T3 kit lot number / Lot T3'],
    ['vmmcT3Expiry','T3 kit expiry / Expiration T3','date'],
    ['vmmcT3Result','T3 result / Résultat T3','select','tResult'],
    ['vmmcVerifierName','Verifying clinician (≠ tester) / Clinicien vérificateur'],
    ['vmmcVerifierResult','Verification - 2nd blood draw / Vérification','select','verifResult'],
    ['vmmcTesterName','Provider / counsellor name / Prestataire'],
    ['vmmcFinalResult','Current HIV status (auto-derived) / Statut VIH','select','finalResult'],
  ]},
  { tab: 'procedure', title: 'Circumcision procedure / Procédure de circoncision', fields: [
    ['vmmcCircumcised','Circumcision performed? / Circoncision réalisée','select','yn'],
    ['vmmcMethod','Circumcision method / Méthode','select','circMethod'],
    ['vmmcProcedureDate','Procedure date / Date de la procédure','date'],
    ['vmmcSurgeonName','Surgeon / provider name / Chirurgien'],
    ['vmmcAnesthesia','Anaesthesia / Anesthésie','select','anesthesia'],
    ['vmmcTetanusVacc','Tetanus vaccine (VMMC-1) / Vaccin antitétanique','select','tetanus'],
    ['vmmcDevicePlaceDate','Device placement date (PrePex) / Pose du dispositif','date'],
    ['vmmcIntraopComp','Intra-operative complications? / Complications per-op','select','yn3'],
    ['vmmcStiScreen','STI screening & treatment / IST','select','yn3'],
    ['vmmcTbSymptoms','TB symptoms screening / Symptômes TB','multiselect','tbSymptoms'],
    ['vmmcEligLabs','Latest lab results / Résultats labo','labpanel'],
  ]},
  { tab: 'follow', title: 'Post-op, adverse events & outcome / Suivi et issue', fields: [
    ['vmmcPostOpDate','Post-op review date (day 2, surgical) / Revue post-op','date'],
    ['vmmcWoundCheck','Wound check result / Contrôle de la plaie','select','woundCheck'],
    ['vmmcDeviceRemoveDate','Device removal date (day 7) / Retrait du dispositif','date'],
    ['vmmcAeOccurred','Adverse event occurred? / Événement indésirable','select','yn'],
    ['vmmcAeSeverity','AE severity (VMMC-6/7) / Sévérité EI','select','aeSeverity'],
    ['vmmcAeType','Adverse event type / Type d\'EI','multiselect','aeType'],
    ['vmmcAeNotes','AE management notes / Prise en charge','textarea'],
    ['vmmcAbstinence','6-week abstinence counselled / Abstinence conseillée','select','yn'],
    ['vmmcCondomsGiven','Condoms distributed (pieces) / Préservatifs','number'],
    ['vmmcHealed','Healing status / Cicatrisation','select','healed'],
    ['vmmcRetestPlan','HIV retest plan / Plan de re-test','select','retestPlan'],
    ['vmmcReferral','Referrals / Références','multiselect','referral'],
    ['vmmcReferralDate','Referral date / Date de référence','date'],
    ['vmmcClientOutcome','VMMC outcome / Issue','select','vmmcOutcome'],
    ['vmmcNextVisitDate','Next appointment / Prochain RDV','date'],
    ['vmmcVisitComment','Comment / Observation','textarea'],
  ]},
];
/* Conditional sub-fields hidden until their parent answer requires them */
const FIELD_WRAP_ID = {
  vmmcLastTestDate: 'lastTestDateWrap',
  vmmcLastTestResult: 'lastTestResWrap',
  vmmcT2Name: 't2NameWrap',
  vmmcT2Lot: 't2LotWrap',
  vmmcT2Expiry: 't2ExpWrap',
  vmmcT2Result: 't2ResWrap',
  vmmcT3Name: 't3NameWrap',
  vmmcT3Lot: 't3LotWrap',
  vmmcT3Expiry: 't3ExpWrap',
  vmmcT3Result: 't3ResWrap',
  vmmcVerifierName: 'verifNameWrap',
  vmmcVerifierResult: 'verifResWrap',
  vmmcMethod: 'methodWrap',
  vmmcProcedureDate: 'procDateWrap',
  vmmcSurgeonName: 'surgeonWrap',
  vmmcAnesthesia: 'anesthWrap',
  vmmcTetanusVacc: 'tetanusWrap',
  vmmcIntraopComp: 'intraWrap',
  vmmcDevicePlaceDate: 'deviceWrap',
  vmmcPostOpDate: 'postopWrap',
  vmmcDeviceRemoveDate: 'devRemWrap',
  vmmcAeType: 'aeTypeWrap',
  vmmcAeNotes: 'aeNotesWrap',
  vmmcReferralDate: 'refDateWrap',
};

/* Register columns - VMMC session register */
const REG_COLS = [
  ['Visit Date / Date visite', r => r.data?.vmmcVisitDate || r.recordDate],
  ['Client / Patient', r => r.data?.vmmcClientName || r.clientName || r.patientName],
  ['UIC', uicOf],
  ['Visit Type', r => r.data?.vmmcVisitType],
  ['Entry Point', r => r.data?.vmmcEntryPoint],
  ['Age', r => r.data?.vmmcCurrentAge || r.data?.vmmcAge],
  ['Eligibility', r => r.data?.vmmcEligibility],
  ['HIV Result', r => r.data?.vmmcFinalResult],
  ['Circumcised', r => r.data?.vmmcCircumcised],
  ['Method', r => r.data?.vmmcMethod],
  ['Procedure Date', r => r.data?.vmmcProcedureDate],
  ['Tetanus Vaccine', r => r.data?.vmmcTetanusVacc],
  ['AE Severity', r => r.data?.vmmcAeSeverity],
  ['Healing', r => r.data?.vmmcHealed],
  ['Next RV', r => r.data?.vmmcNextVisitDate],
  ['Outcome', r => r.data?.vmmcClientOutcome],
];

/* Resolve the client's generated UPID (falls back to whatever UIC was saved) */
function uicOf(r) {
  const d = r.data || {};
  const c = state.clients.find(x =>
    x.key === d.vmmcClientKey || x.key === r.clientId || x.key === d.vmmcRegistrationNumber ||
    ('MS-' + d.vmmcRegistrationNumber) === x.key ||
    (d.vmmcUic && (x.upid === d.vmmcUic || x.uic === d.vmmcUic)) ||
    (d.vmmcClientName && x.name === d.vmmcClientName));
  return c?.upid || c?.uic || d.vmmcUic || '';
}
/* Sheet 1 - client enrollment information only */
const SHEET1_COLS = [
  ['Registration date', r => r.data?.vmmcRegistrationDate],
  ['Names (first and last name)', r => r.data?.vmmcClientName || r.clientName || r.patientName],
  ['Unique Identification Code (UIC)', uicOf],
  ['Residence - Province', r => r.data?.vmmcResidenceProvince],
  ['Residence - District', r => r.data?.vmmcResidenceDistrict],
  ['Residence - Sector', r => r.data?.vmmcResidenceSector],
  ['Residence - Cell', r => r.data?.vmmcResidenceCell],
  ['Residence - Village', r => r.data?.vmmcResidenceVillage],
  ['Phone', r => r.data?.vmmcPhonePrimary],
  ['Date of birth', r => r.data?.vmmcDateOfBirth],
  ['Age', r => r.data?.vmmcAge || r.data?.vmmcCurrentAge],
  ['Sex', r => r.data?.vmmcSex],
  ['Marital status', r => r.data?.vmmcMaritalStatus],
  ['Occupation', r => r.data?.vmmcOccupationCategory],
];
/* Sheet 2 - Enrollment & follow up: profile/HIV test, procedure, follow-up/outcome */
const SHEET2_COLS = [
  ['Visit date', r => r.data?.vmmcVisitDate || r.recordDate],
  ['Client / Patient', r => r.data?.vmmcClientName || r.clientName || r.patientName],
  ['Unique Identification Code (UIC)', uicOf],
  ['Visit type', r => r.data?.vmmcVisitType],
  ['Entry point', r => r.data?.vmmcEntryPoint],
  ['Age', r => r.data?.vmmcCurrentAge || r.data?.vmmcAge],
  ['VMMC eligibility', r => r.data?.vmmcEligibility],
  ['Contraindications', r => listText(r.data?.vmmcContraScreen)],
  ['Ever tested', r => r.data?.vmmcEverTested],
  ['Last test date', r => r.data?.vmmcLastTestDate],
  ['Last test result', r => r.data?.vmmcLastTestResult],
  ['HIV test offered', r => r.data?.vmmcHivTestOffered],
  ['Consent', r => r.data?.vmmcConsent],
  ['T1 test name', r => r.data?.vmmcT1Name],
  ['T1 result', r => r.data?.vmmcT1Result],
  ['T2 test name', r => r.data?.vmmcT2Name],
  ['T2 result', r => r.data?.vmmcT2Result],
  ['T3 test name', r => r.data?.vmmcT3Name],
  ['T3 result', r => r.data?.vmmcT3Result],
  ['Verifying clinician', r => r.data?.vmmcVerifierName],
  ['Verification result', r => r.data?.vmmcVerifierResult],
  ['Provider / counsellor', r => r.data?.vmmcTesterName],
  ['Current HIV status', r => r.data?.vmmcFinalResult],
  ['Circumcised', r => r.data?.vmmcCircumcised],
  ['Circumcision method', r => r.data?.vmmcMethod],
  ['Procedure date', r => r.data?.vmmcProcedureDate],
  ['Surgeon / provider', r => r.data?.vmmcSurgeonName],
  ['Anaesthesia', r => r.data?.vmmcAnesthesia],
  ['Tetanus vaccine', r => r.data?.vmmcTetanusVacc],
  ['Device placement date', r => r.data?.vmmcDevicePlaceDate],
  ['Intra-op complications', r => r.data?.vmmcIntraopComp],
  ['STI screening/treatment', r => r.data?.vmmcStiScreen],
  ['TB symptoms', r => listText(r.data?.vmmcTbSymptoms)],
  ['Post-op review date', r => r.data?.vmmcPostOpDate],
  ['Wound check', r => r.data?.vmmcWoundCheck],
  ['Device removal date', r => r.data?.vmmcDeviceRemoveDate],
  ['AE occurred', r => r.data?.vmmcAeOccurred],
  ['AE severity', r => r.data?.vmmcAeSeverity],
  ['AE type', r => listText(r.data?.vmmcAeType)],
  ['AE notes', r => r.data?.vmmcAeNotes],
  ['Abstinence counselled', r => r.data?.vmmcAbstinence],
  ['Condoms given', r => r.data?.vmmcCondomsGiven],
  ['Healing status', r => r.data?.vmmcHealed],
  ['HIV retest plan', r => r.data?.vmmcRetestPlan],
  ['Referrals', r => listText(r.data?.vmmcReferral)],
  ['Referral date', r => r.data?.vmmcReferralDate],
  ['VMMC outcome', r => r.data?.vmmcClientOutcome],
  ['Next appointment', r => r.data?.vmmcNextVisitDate],
  ['Comment', r => r.data?.vmmcVisitComment],
];

/* ─────────────── Navigation ─────────────── */
const PAGE_TITLES = { dashboard: 'Dashboard', worklist: 'Worklist', clients: 'Clients', visit: 'VMMC Visit', appointments: 'Appointments', labreport: 'Lab Report', pharmacy: 'Pharmacy', reports: 'Reports', admin: 'Admin' };
function showPage(page) {
  document.querySelectorAll('.page').forEach(p => p.classList.add('hidden'));
  document.getElementById('page-' + page).classList.remove('hidden');
  document.querySelectorAll('.nav-item').forEach(n => n.classList.toggle('active', n.dataset.page === page));
  document.getElementById('crumbPage').textContent = PAGE_TITLES[page] || page;
  if (page === 'dashboard') loadStats();
  if (page === 'worklist') loadWorklist();
  if (page === 'clients') loadClients();
  if (page === 'appointments') renderAppointments();
  if (page === 'labreport') loadLabReport();
  if (page === 'pharmacy') loadPharm();
  if (page === 'reports') { renderReport(); renderRegister(); }
  if (page === 'admin') loadAdmin();
}
document.querySelectorAll('.nav-item').forEach(n => n.addEventListener('click', () => showPage(n.dataset.page)));

/* ─────────────── Data loading ─────────────── */
async function loadRecords() {
  try { const j = await api('records'); state.records = j.records || []; } catch (e) { toast(e.message, true); }
}
async function loadStats() {
  try {
    const j = await api('stats');
    const s = j.stats;
    document.getElementById('statGrid').innerHTML = [
      ['VMMC Clients', s.totalClients, 'unique clients registered'],
      ['Total Visits', s.totalVisits, 'assessment + procedure + follow-up'],
      ['Visits This Month', s.monthVisits, new Date().toLocaleString('en', { month: 'long', year: 'numeric' })],
      ['Circumcised', s.clientsInitiated ?? s.initiations, 'clients circumcised'],
      ['Follow-ups', s.followups, 'post-op / healing reviews'],
      ['Upcoming RVs', s.upcomingAppointments, 'scheduled appointments'],
    ].map(([l, v, sub]) => `<div class="stat-card"><span>${l}</span><b>${v}</b><small>${sub}</small></div>`).join('');
    renderCharts(s);
  } catch (e) { toast(e.message, true); }
}
function wlToday() { document.getElementById('wlDate').value = today(); loadWorklist(); }
async function loadWorklist() {
  const date = document.getElementById('wlDate').value || today();
  try {
    const j = await api('worklist&date=' + date);
    state.worklist = j.worklist || [];
    const s = j.stats || {};
    document.getElementById('wlTotal').textContent = s.total ?? 0;
    document.getElementById('wlWaiting').textContent = s.waiting ?? 0;
    document.getElementById('wlServed').textContent = s.served ?? 0;
    document.getElementById('wlExpected').textContent = s.expected ?? 0;
    renderWorklist();
  } catch (e) { toast(e.message, true); }
}
function renderWorklist() {
  const q = (document.getElementById('wlSearch').value || '').toLowerCase();
  const st = document.getElementById('wlStatus').value;
  const list = (state.worklist || []).filter(r => {
    if (st && r.status !== st) return false;
    if (q && !(r.client_name + ' ' + r.phone + ' ' + r.nida + ' ' + r.client_id + ' ' + (r.uic || '')).toLowerCase().includes(q)) return false;
    return true;
  });
  const t = document.getElementById('worklistTable');
  if (!list.length) { t.innerHTML = '<tbody><tr><td class="empty-state">No clients on the worklist for this day.</td></tr></tbody>'; return; }
  const chipStyle = { Waiting: 'background:#fff7ed;color:#c2410c', 'In lab': 'background:#eff6ff;color:#1d4ed8', 'In service': 'background:#f0fdf4;color:#15803d', Served: '', Expected: '' };
  t.innerHTML = `<thead><tr><th>#</th><th>Client</th><th>Gender</th><th>DOB</th><th>Phone</th><th>Service</th><th>Arrived</th><th>Status</th><th></th></tr></thead><tbody>` +
    list.map((r, i) => `<tr><td>${i + 1}</td><td><b>${esc(r.client_name || ('#' + r.client_id))}</b></td><td>${esc({ '1': 'Male', '2': 'Female', M: 'Male', F: 'Female' }[String(r.gender)] ?? r.gender)}</td><td>${esc(r.dob || (r.age ? r.age + ' yrs' : ''))}</td><td>${esc(r.phone)}</td><td>${esc(r.service)}</td><td>${esc(r.time)}</td>
      <td><span class="outcome-chip${r.status === 'Expected' ? ' off' : ''}"${chipStyle[r.status] ? ` style="${chipStyle[r.status]}"` : ''}>${esc(r.status)}</span></td>
      <td>${r.status === 'Served' ? '' : `<button class="btn btn-primary" onclick='startWorklistVisit(${JSON.stringify({ ticket: r.ticket_id || null, client: r.client_id || null, name: r.client_name || "", sex: r.gender || "", dob: r.dob || "", phone: r.phone || "", nida: r.nida || "", uic: r.uic || "" }).replaceAll("'", "\\u0027")})'>Start VMMC visit</button>`}</td></tr>`).join('') + '</tbody>';
}
function startWorklistVisit(r) {
  const ticketId = r.ticket || null;
  const clientId = r.client || null;
  const name = r.name || '';
  document.querySelector('[data-page="visit"]').click();
  document.getElementById('editBanner').textContent = `Serving: ${name}${ticketId ? ' (ticket #' + ticketId + ')' : ''}`;
  window._serveTicket = ticketId;
  // Resolve to a full client row so Part 1 is populated like a searched client
  let found = clientId ? state.clients.find(x => String(x.medisoftId) === String(clientId)) : null;
  if (!found && r.uic) { found = state.clients.find(x => x.uic === r.uic || x.upid === r.uic); }
  if (!found && name) { found = state.clients.find(x => x.name === name); }
  if (found) { pickVisitClient(found.key); return; }
  const key = clientId ? 'MS-' + clientId : (r.uic || name);
  if (key) {
    state.clients.push({ key, uic: r.uic || r.nida || key, name, sex: (r.sex || '').slice(0, 1).toUpperCase(), dob: r.dob || '', phone: r.phone || '',
      medisoftId: clientId || '', nida: r.nida || '' });
    pickVisitClient(key);
  } else if (name) {
    const el = document.querySelector('#formSections [data-k="vmmcClientName"]');
    if (el && !el.value) el.value = name;
  }
}
async function loadClients() {
  try {
    const j = await api('clients'); state.clients = j.clients || [];
    renderClients();
  } catch (e) { toast(e.message, true); }
}
function renderClients() {
  const q = (document.getElementById('clientSearch').value || '').toLowerCase();
  const list = state.clients.filter(c => !q || (c.name + ' ' + c.uic + ' ' + c.phone + ' ' + c.key).toLowerCase().includes(q));
  const t = document.getElementById('clientsTable');
  if (!list.length) { t.innerHTML = '<tbody><tr><td class="empty-state">No VMMC clients found.</td></tr></tbody>'; return; }
  t.innerHTML = `<thead><tr><th>#</th><th>Names</th><th>UIC</th><th>Sex</th><th>DOB</th><th>Phone</th><th>Registered</th><th>Last visit</th><th>Outcome</th><th></th></tr></thead><tbody>` +
    list.map((c, i) => `<tr><td>${i + 1}</td><td><b>${esc(c.name)}</b></td><td>${esc(c.uic)}</td><td>${esc(c.sex)}</td><td>${esc(c.dob)}</td><td>${esc(c.phone)}</td><td>${esc(c.registrationDate)}</td><td>${esc(c.lastVisit)}</td>
    <td>${c.outcome ? `<span class="outcome-chip${/stop|lost|died|transfer|refus|seroconv|hiv clinic/i.test(c.outcome) ? ' off' : ''}">${esc(c.outcome)}</span>` : ''}</td>
    <td><button class="btn btn-secondary" onclick="openClientVisits('${esc(c.key)}')">Visits</button> <button class="btn btn-primary" onclick="newVisitFor('${esc(c.key)}')">+ Visit</button></td></tr>`).join('') + '</tbody>';
}
function openClientVisits(key) {
  showPage('reports'); repView('register');
  document.getElementById('regSearch').value = key;
  renderRegister();
}
function repView(v) {
  document.getElementById('repPeriodView').style.display = v === 'period' ? '' : 'none';
  document.getElementById('repRegisterView').style.display = v === 'register' ? '' : 'none';
  document.getElementById('repHmisView').style.display = v === 'hmis' ? '' : 'none';
  document.querySelectorAll('[data-repview]').forEach(b => {
    const on = b.dataset.repview === v;
    b.classList.toggle('btn-primary', on); b.classList.toggle('btn-secondary', !on);
  });
  if (v === 'register') renderRegister();
  if (v === 'hmis') renderHmis();
}
/* ─────────────── HMIS report (MoH / RBC monthly aggregate) ─────────────── */
const HMIS_BANDS = [['<15', 0, 14], ['15-19', 15, 19], ['20-24', 20, 24], ['25-49', 25, 49], ['50+', 50, 200]];
function hmisPeriodChange() {
  const t = document.getElementById('hmisPeriodType').value;
  document.getElementById('hmisMonth').style.display = t === 'month' ? '' : 'none';
  document.getElementById('hmisQWrap').style.display = t === 'quarter' ? '' : 'none';
  document.getElementById('hmisRange').style.display = t === 'range' ? '' : 'none';
}
function hmisPeriod() {
  const t = document.getElementById('hmisPeriodType').value;
  const pad = n => String(n).padStart(2, '0');
  if (t === 'month') {
    const v = document.getElementById('hmisMonth').value || today().slice(0, 7);
    const [y, m] = v.split('-').map(Number);
    return { from: `${y}-${pad(m)}-01`, to: `${y}-${pad(m)}-${pad(new Date(y, m, 0).getDate())}`, label: MONTHS[m - 1] + ' ' + y };
  }
  if (t === 'quarter') {
    const q = +document.getElementById('hmisQuarter').value, y = +document.getElementById('hmisYear').value || new Date().getFullYear();
    const m1 = (q - 1) * 3 + 1, m3 = m1 + 2;
    return { from: `${y}-${pad(m1)}-01`, to: `${y}-${pad(m3)}-${pad(new Date(y, m3, 0).getDate())}`, label: `Q${q} ${y}` };
  }
  return { from: document.getElementById('hmisFrom').value || '2000-01-01', to: document.getElementById('hmisTo').value || today(), label: `${document.getElementById('hmisFrom').value || '…'} → ${document.getElementById('hmisTo').value || today()}` };
}
function hmisClientOf(r) {
  const d = r.data || {};
  const key = d.vmmcClientKey || r.clientId, uic = d.vmmcUic;
  return (state.clients || []).find(c => c.key === key || c.key === uic || c.uic === uic || c.uic === key) || null;
}
function hmisSexOf(r) {
  const d = r.data || {}, c = hmisClientOf(r);
  const s = String(d.vmmcSex || c?.sex || '').trim().toUpperCase();
  return s.startsWith('M') ? 'M' : s.startsWith('F') ? 'F' : '';
}
function hmisAgeOf(r) {
  const d = r.data || {}, c = hmisClientOf(r);
  const a = parseFloat(d.vmmcAge || d.vmmcCurrentAge);
  if (!isNaN(a)) return a;
  const dob = Date.parse(d.vmmcDateOfBirth || c?.dob || '');
  if (isNaN(dob)) return null;
  return Math.floor((Date.parse(r.recordDate || d.vmmcVisitDate || today()) - dob) / 31557600000);
}
function hmisBandOf(age) { const b = HMIS_BANDS.find(x => age >= x[1] && age <= x[2]); return b ? b[0] : 'Unknown'; }
function hmisRecs() {
  const p = hmisPeriod();
  return { p, list: state.records.filter(r => { const d = r.recordDate || r.data?.vmmcVisitDate || ''; return d >= p.from && d <= p.to; }) };
}
const hmisMF = (list, test) => { const o = { m: 0, f: 0, t: 0 }; list.forEach(r => { if (!test(r)) return; const s = hmisSexOf(r); o.t++; if (s === 'M') o.m++; else if (s === 'F') o.f++; }); return o; };
function hmisBandTable(list, test) {
  const o = {}; HMIS_BANDS.concat([['Unknown', -1, -1]]).forEach(b => o[b[0]] = { m: 0, f: 0, t: 0 });
  list.forEach(r => { if (!test(r)) return; const a = hmisAgeOf(r), b = a === null ? 'Unknown' : hmisBandOf(a), s = hmisSexOf(r); o[b].t++; if (s === 'M') o[b].m++; else if (s === 'F') o[b].f++; });
  return o;
}
const hmisMFCells = o => `<td>${o.m}</td><td>${o.f}</td><td><b>${o.t}</b></td>`;
const hmisAnyRef = (r, key, re) => { const v = r.data?.[key]; const s = Array.isArray(v) ? v.join(';') : (v || ''); return re.test(s); };
/* VMMC indicator predicates (MoH/RBC Male Circumcision Monthly Report) */
const vmCirc = r => { const d = r.data || {}; return /^Y/i.test(d.vmmcCircumcised || '') || !!d.vmmcProcedureDate || !!d.vmmcMethod; };
const vmSurgical = r => /surgical|dorsal|forceps|sleeve/i.test(r.data?.vmmcMethod || '');
const vmDevice = r => /device|prepex/i.test(r.data?.vmmcMethod || '');
const vmTetanus = r => /^[12]\./.test(r.data?.vmmcTetanusVacc || '') || /given|vaccinated/i.test(r.data?.vmmcTetanusVacc || '');
const vmHivTested = r => { const v = r.data?.vmmcFinalResult || r.data?.vmmcT1Result || ''; return v !== '' && !/not done|refused/i.test(v); };
const vmHivPos = r => /^P|positive/i.test(r.data?.vmmcFinalResult || '');
const vmModAe = r => /moderate|^2\./i.test(r.data?.vmmcAeSeverity || '');
const vmSevAe = r => /severe|^3\./i.test(r.data?.vmmcAeSeverity || '');
const vmHealed = r => /fully healed|^1\./i.test(r.data?.vmmcHealed || '');
const vmEligible = r => /eligible|^1\./i.test(r.data?.vmmcEligibility || '') && !/not eligible|pending/i.test(r.data?.vmmcEligibility || '');
function renderHmis() {
  hmisPeriodChange();
  const { p, list } = hmisRecs();
  const d = r => r.data || {};
  /* MoH/RBC HMIS form - Male Circumcision Monthly Report (moved from HIV Care) */
  const vmmcRows = [
    ['VMMC-1', 'Males vaccinated on Tetanus', hmisMF(list, vmTetanus), ''],
    ['VMMC-2', 'Males circumcised at this Health Facility by surgical circumcision', hmisMF(list, r => vmCirc(r) && vmSurgical(r)), ''],
    ['VMMC-3', 'Males circumcised at this Health Facility with a medical device', hmisMF(list, r => vmCirc(r) && vmDevice(r)), ''],
    ['VMMC-4', 'Males circumcised and tested for HIV at this Health Facility this month', hmisMF(list, r => vmCirc(r) && vmHivTested(r)), ''],
    ['VMMC-5', 'Males circumcised and tested HIV positive at this Health Facility this month', hmisMF(list, r => vmCirc(r) && vmHivPos(r)), ''],
    ['VMMC-6', 'Males circumcised at this facility who experienced moderate adverse events', hmisMF(list, r => vmCirc(r) && vmModAe(r)), ''],
    ['VMMC-7', 'Males circumcised at this facility who experienced severe adverse events', hmisMF(list, r => vmCirc(r) && vmSevAe(r)), ''],
  ];
  let hf = `<table class="data-table"><thead><tr><th colspan="5" style="background:#eef2ff;text-align:left;font-weight:800;">MoH/RBC HMIS Form — Male Circumcision Monthly Report (VMMC)</th></tr><tr><th>Code</th><th style="text-align:left;">Indicator</th><th>Male</th><th>Female</th><th>Total</th></tr></thead><tbody>`;
  vmmcRows.forEach(([c, l, o, n]) => hf += `<tr><td><b>${c}</b></td><td style="text-align:left;">${esc(l)}${n ? ` <span style="color:#94a3b8;font-size:11px;">· ${esc(n)}</span>` : ''}</td>${hmisMFCells(o)}</tr>`);
  hf += '</tbody></table>';
  /* Module indicators */
  const rows = [
    ['A. Clients assessed / counselled for VMMC', hmisMF(list, r => true)],
    ['A1. Eligible for VMMC (male 10-49y, no contraindication)', hmisMF(list, vmEligible)],
    ['B. Tested for HIV before procedure', hmisMF(list, vmHivTested)],
    ['B1. HIV negative', hmisMF(list, r => vmHivTested(r) && !vmHivPos(r) && !/^I|inconclusive/i.test(d(r).vmmcFinalResult || ''))],
    ['B2. HIV positive (referred to ART)', hmisMF(list, r => vmHivPos(r) && hmisAnyRef(r, 'vmmcReferral', /hiv care|art/i))],
    ['B3. Inconclusive - retest in 14 days', hmisMF(list, r => /^I|inconclusive/i.test(d(r).vmmcFinalResult || ''))],
    ['C. Circumcised - surgical', hmisMF(list, r => vmCirc(r) && vmSurgical(r))],
    ['C1. Circumcised - medical device', hmisMF(list, r => vmCirc(r) && vmDevice(r))],
    ['D. Adverse events - moderate', hmisMF(list, vmModAe)],
    ['D1. Adverse events - severe', hmisMF(list, vmSevAe)],
    ['E. Fully healed / discharged', hmisMF(list, vmHealed)],
    ['E1. STI screening / treatment done', hmisMF(list, r => /^[13]|yes/i.test(d(r).vmmcStiScreen || '') && !/^2|no/i.test(d(r).vmmcStiScreen || ''))],
    ['E2. Condoms distributed (pieces)', (() => { const t = list.reduce((s, r) => s + (parseInt(d(r).vmmcCondomsGiven) || 0), 0); return { m: t, f: 0, t }; })()],
  ];
  const bandCirc = hmisBandTable(list, r => vmCirc(r)), bandAll = hmisBandTable(list, r => true);
  let h = `<table class="data-table"><thead><tr><th>Indicator (VMMC module)</th><th>Male</th><th>Female</th><th>Total</th></tr></thead><tbody>`;
  rows.forEach(([lbl, o]) => h += `<tr><td>${esc(lbl)}</td>${hmisMFCells(o)}</tr>`);
  h += `<tr><td colspan="4" style="background:#f1f5f9;font-weight:800;">F. Age-band disaggregation (assessed / circumcised)</td></tr></tbody></table>`;
  h += `<table class="data-table"><thead><tr><th>Age band</th><th>Assessed M</th><th>Assessed F</th><th>Assessed T</th><th>Circumcised M</th><th>Circumcised F</th><th>Circumcised T</th></tr></thead><tbody>` +
    Object.keys(bandAll).map(b => `<tr><td><b>${b}</b></td><td>${bandAll[b].m}</td><td>${bandAll[b].f}</td><td>${bandAll[b].t}</td><td>${bandCirc[b].m}</td><td>${bandCirc[b].f}</td><td>${bandCirc[b].t}</td></tr>`).join('') + '</tbody></table>';
  document.getElementById('hmisMeta').textContent = `Reporting period: ${p.label} (${p.from} → ${p.to})  •  ${list.length} VMMC record(s) in period  •  HMIS rule: counts aggregate on visit date, disaggregated by sex & age band`;
  document.getElementById('hmisTable').innerHTML = hf + h;
}
function exportHmisXlsx() {
  const { p, list } = hmisRecs();
  const d = r => r.data || {};
  const rows = [
    ['MoH/RBC HMIS Form - Male Circumcision Monthly Report (VMMC)'],
    ['Code', 'Indicator', 'Male', 'Female', 'Total'],
    ['VMMC-1', 'Males vaccinated on Tetanus', ...Object.values(hmisMF(list, vmTetanus))],
    ['VMMC-2', 'Males circumcised by surgical circumcision', ...Object.values(hmisMF(list, r => vmCirc(r) && vmSurgical(r)))],
    ['VMMC-3', 'Males circumcised with a medical device', ...Object.values(hmisMF(list, r => vmCirc(r) && vmDevice(r)))],
    ['VMMC-4', 'Males circumcised and tested for HIV', ...Object.values(hmisMF(list, r => vmCirc(r) && vmHivTested(r)))],
    ['VMMC-5', 'Males circumcised and tested HIV positive', ...Object.values(hmisMF(list, r => vmCirc(r) && vmHivPos(r)))],
    ['VMMC-6', 'Moderate adverse events', ...Object.values(hmisMF(list, r => vmCirc(r) && vmModAe(r)))],
    ['VMMC-7', 'Severe adverse events', ...Object.values(hmisMF(list, r => vmCirc(r) && vmSevAe(r)))],
    [], ['VMMC module indicators', 'Male', 'Female', 'Total'],
    ['A. Clients assessed / counselled', ...Object.values(hmisMF(list, r => true))],
    ['A1. Eligible for VMMC', ...Object.values(hmisMF(list, vmEligible))],
    ['B. Tested for HIV', ...Object.values(hmisMF(list, vmHivTested))],
    ['B2. HIV positive (referred to ART)', ...Object.values(hmisMF(list, r => vmHivPos(r) && hmisAnyRef(r, 'vmmcReferral', /hiv care|art/i)))],
    ['D/D1. Adverse events (moderate+severe)', ...Object.values(hmisMF(list, r => vmModAe(r) || vmSevAe(r)))],
    ['E. Fully healed / discharged', ...Object.values(hmisMF(list, vmHealed))],
    [], ['Age bands', 'Assessed M', 'Assessed F', 'Assessed T', 'Circumcised M', 'Circumcised F', 'Circumcised T'],
    ...(() => { const ba = hmisBandTable(list, r => true), bc = hmisBandTable(list, r => vmCirc(r)); return Object.keys(ba).map(b => [b, ba[b].m, ba[b].f, ba[b].t, bc[b].m, bc[b].f, bc[b].t]); })(),
  ];
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['HMIS VMMC - Male Circumcision Monthly Report'], [`Period: ${p.label} (${p.from} → ${p.to})`], [], ...rows]), 'HMIS VMMC');
  XLSX.writeFile(wb, `HMIS_VMMC_${p.from}_to_${p.to}.xlsx`);
}
function newVisitFor(key) {
  document.querySelector('[data-page="visit"]').click();
  pickVisitClient(key);
}

/* ─────────────── Visit form ─────────────── */
function vmmcAlert(title, text) { toast(`${title}: ${text}`, true); }

/* Option-specific verification modal (Code D selected option) */
/* ───────────── Laboratory tab - same flow as the Medisoft lab service ───────────── */
const labState = { acts: [], quick: [], loaded: false, search: '' };
function currentLabClientId() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  return c && c.medisoftId ? (parseInt(c.medisoftId, 10) || 0) : 0;
}
async function initLabTab() {
  const box = document.getElementById('labCatalogBox');
  if (!box || labState.loaded) { refreshLabOrders(); return; }
  box.innerHTML = '<div class="empty-state">Loading lab catalog…</div>';
  try {
    const pid = currentLabClientId();
    const j = await api('lab-acts' + (pid ? `&client=${pid}` : ''));
    labState.acts = j.acts || [];
    labState.quick = j.quick || [];
    labState.loaded = true;
    renderLabCatalog();
    refreshLabOrders();
  } catch (e) {
    box.innerHTML = `<div class="empty-state">Lab catalog unavailable: ${esc(e.message)}</div>`;
  }
}
function labSearch(v) { labState.search = v.toLowerCase(); renderLabCatalog(); }
function renderLabCatalog() {
  const box = document.getElementById('labCatalogBox');
  if (!box) return;
  const q = labState.search;
  const list = q ? labState.acts.filter(a => a.label.toLowerCase().includes(q)).slice(0, 40) : labState.acts;
  const quickIds = new Set(labState.quick.map(a => a.actId));
  const shown = new Set();
  const row = a => {
    shown.add(a.actId);
    return `<label style="display:flex;align-items:center;gap:7px;padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;font-weight:600;color:#334155;">
      <input type="checkbox" class="lab-check" value="${a.actId}"/>
      <span style="flex:1;">${esc(a.label)}${a.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</span>
      <span style="color:#64748b;font-size:11px;font-weight:700;">${a.price ? a.price.toLocaleString() + ' RWF' : '-'}</span>
    </label>`;
  };
  const quickRows = !q ? labState.quick.map(row).join('') : '';
  const rest = list.filter(a => !shown.has(a.actId));
  box.innerHTML = `
    <div style="display:flex;gap:8px;align-items:center;margin-bottom:8px;">
      <input type="text" placeholder="🔍 Search exam…" value="${esc(labState.search)}" oninput="labSearch(this.value)" style="flex:1;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;"/>
      <button class="btn btn-secondary" type="button" onclick="labSelectAll(true)">All</button>
      <button class="btn btn-secondary" type="button" onclick="labSelectAll(false)">None</button>
    </div>
    ${quickRows ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#0e7490;margin:4px 0 2px;">Suggested VMMC exams</div><div style="border:1px solid #dbe7f5;border-radius:8px;max-height:180px;overflow:auto;background:#f0fdfa;">${quickRows}</div>` : ''}
    <div style="font-size:10px;font-weight:900;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin:8px 0 2px;">All lab exams${q ? ` (${rest.length} match)` : ''}</div>
    <div style="border:1px solid #e2e8f0;border-radius:8px;max-height:260px;overflow:auto;background:#fff;">${rest.map(row).join('') || '<div class="empty-state">No exams match.</div>'}</div>
    <div style="display:flex;justify-content:flex-end;margin-top:8px;">
      <button class="btn btn-primary" type="button" onclick="sendLabOrders()">🧪 Send to laboratory / Envoyer au labo</button>
    </div>`;
}
function labSelectAll(on) { document.querySelectorAll('#labCatalogBox .lab-check').forEach(c => { c.checked = on; }); }
function labClientInfo() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  return {
    clientId: c && c.medisoftId ? (parseInt(c.medisoftId, 10) || 0) : 0,
    clientName: (c && c.name) || fv('vmmcClientName'),
    nida: (c && (c.nida || c.upid)) || fv('vmmcUic'),
    sex: (c && c.sex) || fv('vmmcSex'),
    dob: (c && c.dob) || fv('vmmcDateOfBirth'),
    phone: (c && c.phone) || fv('vmmcPhonePrimary'),
  };
}
async function sendLabOrders() {
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { toast('Search & pick a client above, or fill the client name + UIC in General details.', true); return; }
  const items = [...document.querySelectorAll('#labCatalogBox .lab-check:checked')].map(c => +c.value);
  if (!items.length) { toast('Select at least one exam.', true); return; }
  const date = today(); // lab works on today's queue - always send with today's date
  try {
    const j = await api('lab-orders', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, date, items }) });
    const parts = [`${j.ordered} sent to laboratory`];
    if (j.skipped) parts.push(`${j.skipped} already requested`);
    if (j.errors && j.errors.length) parts.push(`${j.errors.length} failed`);
    toast(parts.join(' · '), j.ordered === 0);
    refreshLabOrders();
  } catch (e) { toast('Send failed: ' + e.message, true); }
}
async function refreshLabOrders() {
  const box = document.getElementById('labOrdersInner') || document.getElementById('labOrdersBox');
  if (!box) return;
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { box.innerHTML = '<div class="empty-state">Pick a client to see lab orders.</div>'; return; }
  const date = today();
  const qs = new URLSearchParams({ date });
  if (info.clientId) qs.set('client', info.clientId);
  if (info.nida) qs.set('nida', info.nida);
  if (info.clientName) qs.set('clientName', info.clientName);
  try {
    const j = await api(`lab-orders&${qs}`);
    const rows = (j.today || []).map(o => `
      <tr><td>${esc(o.label)}${o.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</td>
        <td>${o.price ? o.price.toLocaleString() : '-'}</td>
        <td>${o.result ? `<b style="color:${o.result.tone === 'bad' ? '#be123c' : o.result.tone === 'ok' ? '#047857' : '#92400e'}">${esc(o.result.label)}</b>${o.result.comment ? ` <small>(${esc(o.result.comment)})</small>` : ''}` : '<span style="color:#b45309;font-weight:700;">Pending</span>'}</td>
        <td>${o.rapid && !o.result ? `<select id="poc-${o.actId}" style="padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px;font-size:11px;">
            <option value="3">Negative</option><option value="1">Positive</option><option value="2">Indeterminate</option>
          </select> <button class="btn btn-secondary" type="button" style="padding:4px 8px;font-size:11px;" onclick="savePocResult(${o.actId})">Save</button>` : ''}</td></tr>`).join('');
    const earlier = (j.earlier || []).map(e => `
      <tr><td><small>${esc(e.date)}</small></td><td>${esc(e.label)}</td>
        <td>${e.result ? `<b style="color:${e.result.tone === 'bad' ? '#be123c' : '#047857'}">${esc(e.result.label)}</b>` : ''}</td></tr>`).join('');
    box.innerHTML = `
      ${j.pendingCount ? `<div style="font-size:11px;color:#b45309;font-weight:700;margin-bottom:6px;">${j.pendingCount} pending at the lab</div>` : ''}
      <table class="data-table"><thead><tr><th>Exam</th><th>Price</th><th>Status / Result</th><th>POC entry</th></tr></thead>
      <tbody>${rows || '<tr><td colspan="4" class="empty-state">No lab orders for this visit yet.</td></tr>'}</tbody></table>
      ${earlier ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#64748b;margin:10px 0 4px;">Earlier results (90 days)</div><table class="data-table"><tbody>${earlier}</tbody></table>` : ''}`;
  } catch (e) { box.innerHTML = `<div class="empty-state">Could not load orders: ${esc(e.message)}</div>`; }
}
async function savePocResult(actId) {
  const info = labClientInfo();
  if (!info.clientId && !info.clientName && !info.nida) { toast('Search & pick a client first.', true); return; }
  const sel = document.getElementById('poc-' + actId);
  const date = today(); // must match the order's date - orders are sent with today's date
  try {
    const j = await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, actId, result: sel ? sel.value : '3', date }) });
    toast('Result saved: ' + (j.label || 'OK'));
    refreshLabOrders();
  } catch (e) { toast('Result failed: ' + e.message, true); }
}
/* ─────────────── Eligibility labs - latest results feed option checks ─────────────── */
let _latestLabs = [], _latestLabsFor = '', _pendingOrders = [];
async function fetchLatestLabs(force = false) {
  const info = labClientInfo();
  const who = String(info.clientId || info.nida || info.clientName || '');
  if (!who) { _latestLabs = []; _latestLabsFor = ''; _pendingOrders = []; return []; }
  if (!force && who === _latestLabsFor) return _latestLabs;
  const qs = new URLSearchParams();
  if (info.clientId) qs.set('client', info.clientId);
  if (info.nida) qs.set('nida', info.nida);
  if (info.clientName) qs.set('clientName', info.clientName);
  try {
    const j = await api('lab-latest&' + qs);
    _latestLabs = j.results || []; _latestLabsFor = who;
  } catch (e) { _latestLabs = []; }
  try {
    const o = await api('lab-orders&any=1&' + qs);
    _pendingOrders = (o.today || []).filter(t => t.status === 'pending');
  } catch (e) { _pendingOrders = []; }
  return _latestLabs;
}
// find the latest result matching an exam-name regex
function labFind(re) { return _latestLabs.find(r => re.test(r.label || '')) || null; }
// find a pending (ordered, not yet resulted) exam matching a regex
function orderFind(re) { return _pendingOrders.find(r => re.test(r.label || '')) || null; }
// numeric value from a result's comment/label (e.g. "Creatinine 1.2 mg/dL" → 1.2)
function labNumber(row) {
  if (!row) return null;
  const m = String((row.comment || '') + ' ' + (row.result?.comment || '') + ' ' + (row.result?.label || '') + ' ' + (row.label || '')).match(/(\d+\.?\d*)/);
  return m ? parseFloat(m[1]) : null;
}
// pos/neg text from a result row
function labPosNeg(row) {
  if (!row) return '';
  const l = String(row.result?.label || '').toLowerCase();
  if (l.includes('pos')) return 'Positive';
  if (l.includes('neg')) return 'Negative';
  if (l.includes('indet')) return 'Indeterminate';
  return row.result?.label || '';
}
// Cockcroft–Gault per the Generic VMMC Form - two paths by unit:
//   mg/dL  : CrCl = (140 − Age) × Weight(kg) / (72   × Creatinine mg/dL)
//   µmol/L : CrCl = (140 − Age) × Weight(kg) / (0.81 × Creatinine µmol/L)
//   Female → result × 0.85.  SCr > 20 is treated as µmol/L.
function calcCrCl(scr, age, weight, sex) {
  if (!scr || !age) return null;
  weight = weight > 0 ? weight : 60; // 60 kg assumed when weight is not yet entered (form convention)
  let v = scr > 20 ? (140 - age) * weight / (0.81 * scr)
                   : (140 - age) * weight / (72 * scr);
  if (/^f/i.test(String(sex))) v *= 0.85;
  return Math.round(v * 10) / 10;
}
/* Severity band per the form: Normal ≥90, mild 60–89, moderate 30–59, severe ≤29 mL/min */
function crClClass(crcl) {
  if (crcl == null) return '';
  if (crcl >= 90) return 'Normal';
  if (crcl >= 60) return 'Mild renal insufficiency';
  if (crcl >= 30) return 'Moderate renal insufficiency';
  return 'Severe renal insufficiency';
}
function eligSex() { return labClientInfo().sex || ''; }
function eligAge() {
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const a = parseFloat(fv('vmmcCurrentAge') || fv('vmmcAge'));
  if (a > 0) return a;
  const dob = labClientInfo().dob || fv('vmmcDateOfBirth');
  return dob ? Math.floor((Date.now() - Date.parse(dob)) / 31557600000) : null;
}
function eligWeight() {
  const fv = k => parseFloat(document.querySelector(`#formSections [data-k="${k}"]`)?.value || '');
  return fv('vmmcCurrentWeight') || fv('weight') || null;
}
// the key eligibility exams → {label, row, value}
function eligLabSummary() {
  const mk = (label, re, show, extra = {}) => {
    const row = labFind(re);
    return { label, row, pend: (row || extra.noPend) ? null : orderFind(re), show, ...extra };
  };
  return [
    mk('HIV test', /hiv|vih|ag\/ac|test.*vih/i, r => labPosNeg(r)),
    mk('HBsAg (Hep B)', /hbsag|hepatit?is?\s*b|antigène.*b|hvb|vhb/i, r => labPosNeg(r)),
    mk('Syphilis (RPR/VDRL)', /syphil|vdrl|rpr|treponem/i, r => labPosNeg(r)),
    mk('Hemoglobin / CBC', /h[ae]moglobin|hb\b|cbc|nfs|formule/i, r => labPosNeg(r)),
    mk('Blood group & Rh', /blood group|groupe sanguin|rh[eé]sus/i, r => labPosNeg(r)),
    mk('Clotting / bleeding time', /clotting|coagul|bleeding time|tp\b|inr/i, r => labPosNeg(r)),
    mk('TB screening', /tb\b|tuberc|crachat|sputum/i, r => labPosNeg(r)),
  ];
}
async function renderEligLabs(force = false) {
  const inner = document.getElementById('eligLabsInner');
  if (!inner) return;
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { inner.innerHTML = '<div class="empty-state" style="padding:8px;">Pick a client to load lab results.</div>'; return; }
  inner.innerHTML = '<div style="font-size:11px;color:#94a3b8;padding:4px;">Loading latest lab results…</div>';
  await fetchLatestLabs(force);
  const items = eligLabSummary();
  const any = items.some(i => i.row || i.pend);
  inner.innerHTML = any
    ? `<table style="width:100%;border-collapse:collapse;font-size:12px;">` + items.map(i => {
        const res = i.row ? i.show(i.row) : null;
        const bad = res && /pos|positif|abnorm|< 60|warn/i.test(String(res)) || i.warn;
        const good = res && /neg|négat|normal|mL\/min/i.test(String(res)) && !i.warn;
        const cell = i.row
          ? `<b style="color:${bad ? '#be123c' : good ? '#047857' : '#334155'};">${esc(res || '-')}</b> <small style="color:#94a3b8;">${i.row.date || ''}</small>`
          : (i.pend
            ? `<span style="color:#b45309;font-weight:700;">⏳ Ordered - pending at lab</span> <small style="color:#94a3b8;">${esc(i.pend.label)}</small>`
            : '<span style="color:#cbd5e1;">not done</span>');
        return `<tr style="border-bottom:1px solid #eef2f7;"><td style="padding:5px 4px;font-weight:700;color:#334155;">${i.label}</td>
          <td style="padding:5px 4px;">${cell}</td></tr>`;
      }).join('') + '</table>'
    : '<div class="empty-state" style="padding:8px;">No lab results yet for this client.</div>';
}

/* Eligibility lab-order modal - same catalog as the Laboratory tab */
let eligLabSearch = '';
async function openEligLabModal() {
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { toast('Pick a client first.', true); return; }
  document.getElementById('eligLabModal').style.display = 'flex';
  const host = document.getElementById('eligLabActs');
  if (!labState.loaded) {
    host.innerHTML = '<div class="empty-state">Loading catalog…</div>';
    try { const j = await api('lab-acts' + (info.clientId ? `&client=${info.clientId}` : '')); labState.acts = j.acts || []; labState.quick = j.quick || []; labState.loaded = true; }
    catch (e) { host.innerHTML = `<div class="empty-state">Catalog unavailable: ${esc(e.message)}</div>`; return; }
  }
  renderEligLabActs();
}
function eligLabType(q) { eligLabSearch = q.toLowerCase(); renderEligLabActs(); }
function renderEligLabActs() {
  const host = document.getElementById('eligLabActs');
  const q = eligLabSearch;
  const list = q ? labState.acts.filter(a => a.label.toLowerCase().includes(q)).slice(0, 40) : labState.acts;
  const quickIds = new Set(labState.quick.map(a => a.actId));
  const row = a => `<label style="display:flex;align-items:center;gap:7px;padding:6px 9px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;font-weight:600;color:#334155;">
    <input type="checkbox" class="elig-lab-check" value="${a.actId}"/>
    <span style="flex:1;">${esc(a.label)}${a.rapid ? ' <span style="font-size:10px;color:#0e7490;font-weight:800;">POC</span>' : ''}</span>
    <span style="color:#64748b;font-size:11px;font-weight:700;">${a.price ? a.price.toLocaleString() + ' RWF' : '-'}</span></label>`;
  const quickRows = !q ? labState.quick.map(row).join('') : '';
  const rest = list.filter(a => !quickIds.has(a.actId));
  host.innerHTML = `
    <input type="text" placeholder="🔍 Search exam…" value="${esc(eligLabSearch)}" oninput="eligLabType(this.value)" style="width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;margin-bottom:8px;"/>
    ${quickRows ? `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#0e7490;margin:2px 0;">Suggested VMMC exams</div><div style="border:1px solid #dbe7f5;border-radius:8px;max-height:160px;overflow:auto;background:#f0fdfa;">${quickRows}</div>` : ''}
    <div style="border:1px solid #e2e8f0;border-radius:8px;max-height:220px;overflow:auto;margin-top:${quickRows ? '8px' : '0'};">${rest.map(row).join('') || '<div class="empty-state" style="padding:8px;">No exams match.</div>'}</div>`;
}
async function sendEligLabOrders() {
  const info = labClientInfo();
  const items = [...document.querySelectorAll('.elig-lab-check:checked')].map(c => +c.value);
  if (!items.length) { toast('Select at least one exam.', true); return; }
  const date = today(); // lab works on today's queue - always send with today's date
  try {
    const j = await api('lab-orders', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, items, date }) });
    document.getElementById('eligLabModal').style.display = 'none';
    const parts = [`${j.ordered ?? items.length} sent to laboratory`];
    if (j.skipped) parts.push(`${j.skipped} already requested`);
    if (j.errors && j.errors.length) parts.push(`${j.errors.length} failed`);
    toast(parts.join(' · '), (j.ordered ?? 0) === 0);
    renderEligLabs(true); if (labState.loaded) refreshLabOrders();
  } catch (e) { toast('Order failed: ' + e.message, true); }
}

/* Rapid tests - nurse answers at point of care, no laboratory order needed.
   Results persist through lab_results and appear in the Lab Report. */
const RAPID_LAB_TESTS = [
  { sel: 'rapidHivResult', name: 'HIV 1/2 rapid test', re: /hiv.*rapid|rapid.*hiv|hiv 1.?2/i },
  { sel: 'rapidHbsagResult', name: 'HBsAg', re: /hbsag|hbs ag|surface ag/i },
  { sel: 'rapidHcvResult', name: 'Hepatitis C IgM', val: 'rapidHcvValue', re: /hepatit?is?\s*c\s*igm|hcv\s*igm|igm.*vhc/i },
];
function rapidActId(re) {
  const a = labState.acts.find(x => re.test(x.label || ''));
  return a ? a.actId : 0;
}
async function openRapidLabModal() {
  const info = labClientInfo();
  if (!info.clientId && !info.nida && !info.clientName) { toast('Pick a client first.', true); return; }
  if (!labState.loaded) {
    try { const j = await api('lab-acts' + (info.clientId ? `&client=${info.clientId}` : '')); labState.acts = j.acts || []; labState.quick = j.quick || []; labState.loaded = true; }
    catch (e) { toast('Lab catalog unavailable: ' + e.message, true); return; }
  }
  await fetchLatestLabs(true);
  // prefill selects from the latest saved results for these exams
  const missing = [];
  RAPID_LAB_TESTS.forEach(t => {
    const actId = rapidActId(t.re);
    t.actId = actId;
    const sel = document.getElementById(t.sel);
    const row = actId ? _latestLabs.find(r => r.actId === actId) : null;
    const pn = labPosNeg(row);
    sel.value = pn === 'Positive' ? '1' : pn === 'Negative' ? '3' : pn === 'Indeterminate' ? '2' : '';
    if (t.val) document.getElementById(t.val).value = row ? (labNumber(row) ?? '') : '';
    if (!actId) missing.push(t.name);
  });
  const msg = document.getElementById('rapidLabMsg');
  if (missing.length) {
    msg.style.display = 'block'; msg.style.color = '#b45309';
    msg.textContent = 'Not in the lab catalog (will be skipped): ' + missing.join(', ') + ' - add it under Laboratory acts.';
  } else { msg.style.display = 'none'; }
  document.getElementById('rapidLabModal').style.display = 'flex';
}
async function saveRapidLabs() {
  const info = labClientInfo();
  const msg = document.getElementById('rapidLabMsg');
  const jobs = [];
  for (const t of RAPID_LAB_TESTS) {
    if (!t.actId) continue;
    const result = document.getElementById(t.sel).value;
    const num = t.val ? document.getElementById(t.val).value.trim() : '';
    if (!result && !num) continue;
    const comment = t.val && num ? `${num} units/volume` : '';
    jobs.push({ t, p: api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ...info, actId: t.actId, result: result || '', comment, date: today() }) }) });
  }
  if (!jobs.length) {
    msg.style.display = 'block'; msg.style.color = '#b45309';
    msg.textContent = 'Nothing to save - answer at least one rapid test.';
    return;
  }
  let saved = 0; const errs = [];
  for (const j of jobs) {
    try { await j.p; saved++; } catch (e) { errs.push(e.message); }
  }
  msg.style.display = 'block';
  if (!errs.length) {
    document.getElementById('rapidLabModal').style.display = 'none';
    toast(`Rapid results saved (${saved}) - visible in Lab Report`);
    // HIV 1/2 rapid → also fill the eligibility HIV result field when still empty
    const hivSel = document.getElementById('rapidHivResult');
    if (hivSel && hivSel.value) {
      const el = document.querySelector('#formSections [data-k="vmmcT1Result"]');
      if (el && !el.value) { el.value = hivSel.value === '1' ? 'P - Positive' : hivSel.value === '3' ? 'N - Negative' : 'Inv - Invalid'; vmmcFieldCheck(el); }
    }
    renderEligLabs(true); if (labState.loaded) refreshLabOrders();
  } else {
    msg.style.color = '#be123c';
    msg.textContent = `${saved} saved · ${errs.length} failed: ${errs[0]}`;
  }
}

/* Sex rules - VMMC is male-only; flag non-male clients immediately */
function applySexRules() {
  const sex = String(document.querySelector('#formSections [data-k="vmmcSex"]')?.value || labClientInfo().sex || '');
  const male = /^m/i.test(sex);
  const el = document.querySelector('#formSections [data-k="vmmcPregnancyStatus"]');
  const wrap = el ? el.closest('label') : null;
  if (wrap) wrap.style.display = male ? 'none' : '';
  if (el && male) el.value = '';
  if (sex && !male) toast('⛔ VMMC is a male-only programme - this client is not eligible', true);
}
/* "Other, specify" - show a free-text input whenever an Other option is chosen */
const OTHER_RE = /other|autre|specif|precis/i;
function vmmcOtherCheck(el) {
  const k = el.dataset?.k;
  // single-select
  if (el.tagName === 'SELECT' && k) {
    const transferIn = k === 'vmmcVisitType' && /transfer in/i.test(el.value);
    const isOther = OTHER_RE.test(el.value) || transferIn;
    let inp = el.parentElement.querySelector(`input[data-k="${k}Other"]`);
    if (isOther && !inp) {
      inp = document.createElement('input');
      inp.type = 'text'; inp.dataset.k = k + 'Other';
      inp.placeholder = transferIn ? 'Facility client came from / Établissement d\'origine'
        : (k === 'vmmcClientOutcome' ? 'Facility transferred to / Établissement destinataire' : 'Specify / Précisez…');
      inp.style.marginTop = '4px';
      const saved = window._otherValues?.[k + 'Other'];
      if (saved) inp.value = saved;
      el.parentElement.appendChild(inp);
    }
    if (inp && !isOther) inp.remove();
    return;
  }
  // multiselect (checkbox inside .multi-check)
  if (el.type === 'checkbox') {
    const box = el.closest('.multi-check');
    if (!box) return;
    const kk = box.dataset.k;
    const anyOther = [...box.querySelectorAll('input:checked')].some(i => OTHER_RE.test(i.value));
    let inp = box.parentElement.querySelector(`input[data-k="${kk}Other"]`);
    if (anyOther && !inp) {
      inp = document.createElement('input');
      inp.type = 'text'; inp.dataset.k = kk + 'Other';
      inp.placeholder = 'Specify / Précisez…'; inp.style.marginTop = '4px'; inp.style.width = '100%';
      const saved = window._otherValues?.[kk + 'Other'];
      if (saved) inp.value = saved;
      box.parentElement.appendChild(inp);
    }
    if (inp && !anyOther) inp.remove();
  }
}
/* Gate tabs: registered clients skip Part 1 (already enrolled); new clients see it first. */
const isDiscVisitType = () => /discontinuation/i.test(document.querySelector('#formSections [data-k="vmmcVisitType"]')?.value || '');
function setPrepTabsVisible(show) {
  // VMMC Visit shows all forms stacked - every tab button stays reachable
  // regardless of registration state (buttons scroll to their section).
  document.querySelectorAll('.tab-bar button').forEach(b => { b.style.display = ''; });
  const btn = document.getElementById('editPart1Btn');
  if (btn) btn.style.display = 'none'; // Part 1 is never hidden anymore
}
// Re-open Part 1 - General details for editing (it is hidden once the client has saved details)
function editPart1() {
  window._editPart1 = true;
  vmmcTabsGate();
  const g = document.querySelector('.tab-bar button[data-tab="general"]');
  if (g) showTab('general', g);
}
function vmmcHivPositive(v) {
  v = String(v || '');
  return /Positif|Positive/i.test(v) && !/N(é|e)gatif|Negative/i.test(v);
}
/* Save gate - a VMMC session record must not be closed while the national algorithm
   has not produced a final result (pending tests or an invalid chain block closure;
   a positive result is fine - linkage/transfer is handled by the referral flow). */
/* MoH/RBC VMMC eligibility: male 10-49 years, no medical contraindication, and
   baseline HIV test not positive (HIV+ clients are referred to HIV Care, not
   circumcised in the VMMC program). Returns 'age' | 'contra' | 'pos' | '' */
function vmmcEligibilityFail() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  // VMMC is a male-only programme - a registered female can never be circumcised
  const sx = String(gv('vmmcSex') || labClientInfo().sex || '').trim();
  if (sx && !/^m/i.test(sx)) return 'sex';
  const age = parseFloat(gv('vmmcCurrentAge') || gv('vmmcAge') || 'NaN');
  if (!isNaN(age) && (age < 10 || age >= 50)) return 'age';
  const contra = document.querySelectorAll('#formSections [data-k="vmmcContraScreen"] input:checked');
  if ([...contra].some(i => !/^1\.\s*none/i.test(i.value))) return 'contra';
  const fin = gv('vmmcFinalResult');
  if (fin.startsWith('P')) return 'pos';
  if (algoRes(gv('vmmcT1Result')) === 'pos' && !fin.startsWith('N')) return 'pos';
  return '';
}
function saveBlockReason() {
  const gv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  // Eligibility gate first - an ineligible client must not be circumcised
  const eligFail = vmmcEligibilityFail();
  if (eligFail === 'sex') return '⛔ VMMC is a male-only programme - this client is registered as female and is not eligible for VMMC.';
  if (eligFail === 'age') return '⛔ MoH/RBC VMMC program: client age is outside the 10-49 year target - not eligible for VMMC.';
  if (eligFail === 'contra') return '⛔ Medical contraindication flagged - defer circumcision and refer for clinical review.';
  if (eligFail === 'pos') return '⛔ Baseline HIV test positive/reactive - client is NOT circumcised in the VMMC program; refer to HIV Care / ART.';
  // Procedure rules: consent, negative/inconclusive-not-positive test, method/date/surgeon
  if (/^y|yes|oui/i.test(gv('vmmcCircumcised'))) {
    if (/refus/i.test(gv('vmmcConsent'))) return '⛔ Informed consent refused - the procedure cannot be performed without consent.';
    const fin = gv('vmmcFinalResult');
    if (!fin) return '⛔ MoH/RBC VMMC rule: HIV testing is mandatory before circumcision - complete the T1 → T2 → T3 algorithm first.';
    if (!gv('vmmcMethod')) return '⛔ Circumcision performed - select the method (surgical or medical device).';
    if (!gv('vmmcProcedureDate')) return '⛔ Circumcision performed - the procedure date is required.';
    if (!(gv('vmmcSurgeonName') || '').trim()) return '⛔ Circumcision performed - the surgeon / provider name is required.';
    const vd = gv('vmmcVisitDate'), pd = gv('vmmcProcedureDate');
    if (vd && pd && pd < vd) return '⛔ The procedure date cannot be before the visit date.';
    if (!gv('vmmcTetanusVacc')) return '⛔ Record the tetanus vaccine status (VMMC-1 indicator).';
  }
  if (/severe|^3\./i.test(gv('vmmcAeSeverity')) && !(gv('vmmcAeNotes') || '').trim()) {
    return '⛔ Severe adverse event - document the management notes (and refer if needed).';
  }
  const out = gv('vmmcClientOutcome');
  if (/circumcised|referred|lost|died/i.test(out)) {
    if (!gv('vmmcFinalResult')) {
      return '⛔ Final HIV result missing - complete the T1 → T2 → T3 algorithm (and the 2nd-clinician verification when required) before closing the record.';
    }
    /* RBC validation rules - kit inventory locking, dual-operator, inconclusive mandate */
    const visitDate = gv('vmmcVisitDate') || today();
    const t1 = algoRes(gv('vmmcT1Result')), t2 = algoRes(gv('vmmcT2Result')), t3 = algoRes(gv('vmmcT3Result'));
    const kitRule = (res, lotK, expK, tag) => {
      if (!res) return '';
      if (!(gv(lotK) || '').trim()) return `⛔ Kit inventory locking: ${tag} lot number is required before saving.`;
      const exp = gv(expK);
      if (exp && exp < visitDate) return `⛔ Kit inventory locking: the ${tag} kit expired on ${exp} - repeat the test with a valid kit.`;
      return '';
    };
    let r = kitRule(t1, 'vmmcT1Lot', 'vmmcT1Expiry', 'T1'); if (r) return r;
    r = kitRule(t2, 'vmmcT2Lot', 'vmmcT2Expiry', 'T2'); if (r) return r;
    r = kitRule(t3, 'vmmcT3Lot', 'vmmcT3Expiry', 'T3'); if (r) return r;
    const fin = gv('vmmcFinalResult');
    if (fin.startsWith('P')) {
      const verif = (gv('vmmcVerifierName') || '').trim();
      const tester = (gv('vmmcTesterName') || '').trim();
      if (!verif) return '⛔ RBC dual-operator rule: a positive result requires a second verifying clinician (2nd blood draw).';
      if (tester && verif.toLowerCase() === tester.toLowerCase()) return '⛔ RBC dual-operator rule: the verifying clinician must be different from the tester.';
      if (verifRes(gv('vmmcVerifierResult')) !== 'conf') return '⛔ RBC dual-operator rule: set the verification result - both kits reactive on the 2nd draw.';
    }
    if (fin.startsWith('I') && document.querySelector('#formSections [data-k="vmmcNextVisitDate"]')) {
      const d = gv('vmmcNextVisitDate');
      if (!d) return '⛔ RBC inconclusive mandate: schedule the mandatory retest appointment (14-30 days).';
      const diff = (Date.parse(d) - Date.parse(visitDate)) / 86400000;
      if (diff < 14 || diff > 30) return `⛔ RBC inconclusive mandate: the retest date must fall 14-30 days after the test (currently ${diff} days).`;
    }
  }
  return '';
}
function applySaveGate() {
  const reason = saveBlockReason();
  document.querySelectorAll('button[onclick*="saveRecord"]').forEach(b => {
    b.disabled = !!reason;
    b.style.opacity = reason ? '.45' : '';
    b.style.cursor = reason ? 'not-allowed' : '';
    b.title = reason.replace(/^⛔\s*/, '');
  });
  // Eligibility → auto-set the VMMC eligibility answer + lock the Procedure / Follow-up tabs
  const fail = vmmcEligibilityFail();
  const eligSel = document.querySelector('#formSections [data-k="vmmcEligibility"]');
  if (eligSel) {
    if (fail === 'sex') eligSel.value = '7. Not eligible - not male (VMMC is for males)';
    else if (fail === 'age') eligSel.value = (parseFloat(document.querySelector('#formSections [data-k="vmmcCurrentAge"]')?.value) >= 50) ? '3. Not eligible - 50+ years' : '2. Not eligible - under 10 years';
    else if (fail === 'contra') eligSel.value = '4. Not eligible - medical contraindication';
    else if (fail === 'pos') eligSel.value = '5. Not eligible - baseline HIV positive';
    else if (/^\d+\.\s*Not eligible/.test(eligSel.value)) eligSel.value = '1. Eligible - male, age 10-49';
  }
  ['procedure', 'follow'].forEach(t => {
    const btn = document.querySelector(`.tab-bar button[data-tab="${t}"]`);
    if (!btn) return;
    btn.disabled = !!fail;
    btn.style.opacity = fail ? '.4' : '';
    btn.style.pointerEvents = fail ? 'none' : '';
    btn.title = fail ? 'Client is not eligible for VMMC - this tab is locked' : '';
    if (fail && btn.classList.contains('active')) {
      const ex = document.querySelector('.tab-bar button[data-tab="profile"]');
      if (ex) showTab('profile', ex);
    }
  });
  const w = document.getElementById('saveBlockWarn');
  if (w) { w.style.display = reason ? '' : 'none'; w.textContent = reason; }
}
function vmmcTabsGate() {
  const saved = !!document.getElementById('editRecordId').value || !!window._part1Saved || !!window._clientRegistered;
  setPrepTabsVisible(saved);
  applySaveGate();
}
/* Chronic disease - ICD-11 search (shows when vmmcChronicDisease = Yes) */
const chronicSel = new Map();
function chronicToggle() {
  const v = document.querySelector('#formSections [data-k="vmmcChronicDisease"]')?.value || '';
  const w = document.getElementById('chronicWrap');
  if (w) w.style.display = /^y|yes|oui/i.test(v) ? '' : 'none';
}
let chronicT;
function chronicSearch(q) {
  clearTimeout(chronicT);
  const res = document.getElementById('chronicResults');
  if (!q || q.trim().length < 2) { if (res) res.style.display = 'none'; return; }
  chronicT = setTimeout(async () => {
    try {
      const j = await api('icd11&q=' + encodeURIComponent(q.trim()));
      const items = j.results || [];
      res.innerHTML = items.length ? items.map(t => `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12px;" onmousedown="chronicAdd(${JSON.stringify(t).replaceAll('"','&quot;')})">${esc(t)}</div>`).join('') : '<div style="padding:8px;color:#94a3b8;font-size:12px;">No matches</div>';
      res.style.display = 'block';
    } catch (e) { res.innerHTML = '<div style="padding:8px;color:#94a3b8;font-size:12px;">Search unavailable</div>'; res.style.display = 'block'; }
  }, 300);
}
function chronicAdd(t) { chronicSel.set(t, t); document.getElementById('chronicResults').style.display = 'none'; document.getElementById('chronicQ').value = ''; chronicRender(); }
function chronicDel(t) { chronicSel.delete(t); chronicRender(); }
function chronicRender() {
  const host = document.getElementById('chronicChips');
  if (host) host.innerHTML = [...chronicSel.keys()].map(t => `<span style="display:inline-flex;align-items:center;gap:5px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:999px;padding:3px 9px;font-size:11.5px;font-weight:700;color:#1d4ed8;">${esc(t)}<b style="cursor:pointer;color:#be123c;" onclick="chronicDel(${JSON.stringify(t).replaceAll('"','&quot;')})">×</b></span>`).join('') || '<small style="color:#94a3b8;">Search & add chronic diseases…</small>';
}
/* ───────────── National HIV testing algorithm (T1 Determine → T2 Stat-Pak → T3 Uni-Gold) ───────────── */
function algoVal(k) { return document.querySelector(`#formSections [data-k="${k}"]`)?.value || ''; }
function algoRes(v) {
  if (/inv/i.test(v)) return 'inv';
  if (/^p\b|posit/i.test(v)) return 'pos';
  if (/^n\b|n.gat|negative/i.test(v)) return 'neg';
  return '';
}
let _vmmcLastFinal = '';
/* RBC verification answer: '' | 'conf' (confirmed) | 'disc' (discordant → NRL) */
function verifRes(v) {
  if (/^1|confirm/i.test(v)) return 'conf';
  if (/^2|discord|nrl/i.test(v)) return 'disc';
  return '';
}
/* RBC dual-operator rule: a reactive chain (T1+/T2+, or discordant resolved by T3+)
   requires a 2nd clinician performing a 2nd blood draw before the positive stands. */
function vmmcVerifNeeded(t1, t2, t3) {
  return (t1 === 'pos' && t2 === 'pos') || (t1 === 'pos' && t2 === 'neg' && t3 === 'pos');
}
/* Drives T2/T3 + verification visibility, derives the final result (RBC rules) and
   reports the current step. Invalid results never advance the chain - the test must
   be repeated first. Positives only stand after the dual-operator verification. */
function vmmcAlgoUpdate() {
  const set = (k, v) => { const e = document.querySelector(`#formSections [data-k="${k}"]`); if (e) e.value = v; };
  const show = (id, on) => { const w = document.getElementById(id); if (w) w.style.display = on ? '' : 'none'; };
  const t1 = algoRes(algoVal('vmmcT1Result')), t2 = algoRes(algoVal('vmmcT2Result')), t3 = algoRes(algoVal('vmmcT3Result'));
  const refused = /refus/i.test(algoVal('vmmcConsent'));
  const needT2 = t1 === 'pos', needT3 = t1 === 'pos' && t2 === 'neg';
  show('t2NameWrap', needT2); show('t2LotWrap', needT2); show('t2ExpWrap', needT2); show('t2ResWrap', needT2);
  show('t3NameWrap', needT3); show('t3LotWrap', needT3); show('t3ExpWrap', needT3); show('t3ResWrap', needT3);
  if (!needT2) { ['vmmcT2Name', 'vmmcT2Lot', 'vmmcT2Expiry', 'vmmcT2Result'].forEach(k => set(k, '')); }
  if (!needT3) { ['vmmcT3Name', 'vmmcT3Lot', 'vmmcT3Expiry', 'vmmcT3Result'].forEach(k => set(k, '')); }
  const needVerif = vmmcVerifNeeded(t1, t2, t3);
  show('verifNameWrap', needVerif); show('verifResWrap', needVerif);
  if (!needVerif) { set('vmmcVerifierName', ''); set('vmmcVerifierResult', ''); }
  const verif = verifRes(algoVal('vmmcVerifierResult'));
  let fin = '', status = '', bad = false;
  if (refused) status = '⚠ Consent refused - no HIV test can be performed. Counsel & document refusal.';
  else if (t1 === 'inv') { status = '⚠ T1 INVALID - repeat T1 with a new device before continuing.'; bad = true; }
  else if (t1 === 'neg') { fin = 'N - Negative'; status = '✔ T1 Negative → FINAL: HIV NEGATIVE.'; }
  else if (t1 === 'pos') {
    if (!t2) status = 'T1 Positive → perform T2 (Stat-Pak).';
    else if (t2 === 'inv') { status = '⚠ T2 INVALID - repeat T2 with a new device.'; bad = true; }
    else if (t2 === 'pos' || (t2 === 'neg' && t3 === 'pos')) {
      const via = t2 === 'pos' ? 'T1+ / T2+' : 'Discordant + T3+';
      if (!verif) status = `${via} → ⚠ RBC rule: a 2nd clinician must verify on a new blood draw before the positive stands.`;
      else if (verif === 'disc') { fin = 'I - Inconclusive (retest in 14 days)'; status = `⚠ ${via} but verification DISCORDANT → INCONCLUSIVE - refer to NRL, retest in 14-30 days.`; bad = true; }
      else { fin = 'P - Positive'; status = `✔ ${via} + verification confirmed → FINAL: HIV POSITIVE - refer to HIV Care / ART.`; }
    }
    else if (t2 === 'neg' && !t3) status = 'T1+ / T2- discordant → perform T3 (Uni-Gold tie-breaker).';
    else if (t3 === 'inv') { fin = 'I - Inconclusive (retest in 14 days)'; status = '⚠ T3 INVALID → INCONCLUSIVE - retest in 14 days.'; bad = true; }
    else if (t3 === 'neg') { fin = 'N - Negative'; status = '✔ Discordant + T3 Negative → FINAL: HIV NEGATIVE.'; }
  } else status = 'Perform T1 (Determine HIV 1/2). A negative T1 ends the algorithm.';
  /* Inconclusive mandate - force the retest plan & expose the appointment date */
  if (fin.startsWith('I')) {
    const rp = document.querySelector('#formSections [data-k="vmmcRetestPlan"]');
    if (rp && (!rp.value || /no retest/i.test(rp.value))) rp.value = '2. Retest in 14 days (inconclusive)';
    const w = document.getElementById('retestDateWrap'); if (w) w.style.display = '';
  }
  const box = document.getElementById('vmmcAlgoInner');
  if (box) box.innerHTML = `<div style="font-size:12.5px;font-weight:800;color:${fin.startsWith('P') ? '#be123c' : fin ? '#047857' : bad ? '#b45309' : '#475569'};">${esc(status)}</div>`;
  set('vmmcFinalResult', fin);
  return fin;
}
function vmmcFieldCheck(el) {
  const k = el.dataset.k, v = String(el.value || '');
  vmmcOtherCheck(el);
  if (k === 'vmmcDateOfBirth' && v) {
    const age = Math.max(0, Math.floor((Date.now() - Date.parse(v)) / 31557600000));
    ['vmmcAge', 'vmmcCurrentAge'].forEach(kk => { const e = document.querySelector(`#formSections [data-k="${kk}"]`); if (e) e.value = age; });
  }
  if (k === 'vmmcSex') applySexRules();
  if (k === 'vmmcEverTested') {
    const yes = /^1|^y|yes|oui/i.test(v);
    ['lastTestDateWrap', 'lastTestResWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = yes ? '' : 'none'; });
    if (!yes) ['vmmcLastTestDate', 'vmmcLastTestResult'].forEach(kk => { const e = document.querySelector(`#formSections [data-k="${kk}"]`); if (e) e.value = ''; });
  }
  if (k === 'vmmcRetestPlan') {
    const need = v && !/^1|no retest/i.test(v);
    const w = document.getElementById('retestDateWrap'); if (w) w.style.display = need ? '' : 'none';
    if (!need) { const e = document.querySelector('#formSections [data-k="vmmcNextVisitDate"]'); if (e) e.value = ''; }
  }
  if (k === 'vmmcCircumcised') {
    const yes = /^y|yes|oui/i.test(v);
    ['methodWrap', 'procDateWrap', 'surgeonWrap', 'anesthWrap', 'tetanusWrap', 'intraWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = yes ? '' : 'none'; });
    if (yes) {
      const d = document.querySelector('#formSections [data-k="vmmcProcedureDate"]');
      if (d && !d.value) d.value = algoVal('vmmcVisitDate') || today();
      const base = algoRes(algoVal('vmmcFinalResult'));
      if (!algoVal('vmmcFinalResult')) toast('⚠ MoH rule: complete HIV testing before the procedure', true);
      if (base === 'pos') toast('⚠ Baseline HIV positive - do NOT circumcise in VMMC; refer the client to HIV care', true);
    }
  }
  if (k === 'vmmcMethod' || k === 'vmmcCircumcised') {
    const mv = algoVal('vmmcMethod');
    const isDev = /device|prepex/i.test(mv), isSurg = /surgical|dorsal|forceps|sleeve/i.test(mv);
    const circ = /^y|yes|oui/i.test(algoVal('vmmcCircumcised'));
    const w1 = document.getElementById('deviceWrap'); if (w1) w1.style.display = circ && isDev ? '' : 'none';
    const w2 = document.getElementById('devRemWrap'); if (w2) w2.style.display = circ && isDev ? '' : 'none';
    const w3 = document.getElementById('postopWrap'); if (w3) w3.style.display = circ && isSurg ? '' : 'none';
    if (isDev) {
      const dd = document.querySelector('#formSections [data-k="vmmcDevicePlaceDate"]');
      const pd = algoVal('vmmcProcedureDate');
      if (dd && !dd.value && pd) dd.value = pd;
      if (k === 'vmmcMethod') toast('Device method - removal scheduled ~7 days after placement', false);
    }
    if (isSurg && k === 'vmmcMethod') toast('Surgical method - post-op review at ~48h, healing check at 6 weeks', false);
  }
  if (k === 'vmmcProcedureDate' && v) {
    /* auto-suggest follow-up: day-2 review (surgical) / day-7 removal (device) / 6-week healing */
    const mv = algoVal('vmmcMethod');
    const days = /device|prepex/i.test(mv) ? 7 : /surgical|dorsal|forceps|sleeve/i.test(mv) ? 2 : 0;
    if (days) {
      const nv = document.querySelector('#formSections [data-k="vmmcNextVisitDate"]');
      if (nv && !nv.value) {
        const t = new Date(Date.parse(v) + days * 86400000);
        nv.value = t.toISOString().slice(0, 10);
        toast(`Next review auto-set to ${nv.value} (${days === 2 ? 'day-2 post-op' : 'day-7 device removal'})`, false);
      }
    }
  }
  if (k === 'vmmcAeOccurred' || k === 'vmmcAeSeverity') {
    const ae = /^y|yes|oui/i.test(algoVal('vmmcAeOccurred')) || /moderate|severe|^[23]\./i.test(algoVal('vmmcAeSeverity'));
    ['aeTypeWrap', 'aeNotesWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = ae ? '' : 'none'; });
    if (/severe|^3\./i.test(algoVal('vmmcAeSeverity')) && k === 'vmmcAeSeverity') toast('⚠ Severe adverse event - document management and consider referral', true);
  }
  if (k === 'vmmcCurrentAge' || k === 'vmmcAge') {
    const a = parseFloat(v);
    if (!isNaN(a) && (a < 10 || a >= 50)) toast('⚠ MoH/RBC VMMC target is males aged 10-49 - client is outside the eligible age range', true);
  }
  if (k === 'vmmcContraScreen') {
    const has = [...document.querySelectorAll('#formSections [data-k="vmmcContraScreen"] input:checked')].some(i => !/^1\.\s*none/i.test(i.value));
    if (has) toast('⚠ Contraindication flagged - defer circumcision and refer for clinical review', true);
  }
  if (k === 'vmmcReferral') {
    const has = document.querySelectorAll('#formSections [data-k="vmmcReferral"] input:checked').length > 0;
    const w = document.getElementById('refDateWrap'); if (w) w.style.display = has ? '' : 'none';
  }
  if (k === 'vmmcConsent' && /refus/i.test(v)) { vmmcAlgoUpdate(); toast('Consent refused - document and offer counselling', true); }
  // Retest/appointment dates must fall on a working day - snap back otherwise
  if ((k === 'vmmcNextVisitDate' || k === 'nextAppointmentDate') && v && !isWorkingDay(v)) {
    const hol = closedReason(v);
    const snapped = snapToWorkingDay(v);
    el.value = snapped;
    toast(`${v} is ${hol ? 'closed (' + hol + ')' : 'a non-working day'} - moved to previous working day ${snapped}`, true);
  }
  if (['vmmcT1Result', 'vmmcT2Result', 'vmmcT3Result', 'vmmcVerifierResult', 'vmmcConsent'].includes(k)) {
    if (k === 'vmmcVerifierResult' && verifRes(v) === 'disc') {
      toast('Verification discordant - refer the client to NRL and schedule a retest in 14-30 days', true);
    }
    const fin = vmmcAlgoUpdate();
    if (fin && fin.startsWith('P') && !_vmmcLastFinal.startsWith('P')) {
      // auto-tick the HIV Care/ART referral and offer the transfer dialog
      document.querySelectorAll('#formSections [data-k="vmmcReferral"] input').forEach(i => { if (/hiv care|art/i.test(i.value)) i.checked = true; });
      const refW = document.getElementById('refDateWrap'); if (refW) refW.style.display = '';
      const rd = document.querySelector('#formSections [data-k="vmmcReferralDate"]'); if (rd && !rd.value) rd.value = today();
      openHivPosModal();
    }
    _vmmcLastFinal = fin;
  }
  applySaveGate();
}
/* Re-apply all conditional visibility from current field values (after fill/reset). */
function vmmcRestoreRules() {
  const fin = vmmcAlgoUpdate();
  _vmmcLastFinal = fin;
  const yes = /^1|^y|yes|oui/i.test(algoVal('vmmcEverTested'));
  ['lastTestDateWrap', 'lastTestResWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = yes ? '' : 'none'; });
  const rp = algoVal('vmmcRetestPlan');
  const w2 = document.getElementById('retestDateWrap'); if (w2) w2.style.display = (rp && !/^1|no retest/i.test(rp)) ? '' : 'none';
  const has = document.querySelectorAll('#formSections [data-k="vmmcReferral"] input:checked').length > 0;
  const w3 = document.getElementById('refDateWrap'); if (w3) w3.style.display = has ? '' : 'none';
  const circ = /^y|yes|oui/i.test(algoVal('vmmcCircumcised'));
  ['methodWrap', 'procDateWrap', 'surgeonWrap', 'anesthWrap', 'tetanusWrap', 'intraWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = circ ? '' : 'none'; });
  const mv = algoVal('vmmcMethod');
  const w4 = document.getElementById('deviceWrap'); if (w4) w4.style.display = circ && /device|prepex/i.test(mv) ? '' : 'none';
  const w5 = document.getElementById('devRemWrap'); if (w5) w5.style.display = circ && /device|prepex/i.test(mv) ? '' : 'none';
  const w6 = document.getElementById('postopWrap'); if (w6) w6.style.display = circ && /surgical|dorsal|forceps|sleeve/i.test(mv) ? '' : 'none';
  const ae = /^y|yes|oui/i.test(algoVal('vmmcAeOccurred')) || /moderate|severe|^[23]\./i.test(algoVal('vmmcAeSeverity'));
  ['aeTypeWrap', 'aeNotesWrap'].forEach(id => { const w = document.getElementById(id); if (w) w.style.display = ae ? '' : 'none'; });
  applySexRules();
}
/* HIV positive → transfer to HIV Care enrollment queue */
function openHivPosModal() {
  const name = document.querySelector('#formSections [data-k="vmmcClientName"]')?.value || '-';
  document.getElementById('hivPosName').textContent = name;
  document.getElementById('hivPosModal').style.display = 'flex';
}
function closeHivPosModal() { document.getElementById('hivPosModal').style.display = 'none'; }
async function confirmHivTransfer() {
  const d = collectForm();
  try {
    const j = await api('transfer-to-hiv', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        name: d.vmmcClientName || '', nida: d.vmmcUic || '', sex: d.vmmcSex || '',
        dob: d.vmmcDateOfBirth || '', phone: d.vmmcPhonePrimary || '',
      })
    });
    toast(j.alreadyQueued ? 'Client already in ARV queue' : 'Client transferred to ARV enrollment queue - HIV Care module');
  } catch (e) { toast('Transfer failed: ' + e.message, true); }
  // An existing VMMC client who seroconverted is also exited from the program
  const c = currentVisitClient();
  if (c) {
    try {
      await api('exit-client', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          clientKey: c.key, uic: c.uic || c.upid || '', name: c.name || '',
          exitType: 'seroconversion', exitDate: today(),
          notes: 'HIV test positive during VMMC visit - transferred to HIV care.',
        })
      });
      const oc = document.querySelector('#formSections [data-k="vmmcClientOutcome"]');
      if (oc) { oc.value = EXIT_MAP.seroconversion.outcome; vmmcOtherCheck(oc); }
      toast(`${c.name || 'Client'} exited from VMMC - Seroconversion (sent to HIV Clinic)`);
      loadClients();
    } catch (e) { /* exit is best-effort - transfer already succeeded */ }
  }
  closeHivPosModal();
}
/* Exit from care - exit types mapped to VMMC outcomes */
const EXIT_MAP = {
  died: { outcome: '7. Died', label: 'Died' },
  lost: { outcome: '6. Lost to follow-up', label: 'Lost to follow-up' },
  transfer: { outcome: '5. Referred out', label: 'Transfer out' },
  seroconversion: { outcome: '3. Not circumcised - referred to HIV care', label: 'HIV positive - sent to HIV Clinic' },
  contraindication: { outcome: '4. Not circumcised - contraindicated', label: 'Medical contraindication' },
  healed: { outcome: '1. Circumcised - healed, discharged', label: 'Healed & discharged' },
};
function currentVisitClient() {
  const key = document.getElementById('visitClientKey').value;
  return state.clients.find(x => x.key === key || x.uic === key) || null;
}

/* ---- Internal orientation (same flow as OPD service 1): queues the client on
   the chosen Medisoft service's worklist (clientts ticket) and logs the move in
   internal_transfers - the client stays in this module's care too. */
let _orientServices = null;
function openOrientModal() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  document.getElementById('orientClientName').textContent = c.name || '-';
  document.getElementById('orientReason').value = '';
  document.getElementById('orientMsg').textContent = '';
  const sel = document.getElementById('orientService');
  sel.innerHTML = '<option value="">Loading services…</option>';
  document.getElementById('orientModal').style.display = 'flex';
  (async () => {
    try {
      if (!_orientServices) { const j = await api('services'); _orientServices = j.services || []; }
      sel.innerHTML = '<option value="">- Select service -</option>' + _orientServices.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
    } catch (e) { sel.innerHTML = '<option value="">(services unavailable)</option>'; }
  })();
}
function closeOrientModal() { document.getElementById('orientModal').style.display = 'none'; }
async function confirmOrient() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  const to = document.getElementById('orientService').value;
  const reason = document.getElementById('orientReason').value.trim();
  const msg = document.getElementById('orientMsg');
  if (!to) { msg.textContent = 'Choose the service to send this client to.'; return; }
  if (!reason) { msg.textContent = 'A reason is required for every orientation.'; return; }
  const btn = document.getElementById('orientGo'); btn.disabled = true;
  try {
    const j = await api('orient-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId: c.medisoftId || 0, uic: c.uic || c.upid || '', name: c.name || '', toServiceId: to, reason })
    });
    toast(j.alreadyQueued ? `Client already on ${j.service} worklist (ticket #${j.ticket})` : `Oriented to ${j.service} - ticket #${j.ticket}. The client remains here too.`);
    closeOrientModal();
  } catch (e) { msg.textContent = 'Orientation failed: ' + e.message; }
  btn.disabled = false;
}
function openExitModal() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  document.getElementById('exitClientName').textContent = c.name || '-';
  document.getElementById('exitType').value = '';
  document.getElementById('exitDestination').value = '';
  document.getElementById('exitDestWrap').style.display = 'none';
  document.getElementById('exitSeroNote').style.display = 'none';
  // Prefill current/recent HIV status from the open visit (today's result, else previous)
  const fv = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  document.getElementById('exitHivStatus').value = fv('vmmcFinalResult') || '';
  document.getElementById('exitHivStatusDate').value = fv('vmmcFinalResult') ? (fv('vmmcVisitDate') || today()) : '';
  document.getElementById('exitDate').value = today();
  document.getElementById('exitNotes').value = '';
  exitFacilityList();
  document.getElementById('exitModal').style.display = 'flex';
}
function closeExitModal() { document.getElementById('exitModal').style.display = 'none'; }
function exitTypeChange() {
  const t = document.getElementById('exitType').value;
  document.getElementById('exitDestWrap').style.display = t === 'transfer' ? '' : 'none';
  document.getElementById('exitSeroNote').style.display = t === 'seroconversion' ? '' : 'none';
  if (t === 'transfer') document.getElementById('exitDestination').focus();
}
async function exitFacilityList() {
  const dl = document.getElementById('exitFacilityList');
  if (dl.dataset.loaded) return;
  try {
    const j = await api('facilities');
    dl.innerHTML = (j.facilities || []).map(f => `<option value="${esc(f.name)}"></option>`).join('');
    dl.dataset.loaded = '1';
  } catch (e) { /* free text still works */ }
}
async function confirmExit() {
  const c = currentVisitClient();
  if (!c) { toast('Select a client first.', true); return; }
  const type = document.getElementById('exitType').value;
  if (!EXIT_MAP[type]) { toast('Choose the exit type.', true); return; }
  const destination = document.getElementById('exitDestination').value.trim();
  if (type === 'transfer' && !destination) { toast('Specify where the client is going.', true); return; }
  const exitDate = document.getElementById('exitDate').value || today();
  if (!confirm(`Exit ${c.name || 'this client'} from the VMMC program (${EXIT_MAP[type].label})?`)) return;
  try {
    await api('exit-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        clientKey: c.key, uic: c.uic || c.upid || '', name: c.name || '',
        exitType: type, exitDate, destination,
        hivStatus: document.getElementById('exitHivStatus').value,
        hivStatusDate: document.getElementById('exitHivStatusDate').value,
        notes: document.getElementById('exitNotes').value.trim(),
      })
    });
    // reflect the exit on the open visit form
    const oc = document.querySelector('#formSections [data-k="vmmcClientOutcome"]');
    if (oc) {
      oc.value = EXIT_MAP[type].outcome;
      vmmcOtherCheck(oc);
      const o = oc.parentElement.querySelector('input[data-k="vmmcClientOutcomeOther"]');
      if (o) o.value = destination;
    }
    const vd = document.querySelector('#formSections [data-k="vmmcVisitDate"]');
    if (vd && !vd.value) vd.value = exitDate;
    toast(`Client exited from VMMC care - ${EXIT_MAP[type].label}`);
    closeExitModal();
    await loadRecords(); await loadClients();
  } catch (e) { toast('Exit failed: ' + e.message, true); }
}
function vmmcAutoCalc() {
  // age (auto-generated) from date of birth
  const dobEl = document.querySelector('#formSections [data-k="vmmcDateOfBirth"]');
  const ageEl = document.querySelector('#formSections [data-k="vmmcCurrentAge"]') || document.querySelector('#formSections [data-k="vmmcAge"]');
  if (ageEl && dobEl && dobEl.value) {
    const dob = new Date(dobEl.value);
    if (!isNaN(dob.getTime())) {
      const now = new Date();
      let age = now.getFullYear() - dob.getFullYear();
      if (now.getMonth() < dob.getMonth() || (now.getMonth() === dob.getMonth() && now.getDate() < dob.getDate())) age--;
      ageEl.value = age >= 0 ? age : '';
    } else {
      ageEl.value = '';
    }
  }
}
function buildForm() {
  const host = document.getElementById('formSections');
  host.innerHTML = SECTIONS.map((sec, i) => `
    <div class="form-section" data-sec="${sec.tab}" id="sec-${sec.tab}"${i ? ' style="display:none"' : ''}>
      <h3>${sec.title}</h3>
      <div class="field-grid">${sec.fields.map(([k, label, type, opt]) => {
        const ro = (k === 'vmmcAge' || k === 'vmmcCurrentAge') ? ' readonly' : '';
        if (type === 'textarea') return `<label class="full">${esc(label)}<textarea data-k="${k}"></textarea></label>`;
        if (type === 'select') return `<label${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}<select data-k="${k}"><option value=""></option>${OPT[opt].map(o => `<option>${esc(o)}</option>`).join('')}</select></label>`;
        if (type === 'multiselect') return `<label class="full"${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}<div class="multi-check" data-k="${k}">${OPT[opt].map(o => `<label><input type="checkbox" value="${esc(o)}"/>${esc(o)}</label>`).join('')}</div></label>`;
        if (type === 'labtable') return `<label class="full">${esc(label)}<div data-k="${k}" data-labtable="${opt}"></div></label>`;
        if (type === 'labcatalog') return `<label class="full">${esc(label)}<div data-k="${k}" id="labCatalogBox"><div class="empty-state">Loading lab catalog…</div></div></label>`;
        if (type === 'laborders') return `<label class="full">${esc(label)}<div data-k="${k}" id="labOrdersBox"><div style="display:flex;justify-content:flex-end;margin-bottom:6px;"><button class="btn btn-secondary" type="button" style="font-size:11px;padding:4px 10px;" onclick="refreshLabOrders()">🔄 Refresh results</button></div><div id="labOrdersInner"><div class="empty-state">Pick a client to see lab orders.</div></div></div></label>`;
        if (type === 'rxbutton') return `<label class="full">${esc(label)}<div data-k="${k}"><button class="btn btn-primary" type="button" style="font-size:12px;" onclick="openRxModal()">📝 Prescribe medicine / Prescrire</button><small style="display:block;color:#94a3b8;margin-top:4px;">Opens the prescription dialog - sends med orders to the pharmacy queue.</small></div></label>`;
        if (type === 'labpanel') return `<label class="full">${esc(label)}<div data-k="${k}" id="eligLabsBox" style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#f8fafc;"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;"><small style="font-weight:800;color:#475569;">Latest lab results for this client</small><span style="display:flex;gap:6px;"><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="openRapidLabModal()">⚡ Rapid tests</button><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="openEligLabModal()">🧪 Order lab tests</button><button class="btn btn-secondary" type="button" style="font-size:10px;padding:3px 8px;" onclick="renderEligLabs(true)">🔄</button></span></div><div id="eligLabsInner"><div class="empty-state" style="padding:8px;">Pick a client to load lab results.</div></div></div></label>`;
        if (type === 'chronicsearch') return `<label class="full" style="display:none" id="chronicWrap">${esc(label)}<div data-k="${k}" id="chronicBox"><div style="position:relative;"><input id="chronicQ" placeholder="Search ICD-11 diagnosis…" oninput="chronicSearch(this.value)" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;"/><div id="chronicResults" style="display:none;position:absolute;top:100%;left:0;right:0;z-index:40;max-height:220px;overflow:auto;background:#fff;border:1px solid #e2e8f0;border-radius:0 0 10px 10px;box-shadow:0 12px 30px rgba(15,23,42,.14);"></div></div><div data-chips id="chronicChips" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div></div></label>`;
        return `<label${FIELD_WRAP_ID[k] ? ` id="${FIELD_WRAP_ID[k]}" style="display:none"` : ''}>${esc(label)}<input type="${type || 'text'}" data-k="${k}"${ro}/></label>`;
      }).join('')}</div>
    </div>`).join('');
  host.addEventListener('change', e => { if (e.target.dataset?.k || e.target.closest?.('.multi-check')) vmmcFieldCheck(e.target); });
  host.addEventListener('input', e => { if (e.target.dataset?.k) vmmcAutoCalc(); });
}
function showTab(tab, btn) {
  if ((tab === 'procedure' || tab === 'follow') && vmmcEligibilityFail()) {
    toast('⛔ Client is not eligible for VMMC (age range, contraindication or positive baseline) - this section is locked', true);
    return;
  }
  document.querySelectorAll('#formSections .form-section').forEach(s => {
    s.style.display = s.dataset.sec === tab ? '' : 'none';
  });
  document.querySelectorAll('.tab-bar button').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  if (tab === 'lab') initLabTab();
  if (tab === 'procedure' || tab === 'follow') renderEligLabs();
}
function collectForm() {
  const data = {};
  window._otherValues = {};
  document.querySelectorAll('#formSections [data-k]').forEach(el => {
    const k = el.dataset.k;
    if (k.endsWith('Other')) { window._otherValues[k] = el.value; return; } // specify inputs - collected, not sent as own field
    if (el.dataset.labtable) {
      const exams = LAB_EXAMS[el.dataset.labtable] || [];
      const rows = [];
      el.querySelectorAll('tbody tr').forEach((tr, i) => {
        const req = tr.querySelector('[data-exam-req]')?.checked;
        const res = tr.querySelector('[data-exam-res]')?.value || '';
        const dt = tr.querySelector('[data-exam-date]')?.value || '';
        if (req || res || dt) rows.push({ exam: exams[i] || '', requested: !!req, result: res, date: dt });
      });
      data[k] = rows;
    } else if (el.classList.contains('multi-check')) {
      data[k] = [...el.querySelectorAll('input:checked')].map(i => i.value);
    } else if (el.id === 'chronicBox') {
      data[k] = [...chronicSel.keys()];
    } else { data[k] = el.value; }
  });
  // Merge "Other, specify" free text into the option value so it saves/exports with the record
  Object.entries(window._otherValues).forEach(([key, text]) => {
    const base = key.slice(0, -5);
    const t = String(text || '').trim();
    if (!t) return;
    if (!(base in data) || data[base] === '') { data[key] = t; return; }
    if (Array.isArray(data[base])) {
      const i = data[base].findIndex(v => OTHER_RE.test(v));
      if (i >= 0) { data[base][i] = `${data[base][i]} - ${t}`; } else { data[base].push(`Other - ${t}`); }
    } else {
      data[base] = `${data[base]} - ${t}`;
    }
  });
  if (data.vmmcNextVisitDate) data.nextAppointmentDate = data.vmmcNextVisitDate; // appointments feed uses this key
  return data;
}
function fillForm(data) {
  window._otherValues = {};
  document.querySelectorAll('#formSections [data-k]').forEach(el => {
    const k = el.dataset.k;
    const v = data[k];
    if (el.dataset.labtable) {
      const rows = Array.isArray(v) ? v : [];
      el.querySelectorAll('tbody tr').forEach((tr, i) => {
        const row = rows[i] || {};
        const req = tr.querySelector('[data-exam-req]');
        const res = tr.querySelector('[data-exam-res]');
        const dt = tr.querySelector('[data-exam-date]');
        if (req) req.checked = !!row.requested;
        if (res) res.value = row.result || '';
        if (dt) dt.value = row.date || '';
      });
    } else if (el.id === 'chronicBox') {
      chronicSel.clear();
      (Array.isArray(v) ? v : []).forEach(t => chronicSel.set(t, t));
      chronicRender(); chronicToggle();
    } else if (el.classList.contains('multi-check')) {
      const arr = Array.isArray(v) ? v : [];
      el.querySelectorAll('input').forEach(i => {
        i.checked = arr.some(a => a === i.value || (OTHER_RE.test(i.value) && OTHER_RE.test(String(a))));
      });
      // restore appended specify text from an Other entry containing ' - '
      const hit = arr.find(a => OTHER_RE.test(String(a)) && String(a).includes(' - '));
      if (hit) window._otherValues[k + 'Other'] = String(hit).split(' - ').slice(1).join(' - ');
      vmmcOtherCheck(el.querySelector('input:checked') || el.querySelector('input') || el);
    } else {
      // restore appended specify text for selects saved as "option - text"
      if (el.tagName === 'SELECT' && v && ![...el.options].some(o => o.value === v) && String(v).includes(' - ')) {
        const [opt, ...rest] = String(v).split(' - ');
        el.value = opt;
        window._otherValues[k + 'Other'] = rest.join(' - ');
        vmmcOtherCheck(el);
      } else { el.value = v ?? ''; }
    }
  });
  // Restore hidden data-k fields that only exist once created at runtime
  // (option-ineligibility flag, modal-only spec fields) so saved records reload them
  Object.keys(data).forEach(k => {
    if (data[k] == null || typeof data[k] === 'object') return;
    if (!document.querySelector(`#formSections [data-k="${k}"]`)) {
      const h = document.createElement('input');
      h.type = 'hidden'; h.dataset.k = k; h.value = data[k];
      document.getElementById('formSections').appendChild(h);
    }
  });
}
function resetForm() {
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  fillForm({});
  document.getElementById('editRecordId').value = '';
  document.getElementById('editBanner').textContent = '';
  document.getElementById('visitClientKey').value = '';
  document.getElementById('visitClientSearch').value = '';
  window._part1Saved = false;
  window._clientRegistered = false;
  window._editPart1 = false;
  setPrepTabsVisible(false);
  _vmmcLastFinal = '';
  vmmcAlgoUpdate();
  applySaveGate();
  showClientBanner(null);
  // defaults
  const d = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value) el.value = v; };
  d('vmmcRegistrationDate', today());
  d('vmmcVisitDate', today());
  d('vmmcEntryPoint', '');
}
function searchVisitClients() {
  const q = document.getElementById('visitClientSearch').value.trim().toLowerCase();
  const box = document.getElementById('visitClientResults');
  if (!q) { box.style.display = 'none'; return; }
  const hits = state.clients.filter(c =>
    [c.name, c.uic, c.upid, c.key, c.medisoftId, c.nida, c.phone].join(' ').toLowerCase().includes(q)
  ).slice(0, 15);
  box.innerHTML = hits.length
    ? hits.map(c => `<div class="vc-hit" style="padding:8px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;" onmousedown="pickVisitClient('${esc(c.key)}')">
        <b>${esc(c.name)}</b> <small style="color:#64748b;">UIC ${esc(c.uic || '-')} · ${esc(c.sex || '')} · ${esc(c.dob || '')} · Client #${esc(c.medisoftId || c.key)}</small>
      </div>`).join('')
    : '<div style="padding:10px;color:#94a3b8;font-size:12px;">No matching client - use "+ Register New Patient".</div>';
  box.style.display = 'block';
}
function showClientBanner(c) {
  const b = document.getElementById('clientBanner');
  if (!b) return;
  if (!c) { b.style.display = 'none'; return; }
  const name = c.name || '';
  const initials = name.split(' ').map(w => w[0] || '').join('').slice(0, 2).toUpperCase() || '-';
  document.getElementById('clientBannerInitials').textContent = initials;
  document.getElementById('clientBannerName').textContent = name;
  const meta = [`UIC ${c.uic || '-'}`, c.sex || '', c.dob ? `DOB ${c.dob}` : '', c.phone ? `📞 ${c.phone}` : '', c.medisoftId ? `File #${c.medisoftId}` : ''].filter(Boolean).join('  ·  ');
  document.getElementById('clientBannerMeta').textContent = meta;
  b.style.display = 'flex';
}
// Part 1 (General details) is only skipped when the client already has a saved
// record carrying Part-1 identity fields - otherwise it must be completed first.
function clientHasPart1(c) {
  return state.records.some(r => {
    const k = r.data?.vmmcUic || r.clientId || r.id;
    if (k !== c.key && k !== c.uic) return false;
    const d = r.data || {};
    return !!(d.vmmcClientName && d.vmmcUic);
  });
}
function pickVisitClient(key) {
  const c = state.clients.find(x => x.key === key || x.uic === key);
  document.getElementById('visitClientResults').style.display = 'none';
  if (!c) return;
  document.getElementById('visitClientKey').value = c.key;
  document.getElementById('visitClientSearch').value = `${c.name} - ${c.uic || c.key}`;
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  document.getElementById('editRecordId').value = ''; // picking a client = new visit, not editing
  window._part1Saved = false;
  window._editPart1 = false;
  window._clientRegistered = clientHasPart1(c); // has Part-1 details → hide Part 1; else complete it first
  showClientBanner(c);
  prefillClient();
  vmmcTabsGate();
  _latestLabsFor = ''; renderEligLabs(true);
}
function prefillClient() {
  const key = document.getElementById('visitClientKey').value;
  if (!key) return;
  const c = state.clients.find(x => x.key === key || x.uic === key);
  const rec = [...state.records].reverse().find(r => (r.data?.vmmcUic || r.clientId || r.id) === key || (c && (r.data?.vmmcUic === c.uic)));
  const d = rec?.data || {};
  // Registered-client data always wins for identity fields (UPID → UIC, address, DOB, sex)
  const base = {
    vmmcClientName: c?.name || d.vmmcClientName,
    vmmcUic: c?.upid || c?.uic || d.vmmcUic,
    vmmcSex: c?.sex || d.vmmcSex,
    vmmcDateOfBirth: c?.dob || d.vmmcDateOfBirth,
    vmmcPhonePrimary: c?.phone || d.vmmcPhonePrimary,
    vmmcResidenceProvince: c?.province || d.vmmcResidenceProvince,
    vmmcResidenceDistrict: c?.district || d.vmmcResidenceDistrict,
    vmmcResidenceSector: c?.sector || d.vmmcResidenceSector,
    vmmcResidenceCell: c?.cell || d.vmmcResidenceCell,
    vmmcResidenceVillage: c?.village || d.vmmcResidenceVillage,
    vmmcRegistrationDate: c?.registrationDate || d.vmmcRegistrationDate,
    vmmcRegistrationNumber: c?.medisoftId || c?.registrationNumber || d.vmmcRegistrationNumber,
  };
  fillForm({ ...d, ...base });
  // New visit → today's date; age auto-computed from the client's DOB
  const setV = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el) el.value = v; };
  const setIfEmpty = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value) el.value = v; };
  setV('vmmcVisitDate', today());
  setIfEmpty('vmmcEntryPoint', '1. ART services'); // default Code A
  const dobA = base.vmmcDateOfBirth;
  if (dobA) {
    const age = Math.max(0, Math.floor((Date.now() - Date.parse(dobA)) / 31557600000));
    setV('vmmcCurrentAge', age); setV('vmmcAge', age);
  }
  if (!document.querySelector('#formSections [data-k="vmmcRegistrationDate"]')?.value) setV('vmmcRegistrationDate', today());
  // Auto-populate previous HIV result/test date from the client's most recent session
  const lastHiv = [...state.records].reverse().find(r => {
    const k = r.data?.vmmcUic || r.clientId || r.id;
    return (k === key || (c && k === c.uic)) && r.data?.vmmcFinalResult;
  });
  if (lastHiv) {
    const setIfEmpty = (k, v) => { const el = document.querySelector(`#formSections [data-k="${k}"]`); if (el && !el.value && v) el.value = v; };
    setIfEmpty('vmmcLastTestResult', lastHiv.data.vmmcFinalResult);
    setIfEmpty('vmmcLastTestDate', lastHiv.data.vmmcVisitDate || lastHiv.recordDate);
    if (!document.querySelector('#formSections [data-k="vmmcEverTested"]')?.value) setIfEmpty('vmmcEverTested', '1. Yes');
    const w1 = document.getElementById('lastTestDateWrap'), w2 = document.getElementById('lastTestResWrap');
    if (w1) w1.style.display = ''; if (w2) w2.style.display = '';
  }
  vmmcAutoCalc();
  applySexRules();
  vmmcRestoreRules();

  // New session → retest fields don't carry over
  ['vmmcNextVisitDate'].forEach(k => {
    const e = document.querySelector(`#formSections [data-k="${k}"]`);
    if (e) { e.value = ''; delete e.dataset.suggested; }
  });
  if (labState.loaded) refreshLabOrders();
  document.getElementById('editBanner').textContent = `Existing client - identity preloaded (UIC: ${base.vmmcUic || '-'})`;
}
/* ─────────────── Auto-save - debounced record save while a visit form is open ─────────────── */
let _autoSaveTimer = null, _saving = false, _autoSaveAgain = false;
let _autoSaveHide = null;
function autoSaveMark(txt, color) {
  const el = document.getElementById('autosaveStatus');
  if (el) { el.textContent = txt || ''; if (color) el.style.color = color; }
  const pill = document.getElementById('autosavePill');
  if (pill) {
    clearTimeout(_autoSaveHide);
    pill.textContent = txt || '';
    pill.style.display = txt ? 'block' : 'none';
    pill.style.background = color === '#be123c' ? '#be123c' : '#0f172a';
    if (txt && /^✓/.test(txt)) { _autoSaveHide = setTimeout(() => { pill.style.display = 'none'; }, 3000); }
  }
}
function formAnchored() {
  return !!(document.getElementById('editRecordId').value || document.getElementById('visitClientKey').value);
}
function scheduleAutoSave() {
  if (!formAnchored()) return;
  clearTimeout(_autoSaveTimer);
  autoSaveMark('Unsaved changes…');
  _autoSaveTimer = setTimeout(autoSaveRecord, 2500);
}
async function autoSaveRecord() {
  if (!formAnchored()) return;
  const blocked = saveBlockReason();
  if (blocked) { autoSaveMark(blocked.replace(/^⛔\s*/, 'Auto-save paused - '), '#be123c'); return; }
  if (_saving) { _autoSaveAgain = true; return; }
  _saving = true;
  autoSaveMark('Saving…', '#b45309');
  const data = collectForm();
  try {
    const j = await api('records', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: document.getElementById('editRecordId').value, recordDate: data.vmmcVisitDate || today(), data })
    });
    document.getElementById('editRecordId').value = j.id;
    window._part1Saved = true;
    vmmcTabsGate();
    autoSaveMark('✓ Auto-saved ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }), '#15803d');
    const r = state.records.find(x => x.id === j.id);
    if (r) { r.data = data; r.recordDate = data.vmmcVisitDate || today(); }
  } catch (e) {
    autoSaveMark('Auto-save failed: ' + e.message, '#be123c');
  } finally {
    _saving = false;
    if (_autoSaveAgain) { _autoSaveAgain = false; scheduleAutoSave(); }
  }
}

async function saveRecord() {
  clearTimeout(_autoSaveTimer);
  const blocked = saveBlockReason();
  if (blocked) { toast(blocked.replace(/^⛔\s*/, ''), true); return; }
  const data = collectForm();
  _saving = true;
  try {
    const j = await api('records', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: document.getElementById('editRecordId').value, recordDate: data.vmmcVisitDate || today(), data })
    });
    window._part1Saved = true;
    window._clientRegistered = true; // record now carries Part-1 details → hide Part 1
    window._editPart1 = false;
    document.getElementById('editRecordId').value = j.id;
    vmmcTabsGate();
    autoSaveMark('');
    toast('Record saved / Enregistré: ' + j.id);
    if (j.hie) {
      toast(j.hie.synced ? '☁ HIV test result synced to Rwanda HIE' : '☁ HIE sync: ' + (j.hie.reason || 'queued for upload'), !j.hie.synced);
    }
    if (window._serveTicket) {
      api('worklist/serve', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ticketId: window._serveTicket }) }).catch(() => {});
      window._serveTicket = null;
    }
    await loadRecords(); await loadClients();
  } catch (e) { toast('Save failed: ' + e.message, true); }
  finally { _saving = false; }
}
function editRecord(id) {
  const r = state.records.find(x => x.id === id);
  if (!r) return;
  clearTimeout(_autoSaveTimer); autoSaveMark('');
  document.querySelector('[data-page="visit"]').click();
  fillForm(r.data || {});
  document.getElementById('editRecordId').value = r.id;
  window._clientRegistered = !!(r.data?.vmmcClientName && r.data?.vmmcUic); // record has Part-1 details → skip Part 1
  window._editPart1 = false;
  vmmcTabsGate(); vmmcRestoreRules();
  document.getElementById('editBanner').textContent = `Editing ${r.id}`;
}
async function deleteRecord(id) {
  if (!confirm('Delete record ' + id + ' ?')) return;
  try { await api('records/delete', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) }); toast('Deleted'); await loadRecords(); renderRegister(); }
  catch (e) { toast(e.message, true); }
}
/* ─────────────── Client history - all of the client's visits in this service ─────────────── */
function clientHistoryRecords() {
  const key = document.getElementById('visitClientKey')?.value || '';
  if (!key) return [];
  const c = state.clients.find(x => x.key === key || x.uic === key);
  return state.records
    .filter(r => {
      const d = r.data || {};
      const rid = d.vmmcClientKey || d.vmmcUic || r.clientId || '';
      return rid === key || rid === c?.uic || rid === c?.key;
    })
    .sort((a, b) => (b.recordDate || '').localeCompare(a.recordDate || ''));
}
const HISTORY_COLS = [['Visit type','vmmcVisitType'],['Method','vmmcMethod'],['HIV result','vmmcFinalResult'],['Outcome','vmmcClientOutcome'],['Next RV','vmmcNextVisitDate']];
async function openClientHistory() {
  const key = document.getElementById('visitClientKey')?.value || '';
  const c = state.clients.find(x => x.key === key || x.uic === key);
  if (!c) { toast('Pick a client first.', true); return; }
  document.getElementById('historyModal').style.display = 'flex';
  document.getElementById('historyClientInfo').innerHTML =
    `${esc(c.name)}  ·  <span style="color:#64748b;">UIC ${esc(c.uic || '-')} · ${esc(c.sex || '')} · DOB ${esc(c.dob || '-')} · File #${esc(c.medisoftId || c.key)}</span>`;
  const inner = document.getElementById('historyInner');
  inner.innerHTML = '<div class="empty-state">Loading history…</div>';
  try { await loadRecords(); } catch (e) {}
  const list = clientHistoryRecords();
  if (!list.length) { inner.innerHTML = '<div class="empty-state">No previous visits for this client in the VMMC service.</div>'; return; }
  const cell = v => esc(v == null || v === '' ? '—' : (Array.isArray(v) ? v.join('; ') : v));
  inner.innerHTML = `<table class="data-table"><thead><tr><th>#</th><th>Visit date</th>${HISTORY_COLS.map(x => `<th>${x[0]}</th>`).join('')}<th></th></tr></thead><tbody>` +
    list.map((r, i) => {
      const d = r.data || {};
      return `<tr>
        <td class="muted">${i + 1}</td>
        <td><b>${cell(r.recordDate || d.vmmcVisitDate)}</b></td>
        ${HISTORY_COLS.map(x => `<td>${cell(d[x[1]])}</td>`).join('')}
        <td><button class="btn btn-secondary" style="font-size:10px;padding:3px 8px;" onclick="document.getElementById('historyModal').style.display='none';editRecord('${esc(r.id)}')">Open</button></td>
      </tr>`;
    }).join('') + '</tbody></table>';
}

/* ─────────────── Register ─────────────── */
function filteredRegRecords() {
  const from = document.getElementById('regFrom').value;
  const to = document.getElementById('regTo').value;
  const q = (document.getElementById('regSearch').value || '').toLowerCase();
  return state.records.filter(r => {
    const d = r.recordDate || r.data?.vmmcVisitDate || '';
    if (from && d < from) return false;
    if (to && d > to) return false;
    if (q) {
      const s = `${r.clientName} ${r.patientName} ${r.clientId} ${r.data?.vmmcUic} ${r.data?.vmmcClientKey} ${r.data?.vmmcClientName}`.toLowerCase();
      if (!s.includes(q)) return false;
    }
    return true;
  });
}
function renderRegister() {
  const list = filteredRegRecords();
  const t = document.getElementById('registerTable');
  const cols = [['No.', null], ['Actions', null], ...REG_COLS];
  t.innerHTML = '<thead><tr>' + cols.map(c => `<th>${esc(c[0])}</th>`).join('') + '</tr></thead><tbody>' +
    (list.length ? list.map((r, i) => '<tr>' +
      `<td>${i + 1}</td>` +
      `<td><button class="btn btn-secondary" onclick="editRecord('${esc(r.id)}')">Edit</button> <button class="btn btn-danger" onclick="deleteRecord('${esc(r.id)}')">Del</button></td>` +
      REG_COLS.map(([, fn]) => `<td>${esc(fn(r) ?? '')}</td>`).join('') + '</tr>').join('')
      : `<tr><td colspan="${cols.length}" class="empty-state">No records found.</td></tr>`) + '</tbody>';
}

/* ─────────────── Appointments ─────────────── */
const EXIT_OUTCOME_RE = /stop|lost|died|transfer|refus|seroconv|hiv clinic/i;
const isExitedClient = c => !!c && EXIT_OUTCOME_RE.test(c.outcome || '');
async function renderAppointments() {
  if (!state.clients.length) { try { await loadClients(); } catch (e) {} }
  const rows = [];
  state.records.forEach(r => {
    const d = r.data || {};
    const rv = d.nextAppointmentDate;
    if (!rv) return;
    const uic = d.vmmcUic || r.clientId;
    const c = apptClient(uic);
    rows.push({ rv, name: d.vmmcClientName || r.clientName || r.patientName, uic,
      phone: c?.phone || '', exited: isExitedClient(c),
      vd: d.vmmcVisitDate || '', mn: d.vmmcMethod || '', outcome: d.vmmcClientOutcome || c?.outcome || '' });
  });
  rows.sort((a, b) => a.rv.localeCompare(b.rv));
  const t = document.getElementById('apptTable');
  t.innerHTML = '<thead><tr><th>#</th><th>Next RV</th><th>Client</th><th>Phone</th><th>UIC</th><th>Visit Date</th><th>Method</th><th>Outcome</th><th>Actions</th></tr></thead><tbody>' +
    (rows.length ? rows.map((x, i) => `<tr><td>${i + 1}</td><td><b>${esc(x.rv)}</b>${x.rv < today() ? ' <span class="outcome-chip off">overdue</span>' : ''}</td><td>${esc(x.name)}</td><td>${esc(x.phone)}</td><td>${esc(x.uic)}</td><td>${esc(x.vd)}</td><td>${esc(x.mn)}</td><td>${esc(x.outcome)}</td>
      <td>${x.exited
        ? `<button class="btn" style="font-size:11px;padding:3px 9px;background:#059669;color:#fff;" onclick="apptResume('${esc(x.uic)}')">Resume</button>`
        : `<button class="btn btn-primary" style="font-size:11px;padding:3px 9px;" onclick="apptFollowUp('${esc(x.uic)}')">Follow up</button>
       <button class="btn btn-danger" style="font-size:11px;padding:3px 9px;" onclick="apptExit('${esc(x.uic)}')">Exit</button>`}</td></tr>`).join('')
      : '<tr><td colspan="9" class="empty-state">No appointments scheduled.</td></tr>') + '</tbody>';
}
async function apptResume(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the VMMC registry.', true); return; }
  if (!confirm(`Resume ${c.name} into the VMMC program?`)) return;
  try {
    await api('resume-client', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientKey: c.key, uic: c.uic, name: c.name, reason: 'Resumed from the Appointments list' }) });
    await Promise.all([loadClients(), loadRecords()]);
  } catch (e) { toast(e.message, true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  editPart1(); // force-open Part 1 - General details (hidden for registered clients)
  toast(`${c.name} resumed into VMMC - complete General details`);
}
function apptClient(uic) {
  return state.clients.find(x => x.uic === uic || x.key === uic || String(x.medisoftId) === String(uic))
    || state.clients.find(x => String(x.uic).includes(String(uic)) || String(x.key).includes(String(uic)));
}
async function apptFollowUp(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the VMMC registry.', true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  const vt = document.querySelector('#formSections [data-k="vmmcVisitType"]');
  if (vt) { vt.value = '3. Post-op review (day 2)'; vmmcFieldCheck(vt); }
  toast(`Follow-up visit started for ${c.name}`);
}
async function apptExit(uic) {
  if (!state.clients.length) await loadClients();
  const c = apptClient(uic);
  if (!c) { toast('Client not found in the VMMC registry.', true); return; }
  resetForm(); showPage('visit'); pickVisitClient(c.key);
  openExitModal();
}

/* ─────────────── Reports ─────────────── */
/* ─────────────── Lab Report (all VMMC lab orders - like the Laboratory service) ─────────────── */
let labRepRows = [], labPanels = null, labSelKey = null;
async function loadLabReport() {
  const from = document.getElementById('labFrom')?.value || today().slice(0, 8) + '01';
  const to = document.getElementById('labTo')?.value || today();
  try {
    if (!labPanels) { try { const p = await api('lab-panels'); labPanels = p.panels || {}; } catch (e) { labPanels = {}; } }
    const j = await api(`lab-report&from=${from}&to=${to}`);
    labRepRows = j.rows || [];
    renderLabView();
  } catch (e) { toast(e.message, true); }
}
/* Lab workflow - mirror of the Medisoft laboratory service queue */
const LAB_VSTATUS = { pending: ['Pending', '#fef3c7', '#92400e'], progress: ['In progress', '#dbeafe', '#1d4ed8'], completed: ['Completed', '#d1fae5', '#065f46'], rejected: ['Rejected', '#fee2e2', '#be123c'] };
const LAB_REASONS = { no_sample: 'No sample or insufficient sample', no_reagents: 'No reagents', no_payment: 'Payment not made', other: 'Other' };
function labVLabel(s) { const [t, bg, c] = LAB_VSTATUS[s] || LAB_VSTATUS.pending; return `<span class="chip" style="background:${bg};color:${c};">${t}</span>`; }
function labVisitDerive(g) {
  if (g.rows.every(r => r.discharge === 2)) return 'completed';
  const open = g.rows.filter(r => r.status !== 'Rejected');
  if (open.length && open.every(r => r.examStatus === 'rejected')) return 'rejected';
  // auto-complete: every non-rejected exam has a result (pos/neg or comment-only)
  if (open.length && open.every(r => r.status === 'Resulted')) return 'completed';
  const vs = g.visitStatus || g.rows[0]?.visitStatus;
  if (vs === 'progress' || vs === 'completed' || g.rows.some(r => r.status === 'Resulted')) return 'progress';
  return 'pending';
}
let labCurView = 'results';
function labView(v) { labCurView = v; renderLabView(); }
function renderLabView() {
  document.querySelectorAll('[data-labview]').forEach(b => {
    const on = b.dataset.labview === labCurView;
    b.classList.toggle('btn-primary', on); b.classList.toggle('btn-secondary', !on);
  });
  const host = document.getElementById('labBody');
  if (!host) return;
  if (labCurView === 'results') {
    host.innerHTML = `<div style="display:grid;grid-template-columns:300px 1fr;gap:14px;align-items:start;">
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        <div style="padding:10px 12px;border-bottom:1px solid #e2e8f0;background:#f8fafc;">
          <input id="labSearch" placeholder="Name, file or service…" oninput="renderLabQueue()" style="width:100%;padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;"/></div>
        <div id="labQueue" style="max-height:560px;overflow:auto;"></div></div>
      <div id="labWork" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;min-height:300px;padding:18px;">
        <div style="text-align:center;padding:40px 10px;color:#94a3b8;"><div style="font-size:34px;">🧪</div>
          <h4 style="margin:8px 0 4px;color:#475569;">No patient selected</h4>
          <p style="font-size:12.5px;">Open a patient from the queue to see requested exams and enter results.</p></div></div></div>`;
    renderLabQueue();
    if (labSelKey) { const [c, d] = labSelKey.split('|'); labOpenVisit(c, d); }
    return;
  }
  if (labCurView === 'dashboard') { host.innerHTML = labDashHtml(); labDashCharts(); return; }
  if (labCurView === 'listing') { host.innerHTML = labTableHtml(labRepRows); return; }
  if (labCurView === 'resultsrpt') { host.innerHTML = labResultsRptHtml(); return; }
  if (labCurView === 'register') { host.innerHTML = labRegisterHtml(); return; }
  if (labCurView === 'byexam') { host.innerHTML = labByExamHtml(); return; }
  if (labCurView === 'exams') { host.innerHTML = '<div class="empty-state">Loading…</div>'; labExamsView(); return; }
}
function labGroups() {
  const groups = {};
  labRepRows.forEach(r => { const k = r.clientId + '|' + r.date; (groups[k] = groups[k] || { ...r, rows: [] }).rows.push(r); });
  return groups;
}
function labTableHtml(rows) {
  const badge = r => r.status === 'Rejected' ? `<span class="chip off">Rejected</span>`
    : r.status === 'Resulted' ? (r.result === 'Positive' ? `<span class="chip off">Positive</span>` : `<span class="chip">Resulted</span>`)
    : r.done ? `<span class="chip">Done</span>` : `<span class="chip" style="background:#fef3c7;color:#92400e;">Pending</span>`;
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>File</th><th>Sex</th><th>Exam</th><th>Qty</th><th>Price</th><th>Status</th><th>Result</th><th>By / time</th></tr></thead><tbody>` +
    (rows.length ? rows.map(r => `<tr><td>${esc(r.date)}</td><td>${esc((r.time || '').slice(11, 16))}</td>
      <td><b>${esc(r.patient)}</b></td><td>${esc(r.clientId)}</td><td>${esc(r.sex)}</td>
      <td>${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</td><td>${r.qty}</td><td>${r.price}</td><td>${badge(r)}</td>
      <td>${esc(r.result || '-')}${r.resultComment ? ` <small style="color:#64748b;">(${esc(r.resultComment)})</small>` : ''}</td>
      <td><small>${esc(r.resultBy || '')}${r.resultTime ? ' · ' + esc(r.resultTime) : ''}</small></td></tr>`).join('')
    : '<tr><td colspan="11" class="empty-state">No lab orders in this period.</td></tr>') + '</tbody></table></div>';
}
let labCharts = [];
function labDashHtml() {
  const s = { orders: labRepRows.length, pending: 0, resulted: 0, rejected: 0, positive: 0, negative: 0, indeterminate: 0, clients: new Set(labRepRows.map(r => r.clientId)).size };
  labRepRows.forEach(r => {
    if (r.status === 'Resulted') { s.resulted++; if (r.result === 'Positive') s.positive++; else if (r.result === 'Negative') s.negative++; else s.indeterminate++; }
    else if (r.status === 'Rejected') { s.rejected++; } else { s.pending++; }
  });
  const cards = [['Orders', s.orders], ['Pending', s.pending], ['Resulted', s.resulted], ['Rejected', s.rejected], ['Positive', s.positive], ['Clients', s.clients]];
  return `<div class="stat-grid">${cards.map(([l, v]) => `<div class="stat-card"><div class="stat-num">${v}</div><div class="stat-lbl">${l}</div></div>`).join('')}</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px;margin-top:14px;">
      <div class="form-section" style="margin:0;"><h3 style="font-size:13px;">Orders by status</h3><canvas id="labChStatus" height="220"></canvas></div>
      <div class="form-section" style="margin:0;"><h3 style="font-size:13px;">Result split</h3><canvas id="labChResult" height="220"></canvas></div>
      <div class="form-section" style="margin:0;grid-column:1/-1;"><h3 style="font-size:13px;">Top exams ordered</h3><canvas id="labChTop" height="90"></canvas></div>
      <div class="form-section" style="margin:0;grid-column:1/-1;"><h3 style="font-size:13px;">Daily trend</h3><canvas id="labChTrend" height="80"></canvas></div>
    </div>`;
}
function labDashCharts() {
  labCharts.forEach(c => c.destroy()); labCharts = [];
  const mk = (id, cfg) => { const el = document.getElementById(id); if (el && window.Chart) labCharts.push(new Chart(el, cfg)); };
  const status = { Pending: 0, Resulted: 0, Rejected: 0, Done: 0 };
  const results = { Positive: 0, Negative: 0, Indeterminate: 0 };
  const byExam = {}; const byDay = {};
  labRepRows.forEach(r => {
    status[r.status === 'Rejected' ? 'Rejected' : r.status === 'Resulted' ? 'Resulted' : r.done ? 'Done' : 'Pending']++;
    if (r.result) results[r.result] = (results[r.result] || 0) + 1;
    byExam[r.exam] = (byExam[r.exam] || 0) + 1;
    byDay[r.date] = (byDay[r.date] || 0) + 1;
  });
  mk('labChStatus', { type: 'doughnut', data: { labels: Object.keys(status), datasets: [{ data: Object.values(status),
    backgroundColor: ['#f59e0b', '#10b981', '#ef4444', '#6366f1'], borderWidth: 2 }] },
    options: { plugins: { legend: { position: 'right' } }, cutout: '58%' } });
  mk('labChResult', { type: 'bar', data: { labels: Object.keys(results), datasets: [{ data: Object.values(results),
    backgroundColor: ['#ef4444', '#10b981', '#f59e0b'], borderRadius: 6 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
  const top = Object.entries(byExam).sort((a, b) => b[1] - a[1]).slice(0, 10);
  mk('labChTop', { type: 'bar', data: { labels: top.map(t => t[0].length > 22 ? t[0].slice(0, 22) + '…' : t[0]), datasets: [{ data: top.map(t => t[1]),
    backgroundColor: '#3b82f6', borderColor: '#1d4ed8', borderWidth: 1, borderRadius: 4, barPercentage: .9, categoryPercentage: .95 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { maxRotation: 45, minRotation: 30, autoSkip: false } } } } });
  const days = Object.keys(byDay).sort();
  mk('labChTrend', { type: 'line', data: { labels: days, datasets: [{ data: days.map(d => byDay[d]), label: 'Orders',
    borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.12)', fill: true, tension: .3, pointRadius: 3 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
}
/* Results report - per exam: Positive | Negative | Others | Total | Positivity% (lab manage_test_report.php) */
function labResultsRptHtml() {
  const per = {};
  labRepRows.forEach(r => {
    if (!r.result && !r.resultComment) return;
    const e = per[r.exam] = per[r.exam] || { pos: 0, neg: 0, oth: 0 };
    if (r.result === 'Positive') e.pos++;
    else if (r.result === 'Negative') e.neg++;
    else e.oth++;
  });
  const rows = Object.entries(per).sort((a, b) => (b[1].pos + b[1].neg + b[1].oth) - (a[1].pos + a[1].neg + a[1].oth));
  let tp = 0, tn = 0, to = 0;
  const body = rows.map(([e, s], i) => {
    const tot = s.pos + s.neg + s.oth; tp += s.pos; tn += s.neg; to += s.oth;
    const posPct = (s.pos + s.neg) ? Math.round(s.pos / (s.pos + s.neg) * 100) + '%' : '-';
    return `<tr><td class="muted">${i + 1}</td><td><b>${esc(e)}</b></td>
      <td style="text-align:right;color:#be123c;font-weight:700;">${s.pos || '·'}</td>
      <td style="text-align:right;color:#065f46;">${s.neg || '·'}</td>
      <td style="text-align:right;color:#b45309;">${s.oth || '·'}</td>
      <td style="text-align:right;"><b>${tot}</b></td><td style="text-align:right;">${posPct}</td></tr>`;
  }).join('');
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Lab exam</th><th style="text-align:right;">Positive</th><th style="text-align:right;">Negative</th><th style="text-align:right;">Others</th><th style="text-align:right;">Total</th><th style="text-align:right;">Positivity</th></tr></thead>
    <tbody>${body || '<tr><td colspan="7" class="empty-state">No results in this period.</td></tr>'}</tbody>
    ${body ? `<tfoot><tr style="font-weight:800;background:#f8fafc;"><td colspan="2">Total</td><td style="text-align:right;">${tp}</td><td style="text-align:right;">${tn}</td><td style="text-align:right;">${to}</td><td style="text-align:right;">${tp + tn + to}</td><td style="text-align:right;">${tp + tn ? Math.round(tp / (tp + tn) * 100) + '%' : '-'}</td></tr></tfoot>` : ''}</table></div>
    <div style="font-size:11px;color:#94a3b8;margin-top:6px;">Positivity = positive ÷ (positive + negative).</div>`;
}
/* Register report - printable register: one row per patient visit, exam columns (lab register.php) */
function labRegisterHtml() {
  const groups = labGroups();
  const exams = [...new Set(labRepRows.map(r => r.exam))];
  const rows = Object.values(groups).sort((a, b) => a.date < b.date ? -1 : 1).map((g, i) => {
    const res = {}; g.rows.forEach(r => { res[r.exam] = r.result || (r.resultComment ? r.resultComment : (r.status === 'Rejected' ? 'Rejected' : '-')); });
    const tech = [...new Set(g.rows.map(r => r.resultBy).filter(Boolean))].join(', ');
    const age = g.dob ? Math.max(0, Math.floor((Date.parse(g.date) - Date.parse(g.dob)) / 31557600000)) : '';
    return `<tr><td class="muted">${i + 1}</td><td>${esc(g.date)}</td>
      <td><div style="font-weight:700;">${esc(g.patient)}</div><div style="font-size:11px;color:#64748b;">#${esc(g.clientId)}</div></td>
      <td>${esc(String(age))}</td><td>${esc(g.sex || '')}</td><td>${esc(g.insurance || '-')}</td>
      <td>${esc([g.sector, g.cell].filter(Boolean).join(' / ') || '-')}</td>
      ${exams.map(e => `<td style="font-size:12px;${res[e] === 'Positive' ? 'color:#be123c;font-weight:700;' : ''}">${res[e] ? esc(res[e]) : ''}</td>`).join('')}
      <td style="font-size:11px;">${esc(tech)}</td></tr>`;
  }).join('');
  return `<div class="toolbar" style="margin-bottom:8px;"><button class="btn btn-secondary" onclick="window.print()">🖨️ Print register</button></div>
    <div class="table-wrap" style="overflow-x:auto;"><table class="data-table"><thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Age</th><th>Sex</th><th>Insurance</th><th>Sector / cell</th>${exams.map(e => `<th style="max-width:110px;white-space:normal;line-height:1.2;">${esc(e)}</th>`).join('')}<th>Lab tech</th></tr></thead>
    <tbody>${rows || '<tr><td colspan="20" class="empty-state">No lab visits in this period.</td></tr>'}</tbody></table></div>`;
}
/* Report by exam - pick ONE examination → line listing of patients (lab manage_other_report.php) */
let labByExamSel = '';
function labByExamHtml() {
  const exams = [...new Set(labRepRows.map(r => r.exam))].sort();
  if (!labByExamSel && exams.length) labByExamSel = exams[0];
  const rows = labRepRows.filter(r => !labByExamSel || r.exam === labByExamSel);
  const body = rows.map((r, i) => {
    const age = r.dob ? Math.max(0, Math.floor((Date.parse(r.date) - Date.parse(r.dob)) / 31557600000)) : '';
    return `<tr><td class="muted">${i + 1}</td><td>${esc(r.date)}</td><td>${esc((r.time || '').slice(11, 16))}</td>
      <td><b>${esc(r.patient)}</b></td><td>${esc(r.clientId)}</td><td>${esc(String(age))}</td><td>${esc(r.sex || '')}</td>
      <td>${esc(r.insurance || '-')}</td><td style="${r.result === 'Positive' ? 'color:#be123c;font-weight:700;' : ''}">${esc(r.result || (r.resultComment || '-'))}</td>
      <td><small>${esc(r.resultBy || '')}</small></td></tr>`;
  }).join('');
  return `<div class="toolbar" style="margin-bottom:8px;">
      <select id="labByExamSel" onchange="labByExamSel=this.value;renderLabView()" style="padding:7px 10px;border:1px solid #cbd5e1;border-radius:8px;min-width:260px;">
        ${exams.map(e => `<option${e === labByExamSel ? ' selected' : ''}>${esc(e)}</option>`).join('') || '<option value="">- no exams -</option>'}</select>
      <b style="font-size:13px;margin-left:8px;">${esc(labByExamSel || '-')}</b>
      <span style="font-size:12px;color:#64748b;">${rows.length} patient${rows.length === 1 ? '' : 's'}</span></div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Date</th><th>Time</th><th>Patient</th><th>File</th><th>Age</th><th>Sex</th><th>Insurance</th><th>Result</th><th>Lab tech</th></tr></thead>
    <tbody>${body || '<tr><td colspan="10" class="empty-state">No orders for this exam in the period.</td></tr>'}</tbody></table></div>`;
}
let labExamsData = null, labExamsMode = 'exam';
function labPreset(key) {
  const d = new Date(), f = x => x.toISOString().slice(0, 10);
  const mon = new Date(d.getFullYear(), d.getMonth(), 1);
  const dow = (d.getDay() + 6) % 7; // Mon=0
  const ranges = {
    today: [d, d],
    week: [new Date(d.getFullYear(), d.getMonth(), d.getDate() - dow), d],
    month: [mon, d],
    lastmonth: [new Date(d.getFullYear(), d.getMonth() - 1, 1), new Date(d.getFullYear(), d.getMonth(), 0)],
    quarter: [new Date(d.getFullYear(), Math.floor(d.getMonth() / 3) * 3, 1), d],
  };
  const [a, b] = ranges[key] || [d, d];
  document.getElementById('labFrom').value = f(a); document.getElementById('labTo').value = f(b);
  loadLabReport();
}
async function labExamsView() {
  const from = document.getElementById('labFrom')?.value || today().slice(0, 8) + '01';
  const to = document.getElementById('labTo')?.value || today();
  try {
    const j = await api(`lab-exams&from=${from}&to=${to}`);
    labExamsData = j;
    labExamsRender();
  } catch (e) { toast(e.message, true); }
}
function labExamsRender() {
  const j = labExamsData;
  if (!j) return;
  const fmt = n => Number(n || 0).toLocaleString();
  const ins = Object.keys(j.insurances || {});
  const S = j.summary || {};
  const period = j.from === j.to ? j.from : j.from + ' → ' + j.to;
  const maxQty = Math.max(1, ...Object.values(j.exams || {}).map(e => e.qty));
  // View 1: exam × insurance pivot
  const examRows = Object.entries(j.exams || {}).map(([id, e], i) => `<tr>
    <td class="muted">${i + 1}</td>
    <td><span style="display:inline-block;height:6px;border-radius:3px;background:#2563eb;width:${Math.max(4, Math.round(e.qty / maxQty * 60))}px;margin-right:6px;"></span><b>${esc(e.name)}</b></td>
    ${ins.map(n => `<td style="text-align:right;${j.cells?.[id]?.[n] ? '' : 'color:#cbd5e1;'}">${j.cells?.[id]?.[n] ? fmt(j.cells[id][n]) : '·'}</td>`).join('')}
    <td style="text-align:right;"><b>${fmt(e.qty)}</b></td><td style="text-align:right;">${fmt(e.amount)}</td></tr>`).join('');
  const examTable = `<table class="data-table"><thead><tr><th>#</th><th>Examination</th>${ins.map(n => `<th style="text-align:right;max-width:96px;white-space:normal;">${esc(n)}</th>`).join('')}<th style="text-align:right;">Total</th><th style="text-align:right;">Amount (RWF)</th></tr></thead>
    <tbody>${examRows || `<tr><td colspan="${4 + ins.length}" class="empty-state">No lab orders in this period.</td></tr>`}</tbody>
    ${examRows ? `<tfoot><tr style="font-weight:800;background:#f8fafc;"><td colspan="2">Total</td>${ins.map(n => `<td style="text-align:right;">${fmt(j.insurances[n].qty)}</td>`).join('')}<td style="text-align:right;">${fmt(S.qty)}</td><td style="text-align:right;">${fmt(S.amount)}</td></tr></tfoot>` : ''}</table>`;
  // View 2: by insurance
  const totQ = S.qty || 1;
  const insRows = Object.entries(j.insurances || {}).map(([n, v], i) => `<tr>
    <td class="muted">${i + 1}</td><td><b>${esc(n)}</b></td>
    <td style="text-align:right;">${v.patients}</td><td style="text-align:right;">${fmt(v.qty)}</td>
    <td style="text-align:right;">${Math.round(v.qty / totQ * 100)}%</td><td style="text-align:right;">${fmt(v.amount)}</td>
    <td style="text-align:right;">${v.patients ? fmt(Math.round(v.amount / v.patients)) : '·'}</td></tr>`).join('');
  const insTable = `<table class="data-table"><thead><tr><th>#</th><th>Insurance</th><th style="text-align:right;">Patients</th><th style="text-align:right;">Exams</th><th style="text-align:right;">Share</th><th style="text-align:right;">Amount (RWF)</th><th style="text-align:right;">Avg / patient</th></tr></thead>
    <tbody>${insRows || '<tr><td colspan="7" class="empty-state">No lab orders in this period.</td></tr>'}</tbody></table>`;
  document.getElementById('labBody').innerHTML = `
    <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
      <b style="font-size:12.5px;">${period}</b><span style="color:#cbd5e1;">|</span>
      <span style="font-size:12px;"><b>${fmt(S.qty)}</b> exams</span>
      <span style="font-size:12px;"><b>${S.patients}</b> patients</span>
      <span style="font-size:12px;"><b>${S.exams}</b> exam types</span>
      <span style="font-size:12px;"><b>${S.insurances}</b> insurances</span><span style="color:#cbd5e1;">|</span>
      <span style="font-size:12px;">Amount <b>${fmt(S.amount)} RWF</b></span>
      <span style="margin-left:auto;display:flex;gap:5px;flex-wrap:wrap;">
        ${[['today', 'Today'], ['week', 'This week'], ['month', 'This month'], ['lastmonth', 'Last month'], ['quarter', 'This quarter']]
          .map(([k, l]) => `<button class="btn btn-secondary" style="font-size:11px;padding:4px 9px;" onclick="labPreset('${k}')">${l}</button>`).join('')}
        <span style="display:inline-flex;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;">
          <button style="font-size:11px;padding:4px 10px;border:0;cursor:pointer;${labExamsMode === 'exam' ? 'background:#2563eb;color:#fff;' : 'background:#fff;'}" onclick="labExamsMode='exam';labExamsRender()">By exam × insurance</button>
          <button style="font-size:11px;padding:4px 10px;border:0;cursor:pointer;${labExamsMode === 'insurance' ? 'background:#2563eb;color:#fff;' : 'background:#fff;'}" onclick="labExamsMode='insurance';labExamsRender()">By insurance</button>
        </span>
      </span></div>
    ${labExamsMode === 'exam' ? examTable : insTable}`;
}
function renderLabQueue() {
  const q = (document.getElementById('labSearch')?.value || '').toLowerCase();
  const groups = {};
  labRepRows.filter(r => !q || [r.patient, r.exam, r.clientId, r.result].join(' ').toLowerCase().includes(q))
    .forEach(r => { const k = r.clientId + '|' + r.date; (groups[k] = groups[k] || { ...r, rows: [] }).rows.push(r); });
  const order = { pending: 0, progress: 1, rejected: 2, completed: 3 };
  const keys = Object.keys(groups).sort((a, b) => (order[labVisitDerive(groups[a])] ?? 0) - (order[labVisitDerive(groups[b])] ?? 0));
  document.getElementById('labQueue').innerHTML = keys.length ? keys.map(k => {
    const g = groups[k];
    const v = labVisitDerive(g);
    const resulted = g.rows.filter(r => r.status === 'Resulted').length;
    return `<div onclick="labOpenVisit('${g.clientId}','${g.date}')" style="padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;${labSelKey === k ? 'background:#eff6ff;border-left:3px solid #2563eb;' : ''}">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
        <div style="min-width:0;"><b style="font-size:13px;">${esc(g.patient)}</b>
          <div style="font-size:11px;color:#64748b;">${esc(g.clientId)} · ${esc(g.date)} · ${g.rows.length} exam${g.rows.length > 1 ? 's' : ''}${resulted ? ' · ' + resulted + ' done' : ''}</div></div>
        ${labVLabel(v)}</div></div>`;
  }).join('') : '<div class="empty-state" style="padding:24px;color:#94a3b8;">No lab orders in this period.</div>';
}
/* Workbench - same flow as laboratory.php: receive → enter results per test → complete */
function labOpenVisit(clientId, date) {
  labSelKey = clientId + '|' + date;
  const g = { rows: labRepRows.filter(r => String(r.clientId) === String(clientId) && r.date === date) };
  if (!g.rows.length) return;
  const v = labVisitDerive(g);
  const p = g.rows[0];
  const received = v !== 'pending';
  const statusText = { pending: 'Ordered - not yet received in the lab', progress: 'Received - enter results below', completed: 'Visit completed', rejected: 'All examinations rejected' }[v];
  let body;
  if (!received) {
    // reception panel: list of tests + receive action
    body = `<div style="font-size:10px;font-weight:900;text-transform:uppercase;color:#64748b;margin-bottom:8px;">Requested examinations</div>
      <div style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">${g.rows.map((r, i) => `
        <div style="display:flex;justify-content:space-between;align-items:center;padding:9px 12px;${i ? 'border-top:1px solid #f1f5f9;' : ''}">
          <span style="font-size:13px;">${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</span><span style="font-size:12px;color:#64748b;">${r.price} RWF</span></div>`).join('')}</div>
      <div style="margin-top:14px;display:flex;gap:10px;">
        <button class="btn btn-primary" onclick="labReceive(${p.clientId},'${date}')">✓ Receive & collect samples</button></div>`;
  } else {
    body = g.rows.map(r => labTestCard(r, v)).join('');
  }
  // all results in → persist 'completed' once (no manual button needed)
  if (v === 'completed' && (g.rows[0]?.visitStatus) !== 'completed') {
    labSetStatus(clientId, date, 0, 'completed');
  }
  document.getElementById('labWork').innerHTML = `
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px;">
      <div><div style="font-size:16px;font-weight:900;">${esc(p.patient)}</div>
        <div style="font-size:12px;color:#64748b;">File ${esc(p.clientId)} · ${esc(p.sex || '')} · ${date}</div></div>
      <div style="text-align:right;">${labVLabel(v)}<div style="font-size:11px;color:#64748b;margin-top:3px;">${statusText}</div></div>
    </div>${body}`;
}
/* Per-test result card - uses the laboratory lab_panels structured fields when the exam matches */
function labPanelFor(exam) {
  for (const [id, p] of Object.entries(labPanels || {})) {
    if (!p.match) continue;
    try { const re = new RegExp(p.match.replace(/^\/|\/[a-z]*$/gi, ''), 'i'); if (re.test(exam)) return { id, ...p }; } catch (e) {}
  }
  return null;
}
function labTestCard(r, visitStatus) {
  const rejected = r.status === 'Rejected';
  const canEdit = visitStatus === 'progress' && !rejected;
  const panel = labPanelFor(r.exam);
  let fields;
  if (panel) {
    fields = `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;margin-top:8px;">` +
      panel.fields.map(f => `<label style="font-size:11.5px;font-weight:700;color:#334155;">${esc(f.label)}${f.unit ? ` <small>(${esc(f.units ? f.units.join('/') : f.unit)})</small>` : ''}
        ${f.type === 'select' ? `<select data-pf="${esc(f.key)}" style="width:100%;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;">${(f.options || []).map(o => `<option>${esc(o)}</option>`).join('')}</select>`
          : `<div style="display:flex;gap:4px;"><input data-pf="${esc(f.key)}" type="${f.type === 'number' ? 'number' : 'text'}" step="${f.step || 'any'}" placeholder="${esc(f.placeholder || (f.low != null && f.high != null ? f.low + '–' + f.high : ''))}" style="flex:1;min-width:0;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;"/>${f.units ? `<select data-pfu="${esc(f.key)}" style="padding:6px 6px;border:1px solid #cbd5e1;border-radius:7px;margin-top:2px;">${f.units.map(u => `<option${u === f.unit ? ' selected' : ''}>${esc(u)}</option>`).join('')}</select>` : ''}</div>`}</label>`).join('') + `</div>`;
  } else {
    fields = `<div style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap;">
      <select data-pf="__result" style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;">
        ${['Negative', 'Positive', 'Indeterminate'].map(o => `<option${r.result === o ? ' selected' : ''}>${o}</option>`).join('')}</select>
      <input data-pf="__comment" value="${esc(r.resultComment || '')}" placeholder="Comment / valeur" style="flex:1;min-width:140px;padding:6px 8px;border:1px solid #cbd5e1;border-radius:7px;"/></div>`;
  }
  const hasRes = !!(r.result || (r.resultComment || '').trim());
  const badge = r.status === 'Rejected' ? `<span class="chip off">Rejected · ${esc(LAB_REASONS[r.rejectReason] || '')}</span>`
    : hasRes ? `<span class="chip">${esc(r.result || 'Resulted')}</span>` : '';
  const savedBlock = hasRes ? `<div style="font-size:12px;color:#334155;margin-top:4px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:7px 10px;">
      ${r.result ? `<b>${esc(r.result)}</b>` : ''}${r.result && r.resultComment ? ' · ' : ''}${esc(r.resultComment || '')}
      ${r.resultBy ? ` <small style="color:#64748b;">- ${esc(decodeURIComponent(String(r.resultBy).replace(/\+/g, ' ')))}${r.resultTime ? ' · ' + esc(String(r.resultTime).slice(0, 16)) : ''}</small>` : ''}</div>` : '';
  const editId = 'edit-' + r.orderId;
  const editBlock = fields + `<div style="display:flex;gap:8px;margin-top:10px;">
      <button class="btn btn-primary" style="font-size:12px;padding:5px 12px;" onclick="labSaveTest(${JSON.stringify(r).replaceAll('"', '&quot;')},this)">${hasRes ? 'Update result' : 'Save result'}</button>
      <button class="btn btn-danger" style="font-size:12px;padding:5px 12px;" onclick="labRejectDlg(${JSON.stringify(r).replaceAll('"', '&quot;')})">Reject</button></div>`;
  return `<div style="border:1px solid #e2e8f0;border-radius:12px;padding:12px;margin-bottom:10px;${rejected ? 'opacity:.7;background:#fafafa;' : ''}">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
      <b style="font-size:13.5px;">${esc(r.exam)}${r.rapid ? ' ⚡' : ''}</b><span style="font-size:11px;">${badge}</span></div>
    ${savedBlock}
    ${canEdit ? (hasRes
      ? `<button class="btn btn-secondary" style="font-size:11px;padding:3px 10px;margin-top:8px;" onclick="document.getElementById('${editId}').style.display='block';this.style.display='none'">Edit result</button><div id="${editId}" style="display:none;">${editBlock}</div>`
      : editBlock) : ''}
    ${rejected ? `<div style="margin-top:8px;"><button class="btn btn-secondary" style="font-size:11px;padding:3px 10px;" onclick="labSetStatus(${r.clientId},'${r.date}',${r.actId},'pending')">Reopen</button></div>` : ''}
  </div>`;
}
async function labSaveTest(r, btn) {
  const card = btn.closest('div[style*="border:1px solid #e2e8f0"]');
  const vals = {};
  card.querySelectorAll('[data-pf]').forEach(el => { vals[el.dataset.pf] = el.value; });
  const units = {};
  card.querySelectorAll('[data-pfu]').forEach(el => { units[el.dataset.pfu] = el.value; });
  let result = '', comment = '';
  if ('__result' in vals) {
    result = vals.__result; comment = (vals.__comment || '').trim();
  } else {
    const panel = labPanelFor(r.exam);
    comment = panel.fields.map(f => {
      const u = units[f.key] || f.unit || '';
      return vals[f.key] !== '' && vals[f.key] != null ? `${f.key}: ${vals[f.key]}${u ? ' ' + u : ''}` : null;
    }).filter(Boolean).join('; ');
  }
  try {
    await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ orderId: r.orderId, result, comment }) });
    toast('Result saved'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
async function labSetStatus(clientId, date, examId, status, reason, note) {
  try {
    await api('lab-status', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId, date, examId, status, reason, note }) });
    toast('Status updated'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
function labReceive(clientId, date) { labSetStatus(clientId, date, 0, 'progress'); }
/* Result dialog */
function labResultDlg(r) {
  document.getElementById('labResOrder').value = r.orderId;
  document.getElementById('labResExam').textContent = r.exam;
  document.getElementById('labResPatient').textContent = r.patient + ' - ' + r.date;
  document.getElementById('labResVal').value = r.result || 'Negative';
  document.getElementById('labResNote').value = r.resultComment || '';
  document.getElementById('labResModal').style.display = 'flex';
}
async function labResultSave() {
  try {
    await api('lab-result', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ orderId: parseInt(document.getElementById('labResOrder').value, 10),
        result: document.getElementById('labResVal').value, comment: document.getElementById('labResNote').value.trim() }) });
    document.getElementById('labResModal').style.display = 'none';
    toast('Result saved'); await loadLabReport();
  } catch (e) { toast(e.message, true); }
}
/* Reject dialog */
function labRejectDlg(r) {
  document.getElementById('labRejClient').value = r.clientId;
  document.getElementById('labRejDate').value = r.date;
  document.getElementById('labRejExam').value = r.actId;
  document.getElementById('labRejExamName').textContent = r.exam;
  document.getElementById('labRejReason').value = 'no_sample';
  document.getElementById('labRejNote').value = '';
  document.getElementById('labRejModal').style.display = 'flex';
}
async function labRejectSave() {
  const reason = document.getElementById('labRejReason').value;
  const note = document.getElementById('labRejNote').value.trim();
  if (reason === 'other' && !note) { toast('Say why the test is rejected', true); return; }
  try {
    await labSetStatus(parseInt(document.getElementById('labRejClient').value, 10), document.getElementById('labRejDate').value, parseInt(document.getElementById('labRejExam').value, 10), 'rejected', reason, note);
    document.getElementById('labRejModal').classList.remove('open');
  } catch (e) { /* toasted inside */ }
}
function exportLabReportXlsx() {
  const head = ['Date', 'Time', 'Patient', 'File #', 'Sex', 'Exam', 'Qty', 'Price', 'Status', 'Result', 'Result by', 'Result time'];
  const rows = labRepRows.map(r => [r.date, (r.time || '').slice(11, 16), r.patient, r.clientId, r.sex, r.exam, r.qty, r.price, r.status, r.result, r.resultBy, r.resultTime]);
  const ws = XLSX.utils.aoa_to_sheet([head, ...rows]);
  const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'Lab Report');
  XLSX.writeFile(wb, `vmmc-lab-report_${today()}.xlsx`);
}
function renderReport() {
  const from = document.getElementById('repFrom').value || '0000-00-00';
  const to = document.getElementById('repTo').value || '9999-99-99';
  const list = state.records.filter(r => (r.recordDate || '') >= from && (r.recordDate || '') <= to);
  const clients = new Set(list.map(r => r.data?.vmmcUic || r.clientId || r.id));
  const pos = list.filter(r => String(r.data?.vmmcFinalResult || '').startsWith('P')).length;
  const referred = list.filter(r => /referr|declin|refus/i.test(r.data?.vmmcClientOutcome || '')).length;
  const disclosed = list.filter(r => String(r.data?.vmmcResultDisclosed || '').startsWith('1')).length;
  document.getElementById('reportSummary').innerHTML = [
    ['Test sessions', list.length], ['Unique clients', clients.size],
    ['HIV positive', pos], ['Referred / declined', referred],
    ['Results disclosed', disclosed], ['From → To', `${from} → ${to}`],
  ].map(([l, v]) => `<div class="stat-card"><span>${l}</span><b style="font-size:${String(v).length > 10 ? '13px' : '24px'}">${v}</b></div>`).join('');
}

/* ─────────────── Dashboard charts (compact SVG - hearts360 style) ─────────────── */
const _charts = {};
const PALETTE = ['#0891b2', '#6366f1', '#059669', '#d97706', '#e11d48', '#7c3aed', '#0d9488', '#db2777', '#65a30d', '#9333ea'];
function mkChart(id, cfg) { if (_charts[id]) _charts[id].destroy(); const el = document.getElementById(id); if (el && window.Chart) _charts[id] = new Chart(el, cfg); }
function ins(id, txt, cls = '') { const el = document.getElementById(id); if (el) { el.textContent = txt; el.className = 'insight' + (cls ? ' ' + cls : ''); } }
const short = (s) => String(s || '').replace(/^\d+\.\s*/, '').split(' / ')[0];


function svgArea(vals, color = '#0891b2', w = 300, h = 54) {
  if (!vals.length) vals = [0];
  const max = Math.max(...vals, 1), n = vals.length;
  const px = i => n === 1 ? w / 2 : (i / (n - 1)) * (w - 8) + 4;
  const py = v => h - 6 - (v / max) * (h - 14);
  const pts = vals.map((v, i) => `${px(i).toFixed(1)},${py(v).toFixed(1)}`);
  const area = `M${px(0).toFixed(1)},${h - 2} ` + pts.map(p => `L${p}`).join(' ') + ` L${px(n - 1).toFixed(1)},${h - 2} Z`;
  const dots = pts.map((p, i) => {
    const [x, y] = p.split(',');
    return `<circle cx="${x}" cy="${y}" r="${i === n - 1 ? 3 : 2}" fill="${i === n - 1 ? color : '#fff'}" stroke="${color}" stroke-width="1.6"/>`;
  }).join('');
  return `<svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;display:block;">
    <path d="${area}" fill="${color}" opacity=".14"/>
    <polyline points="${pts.join(' ')}" fill="none" stroke="${color}" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>${dots}</svg>`;
}
function svgBar(vals, color = '#6366f1', w = 300, h = 54) {
  if (!vals.length) vals = [0];
  const max = Math.max(...vals, 1), n = vals.length;
  const bw = Math.max(4, (w - 8) / n * .66);
  return `<svg viewBox="0 0 ${w} ${h}" style="width:100%;height:auto;display:block;">` + vals.map((v, i) => {
    const bw2 = (w - 8) / n, x = 4 + i * bw2 + (bw2 - bw) / 2, bh = (v / max) * (h - 14), y = h - 6 - bh;
    return `<rect x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${bw.toFixed(1)}" height="${Math.max(bh, 1).toFixed(1)}" rx="2.5" fill="${color}" opacity="${i === n - 1 ? 1 : .55}"/>`;
  }).join('') + '</svg>';
}
function splitBar(parts) {
  const tot = parts.reduce((a, p) => a + p.v, 0);
  if (!tot) return '<div class="fdsplit"><span style="width:100%;background:#e2e8f0;"></span></div>';
  return `<div class="fdsplit">` + parts.filter(p => p.v > 0)
    .map(p => `<span style="width:${(p.v / tot * 100).toFixed(1)}%;background:${p.c};" title="${esc(p.l)}: ${p.v}"></span>`).join('') + '</div>';
}
function splitKeys(parts) {
  const tot = parts.reduce((a, p) => a + p.v, 0);
  return `<div class="fdkeys">` + parts.map(p =>
    `<span><i style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${p.c};margin-right:4px;"></i>${esc(p.l)} <b>${p.v}</b>${tot ? ` (${Math.round(p.v / tot * 100)}%)` : ''}</span>`).join('') + '</div>';
}
function attItem(txt, warn = false) { return `<li class="fdatt-item${warn ? ' warn' : ''}"><span>${warn ? '⚠️' : 'ℹ️'}</span><span>${txt}</span></li>`; }

function renderCharts(s) {
  const set = (id, html) => { const el = document.getElementById(id); if (el) el.innerHTML = html; };

  // ── Hero: VMMC retention — unique clients, not visit records ──
  const init = s.clientsInitiated ?? s.initiations ?? 0;
  const exited = s.clientsExited ?? 0;
  const retained = s.clientsRetained ?? Math.max(0, init - exited);
  const rp = document.getElementById('fdRetPct');
  if (rp) { rp.textContent = init ? retained : '-'; rp.style.color = init ? '#065f46' : '#94a3b8'; }
  const sub = document.getElementById('fdRetSub');
  if (sub) sub.textContent = init ? `of ${init} circumcised clients still in follow-up · ${exited} discharged` : 'Circumcisions build the cascade as procedures complete.';
  set('fdRetSplit', splitBar([{ l: 'Under follow-up', v: retained, c: '#059669' }, { l: 'Discharged', v: exited, c: '#e11d48' }]));
  set('fdRetKeys', splitKeys([{ l: 'Circumcised - under follow-up', v: retained, c: '#059669' }, { l: 'Episode closed', v: exited, c: '#e11d48' }]));

  // cascade bars: clients → tested → circumcised → under follow-up
  const clients = s.totalClients || 0;
  const tested = s.hivTested || 0;
  const casc = [['Clients', clients, '#6366f1'], ['HIV tested', tested, '#0891b2'], ['Circumcised', init, '#059669'], ['Under follow-up', retained, '#0d9488']];
  const cMax = Math.max(...casc.map(c => c[1]), 1);
  set('fdCasc', `<div class="fdcasc">` + casc.map(([l, v, c]) =>
    `<div><span style="width:82px;color:#475569;">${l}</span><span class="bar" style="width:${Math.max(v / cMax * 100, v ? 3 : 0)}%;background:${c};"></span><b>${v}</b></div>`).join('') + '</div>');

 
  const mo = s.monthly || {};
  const mLabels = Object.keys(mo).map(k => new Date(k + '-01').toLocaleString('en', { month: 'short' }));
  const mVals = Object.values(mo);
  set('fdTrend', svgArea(mVals, '#0891b2'));
  set('fdTrendMonths', mLabels.map(l => `<span>${l}</span>`).join(''));

  // ── Healing split ──
  const ad = s.adherence || { good: 0, poor: 0 };
  set('fdAdhSplit', splitBar([{ l: 'Healed', v: ad.good, c: '#059669' }, { l: 'In progress', v: ad.poor, c: '#e11d48' }]));
  set('fdAdhKeys', splitKeys([{ l: 'Fully healed', v: ad.good, c: '#059669' }, { l: 'Healing in progress / complicated', v: ad.poor, c: '#e11d48' }]));

  // ── Needs attention list ──
  const att = [];
  if (s.overdueAppointments > 0) att.push(attItem(`<b>${s.overdueAppointments}</b> overdue appointment(s) - run defaulter tracing`, true));
  if ((s.hivPositive || 0) > 0) att.push(attItem(`<b>${s.hivPositive}</b> HIV-positive screen(s) - confirm ART transfer`, true));
  if (ad.poor > 0) att.push(attItem(`<b>${ad.poor}</b> visit(s) with incomplete healing - review wound check & AE`));
  if (s.upcomingAppointments > 0) att.push(attItem(`<b>${s.upcomingAppointments}</b> upcoming appointment(s) scheduled`));
  if (!att.length) att.push(attItem('No alerts - the cohort looks on track.'));
  set('fdAtt', att.join(''));

  // ── Circumcision method split ──
  const opt = s.byOption || {};
  const optParts = Object.entries(opt)
    .sort((a, b) => b[1] - a[1]).map(([k, v], i) => ({ l: short(k), v, c: PALETTE[i % PALETTE.length] }));
  set('fdOptSplit', splitBar(optParts));
  set('fdOptKeys', optParts.length ? splitKeys(optParts) : '<div class="fdkeys"><span>No methods recorded yet.</span></div>');

  // ── Populations reached ──
  const pop = s.byPopulation || {};
  const popParts = Object.entries(pop).sort((a, b) => b[1] - a[1])
    .map(([k, v], i) => ({ l: short(k), v, c: PALETTE[i % PALETTE.length] }));
  set('fdPop', popParts.length
    ? splitBar(popParts) + `<div style="margin-top:6px;">${splitKeys(popParts)}</div>`
    : '<em style="color:#94a3b8;font-size:12px;">Population groups not yet captured.</em>');

  // ── Clients by age category (VMMC is male-only; the 10-49 target is highlighted) ──
  const ab = s.byAge || {};
  const AGE_BANDS = ['<=2 months','2 months - 9 years','10-14 years','15-19 years','20-24 years','25-49 years','50-64 years','65 and above'];
  const inRange = k => ['10-14 years','15-19 years','20-24 years','25-49 years'].includes(k);
  const aMax = Math.max(1, ...AGE_BANDS.map(k => ab[k] || 0));
  set('fdAgeSplit', AGE_BANDS.map(k => {
    const v = ab[k] || 0, c = inRange(k) ? '#2563eb' : '#94a3b8';
    return `<div style="display:flex;align-items:center;gap:8px;font-size:11px;margin:3px 0;" title="${v} client(s)">
      <span style="width:118px;color:${inRange(k) ? '#1e40af' : '#94a3b8'};font-weight:700;">${k}</span>
      <div style="flex:1;background:#f1f5f9;border-radius:4px;height:10px;"><div style="width:${Math.round(v / aMax * 100)}%;height:100%;border-radius:4px;background:${c};"></div></div>
      <b style="width:22px;text-align:right;color:${v ? '#0f172a' : '#cbd5e1'};">${v}</b></div>`;
  }).join(''));
  set('fdAgeKeys', Object.keys(ab).length
    ? '<div class="fdkeys"><span>Blue = MoH/RBC target ages (10-49); grey = outside target.</span></div>'
    : '<div class="fdkeys"><span>Age comes from the date of birth - chart fills as clients enrol.</span></div>');
}

/* ─────────────── Admin: demo data ─────────────── */
async function seedDemo() {
  if (!confirm('Load demo clients and visits into the VMMC register?')) return;
  try {
    const j = await api('admin/seed-demo', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
    toast(`Demo loaded: ${j.clients} clients, ${j.visits} visits`);
    await loadRecords(); await loadClients(); loadStats(); renderReport();
  } catch (e) { toast(e.message, true); }
}
async function resetDemo() {
  if (!confirm('Remove ALL demo data? (real records are kept)')) return;
  try {
    const j = await api('admin/reset-demo', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
    toast(`Demo cleared: ${j.deletedRecords} records, ${j.deletedClients} clients`);
    await loadRecords(); await loadClients(); loadStats(); renderReport(); renderRegister();
  } catch (e) { toast(e.message, true); }
}

/* ─────────────── Working schedule / Rwanda national calendar (admin) ─────────────── */
let WORK_CFG = { workDays: [1, 2, 3, 4, 5], holidays: [], extraHolidays: [], offPeriods: [] };
const WD_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
async function loadWorkConfig() {
  try { const j = await api('settings'); if (j.settings) WORK_CFG = j.settings; } catch (e) { /* defaults kept */ }
}
function holidayName(dateStr) {
  if (!dateStr) return '';
  const h = (WORK_CFG.holidays || []).find(x => x.date === dateStr && x.enabled !== false);
  if (h) return h.name;
  const ex = (WORK_CFG.extraHolidays || []).find(x => x.date === dateStr);
  if (ex) return ex.name;
  return '';
}
function offPeriodName(dateStr) {
  if (!dateStr) return '';
  for (const o of (WORK_CFG.offPeriods || [])) {
    if (o.enabled === false) continue;
    if (o.kind === 'once' && o.date === dateStr) return o.label;
    if (o.kind === 'range' && dateStr >= o.from && dateStr <= o.to) return o.label;
    if (o.kind === 'monthly') {
      const d = +dateStr.slice(8, 10);
      if (d >= (o.fromDay || 1) && d <= (o.toDay || 31)) return o.label;
    }
  }
  return '';
}
function closedReason(dateStr) { return holidayName(dateStr) || offPeriodName(dateStr); }
function isWorkingDay(dateStr) {
  if (!dateStr) return true;
  const d = new Date(dateStr + 'T00:00:00');
  if (!WORK_CFG.workDays.includes(d.getDay())) return false;
  if (closedReason(dateStr)) return false;
  return true;
}
function snapToWorkingDay(dateStr) {
  if (!dateStr || isWorkingDay(dateStr)) return dateStr;
  const d = new Date(dateStr + 'T00:00:00');
  for (let i = 0; i < 30; i++) { d.setDate(d.getDate() - 1); const s = d.toISOString().slice(0, 10); if (isWorkingDay(s)) return s; }
  return dateStr;
}
function snapRegAppt(el) {
  const v = el.value;
  if (v && !isWorkingDay(v)) {
    const why = closedReason(v);
    el.value = snapToWorkingDay(v);
    toast(`${v} is ${why ? 'closed (' + why + ')' : 'a non-working day'} - moved to ${el.value}`, true);
  }
}

/* VMMC follow-up schedule: surgical → day-2 review + week-6 healing check;
   device (PrePex) → day-7 removal + week-6 healing check.
   Suggest the next appointment from the procedure date (working-day snapped). */
function suggestNextVisit(procDate, method) {
  const nv = document.querySelector('#formSections [data-k="vmmcNextVisitDate"]');
  if (!procDate || !nv) return;
  const days = /device|prepex/i.test(method) ? 7 : 2;
  let s = new Date(Date.parse(procDate + 'T00:00:00') + days * 86400000).toISOString().slice(0, 10);
  if (!isWorkingDay(s)) s = snapToWorkingDay(s);
  if (!nv.value || nv.value === nv.dataset.suggested) {
    nv.value = s;
    nv.dataset.suggested = s;
  }
  nv.title = `Suggested next review: ${days === 2 ? 'day-2 post-op' : 'day-7 device removal'} on ${s} (working-day adjusted - editable)`;
}
// Auto-generate the next appointment when a procedure date is recorded
function autoVisitNumber() {
  const get = k => document.querySelector(`#formSections [data-k="${k}"]`)?.value || '';
  const pd = get('vmmcProcedureDate'), mv = get('vmmcMethod');
  if (/^y|yes|oui/i.test(get('vmmcCircumcised')) && pd) suggestNextVisit(pd, mv);
}

/* ─────────────── Admin page (hearts360-style schedule) ─────────────── */
async function loadAdmin() {
  await loadWorkConfig();
  const yr = new Date().getFullYear();
  const yEl = document.getElementById('admHolYear'); if (yEl) yEl.textContent = yr;
  const cEl = document.getElementById('admCalYear'); if (cEl) cEl.textContent = '- ' + yr;
  document.getElementById('admWorkDays').innerHTML = WD_NAMES.map((n, i) =>
    `<label style="display:flex;align-items:center;gap:5px;font-size:12px;font-weight:700;background:${WORK_CFG.workDays.includes(i) ? '#eff6ff' : '#f8fafc'};border:1px solid ${WORK_CFG.workDays.includes(i) ? '#93c5fd' : '#e2e8f0'};border-radius:8px;padding:6px 10px;cursor:pointer;">
      <input type="checkbox" data-wd="${i}" ${WORK_CFG.workDays.includes(i) ? 'checked' : ''}/> ${n}</label>`).join('');
  renderOffTable(); renderHolTable(); renderAdminCalendar(); renderOptTable();
  document.getElementById('admMsg').textContent = '';
}
/* VMMC circumcision methods - built-in are read-only, custom ones are removable */
function renderOptTable() {
  const tb = document.querySelector('#admOptTable tbody');
  if (!tb) return;
  const builtIn = [['1. Surgical - dorsal slit', 10, 'Review D2, heal W6'], ['2. Surgical - forceps-guided', 10, 'Review D2, heal W6'], ['3. Surgical - sleeve resection', 10, 'Review D2, heal W6'], ['4. Device - PrePex', 10, 'Removal D7, heal W6']];
  let rows = builtIn.map(([n, a, iv]) =>
    `<tr style="border-bottom:1px solid #f1f5f9;color:#475569;">
      <td style="padding:6px 8px;font-weight:700;">${esc(n)} <span style="font-size:10px;color:#94a3b8;">(built-in)</span></td>
      <td style="padding:6px 8px;">≥ ${a}</td><td style="padding:6px 8px;">Male</td><td style="padding:6px 8px;">${iv}</td><td></td></tr>`).join('');
  rows += (WORK_CFG.options || []).map((o, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;font-weight:700;">${esc(o.name)}</td>
      <td style="padding:6px 8px;">≥ ${o.minAge || 0}</td>
      <td style="padding:6px 8px;">${o.femaleOnly ? 'Female only' : 'Male'}</td>
      <td style="padding:6px 8px;">Every ${o.interval || 3} month(s)</td>
      <td style="padding:6px 8px;"><b style="cursor:pointer;color:#b91c1c;" onclick="admDelOption(${i})">✕</b></td></tr>`).join('');
  tb.innerHTML = rows;
}
function admAddOption() {
  const name = document.getElementById('admOptName').value.trim();
  if (!name) { toast('Enter a method name', true); return; }
  const all = ['1. Surgical - dorsal slit', '2. Surgical - forceps-guided', '3. Surgical - sleeve resection', '4. Device - PrePex'].concat((WORK_CFG.options || []).map(o => o.name));
  if (all.some(n => n.toLowerCase() === name.toLowerCase())) { toast('This method already exists', true); return; }
  WORK_CFG.options = WORK_CFG.options || [];
  WORK_CFG.options.push({
    name,
    minAge: Math.max(0, Math.min(120, +document.getElementById('admOptMinAge').value || 0)),
    femaleOnly: false,
    interval: Math.max(1, Math.min(24, +document.getElementById('admOptInterval').value || 3)),
  });
  document.getElementById('admOptName').value = '';
  renderOptTable();
  toast('Method added - click "Save settings" to persist.');
}
function admDelOption(i) {
  WORK_CFG.options.splice(i, 1);
  renderOptTable();
  toast('Removed - click "Save settings" to persist.');
}
function switchHtml(on, fn) {
  return `<label style="position:relative;display:inline-block;width:34px;height:19px;cursor:pointer;">
    <input type="checkbox" ${on ? 'checked' : ''} onchange="${fn}" style="opacity:0;width:0;height:0;"/>
    <span style="position:absolute;inset:0;border-radius:999px;background:${on ? '#2563eb' : '#cbd5e1'};transition:.2s;"></span>
    <span style="position:absolute;left:${on ? '17px' : '2px'};top:2px;width:15px;height:15px;border-radius:999px;background:#fff;transition:.2s;"></span></label>`;
}
function admOffKindChange() {
  const k = document.getElementById('admOffKind').value;
  document.getElementById('admOffDates').style.display = k === 'once' ? '' : 'none';
  document.getElementById('admOffRange').style.display = k === 'range' ? '' : 'none';
  document.getElementById('admOffMonthly').style.display = k === 'monthly' ? '' : 'none';
}
function offWhen(o) {
  if (o.kind === 'once') return o.date;
  if (o.kind === 'range') return `${o.from} → ${o.to}`;
  return `Days ${o.fromDay}–${o.toDay} of each month`;
}
function renderOffTable() {
  const tb = document.querySelector('#admOffTable tbody');
  const rows = (WORK_CFG.offPeriods || []).map((o, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;">${switchHtml(o.enabled !== false, `admToggleOff(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${esc(o.label)}</td>
      <td style="padding:6px 8px;">${o.kind === 'once' ? 'One-off' : o.kind === 'range' ? 'Range' : 'Monthly'}</td>
      <td style="padding:6px 8px;color:#475569;">${esc(offWhen(o))}</td>
      <td style="padding:6px 8px;"><b style="cursor:pointer;color:#b91c1c;" onclick="admDelOff(${i})">✕</b></td></tr>`).join('');
  tb.innerHTML = rows || '<tr><td colspan="5" style="padding:10px;color:#94a3b8;"><em>No custom closures - only public holidays and weekend rules apply.</em></td></tr>';
}
function admAddOff() {
  const kind = document.getElementById('admOffKind').value;
  const label = document.getElementById('admOffLabel').value.trim() || 'Closure';
  const o = { label, kind, enabled: true };
  if (kind === 'once') { o.date = document.getElementById('admOffDate').value; if (!o.date) { toast('Pick a date', true); return; } }
  else if (kind === 'range') {
    o.from = document.getElementById('admOffFrom').value; o.to = document.getElementById('admOffTo').value;
    if (!o.from || !o.to) { toast('Pick both dates', true); return; }
    if (o.to < o.from) { toast('End date must be after start date', true); return; }
  } else {
    o.fromDay = Math.max(1, Math.min(31, +document.getElementById('admOffFromDay').value || 1));
    o.toDay = Math.max(o.fromDay, Math.min(31, +document.getElementById('admOffToDay').value || o.fromDay));
  }
  WORK_CFG.offPeriods.push(o);
  document.getElementById('admOffLabel').value = '';
  renderOffTable(); renderAdminCalendar();
}
function admToggleOff(i) { const o = WORK_CFG.offPeriods[i]; o.enabled = o.enabled === false; renderOffTable(); renderAdminCalendar(); }
function admDelOff(i) { WORK_CFG.offPeriods.splice(i, 1); renderOffTable(); renderAdminCalendar(); }
function renderHolTable() {
  const tb = document.querySelector('#admHolTable tbody');
  const fmt = d => new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
  const typeColor = { National: '#0369a1', Religious: '#7c3aed', Manual: '#b45309' };
  let rows = (WORK_CFG.holidays || []).map((h, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;${h.enabled === false ? 'opacity:.45;' : ''}">
      <td style="padding:6px 8px;">${switchHtml(h.enabled !== false, `admToggleHol(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${fmt(h.date)}</td>
      <td style="padding:6px 8px;">${esc(h.name)}</td>
      <td style="padding:6px 8px;color:#475569;">${h.day || ''}</td>
      <td style="padding:6px 8px;"><span style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;background:${(typeColor[h.type] || '#64748b')}18;color:${typeColor[h.type] || '#64748b'};">${h.type}</span></td></tr>`).join('');
  rows += (WORK_CFG.extraHolidays || []).map((h, i) =>
    `<tr style="border-bottom:1px solid #f1f5f9;">
      <td style="padding:6px 8px;">${switchHtml(true, `admDelExtra(${i})`)}</td>
      <td style="padding:6px 8px;font-weight:700;">${fmt(h.date)}</td>
      <td style="padding:6px 8px;">${esc(h.name)}</td>
      <td style="padding:6px 8px;color:#475569;">${new Date(h.date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long' })}</td>
      <td style="padding:6px 8px;"><span style="font-size:10px;font-weight:800;padding:3px 8px;border-radius:999px;background:#b4530918;color:#b45309;">Manual</span></td></tr>`).join('');
  tb.innerHTML = rows;
}
function admToggleHol(i) { const h = WORK_CFG.holidays[i]; h.enabled = h.enabled === false; renderHolTable(); renderAdminCalendar(); }
function admAddExtra() {
  const d = document.getElementById('admExtraDate').value, n = document.getElementById('admExtraName').value.trim();
  if (!d) { toast('Pick a date', true); return; }
  WORK_CFG.extraHolidays.push({ date: d, name: n || 'Holiday' });
  document.getElementById('admExtraDate').value = document.getElementById('admExtraName').value = '';
  renderHolTable(); renderAdminCalendar();
}
function admDelExtra(i) { WORK_CFG.extraHolidays.splice(i, 1); renderHolTable(); renderAdminCalendar(); }
async function admSave() {
  const workDays = [...document.querySelectorAll('#admWorkDays [data-wd]:checked')].map(c => +c.dataset.wd);
  if (!workDays.length) { toast('At least one working day is required', true); return; }
  const disabledHolidays = (WORK_CFG.holidays || []).filter(h => h.enabled === false).map(h => h.key);
  try {
    await api('settings', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ workDays, disabledHolidays, extraHolidays: WORK_CFG.extraHolidays, offPeriods: WORK_CFG.offPeriods, options: WORK_CFG.options || [] }) });
    WORK_CFG.workDays = workDays;
   
    document.getElementById('admMsg').textContent = '✔ Settings saved - applied to all appointment date pickers.';
    toast('Working calendar saved');
  } catch (e) { toast(e.message, true); }
}
function renderAdminCalendar() {
  const host = document.getElementById('admCalendar');
  if (!host) return;
  const yr = new Date().getFullYear();
  const mon = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  host.innerHTML = mon.map((mn, mi) => {
    const first = new Date(yr, mi, 1);
    const days = new Date(yr, mi + 1, 0).getDate();
    let cells = '<div style="display:grid;grid-template-columns:repeat(7,1fr);gap:2px;">';
    ['S', 'M', 'T', 'W', 'T', 'F', 'S'].forEach(w => cells += `<div style="font-size:9px;font-weight:800;color:#94a3b8;text-align:center;">${w}</div>`);
    for (let i = 0; i < first.getDay(); i++) cells += '<div></div>';
    for (let d = 1; d <= days; d++) {
      const ds = `${yr}-${String(mi + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
      const why = closedReason(ds);
      const wd = isWorkingDay(ds);
      cells += `<div title="${why || (wd ? 'Working day' : 'Non-working day')}" style="font-size:10px;text-align:center;padding:2px 0;border-radius:4px;font-weight:${why ? '800' : '500'};background:${why ? '#fef3c7;color:#92400e' : wd ? 'transparent;color:#334155' : '#f1f5f9;color:#94a3b8'};">${d}</div>`;
    }
    cells += '</div>';
    return `<div style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#fff;"><div style="font-size:12px;font-weight:800;margin-bottom:6px;">${mn} ${yr}</div>${cells}</div>`;
  }).join('');
}

/* ─────────────── Excel exports ─────────────── */
function exportRegisterXlsx() {
  const rows = filteredRegRecords();
  const seen = new Set(); const s1 = [];
  for (const r of [...rows].reverse()) {
    const key = r.data?.vmmcUic || r.clientId || r.id;
    if (key && seen.has(key)) continue;
    if (key) seen.add(key);
    s1.push(SHEET1_COLS.map(([, fn]) => fn(r) ?? ''));
  }
  const s2 = rows.map((r, i) => [i + 1, ...SHEET2_COLS.map(([, fn]) => fn(r) ?? '')]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([SHEET1_COLS.map(c => c[0]), ...s1]), 'General details');
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['No.', ...SHEET2_COLS.map(c => c[0])], ...s2]), 'Enrollment& follow up');
  const from = document.getElementById('regFrom').value || 'all', to = document.getElementById('regTo').value || '';
  XLSX.writeFile(wb, `Generic-VMMC-Form_${from}_to_${to || today()}.xlsx`);
}
function exportClientsXlsx() {
  const wb = XLSX.utils.book_new();
  const headers = ['No.', 'Names', 'UIC', 'Sex', 'DOB', 'Phone', 'Registered', 'Last visit', 'Outcome'];
  const rows = state.clients.map((c, i) => [i + 1, c.name, c.uic, c.sex, c.dob, c.phone, c.registrationDate, c.lastVisit, c.outcome]);
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([headers, ...rows]), 'VMMC Clients');
  XLSX.writeFile(wb, `vmmc_clients_${today()}.xlsx`);
}
function exportAppointmentsXlsx() {
  const wb = XLSX.utils.book_new();
  const rows = [];
  state.records.forEach(r => { const d = r.data || {}; if (d.nextAppointmentDate) rows.push([d.nextAppointmentDate, d.vmmcClientName || r.clientName, d.vmmcUic || r.clientId, d.vmmcVisitDate || '', d.vmmcMethod || '', d.vmmcClientOutcome || '']); });
  rows.sort((a, b) => String(a[0]).localeCompare(String(b[0])));
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet([['No.', 'Next RV', 'Client', 'UIC', 'Visit Date', 'Method', 'Outcome'], ...rows.map((r, i) => [i + 1, ...r])]), 'Appointments');
  XLSX.writeFile(wb, `vmmc_appointments_${today()}.xlsx`);
}

/* ─────────────── Register New Patient (hearts360 tracker-parity panel) ─────────────── */
const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
let regCodeManual = false, upidToken = 0;
function genPatientCode() { return 'VMMC-' + String(Math.floor(100000 + Math.random() * 900000)); }
function regenCode() { document.getElementById('regCode').value = genPatientCode(); document.getElementById('regCodeState').textContent = 'Auto-generated'; regCodeManual = false; window._regExisting = null; }
function regErr(msg) { const e = document.getElementById('regError'); e.textContent = msg || ''; e.style.display = msg ? 'block' : 'none'; }
function regDob() {
  const y = document.getElementById('regDobY').value, m = document.getElementById('regDobM').value, d = document.getElementById('regDobD').value;
  return (y && m && d) ? `${y}-${String(m).padStart(2,'0')}-${String(d).padStart(2,'0')}` : '';
}
/* Fill Year / Month / Day of Birth selects from any registry date string.
   Accepts YYYY-MM-DD(+time), YYYY/MM/DD, DD/MM/YYYY (Rwanda day-first), MM/DD/YYYY
   fallback, YYYY-MM, YYYY and unix timestamps. Every part is range-validated
   (1920→this year, month 1-12, day ≤ days-in-month); invalid parts are skipped
   rather than populated - never emit 1970-01-01 or a swapped month/day. */
function regDobFill(raw) {
  const s = String(raw || '').trim();
  if (!s) return '';
  const yrNow = new Date().getFullYear();
  let y = 0, m = 0, d = 0;
  let mm;
  if ((mm = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/)) && +mm[2] >= 1 && +mm[2] <= 12 && +mm[3] >= 1) { y = +mm[1]; m = +mm[2]; d = +mm[3]; }
  else if ((mm = s.match(/^(\d{4})[\/.\-](\d{1,2})[\/.\-](\d{1,2})$/))) { y = +mm[1]; m = +mm[2]; d = +mm[3]; }
  else if ((mm = s.match(/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/))) {
    if (+mm[2] >= 1 && +mm[2] <= 12) { y = +mm[3]; m = +mm[2]; d = +mm[1]; }          // DD/MM/YYYY
    else if (+mm[1] >= 1 && +mm[1] <= 12) { y = +mm[3]; m = +mm[1]; d = +mm[2]; }   // MM/DD/YYYY
  }
  else if ((mm = s.match(/^(\d{4})-(\d{1,2})$/))) { y = +mm[1]; m = +mm[2]; }
  else if ((mm = s.match(/^(\d{4})$/))) { y = +mm[1]; }
  else if (/^\d{10,13}$/.test(s)) { const dt = new Date(+String(s).slice(0, 10) * 1000); if (!isNaN(dt)) { y = dt.getFullYear(); m = dt.getMonth() + 1; d = dt.getDate(); } }
  const dim = (yy, mo) => new Date(yy, mo, 0).getDate();
  if (y && (y < 1920 || y > yrNow)) { y = 0; m = 0; d = 0; }
  if (m && (m < 1 || m > 12)) { m = 0; d = 0; }
  if (d && y && m && d > dim(y, m)) d = 0;
  if (d && !m) d = 0;
  const yEl = document.getElementById('regDobY'), mEl = document.getElementById('regDobM'), dEl = document.getElementById('regDobD');
  if (yEl && y && [...yEl.options].some(o => o.value === String(y) || o.text === String(y))) yEl.value = String(y);
  if (mEl && m) mEl.value = String(m);
  if (dEl && d) dEl.value = String(d);
  return y ? `${y}${m ? '-' + String(m).padStart(2, '0') : ''}${d ? '-' + String(d).padStart(2, '0') : ''}` : '';
}
function regReq() {
  const checks = [
    document.getElementById('regNida').value.trim() !== '' || document.querySelector('#regIdDoc input:checked')?.value === 'other',
    document.getElementById('regFirst').value.trim() !== '',
    document.getElementById('regLast').value.trim() !== '',
    document.querySelector('#regIdDoc input:checked, [name="regsex"]:checked') !== null,
    regDob() !== '',
    document.getElementById('regDistrict').value !== '',
    document.getElementById('regSector').value !== '',
    document.getElementById('regCell').value !== '',
    document.getElementById('regInsurance').value !== '',
    !['musa','rssb'].includes(document.getElementById('regInsurance').value) || document.getElementById('regIdentifier').value.trim() !== '',
  ];
  const done = checks.filter(Boolean).length;
  const p = document.getElementById('regProgress');
  document.getElementById('regProgressText').textContent = `${done} of ${checks.length} required completed`;
  p.classList.toggle('ok', done === checks.length);
  regEligibilityGate();
  return done === checks.length;
}
/* VMMC eligibility at registration: male only, age 10-49.
   Returns 'sex' | 'age' | '' and regEligibilityGate disables the Save button live. */
function regVmmcEligibility() {
  const sex = document.querySelector('[name="regsex"]:checked')?.value || '';
  if (sex && sex !== 'Male') return 'sex';
  const dobV = regDob();
  if (dobV) {
    const age = Math.floor((Date.now() - Date.parse(dobV)) / 31557600000);
    if (age < 10 || age >= 50) return 'age';
  }
  return '';
}
function regEligibilityGate() {
  const fail = regVmmcEligibility();
  document.querySelectorAll('#regForm button[type="submit"]').forEach(b => {
    b.disabled = !!fail;
    b.style.opacity = fail ? '.45' : '';
    b.style.cursor = fail ? 'not-allowed' : '';
  });
  const errEl = document.getElementById('regError');
  const msg = fail === 'sex'
    ? '⛔ Not eligible for VMMC - the programme is for MALE clients only.'
    : fail === 'age' ? '⛔ Not eligible for VMMC - the target is males aged 10-49 years.' : '';
  if (msg) { errEl.textContent = msg; errEl.style.display = 'block'; window._regEligMsg = msg; }
  else if (window._regEligMsg && errEl.textContent === window._regEligMsg) { errEl.textContent = ''; errEl.style.display = 'none'; window._regEligMsg = ''; }
  else window._regEligMsg = '';
  return !fail;
}
/* Medisoft reception registration helpers: same insurance-dependent display,
   percentage/category sets and household-member selection as
   app/views/forms/registration.php + app/views/js/registration.js */
const INS_SCHEME = { musa: 'cbhi', rssb: 'rama', mmi: 'mmi' };
function regInsuranceChange() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const show = (cls, on) => document.querySelectorAll('.' + cls).forEach(el => el.style.display = on ? '' : 'none');
  show('reg-musa', ins === 'musa');                                   // CBHI NIDA, chef, zone, disability/prisoner
  show('reg-musa-id', ins === 'musa' || ins === 'rssb');              // identifier (head of household / card ID)
  show('reg-rssb', ins === 'rssb');                                   // departement
  show('reg-ins-extra', ['sanlam', 'radiant', 'rssb', 'mmi'].includes(ins)); // serie + adherent
  show('reg-prisoner', ins === 'prisoner');                           // station police
  const mw = document.getElementById('regMemberWrap');
  if (mw) { mw.style.display = INS_SCHEME[ins] ? '' : 'none'; const ms = document.getElementById('regInsMember'); if (ms) ms.innerHTML = '<option value="">-- Select Member --</option>'; window._insMembers = null; }
  const lbl = document.getElementById('regIdentifierLabel'), idf = document.getElementById('regIdentifier');
  if (lbl && idf) {
    if (ins === 'musa') { lbl.textContent = 'Head of Household Identifier'; idf.placeholder = 'Enter Head of Household Identifier'; }
    else if (ins === 'rssb') { lbl.textContent = 'Card ID'; idf.placeholder = 'Enter RSSB Card ID'; }
  }
  const p = document.getElementById('regPercentage'), pl = document.getElementById('regPercentageLabel');
  if (p && pl) {
    let opts = [], fixed = null;
    if (ins === 'musa') { pl.textContent = 'Category'; opts = [1, 2, 3]; }
    else if (ins === 'rssb' || ins === 'mmi') { pl.textContent = 'Percentage'; opts = [15]; fixed = 15; }
    else if (ins === 'indigent' || ins === 'prisoner') { pl.textContent = 'Percentage'; opts = [100]; fixed = 100; }
    else if (ins === 'GBV' || ins === 'prive') { pl.textContent = 'Percentage'; opts = [0]; fixed = 0; }
    else if (ins !== '') { pl.textContent = 'Percentage'; opts = [0, 5, 10, 15, 20, 25, 50, 100]; }
    p.innerHTML = '<option value="">-- Select --</option>' + opts.map(v => `<option${v === fixed ? ' selected' : ''}>${v}</option>`).join('');
  }
  const btn = document.getElementById('regInsCheckBtn');
  if (btn) { const on = !!INS_SCHEME[ins]; btn.disabled = !on; btn.style.opacity = on ? 1 : .5;
    btn.title = on ? '' : 'Eligibility check is available for musa / rssb / mmi only'; }
  if (ins === 'prisoner') {
    const st = document.getElementById('regStation'), sec = document.getElementById('regSector');
    if (st && sec && st.options.length <= 1) st.innerHTML = sec.innerHTML;
  }
  if (typeof regReq === 'function') regReq();
}
function regInsMemberPick() {
  const sel = document.getElementById('regInsMember');
  const selected = sel?.options[sel.selectedIndex];
  if (!selected || selected.value === '') return;
  const ins = document.getElementById('regInsurance')?.value || '';
  const firstName = selected.dataset.firstName || '', lastName = selected.dataset.lastName || '';
  const gender = selected.dataset.gender || '', dob = selected.dataset.dob || '';
  const documentNumber = selected.dataset.document || '';
  document.getElementById('regLast').value = lastName;
  document.getElementById('regFirst').value = firstName;
  if (ins === 'musa') {   // HEAD member -> chef of household + insurance number (reception rule)
    const head = Array.from(sel.options).find(o => o.dataset.type === 'HEAD');
    document.getElementById('regChef').value = head ? `${head.dataset.lastName || ''} ${head.dataset.firstName || ''}`.trim() : '';
    document.getElementById('regInsNumber').value = head?.dataset.insuranceNumber || '';
  }
  if (ins === 'rssb') document.getElementById('regInsNumber').value = selected.dataset.insuranceNumber || '';
  if (gender) { const r = document.querySelector(`[name="regsex"][value="${/^f/i.test(gender) ? 'Female' : 'Male'}"]`); if (r) r.checked = true; }
  if (dob && dob.includes('-')) { const [y, m, d] = dob.split('-'); document.getElementById('regDobY').value = +y; document.getElementById('regDobM').value = +m; document.getElementById('regDobD').value = +d; }
  if (documentNumber) {
    document.getElementById('regCbhiNida').value = documentNumber;
    if (/^\d{16}$/.test(documentNumber)) { document.getElementById('regNida').value = documentNumber; regNidaLookup(); }
  }
  regBenefitSet(); regReq();
}
/* Auto-verify on identifier entry - same as registration.js fetchEligibility():
   GET app/api/rssb_lookup.php?scheme=cbhi|rama&identifier=... then populate the
   members dropdown; member pick autofills (HEAD -> chef + insurance number). */
let _regInsT = null;
function regInsDebounce() { clearTimeout(_regInsT); _regInsT = setTimeout(regInsAuto, 900); }
function regInsAuto() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const scheme = INS_SCHEME[ins];
  const idf = document.getElementById('regIdentifier')?.value.trim() || '';
  if (!scheme || !idf || ins === 'mmi') return;      // mmi has no household lookup in reception
  const st = document.getElementById('regInsStatus'), sel = document.getElementById('regInsMember');
  st.style.color = '#64748b'; st.textContent = 'Checking eligibility…';
  if (sel) sel.innerHTML = '';
  fetch('../app/api/rssb_lookup.php?scheme=' + encodeURIComponent(scheme) + '&identifier=' + encodeURIComponent(idf))
    .then(r => r.json())
    .then(json => {
      if (json.status === 'error' && json.http === 404) { st.style.color = '#b45309'; st.textContent = 'Not found - verify the Head of Household Identifier.'; return; }
      if (json.status !== 'success') { st.style.color = '#be123c'; st.textContent = json.message || 'Eligibility check failed'; return; }
      const ie2 = document.getElementById("regInsEligible");
      if (!json.data?.is_eligible) { st.style.color = "#be123c"; st.textContent = "Patient is not eligible"; if (ie2) { ie2.value = "N"; regReq(); } return; }
      if (ie2) { ie2.value = "Y"; regReq(); }
      if (scheme === 'cbhi') { regPopulateCbhi(json.data.details?.members || []); st.style.color = '#15803d'; st.textContent = 'CBHI eligibility confirmed - pick the member.'; }
      else if (scheme === 'rama') { regPopulateRama(json.data.details || {}); st.style.color = '#15803d'; st.textContent = 'RSSB eligibility confirmed - pick the member.'; }
    })
    .catch(e => { st.style.color = '#be123c'; st.textContent = 'Eligibility check failed: ' + e.message; });
}
function regPopulateCbhi(members) {
  const sel = document.getElementById('regInsMember'); if (!sel) return;
  sel.innerHTML = '<option value="">-- Select Member --</option>';
  members.forEach(m => {
    const opt = document.createElement('option');
    opt.value = m.memberId || '';
    opt.textContent = `${m.firstName || ''} ${m.lastName || ''} (${m.type || ''})`.trim();
    opt.dataset.firstName = m.firstName || ''; opt.dataset.lastName = m.lastName || '';
    opt.dataset.gender = m.gender || ''; opt.dataset.dob = m.dateOfBirth || '';
    opt.dataset.document = m.documentNumber || ''; opt.dataset.type = m.type || '';
    if (m.type === 'HEAD') opt.dataset.insuranceNumber = m.documentNumber || '';
    sel.appendChild(opt);
  });
}
function regPopulateRama(d) {
  const sel = document.getElementById('regInsMember'); if (!sel) return;
  sel.innerHTML = '<option value="">-- Select Member --</option>';
  const opt = document.createElement('option');
  opt.value = d.cardId || '';
  opt.textContent = `${d.firstName || ''} ${d.lastName || ''} (RSSB)`.trim();
  opt.dataset.firstName = d.firstName || ''; opt.dataset.lastName = d.lastName || '';
  opt.dataset.gender = d.gender || ''; opt.dataset.dob = d.dateOfBirth || '';
  opt.dataset.document = d.nationalId || ''; opt.dataset.insuranceNumber = d.mainAffiliateId || '';
  sel.appendChild(opt);
}
function regBenefitSet() {
  const b = document.getElementById('regBeneficiary');
  if (b) b.value = (document.getElementById('regLast').value.trim() + ' ' + document.getElementById('regFirst').value.trim()).trim();
}
/* Insurance eligibility - same logic as Reception / Billing new-patient check:
   POST app/api/insurance_eligibility.php {insuranceType(cbhi|rama|mmi),
   identifier, fosaid, sendOTP} -> household + dependents member cards;
   MMI adds an OTP verify card -> app/api/otp_verification.php
   {insuranceType:'mmi', identifier, otpCode, fosaid}. */
let _fosaid = null, _insOtpCtx = null;
function insPick(o, keys, fb = '') {
  for (const k of keys) { const v = o?.[k]; if (v !== undefined && v !== null && String(v).trim() !== '') return v; }
  return fb;
}
function insTruth(v) { return v === true || v === 1 || ['1','true','y','yes'].includes(String(v).toLowerCase()); }
function insMemberLike(m) {
  if (!m || typeof m !== 'object' || Array.isArray(m)) return false;
  const name = insPick(m, ['fullName', 'names', 'name']);
  const id = insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber', 'patientId', 'id']);
  const rel = insPick(m, ['relationship', 'relation', 'memberType', 'dependentType']);
  const hasElig = m.isEligible !== undefined || m.eligible !== undefined || m.status !== undefined;
  return !!name && (!!id || !!rel || hasElig);
}
function insMemberKey(m) {
  return (insPick(m, ['patientId', 'patientID', 'id']) ||
          insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber']) ||
          JSON.stringify(m)).toLowerCase();
}
function insFindArrays(node, out, depth = 0) {
  if (!node || typeof node !== 'object' || depth > 6) return;
  for (const [k, v] of Object.entries(node)) {
    if (Array.isArray(v) && v.length) { const ms = v.filter(insMemberLike); if (ms.length) out.push({ key: k, arr: ms }); }
    else if (v && typeof v === 'object') insFindArrays(v, out, depth + 1);
  }
}
function insScore(key, arr) {
  const k = String(key || '').toLowerCase(); let s = 0;
  if (k.includes('depend')) s += 6; if (k.includes('descend')) s += 6; if (k.includes('benef')) s += 4;
  if (k.includes('member')) s += 3; if (k.includes('family')) s += 3; if (k.includes('child')) s += 3;
  return s + Math.min(arr.length, 5);
}
function insHousehold(resp) {
  const root = resp?.data ?? resp?.payload ?? resp?.result ?? null;
  let household = null;
  if (root && typeof root === 'object' && !Array.isArray(root))
    household = root.principal || root.householdHead || root.primaryMember || root.head || root;
  const arrays = []; if (root && typeof root === 'object') insFindArrays(root, arrays, 0);
  arrays.sort((a, b) => insScore(b.key, b.arr) - insScore(a.key, a.arr));
  const merged = []; for (const it of arrays) if (insScore(it.key, it.arr) >= 4) merged.push(...it.arr);
  const seen = new Set(), dependents = [];
  const hk = household ? insMemberKey(household) : ''; if (hk) seen.add(hk);
  for (const d of merged) { const k = insMemberKey(d); if (!seen.has(k)) { seen.add(k); dependents.push(d); } }
  return { household, dependents };
}
function insCard(m, role) {
  const name = insPick(m, ['fullName', 'names', 'name'], 'Unknown name');
  const ok = insTruth(insPick(m, ['isEligible', 'eligible'], false));
  const status = insPick(m, ['status', 'eligibilityStatus']);
  const kv = [
    ['Document', insPick(m, ['documentNumber', 'nid', 'identifier', 'cardNumber'])],
    ['Gender', insPick(m, ['gender', 'sex'])],
    ['DOB', insPick(m, ['dateOfBirth', 'dob'])],
    ['Relationship', insPick(m, ['relationship', 'relation', 'memberType', 'dependentType'])],
    ['Patient ID', insPick(m, ['patientId', 'patientID', 'id'])],
    ['Coverage start', insPick(m, ['eligibilityStartDate', 'startDate'])],
    ['Coverage end', insPick(m, ['eligibilityEndDate', 'endDate'])],
    ['Gov sponsored', m?.isGovernmentSponsored !== undefined ? String(m.isGovernmentSponsored) : ''],
  ].filter(x => x[1] !== '' && x[1] != null);
  return `<div style="border:1px solid #e2e8f0;border-radius:12px;padding:12px;background:#fff;">
    <div style="display:flex;justify-content:space-between;gap:10px;align-items:flex-start;">
      <div><div style="font-weight:800;color:#0f172a;">${esc(name)}</div>
        <div style="font-size:11.5px;color:#64748b;">${kv.slice(0, 3).map(x => esc(x[1])).join(' · ')}</div></div>
      <div style="text-align:right;flex:none;">
        <span style="display:inline-flex;padding:4px 10px;border-radius:999px;font-size:12px;font-weight:700;border:1px solid ${ok ? '#86efac' : '#fca5a5'};background:${ok ? '#f0fdf4' : '#fef2f2'};color:${ok ? '#15803d' : '#be123c'};">${ok ? '✓ Eligible' : '✗ Not eligible'}</span>
        ${status ? `<div style="font-size:11px;color:#64748b;margin-top:4px;">${esc(status)}</div>` : ''}
        ${role ? `<div style="font-size:10px;color:#475569;margin-top:4px;border:1px solid #e2e8f0;border-radius:999px;display:inline-block;padding:2px 8px;">${esc(role)}</div>` : ''}
      </div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:4px 14px;font-size:12px;margin-top:8px;border-top:1px dashed #e2e8f0;padding-top:8px;">
      ${kv.map(([k, v]) => `<div><span style="color:#64748b;">${k}:</span> ${esc(v)}</div>`).join('')}
    </div></div>`;
}
function insOtpCard() {
  if (!_insOtpCtx?.identifier) return '';
  return `<div style="border:1px solid #fde68a;border-radius:12px;padding:12px;background:#fffbeb;">
    <div style="font-weight:800;color:#0f172a;margin-bottom:4px;">🔐 OTP Verification (MMI)</div>
    <div style="font-size:12px;color:#64748b;margin-bottom:8px;">Enter the OTP received on the phone for ID: <b>${esc(_insOtpCtx.identifier)}</b></div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <input id="insOtpInput" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter OTP" style="width:180px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
      <button type="button" class="btn btn-primary" onclick="insOtpVerify()">Verify</button>
    </div>
    <div id="insOtpResult" style="margin-top:8px;font-size:12px;"></div></div>`;
}
function insRenderModal(title, resp) {
  const body = document.getElementById('insEligBody');
  if (!body) return;
  document.getElementById('insEligTitle').textContent = title;
  const success = resp && resp.success !== false;
  const msg = resp?.message || resp?.msg || '';
  let html = `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${esc(msg)}</div>`;
  if (!success) {
    body.innerHTML = html + `<div style="padding:10px 12px;border:1px solid #fca5a5;background:#fef2f2;border-radius:10px;color:#be123c;font-weight:700;">Request failed - ${esc(msg || 'Unknown error')}</div>`;
    document.getElementById('insEligModal').style.display = 'flex';
    return;
  }
  const { household, dependents } = insHousehold(resp);
  const msel = document.getElementById('regInsMember');
  if (msel) {
    window._insMembers = [household, ...dependents].filter(Boolean);
    msel.innerHTML = '<option value="">-- Select Member --</option>';
    window._insMembers.forEach((m, i) => {
      const opt = document.createElement('option');
      const full = String(insPick(m, ['fullName', 'names', 'name'], '')).trim().split(/\s+/).filter(Boolean);
      opt.value = insPick(m, ['patientId', 'id'], String(i));
      opt.textContent = full.join(' ') || ('Member ' + (i + 1));
      opt.dataset.firstName = full.slice(1).join(' ') || full[0] || '';
      opt.dataset.lastName = full[0] || '';
      opt.dataset.gender = insPick(m, ['gender', 'sex'], '');
      opt.dataset.dob = insPick(m, ['dateOfBirth', 'dob'], '');
      opt.dataset.document = insPick(m, ['documentNumber', 'nid'], '');
      opt.dataset.type = i === 0 ? 'HEAD' : '';
      if (i === 0) opt.dataset.insuranceNumber = insPick(m, ['documentNumber', 'identifier', 'cardNumber'], '');
      msel.appendChild(opt);
    });
  }
  if (household) html += `<div style="font-size:11px;font-weight:900;color:#1d4ed8;text-transform:uppercase;letter-spacing:.06em;margin:8px 0 6px;">Household / Principal</div><div style="display:grid;gap:10px;">${insCard(household, 'Household')}${insOtpCard()}</div>`;
  else { const oc = insOtpCard(); if (oc) html += `<div style="display:grid;gap:10px;">${oc}</div>`; }
  html += dependents.length
    ? `<div style="font-size:11px;font-weight:900;color:#1d4ed8;text-transform:uppercase;letter-spacing:.06em;margin:12px 0 6px;">Dependents <span style="color:#64748b;font-weight:600;">${dependents.length} member(s)</span></div><div style="display:grid;gap:10px;">${dependents.map(d => insCard(d, 'Dependent')).join('')}</div>`
    : `<div style="margin-top:10px;font-size:12px;color:#64748b;">No dependents were returned in the response.</div>`;
  body.innerHTML = html;
  document.getElementById('insEligModal').style.display = 'flex';
}
function closeInsEligModal() { const m = document.getElementById('insEligModal'); if (m) m.style.display = 'none'; }
async function regInsCheck() {
  const ins = document.getElementById('regInsurance')?.value || '';
  const type = INS_SCHEME[ins] || '';
  const num = (document.getElementById('regIdentifier')?.value.trim() || document.getElementById('regInsNumber')?.value.trim() || '');
  const st = document.getElementById('regInsStatus');
  if (!type) { st.style.color = '#be123c'; st.textContent = 'Eligibility check applies to musa (CBHI), rssb (RAMA) or mmi insurance.'; return; }
  if (!num) { st.style.color = '#be123c'; st.textContent = ins === 'musa' ? 'Enter the Head of Household identifier first.' : ins === 'rssb' ? 'Enter the RSSB Card ID first.' : 'Enter the member/card number first.'; return; }
  try {
    if (_fosaid === null) { const f = await api('fosaid'); _fosaid = f.fosaid || ''; }
    if (!_fosaid) { st.style.color = '#be123c'; st.textContent = 'FOSA not configured - the facility code is missing in the system.'; return; }
    st.style.color = '#64748b'; st.textContent = 'Checking eligibility…';
    const ctl = new AbortController(); const tm = setTimeout(() => ctl.abort(), 45000);
    const j = await fetch('../app/api/insurance_eligibility.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify({ insuranceType: type, identifier: num, fosaid: _fosaid, sendOTP: true }), signal: ctl.signal
    }).then(r => r.json().catch(() => null)).finally(() => clearTimeout(tm));
    _insOtpCtx = type === 'mmi' ? { identifier: num } : null;
    insRenderModal(type.toUpperCase() + ' Eligibility Result', j || { success: false, message: 'Invalid response' });
    const { household } = insHousehold(j || {});
    const elig = household ? insPick(household, ['isEligible', 'eligible'], null) : null;
    const ok = insTruth(elig);
    if (elig !== null) {
      st.style.color = ok ? '#15803d' : '#be123c';
      st.textContent = ok ? '✓ Insurance ELIGIBLE - member details above.' : '⛔ Insurance NOT eligible - member details above.';
      const ie = document.getElementById('regInsEligible');   // PrEP - carries into Eligibility screening
      if (ie) { ie.value = ok ? 'Y' : 'N'; regReq(); }
    } else {
      st.style.color = '#64748b'; st.textContent = 'Result shown in the dialog - see member cards.';
    }
    window._regInsResult = { insurance: ins, scheme: type, number: num, eligible: ok };
  } catch (e) { st.style.color = '#be123c'; st.textContent = 'Eligibility check failed: ' + e.message; }
}
async function insOtpVerify() {
  const code = document.getElementById('insOtpInput')?.value.trim() || '';
  const box = document.getElementById('insOtpResult');
  if (!code) { if (box) box.innerHTML = '<span style="color:#be123c;">Enter the OTP from the phone.</span>'; return; }
  try {
    box.innerHTML = '<span style="color:#64748b;">Verifying OTP…</span>';
    const j = await fetch('../app/api/otp_verification.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ insuranceType: 'mmi', identifier: _insOtpCtx.identifier, otpCode: code, fosaid: _fosaid })
    }).then(r => r.json().catch(() => null));
    const fail = !j || j.success === false;
    box.innerHTML = fail
      ? `<span style="color:#be123c;font-weight:700;">OTP verification failed - ${esc(j?.message || j?.error || 'Unknown error')}</span>`
      : `<span style="color:#15803d;font-weight:700;">✓ OTP verified - ${esc(j?.message || 'Verification successful')}</span>`;
    if (!fail && (j.data || j.result || j.payload)) insRenderModal('MMI Verification Result', j);
  } catch (e) { box.innerHTML = `<span style="color:#be123c;">OTP verification failed: ${esc(e.message)}</span>`; }
}
function regToggleSearch() {
  const p = document.getElementById('regSearchPane');
  const on = p.style.display !== 'none';
  p.style.display = on ? 'none' : 'block';
  document.getElementById('regSearchToggle').textContent = on ? '🔍 Search instead' : '✎ Register instead';
  if (!on) document.getElementById('regSearchBox').focus();
}
let regSearchT;
function regSearchType() {
  clearTimeout(regSearchT);
  regSearchT = setTimeout(async () => {
    const q = document.getElementById('regSearchBox').value.trim();
    const box = document.getElementById('regSearchResults');
    if (q.length < 2) { box.style.display = 'none'; return; }
    try {
      const j = await api('patients-search&q=' + encodeURIComponent(q));
      const rows = (j.data && j.data.rows) || j.rows || j.worklist || j.data || [];
      box.innerHTML = rows.length ? rows.map(r => `<div class="reg-search-item" style="padding:8px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;" onclick='regPick(${JSON.stringify(r).replaceAll("'", "&#39;")})'><b>${esc(r.full_name || r.client_name || r.patient_name || '')}</b> <small style="color:#64748b;">${esc(r.patient_code || r.uic || '')} ${esc(r.phone || '')}</small></div>`).join('') : '<div style="padding:10px;color:#94a3b8;font-size:12px;">No match - continue registration below.</div>';
      box.style.display = 'block';
    } catch (e) { box.innerHTML = '<div style="padding:10px;color:#94a3b8;font-size:12px;">Search unavailable.</div>'; box.style.display = 'block'; }
  }, 350);
}
function regPick(r) {
  const full = r.full_name || r.client_name || r.patient_name || '';
  const parts = full.split(/\s+/);
  document.getElementById('regFirst').value = parts[0] || '';
  document.getElementById('regLast').value = parts.slice(1).join(' ');
  document.getElementById('regPhone').value = r.phone || r.tel || '';
  // Existing Medisoft client - backfill identifiers so UPID/NIDA are never left empty
  const nid = r.national_id || r.nida || '';
  if (nid) {
    document.getElementById('regNida').value = nid;
    if (!document.getElementById('regUpid').value) document.getElementById('regUpid').value = r.upid || '';
    if (nid.replace(/\D/g, '').length >= 15) {
      document.getElementById('regUpidState').textContent = 'Existing client - fetching registry UPID…';
      regNidaLookup();
    }
  } else if (r.upid && !document.getElementById('regUpid').value) {
    document.getElementById('regUpid').value = r.upid;
  }
  // DOB - patients.age stores the birth date
  const dob = regDobFill(r.date_of_birth || r.dob || r.age || '');
  const sex = String(r.sex || r.gender || '').toUpperCase();
  if (sex.startsWith('M') || sex === '1') { const rb = document.querySelector('[name="regsex"][value="Male"]'); if (rb) rb.checked = true; }
  else if (sex.startsWith('F') || sex === '2') { const rb = document.querySelector('[name="regsex"][value="Female"]'); if (rb) rb.checked = true; }
  // Patient code / MRN = the Medisoft client id (patients.patient_id)
  const mid = parseInt(r.patient_id || r.client_id || r.medisoft_id || r.id || 0, 10);
  if (mid > 0) {
    document.getElementById('regCode').value = mid;
    document.getElementById('regCodeState').textContent = 'Existing Medisoft client ID';
    window._regExisting = { mpid: mid, name: full };
  } else { window._regExisting = null; }
  document.getElementById('regSearchPane').style.display = 'none';
  document.getElementById('regSearchToggle').textContent = '🔍 Search instead';
  const eligFail = regVmmcEligibility();
  if (mid > 0 && !eligFail) {
    regErr('✔ Existing Medisoft client (ID ' + mid + ') - Save sends them to the Worklist, no new identifier is created.');
  } else if (mid > 0 && eligFail) {
    regErr(eligFail === 'sex'
      ? '⛔ Existing client is female - not eligible for the VMMC programme (males only).'
      : '⛔ Existing client is outside the 10-49 year target - not eligible for the VMMC programme.');
  } else {
    regErr('Existing patient preloaded - verify the fields then Save to post to the worklist.');
  }
  regReq();
}
function regIdDocChange() {
  const t = document.querySelector('#regIdDoc input:checked').value;
  const btn = document.getElementById('regNidaBtn');
  btn.disabled = false;
  btn.textContent = t === 'national_id' ? 'NIDA' : (t === 'passport' ? 'Lookup' : 'Generate');
  const lbl = document.getElementById('regNidaLabel');
  if (lbl) lbl.innerHTML = (t === 'national_id' ? 'National ID (16 digits)' : t === 'passport' ? 'Passport number' : 'Document number (optional)') + (t === 'other' ? '' : ' <span class="required">*</span>');
  const nidaEl = document.getElementById('regNida');
  nidaEl.placeholder = t === 'national_id' ? '1XXXXXXXXXXXXXXX' : (t === 'passport' ? 'Passport number' : 'Document number');
  nidaEl.inputMode = t === 'national_id' ? 'numeric' : 'text';
  nidaEl.required = t !== 'other';
  if (t === 'national_id' && /^(TP\d{6,}|TMP-)/.test(document.getElementById('regUpid').value)) {
    document.getElementById('regUpid').value = ''; document.getElementById('regUpidState').textContent = '';
  }
  regReq();
}
/* Rwanda NIDA (16 digits): [status][YYYY birth year][sex: 8=male / 7=female][serial…]
   Birth year + sex are encoded in the number itself - fill them immediately,
   the registry's full date of birth still overrides the year when it returns one. */
function regNidaDerive() {
  const t = document.querySelector('#regIdDoc input:checked')?.value || 'national_id';
  if (t !== 'national_id') return;
  const nid = (document.getElementById('regNida').value || '').replace(/\D/g, '');
  if (nid.length !== 16) return;
  const y = nid.slice(1, 5), sx = nid[5];
  const yEl = document.getElementById('regDobY');
  if (yEl && !yEl.value && +y >= 1920 && +y <= new Date().getFullYear()) yEl.value = y;
  if (!document.querySelector('[name="regsex"]:checked')) {
    const rb = document.querySelector(`[name="regsex"][value="${sx === '8' ? 'Male' : sx === '7' ? 'Female' : ''}"]`);
    if (rb) rb.checked = true;
  }
}
function regNidaTyped() {
  const t = document.querySelector('#regIdDoc input:checked')?.value || 'national_id';
  if (t === 'national_id') {
    const v = document.getElementById('regNida').value.replace(/\D/g, '');
    if (v.length === 16) { regNidaDerive(); regNidaLookup(); }
    else document.getElementById('regUpidState').textContent = '';
  }
}
// Citizen photo from the National ID Registry (base64) - like Medisoft registration
function regCitizenPhoto(b64) {
  const w = document.getElementById('regCitizenPhoto');
  const img = document.getElementById('regCitizenPhotoImg');
  if (!w || !img) return;
  b64 = String(b64 || '').trim();
  if (!b64) { w.style.display = 'none'; img.removeAttribute('src'); return; }
  img.src = b64.startsWith('data:') ? b64 : ('data:image/jpeg;base64,' + b64);
  w.style.display = '';
}
async function regNidaLookup() {
  const docType = document.querySelector('#regIdDoc input:checked')?.value || 'national_id';
  const hieType = { national_id: 'NID', passport: 'PASSPORT', other: 'TEMPID' }[docType] || 'NID';
  const raw = document.getElementById('regNida').value.trim();
  const docNum = docType === 'national_id' ? raw.replace(/\D/g, '') : raw;
  if (docType === 'national_id' && docNum.length < 15) { regErr('Enter a complete 15/16-digit National ID.'); return; }
  if (docType !== 'national_id' && docType !== 'other' && !docNum) { regErr('Enter the document number first.'); return; }
  const token = ++upidToken;
  regNidaDerive();
  regCitizenPhoto('');
  document.getElementById('regUpidState').textContent = docType === 'other' ? 'Generating UPID…' : 'Checking registry…';
  try {
    const j = await api('upid-gen&document_number=' + encodeURIComponent(docNum) + '&document_type=' + encodeURIComponent(hieType));
    if (token !== upidToken) return;
    const d = j.citizen || {};
    regCitizenPhoto(d.photo || '');
    document.getElementById('regUpid').value = j.upid || '';
    document.getElementById('regUpidState').textContent = j.source === 'registry'
      ? 'From registry' : 'Temporary UPID (registry not found)';
    document.getElementById('regUpidBadgeVal').textContent = j.source === 'registry' ? 'Registry' : 'temp';
    if (d.surname || d.post_names || d.full_name || d.surName || d.postNames) {
      const ln = d.surname || d.surName || d.family_name || '', fn = d.post_names || d.postNames || d.first_name || '';
      if (!fn && !ln && d.full_name) { const p = d.full_name.split(/\s+/); document.getElementById('regFirst').value = p[0] || ''; document.getElementById('regLast').value = p.slice(1).join(' '); }
      else { if (fn) document.getElementById('regFirst').value = fn; if (ln) document.getElementById('regLast').value = ln; }
      regErr('');
    } else if (j.source === 'temp') {
      regErr(j.lookupError
        ? 'Registry lookup: ' + j.lookupError + ' - a temporary Medisoft UPID was generated.'
        : 'Not found in the registry - a temporary Medisoft UPID was generated.');
    }
    // Sex + date of birth from the registry (filled independently of names)
    const g = String(d.sex || d.gender || '').trim().toLowerCase();
    if (/^m/.test(g)) { const r = document.querySelector('input[name="regsex"][value="Male"]'); if (r) r.checked = true; }
    else if (/^f/.test(g)) { const r = document.querySelector('input[name="regsex"][value="Female"]'); if (r) r.checked = true; }
    regDobFill(d.date_of_birth || d.dateOfBirth || d.dob || d.birthDate || '');
  } catch (e) { document.getElementById('regUpidState').textContent = 'Lookup unavailable'; }
  regReq();
}
const DISTRICT_PROVINCE = { Gasabo: 'Kigali City', Kicukiro: 'Kigali City', Nyarugenge: 'Kigali City' };
function locRows(j) {
  const list = j.items || j.data || j.districts || j.sectors || j.cells || j.villages || j;
  return (Array.isArray(list) ? list : []).map(x => ({ id: x.id ?? x.district_id ?? x.sector_id ?? x.cell_id ?? x.village_id ?? x, name: x.name ?? x.district ?? x.sector ?? x.cell ?? x.village ?? x, province: x.province || '' })).filter(x => x.name);
}
async function loadLocations() {
  const d = document.getElementById('regDistrict');
  if (d.dataset.loaded) return;
  try {
    const rows = locRows(await api('locations&level=districts'));
    window._regDistrictRows = rows; // province per district - auto-fills Province
    d.innerHTML = '<option value="">Select district</option>' + rows.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
    if (!rows.length) throw 0;
    d.dataset.loaded = '1';
  } catch (e) {
    d.innerHTML += ['Gasabo','Kicukiro','Nyarugenge'].map(n => `<option>${n}</option>`).join('');
  }
}
const locName = (id) => { const s = document.getElementById(id); return s.options[s.selectedIndex]?.text || ''; };
async function locFill(level, parentParam, parentId, sel, empty) {
  const el = document.getElementById(sel);
  el.innerHTML = `<option value="">${empty}</option>`;
  if (!parentId || isNaN(+parentId)) return;
  try {
    const rows = locRows(await api(`locations&level=${level}&${parentParam}=${parentId}`));
    el.innerHTML = `<option value="">Select ${level.replace(/s$/, '')}</option>` + rows.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join('');
  } catch (e) { /* leave empty */ }
}
function regDistrictChange() {
  const id = document.getElementById('regDistrict').value;
  const row = (window._regDistrictRows || []).find(r => String(r.id) === String(id));
  const prov = (row?.province || DISTRICT_PROVINCE[locName('regDistrict')] || '');
  document.getElementById('regProvince').value = /^kigali$/i.test(prov) ? 'Kigali City' : (prov || '-');
  locFill('sectors', 'district_id', id, 'regSector', '- select district first -');
  ['regCell','regVillage'].forEach(i => document.getElementById(i).innerHTML = '<option value="">- select sector first -</option>');
  regReq();
}
function regSectorChange() { locFill('cells', 'sector_id', document.getElementById('regSector').value, 'regCell', '- select sector first -'); document.getElementById('regVillage').innerHTML = '<option value="">- select cell first -</option>'; regReq(); }
function regCellChange() { locFill('villages', 'cell_id', document.getElementById('regCell').value, 'regVillage', '- select cell first -'); regReq(); }
function regDobSet() { regReq(); }
async function loadFacilities() {
  const sel = document.getElementById('regFacility');
  if (sel.dataset.loaded) return;
  try {
    const j = await api('facilities');
    sel.innerHTML = '<option value="">Select facility</option>' + (j.facilities || []).map(f => `<option value="${f.id}">${esc(f.name)}</option>`).join('');
    sel.dataset.loaded = '1';
  } catch (e) { /* keep default */ }
}
function openRegisterModal() {
  document.getElementById('regModal').classList.add('open');
  regSuccessHide();
  window._regExisting = null;
  regCitizenPhoto('');
  regErr(''); regReq(); loadFacilities(); loadLocations(); regInsuranceChange();
  if (!document.getElementById('regCode').value) regenCode();
  if (!document.getElementById('regEnrollDate').value) document.getElementById('regEnrollDate').value = today();
}
function closeRegisterModal() { document.getElementById('regModal').classList.remove('open'); }
/* Disability radios: Yes reveals the multi-select types; 'Autres' reveals the specify input */
function regDisabilityChange() {
  const yes = document.querySelector('[name="regdisability"]:checked')?.value === 'Yes';
  const box = document.getElementById('regDisabilityTypes');
  if (box) box.style.display = yes ? '' : 'none';
  const oth = document.querySelector('.regdistype[value="Autres/Other"]');
  const inp = document.getElementById('regDisabilityOther');
  if (inp) inp.style.display = (yes && oth && oth.checked) ? '' : 'none';
}
/* Serialize the registration disability answer for the payload */
function regDisability() {
  const yes = document.querySelector('[name="regdisability"]:checked')?.value === 'Yes';
  if (!yes) return 'No';
  const types = [...document.querySelectorAll('.regdistype:checked')].map(i => i.value);
  const spec = (document.getElementById('regDisabilityOther')?.value || '').trim();
  const oi = types.findIndex(t => /Autres|Other/i.test(t));
  if (oi >= 0 && spec) types[oi] = 'Autres/Other - ' + spec;
  return types.length ? 'Yes: ' + types.join('; ') : 'Yes';
}
async function saveClient(ev) {
  if (ev) ev.preventDefault();
  if (!regReq()) { regErr('Please complete all required fields (marked *).'); return false; }
  // VMMC programme: males only, aged 10-49 years (MoH/RBC target group)
  const eligFail = regVmmcEligibility();
  if (eligFail === 'sex') { regErr('⛔ Not eligible for VMMC - the programme is for MALE clients only.'); return false; }
  if (eligFail === 'age') { regErr('⛔ Not eligible for VMMC - the target is males aged 10-49 years.'); return false; }
  regErr('');
  const sex = document.querySelector('[name="regsex"]:checked')?.value || '';
  const first = document.getElementById('regFirst').value.trim(), last = document.getElementById('regLast').value.trim();
  try {
    // Existing Medisoft client → send to the worklist only; no new identifier is created
    // (guarded: still valid only while regCode carries that Medisoft id)
    if (window._regExisting && window._regExisting.mpid
        && String(document.getElementById('regCode').value.trim()) === String(window._regExisting.mpid)) {
      const j = await api('worklist/add', { method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ clientId: window._regExisting.mpid, name: `${first} ${last}`.trim(),
          nida: document.getElementById('regNida').value.trim(), upid: document.getElementById('regUpid').value.trim(),
          sex, dob: regDob(), phone: document.getElementById('regPhone').value, disability: regDisability() }) });
      window._lastRegClient = { name: window._regExisting.name || `${first} ${last}`.trim(), mrn: String(window._regExisting.mpid),
        medisoftId: window._regExisting.mpid, upid: document.getElementById('regUpid').value.trim(), sex, dob: regDob(), phone: document.getElementById('regPhone').value,
        nida: document.getElementById('regNida').value, district: locName('regDistrict'), sector: locName('regSector'),
        cell: locName('regCell'), village: locName('regVillage'), registrationDate: document.getElementById('regEnrollDate').value };
      document.getElementById('regSuccessTitle').textContent = 'Existing client found';
      document.getElementById('regSuccessName').textContent = window._lastRegClient.name;
      document.getElementById('regSuccessMrn').textContent = window._regExisting.mpid;
      document.getElementById('regSuccessSub').textContent = j.already
        ? `Already on today's worklist - ticket #${j.ticket}.`
        : `Sent to today's VMMC worklist - ticket #${j.ticket}. No new identifier created.`;
      document.getElementById('regForm').style.display = 'none';
      document.getElementById('regSuccess').style.display = 'block';
      document.getElementById('regForm').reset();
      regDisabilityChange();
      document.getElementById('regCode').value = ''; document.getElementById('regUpid').value = '';
      window._regExisting = null;
      await loadClients(); loadWorklist();
      return false;
    }
    const j = await api('register-client', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        fullName: `${first} ${last}`.trim(), firstName: first, lastName: last,
        patientCode: document.getElementById('regCode').value.trim(),
        upid: document.getElementById('regUpid').value.trim(),
        sex, dob: regDob(), phone: document.getElementById('regPhone').value,
        nationalId: document.getElementById('regNida').value,
        idDocType: document.querySelector('#regIdDoc input:checked').value,
        country: document.getElementById('regCountry').value,
        nationality: document.getElementById('regNationality').value,
        facilityId: document.getElementById('regFacility').value,
        province: document.getElementById('regProvince').value,
        district: locName('regDistrict'),
        sector: locName('regSector'),
        cell: locName('regCell'),
        village: locName('regVillage'),
        adminDistrictId: document.getElementById('regDistrict').value,
        adminSectorId: document.getElementById('regSector').value,
        adminCellId: document.getElementById('regCell').value,
        adminVillageId: document.getElementById('regVillage').value,
        enrollmentDate: document.getElementById('regEnrollDate').value,
        insurance: document.getElementById('regInsurance').value,
        identifier: document.getElementById('regIdentifier').value.trim(),
        cbhiNida: document.getElementById('regCbhiNida').value.trim(),
        chefHousehold: document.getElementById('regChef').value.trim(),
        zone: document.getElementById('regZone').value,
        disabilityMusa: document.getElementById('regDisabilityCb').checked ? 1 : 0,
        prisonerFlag: document.getElementById('regPrisonerCb').checked ? 1 : 0,
        departement: document.getElementById('regDepartement').value.trim(),
        serie: document.getElementById('regSerie').value.trim(),
        adherent: document.getElementById('regAdherent').value.trim(),
        percentage: document.getElementById('regPercentage').value,
        station: document.getElementById('regStation').value,
        insuranceNumber: document.getElementById('regInsNumber').value.trim(),
        marital: document.getElementById('regMarital').value,
        fatherName: document.getElementById('regFather').value.trim(),
        motherName: document.getElementById('regMother').value.trim(),
        guardianName: document.getElementById('regGuardian').value.trim(),
        spouse: document.getElementById('regSpouse').value.trim(),
        beneficiary: document.getElementById('regBeneficiary').value.trim(),
        disability: regDisability(),
        careStatus: document.getElementById('regCareStatus').value,
        provider: document.getElementById('regProvider').value,
        nextAppointmentDate: document.getElementById('regNextAppt').value,
      })
    });
    const mrn = j.medisoftPatientId ? String(j.medisoftPatientId) : (j.patientCode || '');
    document.getElementById('regCode').value = mrn;
    document.getElementById('regCodeState').textContent = j.medisoftPatientId ? 'Medisoft client ID' : 'Auto-generated';
    // Show the Medisoft client ID on a success screen inside the modal
    window._lastRegClient = {
      name: `${first} ${last}`.trim(), mrn, medisoftId: j.medisoftPatientId || '',
      upid: j.upid || document.getElementById('regUpid').value.trim(),
      sex, dob: regDob(), phone: document.getElementById('regPhone').value,
      nida: j.nida || document.getElementById('regNida').value,
      district: locName('regDistrict'), sector: locName('regSector'),
      cell: locName('regCell'), village: locName('regVillage'),
      registrationDate: document.getElementById('regEnrollDate').value,
    };
    document.getElementById('regSuccessTitle').textContent = j.existing ? 'Existing client found' : 'Client registered';
    document.getElementById('regSuccessName').textContent = window._lastRegClient.name;
    document.getElementById('regSuccessMrn').textContent = mrn || '-';
    document.getElementById('regSuccessSub').textContent = j.worklistTicket ? 'Posted to today\u2019s VMMC worklist.' : 'Registration complete.';
    document.getElementById('regForm').style.display = 'none';
    document.getElementById('regSuccess').style.display = 'block';
    document.getElementById('regForm').reset();
    regDisabilityChange();
    document.getElementById('regCode').value = ''; document.getElementById('regUpid').value = '';
    window._regExisting = null;
    await loadClients(); loadWorklist();
  } catch (e) { regErr(e.message); }
  return false;
}
function regSuccessHide() {
  document.getElementById('regSuccess').style.display = 'none';
  document.getElementById('regForm').style.display = '';
}
function regSuccessAnother() { regSuccessHide(); openRegisterModal(); }
async function regSuccessVisit() {
  const c = window._lastRegClient || {};
  regSuccessHide();
  closeRegisterModal();
  showPage('visit');
  await loadClients();
  // Resolve the just-registered client (full record with sex/dob/phone/address)
  let found = c.medisoftId ? state.clients.find(x => String(x.medisoftId) === String(c.medisoftId)) : null;
  if (!found && c.upid) { found = state.clients.find(x => x.uic === c.upid || x.upid === c.upid); }
  if (!found && c.name) { found = state.clients.find(x => x.name === c.name); }
  if (found) { pickVisitClient(found.key); return; }
  // Fallback: seed a client row from the registration fields (Part 1 needs this data regardless of medisoftId)
  const key = c.medisoftId ? 'MS-' + c.medisoftId : (c.upid || c.name);
  if (key) {
    state.clients.push({ key, uic: c.upid || key, name: c.name, sex: (c.sex || '').slice(0, 1).toUpperCase(), dob: c.dob || '', phone: c.phone || '',
      medisoftId: c.medisoftId || '', district: c.district || '', sector: c.sector || '', cell: c.cell || '', village: c.village || '',
      registrationDate: c.registrationDate || today(), nida: c.nida || '' });
    pickVisitClient(key);
  }
}
/* ─────────────── Pharmacy (dispense + store requisition - like medisoft pharmacy) ─────────────── */
let pharmCurView = 'dispense', pharmVisits = [], pharmSelKey = null;
function pharmView(v) { pharmCurView = v; renderPharm(); }
function loadPharm() {
  document.getElementById('pharmDay').value = document.getElementById('pharmDay').value || today();
  renderPharm();
}
async function renderPharm() {
  document.querySelectorAll('[data-pharmview]').forEach(b => {
    const on = b.dataset.pharmview === pharmCurView;
    b.classList.toggle('btn-primary', on); b.classList.toggle('btn-secondary', !on);
  });
  const host = document.getElementById('pharmBody');
  const date = document.getElementById('pharmDay').value || today();
  if (pharmCurView === 'dispense') { await pharmDispense(host, date); return; }
  // 'prescribe' moved to the VMMC Visit → Follow-up & outcome tab (rxModal)
  if (pharmCurView === 'request') { await pharmRequest(host); return; }
  if (pharmCurView === 'reports') { await pharmReports(host); return; }
  await pharmPending(host);
}
/* Dispense: queue of patients with med orders → confirm dispensing (like dispense.php) */
async function pharmDispense(host, date) {
  try {
    const j = await api(`pharm-queue&date=${date}`);
    pharmVisits = j.visits || [];
    if (!pharmVisits.length) { host.innerHTML = '<div class="empty-state">No med orders for this day.</div>'; return; }
    host.innerHTML = `<div style="display:grid;grid-template-columns:280px 1fr;gap:14px;align-items:start;">
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        ${pharmVisits.map(v => { const k = v.clientId + '|' + date; const open = v.rows.filter(r => r.done !== 2).length;
          return `<div onclick="pharmSelKey='${k}';renderPharm()" style="padding:10px 12px;border-bottom:1px solid #f1f5f9;cursor:pointer;${pharmSelKey === k ? 'background:#eff6ff;border-left:3px solid #2563eb;' : ''}">
            <b style="font-size:13px;">${esc(v.patient)}</b><div style="font-size:11px;color:#64748b;">${v.clientId} · ${v.rows.length} med${v.rows.length > 1 ? 's' : ''}${open ? '' : ' · dispensed'}</div></div>`; }).join('')}</div>
      <div id="pharmVisit" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;">
        <div class="empty-state">Pick a patient to dispense.</div></div></div>`;
    if (pharmSelKey) pharmVisitRender(date);
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
function pharmVisitRender(date) {
  const v = pharmVisits.find(x => x.clientId + '|' + date === pharmSelKey);
  if (!v) return;
  const open = v.rows.filter(r => r.done !== 2);
  document.getElementById('pharmVisit').innerHTML = `
    <div style="font-size:15px;font-weight:900;margin-bottom:10px;">${esc(v.patient)} - ${date}</div>
    ${open.length ? `<table class="data-table"><thead><tr><th>Medicine</th><th>Prescribed</th><th>Given</th><th>Price</th></tr></thead><tbody>
      ${open.map(r => `<tr><td><b>${esc(r.drug)}</b></td><td>${r.qty}</td>
        <td><input type="number" min="0" max="${r.qty}" value="${r.qty}" data-give="${r.orderId}" style="width:80px;padding:5px 8px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
        <td>${r.price}</td></tr>`).join('')}</tbody></table>
      <button class="btn btn-primary" style="margin-top:12px;" onclick="pharmConfirm('${v.clientId}','${date}')">✓ Confirm dispensing</button>`
    : '<div class="empty-state">All medicines dispensed.</div>'}
    ${v.rows.some(r => r.done === 2) ? `<div style="font-size:11px;color:#64748b;margin-top:10px;">Dispensed: ${v.rows.filter(r => r.done === 2).map(r => esc(r.drug)).join(', ')}</div>` : ''}`;
}
async function pharmConfirm(clientId, date) {
  const lines = [...document.querySelectorAll('#pharmVisit [data-give]')].map(el => ({ orderId: parseInt(el.dataset.give, 10), qty: parseInt(el.value || '0', 10) }));
  try {
    await api('pharm-dispense', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId, date, lines }) });
    toast('Dispensed'); await renderPharm();
  } catch (e) { toast(e.message, true); }
}
/* Prescribe: pick client + products → orders type=med (to the pharmacy queue)
   Now a small modal on the Follow-up & outcome tab (rxModal). */
let pharmRxClient = null, pharmRxItems = [];
function openRxModal() {
  document.getElementById('rxModal').style.display = 'flex';
  pharmRxItems = [];
  const c = currentVisitClient();
  pharmRxClient = c ? { name: c.name, id: c.medisoftId || '', uic: c.uic } : null;
  document.getElementById('pharmClientSel').textContent = c ? '✓ ' + c.name : '';
  document.getElementById('pharmClientBox').value = c ? c.name : '';
  document.getElementById('pharmClientRes').innerHTML = '';
  document.getElementById('pharmProdRes').innerHTML = '';
  pharmRxRender();
  document.getElementById('pharmProdBox').focus();
}
let pharmClientT, pharmProdT;
function pharmClientType(q) {
  clearTimeout(pharmClientT);
  pharmClientT = setTimeout(async () => {
    if (!state.clients.length) await loadClients();
    const list = state.clients.filter(c => (c.name + ' ' + c.uic + ' ' + (c.medisoftId || '')).toLowerCase().includes(q.toLowerCase())).slice(0, 8);
    window._pharmClients = {};
    document.getElementById('pharmClientRes').innerHTML = q.length > 1 ? list.map(c => {
      window._pharmClients[c.key] = c;
      return `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onmousedown="pharmPickClient('${c.key.replaceAll("'", '')}')"><b>${esc(c.name)}</b> <small>${esc(c.medisoftId || c.uic)}</small></div>`;
    }).join('') : '';
  }, 250);
}
function pharmPickClient(key) {
  const c = (window._pharmClients || {})[key]; if (!c) return;
  pharmRxClient = { name: c.name, id: c.medisoftId || '', uic: c.uic };
  document.getElementById('pharmClientSel').textContent = '✓ ' + c.name;
  document.getElementById('pharmClientRes').innerHTML = '';
}
function pharmProdType(q) {
  clearTimeout(pharmProdT);
  pharmProdT = setTimeout(async () => {
    if (q.trim().length < 2) { document.getElementById('pharmProdRes').innerHTML = ''; return; }
    try {
      const j = await api('pharm-products&q=' + encodeURIComponent(q.trim()));
      document.getElementById('pharmProdRes').innerHTML = (j.products || []).map(p =>
        `<div style="padding:6px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onclick='pharmRxItems.push({product:${p.id},name:${JSON.stringify(p.name)},qty:1});pharmRxRender();document.getElementById("pharmProdRes").innerHTML="";document.getElementById("pharmProdBox").value="";'>
          <b>${esc(p.name)}</b> <small style="color:#64748b;">counter ${p.qtty}${p.store !== null ? ' · store ' + p.store : ''}</small></div>`).join('');
    } catch (e) {}
  }, 300);
}
function pharmRxRender() {
  const el = document.getElementById('pharmRxList');
  if (el) el.innerHTML = pharmRxItems.length ? `<table class="data-table" style="margin:10px 0;"><thead><tr><th>Medicine</th><th>Qty</th><th>Dose / fois·jour</th><th>Duration / jours</th><th></th></tr></thead><tbody>${pharmRxItems.map((p, i) =>
    `<tr><td><b>${esc(p.name)}</b></td>
      <td><input type="number" min="1" value="${p.qty}" onchange="pharmRxItems[${i}].qty=+this.value" style="width:64px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><input placeholder="1cp × 3" value="${esc(p.dose || '')}" onchange="pharmRxItems[${i}].dose=this.value" style="width:90px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><input placeholder="90" value="${esc(p.duration || '')}" onchange="pharmRxItems[${i}].duration=this.value" style="width:70px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:7px;"/></td>
      <td><b style="color:#be123c;cursor:pointer;" onclick="pharmRxItems.splice(${i},1);pharmRxRender();">×</b></td></tr>`).join('')}</tbody></table>` : '';
}
async function pharmSendRx(date) {
  if (!pharmRxClient) { toast('Pick a client first', true); return; }
  if (!pharmRxItems.length) { toast('Add at least one medicine', true); return; }
  try {
    const j = await api('pharm-prescribe', { method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ clientId: pharmRxClient.id || 0, clientName: pharmRxClient.name, nida: pharmRxClient.uic, date, items: pharmRxItems }) });
    toast(`${j.prescribed} medicine(s) sent to the pharmacy queue`);
    pharmRxItems = []; pharmRxClient = null;
    const sel = document.getElementById('pharmClientSel'); if (sel) sel.textContent = '';
    const m = document.getElementById('rxModal'); if (m) m.style.display = 'none';
  } catch (e) { toast(e.message, true); }
}
/* Store requisition - request meds from the main pharmacy/store (req + req_code) */
let pharmReq = null;
async function pharmRequest(host) {
  try {
    const j = await api('pharm-req&action=current');
    pharmReq = j;
    const r = j.req || {};
    const locked = r.sent;
    host.innerHTML = `<div style="max-width:780px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
        <div><b style="font-size:15px;">Requisition #${esc(String(r.req_number || '-'))}</b>
          <span style="font-size:12px;color:#64748b;margin-left:8px;">${r.sent ? '✓ sent to store - awaiting confirmation' : 'Draft - not sent'}</span></div>
        ${!locked ? `<button class="btn btn-primary" onclick="pharmReqSend(${r.req_number})">Send to main store →</button>` : ''}</div>
      ${!locked ? `<div style="display:flex;gap:8px;margin-bottom:10px;position:relative;">
        <div style="flex:1;position:relative;"><input id="pharmReqProd" placeholder="Search medicine…" oninput="pharmReqProdType(this.value)" autocomplete="off" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
          <div id="pharmReqProdRes" style="position:absolute;top:100%;left:0;right:0;z-index:30;background:#fff;border:1px solid #e2e8f0;border-radius:0 0 8px 8px;max-height:200px;overflow:auto;display:none;"></div></div>
        <input id="pharmReqQty" type="number" min="1" placeholder="Qty" style="width:90px;padding:8px 10px;border:1px solid #cbd5e1;border-radius:8px;"/>
        <button class="btn btn-secondary" onclick="pharmReqAdd(${r.req_number})">+ Add line</button></div>` : ''}
      <table class="data-table"><thead><tr><th>Medicine</th><th>Counter qty</th><th>Ordered</th><th>${locked ? '' : ''}</th></tr></thead><tbody>
        ${(j.lines || []).map(l => `<tr><td><b>${esc(l.description || 'Product #' + l.prod_id)}</b></td><td>${l.counter_qty ?? l.prev_qtty}</td>
          <td>${locked ? l.order_qtty : `<input type="number" min="0" value="${l.order_qtty}" onchange="pharmReqUpdate(${r.req_number},${l.prod_id},+this.value)" style="width:80px;padding:4px 8px;border:1px solid #cbd5e1;border-radius:7px;"/>`}</td>
          <td>${!locked ? `<b style="color:#be123c;cursor:pointer;" onclick="pharmReqDel(${r.req_number},${l.prod_id})">×</b>` : ''}</td></tr>`).join('') || '<tr><td colspan="4" class="empty-state">No lines - search & add medicines to request from the store.</td></tr>'}</tbody></table></div>`;
    window._pharmReqProd = null;
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
let pharmReqProdT;
function pharmReqProdType(q) {
  clearTimeout(pharmReqProdT);
  const res = document.getElementById('pharmReqProdRes');
  pharmReqProdT = setTimeout(async () => {
    if (q.trim().length < 2) { res.style.display = 'none'; return; }
    try {
      const j = await api('pharm-products&q=' + encodeURIComponent(q.trim()));
      window._pharmReqProds = {};
      res.innerHTML = (j.products || []).map(p => {
        window._pharmReqProds[p.id] = p.name;
        return `<div style="padding:7px 10px;border-bottom:1px solid #f1f5f9;cursor:pointer;font-size:12.5px;" onmousedown="pharmReqPick(${p.id})">
          <b>${esc(p.name)}</b> <small style="color:#64748b;">counter ${p.qtty}${p.store !== null ? ' · store ' + p.store : ''}</small></div>`;
      }).join('');
      res.style.display = 'block';
    } catch (e) {}
  }, 300);
}
function pharmReqPick(id) {
  window._pharmReqProd = id;
  document.getElementById('pharmReqProd').value = (window._pharmReqProds || {})[id] || String(id);
  document.getElementById('pharmReqProdRes').style.display = 'none';
  document.getElementById('pharmReqQty').focus();
}
async function pharmReqAdd(num) {
  const qty = parseInt(document.getElementById('pharmReqQty').value || '0', 10);
  const pid = window._pharmReqProd || parseInt(document.getElementById('pharmReqProd').value.replace(/\D/g, ''), 10);
  if (!pid || !qty) { toast('Pick a medicine and enter a quantity', true); return; }
  try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'add', req_number: num, product: pid, qtty: qty }) }); window._pharmReqProd = null; renderPharm(); }
  catch (e) { toast(e.message, true); }
}
async function pharmReqDel(num, prod) { try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'remove', req_number: num, product: prod }) }); renderPharm(); } catch (e) { toast(e.message, true); } }
async function pharmReqUpdate(num, prod, qty) { try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'update', req_number: num, product: prod, qtty: qty }) }); } catch (e) { toast(e.message, true); } }
async function pharmReqSend(num) { if (!confirm('Send requisition #' + num + ' to the main store?')) return; try { await api('pharm-req', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'send', req_number: num }) }); toast('Sent to the store'); renderPharm(); } catch (e) { toast(e.message, true); } }
async function pharmPending(host) {
  try {
    const j = await api('pharm-req&action=pending');
    host.innerHTML = `<div class="table-wrap"><table class="data-table"><thead><tr><th>Requisition</th><th>Date</th><th>Comment</th><th>Lines</th><th>Status</th></tr></thead><tbody>
      ${(j.requisitions || []).map(r => `<tr><td><b>#${esc(String(r.req_number))}</b></td><td>${esc(r.date)}</td><td>${esc(r.comment || '')}</td><td>${r.lines}</td><td><span class="chip" style="background:#fef3c7;color:#92400e;">Sent - awaiting store</span></td></tr>`).join('') || '<tr><td colspan="5" class="empty-state">No requisitions sent.</td></tr>'}</tbody></table></div>`;
  } catch (e) { host.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
/* Pharmacy reports - same tabs as the dispense module (reports.php) */
let pharmRepTab = 'overview';
async function pharmReports(host) {
  const tabs = [['overview', 'Overview'], ['consumption', 'Consumption'], ['daily', 'Daily'], ['inventory', 'Inventory'], ['requisitions', 'Requisitions'], ['losses', 'Losses']];
  host.innerHTML = `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px;">
      ${tabs.map(([k, l]) => `<button class="btn ${pharmRepTab === k ? 'btn-primary' : 'btn-secondary'}" style="font-size:12px;padding:5px 12px;" onclick="pharmRepTab='${k}';renderPharm()">${l}</button>`).join('')}</div>
    <div id="pharmRepBody"><div class="empty-state">Loading…</div></div>`;
  const body = document.getElementById('pharmRepBody');
  try {
    if (pharmRepTab === 'overview') { body.innerHTML = pharmRepOverview(await api('pharm-report&tab=overview')); return; }
    if (pharmRepTab === 'consumption') { body.innerHTML = pharmRepCons(await api('pharm-report&tab=consumption')); return; }
    if (pharmRepTab === 'daily') { body.innerHTML = pharmRepDaily(await api('pharm-report&tab=daily')); return; }
    if (pharmRepTab === 'inventory') { body.innerHTML = pharmRepInv(await api('pharm-report&tab=inventory')); return; }
    if (pharmRepTab === 'requisitions') { body.innerHTML = pharmRepReqs(await api('pharm-report&tab=requisitions')); return; }
    body.innerHTML = pharmRepLoss(await api('pharm-report&tab=losses'));
  } catch (e) { body.innerHTML = `<div class="empty-state">${esc(e.message)}</div>`; }
}
function pharmRepOverview(j) {
  const o = j.overview || {};
  const cards = [['Ordered (month)', o.ordered], ['Handed over (month)', o.handed_over], ['Patients today', o.patients_today], ['Products', o.products], ['Low stock', o.low_stock], ['Out of stock', o.out_of_stock], ['Stock value (RWF)', Number(o.stock_value || 0).toLocaleString()], ['Pending requisitions', o.pending_req]];
  return `<div class="stat-grid">${cards.map(([l, v]) => `<div class="stat-card"><div class="stat-num">${v ?? 0}</div><div class="stat-lbl">${l}</div></div>`).join('')}</div>`;
}
function pharmRepCons(j) {
  const rows = j.rows || [];
  const tot = rows.reduce((s, r) => s + (parseFloat(r.amount) || 0), 0);
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${j.from} → ${j.to} · ${rows.length} medicines · total ${tot.toLocaleString()} RWF</div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th style="text-align:right;">Consumed</th><th style="text-align:right;">Handed</th><th style="text-align:right;">Amount</th><th style="text-align:right;">Stock</th><th style="text-align:right;">Stock value</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description)}</b></td><td style="text-align:right;">${r.qty}</td><td style="text-align:right;">${r.handed}</td><td style="text-align:right;">${Number(r.amount).toLocaleString()}</td><td style="text-align:right;${r.stock <= 0 ? 'color:#be123c;font-weight:700;' : ''}">${r.stock}</td><td style="text-align:right;">${Number((r.stock || 0) * (r.unityp || 0)).toLocaleString()}</td></tr>`).join('') || '<tr><td colspan="7" class="empty-state">No consumption in this period.</td></tr>'}</tbody></table></div>`;
}
function pharmRepDaily(j) {
  const rows = j.rows || [];
  const days = [...new Set(rows.map(r => r.d))].sort();
  const meds = {};
  rows.forEach(r => { (meds[r.description] = meds[r.description] || {})[r.d] = (meds[r.description][r.d] || 0) + (parseInt(r.qty, 10) || 0); });
  const body = Object.entries(meds).map(([m, d]) => `<tr><td><b>${esc(m)}</b></td>${days.map(dd => `<td style="text-align:center;${d[dd] ? '' : 'color:#e2e8f0;'}">${d[dd] || '·'}</td>`).join('')}<td style="text-align:right;"><b>${Object.values(d).reduce((a, b) => a + b, 0)}</b></td></tr>`).join('');
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">Units dispensed per medicine per day - ${esc(j.month)}</div>
    <div class="table-wrap" style="overflow-x:auto;"><table class="data-table"><thead><tr><th>Medicine</th>${days.map(d => `<th style="text-align:center;">${d.slice(8)}</th>`).join('')}<th style="text-align:right;">Total</th></tr></thead><tbody>${body || '<tr><td colspan="20" class="empty-state">No dispensing this month.</td></tr>'}</tbody></table></div>`;
}
function pharmRepInv(j) {
  const rows = j.rows || [];
  const tot = rows.reduce((s, r) => s + (parseFloat(r.val) || 0), 0);
  return `<div style="font-size:12px;color:#64748b;margin-bottom:8px;">${rows.length} medicines · total stock value ${tot.toLocaleString()} RWF</div>
    <div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th style="text-align:right;">Qty</th><th style="text-align:right;">Unit price</th><th style="text-align:right;">Value</th><th>Status</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description)}</b></td><td style="text-align:right;${r.qtty <= 0 ? 'color:#be123c;font-weight:700;' : r.qtty <= r.urg_qty ? 'color:#b45309;font-weight:700;' : ''}">${r.qtty}</td><td style="text-align:right;">${r.unit_price}</td><td style="text-align:right;">${Number(r.val).toLocaleString()}</td><td>${r.qtty <= 0 ? '<span class="chip off">Out</span>' : r.qtty <= r.urg_qty ? '<span class="chip" style="background:#fef3c7;color:#92400e;">Low</span>' : '<span class="chip">OK</span>'}</td></tr>`).join('') || '<tr><td colspan="6" class="empty-state">No products.</td></tr>'}</tbody></table></div>`;
}
function pharmRepReqs(j) {
  const rows = j.rows || [];
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>Requisition</th><th>Date</th><th>Comment</th><th>Lines</th><th>Units</th><th>Status</th></tr></thead><tbody>
    ${rows.map(r => `<tr><td><b>#${esc(String(r.req_number))}</b></td><td>${esc(r.date)}</td><td>${esc(r.comment || '')}</td><td>${r.lines}</td><td>${r.units}</td><td><span class="chip" style="background:#fef3c7;color:#92400e;">Sent</span></td></tr>`).join('') || '<tr><td colspan="6" class="empty-state">No confirmed requisitions.</td></tr>'}</tbody></table></div>`;
}
function pharmRepLoss(j) {
  const rows = j.rows || [];
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>#</th><th>Medicine</th><th>Qty lost</th><th>Reason / note</th><th>Date</th></tr></thead><tbody>
    ${rows.map((r, i) => `<tr><td class="muted">${i + 1}</td><td><b>${esc(r.description || 'Product #' + r.prod_id)}</b></td><td>${r.qtty ?? r.quantity ?? ''}</td><td>${esc(r.observation || r.reason || r.comment || '')}</td><td>${esc(r.date || '')}</td></tr>`).join('') || '<tr><td colspan="5" class="empty-state">No recorded losses.</td></tr>'}</tbody></table></div>`;
}
/* DOB selects: years 1920→current, months, days */
(function () {
  const y = document.getElementById('regDobY');
  for (let i = new Date().getFullYear(); i >= 1920; i--) y.innerHTML += `<option>${i}</option>`;
  const m = document.getElementById('regDobM');
  MONTHS.forEach((n, i) => m.innerHTML += `<option value="${i + 1}">${n}</option>`);
  const d = document.getElementById('regDobD');
  for (let i = 1; i <= 31; i++) d.innerHTML += `<option>${i}</option>`;
  ['regNida','regFirst','regLast'].forEach(id => document.getElementById(id).addEventListener('input', regReq));
  ['regFirst','regLast'].forEach(id => document.getElementById(id).addEventListener('input', regBenefitSet));
  document.querySelectorAll('[name="regsex"]').forEach(r => r.addEventListener('change', regReq));
})();

/* ─────────────── Header: user chip + language switch ─────────────── */
(async function hydrateHeader() {
  try {
    const j = await api('me');
    const u = j.data || {};
    const name = u.name || u.username || 'Medisoft user';
    document.getElementById('currentUserName').textContent = name;
    document.getElementById('currentUserRole').textContent = u.role || '---';
    document.getElementById('currentUserInitials').textContent = name.split(/\s+/).map(w => w[0]).join('').slice(0, 2).toUpperCase();
  } catch (e) {
    document.getElementById('currentUserName').textContent = 'Medisoft user';
    document.getElementById('currentUserRole').textContent = '---';
  }
})();
document.querySelectorAll('.lang-switch button').forEach(b =>
  b.addEventListener('click', () => {
    document.querySelectorAll('.lang-switch button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
  }));

document.addEventListener('click', (e) => {
  const box = document.getElementById('visitClientResults');
  if (box && !e.target.closest('#visitClientSearch') && !e.target.closest('#visitClientResults')) box.style.display = 'none';
});

/* ─────────────── Boot ─────────────── */
buildForm();
setPrepTabsVisible(false);
vmmcAlgoUpdate(); // initialise the RBC flowchart highlight (T1 = next step)
// Auto-save the visit form 2.5s after the last edit (any tab section)
document.getElementById('formSections').addEventListener('input', scheduleAutoSave);
document.getElementById('formSections').addEventListener('change', scheduleAutoSave);
document.getElementById('wlDate').value = today();
// Deep-link support: index.html#worklist opens that page directly
if (location.hash) { const p = location.hash.slice(1); if (document.getElementById('page-' + p)) showPage(p); }
loadRecords().then(() => { loadStats(); loadClients(); loadWorkConfig(); document.getElementById('regFrom').value = today().slice(0, 8) + '01'; document.getElementById('regTo').value = today(); });
