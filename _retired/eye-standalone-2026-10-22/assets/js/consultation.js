/* =============================================================================
   consultation.js - the Eye-care consultation (five stages)
   -----------------------------------------------------------------------------
   1 Visit       consultation context (Campaign / Regular, default Regular) and the triage readings
   2 Complaint   presenting eye complaint: tick a symptom, choose RE / LE / BE / None; "Other symptoms" needs text
   3 Assessment  WHO primary-eye-care screen: 11 items, each for the right and the left eye
                 (items 3 and 4 describe both eyes: asked once, written to both, as eBuzima stores them)
   4 Treatment   patient prescribed to (eyewear / pharmacotherapy / both), action taken, education
   5 Close       review, what is missing, then Complete (a completed record is read-only until reopened)

   Rules (requirements, section 2):
   - every change is saved on its own and says Saving... / Saved / NOT saved (with Retry); the server answers the
     whole record each time and re-validates everything;
   - an unanswered item is "not assessed" and stays that way: nothing is pre-filled, no answer is defaulted to
     normal, nothing here derives a referral or an urgency from an answer;
   - a ticked symptom with no eye chosen is shown, and blocks completion; it is never defaulted;
   - if what is already recorded cannot be read, the screen locks instead of looking empty (a save would
     otherwise replace what is stored);
   - diagnoses, medicines, consumables, outcome and the bill stay in the Medisoft consultation (linked above);
     this screen only reads what Medisoft recorded.
   ============================================================================= */

var STAGES = ['visit', 'complaint', 'assessment', 'treatment', 'close'];

var CS = {
  cat: null, pid: null, date: null, client: null, triage: null, diagnoses: null, rec: null,
  loaded: false, loading: false, err: null, stage: 'visit',
  comp: {}, other: '', cSaved: null, cBusy: false, cDirty: false, compTimer: null,
  asm: {}, asmServer: {}, aChain: Promise.resolve(),
  fieldTimers: {}, pending: 0
};

/* ---------------------------------------------------------------- catalogue lookups */
var SYM = {}, EYES = {}, ITEMS = {};
function indexCatalogue(cat) {
  SYM = {}; EYES = {}; ITEMS = {};
  cat.symptom_groups.forEach(function (g) { g.symptoms.forEach(function (s) { SYM[s.code] = { label: s.label, group: g.label }; }); });
  cat.eyes.forEach(function (e) { EYES[e.code] = e; });
  cat.assessment_items.forEach(function (i) { ITEMS[i.no] = i; });
}
function itemOptions(it) {
  return it.kind === 'yes_no' ? CS.cat.yes_no.map(function (o) { return { code: o.code, label: o.label, short: o.label }; }) : it.options;
}
function optionOf(it, code) { return itemOptions(it).filter(function (o) { return o.code === code; })[0] || null; }
function $id(id) { return document.getElementById(id); }

/* ---------------------------------------------------------------- state helpers */
function visitRow() { return CS.rec && CS.rec.visit ? CS.rec.visit : null; }
function isCompleted() { var v = visitRow(); return !!v && v.status === 'completed'; }
/* Why the record cannot be changed right now, or '' when it can. */
function lockReason() {
  if (!CS.loaded) return 'what is already recorded could not be read';
  if (CS.rec && CS.rec.canWrite === false) return 'your role may read the Eye-care record but not change it';
  if (CS.rec && CS.rec.queued === false) return 'this client is not in the Eye-care queue on ' + eyFmtDate(CS.date);
  if (isCompleted()) return 'the record is completed: reopen it on the last stage to change it';
  return '';
}
function mergeRec(rec) { CS.rec = Object.assign({}, CS.rec || {}, rec); }

function setState(id, kind, text, retry) {
  var el = $id(id); if (!el) return;
  el.className = 'ey-state' + (kind ? ' is-' + kind : '');
  el.innerHTML = (kind === 'saving' ? eyIcon('refresh', 14) + ' ' : kind === 'saved' ? eyIcon('check', 14) + ' ' : kind === 'err' ? eyIcon('alert', 14) + ' ' : '') + eyEsc(text || '');
  if (retry) {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm'; b.textContent = 'Retry';
    b.addEventListener('click', retry); el.appendChild(b);
  }
  clearTimeout(el._t);
  if (kind === 'saved') el._t = setTimeout(function () { el.className = 'ey-state'; el.textContent = ''; }, 4000);
}

/* A focus-safe re-render: remember which control had focus, restore it afterwards. */
function withFocus(container, fn) {
  var a = document.activeElement, key = null;
  if (a && container && container.contains(a)) {
    key = ['data-tick', 'data-eye', 'data-ans', 'data-ctx', 'data-tt'].map(function (n) { return a.hasAttribute(n) ? '[' + n + '="' + a.getAttribute(n) + '"]' + (a.hasAttribute('data-sym') ? '[data-sym="' + a.getAttribute('data-sym') + '"]' : '') + (a.hasAttribute('data-item') ? '[data-item="' + a.getAttribute('data-item') + '"]' : '') + (a.hasAttribute('data-side') ? '[data-side="' + a.getAttribute('data-side') + '"]' : '') : ''; }).join('');
  }
  fn();
  if (key) { var t = container.querySelector(key); if (t && !t.disabled) t.focus(); }
}

