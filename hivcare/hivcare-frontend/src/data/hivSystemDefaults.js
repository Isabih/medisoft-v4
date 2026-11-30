import { ART_REGIMEN_OPTIONS } from '../workflows/medisoftWorkflows.js';

export const WEEKDAYS = [
  { key: 'sun', label: 'Sun', enabled: false },
  { key: 'mon', label: 'Mon', enabled: true },
  { key: 'tue', label: 'Tue', enabled: true },
  { key: 'wed', label: 'Wed', enabled: true },
  { key: 'thu', label: 'Thu', enabled: true },
  { key: 'fri', label: 'Fri', enabled: true },
  { key: 'sat', label: 'Sat', enabled: false }
];

export const DEFAULT_SCHEDULE = {
  clinicName: 'ARV Care & Treatment Clinic',
  days: WEEKDAYS,
  openTime: '07:30',
  closeTime: '17:00',
  lunchStart: '12:30',
  lunchEnd: '13:30'
};

export const DEFAULT_HOLIDAYS = [
  { id: 'h1', date: '2026-01-01', name: "New Year's Day · Umunsi w'Imyaka mishya", day: 'Thursday', type: 'National', enabled: true },
  { id: 'h2', date: '2026-01-02', name: 'Day after New Year', day: 'Friday', type: 'National', enabled: true },
  { id: 'h3', date: '2026-02-01', name: "National Heroes' Day · Umunsi w'Intwari", day: 'Sunday', type: 'National', enabled: true },
  { id: 'h4', date: '2026-03-20', name: 'Eid al-Fitr (estimated)', day: 'Friday', type: 'Religious', enabled: true },
  { id: 'h5', date: '2026-04-03', name: 'Good Friday', day: 'Friday', type: 'Religious', enabled: true },
  { id: 'h6', date: '2026-04-06', name: 'Easter Monday', day: 'Monday', type: 'Religious', enabled: true },
  { id: 'h7', date: '2026-04-07', name: 'Genocide against the Tutsi Memorial Day · Kwibuka', day: 'Tuesday', type: 'National', enabled: true },
  { id: 'h8', date: '2026-05-01', name: "Labour Day · Umunsi w'Umurimo", day: 'Friday', type: 'National', enabled: true },
  { id: 'h9', date: '2026-05-27', name: 'Eid al-Adha (estimated)', day: 'Wednesday', type: 'Religious', enabled: true },
  { id: 'h10', date: '2026-07-01', name: "Independence Day · Umunsi w'Ubwigenge", day: 'Wednesday', type: 'National', enabled: true },
  { id: 'h11', date: '2026-07-04', name: "Liberation Day · Umunsi wo Kubohorwa", day: 'Saturday', type: 'National', enabled: true },
  { id: 'h12', date: '2026-08-07', name: "Umuganura Day · Umunsi w'Umuganura", day: 'Friday', type: 'National', enabled: true },
  { id: 'h13', date: '2026-08-15', name: 'Assumption Day', day: 'Saturday', type: 'Religious', enabled: true },
  { id: 'h14', date: '2026-12-25', name: 'Christmas Day · Noheli', day: 'Friday', type: 'Religious', enabled: true },
  { id: 'h15', date: '2026-12-26', name: 'Boxing Day', day: 'Saturday', type: 'Religious', enabled: true }
];

