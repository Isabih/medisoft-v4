/* =============================================================================
   eligibility.js -- Medical eligibility matrix (MoH Consultation Form for FP)
   -----------------------------------------------------------------------------
   Faithful transcription of the paper "Consultation Form for Family Planning"
   (Republic of Rwanda, Ministry of Health) utilization medical eligibility
   criteria table: 33 criteria in 3 sections (A. Anamnesis, B. Past history,
   C. General and gynecological exam) x 11 method columns.

   Key (WHO Medical Eligibility Criteria):
     +    : Eligible (Category 1 of WHO MEC)
     (-)  : Relative eligibility (Category 2 of WHO MEC)
     -    : Non eligible (Category 3 and 4 of WHO MEC)
     N/A  : Not applicable

   Method columns:
     PC   : Combined Pills               PP   : Progestin-only Pills
     INJ  : Injectables                  IMP  : Implants
     CU   : DIU-Cu (Copper IUD)          LNG  : IUD-LNG (Hormonal IUD)
     MAO  : Observation method           MAMA : Lactational Amenorrhea (LAM)
     COL  : Collier (CycleBeads / SDM)   BAR  : Barriers
     CCV  : Vasectomy / Tubal ligation

   Logic:
     1. Nurse enters Y/N for each criterion.
     2. For each method column, scan rows answered Y. If any cell is '-' or
        'N/A', that method is ineligible. '(-)' marks "allowed with caution"
        (recheck before decision).
     3. Eligible methods are listed in the green block below the matrix.
   ============================================================================= */

const FP_ELIG_NA = 'na';