/* ---------------------------------------------------------------- opening a consultation */
function openConsultation(pid, date) {
  CS.pid = pid; CS.date = date;
  CS.loaded = false; CS.err = null; CS.rec = null; CS.client = null; CS.triage = null; CS.diagnoses = null;
  CS.comp = {}; CS.other = ''; CS.cSaved = null; CS.cBusy = false; CS.cDirty = false;
  CS.asm = {}; CS.asmServer = {}; CS.stage = 'visit'; CS.nv = null;
  try { history.replaceState(null, '', '#consult=' + pid + ',' + date); } catch (e) { /* ignore */ }
  showEyePage('Consultation');
}

function showConsultation() {
  var has = CS.pid != null;
  $id('consult-empty').classList.toggle('hidden', has);
  $id('consult-shell').classList.toggle('hidden', !has);
  if (has && !CS.loaded && !CS.loading) loadConsultation();
}

async function loadConsultation() {
  CS.loading = true; CS.err = null;
  var err = $id('consult-loaderr'); err.classList.add('hidden');
  paintHeader(); paintAll();
  var pid = CS.pid, date = CS.date;
  try {
    if (!CS.cat) { CS.cat = await EYE_API.catalogue(); indexCatalogue(CS.cat); }
    var res = await Promise.all([EYE_API.client(pid, date), EYE_API.record(pid, date)]);
    if (pid !== CS.pid || date !== CS.date) return;
    CS.client = res[0].client; CS.triage = res[0].triage; CS.diagnoses = res[0].diagnoses; CS.rec = res[1];
    CS.comp = {}; (CS.rec.complaints || []).forEach(function (c) { CS.comp[c.symptom_code] = c.affected_eye; });
    CS.other = CS.rec.otherSymptoms || '';
    CS.cSaved = JSON.stringify(compPayload());
    CS.asm = {}; CS.asmServer = {};
    Object.keys(CS.rec.assessment || {}).forEach(function (k) {
      var a = CS.rec.assessment[k]; CS.asm[k] = { right: a.right, left: a.left }; CS.asmServer[k] = { right: a.right, left: a.left };
    });
    CS.loaded = true;
    loadNextVisit(pid, date);
  } catch (e) {
    CS.loaded = false; CS.err = e.message;
    err.innerHTML = '<b>This consultation could not be loaded</b> (' + eyEsc(e.message) + '). What is already recorded is not shown, which does not mean there is none. ' +
      'Nothing can be saved until it loads.<br><button class="btn btn-sm" id="consult-retry" type="button">Retry</button>';
    err.classList.remove('hidden');
    var r = $id('consult-retry'); if (r) r.addEventListener('click', loadConsultation);
  }
  CS.loading = false;
  paintHeader(); paintAll();
}

/* ---------------------------------------------------------------- header + stepper */
function paintHeader() {
  var c = CS.client, d = CS.date;
  $id('cc-ava').textContent = c ? eyInitials(c.name) : '-';
  $id('cc-pid').textContent = CS.pid != null ? CS.pid : '-';
  $id('cc-upid').textContent = c ? c.upid : '-';
  $id('cc-name').textContent = c ? c.name : '-';
  $id('cc-sexage').textContent = c ? (c.sex === 'M' ? 'Male' : 'Female') + ' · ' + (c.age == null ? 'age ?' : c.age + ' yrs') : '-';
  $id('cc-phone').textContent = c && c.phone ? c.phone : '-';
  $id('cc-insurance').textContent = c && c.insurance ? c.insurance : '-';
  $id('cc-date').textContent = d ? eyFmtDate(d) : '-';
  var chip = $id('cc-status'), v = visitRow();
  chip.className = 'ey-status-chip' + (v ? (v.status === 'completed' ? ' is-completed' : ' is-draft') : '');
  chip.textContent = !CS.loaded ? (CS.loading ? 'Loading...' : 'Not loaded') : (!v ? 'Not started' : (v.status === 'completed' ? 'Completed' : 'In progress'));
  $id('cc-medisoft').href = '../opd/opd-adult.php?service=3&client_id=' + encodeURIComponent(CS.pid) + '&date=' + encodeURIComponent(d || '');
}

function paintStepper() {
  var v = visitRow(), nAsm = Object.keys(CS.asm).length, nComp = Object.keys(CS.comp).length;
  var needEye = Object.keys(CS.comp).some(function (k) { return CS.comp[k] === null; });
  var otherPending = CS.comp[CS.cat ? CS.cat.other_symptom_code : 24] !== undefined && !CS.other.trim();
  var st = {
    visit: v ? 'done' : '',
    complaint: (needEye || otherPending) ? 'warn' : (nComp ? 'done' : ''),
    assessment: nAsm ? 'done' : '',
    treatment: v && v.treatmentType != null ? 'done' : '',
    close: isCompleted() ? 'done' : ''
  };
  var lbl = { complaint: nComp ? String(nComp) : '', assessment: nAsm ? nAsm + '/' + (CS.cat ? CS.cat.assessment_items.length : 11) : '' };
  var prevDone = true;
  document.querySelectorAll('#consult-stepper .stage').forEach(function (b) {
    var s = b.dataset.stage, slot = b.querySelector('.stage-state');
    b.classList.toggle('active', s === CS.stage);
    b.classList.toggle('completed', st[s] === 'done');
    b.setAttribute('aria-selected', s === CS.stage ? 'true' : 'false');
    var h = '';
    if (st[s] === 'warn') h = '<span class="stage-badge warn" title="Needs attention">!</span>';
    else if (st[s] === 'done') h = '<span class="stage-badge done" title="Recorded">' + (lbl[s] || '✓') + '</span>';
    slot.innerHTML = h;
  });
  document.querySelectorAll('#consult-stepper .stage-connector').forEach(function (c, i) {
    c.classList.toggle('done', st[STAGES[i]] === 'done');
  });
}