const FORM_META = {
  'TDF/3TC/DTG': { strength: '300/300/50 mg', form: 'Tablet', line: 'First line', frequency: '1× daily' },
  'ABC/3TC + DTG': { strength: '600/300 + 50 mg', form: 'Tablet', line: 'First line', frequency: '1× daily' },
  'TDF/3TC/EFV': { strength: '300/300/600 mg', form: 'Tablet', line: 'First line', frequency: '1× daily (evening)' },
  'ABC/3TC + EFV': { strength: '600/300 + 600 mg', form: 'Tablet', line: 'First line', frequency: '1× daily (evening)' },
  'AZT/3TC/ATV/r': { strength: '300/150 + 300/100 mg', form: 'Tablet', line: 'Second line', frequency: '1× daily' },
  'AZT/3TC/LPV/r': { strength: '300/150 + 200/50 mg', form: 'Tablet', line: 'Second line', frequency: '2× daily' },
  'AZT/3TC/DTG': { strength: '300/150 + 50 mg', form: 'Tablet', line: 'Second line', frequency: '1× daily' },
  'TDF/3TC/ATV/r': { strength: '300/300 + 300/100 mg', form: 'Tablet', line: 'Second line', frequency: '1× daily' },
  'TDF/3TC/LPV/r': { strength: '300/300 + 200/50 mg', form: 'Tablet', line: 'Second line', frequency: '2× daily' },
  'ABC/3TC/ATV/r': { strength: '600/300 + 300/100 mg', form: 'Tablet', line: 'Second line', frequency: '1× daily' },
  'ABC/3TC/LPV/r': { strength: '600/300 + 200/50 mg', form: 'Tablet', line: 'Second line', frequency: '2× daily' },
  'DRV/r + DTG + optimized NRTIs': { strength: '600/100 + 50 mg', form: 'Pack', line: 'Third line', frequency: '2× daily' },
  'RAL/ETV/DRV/r': { strength: 'Specialist', form: 'Pack', line: 'Third line', frequency: 'Per protocol' },
  'AZT + NVP': { strength: '300 + 200 mg', form: 'Tablet', line: 'PMTCT / infant', frequency: '2× daily' },
  'AZT + 3TC + NVP': { strength: 'Pediatric', form: 'Suspension', line: 'PMTCT / infant', frequency: '2× daily' },
  'NVP prophylaxis': { strength: '10 mg/mL', form: 'Suspension', line: 'PMTCT', frequency: 'Daily' },
  'Cotrimoxazole': { strength: '960 mg', form: 'Tablet', line: 'CTX prophylaxis', frequency: '1× daily' }
};

export const DEFAULT_FORMULARY = [
  ...ART_REGIMEN_OPTIONS.filter((drug) => drug !== 'Other / specialist regimen').map((drug, index) => ({
    id: `arv-${index + 1}`,
    drug,
    strength: FORM_META[drug]?.strength || '—',
    form: FORM_META[drug]?.form || 'Tablet',
    line: FORM_META[drug]?.line || 'ART',
    frequency: FORM_META[drug]?.frequency || '1× daily',
    enabled: true
  })),
  { id: 'arv-cotrim', drug: 'Cotrimoxazole', strength: '960 mg', form: 'Tablet', line: 'CTX prophylaxis', frequency: '1× daily', enabled: true }
];

export const DEFAULT_DSDM_MODELS = [
  { id: 'dsdm-1', name: 'Stable / Stable', enabled: true },
  { id: 'dsdm-2', name: 'Instable / Unstable', enabled: true },
  { id: 'dsdm-3', name: 'Nouveau TAR (initié récemment) / New ART (newly initiated)', enabled: true },
  { id: 'dsdm-4', name: 'Enceinte ou allaitante / Pregnant or breastfeeding', enabled: true },
  { id: 'dsdm-5', name: 'Enfant / Adolescent / Child / adolescent', enabled: true },
  { id: 'dsdm-6', name: 'Maladie avancée du VIH / Advanced HIV disease', enabled: true },
  { id: 'dsdm-7', name: 'Charge virale non supprimée / Unsuppressed viral load', enabled: true },
  { id: 'dsdm-8', name: 'TAR de troisième ligne / Third-line ART', enabled: true },
  { id: 'dsdm-9', name: 'PTME / PMTCT', enabled: true },
  { id: 'dsdm-10', name: 'Population clé / Key population', enabled: true },
  { id: 'dsdm-11', name: 'Groupe communautaire TAR / Community ART group', enabled: true },
  { id: 'dsdm-12', name: 'Autre / Other', enabled: true }
];

