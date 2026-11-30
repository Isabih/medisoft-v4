/* =============================================================================
   data.js -- Static dummy data for the Family Planning module
   ============================================================================= */

var FP_REF = {
  methods: [
    { key: 'pill', iconKey:'pill',    name: 'Pills',          icon: '💊', color: 'm-pill',    swatch: '#2563EB' },
    { key: 'inject', iconKey:'syringe',  name: 'Injectables',    icon: '💉', color: 'm-inject',  swatch: '#7C3AED' },
    { key: 'implant', iconKey:'implant', name: 'Implants',       icon: '🦴', color: 'm-implant', swatch: '#DB2777' },
    { key: 'iud', iconKey:'target',     name: 'IUD',            icon: '⚕️', color: 'm-iud',     swatch: '#0E9F8B' },
    { key: 'condom', iconKey:'shield',  name: 'Condoms',        icon: '🛡️', color: 'm-condom', swatch: '#F59E0B' },
    { key: 'natural', iconKey:'leaf', name: 'Natural Methods',icon: '🌿', color: 'm-perm',    swatch: '#0F766E' },
    { key: 'perm', iconKey:'scissors',    name: 'Permanent',      icon: '✂️',color: 'm-perm',    swatch: '#475569' }
  ],
  consultationTypes: ['New initiation','Method continuation','Method switch','Removal','Side-effect review','Counseling only'],
  desiredMethods: ['Undecided - needs counseling','Combined oral pills','Progestin-only pills','Injectable (Depo-Provera)','Injectable (Sayana Press)','Implant (Jadelle)','Implant (Implanon / Nexplanon)','IUD (Copper)','IUD (Hormonal / LNG)','Male condoms','Female condoms','Lactational amenorrhea (LAM)','Standard days / cycle beads','Tubal ligation','Vasectomy (partner)','Other'],
  previousMethods: ['Combined oral pills','Progestin-only pills','Emergency contraceptive pills','Injectable (Depo-Provera)','Injectable (Sayana Press)','Implant (Jadelle)','Implant (Implanon / Nexplanon)','IUD (Copper)','IUD (Hormonal / LNG)','Male condoms','Female condoms','Lactational amenorrhea (LAM)','Standard days / cycle beads','Withdrawal','Tubal ligation','Vasectomy (partner)','Other'],
  educationLevels:   ['Primary','Secondary','Tertiary','University','None'],
  professions:       ['Farmer','Teacher','Trader','Health worker','Student','Civil servant','Other'],
  maritalStatuses:   ['Single','Married','Cohabiting','Separated','Divorced','Widowed'],
  transportModes:    ['Walking','Bicycle','Motorcycle','Car','Public transport'],
  yesNo:             ['Yes','No'],
  yesNoUnk:          ['Yes','No','Unknown'],
  posNeg:            ['Positive','Negative','Not done'],
  dischargeStatuses: ['Phase out','Lost of support','Transferred Out'],
  catchmentAreas:    [
    /* Medisoft's own zone codes, as the reception form sets them
       (app/views/register_patient.php -> PatientController.php ->
       patients.department_aff, default 'Z'). The prototype shipped a list of
       Kigali sector names here, which meant nothing at a centre in Ngoma. */
    { value: 'Z',  label: 'Z - Zone' },
    { value: 'HZ', label: 'HZ - Hors Zone' },
    { value: 'HD', label: 'HD - Hors District' }
  ],
  fpReasonsNoMoreChildren: ['Completed desired family size','Health reasons','Economic reasons','Spacing between births','Spouse agreement','Personal choice'],
  fpInformationSources:    ['Health worker','Community health worker','Radio','TV','Friend / family','School','Internet / social media','Other'],
  /* Product per method family, for the HMIS product-level rows (form XVIII
     rows 3-5, 6-7, 10-11). Keyed by the eligibility-matrix family key.
     Mirrored in api/config.php FP_METHOD_PRODUCTS - change both. */
  products: {
    inj: [ { key: 'depo',     name: 'Depo-Provera' },
           { key: 'dmpasc',   name: 'DMPA-SC (Sayana Press)' },
           { key: 'nor',      name: 'Noristerat' } ],
    imp: [ { key: 'implanon', name: 'Implanon NXT' },
           { key: 'jadelle',  name: 'Jadelle' } ],
    bar: [ { key: 'male',     name: 'Male condoms' },
           { key: 'female',   name: 'Female condoms' } ]
  }
};