function setStage(s) {
  if (STAGES.indexOf(s) < 0) return;
  CS.stage = s;
  document.querySelectorAll('.fp-form-pane').forEach(function (p) { p.classList.toggle('active', p.dataset.tab === s); });
  var i = STAGES.indexOf(s);
  $id('step-prev').disabled = i === 0;
  $id('step-next').classList.toggle('hidden', i === STAGES.length - 1);
  if (s === 'close') paintClose();
  paintStepper();
  try { window.scrollTo(0, 0); } catch (e) { /* ignore */ }
}

function paintAll() {
  paintContext(); paintTriage(); paintComp(); paintAsm(); paintTreatment(); paintNextVisit(); paintClose(); paintStepper();
  setStage(CS.stage);
}

/* ---------------------------------------------------------------- generic visit-field save */
function saveField(field, value, stateId, retryFn) {
  var why = lockReason();
  if (why) { setState(stateId, 'err', 'NOT saved: ' + why); return Promise.resolve(false); }
  setState(stateId, 'saving', 'Saving...'); CS.pending++;
  return EYE_API.saveField(CS.pid, CS.date, field, value).then(function (rec) {
    mergeRec(rec); setState(stateId, 'saved', 'Saved');
    paintHeader(); paintStepper(); if (CS.stage === 'close') paintClose();
    return true;
  }).catch(function (e) {
    setState(stateId, 'err', 'NOT saved: ' + e.message, retryFn || function () { saveField(field, value, stateId, retryFn); });
    return false;
  }).then(function (ok) { CS.pending--; return ok; });
}

/* ---------------------------------------------------------------- 1. visit */
function paintContext() {
  var seg = $id('ctx-seg'); if (!seg) return;
  var v = visitRow(), cat = CS.cat;
  if (!cat) { seg.innerHTML = ''; return; }
  var cur = v ? v.context : null, shown = cur != null ? cur : cat.default_context, locked = !!lockReason();
  withFocus(seg, function () {
    seg.innerHTML = cat.contexts.map(function (c) {
      return '<button type="button" class="ey-opt" data-ctx="' + c.code + '" role="radio" aria-checked="' + (shown === c.code) + '" aria-pressed="' + (shown === c.code) + '"' + (locked ? ' disabled' : '') + '>' + eyEsc(c.label) + '</button>';
    }).join('');
  });
  $id('ctx-sub').textContent = CS.loaded && !v
    ? 'Regular consultation is the default and is stored with the first eye-care entry. Choose Campaign if this is an outreach visit.'
    : 'Eye care runs outreach campaigns as well as regular consultations; the Eye Register keeps them apart.';
}

function paintTriage() {
  var el = $id('triage-card'), t = CS.triage;
  if (!CS.loaded) { el.innerHTML = '<span class="ey-muted">' + (CS.loading ? 'Loading...' : '-') + '</span>'; return; }
  if (!t) { el.innerHTML = '<span class="ey-muted">No triage reading was recorded for this client on ' + eyEsc(eyFmtDate(CS.date)) + '.</span>'; return; }
  var chips = [
    ['Weight', t.weight, 'kg'], ['Height', t.height, 'cm'],
    ['Blood pressure', t.bpSys != null && t.bpDia != null ? t.bpSys + '/' + t.bpDia : null, 'mmHg'],
    ['Temperature', t.temp, '°C'], ['Pulse', t.pulse, 'bpm'], ['SpO₂', t.spo2, '%']
  ].filter(function (c) { return c[1] != null; });
  el.innerHTML = chips.length ? '<div class="ey-chips">' + chips.map(function (c) { return '<div class="ey-chip"><span>' + c[0] + '</span><b>' + eyEsc(c[1]) + '</b> ' + c[2] + '</div>'; }).join('') + '</div>'
    : '<span class="ey-muted">Triage was done, but none of these readings was recorded.</span>';
}

/* ---------------------------------------------------------------- 2. complaint */
function compPayload() {
  var other = CS.cat ? CS.cat.other_symptom_code : 24, list = [];
  Object.keys(CS.comp).forEach(function (k) {
    var c = Number(k);
    if (c === other && !CS.other.trim()) return;       // held back until it is described
    list.push({ symptom_code: c, affected_eye: CS.comp[k] });
  });
  list.sort(function (a, b) { return a.symptom_code - b.symptom_code; });
  return { complaints: list, other: CS.comp[other] !== undefined && CS.other.trim() ? CS.other.trim() : null };
}