export const DEFAULT_LAB_TESTS = [
  { id: 'lab-vl', name: 'HIV Viral Load', sample: 'Plasma', range: '< 1000 copies/mL (suppressed)', units: 'copies/mL', availability: 'Sent to NRL', usedFor: 'ART monitoring, VL suppression', enabled: true },
  { id: 'lab-cd4', name: 'CD4 count', sample: 'EDTA blood', range: 'Context-specific', units: 'cells/µL', availability: 'In-house / district lab', usedFor: 'Advanced HIV disease, baseline', enabled: true },
  { id: 'lab-pcr', name: 'HIV DNA PCR (EID)', sample: 'DBS', range: 'Negative / Positive', units: '—', availability: 'Sent to NRL', usedFor: 'PMTCT, infant diagnosis', enabled: true },
  { id: 'lab-genexpert', name: 'GeneXpert MTB/RIF', sample: 'Sputum', range: 'MTB detected / RIF resistance', units: '—', availability: 'In-house', usedFor: 'TB/HIV screening', enabled: true },
  { id: 'lab-tblam', name: 'TB LAM', sample: 'Urine', range: 'Positive / Negative', units: '—', availability: 'In-house', usedFor: 'TB in advanced HIV', enabled: true },
  { id: 'lab-creat', name: 'Serum creatinine', sample: 'Serum', range: '0.6 – 1.3 mg/dL', units: 'mg/dL', availability: 'In-house', usedFor: 'TDF toxicity monitoring', enabled: true },
  { id: 'lab-alt', name: 'ALT', sample: 'Serum', range: '< 40 U/L', units: 'U/L', availability: 'In-house', usedFor: 'Hepatotoxicity monitoring', enabled: true },
  { id: 'lab-ast', name: 'AST', sample: 'Serum', range: '< 40 U/L', units: 'U/L', availability: 'In-house', usedFor: 'Hepatotoxicity monitoring', enabled: true },
  { id: 'lab-hb', name: 'Hemoglobin', sample: 'EDTA blood', range: 'M/F reference ranges', units: 'g/dL', availability: 'In-house', usedFor: 'AZT toxicity, anemia', enabled: true },
  { id: 'lab-cbc', name: 'Complete blood count (CBC)', sample: 'EDTA blood', range: '—', units: '—', availability: 'In-house', usedFor: 'ART safety monitoring', enabled: true },
  { id: 'lab-hbsag', name: 'HBsAg', sample: 'Serum', range: 'Negative / Positive', units: '—', availability: 'In-house', usedFor: 'HBV co-infection', enabled: true },
  { id: 'lab-syphilis', name: 'Syphilis RPR', sample: 'Serum', range: 'Non-reactive / Reactive', units: '—', availability: 'In-house', usedFor: 'STI screening, ANC', enabled: true },
  { id: 'lab-preg', name: 'Pregnancy test', sample: 'Urine / serum', range: 'Negative / Positive', units: '—', availability: 'In-house', usedFor: 'PMTCT, family planning', enabled: true }
];

export const DEFAULT_PROTOCOLS = [
  {
    id: 'proto-art-init',
    title: 'ART Initiation (Guidelines Reference)',
    source: 'Clinical HIV treatment guidelines reference',
    summary: 'Test → confirm → baseline labs → counsel → start ART within 7 days of readiness.',
    active: true,
    quickCards: [
      { label: 'Start ART', value: 'Within 7 days', note: 'After adherence counselling and baseline assessment.' },
      { label: 'Preferred 1st line', value: 'TDF/3TC/DTG', note: 'Unless contraindicated (renal, pregnancy planning).' },
      { label: 'Baseline labs', value: 'VL, CD4, Cr, ALT/AST, Hb', note: 'Per national ART initiation checklist.' },
      { label: 'Urgent referral', value: 'WHO Stage IV / TB', note: 'Stabilize and integrate TB/HIV care.' }
    ],
    steps: [
      'Confirm HIV positive and eligible for ART.',
      'WHO staging, TB screening, pregnancy status, and key population assessment.',
      'Baseline labs: VL, CD4 (if indicated), creatinine, ALT/AST, hemoglobin.',
      'Adherence counselling, disclosure support, and appointment scheduling.',
      'Start TDF/3TC/DTG (or alternative per guidelines contraindications).',
      'Schedule VL at 6 months and routine clinical follow-up per DSDM model.'
    ]
  },
  {
    id: 'proto-vl',
    title: 'Viral Load Monitoring (Guidelines Reference)',
    source: 'HIV VL suppression strategy reference',
    summary: 'Routine VL, EAC for unsuppressed, repeat VL per national algorithm.',
    active: true,
    quickCards: [
      { label: 'Routine VL', value: 'Every 12 months', note: 'If suppressed on stable ART.' },
      { label: 'Unsuppressed', value: 'EAC indicated', note: 'Enhanced adherence counselling (EAC).' },
      { label: 'Repeat VL', value: '3 months post-EAC', note: 'After intensive adherence support.' },
      { label: 'Sample workflow', value: 'Plasma → NRL', note: 'Track sample through national referral network.' }
    ],
    steps: [
      'Collect plasma sample with correct labeling and TRACNet linkage.',
      'If VL ≥ 1000 copies/mL: start EAC sessions and investigate adherence barriers.',
      'Repeat VL 3 months after EAC completion.',
      'If persistently unsuppressed: evaluate resistance, regimen switch, and specialist referral.',
      'Report suppression indicators to HMIS / PEPFAR MER (TX_PVLS).'
    ]
  },
  {
    id: 'proto-pmtct',
    title: 'PMTCT Option B+ (Guidelines Reference)',
    source: 'PMTCT / eMTCT guidelines reference',
    summary: 'Lifelong ART for HIV+ pregnant/breastfeeding women; infant EID workflow.',
    active: true,
    quickCards: [
      { label: 'Maternal ART', value: 'Lifelong (B+)', note: 'Start immediately; do not stop postpartum.' },
      { label: 'Infant prophylaxis', value: 'Per risk category', note: 'Document NVP or AZT per protocol.' },
      { label: 'EID PCR', value: '6 weeks', note: 'DBS sample; repeat per national schedule.' },
      { label: 'VL in pregnancy', value: '3rd trimester', note: 'Target suppression before delivery.' }
    ],
    steps: [
      'HIV test all pregnant women at first ANC and repeat per risk.',
      'Initiate or continue ART; use safe regimen in pregnancy.',
      'Third-trimester VL and viral suppression counselling.',
      'Infant prophylaxis, feeding counselling, and birth plan.',
      'EID PCR at 6 weeks; link positive infants to pediatric HIV care.'
    ]
  },
  {
    id: 'proto-tbhiv',
    title: 'TB/HIV Integrated Care (Guidelines Reference)',
    source: 'WHO and national TB/HIV guidelines reference',
    summary: 'Screen all PLHIV for TB; treat TB and HIV with coordinated regimens.',
    active: false,
    quickCards: [
      { label: 'Screen', value: 'All PLHIV each visit', note: '4-symptom TB screen + IPT eligibility.' },
      { label: 'Diagnose', value: 'GeneXpert / LAM', note: 'Priority for advanced HIV disease.' },
      { label: 'Treat TB first', value: 'When TB diagnosed', note: 'Start ART within 2–8 weeks per severity.' },
      { label: 'TPT', value: 'Eligible negatives', note: 'Isoniazid preventive therapy per policy reference.' }
    ],
    steps: [
      'TB symptom screen at every HIV visit.',
      'Investigate with GeneXpert, LAM, or microscopy as indicated.',
      'Start TB treatment; coordinate ART initiation timing.',
      'Monitor for IRIS, hepatotoxicity, and adherence to both treatments.',
      'Report TB/HIV indicators to HMIS and national programs.'
    ]
  }
];