/* Community health workers available for follow-up assignments */
var FP_CHWS = [
  { name: 'Josephine Mukamana', area: 'Kinyinya' },
  { name: 'Pierre Nsabimana',   area: 'Kimironko' },
  { name: 'Claudine Uwera',     area: 'Remera' },
  { name: 'Emmanuel Habineza',  area: 'Kacyiru' },
  { name: 'Beatha Uwamahoro',   area: 'Bumbogo' }
];
window.FP_CHWS = FP_CHWS;

var FP_CLIENTS = [
  /* Pills (5) */
  { id:'FP-2025-0001', name:'Mukamana Annick',      age:27, sex:'F', phone:'0788 765 434', address:'Gasabo, Kinyinya, Murama',     method:'pill',    methodLabel:'Combined Oral Pills',     enrolled:'2025-08-12', lastVisit:'2026-04-12', nextVisit:'2026-05-17', status:'Active' },
  { id:'FP-2025-0002', name:'Habimana Jeanne',      age:25, sex:'F', phone:'0788 344 101', address:'Gasabo, Bumbogo, Kamabuye',    method:'pill',    methodLabel:'Progestin-only Pills',    enrolled:'2025-09-04', lastVisit:'2026-04-04', nextVisit:'2026-05-04', status:'Overdue' },
  { id:'FP-2025-0003', name:'Uwineza Charlotte',    age:32, sex:'F', phone:'0782 412 008', address:'Gasabo, Remera, Rukiri I',     method:'pill',    methodLabel:'Combined Oral Pills',     enrolled:'2024-12-18', lastVisit:'2026-04-18', nextVisit:'2026-05-18', status:'Active' },
  { id:'FP-2025-0004', name:'Mukamutoni Aline',     age:29, sex:'F', phone:'0788 901 712', address:'Kicukiro, Niboye, Niboye',     method:'pill',    methodLabel:'Combined Oral Pills',     enrolled:'2025-03-22', lastVisit:'2026-04-22', nextVisit:'2026-05-22', status:'Active' },
  { id:'FP-2025-0005', name:'Mukandayisaba Jane',   age:23, sex:'F', phone:'0782 770 119', address:'Gasabo, Kimironko, Bibare',    method:'pill',    methodLabel:'Progestin-only Pills',    enrolled:'2025-10-11', lastVisit:'2026-03-11', nextVisit:'2026-04-11', status:'Overdue' },

  /* Injectables (7) */
  { id:'FP-2025-0006', name:'Uwase Diane',          age:31, sex:'F', phone:'0790 224 774', address:'Gasabo, Kimironko, Bibare',    method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2025-02-17', lastVisit:'2026-02-17', nextVisit:'2026-05-17', status:'Active' },
  { id:'FP-2025-0007', name:'Nyirahabimana Olive',  age:42, sex:'F', phone:'0722 550 944', address:'Gasabo, Jali, Kabuye',         method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2024-08-04', lastVisit:'2026-01-22', nextVisit:'2026-04-22', status:'Overdue' },
  { id:'FP-2025-0008', name:'Umutoni Clarisse',     age:33, sex:'F', phone:'0788 281 449', address:'Gasabo, Kacyiru, Kamatamu',    method:'inject',  methodLabel:'Injectable (Sayana Press)', enrolled:'2025-04-15', lastVisit:'2026-01-15', nextVisit:'2026-04-15', status:'Overdue' },
  { id:'FP-2025-0009', name:'Ingabire Solange',     age:28, sex:'F', phone:'0788 612 005', address:'Kicukiro, Kagarama, Rukatsa',  method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2025-06-30', lastVisit:'2026-03-30', nextVisit:'2026-06-30', status:'Active' },
  { id:'FP-2025-0010', name:'Mukamana Beatha',      age:36, sex:'F', phone:'0788 700 188', address:'Gasabo, Gisozi, Byahi',        method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2024-11-08', lastVisit:'2026-02-08', nextVisit:'2026-05-08', status:'Active' },
  { id:'FP-2025-0011', name:'Iradukunda Joelle',    age:30, sex:'F', phone:'0788 211 045', address:'Gasabo, Ndera, Bwiza',         method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2025-07-14', lastVisit:'2026-04-14', nextVisit:'2026-07-14', status:'Active' },
  { id:'FP-2025-0012', name:'Mukamana Eugenie',     age:39, sex:'F', phone:'0788 121 553', address:'Kicukiro, Kanombe, Karama',    method:'inject',  methodLabel:'Injectable (Depo-Provera)', enrolled:'2025-01-20', lastVisit:'2026-04-20', nextVisit:'2026-07-20', status:'Active' },

  /* Implants (5) */
  { id:'FP-2025-0013', name:'Mukandayisenga Aimee', age:29, sex:'F', phone:'0788 412 309', address:'Gasabo, Kinyinya, Gacuriro',   method:'implant', methodLabel:'Implant (Jadelle)',       enrolled:'2024-05-20', lastVisit:'2026-04-10', nextVisit:'2029-05-20', status:'Active' },
  { id:'FP-2025-0014', name:'Mukandayambaje L.',    age:28, sex:'F', phone:'0789 675 443', address:'Gasabo, Gatsata, Karuruma',    method:'implant', methodLabel:'Implant (Implanon NXT)',  enrolled:'2024-03-08', lastVisit:'2026-01-08', nextVisit:'2027-03-08', status:'Active' },
  { id:'FP-2025-0015', name:'Mukamana Justine',     age:34, sex:'F', phone:'0788 514 277', address:'Kicukiro, Kicukiro, Nyarurama',method:'implant', methodLabel:'Implant (Jadelle)',       enrolled:'2023-10-12', lastVisit:'2026-04-22', nextVisit:'2028-10-12', status:'Active' },
  { id:'FP-2025-0016', name:'Mukandori Theogene',   age:26, sex:'F', phone:'0788 098 113', address:'Gasabo, Nduba, Sha',           method:'implant', methodLabel:'Implant (Implanon NXT)',  enrolled:'2025-01-22', lastVisit:'2026-04-22', nextVisit:'2028-01-22', status:'Active' },
  { id:'FP-2025-0017', name:'Niyonshuti Esperance', age:32, sex:'F', phone:'0788 415 002', address:'Gasabo, Kimironko, Bibare',    method:'implant', methodLabel:'Implant (Jadelle)',       enrolled:'2024-08-19', lastVisit:'2026-04-08', nextVisit:'2029-08-19', status:'Active' },

  /* IUD (4) */
  { id:'FP-2025-0018', name:'Mukandayisenga F.',    age:35, sex:'F', phone:'0788 412 309', address:'Gasabo, Kinyinya, Murama',     method:'iud',     methodLabel:'IUD (Copper T)',          enrolled:'2024-07-04', lastVisit:'2026-04-04', nextVisit:'2034-07-04', status:'Active' },
  { id:'FP-2025-0019', name:'Uwera Solange',        age:31, sex:'F', phone:'0785 011 243', address:'Kicukiro, Niboye, Niboye',     method:'iud',     methodLabel:'IUD (LNG)',               enrolled:'2024-09-29', lastVisit:'2026-03-29', nextVisit:'2029-09-29', status:'Overdue' },
  { id:'FP-2025-0020', name:'Mukashema Diane',      age:38, sex:'F', phone:'0788 902 144', address:'Gasabo, Kacyiru, Kamutwa',     method:'iud',     methodLabel:'IUD (Copper T)',          enrolled:'2023-06-12', lastVisit:'2026-04-12', nextVisit:'2033-06-12', status:'Active' },
  { id:'FP-2025-0021', name:'Mukabazana Vestine',   age:30, sex:'F', phone:'0788 555 213', address:'Gasabo, Remera, Rukiri II',    method:'iud',     methodLabel:'IUD (LNG)',               enrolled:'2025-02-02', lastVisit:'2026-04-02', nextVisit:'2030-02-02', status:'Active' },

  /* Condoms (4) */
  { id:'FP-2025-0022', name:'Niyonzima Eric',       age:34, sex:'M', phone:'0782 771 050', address:'Gasabo, Kinyinya, Gacuriro',   method:'condom',  methodLabel:'Male Condoms',            enrolled:'2025-11-15', lastVisit:'2026-04-15', nextVisit:'2026-07-15', status:'Active' },
  { id:'FP-2025-0023', name:'Rurangwa Patrick',     age:40, sex:'M', phone:'0789 224 600', address:'Gasabo, Bumbogo, Bumbogo',     method:'condom',  methodLabel:'Male Condoms',            enrolled:'2025-05-08', lastVisit:'2026-04-08', nextVisit:'2026-07-08', status:'Active' },
  { id:'FP-2025-0024', name:'Mukamana Pauline',     age:24, sex:'F', phone:'0788 314 092', address:'Kicukiro, Kanombe, Kanombe',   method:'condom',  methodLabel:'Female Condoms',          enrolled:'2025-09-20', lastVisit:'2026-03-20', nextVisit:'2026-06-20', status:'Active' },
  { id:'FP-2025-0025', name:'Ndizeye Olivier',      age:37, sex:'M', phone:'0788 421 887', address:'Gasabo, Nduba, Sha',           method:'condom',  methodLabel:'Male Condoms',            enrolled:'2025-03-11', lastVisit:'2026-04-11', nextVisit:'2026-07-11', status:'Active' },

  /* Natural Methods (3) */
  { id:'FP-2025-0026', name:'Mukantwari Esther',    age:33, sex:'F', phone:'0788 002 415', address:'Gasabo, Jali, Gisiza',         method:'natural', methodLabel:'Lactational Amenorrhea (LAM)', enrolled:'2025-12-01', lastVisit:'2026-03-01', nextVisit:'2026-06-01', status:'Active' },
  { id:'FP-2025-0027', name:'Uwizeyimana Adele',    age:29, sex:'F', phone:'0788 770 332', address:'Gasabo, Ndera, Bwiza',         method:'natural', methodLabel:'Cycle Beads / SDM',       enrolled:'2025-08-08', lastVisit:'2026-04-08', nextVisit:'2026-07-08', status:'Active' },
  { id:'FP-2025-0028', name:'Mukamana Verena',      age:36, sex:'F', phone:'0788 117 803', address:'Kicukiro, Niboye, Gatare',     method:'natural', methodLabel:'Lactational Amenorrhea (LAM)', enrolled:'2025-11-22', lastVisit:'2026-02-22', nextVisit:'2026-05-22', status:'Active' },

  /* Permanent (3) */
  { id:'FP-2025-0029', name:'Iradukunda Joeline',   age:36, sex:'F', phone:'0788 500 125', address:'Gasabo, Kinyinya, Gasagara',   method:'perm',    methodLabel:'Tubal ligation',          enrolled:'2024-02-04', lastVisit:'2026-02-04', nextVisit:'-',          status:'Active' },
  { id:'FP-2025-0030', name:'Rwema Pascal',         age:41, sex:'M', phone:'0788 402 232', address:'Kicukiro, Kagarama, Rukatsa',  method:'perm',    methodLabel:'Vasectomy',               enrolled:'2024-04-18', lastVisit:'2026-04-18', nextVisit:'-',          status:'Active' },
  { id:'FP-2025-0031', name:'Mukamana Chantal',     age:38, sex:'F', phone:'0788 120 442', address:'Gasabo, Kinyinya, Murama',     method:'perm',    methodLabel:'Tubal ligation',          enrolled:'2023-09-12', lastVisit:'2025-12-12', nextVisit:'-',          status:'Discharged' }
];

/* Method counting for the FP List chips now lives in fp-list.js
   (fplCountsByMethod): it has to honour the page's Status filter and produce
   an "all" total that matches the table, which this version could not do. */

var FP_DASHBOARD = {
  totalActive: FP_CLIENTS.filter(function(c){ return c.status !== 'Discharged'; }).length,
  newThisMonth: 87,
  switchesThisMonth: 31,
  removalsThisMonth: 14,
  cycleCoverageRate: 91,
  monthlyVisits: 248,
  modernMix: [
    { method:'Injectables', count:265, color:'#7C3AED' },
    { method:'Implants',    count:165, color:'#DB2777' },
    { method:'Pills',       count:180, color:'#2563EB' },
    { method:'IUD',         count:78,  color:'#0E9F8B' },
    { method:'Condoms',     count:474, color:'#F59E0B' },
    { method:'Natural',     count:36,  color:'#0F766E' },
    { method:'Permanent',   count:49,  color:'#475569' }
  ],
  outcomesByMonth: [88,95,110,102,121,118,132,124,141,150,162,174],
  visitsByMonth:   [180,195,210,188,220,218,240,232,248,260,252,248]
};

var FP_WORKLIST = FP_CLIENTS.filter(function(c){
  return c.nextVisit === '2026-05-17' || c.status === 'Overdue';
}).map(function(c){
  return Object.assign({}, c, { cohort: c.status === 'Overdue' ? ['overdue'] : ['today'] });
});

var FP_COHORT_COUNTS = {
  today:   FP_WORKLIST.filter(function(p){ return p.cohort.indexOf('today') > -1; }).length,
  overdue: FP_WORKLIST.filter(function(p){ return p.cohort.indexOf('overdue') > -1; }).length,
  all:     FP_WORKLIST.length
};

window.FP_REF           = FP_REF;
window.FP_CLIENTS       = FP_CLIENTS;
window.FP_DASHBOARD     = FP_DASHBOARD;
window.FP_WORKLIST      = FP_WORKLIST;
window.FP_COHORT_COUNTS = FP_COHORT_COUNTS;

/* =============================================================================
   FP WORKLIST MONITORING DATA (appended)
   -----------------------------------------------------------------------------
   Used by the Worklist page for KPI calculations and the 4 actionable tabs.
   Calendar-month based, not rolling-30-day.
   ============================================================================= */

/* Facility deliveries -- the denominator for the postpartum-uptake KPI.
   Each row: { upid, name, age, deliveryDate, contact, fpStatus }
   fpStatus is either 'none' or 'started:<method label>'. */
var FP_POSTPARTUM = [
  { upid:'UPID-2026-05-001', name:'Mukamana Annick',     age:27, deliveryDate:'2026-05-02', contact:'0788 765 434', fpStatus:'started:Pills' },
  { upid:'UPID-2026-05-002', name:'Uwineza Charlotte',   age:32, deliveryDate:'2026-05-03', contact:'0782 412 008', fpStatus:'started:Implant' },
  { upid:'UPID-2026-05-003', name:'Nyiraneza Pauline',   age:24, deliveryDate:'2026-05-04', contact:'0788 990 145', fpStatus:'none' },
  { upid:'UPID-2026-05-004', name:'Mukandayisaba Jane',  age:23, deliveryDate:'2026-05-05', contact:'0782 770 119', fpStatus:'started:Injectable' },
  { upid:'UPID-2026-05-005', name:'Uwizeyimana Adele',   age:29, deliveryDate:'2026-05-06', contact:'0788 770 332', fpStatus:'none' },
  { upid:'UPID-2026-05-006', name:'Mukamana Beatha',     age:36, deliveryDate:'2026-05-06', contact:'0788 700 188', fpStatus:'started:Injectable' },
  { upid:'UPID-2026-05-007', name:'Ingabire Solange',    age:28, deliveryDate:'2026-05-07', contact:'0788 612 005', fpStatus:'none' },
  { upid:'UPID-2026-05-008', name:'Iradukunda Joelle',   age:30, deliveryDate:'2026-05-08', contact:'0788 211 045', fpStatus:'started:Implant' },
  { upid:'UPID-2026-05-009', name:'Mukantwari Esther',   age:33, deliveryDate:'2026-05-08', contact:'0788 002 415', fpStatus:'none' },
  { upid:'UPID-2026-05-010', name:'Niyonshuti Sandrine', age:21, deliveryDate:'2026-05-09', contact:'0788 405 220', fpStatus:'none' },
  { upid:'UPID-2026-05-011', name:'Mukashema Diane',     age:38, deliveryDate:'2026-05-10', contact:'0788 902 144', fpStatus:'started:IUD' },
  { upid:'UPID-2026-05-012', name:'Tuyizere Florence',   age:26, deliveryDate:'2026-05-10', contact:'0788 521 008', fpStatus:'none' },
  { upid:'UPID-2026-05-013', name:'Mukamana Verena',     age:36, deliveryDate:'2026-05-11', contact:'0788 117 803', fpStatus:'started:LAM' },
  { upid:'UPID-2026-05-014', name:'Hakizimana Marie',    age:25, deliveryDate:'2026-05-12', contact:'0788 339 401', fpStatus:'none' },
  { upid:'UPID-2026-05-015', name:'Mukandayambaje L.',   age:28, deliveryDate:'2026-05-12', contact:'0789 675 443', fpStatus:'started:Implant' },
  { upid:'UPID-2026-05-016', name:'Umuhoza Beatrice',    age:31, deliveryDate:'2026-05-13', contact:'0788 720 552', fpStatus:'none' },
  { upid:'UPID-2026-05-017', name:'Mukamutoni Aline',    age:29, deliveryDate:'2026-05-14', contact:'0788 901 712', fpStatus:'started:Pills' },
  { upid:'UPID-2026-05-018', name:'Niyibizi Joselyne',   age:34, deliveryDate:'2026-05-14', contact:'0788 003 711', fpStatus:'none' },
  { upid:'UPID-2026-05-019', name:'Mukandori Theogene',  age:26, deliveryDate:'2026-05-15', contact:'0788 098 113', fpStatus:'started:Implant' }
];

/* Missed FP appointments during the reporting month.
   Each row: { upid, name, age, missedDate, methodLabel, methodKey, contact } */
var FP_MISSED_APPTS = [
  { upid:'UPID-2025-12-008', name:'Nyirahabimana Olive', age:42, missedDate:'2026-05-04', methodLabel:'Injectable (Depo-Provera)', methodKey:'inject',  contact:'0722 550 944' },
  { upid:'UPID-2025-08-022', name:'Umutoni Clarisse',    age:33, missedDate:'2026-05-07', methodLabel:'Progestin-only Pills',      methodKey:'pill',    contact:'0788 281 449' },
  { upid:'UPID-2025-09-011', name:'Uwera Solange',       age:31, missedDate:'2026-05-09', methodLabel:'IUD (LNG)',                 methodKey:'iud',     contact:'0785 011 243' },
  { upid:'UPID-2025-10-018', name:'Habimana Jeanne',     age:25, missedDate:'2026-05-11', methodLabel:'Progestin-only Pills',      methodKey:'pill',    contact:'0788 344 101' },
  { upid:'UPID-2025-07-007', name:'Mukashyaka Beata',    age:39, missedDate:'2026-05-14', methodLabel:'Injectable (Depo-Provera)', methodKey:'inject',  contact:'0788 615 220' },
  { upid:'UPID-2025-11-031', name:'Nyirahabimana C.',    age:30, missedDate:'2026-05-15', methodLabel:'Combined Pills',            methodKey:'pill',    contact:'0788 414 099' },
  { upid:'UPID-2025-06-014', name:'Uwimana Therese',     age:46, missedDate:'2026-05-16', methodLabel:'Injectable (Sayana Press)', methodKey:'inject',  contact:'0788 002 711' }
];

/* Upcoming FP appointments derived from FP_CLIENTS - visits in next 14 days. */
function fpUpcomingAppointments() {
  var today = new Date('2026-05-17');
  var horizon = new Date('2026-06-17');
  return FP_CLIENTS
    .filter(function(c){
      if (!c.nextVisit || c.nextVisit === '-') return false;
      var d = new Date(c.nextVisit);
      return d >= today && d <= horizon;
    })
    .map(function(c){
      return {
        upid: c.id.replace('FP-', 'UPID-'),
        name: c.name, age: c.age,
        nextVisit: c.nextVisit,
        methodLabel: c.methodLabel,
        methodKey: c.method,
        contact: c.phone
      };
    })
    .sort(function(a,b){ return a.nextVisit.localeCompare(b.nextVisit); });
}

/* Contraceptive stock register.
   status: 'available' | 'low' | 'stockout' */
var FP_STOCK = [
  { code:'FP-PILL-COMB',  name:'Combined Oral Pills (cycles)',  current:412,  threshold:120, status:'available', lastRestock:'2026-04-22' },
  { code:'FP-PILL-PROG',  name:'Progestin-only Pills (cycles)', current:88,   threshold:100, status:'low',       lastRestock:'2026-04-10' },
  { code:'FP-INJ-DEPO',   name:'Injectable Depo-Provera (vials)', current:186, threshold:50,  status:'available', lastRestock:'2026-05-02' },
  { code:'FP-INJ-SAY',    name:'Injectable Sayana Press (units)', current:24,  threshold:30,  status:'low',       lastRestock:'2026-03-28' },
  { code:'FP-IMP-JAD',    name:'Implant Jadelle (sets)',         current:22,   threshold:30,  status:'low',       lastRestock:'2026-04-08' },
  { code:'FP-IMP-IMP',    name:'Implant Implanon NXT (units)',   current:34,   threshold:20,  status:'available', lastRestock:'2026-04-20' },
  { code:'FP-IUD-CU',     name:'IUD Copper T (devices)',          current:0,    threshold:15,  status:'stockout',  lastRestock:'2026-02-15' },
  { code:'FP-IUD-LNG',    name:'IUD LNG (devices)',               current:12,   threshold:10,  status:'available', lastRestock:'2026-04-30' },
  { code:'FP-CON-M',      name:'Male Condoms (pieces)',           current:3420, threshold:1000,status:'available', lastRestock:'2026-05-05' },
  { code:'FP-CON-F',      name:'Female Condoms (pieces)',         current:180,  threshold:100, status:'available', lastRestock:'2026-04-18' },
  { code:'FP-NAT-CB',     name:'Cycle Beads / SDM (kits)',        current:0,    threshold:20,  status:'stockout',  lastRestock:'2026-01-12' },
  { code:'FP-EMG-LNG',    name:'Emergency Contraception LNG',     current:60,   threshold:50,  status:'available', lastRestock:'2026-04-25' }
];

/* =============================================================================
   MATERNITY INTEGRATION POINT
   -----------------------------------------------------------------------------
   fpDeliveriesInMonth() is the single source of facility deliveries for the
   postpartum-uptake KPI and the "Postpartum without FP" worklist.
   Today it reads the static FP_POSTPARTUM demo array; when the Maternity
   module is linked, replace ONLY this function's body with the maternity
   data feed (same return shape: [{ upid, name, age, deliveryDate 'YYYY-MM-DD',
   contact, fpStatus: 'none' | <method key> }]). Everything downstream -
   KPI A, the worklist tab, and the empty states - will follow automatically.
   ============================================================================= */
function fpDeliveriesInMonth(month) {
  return FP_POSTPARTUM.filter(function(m){ return m.deliveryDate.indexOf(month) === 0; });
}

/* KPI calculator -- scoped to a reporting calendar month "YYYY-MM". */
function fpMonthlyKpis(month) {
  month = month || '2026-05';
  /* Postpartum uptake: started FP / total deliveries that month */
  var ppMonth   = fpDeliveriesInMonth(month);
  var ppStarted = ppMonth.filter(function(m){ return m.fpStatus !== 'none'; }).length;
  var ppTotal   = ppMonth.length;
  var ppPct     = ppTotal ? Math.round((ppStarted / ppTotal) * 100) : 0;
  /* hasDeliveryData lets the UI tell "no deliveries recorded" apart from 0% */
  var ppHasData = ppTotal > 0;

  /* Missed FP rate: missed appts that month / total enrolled FP clients */
  var missedMonth = FP_MISSED_APPTS.filter(function(m){ return m.missedDate.indexOf(month) === 0; }).length;
  var enrolled    = FP_CLIENTS.filter(function(c){ return c.status !== 'Discharged'; }).length;
  var missedPct   = enrolled ? Math.round((missedMonth / enrolled) * 100) : 0;

  return {
    month: month,
    postpartum: { numerator: ppStarted, denominator: ppTotal, percent: ppPct, hasData: ppHasData },
    missed:     { numerator: missedMonth, denominator: enrolled, percent: missedPct }
  };
}

window.FP_POSTPARTUM   = FP_POSTPARTUM;
window.FP_MISSED_APPTS = FP_MISSED_APPTS;
window.FP_STOCK        = FP_STOCK;
window.fpUpcomingAppointments = fpUpcomingAppointments;
window.fpMonthlyKpis   = fpMonthlyKpis;
window.fpDeliveriesInMonth = fpDeliveriesInMonth;

/* =============================================================================
   TODAY'S VISITS DATA (appended)
   -----------------------------------------------------------------------------
   All FP clients expected to be handled at the facility today (2026-05-17).
   Combines both:
     - Scheduled appointments due today (type='scheduled')
     - Reception-oriented walk-ins (type='walkin') -- includes new clients AND
       catch-up / unscheduled clients who came through reception
   ============================================================================= */
var FP_TODAY_VISITS = [
  /* Scheduled today (5) */
  { upid:'UPID-2025-08-001', name:'Mukamana Annick',     age:27, sex:'F', type:'scheduled', serviceStatus:'Serviced',   methodLabel:'Combined Oral Pills',        methodKey:'pill',    reason:'Monthly pill refill',                       time:'08:15', contact:'0788 765 434' },
  { upid:'UPID-2025-02-006', name:'Uwase Diane',         age:31, sex:'F', type:'scheduled', serviceStatus:'Serviced',   methodLabel:'Injectable (Depo-Provera)', methodKey:'inject',  reason:'Depo re-injection (3-month interval)',     time:'08:30', contact:'0790 224 774' },
  { upid:'UPID-2024-12-018', name:'Uwineza Charlotte',   age:32, sex:'F', type:'scheduled', serviceStatus:'In service', methodLabel:'Combined Oral Pills',        methodKey:'pill',    reason:'Pill refill + BP recheck',                  time:'09:00', contact:'0782 412 008' },
  { upid:'UPID-2025-03-022', name:'Mukamutoni Aline',    age:29, sex:'F', type:'scheduled', serviceStatus:'Waiting',    methodLabel:'Combined Oral Pills',        methodKey:'pill',    reason:'Pill refill',                               time:'09:30', contact:'0788 901 712' },
  { upid:'UPID-2025-11-014', name:'Mukamana Beatha',     age:36, sex:'F', type:'scheduled', serviceStatus:'Waiting',    methodLabel:'Injectable (Depo-Provera)', methodKey:'inject',  reason:'Depo re-injection',                        time:'10:00', contact:'0788 700 188' },

  /* New registrations and catch-up visits (7) */
  { upid:'WALK-2026-05-17-001', name:'Mukamanyana Vivienne', age:24, sex:'F', type:'new_reg', serviceStatus:'Serviced',   methodLabel:'-',                                  methodKey:null,      reason:'New client - first FP counseling session',  time:'07:45', contact:'0788 220 015' },
  { upid:'UPID-2025-11-031',    name:'Nyirahabimana Clarisse', age:30, sex:'F', type:'catchup', serviceStatus:'Serviced', methodLabel:'Combined Pills',                    methodKey:'pill',    reason:'Catch-up - missed appointment last week', time:'08:50', contact:'0788 414 099' },
  { upid:'WALK-2026-05-17-002', name:'Hakizimana Aimable', age:38, sex:'M', type:'new_reg', serviceStatus:'Serviced',     methodLabel:'-',                                  methodKey:null,      reason:'New client - requesting vasectomy info',     time:'10:20', contact:'0788 612 444' },
  { upid:'UPID-2025-06-014',    name:'Uwimana Therese',    age:46, sex:'F', type:'catchup', serviceStatus:'Waiting',      methodLabel:'Injectable (Sayana Press)',          methodKey:'inject',  reason:'Catch-up - side-effect review (spotting)', time:'11:15', contact:'0788 002 711' },
  { upid:'WALK-2026-05-17-003', name:'Mukashema Christine', age:22, sex:'F', type:'new_reg', serviceStatus:'Waiting',     methodLabel:'-',                                  methodKey:null,      reason:'New client - emergency contraception',       time:'13:00', contact:'0788 815 700' },
  { upid:'UPID-2025-09-024',    name:'Mukamana Pauline',   age:24, sex:'F', type:'catchup', serviceStatus:'Waiting',      methodLabel:'Female Condoms',                     methodKey:'condom',  reason:'Catch-up - condom resupply',             time:'13:45', contact:'0788 314 092' },
  { upid:'WALK-2026-05-17-004', name:'Ingabire Christine', age:31, sex:'F', type:'new_reg', serviceStatus:'In service',   methodLabel:'-',                                  methodKey:null,      reason:'New client - switching from natural method',  time:'14:30', contact:'0788 503 991' }
];

function fpTodayCounts() {
  var all = FP_TODAY_VISITS.length;
  var scheduled = FP_TODAY_VISITS.filter(function(v){ return v.type === 'scheduled'; }).length;
  var newReg    = FP_TODAY_VISITS.filter(function(v){ return v.type === 'new_reg'; }).length;
  var catchup   = FP_TODAY_VISITS.filter(function(v){ return v.type === 'catchup'; }).length;
  return { all: all, scheduled: scheduled, new_reg: newReg, catchup: catchup };
}

window.FP_TODAY_VISITS = FP_TODAY_VISITS;
window.fpTodayCounts   = fpTodayCounts;