function paintComp() {
  var body = $id('comp-body'); if (!body) return;
  if (!CS.cat || !CS.loaded) { body.innerHTML = '<span class="ey-muted">' + (CS.loading ? 'Loading...' : 'Not available until the consultation loads.') + '</span>'; return; }
  var locked = !!lockReason(), other = CS.cat.other_symptom_code;
  withFocus(body, function () {
    var h = '<div class="ey-cgrid' + (locked ? ' ey-ro' : '') + '">';
    CS.cat.symptom_groups.forEach(function (g) {
      h += '<div class="ey-group"><div class="ey-gt">' + eyEsc(g.label) + '</div>';
      g.symptoms.forEach(function (s) {
        var on = CS.comp[s.code] !== undefined, eye = on ? CS.comp[s.code] : null;
        h += '<div class="ey-sym"><button type="button" class="ey-tick" data-tick="' + s.code + '" aria-pressed="' + on + '"' + (locked ? ' disabled' : '') + '><span class="ey-box" aria-hidden="true"></span><span>' + eyEsc(s.label) + '</span></button>';
        if (on) {
          h += '<div class="ey-eye' + (eye === null ? ' is-needs' : '') + '" role="group" aria-label="Affected eye: ' + eyEsc(s.label) + '">' +
            CS.cat.eyes.map(function (e) {
              return '<button type="button" class="ey-eyeb" data-eye="' + e.code + '" data-sym="' + s.code + '" aria-pressed="' + (eye === e.code) + '" title="' + eyEsc(e.label) + '"' + (locked ? ' disabled' : '') + '>' + eyEsc(e.short) + '</button>';
            }).join('') + '</div>';
          if (eye === null) h += '<div class="ey-needs">Choose the affected eye</div>';
          if (s.needs_text) {
            h += '<div class="ey-other"><label for="comp-other">Describe the other symptoms <span class="ey-req">required</span></label>' +
              '<textarea id="comp-other" rows="2" maxlength="2000"' + (locked ? ' disabled' : '') + '></textarea>' +
              '<div class="ey-hold" id="comp-other-hold"' + (CS.other.trim() ? ' hidden' : '') + '>Not saved yet: it is saved as soon as you describe these symptoms.</div></div>';
          }
        }
        h += '</div>';
      });
      h += '</div>';
    });
    body.innerHTML = h + '</div>';
    var ta = $id('comp-other'); if (ta) ta.value = CS.other;
  });
}

function saveComp() {
  var why = lockReason();
  if (why) { setState('comp-state', 'err', 'NOT saved: ' + why); return; }
  var p = compPayload(), sig = JSON.stringify(p);
  if (sig === CS.cSaved) { setState('comp-state', CS.cBusy ? 'saving' : 'saved', CS.cBusy ? 'Saving...' : 'Saved'); return; }
  if (CS.cBusy) { CS.cDirty = true; return; }
  CS.cBusy = true; CS.pending++; setState('comp-state', 'saving', 'Saving...');
  EYE_API.saveComplaints(CS.pid, CS.date, p.complaints, p.other).then(function (rec) {
    CS.cSaved = sig; mergeRec(rec);
    CS.cBusy = false; CS.pending--;
    if (CS.cDirty) { CS.cDirty = false; saveComp(); return; }
    setState('comp-state', 'saved', 'Saved'); paintHeader(); paintStepper(); if (CS.stage === 'close') paintClose();
  }).catch(function (e) {
    CS.cBusy = false; CS.cDirty = false; CS.pending--;
    setState('comp-state', 'err', 'NOT saved: ' + e.message, saveComp);
  });
}

function bindComp() {
  var body = $id('comp-body');
  body.addEventListener('click', function (e) {
    if (lockReason()) return;
    var other = CS.cat.other_symptom_code, t = e.target.closest('[data-tick]');
    if (t) {
      var c = Number(t.dataset.tick);
      if (CS.comp[c] !== undefined) { delete CS.comp[c]; if (c === other) CS.other = ''; } else CS.comp[c] = null;
      paintComp(); paintStepper(); saveComp(); return;
    }
    var b = e.target.closest('[data-eye]');
    if (b) {
      var s = Number(b.dataset.sym), eye = Number(b.dataset.eye);
      CS.comp[s] = eye;                  // an eye is chosen, never cleared by a second click: untick the symptom to remove it
      paintComp(); paintStepper(); saveComp();
    }
  });
  body.addEventListener('input', function (e) {
    if (e.target.id !== 'comp-other') return;
    CS.other = e.target.value;
    var hold = $id('comp-other-hold'); if (hold) hold.hidden = !!CS.other.trim();
    paintStepper();
    clearTimeout(CS.compTimer); CS.compTimer = setTimeout(saveComp, 800);
  });
  body.addEventListener('focusout', function (e) {
    if (e.target.id === 'comp-other') { clearTimeout(CS.compTimer); saveComp(); }
  });
}

/* ---------------------------------------------------------------- 3. assessment */
function asmAnswer(no, side) {
  var a = CS.asm[no];
  if (!a) return null;
  if (side === 'both') return a.right != null && a.right === a.left ? a.right : null;
  return a[side] == null ? null : a[side];
}