export const DEFAULT_LANGUAGES = {
  uiLanguage: 'en',
  smsLanguage: 'rw',
  printLanguage: 'en',
  patientEducationLanguage: 'rw'
};

export const DEFAULT_PROGRAM = {
  defaultFacility: 'Kinyinya HC',
  defaultAppointmentInterval: '30',
  defaultVlInterval: '365',
  defaultRegimen: 'TDF/3TC/DTG',
  tracnetFacilityCode: '',
  defaultLab: 'NRL',
  sessionTimeout: '10'
};

// Merge an API settings payload, preserving locally-known keys the API
// omitted (e.g. a server that does not persist dsdmModels yet), so an
// admin's saved configuration is not silently reset to defaults.
export function mergeSystemSettingsSnapshot(apiSettings = {}) {
  let previous = {};
  try {
    previous = JSON.parse(localStorage.getItem('medisoft.hiv.systemSettings') || '{}');
  } catch {
    previous = {};
  }
  const src = { ...apiSettings };
  if (src.dsdmModels == null && Array.isArray(previous.dsdmModels)) {
    src.dsdmModels = previous.dsdmModels;
  }
  return mergeSystemSettings(src);
}

export function mergeSystemSettings(stored = {}) {
  return {
    schedule: { ...DEFAULT_SCHEDULE, ...(stored.schedule || {}), days: stored.schedule?.days?.length ? stored.schedule.days : DEFAULT_SCHEDULE.days },
    holidays: stored.holidays?.length ? stored.holidays : DEFAULT_HOLIDAYS,
    formulary: stored.formulary?.length ? stored.formulary : DEFAULT_FORMULARY,
    dsdmModels: stored.dsdmModels?.length ? stored.dsdmModels : DEFAULT_DSDM_MODELS,
    labTests: stored.labTests?.length ? stored.labTests : DEFAULT_LAB_TESTS,
    protocols: stored.protocols?.length ? stored.protocols : DEFAULT_PROTOCOLS,
    languages: { ...DEFAULT_LANGUAGES, ...(stored.languages || {}) },
    program: { ...DEFAULT_PROGRAM, ...(stored.program || {}) }
  };
}