const FP_ELIGIBILITY_SECTIONS = [
  {
    key: 'A', title: 'A. Anamnesis',
    rows: [
      { no:'A1',  criterion:'Nulligravida',                                                          pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'(-)', lng:'(-)', mao:'+',  mama:'na', col:'+',  bar:'+',  ccv:'-'   },
      { no:'A2',  criterion:'Postpartum and breastfeeding: <48 hrs',                                 pc:'-',   pp:'+',   inj:'-',   imp:'+',   cu:'+',   lng:'+',   mao:'na', mama:'+',  col:'na', bar:'na', ccv:'+'   },
      { no:'A3',  criterion:'Postpartum without breastfeeding: <48 hrs',                             pc:'-',   pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'na', mama:'na', col:'na', bar:'na', ccv:'+'   },
      { no:'A4',  criterion:'Postpartum and breastfeeding: >48 hrs, <4 weeks (>48 hrs <8 days for CCV)',  pc:'-', pp:'+', inj:'-', imp:'+',   cu:'-',   lng:'-',   mao:'na', mama:'+',  col:'na', bar:'na', ccv:'+'   },
      { no:'A5',  criterion:'Postpartum without breastfeeding: >48 hrs, <4 weeks (>48 hrs <8 days for CCV)', pc:'-', pp:'+', inj:'+', imp:'+', cu:'-',   lng:'-',   mao:'na', mama:'na', col:'na', bar:'+',  ccv:'+'   },
      { no:'A6',  criterion:'Postpartum and breastfeeding: >4 weeks, <6 weeks',                      pc:'-',   pp:'+',   inj:'-',   imp:'+',   cu:'+',   lng:'+',   mao:'na', mama:'+',  col:'na', bar:'+',  ccv:'-'   },
      { no:'A7',  criterion:'Postpartum without breastfeeding: >4 weeks, <6 weeks',                  pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'na', col:'+',  bar:'+',  ccv:'-'   },
      { no:'A8',  criterion:'Postpartum and breastfeeding: ≥4 weeks, <6 months',                pc:'-',   pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'A9',  criterion:'Postabortion <6 weeks',                                                 pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'(-)', lng:'(-)', mao:'+',  mama:'na', col:'+',  bar:'+',  ccv:'+'   },
      { no:'A10', criterion:'Uncontrolled Diabetes',                                                 pc:'-',   pp:'(-)', inj:'(-)', imp:'-',   cu:'+',   lng:'(-)', mao:'(-)',mama:'(-)',col:'(-)',bar:'(-)',ccv:'+'   },
      { no:'A11', criterion:'Two of the following signs: Age > 35 years, too much tobacco use, obesity', pc:'-', pp:'+', inj:'+',  imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'A12', criterion:'Hypermenorrhea, Dysmenorrhea',                                          pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'(-)', lng:'+',   mao:'+',  mama:'-',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'A13', criterion:'Metrorrhagia',                                                          pc:'(-)', pp:'-',   inj:'-',   imp:'-',   cu:'-',   lng:'+',   mao:'-',  mama:'-',  col:'-',  bar:'+',  ccv:'+'   },
      { no:'A14', criterion:'Treatment which can interfere with hormonal contraception',             pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   }
    ]
  },
  {
    key: 'B', title: 'B. Past history',
    rows: [
      { no:'B1',  criterion:'Phlebitis, Thrombosis, Embolism',                                       pc:'-',   pp:'(-)', inj:'(-)', imp:'(-)', cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'B2',  criterion:'Ectopic pregnancy',                                                     pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'B3',  criterion:'Genital infection',                                                     pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'(-)', lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'B4',  criterion:'Acute liver disease',                                                   pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   }
    ]
  },
  {
    key: 'C', title: 'C. General and gynecological exam',
    rows: [
      { no:'C1',  criterion:'Yellow conjunctivitis (Liver disease)',                                 pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C2',  criterion:'Cardio vascular disease',                                               pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C3',  criterion:'Obesity (BMI > 30)',                                                    pc:'(-)', pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C4',  criterion:'BP > 140/90 (precise BP)',                                              pc:'-',   pp:'(-)', inj:'(-)', imp:'(-)', cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C5',  criterion:'Breast tumor',                                                          pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'-',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C6',  criterion:'Phlebitis, deep varicose',                                              pc:'-',   pp:'(-)', inj:'(-)', imp:'(-)', cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C7',  criterion:'Undiagnosed pelvic tumor',                                              pc:'(-)', pp:'(-)', inj:'-',   imp:'-',   cu:'-',   lng:'-',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'(-)' },
      { no:'C8',  criterion:'Hepatic tumor',                                                         pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'+',   lng:'-',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C9',  criterion:'Cervical cancer',                                                       pc:'+',   pp:'+',   inj:'(-)', imp:'(-)', cu:'-',   lng:'-',   mao:'+',  mama:'+',  col:'-',  bar:'+',  ccv:'+'   },
      { no:'C10', criterion:'Cervical neoplasia',                                                    pc:'(-)', pp:'+',   inj:'(-)', imp:'(-)', cu:'+',   lng:'(-)', mao:'+',  mama:'+',  col:'(-)',bar:'+',  ccv:'+'   },
      { no:'C11', criterion:'Pelvic inflammatory disease',                                           pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'-',   lng:'-',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'(-)' },
      { no:'C12', criterion:'Genital infection',                                                     pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'-',   lng:'-',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'-'   },
      { no:'C13', criterion:'HIV+',                                                                  pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'(-)', lng:'(-)', mao:'+',  mama:'(-)',col:'+',  bar:'+',  ccv:'+'   },
      { no:'C14', criterion:'ART treatment',                                                         pc:'+',   pp:'+',   inj:'+',   imp:'+',   cu:'+',   lng:'+',   mao:'+',  mama:'+',  col:'+',  bar:'+',  ccv:'+'   },
      { no:'C15', criterion:'Pregnancy',                                                             pc:'-',   pp:'-',   inj:'-',   imp:'-',   cu:'-',   lng:'-',   mao:'-',  mama:'-',  col:'-',  bar:'-',  ccv:'-'   }
    ]
  }
];

/* Flat list kept for back-compat with any code iterating the matrix */
const FP_ELIGIBILITY_MATRIX = FP_ELIGIBILITY_SECTIONS.reduce(function(acc, s){
  return acc.concat(s.rows);
}, []);

const METHOD_COLS = [
  { key: 'pc',   label: 'PC',       full: 'Combined Pills' },
  { key: 'pp',   label: 'PP',       full: 'Progestin-only Pills' },
  { key: 'inj',  label: 'Inject.',  full: 'Injectables' },
  { key: 'imp',  label: 'Implants', full: 'Implants' },
  { key: 'cu',   label: 'DIU-Cu',   full: 'Copper IUD' },
  { key: 'lng',  label: 'IUD-LNG',  full: 'Hormonal IUD (LNG)' },
  { key: 'mao',  label: 'MAO',      full: 'Observation method' },
  { key: 'mama', label: 'MAMA',     full: 'Lactational Amenorrhea method (LAM)' },
  { key: 'col',  label: 'Collier',  full: 'CycleBeads / Standard Days Method' },
  { key: 'bar',  label: 'Barriers', full: 'Barrier methods' },
  { key: 'ccv',  label: 'CCV',      full: 'Vasectomy / Tubal ligation' }
];

function fpCellDisplay(v) {
  return v === FP_ELIG_NA ? 'N/A' : v;
}

/* =============================================================================
   Answer state
   -----------------------------------------------------------------------------
   FP_ELIG_ANSWERS[no] = { val:'Y'|'N', auto:bool, source:string, overridden:bool }
   - setEligAnswer(no, val, {auto, source})  - auto answers never overwrite a
     manual answer or a manual override; manual answers on auto rows mark them
     overridden.
   - clearEligAutoAnswer(no) removes an auto answer when its source data is
     cleared, unless the nurse overrode it manually.
   ============================================================================= */
var FP_ELIG_ANSWERS = {};
var FP_ELIG_VIEW = 'guided';           /* 'guided' | 'paper' */
var FP_ELIG_HOST_ID = null;

/* =============================================================================
   Autosave
   -----------------------------------------------------------------------------
   These 33 answers decide which methods the client may be offered at all, and
   until migration 013 they reached the database only when "Complete
   Consultation" was pressed. A closed tab lost the lot.

   Autosaved rather than button-saved, unlike the obstetric and clinical blocks:
   those are a history taken as one act, where half a block filed as fact would
   be wrong. This is 33 independent judgements, each complete on its own.

   The WHOLE set goes every time - an answer can be RETRACTED (clearing a
   clinical field withdraws the auto answer it produced), and a dropped deletion
   would leave a phantom criterion behind. See api/eligibility.php.
   ============================================================================= */
var FP_ELIG_SAVE_TIMER = null;
var FP_ELIG_SAVE_SEQ   = 0;      /* only the newest reply may paint the status */
var FP_ELIG_RESTORING  = false;  /* painting stored answers is not answering */
var FP_ELIG_LAST_SENT  = null;   /* skip a save that would change nothing */

/* NEVER WRITE OVER ANSWERS THIS PAGE HAS NOT READ
   -----------------------------------------------
   A save replaces the visit's whole stored set. If one went out while the stored
   answers were still being fetched (a slow server, or the date set without a
   change event), it carried only what the clinical form had auto-answered so far,
   and the answers the nurse had given by hand were deleted from the database
   while still showing on screen. Seen in live data: a visit completed with 21
   answers whose working copy was later replaced by just the 2 auto ones.

   So a save only goes out for a (client, date) whose stored answers this page has
   read (or written). Anything answered before that is kept in FP_ELIG_PENDING and
   replayed on top of what was read. */
var FP_ELIG_SYNCED_KEY = null;   /* 'patientId|date' whose stored answers have been read */
var FP_ELIG_LOAD_SEQ   = 0;      /* only the newest read may paint */
var FP_ELIG_LOADING    = false;
var FP_ELIG_PENDING    = {};     /* answered before the stored set was read: code -> answer | null (retracted) */

function eligKey() {
  var pid = window.FP_CURRENT_PATIENT_ID, date = eligVisitDate();
  return (pid && date) ? pid + '|' + date : null;
}
function eligIsSynced() { return !FP_ELIG_LOADING && FP_ELIG_SYNCED_KEY !== null && FP_ELIG_SYNCED_KEY === eligKey(); }
function eligNotePending(no) {
  if (eligIsSynced()) return;
  var a = FP_ELIG_ANSWERS[no];
  FP_ELIG_PENDING[no] = a ? { val: a.val, auto: !!a.auto, source: a.source || '' } : null;
}

function eligVisitDate() {
  var el = document.getElementById('consult-date');
  return (el && el.value) || '';
}

function setEligSaveStatus(text, tone) {
  var el = document.getElementById('elig-save-status');
  if (!el) return;
  el.textContent = text || '';
  el.className = 'elig-save-status' + (tone ? ' ' + tone : '');
}

function scheduleEligSave() {
  if (FP_ELIG_RESTORING) return;
  /* A form reset dispatches change on every field, which retracts every auto
     answer. That is a client switch, not a retraction by the nurse - saving it
     would wipe the assessment of the client just left. */
  if (typeof CONSULT_AUTOSAVE_SUSPENDED !== 'undefined' && CONSULT_AUTOSAVE_SUSPENDED) return;
  if (!window.FP_API || FP_API.mode === 'static') return;
  if (!window.FP_CURRENT_PATIENT_ID) return;
  if (!eligVisitDate()) { setEligSaveStatus('Set the consultation date to save answers.', 'warn'); return; }

  /* The read in flight replays what was answered meanwhile; a visit not read yet is read first. */
  if (FP_ELIG_LOADING) return;
  if (!eligIsSynced()) { loadEligAnswers(window.FP_CURRENT_PATIENT_ID, eligVisitDate()); return; }

  window.clearTimeout(FP_ELIG_SAVE_TIMER);
  /* Long enough that the auto-prefill's burst of setEligAnswer calls becomes
     one request, short enough that a nurse who closes the tab has lost at most
     a second of work. */
  FP_ELIG_SAVE_TIMER = window.setTimeout(persistEligAnswers, 700);
}

function persistEligAnswers() {
  if (!window.FP_API || FP_API.mode === 'static') return;
  var pid  = window.FP_CURRENT_PATIENT_ID;
  var date = eligVisitDate();
  if (!pid || !date) return;
  if (!eligIsSynced()) return;                    /* stored answers not read: do not replace them */

  var payload = JSON.stringify(FP_ELIG_ANSWERS);
  if (payload === FP_ELIG_LAST_SENT) return;      /* nothing changed */

  var seq = ++FP_ELIG_SAVE_SEQ;
  var n = Object.keys(FP_ELIG_ANSWERS).length;
  setEligSaveStatus('Saving...');

  FP_API.saveEligibility(pid, date, FP_ELIG_ANSWERS)
    .then(function (res) {
      if (seq !== FP_ELIG_SAVE_SEQ) return;       /* a newer save is in flight */
      FP_ELIG_LAST_SENT = payload;
      var skipped = (res && res.skipped) || [];
      if (skipped.length) {
        /* Never report a clean save for answers the server refused. */
        setEligSaveStatus(skipped.length + ' answer(s) not stored: ' + skipped.join(', '), 'bad');
        return;
      }
      var count = (res && typeof res.count === 'number') ? res.count : n;
      setEligSaveStatus(count === 0 ? 'No answers yet.'
                                    : 'Saved - ' + count + ' answer' + (count === 1 ? '' : 's') + ' on file.', 'ok');
    })
    .catch(function (err) {
      if (seq !== FP_ELIG_SAVE_SEQ) return;
      /* FP_ELIG_LAST_SENT is deliberately NOT updated: the next change must try
         again rather than think this set is already stored. */
      setEligSaveStatus('NOT saved: ' + ((err && err.message) || 'the server rejected it') +
                        ' - the answers are still sent when you complete the consultation.', 'bad');
    });
}

/** Read this visit's stored answers back onto the matrix, then replay anything answered while it was being read. */
var FP_ELIG_LOAD_PROMISE = null, FP_ELIG_LOAD_KEY = null;
function loadEligAnswers(patientId, date) {
  if (!window.FP_API || FP_API.mode === 'static') return Promise.resolve();
  if (!patientId || !date) return Promise.resolve();
  /* Opening a client calls this from several places at once; one read is enough. */
  var key = patientId + '|' + date;
  if (FP_ELIG_LOADING && FP_ELIG_LOAD_KEY === key && FP_ELIG_LOAD_PROMISE) return FP_ELIG_LOAD_PROMISE;
  var seq = ++FP_ELIG_LOAD_SEQ;
  FP_ELIG_LOADING = true;
  FP_ELIG_LOAD_KEY = key;
  window.clearTimeout(FP_ELIG_SAVE_TIMER);       /* nothing may be written until this read is back */
  return (FP_ELIG_LOAD_PROMISE = Promise.resolve()
    .then(function () { return FP_API.getEligibility(patientId, date); })
    .then(function (res) {
      if (seq !== FP_ELIG_LOAD_SEQ) return;       /* the client or date changed again: a newer read owns the screen */
      FP_ELIG_LOADING = false;
      if (!res || res.ready === false) {
        FP_ELIG_SYNCED_KEY = null;
        setEligSaveStatus('Not storable yet - this database has not run migration 013.', 'bad');
        return;
      }
      /* An empty set arrives from PHP as [] and not {}. Kept as an array it cannot carry the
         answers given afterwards (JSON.stringify drops them), so every save looked like "nothing
         changed" and was skipped: the answers showed on screen and never reached the database. */
      var answers = (res && res.answers && !Array.isArray(res.answers)) ? res.answers : {};
      var pending = FP_ELIG_PENDING; FP_ELIG_PENDING = {};
      FP_ELIG_RESTORING = true;
      try { window.restoreEligAnswers(answers); } finally { FP_ELIG_RESTORING = false; }
      FP_ELIG_SYNCED_KEY = patientId + '|' + date;
      /* What we just painted IS what is stored, so the next real change is the
         first thing worth sending. */
      FP_ELIG_LAST_SENT = JSON.stringify(FP_ELIG_ANSWERS);
      var n = Object.keys(answers).length;
      setEligSaveStatus(n ? 'Saved - ' + n + ' answer' + (n === 1 ? '' : 's') + ' on file.' : '', n ? 'ok' : '');
      /* Answered while the stored set was not yet read (auto answers from the clinical
         form, or a click): put them on top. They schedule a save of stored + these. */
      Object.keys(pending).forEach(function (no) {
        var p = pending[no];
        if (p === null) clearEligAutoAnswer(no);
        else setEligAnswer(no, p.val, p.auto ? { auto: true, source: p.source } : { auto: false });
      });
    })
    .catch(function () {
      if (seq !== FP_ELIG_LOAD_SEQ) return;
      FP_ELIG_LOADING = false;
      FP_ELIG_SYNCED_KEY = null;                  /* the next change tries the read again before saving */
      setEligSaveStatus('Could not read this visit\'s saved answers, so new answers are held back (not saved over them). They are still sent when you complete the consultation.', 'bad');
    }));
}

function setEligAnswer(no, val, meta) {
  meta = meta || {};
  var cur = FP_ELIG_ANSWERS[no];
  if (meta.auto) {
    /* Auto never tramples a manual decision */
    if (cur && (!cur.auto || cur.overridden)) return;
    if (cur && cur.auto && cur.val === val && cur.source === meta.source) return;
    FP_ELIG_ANSWERS[no] = { val: val, auto: true, source: meta.source || 'auto', overridden: false };
  } else {
    var wasAuto = cur && cur.auto;
    FP_ELIG_ANSWERS[no] = { val: val, auto: false, source: '', overridden: !!wasAuto };
  }
  renderEligRow(no);
  recomputeEligibility(FP_ELIG_HOST_ID);
  eligNotePending(no);
  scheduleEligSave();
}

function clearEligAutoAnswer(no) {
  var cur = FP_ELIG_ANSWERS[no];
  if (!cur || !cur.auto || cur.overridden) return;
  delete FP_ELIG_ANSWERS[no];
  renderEligRow(no);
  recomputeEligibility(FP_ELIG_HOST_ID);
  eligNotePending(no);
  scheduleEligSave();
}

function clearAllEligAnswers() {
  FP_ELIG_ANSWERS = {};
  /* A new client: the old client's pending read, held answers and sync state must not leak into this one. */
  FP_ELIG_LOAD_SEQ++; FP_ELIG_LOADING = false; FP_ELIG_SYNCED_KEY = null; FP_ELIG_PENDING = {};
  window.clearTimeout(FP_ELIG_SAVE_TIMER);
  if (FP_ELIG_HOST_ID) buildEligibilityMatrix(FP_ELIG_HOST_ID, { interactive: true });
}

/* ---- Rendering ---- */
function buildEligibilityMatrix(hostId, opts) {
  opts = opts || {};
  var interactive = opts.interactive !== false;
  var host = document.getElementById(hostId);
  if (!host) return;
  FP_ELIG_HOST_ID = hostId;
  host.innerHTML = '';

  if (interactive) {
    var controls = el('div', { class: 'elig-controls' });
    controls.innerHTML =
      '<div class="elig-view-toggle" role="group" aria-label="Matrix view">' +
        '<button type="button" data-elig-view="guided" class="' + (FP_ELIG_VIEW === 'guided' ? 'active' : '') + '">Guided view</button>' +
        '<button type="button" data-elig-view="paper" class="' + (FP_ELIG_VIEW === 'paper' ? 'active' : '') + '">Full paper view (A/B/C)</button>' +
      '</div>' +
      '<span class="elig-hidden-note" id="' + hostId + '-hidden-note"></span>' +
      /* Answers save themselves; this is how the nurse knows they did. */
      '<span aria-live="polite" class="elig-save-status" id="elig-save-status"></span>';
    host.appendChild(controls);
    controls.querySelectorAll('[data-elig-view]').forEach(function(btn){
      btn.addEventListener('click', function(){
        FP_ELIG_VIEW = btn.dataset.eligView;
        controls.querySelectorAll('[data-elig-view]').forEach(function(b){
          b.classList.toggle('active', b.dataset.eligView === FP_ELIG_VIEW);
        });
        applyEligibilityView();
      });
    });
  }

  var wrap = el('div', { class: 'eligibility-table-wrap' });
  var table = el('table', { class: 'eligibility-table' });
  var thead = el('thead');
  var trh = el('tr');
  trh.innerHTML =
    '<th class="col-no">No.</th>' +
    '<th class="col-criteria" style="text-align:left;">Criterion</th>' +
    '<th class="col-answer">Answer ' + (interactive ? '<span style="color:var(--danger)">*</span>' : '') + '</th>' +
    METHOD_COLS.map(function(c){ return '<th title="' + c.full + '">' + c.label + '</th>'; }).join('');
  thead.appendChild(trh);
  table.appendChild(thead);

  var tbody = el('tbody');
  FP_ELIGIBILITY_SECTIONS.forEach(function(section){
    var trs = el('tr', { class: 'elig-section-row' });
    trs.innerHTML = '<td colspan="' + (3 + METHOD_COLS.length) + '">' + section.title + '</td>';
    tbody.appendChild(trs);

    section.rows.forEach(function(row){
      var tr = el('tr', { 'data-elig-row': row.no });
      tr.innerHTML =
        '<td>' + row.no + '</td>' +
        '<td class="criteria">' + row.criterion + '</td>' +
        '<td class="answer-cell">' + (interactive
          ? '<div class="yn-toggle" data-no="' + row.no + '">' +
              '<button type="button" data-val="Y" aria-label="Yes for ' + row.no + '">Y</button>' +
              '<button type="button" data-val="N" aria-label="No for ' + row.no + '">N</button>' +
            '</div><div class="auto-tag hidden"></div>'
          : '<span class="text-muted">--</span>') + '</td>' +
        METHOD_COLS.map(function(c){
          return '<td class="' + verdictClass(row[c.key]) + '">' + fpCellDisplay(row[c.key]) + '</td>';
        }).join('');
      tbody.appendChild(tr);
    });
  });
  table.appendChild(tbody);
  wrap.appendChild(table);
  host.appendChild(wrap);

  var legend = el('div', { class: 'method-legend' });
  legend.innerHTML =
    '<span><span class="swatch" style="background:var(--success-bg)"></span>+ Eligible (Category 1 of WHO MEC)</span>' +
    '<span><span class="swatch" style="background:#FEF9C3"></span>(-) Relative eligibility (Category 2 of WHO MEC)</span>' +
    '<span><span class="swatch" style="background:var(--danger-bg)"></span>- Non eligible (Category 3 and 4 of WHO MEC)</span>' +
    '<span><span class="swatch" style="background:var(--gray-bg)"></span>N/A Not applicable</span>' ;
  host.appendChild(legend);

  var abbr = el('div', { class: 'method-legend method-legend-abbr' });
  abbr.innerHTML = METHOD_COLS.map(function(c){
    return '<span><b>' + c.label + '</b>: ' + c.full + '</span>';
  }).join('');
  host.appendChild(abbr);

  if (interactive) {
    var verdictBlock = el('div', { class: 'eligible-methods-block', id: hostId + '-eligible' });
    verdictBlock.innerHTML =
      '<h4>Eligibility verdict</h4>' +
      '<div class="verdict-panel" id="' + hostId + '-verdict"></div>';
    host.appendChild(verdictBlock);

    host.querySelectorAll('.yn-toggle button').forEach(function(btn){
      btn.addEventListener('click', function(){
        var no = btn.parentElement.dataset.no;
        setEligAnswer(no, btn.dataset.val, { auto: false });
      });
    });

    /* Re-render current answers (after rebuild or draft restore) */
    Object.keys(FP_ELIG_ANSWERS).forEach(renderEligRow);
    recomputeEligibility(hostId);
    applyEligibilityView();
  }
}

function renderEligRow(no) {
  var tr = document.querySelector('[data-elig-row="' + no + '"]');
  if (!tr) return;
  var state = FP_ELIG_ANSWERS[no];
  tr.querySelectorAll('.yn-toggle button').forEach(function(b){
    b.classList.toggle('active-y', !!state && state.val === 'Y' && b.dataset.val === 'Y');
    b.classList.toggle('active-n', !!state && state.val === 'N' && b.dataset.val === 'N');
  });
  var tag = tr.querySelector('.auto-tag');
  if (tag) {
    if (state && state.auto) {
      tag.classList.remove('hidden');
      tag.textContent = 'auto · ' + (state.source || '');
      tag.title = 'Answered automatically from ' + (state.source || 'captured data') + ' - click Y/N to override';
    } else if (state && state.overridden) {
      tag.classList.remove('hidden');
      tag.textContent = 'edited by nurse';
      tag.title = 'This row was auto-answered, then changed manually';
    } else {
      tag.classList.add('hidden');
    }
  }
  tr.classList.toggle('row-yes', !!state && state.val === 'Y');
  applyEligibilityView();
}

/* Guided view: hide rows the system auto-answered "N" (nothing to review). */
function applyEligibilityView() {
  var hidden = 0;
  document.querySelectorAll('[data-elig-row]').forEach(function(tr){
    var state = FP_ELIG_ANSWERS[tr.dataset.eligRow];
    var hide = FP_ELIG_VIEW === 'guided' && !!state && state.auto && !state.overridden && state.val === 'N';
    tr.classList.toggle('elig-row-hidden', hide);
    if (hide) hidden++;
  });
  var note = document.getElementById((FP_ELIG_HOST_ID || '') + '-hidden-note');
  if (note) {
    note.textContent = (FP_ELIG_VIEW === 'guided' && hidden > 0)
      ? hidden + ' row' + (hidden === 1 ? '' : 's') + ' auto-answered "N" hidden - switch to the paper view to verify them.'
      : '';
  }
}

function verdictClass(v) {
  if (v === '+')        return 'cell-yes';
  if (v === '-')        return 'cell-no';
  if (v === '(-)')      return 'cell-caution';
  if (v === FP_ELIG_NA) return 'cell-na';
  return 'cell-na';
}

/* ---- Verdict computation ---- */
function fpEligibilityVerdicts() {
  return METHOD_COLS.map(function(c){
    var eligible = true, caution = false, blockedBy = [], cautionBy = [];
    FP_ELIGIBILITY_MATRIX.forEach(function(r){
      var a = FP_ELIG_ANSWERS[r.no];
      if (!a || a.val !== 'Y') return;
      var cell = r[c.key];
      if (cell === '-' || cell === FP_ELIG_NA) { eligible = false; blockedBy.push(r.no + ' ' + r.criterion); }
      else if (cell === '(-)') { caution = true; cautionBy.push(r.no + ' ' + r.criterion); }
    });
    return { key: c.key, label: c.label, full: c.full,
             eligible: eligible, caution: caution,
             blockedBy: blockedBy, cautionBy: cautionBy };
  });
}

function recomputeEligibility(hostId) {
  if (!hostId) return;
  var panel = document.getElementById(hostId + '-verdict');
  if (!panel) return;

  var verdicts = fpEligibilityVerdicts();
  var answered = Object.keys(FP_ELIG_ANSWERS).length;

  if (answered === 0) {
    panel.innerHTML = '<span class="text-muted">Answer the relevant rows above (or fill the clinical form - many rows answer themselves) to compute eligibility.</span>';
  } else {
    var ok      = verdicts.filter(function(v){ return v.eligible && !v.caution; });
    var caution = verdicts.filter(function(v){ return v.eligible && v.caution; });
    var blocked = verdicts.filter(function(v){ return !v.eligible; });
    var chips = function(list, cls, reasonKey) {
      return list.map(function(v){
        var reasons = reasonKey && v[reasonKey] && v[reasonKey].length ? v[reasonKey].join(' · ') : v.full;
        return '<span class="method-chip ' + cls + '" title="' + reasons.replace(/"/g, '&quot;') + '">' + v.label + '</span>';
      }).join('');
    };
    panel.innerHTML =
      '<div class="verdict-group"><span class="verdict-label ok">Eligible</span><div class="verdict-chips">' +
        (ok.length ? chips(ok, 'chip-ok') : '<span class="text-muted">none</span>') + '</div></div>' +
      '<div class="verdict-group"><span class="verdict-label warn">With caution</span><div class="verdict-chips">' +
        (caution.length ? chips(caution, 'chip-warn', 'cautionBy') : '<span class="text-muted">none</span>') + '</div></div>' +
      '<div class="verdict-group"><span class="verdict-label bad">Not eligible</span><div class="verdict-chips">' +
        (blocked.length ? chips(blocked, 'chip-bad', 'blockedBy') : '<span class="text-muted">none</span>') + '</div></div>';
  }

  /* Notify the consultation form (method decision section) */
  if (typeof window.onEligibilityChange === 'function') {
    window.onEligibilityChange(verdicts, FP_ELIG_ANSWERS);
  }
}

window.buildEligibilityMatrix = buildEligibilityMatrix;
window.FP_ELIGIBILITY_SECTIONS = FP_ELIGIBILITY_SECTIONS;
window.FP_ELIGIBILITY_MATRIX = FP_ELIGIBILITY_MATRIX;
window.METHOD_COLS = METHOD_COLS;
window.setEligAnswer = setEligAnswer;
window.clearEligAutoAnswer = clearEligAutoAnswer;
window.clearAllEligAnswers = clearAllEligAnswers;
window.fpEligibilityVerdicts = fpEligibilityVerdicts;
window.getEligAnswers = function(){ return FP_ELIG_ANSWERS; };
window.loadEligAnswers = loadEligAnswers;
window.persistEligAnswers = persistEligAnswers;
window.restoreEligAnswers = function(saved) {
  FP_ELIG_ANSWERS = (saved && !Array.isArray(saved)) ? saved : {};
  if (!FP_ELIG_RESTORING) Object.keys(FP_ELIG_ANSWERS).forEach(eligNotePending);   /* from the local draft */
  /* Painting saved answers back must not look like the nurse answering them:
     renderEligRow/recompute below touch nothing that saves, but a caller other
     than loadEligAnswers() may reach here from the local draft. */
  if (FP_ELIG_HOST_ID) {
    document.querySelectorAll('[data-elig-row]').forEach(function(tr){ renderEligRow(tr.dataset.eligRow); });
    recomputeEligibility(FP_ELIG_HOST_ID);
  }
};