function asmCell(no, side, it, locked) {
  var cur = asmAnswer(no, side);
  return '<div class="ey-seg" role="radiogroup" aria-label="' + eyEsc(it.label) + (side === 'both' ? ' (both eyes)' : side === 'right' ? ' (right eye)' : ' (left eye)') + '">' +
    itemOptions(it).map(function (o) {
      return '<button type="button" class="ey-opt" data-ans="' + o.code + '" data-item="' + no + '" data-side="' + side + '" aria-pressed="' + (cur === o.code) + '"' + (locked ? ' disabled' : '') + '>' + eyEsc(o.label) + '</button>';
    }).join('') + '</div>' + (cur === null ? '<div class="ey-notasm">not assessed</div>' : '');
}

function paintAsm() {
  var body = $id('asm-body'); if (!body) return;
  if (!CS.cat || !CS.loaded) { body.innerHTML = '<span class="ey-muted">' + (CS.loading ? 'Loading...' : 'Not available until the consultation loads.') + '</span>'; return; }
  var locked = !!lockReason();
  withFocus(body, function () {
    var h = '<div class="table-scroll"><table class="ey-asm' + (locked ? ' ey-ro' : '') + '"><thead><tr><th>#</th><th>Item</th><th>Right eye</th><th>Left eye</th></tr></thead><tbody>';
    CS.cat.assessment_items.forEach(function (it) {
      h += '<tr><td class="ey-no">' + it.no + '</td><td class="ey-q">' + eyEsc(it.label) + (it.both_eyes ? '<small>Describes both eyes: answer once.</small>' : '') + '</td>';
      if (it.both_eyes) h += '<td class="ey-both" colspan="2">' + asmCell(it.no, 'both', it, locked) + '</td>';
      else h += '<td>' + asmCell(it.no, 'right', it, locked) + '</td><td>' + asmCell(it.no, 'left', it, locked) + '</td>';
      h += '</tr>';
    });
    body.innerHTML = h + '</tbody></table></div>';
  });
}

function chooseAsm(no, side, code) {
  var why = lockReason();
  if (why) { setState('asm-state', 'err', 'NOT saved: ' + why); return; }
  var next = asmAnswer(no, side) === code ? null : code;
  var a = CS.asm[no] || { right: null, left: null };
  if (side === 'both') { a.right = next; a.left = next; } else { a[side] = next; }
  if (a.right == null && a.left == null) delete CS.asm[no]; else CS.asm[no] = a;
  paintAsm(); paintStepper();
  var item = side === 'both' ? { item_no: no, both: next } : (function () { var o = { item_no: no }; o[side] = next; return o; })();
  CS.pending++; setState('asm-state', 'saving', 'Saving...');
  CS.aChain = CS.aChain.then(function () {
    return EYE_API.saveAssessment(CS.pid, CS.date, [item]).then(function (rec) {
      mergeRec(rec);
      var s = (rec.assessment || {})[no];
      if (s) CS.asmServer[no] = { right: s.right, left: s.left }; else delete CS.asmServer[no];
      setState('asm-state', 'saved', 'Saved'); paintHeader(); paintStepper(); if (CS.stage === 'close') paintClose();
    }).catch(function (e) {
      var sv = CS.asmServer[no];                    // put back what is really stored
      if (sv) CS.asm[no] = { right: sv.right, left: sv.left }; else delete CS.asm[no];
      paintAsm(); paintStepper();
      setState('asm-state', 'err', 'NOT saved (item ' + no + '): ' + e.message, function () { chooseAsm(no, side, code); });
    }).then(function () { CS.pending--; });
  });
}

function bindAsm() {
  $id('asm-body').addEventListener('click', function (e) {
    var b = e.target.closest('[data-ans]'); if (!b) return;
    chooseAsm(Number(b.dataset.item), b.dataset.side, Number(b.dataset.ans));
  });
}

/* ---------------------------------------------------------------- 4. treatment */
function paintTreatment() {
  var seg = $id('tt-seg'); if (!seg) return;
  var v = visitRow(), locked = !!lockReason() && CS.loaded ? true : !CS.loaded;
  if (CS.cat) {
    var cur = v && v.treatmentType != null ? v.treatmentType : null;
    withFocus(seg, function () {
      seg.innerHTML = CS.cat.treatment_types.map(function (t) {
        return '<button type="button" class="ey-opt" data-tt="' + t.code + '" role="radio" aria-checked="' + (cur === t.code) + '" aria-pressed="' + (cur === t.code) + '"' + (locked ? ' disabled' : '') + '>' + eyEsc(t.label) + '</button>';
      }).join('') + (cur !== null && !locked ? '<button type="button" class="btn btn-sm" id="tt-clear">Clear</button>' : '');
    });
  }
  [['tx-action', 'treatmentAction'], ['tx-education', 'education']].forEach(function (p) {
    var el = $id(p[0]); el.disabled = locked;
    if (document.activeElement !== el) el.value = v && v[p[1]] != null ? v[p[1]] : '';
  });
}

/* ---------------------------------------------------------------- 4b. next visit (eye_appointment, migration 003) */
async function loadNextVisit(pid, date) {
  try {
    var d = await EYE_API.appointmentsFor(pid, date);
    if (pid !== CS.pid || date !== CS.date) return;
    CS.nv = { row: d.forVisit || null, types: d.types || [], defaultType: d.defaultType || '', off: false };
  } catch (e) {
    if (pid !== CS.pid || date !== CS.date) return;
    CS.nv = { row: null, types: [], defaultType: '', off: true, why: e.code === 'not_installed' ? 'The appointment book is not installed on this database yet (migration 003).' : e.message };
  }
  paintNextVisit();
}

/* The next visit may be booked on a completed record too (that is when it is usually decided); it needs a writer and a queued client. */
function nvLock() {
  if (!CS.loaded) return 'what is already recorded could not be read';
  if (CS.rec && CS.rec.canWrite === false) return 'your role may read the Eye-care record but not change it';
  if (CS.rec && CS.rec.queued === false) return 'this client is not in the Eye-care queue on ' + eyFmtDate(CS.date);
  return '';
}

function paintNextVisit() {
  var card = $id('nv-card'); if (!card) return;
  var nv = CS.nv, why = !nv ? 'loading' : (nv.off ? nv.why : nvLock());
  var dateEl = $id('nv-date'), typeEl = $id('nv-type'), noteEl = $id('nv-note');
  var row = nv && nv.row;
  if (nv && !nv.off && !typeEl.options.length) {
    typeEl.innerHTML = nv.types.map(function (t) { return '<option value="' + eyEsc(t) + '">' + eyEsc(t) + '</option>'; }).join('');
  }
  var minD = new Date((CS.date || eyToday()) + 'T00:00:00'); minD.setDate(minD.getDate() + 1);
  var min = eyLocalISO(minD), today = eyToday(); if (min < today) min = today;
  dateEl.min = min;
  if (document.activeElement !== dateEl) dateEl.value = row ? row.apptDate : '';
  if (document.activeElement !== typeEl) typeEl.value = row ? row.apptType : (nv ? nv.defaultType : '');
  if (document.activeElement !== noteEl) noteEl.value = row && row.note ? row.note : '';
  var off = !!why;
  [dateEl, typeEl, noteEl].forEach(function (e) { e.disabled = off; });
  $id('nv-save').disabled = off;
  $id('nv-save').textContent = row ? 'Change booking' : 'Book next visit';
  $id('nv-clear').disabled = off || !row;
  var st = $id('nv-state');
  if (nv && nv.off) setState('nv-state', 'err', why);
  else if (why && why !== 'loading') setState('nv-state', '', 'Not editable: ' + why + '.');
  else if (row) setState('nv-state', '', 'Booked: ' + eyFmtDate(row.apptDate) + ' (' + row.apptType + ', ' + row.status + ').');
  else if (nv) setState('nv-state', '', 'No next visit is booked from this visit.');
}

async function saveNextVisit() {
  if (nvLock()) return;
  var date = $id('nv-date').value;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) { setState('nv-state', 'err', 'NOT saved: choose the date of the next visit.'); return; }
  setState('nv-state', 'saving', 'Saving...'); CS.pending++;
  try {
    var row = await EYE_API.bookAppointment(CS.pid, CS.date, date, $id('nv-type').value, $id('nv-note').value.trim() || null);
    CS.nv = Object.assign({}, CS.nv, { row: row.appointment || row });
    paintNextVisit(); setState('nv-state', 'saved', 'Next visit booked for ' + eyFmtDate(date));
    if (typeof apRefreshBadge === 'function') apRefreshBadge();
  } catch (e) { setState('nv-state', 'err', 'NOT saved: ' + e.message, saveNextVisit); }
  CS.pending--;
}

async function clearNextVisit() {
  if (nvLock() || !(CS.nv && CS.nv.row)) return;
  setState('nv-state', 'saving', 'Cancelling...'); CS.pending++;
  try {
    await EYE_API.clearAppointment(CS.pid, CS.date);
    CS.nv = Object.assign({}, CS.nv, { row: null });
    paintNextVisit(); setState('nv-state', 'saved', 'The booking was cancelled');
    if (typeof apRefreshBadge === 'function') apRefreshBadge();
  } catch (e) { setState('nv-state', 'err', 'NOT cancelled: ' + e.message, clearNextVisit); }
  CS.pending--;
}

function bindTreatment() {
  $id('nv-save').addEventListener('click', saveNextVisit);
  $id('nv-clear').addEventListener('click', clearNextVisit);
  $id('tt-seg').addEventListener('click', function (e) {
    if (lockReason()) return;
    var clr = e.target.closest('#tt-clear');
    if (clr) { saveField('treatment_type', '', 'tt-state').then(paintTreatment); return; }
    var b = e.target.closest('[data-tt]'); if (!b) return;
    var cur = visitRow() ? visitRow().treatmentType : null, code = Number(b.dataset.tt);
    saveField('treatment_type', cur === code ? '' : code, 'tt-state').then(paintTreatment);
  });
  $id('ctx-seg').addEventListener('click', function (e) {
    var b = e.target.closest('[data-ctx]'); if (!b || lockReason()) return;
    var code = Number(b.dataset.ctx), v = visitRow();
    if (v && v.context === code) return;
    saveField('context', code, 'ctx-state').then(paintContext);
  });
  [['tx-action', 'treatment_action', 'treatmentAction', 'action-state'], ['tx-education', 'education', 'education', 'education-state']].forEach(function (p) {
    var el = $id(p[0]);
    function flush() {
      clearTimeout(CS.fieldTimers[p[1]]);
      var v = visitRow(), cur = v && v[p[2]] != null ? v[p[2]] : '';
      if (el.value === cur) return;
      if (!v && el.value.trim() === '') return;            // a blank never creates a record
      saveField(p[1], el.value, p[3], flush);
    }
    el.addEventListener('input', function () { clearTimeout(CS.fieldTimers[p[1]]); CS.fieldTimers[p[1]] = setTimeout(flush, 1000); });
    el.addEventListener('blur', flush);
  });
}

/* ---------------------------------------------------------------- 5. review and close */
function compSummary() {
  var codes = Object.keys(CS.comp).map(Number).sort(function (a, b) { return a - b; });
  return codes.map(function (c) {
    var eye = CS.comp[c];
    return eyEsc(SYM[c] ? SYM[c].label : '#' + c) + ' - ' + (eye === null ? '<b>eye not chosen</b>' : eyEsc(EYES[eye] ? EYES[eye].short : eye));
  });
}

function paintClose() {
  var body = $id('close-body'); if (!body) return;
  if (!CS.loaded || !CS.cat) { body.innerHTML = '<div class="ey-card"><span class="ey-muted">' + (CS.loading ? 'Loading...' : 'Not available until the consultation loads.') + '</span></div>'; return; }
  var v = visitRow(), check = (CS.rec && CS.rec.check) || { blocking: [], notes: [] };
  var ctxLabel = (CS.cat.contexts.filter(function (c) { return c.code === (v && v.context != null ? v.context : CS.cat.default_context); })[0] || {}).label;
  var tt = v && v.treatmentType != null ? (CS.cat.treatment_types.filter(function (t) { return t.code === v.treatmentType; })[0] || {}).label : null;
  var asmRows = CS.cat.assessment_items.map(function (it) {
    var n = it.no;
    if (it.both_eyes) { var o = optionOf(it, asmAnswer(n, 'both')); return '<li>' + n + '. ' + eyEsc(it.label) + ' - ' + (o ? '<b>' + eyEsc(o.short) + '</b> (both eyes)' : '<span class="ey-dash">not assessed</span>') + '</li>'; }
    var r = optionOf(it, asmAnswer(n, 'right')), l = optionOf(it, asmAnswer(n, 'left'));
    return '<li>' + n + '. ' + eyEsc(it.label) + ' - RE ' + (r ? '<b>' + eyEsc(r.short) + '</b>' : '<span class="ey-dash">-</span>') + ' · LE ' + (l ? '<b>' + eyEsc(l.short) + '</b>' : '<span class="ey-dash">-</span>') + '</li>';
  }).join('');
  var comp = compSummary();
  var h = '<div class="ey-card"><div class="ey-review">' +
    '<div class="ey-box-card"><h3>Visit</h3><ul><li>Context: <b>' + eyEsc(ctxLabel || '-') + '</b>' + (v ? '' : ' (default, not stored yet)') + '</li><li>Visit date: ' + eyEsc(eyFmtDate(CS.date)) + '</li>' + (v && v.visitCode ? '<li>Visit code: ' + eyEsc(v.visitCode) + '</li>' : '') + '</ul></div>' +
    '<div class="ey-box-card"><h3>Presenting complaint</h3>' + (comp.length ? '<ul>' + comp.map(function (x) { return '<li>' + x + '</li>'; }).join('') + '</ul>' : '<span class="ey-dash">none ticked</span>') +
      (CS.other.trim() && CS.comp[CS.cat.other_symptom_code] !== undefined ? '<p style="margin-top:6px">Other: ' + eyEsc(CS.other.trim()) + '</p>' : '') + '</div>' +
    '<div class="ey-box-card"><h3>Eye assessment</h3><ul>' + asmRows + '</ul></div>' +
    '<div class="ey-box-card"><h3>Treatment</h3><ul><li>Prescribed to: ' + (tt ? '<b>' + eyEsc(tt) + '</b>' : '<span class="ey-dash">not chosen</span>') + '</li>' +
      '<li>Action taken: ' + (v && v.treatmentAction ? eyEsc(v.treatmentAction) : '<span class="ey-dash">-</span>') + '</li>' +
      '<li>Education: ' + (v && v.education ? eyEsc(v.education) : '<span class="ey-dash">-</span>') + '</li></ul></div>' +
    '<div class="ey-box-card"><h3>Recorded in Medisoft today</h3>' +
      (CS.diagnoses === null ? '<span class="ey-dash">The Medisoft diagnoses could not be read.</span>' : (CS.diagnoses.length ? '<ul>' + CS.diagnoses.map(function (d) { return '<li>' + eyEsc(d) + '</li>'; }).join('') + '</ul>' : '<span class="ey-dash">No diagnosis recorded yet.</span>')) +
      '<p style="margin-top:8px" class="ey-muted">Diagnosis, medicines, consumables, outcome and the bill are recorded in the Medisoft consultation.</p>' +
      '<a class="btn btn-sm" href="' + eyEsc($id('cc-medisoft').getAttribute('href')) + '" target="_blank" rel="noopener">Open the Medisoft consultation</a></div>' +
    '</div>';
  if (check.blocking.length) h += '<div class="ey-box-card is-block"><h3>Fix before completing</h3><ul>' + check.blocking.map(function (x) { return '<li>' + eyEsc(x) + '</li>'; }).join('') + '</ul></div>';
  if (check.notes.length) h += '<div class="ey-box-card is-note"><h3>Not recorded</h3><ul>' + check.notes.map(function (x) { return '<li>' + eyEsc(x) + '</li>'; }).join('') + '</ul><p class="ey-muted" style="margin-top:6px">These are not errors: an item that was not asked stays "not assessed".</p></div>';
  if (isCompleted()) {
    h += '<div class="ey-box-card is-done"><b>This record is completed</b>' + (v.completedAt ? ' on ' + eyEsc(v.completedAt) : '') + '. It is read-only until it is reopened.' +
      '<div class="ey-actions">' + (CS.rec.canWrite === false ? '' : '<button class="btn" id="close-reopen" type="button">Reopen the record</button>') + '</div></div>';
  } else {
    var why = !v ? 'Nothing is recorded yet.' : (CS.rec.canWrite === false ? 'Your role may read this record but not complete it.' : (CS.rec.queued === false ? 'This client is not in the Eye-care queue on this date.' : (check.blocking.length ? 'Fix the items above first.' : '')));
    h += '<div class="ey-actions"><button class="btn btn-blue" id="close-complete" type="button"' + (why ? ' disabled' : '') + '>Complete the eye-care record</button>' + (why ? '<span class="ey-muted">' + eyEsc(why) + '</span>' : '') + '</div>';
  }
  h += '<div class="ey-state" id="close-state" role="status" aria-live="polite"></div></div>';
  body.innerHTML = h;
}

async function flushSaves() {
  clearTimeout(CS.compTimer);
  document.querySelectorAll('#page-consultation textarea').forEach(function (t) { t.dispatchEvent(new Event('blur')); });
  var guard = 0;
  while ((CS.cBusy || CS.cDirty || CS.pending > 0) && guard++ < 100) await new Promise(function (r) { setTimeout(r, 100); });
}

async function completeRecord() {
  await flushSaves();
  var check = (CS.rec && CS.rec.check) || { blocking: [], notes: [] };
  if (check.blocking.length) { paintClose(); return; }
  if (check.notes.length) {
    var ok = await eyConfirm({ title: 'Complete with items not recorded?', confirmLabel: 'Complete the record',
      bodyHtml: '<p>These were not recorded:</p><ul style="margin:8px 0 8px 18px">' + check.notes.map(function (x) { return '<li>' + eyEsc(x) + '</li>'; }).join('') + '</ul><p>You can reopen the record later to add them.</p>' });
    if (!ok) return;
  }
  setState('close-state', 'saving', 'Completing...');
  try {
    mergeRec(await EYE_API.complete(CS.pid, CS.date));
    eyToast('Eye-care record completed', 'success');
    paintHeader(); paintAll();
  } catch (e) { setState('close-state', 'err', 'NOT completed: ' + e.message, completeRecord); }
}

async function reopenRecord() {
  setState('close-state', 'saving', 'Reopening...');
  try {
    mergeRec(await EYE_API.reopen(CS.pid, CS.date));
    eyToast('Record reopened: it can be changed again', 'info');
    paintHeader(); paintAll();
  } catch (e) { setState('close-state', 'err', 'NOT reopened: ' + e.message, reopenRecord); }
}

/* ---------------------------------------------------------------- wiring */
document.addEventListener('DOMContentLoaded', function () {
  bindComp(); bindAsm(); bindTreatment();
  document.querySelectorAll('#consult-stepper .stage').forEach(function (b) { b.addEventListener('click', function () { setStage(b.dataset.stage); }); });
  $id('step-prev').addEventListener('click', function () { setStage(STAGES[Math.max(0, STAGES.indexOf(CS.stage) - 1)]); });
  $id('step-next').addEventListener('click', function () { setStage(STAGES[Math.min(STAGES.length - 1, STAGES.indexOf(CS.stage) + 1)]); });
  $id('cc-change').addEventListener('click', function () { openQueuePicker(); });
  $id('consult-pick').addEventListener('click', function () { openQueuePicker(); });
  $id('consult-to-worklist').addEventListener('click', function () { showEyePage('Worklist'); });
  $id('close-body').addEventListener('click', function (e) {
    if (e.target.closest('#close-complete')) completeRecord();
    else if (e.target.closest('#close-reopen')) reopenRecord();
  });
  window.addEventListener('beforeunload', function (e) {
    if (CS.pending > 0 || CS.cBusy || CS.cDirty) { e.preventDefault(); e.returnValue = ''; }
  });
});
