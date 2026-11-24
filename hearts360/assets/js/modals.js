/* ───────────────────────────────────────────────────────────────────────────
   API INTEGRATION POINT
     • The patient modal currently reads info from the clicked row.
       Replace with: const detail = await fetchPatientDetail(id);  // api.js
     • The care modal's "Close encounter" button is a BACKEND ACTION:
       it should POST the encounter payload via api.js → saveEncounter().
     • The HIE modal body is intentionally empty — connect via
       api.js → fetchHieRecords(patientId).
   ─────────────────────────────────────────────────────────────────────────── */

/* ─── Local calendar dates ───────────────────────────────────────────────────
   Defined at file scope on purpose. modals.js is a series of separate IIFEs
   (patient modal, medication tab, vitals/trends, ...), and these were first
   written inside the vitals block - so the medication block calling them threw
   ReferenceError. Both call sites sat behind an empty .catch(), which swallowed
   it: today's medication plan simply rendered empty with nothing in the console.

   The server writes local wall-clock timestamps ("2026-09-01 01:04:01") in
   Africa/Kigali (UTC+2). Building a Date from one and formatting it back with
   toISOString() converts to UTC, so anything recorded between midnight and
   02:00 reads as YESTERDAY. Compare the date part as a string instead. */
function localTodayIso() {
  var d = new Date();
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
function localDateIso(offsetDays) {
  var d = new Date();
  if (offsetDays) { d.setDate(d.getDate() + offsetDays); }
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
function serverDateOnly(s) {
  return String(s || '').trim().slice(0, 10);
}

/* ─── WHO/ISH 10-year CVD risk — subregion AFR E (includes Rwanda) ───────────
   File scope on purpose (see the note above): renderCvdRisk lives in one IIFE
   and index.html's lab-result hook calls cvdCholToMmol from outside them all.

   The risk engine the widget was written against (`whoCvdRisk`) never existed —
   the widget checked `typeof whoCvdRisk` and silently hid itself, so it had
   never rendered. This is the implementation.

   DATA PROVENANCE — clinicians can audit this:
   The lookup encodes the WHO/ISH 2007 cardiovascular risk prediction charts
   for epidemiological subregion AFR E (Eastern/Southern Africa incl. Rwanda),
   both variants: WITH total cholesterol and WITHOUT (used automatically when
   no cholesterol is available). Cell values were taken verbatim from the
   peer-reviewed whoishRisk R package (Collins et al., F1000Research 2016,
   github.com/DylanRJCollins/whoishRisk, inst/extdata/WHO_ISH_Scores.csv,
   column AFR_E — 768 cells), NOT retyped by hand from the printed charts.
   Bands: 0=<10%  1=10–<20%  2=20–<30%  3=30–<40%  4=≥40%.
   Input binning mirrors the package exactly:
     age  <50→40-band, 50–59, 60–69, ≥70   (charts apply to ~40+)
     chol <4.5→4, 4.5–<5.5→5, 5.5–<6.5→6, 6.5–<7.5→7, ≥7.5→8 (mmol/L); 0 = no-chol chart
     SBP  <140→120-band, 140–159, 160–179, ≥180
   Index = ((((age*2+sex)*2+dm)*2+smoker)*4+sbp)*6+chol over the string below.
   Spot-checked against the printed AFR E charts: M 55 smoker+diabetic SBP 165
   chol 6.8 → ≥40%; F 64 non-smoker non-diabetic SBP 134 chol 5.2 → <10%. */
var WHO_ISH_AFR_E = ''
    + '000000000000000012111234000000000001000123223444000000000001000124223444000001000022001244233444'
    + '000000000001000122112344000001000013101234334444000001000012001234334444000001000124212444444444'
    + '000000000001000012111234000000000001000123323444000001000012000124323444000001000122111244434444'
    + '000000000001000122112344000001000113111234334444000001000012001234334444000011001234213444444444'
    + '000000000001000012212234000000000011101123323444000012001122111234334444000111111222212344444444'
    + '000000000011000122212344000011000113111234334444000012001122111234434444000123111234223444444444'
    + '000001000011000112212234000011001112111123323444000112111123212234434444111113212234323444444444'
    + '000011000111101122212344000111111123112234334444001112111222212334434444111233212344323444444444';

var WHO_ISH_BANDS = [
  { label: '<10%',    band: 'Low',       high: false },
  { label: '10–<20%', band: 'Moderate',  high: false },
  { label: '20–<30%', band: 'High',      high: false },
  { label: '30–<40%', band: 'Very high', high: true },
  { label: '≥40%',    band: 'Very high', high: true }
];

/* {sex, age, smoker, diabetes, sbp, cholMmol} → {label, band, high, noChol}
   or {error: 'no_sex'|'no_age'|'no_bp'}. `high` = ≥30% (tightens BP target). */
function whoCvdRisk(ctx) {
  ctx = ctx || {};
  var s = String(ctx.sex == null ? '' : ctx.sex).toLowerCase();
  var gdr = (s === '1' || s === 'male' || s === 'm') ? 1
          : (s === '2' || s === 'female' || s === 'f') ? 0 : null;
  if (gdr === null) { return { error: 'no_sex' }; }
  var age = Number(ctx.age);
  if (!isFinite(age) || age < 40) { return { error: 'no_age' }; }
  var sbp = Number(ctx.sbp);
  if (!isFinite(sbp) || sbp <= 0) { return { error: 'no_bp' }; }
  var ai = age < 50 ? 0 : age < 60 ? 1 : age < 70 ? 2 : 3;
  var bi = sbp < 140 ? 0 : sbp < 160 ? 1 : sbp < 180 ? 2 : 3;
  var chol = (ctx.cholMmol == null || ctx.cholMmol === '') ? null : Number(ctx.cholMmol);
  var noChol = (chol == null || !isFinite(chol) || chol <= 0);
  var ci = noChol ? 0 : (chol < 4.5 ? 1 : chol < 5.5 ? 2 : chol < 6.5 ? 3 : chol < 7.5 ? 4 : 5);
  var di = ctx.diabetes ? 1 : 0;
  var si = ctx.smoker ? 1 : 0;
  var idx = ((((ai * 2 + gdr) * 2 + di) * 2 + si) * 4 + bi) * 6 + ci;
  var cell = WHO_ISH_AFR_E.charAt(idx);
  if (cell === '') { return { error: 'no_bp' }; }
  var b = WHO_ISH_BANDS[Number(cell)];
  return { label: b.label, band: b.band, high: b.high, noChol: noChol };
}
window.whoCvdRisk = whoCvdRisk;

/* Total cholesterol → mmol/L. mg/dL ÷ 38.67. A unitless value above 12 is
   mg/dL by magnitude (mmol/L is ~2–12; mg/dL is ~80–450). */
function cvdCholToMmol(value, unit) {
  var v = parseFloat(String(value == null ? '' : value).replace(/[^\d.\-]/g, ''));
  if (!isFinite(v) || v <= 0) { return null; }
  var u = String(unit || '').toLowerCase();
  if (u.indexOf('mmol') > -1) { return v; }
  if (u.indexOf('mg') > -1) { return Math.round((v / 38.67) * 10) / 10; }
  return v > 12 ? Math.round((v / 38.67) * 10) / 10 : v;
}
window.cvdCholToMmol = cvdCholToMmol;

/* =============================================================================
   modals.js — Patient detail modal & Give-care encounter modal
   -----------------------------------------------------------------------------
     • openPatientModal(tr)        / closePatientModal()
     • openCareModal(tr)           / closeCareModal()
     • renderVitalsCharts()        — 3 charts inside the patient modal
     • renderCareCharts()          — 3 charts inside the care modal
     • Modal tab + care-tab switching, time-slot picker, diagnosis-pill ×

   DEPENDS on: data.js (months/sysData/diaData/bsData/wtData),
               helpers.js (drawLine etc.)
   ----------------------------------------------------------------------------- */

  function renderVitalsCharts() {
    if (chartsRendered) return;
    chartsRendered = true;
    if (typeof backendEnabled === 'function' && backendEnabled()) return;
    const x0 = 40, y0 = 14, w = 700, h = 170;

    // BP chart — 60–180 range
    const bp = document.getElementById('bp-chart');
    bp.innerHTML = '';
    drawTargetBand(bp, x0, y0, w, h, 60, 90, 60, 180, '#10A957');   // diastolic target
    drawTargetBand(bp, x0, y0, w, h, 110, 140, 60, 180, '#10A957'); // systolic target
    gridAndAxes(bp, x0, y0, w, h, [60, 90, 120, 150, 180], 60, 180);
    drawLine(bp, sysData, x0, y0, w, h, 60, 180, '#DC2626', false, true, '', -8);
    drawLine(bp, diaData, x0, y0, w, h, 60, 180, '#2563EB', false, true, '', 14);

    // BS chart — 80–180 range
    const bs = document.getElementById('bs-chart');
    bs.innerHTML = '';
    drawTargetBand(bs, x0, y0, w, h, 70, 126, 80, 180, '#10A957');
    gridAndAxes(bs, x0, y0, w, h, [80, 100, 120, 140, 160, 180], 80, 180);
    drawLine(bs, bsData, x0, y0, w, h, 80, 180, '#F39200', true, true, '', -8);

    // Weight chart — 65–75 range
    const wt = document.getElementById('wt-chart');
    wt.innerHTML = '';
    drawTargetBand(wt, x0, y0, w, h, 60, 68, 65, 75, '#10A957'); // healthy band approx
    gridAndAxes(wt, x0, y0, w, h, [65, 67, 69, 71, 73, 75], 65, 75);
    drawLine(wt, wtData, x0, y0, w, h, 65, 75, '#7C3AED', true, true, '', -8);
  }


  function openPatientModal(tr) {
    window.lastPatientRow = tr;
    const ava = tr.querySelector('.ava')?.textContent || '?';
    const name = tr.querySelector('.name')?.textContent || 'Patient';
    const sub = tr.querySelector('.id')?.textContent || '';
    // Remember identity for out-of-visit actions (e.g. recording a death).
    window.lastPatientCode = tr.getAttribute('data-patient-code') || (String(sub).match(/\b(?:MS-)?\d+\b/i) || [null])[0];
    window.lastPatientName = name;
    // Patients-page row layout: [checkbox, patient, sex/age, phone, dx, status, last visit].
    // Phone is the 4th cell (index 3); index 2 is the sex/age column.
    const phone = tr.children[3]?.textContent.trim() || '';
    const bp = tr.querySelector('.vital')?.textContent.trim() || '';
    const statusEl = tr.querySelector('.badge');
    const statusTxt = statusEl?.textContent.trim() || '';

    document.getElementById('m-ava').textContent = ava;
    document.getElementById('m-name').textContent = name;
    document.getElementById('m-sub').textContent = sub + ' · CBHI Active';
    document.getElementById('m-phone').textContent = phone;
    document.getElementById('m-bp').textContent = bp;
    document.getElementById('m-status').textContent = statusTxt;

    // tint the status pill in modal based on row badge
    const s = document.getElementById('m-status');
    s.style.color = 'var(--text)';
    if (statusEl) {
      const cls = [...statusEl.classList].find(c => c.startsWith('b-'));
      const map = { 'b-waiting': 'var(--warning)', 'b-arrived': 'var(--info)',
                    'b-lab': '#7C3AED', 'b-done': 'var(--success)',
                    'b-controlled': 'var(--success)', 'b-uncontrolled': 'var(--danger)',
                    'b-missed': 'var(--warning)' };
      if (map[cls]) s.style.color = map[cls];
    }

    // reset to Overview tab on every open
    document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
    document.querySelector('.modal-tab[data-pane="overview"]').classList.add('active');
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    document.getElementById('pane-overview').classList.add('active');
    chartsRendered = false;

    // Death banner: hide by default, then reveal with detail when deceased.
    hideDeathPanel();
    const looksDeceased = /deceased/i.test(statusTxt);
    if (typeof backendEnabled === 'function' && backendEnabled() && window.lastPatientCode) {
      Promise.resolve(fetchPatientDetail(window.lastPatientCode)).then((d) => {
        const p = d && d.patient;
        if (p) {
          window.currentModalPatient = p;
        }
        if (p && p.care_status === 'deceased') renderDeathPanel(p);
      }).catch(() => { if (looksDeceased) renderDeathPanel(null); });
    } else if (looksDeceased) {
      renderDeathPanel(null);
    }

    document.getElementById('patientModal').classList.add('open');
  }

  var DEATH_SOURCE_LABELS = {
    family: 'Family / relative', chw: 'Community health worker',
    facility: 'Facility record', death_certificate: 'Death certificate', other: 'Other'
  };
  function hideDeathPanel() {
    const el = document.getElementById('m-death-panel');
    if (el) el.style.display = 'none';
    // Restore the action button (it is hidden for already-deceased patients).
    const btn = document.querySelector('#patientModal [data-action="open-deceased-modal"]');
    if (btn) btn.style.display = '';
  }
  function renderDeathPanel(info) {
    const panel = document.getElementById('m-death-panel');
    if (!panel) return;
    info = info || {};
    const fmt = (typeof shortDate === 'function') ? shortDate : (x) => x || '—';
    const dod = info.date_of_death || (info.exited_at ? String(info.exited_at).slice(0, 10) : '');
    const set = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = v || '—'; };
    set('m-death-date', dod ? fmt(dod) : '—');
    set('m-death-source', DEATH_SOURCE_LABELS[info.death_report_source] || info.death_report_source || '—');
    set('m-death-cause', info.death_cause || '—');
    set('m-death-recorder', info.death_recorded_by_name || '—');
    // A deceased patient cannot be re-marked: hide the action button while open.
    const btn = document.querySelector('#patientModal [data-action="open-deceased-modal"]');
    if (btn) btn.style.display = 'none';
    panel.style.display = 'block';
  }
  function closePatientModal() {
    document.getElementById('patientModal').classList.remove('open');
  }

  /* ---- Record death (out-of-visit, from the patient profile) ---- */
  function openDeceasedModal() {
    const today = localTodayIso();
    const dateEl = document.getElementById('dc-date_of_death');
    const srcEl = document.getElementById('dc-report_source');
    const causeEl = document.getElementById('dc-cause');
    const errEl = document.getElementById('dc-error');
    if (dateEl) { dateEl.max = today; dateEl.value = ''; }
    if (srcEl) srcEl.value = '';
    if (causeEl) causeEl.value = '';
    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
    const subEl = document.getElementById('dc-patient-sub');
    if (subEl) subEl.textContent = (window.lastPatientName || 'This patient') +
      (window.lastPatientCode ? ' · ' + window.lastPatientCode : '');
    document.getElementById('deceasedModal').classList.add('open');
  }
  function closeDeceasedModal() {
    document.getElementById('deceasedModal').classList.remove('open');
  }

  function submitDeceased() {
    const errEl = document.getElementById('dc-error');
    const showErr = (m) => { if (errEl) { errEl.textContent = m; errEl.style.display = 'block'; } };
    const dod = (document.getElementById('dc-date_of_death').value || '').trim();
    const source = document.getElementById('dc-report_source').value;
    const cause = (document.getElementById('dc-cause').value || '').trim();
    const code = window.lastPatientCode;

    if (!dod) return showErr('Date of death is required.');
    if (dod > localTodayIso()) return showErr('Date of death cannot be in the future.');
    if (!source) return showErr('Please select who reported the death.');
    if (!code) return showErr('Could not identify this patient. Reopen the patient and try again.');

    const btn = document.getElementById('dc-confirm-btn');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

    Promise.resolve(markPatientDeceased({
      patient_code: code,
      date_of_death: dod,
      death_report_source: source,
      death_cause: cause || null
    })).then((res) => {
      if (res && res.ok === false) throw new Error(res.error || 'Save failed');
      // Reflect the new status in the open profile, then close.
      const s = document.getElementById('m-status');
      if (s) { s.textContent = '✝ Deceased'; s.style.color = 'var(--danger)'; }
      closeDeceasedModal();
      closePatientModal();
      // Refresh the patients list so the row badge + counts update.
      if (typeof loadPatients === 'function') {
        loadPatients(typeof activePatientsKey !== 'undefined' ? activePatientsKey : 'all');
      }
    }).catch((e) => {
      showErr(String((e && e.message) || e) || 'Could not record the death. Please try again.');
    }).then(() => {
      if (btn) { btn.disabled = false; btn.textContent = '✝ Confirm death record'; }
    });
  }
  window.openDeceasedModal = openDeceasedModal;
  window.closeDeceasedModal = closeDeceasedModal;
  window.submitDeceased = submitDeceased;

  function openHIEModal() {
    document.getElementById('hieModal').classList.add('open');
  }

  function closeHIEModal() {
    document.getElementById('hieModal').classList.remove('open');
  }


  function normalizeCondition(condition) {
    return String(condition || '')
      .toLowerCase()
      .replace(/\s*\+\s*/g, ' + ')
      .replace(/htn/g, 'hypertension')
      .replace(/t2dm/g, 'diabetes');
  }

  function isHeartFailureName(value) {
    var t = String(value || '').toLowerCase();
    return t.indexOf('heart failure') > -1 || t === 'hf' || t.indexOf(' hf ') > -1;
  }

  function stripHeartFailureForOldCase(data, isOldCase) {
    if (!data || !isOldCase) return data;
    if (Array.isArray(data.conditions)) {
      data.conditions = data.conditions.filter(function (c) {
        return !isHeartFailureName((c && (c.condition_name || c.name || c.code)) || '');
      });
    }
    if (Array.isArray(data.active_diagnoses)) {
      data.active_diagnoses = data.active_diagnoses.filter(function (d) {
        return !isHeartFailureName((d && (d.diagnosis_title || d.icd11_code || d.code)) || '');
      });
    }
    return data;
  }

  function activeDiagnosisFromCondition(condition) {
    const c = normalizeCondition(condition);
    const items = [];
    if (c.includes('hypertension')) items.push('• <strong>Essential hypertension (I10)</strong> — active NCD diagnosis');
    if (c.includes('diabetes')) items.push('• <strong>Type 2 Diabetes Mellitus (E11)</strong> — active NCD diagnosis');
    if (c.includes('ckd')) items.push('• <strong>Chronic kidney disease</strong> — active comorbidity');
    if (c.includes('heart failure')) items.push('• <strong>Heart failure</strong> — active cardiovascular condition');
    if (c.includes('stroke')) items.push('• <strong>History of stroke</strong> — active follow-up condition');
    if (c.includes('asthma') || c.includes('copd')) items.push('• <strong>Asthma / COPD</strong> — active respiratory follow-up condition');
    return (items.length ? items : ['• <strong>' + (condition || 'NCD condition') + '</strong> — active NCD diagnosis']).join('<br/>');
  }


  function diagnosisItemsFromCondition(condition) {
    const c = normalizeCondition(condition);
    const items = [];
    if (c.includes('hypertension')) items.push({ code: 'BA00', title: 'Essential hypertension', status: 'Active', meta: 'NCD follow-up diagnosis' });
    if (c.includes('diabetes')) items.push({ code: '5A11', title: 'Type 2 diabetes mellitus', status: 'Active', meta: 'NCD follow-up diagnosis' });
    if (c.includes('ckd')) items.push({ code: 'GB61', title: 'Chronic kidney disease', status: 'Active', meta: 'Comorbidity / renal risk' });
    if (c.includes('heart failure')) items.push({ code: 'BD10', title: 'Heart failure', status: 'Active', meta: 'Cardiovascular follow-up' });
    if (c.includes('stroke')) items.push({ code: '8B20', title: 'History of stroke', status: 'Active', meta: 'Post-event follow-up' });
    if (c.includes('asthma') || c.includes('copd')) items.push({ code: c.includes('copd') ? 'CA22' : 'CA23', title: c.includes('copd') ? 'Chronic obstructive pulmonary disease' : 'Asthma', status: 'Active', meta: 'Respiratory follow-up' });
    if (!items.length) items.push({ code: '—', title: condition || 'NCD condition', status: 'Active', meta: 'Current patient condition' });
    return items;
  }

  function renderDiagnosisReview(condition, vital, statusTxt) {
    // Demo fallback only — window.loadCareDiagnoses replaces this with real data.
    const list = document.getElementById('c-diagnosis-active-list');
    if (list) {
      list.innerHTML = diagnosisItemsFromCondition(condition).map(function (item) {
        return '<div class="diagnosis-card readonly-diagnoses">' +
          '<div class="diagnosis-code">' + item.code + '</div>' +
          '<div class="diagnosis-main"><b>' + item.title + '</b><span>' + item.status + ' · ' + item.meta + '</span></div>' +
          '<span class="diagnosis-readonly-tag">Read-only</span>' +
        '</div>';
      }).join('');
    }
  }

  function treatmentFromCondition(condition) {
    const c = normalizeCondition(condition);
    const items = [];
    if (c.includes('hypertension')) items.push('• Amlodipine 5 mg — once daily');
    if (c.includes('diabetes')) items.push('• Metformin 500 mg — twice daily');
    if (c.includes('ckd')) items.push('• Renal protection plan — monitor creatinine/eGFR');
    if (c.includes('heart failure')) items.push('• Heart failure review — monitor symptoms, weight and edema');
    if (c.includes('stroke')) items.push('• Secondary prevention follow-up — BP control and adherence review');
    if (c.includes('asthma') || c.includes('copd')) items.push('• Inhaler adherence review — assess breathing symptoms');
    items.push('• Lifestyle: low-salt diet, activity counseling, adherence education');
    return items.join('<br/>');
  }

  function labsFromCondition(condition) {
    const c = normalizeCondition(condition);
    const rows = [];
    if (c.includes('diabetes')) {
      rows.push('<tr><td>Apr 22, 2026</td><td>Fasting glucose</td><td>148 mg/dL</td><td>70–100</td><td><span class="badge b-uncontrolled">High</span></td></tr>');
      rows.push('<tr><td>Apr 22, 2026</td><td>HbA1c</td><td>7.4 %</td><td>&lt; 6.5</td><td><span class="badge b-uncontrolled">High</span></td></tr>');
    }
    if (c.includes('hypertension') || c.includes('ckd')) {
      rows.push('<tr><td>Apr 22, 2026</td><td>Creatinine</td><td>0.9 mg/dL</td><td>0.6–1.1</td><td><span class="badge b-controlled">Normal</span></td></tr>');
      rows.push('<tr><td>Mar 18, 2026</td><td>Lipid panel</td><td>LDL 132</td><td>&lt; 100</td><td><span class="badge b-uncontrolled">High</span></td></tr>');
    }
    if (c.includes('heart failure')) rows.push('<tr><td>Apr 18, 2026</td><td>Electrolytes</td><td>K+ 4.1 mmol/L</td><td>3.5–5.1</td><td><span class="badge b-controlled">Normal</span></td></tr>');
    if (c.includes('stroke')) rows.push('<tr><td>Apr 10, 2026</td><td>Lipid panel</td><td>LDL 118</td><td>&lt; 100</td><td><span class="badge b-uncontrolled">High</span></td></tr>');
    if (c.includes('asthma') || c.includes('copd')) rows.push('<tr><td>Apr 15, 2026</td><td>SpO₂</td><td>96 %</td><td>≥ 95</td><td><span class="badge b-controlled">Normal</span></td></tr>');
    return (rows.length ? rows : ['<tr><td>Apr 22, 2026</td><td>Clinical review</td><td>Routine follow-up</td><td>—</td><td><span class="badge b-controlled">Done</span></td></tr>']).join('');
  }



  // (Removed) demo eGFR insight helpers (egfrStage/renderEgfrInsight/egfrFromRows/
  // creatinineFromRows) — the real eGFR card is built in index.html (egfrCardHtml).



  // (Removed) renderSmartLabPanel + its condition-driven demo data providers
  // (smartLabRowsFromCondition / pendingLabOrdersFromCondition). The live Lab Tests
  // tab is rendered from real backend data by window.loadCareLabs (index.html).

  function clinicalNotesFromCondition(condition, vital, statusTxt) {
    const c = normalizeCondition(condition);
    const v = String(vital || 'latest vital').trim();
    const status = String(statusTxt || '').trim() || "today's workflow status";

    let focus = 'Routine NCD follow-up. Review symptoms, adherence, vitals, and any recent lab results before closing the encounter.';
    if (c.includes('hypertension') && c.includes('diabetes')) {
      focus = 'Combined HTN + diabetes follow-up. Check BP control, glucose control, medication adherence, renal risk, and lifestyle counseling.';
    } else if (c.includes('hypertension')) {
      focus = 'Hypertension follow-up. Confirm today\'s BP, assess adherence, salt intake, symptoms, and need for medication adjustment.';
    } else if (c.includes('diabetes')) {
      focus = 'Diabetes follow-up. Review glucose control, hypoglycemia symptoms, medication adherence, foot care, and HbA1c status.';
    } else if (c.includes('ckd')) {
      focus = 'CKD follow-up. Review BP, renal function, edema, medication safety, and need for referral if worsening.';
    } else if (c.includes('heart failure')) {
      focus = 'Heart failure follow-up. Ask about breathlessness, edema, fatigue, weight change, and medication adherence.';
    } else if (c.includes('stroke')) {
      focus = 'Post-stroke follow-up. Review BP control, neurological symptoms, adherence, mobility, and secondary prevention.';
    }

    return [
      '<div class="clinical-note-card priority"><div class="clinical-note-top"><span>Today · Nurse note</span><b>' + status + '</b></div><div class="clinical-note-text">Latest value: ' + (v || 'not recorded') + '. ' + focus + '</div></div>',
      '<div class="clinical-note-card"><div class="clinical-note-top"><span>Previous visit · Clinician note</span><b>Review</b></div><div class="clinical-note-text">Patient education and adherence counseling documented. Compare today\'s values with previous readings and update care plan if needed.</div></div>',
      '<div class="clinical-note-card plan"><div class="clinical-note-top"><span>Care plan</span><b>Next action</b></div><div class="clinical-note-text">Record today\'s vitals, address abnormal findings, confirm treatment plan, and schedule the next follow-up before discharge.</div></div>'
    ].join('');
  }


  function complaintConfigForCondition(condition) {
    const c = normalizeCondition(condition);
    const symptoms = [
      'Headache', 'Dizziness', 'Blurred vision', 'Fatigue', 'Medication side effects', 'Poor adherence', 'Excessive thirst', 'Frequent urination'
    ];
    if (c.includes('hypertension')) symptoms.unshift('Chest discomfort', 'Palpitations', 'Swollen legs');
    if (c.includes('diabetes')) symptoms.unshift('Numbness/tingling feet', 'Foot wound', 'Hypoglycemia symptoms');
    if (c.includes('heart failure')) symptoms.unshift('Shortness of breath', 'Orthopnea', 'Rapid weight gain');
    if (c.includes('asthma') || c.includes('copd')) symptoms.unshift('Wheezing', 'Cough', 'Breathlessness');
    if (c.includes('stroke')) symptoms.unshift('Weakness on one side', 'Speech difficulty', 'New confusion');
    const uniqueSymptoms = [...new Set(symptoms)].slice(0, 14);
    const redFlags = [
      'Chest pain', 'Severe shortness of breath', 'Weakness on one side', 'Confusion / altered consciousness',
      'Severe headache with very high BP', 'Repeated vomiting', 'Severe hypoglycemia signs', 'Foot wound with infection signs'
    ];
    return { symptoms: uniqueSymptoms, redFlags, additional: [] };
  }

  function renderComplaintsSymptoms(condition, vital, statusTxt) {
    const context = document.getElementById('complaintsConditionContext');
    const symptomGrid = document.getElementById('conditionSymptomGrid');
    const redFlagGrid = document.getElementById('redFlagGrid');
    const customSymptomsBlock = document.getElementById('customSymptomsBlock');
    const customSymptomGrid = document.getElementById('customSymptomGrid');
    const selectedList = document.getElementById('selectedSymptomsList');
    const redFlagSummary = document.getElementById('redFlagSummary');
    const symptomSearch = document.getElementById('symptomSearchInput');
    const addCustomSymptomBtn = document.getElementById('addCustomSymptomBtn');
    const symptomSearchHint = document.getElementById('symptomSearchHint');
    const note = document.getElementById('symptomAssessmentNote');
    const chief = document.getElementById('chiefComplaint');
    const onset = document.getElementById('complaintOnset');
    const severity = document.getElementById('complaintSeverity');
    if (!symptomGrid || !redFlagGrid || !selectedList) return;

    const cfg = complaintConfigForCondition(condition);
    if (context) context.textContent = (condition || 'NCD') + ' symptom list';

    function escapeHtml(value) {
      return String(value || '').replace(/[&<>"']/g, function (ch) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
      });
    }

    function normalizeSymptomText(value) {
      return String(value || '').trim().replace(/\s+/g, ' ');
    }

    function detailSelectHtml(kind, label, options) {
      return '<label><span>' + label + '</span><select data-' + kind + '>' + options.map(function (opt) {
        return '<option value="' + escapeHtml(opt) + '">' + escapeHtml(opt) + '</option>';
      }).join('') + '</select></label>';
    }

    function syncOptionDetailVisibility(input) {
      const card = input && input.closest ? input.closest('.symptom-check') : null;
      const details = card ? card.querySelector('.symptom-detail-controls') : null;
      if (details) details.hidden = !input.checked;
    }

    function wireOptionDetails(container) {
      container.querySelectorAll('input[type="checkbox"]').forEach(function (el) {
        syncOptionDetailVisibility(el);
        el.addEventListener('change', function () {
          syncOptionDetailVisibility(el);
          refreshSelected();
        });
      });
      container.querySelectorAll('.symptom-detail-controls select').forEach(function (select) {
        select.addEventListener('change', refreshSelected);
      });
    }

    function renderSymptomOptions() {
      symptomGrid.innerHTML = cfg.symptoms.map(function (label) {
        const safeLabel = escapeHtml(label);
        return '<div class="symptom-check symptom-with-details" data-search-label="' + safeLabel.toLowerCase() + '">' +
          '<label class="symptom-check-main"><input type="checkbox" data-symptom="' + safeLabel + '"><span>' + safeLabel + '</span></label>' +
          '<div class="symptom-detail-controls" hidden>' +
            detailSelectHtml('symptom-onset', 'Onset', ['Today', '1–3 days', '4–7 days', '1–4 weeks', 'More than 1 month']) +
            detailSelectHtml('symptom-severity', 'Severity', ['Mild', 'Moderate', 'Severe']) +
          '</div>' +
        '</div>';
      }).join('');
      wireOptionDetails(symptomGrid);
    }

    function renderRedFlagOptions() {
      redFlagGrid.innerHTML = cfg.redFlags.map(function (label) {
        const safeLabel = escapeHtml(label);
        return '<div class="symptom-check symptom-with-details red" data-search-label="' + safeLabel.toLowerCase() + '">' +
          '<label class="symptom-check-main"><input type="checkbox" data-redflag="' + safeLabel + '"><span>' + safeLabel + '</span></label>' +
          '<div class="symptom-detail-controls redflag-detail-controls" hidden>' +
            detailSelectHtml('redflag-onset', 'Onset', ['Now / today', '1–3 days', '4–7 days', 'More than 1 week', 'Unknown']) +
          '</div>' +
        '</div>';
      }).join('');
      wireOptionDetails(redFlagGrid);
    }

    let chiefComplaintOptions = [];

    function renderChiefComplaintSuggestions() {
      const row = document.getElementById('chiefComplaintSuggestionRow');
      const base = ['Routine follow-up', 'Medication refill', 'Lab result review', 'Medication side effects'];
      chiefComplaintOptions = [...new Set(base.concat(cfg.symptoms).concat(['Chest pain', 'Shortness of breath', 'Foot wound', 'Poor adherence']))];
      if (row) {
        row.innerHTML = '';
        row.hidden = true;
      }
    }

    function updateChiefComplaintSuggestions() {
      const row = document.getElementById('chiefComplaintSuggestionRow');
      if (!row || !chief) return;
      const text = normalizeSymptomText(chief.value).toLowerCase();
      if (!text) {
        row.innerHTML = '';
        row.hidden = true;
        return;
      }
      const matches = chiefComplaintOptions.filter(function (label) {
        return label.toLowerCase().includes(text) && label.toLowerCase() !== text;
      }).slice(0, 8);
      if (!matches.length) {
        row.innerHTML = '';
        row.hidden = true;
        return;
      }
      row.innerHTML = '<div class="chief-suggestions-list">' + matches.map(function (label) {
        return '<button class="chief-suggestion-option" data-complaint="' + escapeHtml(label) + '" type="button">' + escapeHtml(label) + '</button>';
      }).join('') + '</div>';
      row.hidden = false;
    }

    function hideChiefComplaintSuggestions() {
      const row = document.getElementById('chiefComplaintSuggestionRow');
      if (row) row.hidden = true;
    }

    function symptomExists(text) {
      const key = normalizeSymptomText(text).toLowerCase();
      return cfg.symptoms.concat(cfg.redFlags, cfg.additional).some(function (x) {
        return normalizeSymptomText(x).toLowerCase() === key;
      });
    }

    function renderCustomSymptomOptions() {
      if (!customSymptomGrid || !customSymptomsBlock) return;
      customSymptomsBlock.hidden = cfg.additional.length === 0;
      customSymptomGrid.innerHTML = cfg.additional.map(function (label) {
        const safeLabel = escapeHtml(label);
        return '<label class="symptom-check custom-added"><input type="checkbox" data-custom-symptom="' + safeLabel + '" checked><span>' + safeLabel + '</span><button type="button" class="remove-custom-symptom" data-remove-custom-symptom="' + safeLabel + '" aria-label="Remove">×</button></label>';
      }).join('');
      customSymptomGrid.querySelectorAll('input').forEach(function (el) { el.addEventListener('change', refreshSelected); });
      customSymptomGrid.querySelectorAll('[data-remove-custom-symptom]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
          ev.preventDefault();
          ev.stopPropagation();
          const label = normalizeSymptomText(btn.getAttribute('data-remove-custom-symptom'));
          cfg.additional = cfg.additional.filter(function (x) { return normalizeSymptomText(x).toLowerCase() !== label.toLowerCase(); });
          renderCustomSymptomOptions();
          refreshSelected();
        });
      });
    }

    function updateCustomSymptomHint() {
      const text = normalizeSymptomText(symptomSearch ? symptomSearch.value : '');
      if (!symptomSearchHint) return;
      if (!text) {
        symptomSearchHint.textContent = 'Use this only when the complaint or symptom is not listed above.';
        return;
      }
      symptomSearchHint.textContent = symptomExists(text)
        ? 'This item already exists. Select it from the list instead of adding it again.'
        : 'Press Enter or click Add to include it as an additional symptom.';
    }

    function addCustomSymptom() {
      const text = normalizeSymptomText(symptomSearch ? symptomSearch.value : '');
      if (!text) {
        if (symptomSearchHint) symptomSearchHint.textContent = 'Type another complaint or symptom first.';
        return;
      }
      if (symptomExists(text)) {
        if (symptomSearchHint) symptomSearchHint.textContent = 'This item already exists. Select it from the list instead of adding it again.';
        return;
      }
      cfg.additional.push(text);
      renderCustomSymptomOptions();
      if (symptomSearch) symptomSearch.value = '';
      if (symptomSearchHint) symptomSearchHint.textContent = 'Added to additional complaints/symptoms.';
      refreshSelected();
      if (customSymptomsBlock) customSymptomsBlock.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    renderSymptomOptions();
    renderRedFlagOptions();
    renderChiefComplaintSuggestions();
    renderCustomSymptomOptions();

    if (chief) chief.value = '';
    const complaintSearchInput = document.getElementById('complaintSearchInput');
    const complaintSearchResults = document.getElementById('complaintSearchResults');
    const selectedComplaints = document.getElementById('selectedComplaints');
    if (complaintSearchInput) complaintSearchInput.value = '';
    if (complaintSearchResults) { complaintSearchResults.innerHTML = ''; complaintSearchResults.hidden = true; }
    if (selectedComplaints) selectedComplaints.innerHTML = '<span class="empty-selected-tests">No main complaint selected yet.</span>';
    if (onset) onset.value = 'Today';
    if (severity) severity.value = 'Mild';
    // Start the assessment note empty (placeholder guides entry). loadCareComplaints
    // restores the saved note afterwards; this avoids saving boilerplate and never
    // clobbers a restored note.
    if (note) note.value = '';

    function selectedValues(selector, attr) {
      return Array.from(document.querySelectorAll(selector + ':checked')).map(function (el) { return el.getAttribute(attr); });
    }

    function selectedDetail(el, kind) {
      const card = el && el.closest ? el.closest('.symptom-check') : null;
      if (!card) return {};
      if (kind === 'symptom') {
        return {
          onset: (card.querySelector('[data-symptom-onset]') || {}).value || 'Today',
          severity: (card.querySelector('[data-symptom-severity]') || {}).value || 'Mild'
        };
      }
      return {
        onset: (card.querySelector('[data-redflag-onset]') || {}).value || 'Now / today'
      };
    }

    function selectedSymptomDetails() {
      return Array.from(document.querySelectorAll('#conditionSymptomGrid input[data-symptom]:checked')).map(function (el) {
        const d = selectedDetail(el, 'symptom');
        return { label: el.getAttribute('data-symptom'), onset: d.onset, severity: d.severity };
      }).concat(Array.from(document.querySelectorAll('#customSymptomGrid input[data-custom-symptom]:checked')).map(function (el) {
        return { label: el.getAttribute('data-custom-symptom'), onset: '', severity: '' };
      }));
    }

    function selectedRedFlagDetails() {
      return Array.from(document.querySelectorAll('#redFlagGrid input[data-redflag]:checked')).map(function (el) {
        const d = selectedDetail(el, 'redflag');
        return { label: el.getAttribute('data-redflag'), onset: d.onset };
      });
    }

    function refreshSelected() {
      // The "Visit complaint summary" card (#selectedSymptomsList) has a single canonical
      // renderer — window.__refreshVisitComplaintSummary (refreshSummary() in the
      // bindComplaintSymptomFallback IIFE below) — which also draws the per-row delete (✕)
      // buttons. Delegate to it so this older code path can't redraw the card without them
      // and clobber whatever the canonical renderer just drew. Kept the old logic below only
      // as a defensive fallback in case that global hasn't been set up for some reason.
      if (typeof window.__refreshVisitComplaintSummary === 'function') {
        window.__refreshVisitComplaintSummary();
        return;
      }
      const selectedChiefComplaints = Array.from(document.querySelectorAll('#selectedComplaints [data-selected-complaint]')).map(function (el) {
        return {
          label: el.getAttribute('data-selected-complaint'),
          onset: el.getAttribute('data-onset') || '',
          severity: el.getAttribute('data-severity') || ''
        };
      });
      const chiefText = String(chief?.value || '').trim();
      const selectedSymptoms = selectedSymptomDetails();
      const selectedRedFlags = selectedRedFlagDetails();
      const rows = [];

      if (selectedChiefComplaints.length) {
        selectedChiefComplaints.filter(function (x) { return x.label; }).forEach(function (x) {
          rows.push({
            label: x.label,
            type: 'Chief complaint' + (x.onset || x.severity ? ' • ' + [x.onset, x.severity].filter(Boolean).join(' • ') : ''),
            cls: 'chief'
          });
        });
      } else {
        (chiefText ? chiefText.split(/\s*,\s*/) : []).filter(Boolean).forEach(function (x) {
          rows.push({ label: x, type: 'Chief complaint', cls: 'chief' });
        });
      }

      selectedSymptoms.forEach(function (x) {
        rows.push({
          label: x.label,
          type: 'Symptom' + (x.onset || x.severity ? ' • ' + [x.onset, x.severity].filter(Boolean).join(' • ') : ''),
          cls: 'symptom'
        });
      });

      selectedRedFlags.forEach(function (x) {
        rows.push({
          label: x.label,
          type: 'Red flag' + (x.onset ? ' • ' + x.onset : ''),
          cls: 'danger'
        });
      });

      if (!rows.length) {
        selectedList.innerHTML = '<div class="empty-state-small">No complaints or symptoms selected yet.</div>';
      } else {
        selectedList.innerHTML = rows.map(function (row) {
          return '<div class="selected-symptom ' + row.cls + '"><b>' + row.label + '</b><span>' + row.type + '</span></div>';
        }).join('');
      }

      if (redFlagSummary) {
        if (selectedRedFlags.length) {
          redFlagSummary.classList.add('has-redflag');
          redFlagSummary.textContent = selectedRedFlags.length + ' red flag(s) selected: request clinician review before routine NCD closure.';
        } else {
          redFlagSummary.classList.remove('has-redflag');
          redFlagSummary.textContent = 'No red flag selected.';
        }
      }
    }

    if (symptomSearch) {
      symptomSearch.value = '';
      symptomSearch.oninput = updateCustomSymptomHint;
      symptomSearch.onkeydown = function (ev) {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          addCustomSymptom();
        }
      };
    }
    if (addCustomSymptomBtn) addCustomSymptomBtn.onclick = addCustomSymptom;
    if (chief) {
      chief.oninput = function () {
        refreshSelected();
        updateChiefComplaintSuggestions();
      };
      chief.onfocus = updateChiefComplaintSuggestions;
      chief.onkeydown = function (ev) {
        if (ev.key === 'Escape') hideChiefComplaintSuggestions();
      };
    }
    const chiefRow = document.getElementById('chiefComplaintSuggestionRow');
    if (chiefRow) {
      chiefRow.onclick = function (ev) {
        const btn = ev.target.closest('[data-complaint]');
        if (!btn) return;
        if (chief) chief.value = btn.getAttribute('data-complaint') || btn.textContent.trim();
        hideChiefComplaintSuggestions();
        refreshSelected();
      };
    }
    refreshSelected();
  }

  function calculateAdherenceScore(name, condition, vital, statusTxt, nextVisit) {
    const text = [name, condition, vital, statusTxt, nextVisit].join(' ').toLowerCase();
    let score = 88;
    const reasons = [];

    if (text.includes('lost')) {
      score = 38;
      reasons.push('No contact for over 90 days');
    } else if (text.includes('missed')) {
      score = 52;
      reasons.push('Missed scheduled visit');
    } else if (text.includes('waiting')) {
      score -= 6;
      reasons.push('Visit not yet completed today');
    } else if (text.includes('in lab')) {
      score -= 3;
      reasons.push('Lab follow-up in progress');
    } else if (text.includes('completed') || text.includes('results ready') || text.includes('arrived')) {
      reasons.push('Appointment attendance is on track');
    }

    if (text.includes('uncontrolled') || text.includes('raised')) {
      score -= 10;
      reasons.push('Latest clinical control needs review');
    }

    const bp = String(vital || '').match(/(\d+)\s*\/\s*(\d+)/);
    if (bp) {
      const sys = Number(bp[1]);
      const dia = Number(bp[2]);
      if (sys >= 160 || dia >= 100) {
        score -= 8;
        reasons.push('Very high recent BP');
      } else if (sys >= 140 || dia >= 90) {
        score -= 4;
        reasons.push('Raised recent BP');
      }
    }

    const bs = String(vital || '').match(/bs\s*(\d+)/i);
    if (bs) {
      const value = Number(bs[1]);
      if (value >= 220) {
        score -= 10;
        reasons.push('Very high recent blood sugar');
      } else if (value >= 130) {
        score -= 5;
        reasons.push('Blood sugar above target');
      }
    }

    if (text.includes('transferred') || text.includes('deceased')) {
      score = null;
      reasons.length = 0;
      reasons.push(text.includes('deceased') ? 'Not applicable for deceased patient' : 'Follow-up continued at receiving facility');
    }

    if (score !== null) score = Math.max(30, Math.min(96, score));
    return { score, reasons };
  }

  function renderAdherenceScore(name, condition, vital, statusTxt, nextVisit) {
    const card = document.getElementById('c-adherence-card');
    const scoreEl = document.getElementById('c-adherence-score');
    const labelEl = document.getElementById('c-adherence-label');
    const fillEl = document.getElementById('c-adherence-fill');
    const noteEl = document.getElementById('c-adherence-note');
    if (!card || !scoreEl || !labelEl || !fillEl || !noteEl) return;

    const result = calculateAdherenceScore(name, condition, vital, statusTxt, nextVisit);
    card.classList.remove('good', 'moderate', 'poor');

    if (result.score === null) {
      card.classList.add('moderate');
      scoreEl.textContent = 'N/A';
      labelEl.textContent = 'External';
      fillEl.style.width = '0%';
      noteEl.textContent = result.reasons[0] || 'Adherence not scored for this patient status.';
      return;
    }

    const score = result.score;
    const level = score >= 80 ? 'good' : (score >= 60 ? 'moderate' : 'poor');
    const label = score >= 80 ? 'Good' : (score >= 60 ? 'Moderate' : 'Poor');
    card.classList.add(level);
    scoreEl.textContent = score + '%';
    labelEl.textContent = label;
    fillEl.style.width = score + '%';
    noteEl.textContent = result.reasons.slice(0, 2).join(' · ') || 'Medication refill and appointment pattern are on track.';
  }

  // The worklist can be parked on any day, so the care modal states which date
  // the encounter is being recorded against. Amber whenever that is not today,
  // so a back-dated entry is never made by accident.
  function ovUpdateVisitDateBadge(tr) {
    var el = document.getElementById('c-visit-date');
    if (!el) { return; }
    var iso = (typeof window.getWorklistDate === 'function') ? window.getWorklistDate() : '';
    if (!iso) { el.hidden = true; return; }

    // Parsed from parts: new Date('YYYY-MM-DD') is UTC and would render the
    // previous day in this timezone.
    var parts = String(iso).split('-');
    var label = iso;
    if (parts.length === 3) {
      var d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
      if (!isNaN(d.getTime())) {
        label = d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
      }
    }

    var today = (typeof window.getWorklistToday === 'function') ? window.getWorklistToday() : '';
    var isToday = !!today && iso === today;
    var walkIn = !!(tr && tr.classList && tr.classList.contains('off-schedule-row'));

    el.hidden = false;
    el.textContent = (isToday ? 'Today' : 'Visit date') + ' \u00b7 ' + label + (walkIn ? ' \u00b7 walk-in' : '');
    el.title = isToday
      ? 'This encounter is recorded against today.'
      : 'The worklist is showing ' + label + '. This encounter is recorded against that date, not today.';
    el.classList.toggle('care-visit-date-other', !isToday);
  }

  function openCareModal(tr, preferredPane) {
    const trg = tr || window.lastPatientRow;
    if (trg) {
      const ava = trg.querySelector('.ava')?.textContent || '?';
      const name = trg.querySelector('.name')?.textContent || 'Patient';
      const id = trg.querySelector('.id')?.textContent || '';
      // Capture the real backend identity (set as data-* on live rows) so the
      // encounter close can target the correct patient record.
      window.currentCarePatient = {
        id: trg.dataset.patientId || null,
        medisoftPatientId: trg.dataset.medisoftPatientId || null,
        code: trg.dataset.patientCode || (String(id).match(/\b[A-Z]{2,}-\d+\b/i) || [])[0] || null,
        name: name
      };
      const phone = trg.dataset.patientPhone || trg.children[3]?.textContent.trim() || '';
      const condition = trg.dataset.patientCondition || trg.children[4]?.textContent.trim() || '';
      const sexAge = trg.dataset.patientSexage || trg.children[2]?.textContent.trim() || '';
      if (window.currentCarePatient) window.currentCarePatient.condition = condition; // for recommended-tests chips
      if (window.currentCarePatient) window.currentCarePatient.phone = phone;
      const vital = trg.querySelector('.vital')?.textContent.trim() || '';
      const statusEl = trg.querySelector('.badge');
      const statusTxt = statusEl?.textContent.trim() || '';
      const nextRaw = trg.dataset.nextVisit || trg.children[2]?.textContent.trim() || '';
      const nextVisit = /^\d{4}-\d{2}-\d{2}$/.test(nextRaw) || /\b(?:Mon|Tue|Wed|Thu|Fri|Sat|Sun)\b/.test(nextRaw)
        ? nextRaw
        : '';
      
      var nameWithAge = name;
      var ageMatch = String(sexAge || '').match(/\b(\d+)\s*\((\d{4})\)\b/);
      if (ageMatch) {
        nameWithAge = name + ' · ' + ageMatch[1] + ' (' + ageMatch[2] + ')';
      } else {
        var ageOnlyMatch = String(sexAge || '').match(/\b(\d{1,3})\b/);
        if (ageOnlyMatch) {
          var birthYear = new Date().getFullYear() - parseInt(ageOnlyMatch[1], 10);
          nameWithAge = name + ' · ' + ageOnlyMatch[1] + ' (' + birthYear + ')';
        }
      }
      document.getElementById('c-ava').textContent = ava;
      ovClearCitizenPhoto();
      ovPhotoFromRow();
      document.getElementById('c-name').textContent = nameWithAge;
      ovUpdateVisitDateBadge(tr);
      document.getElementById('c-sub').textContent = [id, condition || 'NCD', phone, (window.careInsuranceLabel ? window.careInsuranceLabel() : '')].filter(Boolean).join(' · ');
      var clientIdEl = document.getElementById('c-client-id');
      if (clientIdEl) {
        var fallbackClientId = ovCleanClientCode(window.currentCarePatient.code || id || '');
        var shownClientId = window.currentCarePatient.medisoftPatientId || fallbackClientId || '';
        clientIdEl.textContent = shownClientId ? ('Patient ID: ' + shownClientId) : 'Patient ID:';
      }

      const cleanVital = vital.replace(' mmHg','').replace('BS ','');
      const vitalLabel = vital.toLowerCase().includes('bs') || vital.toLowerCase().includes('mg/dl') ? 'Blood sugar' : 'BP';
      const cVitalLabel = document.getElementById('c-vital-header-label');
      if (cVitalLabel) cVitalLabel.textContent = vitalLabel;
      const cBp = document.getElementById('c-bp');
      if (cBp && vital) cBp.textContent = cleanVital;

      const cOverviewBp = document.getElementById('c-overview-bp');
      if (cOverviewBp && vital) {
        cOverviewBp.textContent = vital.includes('mmHg') || vital.includes('mg/dL') ? vital : cleanVital;
        cOverviewBp.classList.toggle('high', statusTxt.toLowerCase().includes('uncontrolled') || statusTxt.toLowerCase().includes('raised') || vital.toLowerCase().includes('high'));
      }
      const cOverviewPhone = document.getElementById('c-overview-phone');
      if (cOverviewPhone) cOverviewPhone.textContent = phone || '—';
      const cOverviewCondition = document.getElementById('c-overview-condition');
      if (cOverviewCondition) cOverviewCondition.textContent = condition || '—';
      const cOverviewNext = document.getElementById('c-overview-next');
      if (cOverviewNext) cOverviewNext.textContent = nextVisit || '—';
      const cConditionHeader = document.getElementById('c-condition-header');
      if (cConditionHeader) cConditionHeader.textContent = condition || '—';
      const cNextHeader = document.getElementById('c-next-header');
      if (cNextHeader) cNextHeader.textContent = nextVisit || '—';
      const cActiveDiagnosis = document.getElementById('c-active-diagnosis');
      if (cActiveDiagnosis) cActiveDiagnosis.innerHTML = activeDiagnosisFromCondition(condition);
      renderDiagnosisReview(condition, vital, statusTxt);
      const cCurrentTreatment = document.getElementById('c-current-treatment');
      if (cCurrentTreatment) cCurrentTreatment.innerHTML = treatmentFromCondition(condition);
      const cRecentLabs = document.getElementById('c-recent-labs');
      if (cRecentLabs) {
        cRecentLabs.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--muted)">Loading lab data…</td></tr>';
      }
      // The Lab Tests tab (#c-lab-results) is rendered from real backend data by
      // window.loadCareLabs (below); no demo panel is painted.
      if (typeof window.resetAdditionalLabTests === 'function') window.resetAdditionalLabTests();
      renderComplaintsSymptoms(condition, vital, statusTxt);
      if (typeof window.renderMedicationPanelForPatient === 'function') window.renderMedicationPanelForPatient(condition, vital, statusTxt);
      const cClinicalNotes = document.getElementById('c-clinical-notes');
      if (cClinicalNotes) cClinicalNotes.innerHTML = clinicalNotesFromCondition(condition, vital, statusTxt);
      renderAdherenceScore(name, condition, vital, statusTxt, nextVisit);

      const cOverviewStatus = document.getElementById('c-overview-status');
      if (cOverviewStatus) {
        cOverviewStatus.textContent = statusTxt || '—';
        cOverviewStatus.style.color = 'var(--text)';
        if (statusEl) {
          const cls = [...statusEl.classList].find(c => c.startsWith('b-'));
          const map = { 'b-waiting': 'var(--warning)', 'b-arrived': 'var(--info)',
                        'b-lab': '#7C3AED', 'b-done': 'var(--success)',
                        'b-controlled': 'var(--success)', 'b-uncontrolled': 'var(--danger)',
                        'b-missed': 'var(--warning)' };
          if (map[cls]) cOverviewStatus.style.color = map[cls];
        }
      }
    }
    // Always open the care modal normally on Overview, regardless of the patient's status.
    // Users can then choose Lab Tests, Diagnosis, Medication, etc. as needed.
    let paneToOpen = preferredPane || 'c-overview';

    document.querySelectorAll('.care-tab').forEach(t => t.classList.remove('active'));
    const activeCareTab = document.querySelector('.care-tab[data-pane="' + paneToOpen + '"]') || document.querySelector('.care-tab[data-pane="c-overview"]');
    if (activeCareTab) activeCareTab.classList.add('active');
    document.querySelectorAll('#careModal .tab-pane').forEach(p => p.classList.remove('active'));
    const activeCarePane = document.getElementById('pane-' + paneToOpen) || document.getElementById('pane-c-overview');
    if (activeCarePane) activeCarePane.classList.add('active');
    careChartsRendered = false;
    window.__careOverview = null;

    // Lock the consultation tabs while the vitals load decides whether today's
    // vitals exist; loadCareVitals unlocks them if they do. Locking up-front
    // avoids a moment where they look clickable.
    if (typeof window.resetCareGates === 'function') window.resetCareGates();

    // Load this patient's vitals history so trends + same-encounter edits are live.
    if (typeof window.loadCareVitals === 'function') {
        window.loadCareVitals(window.currentCarePatient).finally(() => {
            if (typeof window.fetchAndRenderMedisoftTrends === 'function') {
                window.fetchAndRenderMedisoftTrends(window.currentCarePatient.id);
            }
        });
    }
    // Load saved complaints for the current encounter (prefill + reopen restore).
    if (typeof window.loadCareComplaints === 'function') window.loadCareComplaints(window.currentCarePatient);
    // Load the patient's real lab orders + results.
    if (typeof window.loadCareLabs === 'function') window.loadCareLabs(window.currentCarePatient);
    // Load the patient's persisted diagnoses (problem list) so reopening restores history.
    if (typeof window.loadCareDiagnoses === 'function') window.loadCareDiagnoses(window.currentCarePatient);
    // Load NCD diagnoses for Old Cases (shows current active diagnoses from NCD catalog)
    if (typeof window.loadNCDDiagnoses === 'function') window.loadNCDDiagnoses(window.currentCarePatient);
    // Load saved point-of-care (nurse rapid) results.
    if (typeof window.loadCareRapid === 'function') window.loadCareRapid(window.currentCarePatient);
    // Restore the previously saved next appointment (date / type / reason / instructions / planned labs).
    if (typeof window.loadCareNextAppointment === 'function') window.loadCareNextAppointment(window.currentCarePatient);
    // Load the patient's transfer/referral history so reopening restores it (Transfer tab).
    if (typeof window.loadCareTransfers === 'function') window.loadCareTransfers(window.currentCarePatient);
    // Load the aggregate Overview snapshot from the backend (replaces the demo,
    // condition-derived placeholders above with real vitals/labs/meds/appt/etc.).
    if (typeof window.loadCareOverview === 'function') window.loadCareOverview(window.currentCarePatient);

    // Ensure Exit from Care button always works even when scripts load out of order.
    const exitBtn = document.getElementById('btn-exit-from-care');
    if (exitBtn) {
      exitBtn.onclick = function () {
        if (typeof window.openExitCareModal === 'function') {
          window.openExitCareModal();
          return;
        }
        const exitModal = document.getElementById('exitCareModal');
        if (exitModal) {
          exitModal.style.display = 'flex';
          exitModal.style.justifyContent = 'center';
          exitModal.style.alignItems = 'center';
        }
      };
    }

    // Medisoft client file button: opens patient file in Medisoft (fiche MUSA).
    const medisoftBtn = document.getElementById('btn-open-medisoft-file');
    if (medisoftBtn) {
      medisoftBtn.onclick = function () {
        const patient = window.currentCarePatient || {};
        const clientId = patient.medisoftPatientId || patient.id || null;
        if (!clientId) {
          alert('Patient ID not available. Ensure the patient is linked to Medisoft.');
          return;
        }
        const medisoftFormUrl = 'api/patient-file.php?client_id=' + encodeURIComponent(clientId);
        window.open(medisoftFormUrl, '_blank', 'width=1200,height=800');
      };
    }

    const careModalEl = document.getElementById('careModal');
    if (careModalEl) careModalEl.classList.add('open');
  }
  function closeCareModal() {
    const modal = document.getElementById('careModal');
    if (modal) modal.classList.remove('open');
    // The previous-prescriptions modal sits on top of this one; leaving it open
    // would strand an overlay over the worklist.
    const prevRx = document.getElementById('prevRxModal');
    if (prevRx) { prevRx.classList.remove('open'); prevRx.setAttribute('aria-hidden', 'true'); }
    // Refresh the worklist so newly recorded vitals (arrival detection) and any
    // status changes are reflected immediately - but only when the worklist is
    // the visible page, to avoid disturbing other pages.
    const wl = document.getElementById('page-worklist');
    if (wl && !wl.classList.contains('hidden') && typeof window.initWorklistData === 'function') {
      window.initWorklistData();
    }
  }

  // Make modal controls explicit globals so buttons generated after filtering/status changes always work.
  window.openCareModal = openCareModal;
  window.closeCareModal = closeCareModal;

  /* =====================================================================
     OVERVIEW TAB — real backend snapshot
     Fetches api/patient-overview.php and overwrites the demo placeholders
     painted by openCareModal with live vitals/labs/meds/appt/diagnoses,
     server-derived control status, adherence, alerts and follow-up history.
     In demo mode (no backend) it no-ops and the condition-derived demo stays.
     ===================================================================== */
  function ovFmtDate(dt) {
    if (!dt) return '—';
    var d = new Date(String(dt).replace(' ', 'T'));
    return isNaN(d) ? '—' : d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
  }
  function ovEsc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
    });
  }
  function ovSetText(id, txt) { var el = document.getElementById(id); if (el) el.textContent = txt; }
  function ovCleanClientCode(value) {
    var raw = String(value || '').trim();
    if (!raw) return '';
    var m = raw.match(/(\d{3,})$/);
    if (m) return m[1];
    return raw.replace(/^[^A-Za-z0-9]+/, '').replace(/^MS-/i, '');
  }
  // Drop trailing zeros from DECIMAL values (e.g. "123.00" → "123", "90.60" → "90.6").
  function ovNum(n) {
    if (n == null || n === '') return n;
    var f = parseFloat(n);
    return isNaN(f) ? n : String(f);
  }
  // Human-friendly prescription/dispensing status label.
  function ovMedStatus(s) {
    var map = { dispensed: 'Dispensed', partially_dispensed: 'Partially dispensed',
      pending_dispensing: 'Pending dispensing', draft: 'Draft', cancelled: 'Cancelled' };
    return map[s] || (s ? String(s).replace(/_/g, ' ') : '—');
  }

  function ovUpdateConditionHeader(condTxt) {
    var cond = String(condTxt || '').trim() || '—';
    ovSetText('c-overview-condition', cond);
    ovSetText('c-condition-header', cond);
    if (window.currentCarePatient) window.currentCarePatient.condition = cond;

    var cSub = document.getElementById('c-sub');
    if (!cSub) return;

    var meta = window.currentCareHeaderMeta || {};
    var pid = ovCleanClientCode(meta.patientCode || '');
    var sexAge = String(meta.sexAge || '').trim();
    var phone = String(meta.phone || '').trim();
    if (!pid || !phone) {
      var parts = String(cSub.textContent || '').split(' · ').map(function (s) { return String(s || '').trim(); }).filter(Boolean);
      if (parts.length >= 5) {
          if (!pid) pid = ovCleanClientCode(parts[0]);
        if (!sexAge) sexAge = parts[1];
        if (!phone) phone = parts[3];
      } else if (parts.length >= 4) {
          if (!pid) pid = ovCleanClientCode(parts[0]);
        if (!phone) phone = parts[2];
      }
    }
    cSub.textContent = [pid, sexAge, cond, phone || '—', (window.careInsuranceLabel ? window.careInsuranceLabel() : '')].filter(Boolean).join(' · ');
  }
  window.updateCareConditionHeader = ovUpdateConditionHeader;

  /* Citizen photo (National ID Registry) in the care header avatar, same lookup the Medisoft pages use
     (app/views/forms/fetch_citizen.php: NIDA first, else UPID). Falls back to the initials when there is none. */
  var ovPhotoCache = {};
  function ovClearCitizenPhoto() {
    var box = document.getElementById('c-photo'), head = document.querySelector('.care-modal .modal-header');
    if (box) { box.hidden = true; var im = box.querySelector('img'); if (im) im.removeAttribute('src'); }
    if (head) head.classList.remove('has-citizen-photo');
    window.ovPhotoKey = '';
  }
  function ovShowCitizenPhoto(src) {
    var box = document.getElementById('c-photo'), head = document.querySelector('.care-modal .modal-header');
    if (!box || !src) return;
    box.querySelector('img').src = src; box.hidden = false;
    if (head) head.classList.add('has-citizen-photo');
  }
  /* The overview API can be unavailable (its backend is down or still loading), so the photo does not wait for it:
     the worklist row already carries the Medisoft patient id, and Medisoft itself knows the NIDA / UPID. */
  function ovPhotoFromRow() {
    var cp = window.currentCarePatient || {};
    var mid = String(cp.medisoftPatientId || '').replace(/\D/g, '') || String(ovCleanClientCode(cp.code || cp.id || '')).replace(/\D/g, '');
    if (!mid) return;
    fetch('../app/api/patient_ids.php?client_id=' + encodeURIComponent(mid), { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var cur = window.currentCarePatient || {};
        var now = String(cur.medisoftPatientId || '').replace(/\D/g, '') || String(ovCleanClientCode(cur.code || cur.id || '')).replace(/\D/g, '');
        if (j && j.status === 'ok' && now === mid) ovLoadCitizenPhoto(j.nida, j.upid);   /* still the same patient on screen */
      })
      .catch(function () { /* no photo: the initials stay */ });
  }
  function ovLoadCitizenPhoto(nida, upid) {
    var raw = String(nida || '').trim(), nid = raw.replace(/\D/g, ''), upi = String(upid || '').trim();
    var attempts = [];
    if (nid.length === 16 && raw.toUpperCase().indexOf('TP') !== 0) attempts.push({ documentType: 'NID', documentNumber: nid });
    if (upi && upi.toUpperCase().indexOf('TP') !== 0 && upi.length >= 8) attempts.push({ documentType: 'UPI', documentNumber: upi });
    var key = attempts.map(function (x) { return x.documentNumber; }).join('|');
    if (!key || window.ovPhotoKey === key) return;
    window.ovPhotoKey = key;
    if (ovPhotoCache[key]) { ovShowCitizenPhoto(ovPhotoCache[key]); return; }
    function photoFrom(j) {
      var p = '';
      if (j && typeof j.photo === 'string') p = j.photo;
      else if (j && j.data && typeof j.data.photo === 'string') p = j.data.photo;
      else if (j && j.data && j.data.photo && j.data.photo[0] && j.data.photo[0].data) p = j.data.photo[0].data;
      return String(p || '').trim();
    }
    (function pull(i) {
      if (i >= attempts.length) return;
      fetch('../app/views/forms/fetch_citizen.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(attempts[i]) })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var p = photoFrom(j);
          if (j && j.status === 'ok' && p) {
            var src = p.indexOf('data:') === 0 ? p : 'data:image/jpeg;base64,' + p;
            ovPhotoCache[key] = src;
            if (window.ovPhotoKey === key) ovShowCitizenPhoto(src);   /* the modal may have moved on to another patient */
            return;
          }
          pull(i + 1);
        })
        .catch(function () { pull(i + 1); });
    })(0);
  }

  function renderCareOverview(d) {
    if (!d || !d.patient) return;
    var p = d.patient, der = d.derived || {}, v = d.latest_vitals || null;

    /* -- header: phone, condition, status, next ------------------------- */
    ovSetText('c-overview-phone', p.phone || '—');
    var condTxt = (d.conditions || []).map(function (c) { return c.condition_name; }).join(' + ')
      || (d.active_diagnoses || []).map(function (x) { return x.diagnosis_title; }).join(' + ') || '—';
    var cSub = document.getElementById('c-sub');
    var sexAge = '';
    var pid = ovCleanClientCode(p.patient_code || (window.currentCarePatient && window.currentCarePatient.code) || '');
    var phone = p.phone || '—';
    if (cSub) {
      var yob = '';
      if (p.date_of_birth) {
        var _d = new Date(String(p.date_of_birth));
        if (!isNaN(_d)) yob = String(_d.getFullYear());
      }
      var sex = String(p.sex || '').trim();
      var ageTxt = (p.age != null && p.age !== '') ? (String(p.age) + (yob ? (' (' + yob + ')') : '')) : '';
      sexAge = [sex, ageTxt].filter(Boolean).join('/');
    }
    window.currentCareHeaderMeta = { patientCode: pid, sexAge: sexAge, phone: phone };
    ovUpdateConditionHeader(condTxt);
    if (window.currentCarePatient) {
      window.currentCarePatient.medisoftPatientId = p.medisoft_patient_id || window.currentCarePatient.medisoftPatientId || null;
    }
    ovLoadCitizenPhoto(p.nida, p.upid);
    var clientIdEl = document.getElementById('c-client-id');
    if (clientIdEl) {
      var fallbackClientId = ovCleanClientCode(p.patient_code || (window.currentCarePatient && window.currentCarePatient.code) || '');
      var shownClientId = p.medisoft_patient_id || (window.currentCarePatient && window.currentCarePatient.medisoftPatientId) || fallbackClientId || '';
      clientIdEl.textContent = shownClientId ? ('Patient ID: ' + shownClientId) : 'Patient ID:';
    }
    if (cSub && !cSub.textContent) {
      cSub.textContent = [pid, sexAge, condTxt, phone, (window.careInsuranceLabel ? window.careInsuranceLabel() : '')].filter(Boolean).join(' · ');
    }
    
    // Auto-fill main complaint with current condition
    var mainComplaint = document.getElementById('c-complaint-main');
    if (mainComplaint && condTxt && condTxt !== 'None') {
      if (!mainComplaint.value || mainComplaint.value.trim() === '') {
        mainComplaint.value = condTxt;
      }
    }

    var statusEl = document.getElementById('c-overview-status');
    if (statusEl) {
      statusEl.textContent = der.lifecycle || '—';
      statusEl.classList.remove('warning', 'danger', 'ok');
      var lc = (der.lifecycle || '').toLowerCase();
      if (der.control_status === 'uncontrolled' || lc.indexOf('uncontrolled') >= 0 || lc.indexOf('lost') >= 0) statusEl.classList.add('danger');
      else if (lc.indexOf('controlled') >= 0) statusEl.classList.add('ok');
      else statusEl.classList.add('warning');
    }
    if (d.next_appointment && d.next_appointment.appointment_date) {
      ovSetText('c-overview-next', ovFmtDate(d.next_appointment.appointment_date));
    } else {
      ovSetText('c-overview-next', 'Not scheduled');
    }

    /* -- modal header band (top blue strip) — keep in sync with strip --- */
    if (v) {
      var hBp = document.getElementById('c-bp');
      var hLbl = document.getElementById('c-vital-header-label');
      if (v.systolic_bp != null && v.diastolic_bp != null) {
        if (hBp) { hBp.textContent = v.systolic_bp + ' / ' + v.diastolic_bp; hBp.classList.toggle('high', Number(v.systolic_bp) >= 140 || Number(v.diastolic_bp) >= 90); }
        if (hLbl) hLbl.textContent = 'BP';
      } else if (v.fbs_mg_dl != null || v.rbs_mg_dl != null) {
        var hbs = v.fbs_mg_dl != null ? v.fbs_mg_dl : v.rbs_mg_dl;
        if (hBp) hBp.textContent = ovNum(hbs) + ' mg/dL';
        if (hLbl) hLbl.textContent = 'BS';
      }
      ovSetText('c-pulse-header', v.pulse != null ? String(v.pulse) : '—');
      var hWt = v.weight_kg != null ? ovNum(v.weight_kg) + ' kg' : null;
      var hBmi = v.bmi != null ? Number(v.bmi).toFixed(1) : null;
      ovSetText('c-weight-header', hWt ? (hWt + (hBmi ? ' · ' + hBmi : '')) : '—');
    }
    ovSetText('c-condition-header', condTxt);
    if (d.next_appointment && d.next_appointment.appointment_date) ovSetText('c-next-header', ovFmtDate(d.next_appointment.appointment_date));

    /* -- vital strip ---------------------------------------------------- */
    var bpEl = document.getElementById('c-overview-bp');
    if (bpEl) {
      if (v && v.systolic_bp != null && v.diastolic_bp != null) {
        bpEl.textContent = v.systolic_bp + ' / ' + v.diastolic_bp + ' mmHg';
        bpEl.classList.toggle('high', Number(v.systolic_bp) >= 140 || Number(v.diastolic_bp) >= 90);
      } else if (v && (v.fbs_mg_dl != null || v.rbs_mg_dl != null)) {
        var bs = v.fbs_mg_dl != null ? v.fbs_mg_dl : v.rbs_mg_dl;
        bpEl.textContent = 'BS ' + ovNum(bs) + ' mg/dL';
        bpEl.classList.toggle('high', Number(bs) >= (v.fbs_mg_dl != null ? 126 : 200));
      } else { bpEl.textContent = '—'; bpEl.classList.remove('high'); }
    }
    ovSetText('c-overview-pulse', v && v.pulse != null ? v.pulse + ' bpm' : '—');
    var bsCard = v && (v.fbs_mg_dl != null ? v.fbs_mg_dl : v.rbs_mg_dl);
    ovSetText('c-overview-bs', bsCard != null && bsCard !== false ? ovNum(bsCard) + ' mg/dL' : '—');
    var wt = v && v.weight_kg != null ? ovNum(v.weight_kg) + ' kg' : null;
    var bmi = v && v.bmi != null ? Number(v.bmi).toFixed(1) : null;
    ovSetText('c-overview-weight', wt ? (wt + (bmi ? ' · ' + bmi : '')) : '—');
    var tmp = v && v.temperature_c != null ? v.temperature_c + ' °C' : null;
    var spo2 = v && v.spo2 != null ? v.spo2 + '%' : null;
    ovSetText('c-overview-temp', (tmp || spo2) ? [tmp, spo2].filter(Boolean).join(' · ') : '—');

    /* -- adherence ------------------------------------------------------ */
    var adh = der.adherence || {};
    var card = document.getElementById('c-adherence-card');
    if (card) {
      card.classList.remove('good', 'moderate', 'poor');
      if (adh.score == null) {
        card.classList.add('moderate');
        ovSetText('c-adherence-score', 'N/A');
        ovSetText('c-adherence-label', adh.label || 'External');
        var f0 = document.getElementById('c-adherence-fill'); if (f0) f0.style.width = '0%';
      } else {
        var lvl = adh.score >= 80 ? 'good' : (adh.score >= 60 ? 'moderate' : 'poor');
        card.classList.add(lvl);
        ovSetText('c-adherence-score', adh.score + '%');
        ovSetText('c-adherence-label', adh.label || '');
        var f1 = document.getElementById('c-adherence-fill'); if (f1) f1.style.width = adh.score + '%';
      }
      ovSetText('c-adherence-note', (adh.reasons || []).join(' · ') || 'Visit attendance / retention (last 12 months).');
    }

    /* -- active diagnoses ---------------------------------------------- */
    var dxEl = document.getElementById('c-active-diagnosis');
    if (dxEl) {
      var dx = d.active_diagnoses || [];
      dxEl.innerHTML = dx.length ? dx.map(function (x) {
        var code = x.icd11_code ? ' (' + ovEsc(x.icd11_code) + ')' : '';
        var meta = x.diagnosis_status + (x.onset_date ? ' · since ' + ovFmtDate(x.onset_date) : (x.diagnosed_at ? ' · ' + ovFmtDate(x.diagnosed_at) : ''));
        return '<div><strong>' + ovEsc(x.diagnosis_title) + code + '</strong><span>' + ovEsc(meta) + '</span></div>';
      }).join('') : '<div><strong>No active diagnosis recorded</strong><span>Use the Diagnosis tab to add one</span></div>';
    }

    /* -- current treatment (medications) ------------------------------- */
    var txEl = document.getElementById('c-current-treatment');
    if (txEl) {
      var meds = d.medications || [];
      txEl.innerHTML = meds.length ? meds.slice(0, 8).map(function (m) {
        var name = ovEsc(m.medication_name || m.drug_name || 'Medication');
        var rxDate = m.ordered_at ? ovFmtDate(m.ordered_at) : null;
        var dose = [m.dose, m.frequency_name, rxDate ? 'Rx ' + rxDate : null].filter(Boolean).join(' · ');
        var undispensed = m.status !== 'dispensed';
        var disp = '<span class="' + (undispensed ? 'med-undispensed' : 'med-dispensed') + '">' + ovEsc(ovMedStatus(m.status)) + '</span>';
        return '<div><strong>' + name + '</strong><span>' + ovEsc(dose || '—') + ' · ' + disp + '</span></div>';
      }).join('') : '<div><strong>No medication in last 2 visits</strong><span>Use the Medication tab to prescribe</span></div>';
    }

    /* -- recent labs ---------------------------------------------------- */
    var labsEl = document.getElementById('c-recent-labs');
    if (labsEl) {
      var labs = d.recent_labs || [];
      labsEl.innerHTML = labs.length ? labs.map(function (l) {
        // Displayed through the shared map so a test reads the same here as in
        // the lab grid and the ordered-tests table (see labDisplayName).
        var rawName = l.test_name || 'Test';
        if (typeof window.labDisplayName === 'function') { rawName = window.labDisplayName(rawName); }
        var name = ovEsc(rawName) + (l.source === 'poc' ? ' <span class="lab-src-tag">POC</span>' : '');
        // Ordered test still awaiting a result.
        if (l.source === 'pending' || (l.result_flag || '').toLowerCase() === 'pending') {
          var st = String(l.test_status || 'ordered').replace(/_/g, ' ');
          st = st.charAt(0).toUpperCase() + st.slice(1);
          return '<tr class="lab-pending-row"><td>' + ovFmtDate(l.resulted_at) + '</td><td>' + name +
            '</td><td class="lab-pending-result">— awaiting</td><td><span class="badge b-pending">' + ovEsc(st) + '</span></td></tr>';
        }
        var flag = (l.result_flag || 'unknown').toLowerCase();
        var badge = flag === 'normal' ? '<span class="badge b-controlled">Normal</span>'
          : (flag === 'unknown' ? '<span class="badge">—</span>'
          : '<span class="badge b-uncontrolled">' + ovEsc(l.result_flag) + '</span>');
        return '<tr><td>' + ovFmtDate(l.resulted_at) + '</td><td>' + name + '</td><td>' +
          ovEsc(l.result_value) + (l.result_unit ? ' ' + ovEsc(l.result_unit) : '') + '</td><td>' + badge + '</td></tr>';
      }).join('') : '<tr><td colspan="4" style="text-align:center;color:var(--muted)"><div class="table-empty">' + (typeof H360Icons !== 'undefined' ? H360Icons.svg('flask', {size: 28}) : '') + '<div>No lab results yet</div></div></td></tr>';
    }

    /* -- notes & assessments (alerts + complaints + every per-visit note) -- */
    var notesEl = document.getElementById('c-clinical-notes');
    if (notesEl) {
      var alerts = der.alerts || [];
      var complaints = (d.complaints || []).map(function (c) { return c.complaint; }).filter(Boolean);
      var noteList = d.notes || [];
      var cards = [];
      // 1) Risk alerts (kept first — clinically the most important).
      if (alerts.length) {
        cards.push('<div class="clinical-note-card priority"><div class="clinical-note-top"><span>Risk alerts</span><b>' +
          alerts.length + ' flag' + (alerts.length > 1 ? 's' : '') + '</b></div><div class="clinical-note-text">' +
          alerts.slice(0, 4).map(function (a) { return '• ' + ovEsc(a.label) + (a.detail ? ' — ' + ovEsc(a.detail) : ''); }).join('<br/>') +
          '</div></div>');
      } else {
        cards.push('<div class="clinical-note-card"><div class="clinical-note-top"><span>Risk alerts</span><b>None</b></div><div class="clinical-note-text">No active risk flags for this patient.</div></div>');
      }
      // 2) Complaints (symptoms) for the latest encounter.
      cards.push('<div class="clinical-note-card"><div class="clinical-note-top"><span>Complaints</span><b>' +
        (complaints.length ? complaints.length + ' recorded' : 'None') + '</b></div><div class="clinical-note-text">' +
        (complaints.length ? ovEsc(complaints.slice(0, 6).join(', ')) : 'No complaints recorded for the latest encounter.') + '</div></div>');
      // 3) Every captured note/assessment/counselling from the last 2 visits.
      if (noteList.length) {
        noteList.forEach(function (n) {
          var cls = n.source === 'counselling' ? 'plan' : '';
          cards.push('<div class="clinical-note-card ' + cls + '"><div class="clinical-note-top"><span>' + ovEsc(n.label) +
            '</span><b>' + ovFmtDate(n.date) + '</b></div><div class="clinical-note-text">' + ovEsc(n.note) + '</div></div>');
        });
      } else {
        cards.push('<div class="clinical-note-card plan"><div class="clinical-note-top"><span>Notes &amp; assessments</span><b>None</b></div><div class="clinical-note-text">No clinician, counselling, diagnosis, lab, complaint or vitals notes recorded in the last 2 visits.</div></div>');
      }
      notesEl.innerHTML = cards.join('');
    }

    /* -- follow-up history --------------------------------------------- */
    var histEl = document.getElementById('c-followup-history');
    if (histEl) {
      var encs = d.recent_encounters || [];
      var hasHtn = der.has_hypertension, hasDm = der.has_diabetes;
      histEl.innerHTML = encs.length ? encs.map(function (e) {
        var bits = [];
        var sys = e.systolic_bp, dia = e.diastolic_bp, fbs = e.fbs_mg_dl, rbs = e.rbs_mg_dl;
        if (sys != null && dia != null) bits.push('BP ' + sys + '/' + dia);
        var bs = fbs != null ? fbs : rbs;
        if (bs != null) bits.push('BS ' + ovNum(bs));
        // Control derived from THIS visit's own vitals using the same condition-gated
        // thresholds as the worklist + top status chip (HTN→BP<140/90, DM→FBS<126/RBS<200),
        // rather than the stale stored encounter.control_status.
        var assessable = false, raised = false;
        if (hasHtn && sys != null && dia != null) { assessable = true; if (Number(sys) >= 140 || Number(dia) >= 90) raised = true; }
        if (hasDm && (fbs != null || rbs != null)) { assessable = true; if ((fbs != null && Number(fbs) >= 126) || (rbs != null && Number(rbs) >= 200)) raised = true; }
        if (!hasHtn && !hasDm && (sys != null || fbs != null || rbs != null)) { // fallback: conditions unknown
          assessable = true;
          raised = (sys != null && Number(sys) >= 140) || (dia != null && Number(dia) >= 90) || (fbs != null && Number(fbs) >= 126) || (rbs != null && Number(rbs) >= 200);
        }
        if (assessable) bits.push(raised ? 'uncontrolled' : 'controlled');
        var label = (e.encounter_type || 'visit').replace(/_/g, ' ');
        var txt = label + (bits.length ? ' · ' + bits.join(' · ') : '') + (e.status === 'draft' ? ' (open)' : '');
        return '<div class="timeline-item"><div class="ti-date">' + ovFmtDate(e.encounter_date) + '</div><div class="ti-text">' + ovEsc(txt) + '</div></div>';
      }).join('') : '<div class="timeline-item"><div class="ti-text">No previous encounters recorded.</div></div>';
    }
  }

  // Pregnancy / contraception capture (HEARTS ACE-inhibitor/ARB safety guard).
  // Shown only for women of child-bearing age; persists via savePatientFlags and
  // re-runs the medication ladder so the guard takes effect immediately.
  function renderPregnancyControl(p) {
    const slot = document.getElementById('pregnancyStatusSlot');
    if (!slot) return;
    const sex = String((p && p.sex) || '').toLowerCase();
    const age = (p && p.age != null && p.age !== '') ? Number(p.age) : null;
    const childbearing = (sex === 'female' || sex === 'f') && (age == null || (age >= 15 && age <= 49));
    if (!childbearing) { slot.innerHTML = ''; slot.style.display = 'none'; return; }
    slot.style.display = '';
    slot.innerHTML =
      '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 10px;border:1px solid #f3d2a8;background:#fff8ef;border-radius:12px;font-size:12px">'
      + '<b style="color:#9a3412">Pregnancy status</b>'
      + '<select id="pregStatusSelect" style="font-size:12px;padding:2px 6px;border:1px solid #e2cdb0;border-radius:8px">'
      +   '<option value="unknown">Unknown</option><option value="not_pregnant">Not pregnant</option><option value="pregnant">Pregnant</option>'
      + '</select>'
      + '<label style="display:inline-flex;align-items:center;gap:4px"><input type="checkbox" id="pregContraChk"> on contraception</label>'
      + '<span id="pregGuardHint" style="color:#9a3412;font-weight:700"></span>'
      + '</div>';
    const sel = slot.querySelector('#pregStatusSelect'); if (sel) sel.value = (p && p.pregnancyStatus) || 'unknown';
    const chk = slot.querySelector('#pregContraChk'); if (chk) chk.checked = !!(p && p.onContraception);
    function hint() {
      const h = slot.querySelector('#pregGuardHint'); if (!h) return;
      if (sel && sel.value === 'pregnant') h.textContent = '⚠ Avoid ACE-inhibitor/ARB — refer to hospital';
      else if (!(chk && chk.checked)) h.textContent = '⚠ Avoid ACE-inhibitor/ARB unless on contraception';
      else h.textContent = '';
    }
    function save() {
      const patient = window.currentCarePatient || {};
      patient.pregnancyStatus = sel ? sel.value : 'unknown';
      patient.onContraception = !!(chk && chk.checked);
      if (typeof savePatientFlags === 'function') {
        Promise.resolve(savePatientFlags(patient, { pregnancy_status: patient.pregnancyStatus, on_contraception: patient.onContraception ? 1 : 0 })).catch(function () {});
      }
      if (typeof window.refreshMedicationProtocol === 'function') window.refreshMedicationProtocol();
      hint();
    }
    if (sel) sel.addEventListener('change', save);
    if (chk) chk.addEventListener('change', save);
    hint();
  }
  window.renderPregnancyControl = renderPregnancyControl;

  // WHO/ISH laboratory-based 10-year CVD risk widget (Eastern Sub-Saharan Africa).
  // Auto-fills sex/age/SBP/diabetes/cholesterol; smoking is captured here (toggle,
  // persisted). Risk >=30% sets currentCarePatient.cvdHigh → BP target tightens to 130/80.
  function renderCvdRisk(ctx) {
    var slot = document.getElementById('cvdRiskSlot');
    if (!slot || typeof whoCvdRisk !== 'function') { if (slot) slot.style.display = 'none'; return; }
    ctx = ctx || {};
    window.__cvdCtx = ctx; // cached so a live vitals/lab save can recompute with one changed input
    var age = (ctx.age != null && ctx.age !== '') ? Number(ctx.age) : null;
    slot.style.display = '';
    if (age == null || age < 40) {
      slot.innerHTML = '<div style="padding:8px 10px;border:1px solid #e2e8f0;background:#f8fafc;border-radius:12px;font-size:12px;color:#64748b">10-yr CVD risk (WHO) applies to ages 40–74' + (age != null ? ' — patient is ' + age : '') + '.</div>';
      if (window.currentCarePatient) window.currentCarePatient.cvdHigh = false;
      return;
    }
    var smk = ctx.smokingStatus || 'unknown';
    var cholPrefill = (ctx.cholMmol != null) ? Number(ctx.cholMmol).toFixed(1) : '';
    slot.innerHTML =
      '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 10px;border:1px solid #cbd5e1;background:#f8fafc;border-radius:12px;font-size:12px">'
      + '<b style="color:#0f172a">10-yr CVD risk (WHO, lab)</b>'
      + '<label style="display:inline-flex;align-items:center;gap:4px">Smoking <select id="cvdSmokeSel" style="font-size:12px;padding:1px 4px"><option value="non_smoker">Non-smoker</option><option value="smoker">Smoker</option><option value="unknown">Unknown</option></select></label>'
      + '<label style="display:inline-flex;align-items:center;gap:4px">Total chol <input id="cvdCholInp" type="number" step="0.1" min="2" max="15" style="width:58px;font-size:12px;padding:1px 4px" value="' + cholPrefill + '"> mmol/L</label>'
      + '<span id="cvdRiskOut" style="font-weight:800;color:#64748b">—</span>'
      + '</div>';
    var sel = slot.querySelector('#cvdSmokeSel'); if (sel) sel.value = (smk === 'smoker' || smk === 'non_smoker') ? smk : 'unknown';
    var inp = slot.querySelector('#cvdCholInp');
    var out = slot.querySelector('#cvdRiskOut');
    function compute() {
      var cholV = (inp && inp.value !== '') ? Number(inp.value) : (ctx.cholMmol != null ? Number(ctx.cholMmol) : null);
      var smkV = sel ? sel.value : 'unknown';
      var r = whoCvdRisk({ sex: ctx.sex, age: age, smoker: smkV === 'smoker', diabetes: !!ctx.diabetes, sbp: ctx.sbp, cholMmol: cholV });
      if (!r || r.error) {
        out.textContent = (r && r.error === 'no_bp') ? '— needs a BP reading'
          : (r && r.error === 'no_sex') ? '— needs a recorded sex' : '—';
        out.style.color = '#64748b';
        if (window.currentCarePatient) window.currentCarePatient.cvdHigh = false;
      } else {
        out.textContent = r.label + ' · ' + r.band
          + (r.noChol ? ' (no-cholesterol chart)' : '')
          + (r.high ? ' → BP target ≤130/80' : '')
          + (smkV === 'unknown' ? ' (assumed non-smoker)' : '');
        out.style.color = r.high ? '#b91c1c' : (r.band === 'High' ? '#b45309' : '#047857');
        if (window.currentCarePatient) window.currentCarePatient.cvdHigh = !!r.high;
      }
      if (typeof window.refreshMedicationProtocol === 'function') window.refreshMedicationProtocol();
    }
    if (sel) sel.addEventListener('change', function () {
      if (typeof savePatientFlags === 'function' && window.currentCarePatient) {
        Promise.resolve(savePatientFlags(window.currentCarePatient, { smoking_status: sel.value })).catch(function () {});
        window.currentCarePatient.smokingStatus = sel.value;
      }
      compute();
    });
    if (inp) inp.addEventListener('input', compute);
    compute();
  }
  window.renderCvdRisk = renderCvdRisk;
  // Re-render the CVD widget with one changed input (today's SBP or a new cholesterol),
  // preserving the nurse's current smoking/cholesterol entries in the widget.
  window.recomputeCvdRisk = function (partial) {
    var ctx = Object.assign({}, window.__cvdCtx || {});
    var selEl = document.getElementById('cvdSmokeSel'); if (selEl) ctx.smokingStatus = selEl.value;
    var inpEl = document.getElementById('cvdCholInp'); if (inpEl && inpEl.value !== '') ctx.cholMmol = Number(inpEl.value);
    renderCvdRisk(Object.assign(ctx, partial || {}));
  };

  // Hypertension diagnosis status from the overview: 'active' (confirmed) / 'suspected'
  // / null. Drives observe-vs-treat (med ladder) and the 2-week recheck (next appt).
  function computeHtnStatus(data) {
    var dx = (data && data.active_diagnoses) || [];
    var hasActive = false, hasSuspected = false;
    dx.forEach(function (d) {
      if (String(d.diagnosis_title || '').toLowerCase().indexOf('hypertens') > -1) {
        if (String(d.diagnosis_status) === 'Suspected') hasSuspected = true; else hasActive = true;
      }
    });
    if (hasActive) return 'active';
    if (hasSuspected) return 'suspected';
    // No explicit HTN diagnosis row → an established patient_condition counts as confirmed.
    var conds = (data && data.conditions) || [];
    var condHtn = conds.some(function (c) { return String(c.condition_name || '').toLowerCase().indexOf('hypertens') > -1; });
    return condHtn ? 'active' : null;
  }

  function loadCareOverview(patient) {
    if (typeof backendEnabled !== 'function' || !backendEnabled() || typeof fetchPatientOverview !== 'function') return;
    if (!patient || (!patient.id && !patient.code)) return;
    Promise.resolve(fetchPatientOverview(patient)).then(function (data) {
      if (data) {
        window.__careOverview = data;
        var pt = data.patient || {};
        if (window.currentCarePatient) {
          if (pt.sex) window.currentCarePatient.sex = pt.sex;
          if (pt.age != null && pt.age !== '') window.currentCarePatient.age = Number(pt.age);
          window.currentCarePatient.pregnancyStatus = pt.pregnancy_status || 'unknown';
          window.currentCarePatient.onContraception = (String(pt.on_contraception) === '1' || pt.on_contraception === true);
        }
        if (window.currentCarePatient) window.currentCarePatient.htnStatus = computeHtnStatus(data);
        if (typeof window.loadCareDiagnoses === 'function') window.loadCareDiagnoses(window.currentCarePatient);
        
        var caseTypeEl = document.getElementById('c-overview-case-type');
        var enrollBtn = document.getElementById('btn-ncd-enroll');
        if (caseTypeEl) {
          if (pt.is_medisoft_enrolled) {
            caseTypeEl.textContent = 'Old Case';
            caseTypeEl.className = 'overview-chip ok';
            if (enrollBtn) enrollBtn.style.display = 'none';
          } else {
            caseTypeEl.textContent = 'New Case';
            caseTypeEl.className = 'overview-chip danger';
            if (enrollBtn) enrollBtn.style.display = '';
          }
        }
        stripHeartFailureForOldCase(data, !!pt.is_medisoft_enrolled);
        renderPregnancyControl(window.currentCarePatient);
        var lv = data.latest_vitals || {};
        if (typeof window.renderDiagnosisSuggestion === 'function') {
          window.renderDiagnosisSuggestion(
            lv.systolic_bp != null ? Number(lv.systolic_bp) : null,
            lv.diastolic_bp != null ? Number(lv.diastolic_bp) : null,
            window.currentCarePatient ? window.currentCarePatient.htnStatus : null);
        }
        // CVD risk widget inputs: diabetes from problems, total cholesterol from recent labs, smoking from the patient.
        if (window.currentCarePatient) window.currentCarePatient.smokingStatus = pt.smoking_status || 'unknown';
        var _dmText = JSON.stringify((data.conditions || []).concat(data.active_diagnoses || [])).toLowerCase();
        var _cholMmol = null;
        (data.recent_labs || []).forEach(function (l) {
          var nm = String(l.test_name || '').toLowerCase();
          if (_cholMmol == null && nm.indexOf('cholesterol') > -1 && nm.indexOf('hdl') < 0 && nm.indexOf('ldl') < 0) {
            var val = (l.result_numeric != null ? l.result_numeric : l.result_value);
            if (val != null && val !== '' && typeof cvdCholToMmol === 'function') _cholMmol = cvdCholToMmol(val, l.result_unit);
          }
        });
        if (typeof window.renderCvdRisk === 'function') {
          window.renderCvdRisk({ sex: pt.sex, age: (pt.age != null ? Number(pt.age) : null), sbp: (lv.systolic_bp != null ? Number(lv.systolic_bp) : null), diabetes: _dmText.indexOf('diabet') > -1, cholMmol: _cholMmol, smokingStatus: pt.smoking_status });
        }
        if (typeof window.refreshMedicationProtocol === 'function') window.refreshMedicationProtocol();
        renderCareOverview(data);
      }
    }).catch(function (e) { /* keep demo snapshot on failure */ });
  }
  window.loadCareOverview = loadCareOverview;
  window.renderCareOverview = renderCareOverview;

  // Care-modal tab switching (separate from patient-modal tabs)
  // NOTE: tabs.js binds a second handler to these same elements — BOTH must
  // honour the vitals lock, or a click still switches panes through the other.
  document.querySelectorAll('.care-tab').forEach(el => {
    el.addEventListener('click', () => {
      if (el.classList.contains('is-locked')) return;
      document.querySelectorAll('.care-tab').forEach(t => t.classList.remove('active'));
      el.classList.add('active');
      const paneId = el.getAttribute('data-pane');
      document.querySelectorAll('#careModal .tab-pane').forEach(p => p.classList.remove('active'));
      const target = document.getElementById('pane-' + paneId);
      if (target) target.classList.add('active');
      if (paneId === 'c-vitals-trend') {
        renderCareCharts();
        if (typeof window.loadCareVitals === 'function') {
            window.loadCareVitals(window.currentCarePatient).finally(() => {
                if (typeof window.fetchAndRenderMedisoftTrends === 'function') {
                    window.fetchAndRenderMedisoftTrends(window.currentCarePatient.id);
                }
            });
        }
      }
      // Opening Diagnosis always refreshes it, so the carried problem list shows
      // up without closing and reopening the modal — and picks up vitals that
      // were entered moments ago in this same visit.
      if (paneId === 'c-diagnosis' && typeof window.loadCareDiagnoses === 'function') {
        try { window.loadCareDiagnoses(window.currentCarePatient); } catch (e) {}
      }
    });
  });

  // Charts inside care modal
  let careChartsRendered = false;
  function renderCareCharts() {
    if (careChartsRendered) return;
    careChartsRendered = true;
    // When the backend is live, vitals trends are rendered from real history by
    // the vitals controller (window.loadCareVitals). Only draw demo curves offline.
    if (typeof backendEnabled === 'function' && backendEnabled()) return;
    const x0 = 40, y0 = 14, w = 700, h = 170;
    const bp = document.getElementById('bp-chart-c');
    if (bp) {
      bp.innerHTML = '';
      drawTargetBand(bp, x0, y0, w, h, 60, 90, 60, 180, '#10A957');
      drawTargetBand(bp, x0, y0, w, h, 110, 140, 60, 180, '#10A957');
      gridAndAxes(bp, x0, y0, w, h, [60, 90, 120, 150, 180], 60, 180);
      drawLine(bp, sysData, x0, y0, w, h, 60, 180, '#DC2626', false, true, '', -8);
      drawLine(bp, diaData, x0, y0, w, h, 60, 180, '#2563EB', false, true, '', 14);
    }
    const bs = document.getElementById('bs-chart-c');
    if (bs) {
      bs.innerHTML = '';
      drawTargetBand(bs, x0, y0, w, h, 70, 126, 80, 180, '#10A957');
      gridAndAxes(bs, x0, y0, w, h, [80, 100, 120, 140, 160, 180], 80, 180);
      drawLine(bs, bsData, x0, y0, w, h, 80, 180, '#F39200', true, true, '', -8);
    }
    const wt = document.getElementById('wt-chart-c');
    if (wt) {
      wt.innerHTML = '';
      drawTargetBand(wt, x0, y0, w, h, 60, 68, 65, 75, '#10A957');
      gridAndAxes(wt, x0, y0, w, h, [65, 67, 69, 71, 73, 75], 65, 75);
      drawLine(wt, wtData, x0, y0, w, h, 65, 75, '#7C3AED', true, true, '', -8);
    }
  }

  // Care modal close — overlay click
  document.getElementById('careModal').addEventListener('click', e => {
    if (e.target.id === 'careModal') closeCareModal();
  });

  // Time-slot picker in appointment pane
  document.querySelectorAll('#pane-c-appointment .slot').forEach(s => {
    s.addEventListener('click', () => {
      if (s.classList.contains('taken')) return;
      document.querySelectorAll('#pane-c-appointment .slot').forEach(x => x.classList.remove('selected'));
      s.classList.add('selected');
    });
  });



  // Next Appointment confirmation is handled by the smart confirmation modal in index.html.

  // Pill-item × removes the diagnosis chip
  document.querySelectorAll('.pill-item .x').forEach(x => {
    x.addEventListener('click', () => x.parentElement.remove());
  });


/* Medication tab: previous prescription + diagnosis-aware medicine search */
(function initCareMedicationTab() {
  const pane = document.getElementById('pane-c-medication');
  if (!pane) return;

  const MEDICATIONS = [
    { name:'Amlodipine', group:'hypertension', form:'Tablet', dose:'5 mg', doses:['5 mg','10 mg'], route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Healthy', stockOnHand:420, minStock:80, batch:'AM-2604', expiry:'2027-02', instruction:'Take once daily at the same time.' },
    { name:'Lisinopril', group:'hypertension', form:'Tablet', dose:'10 mg', doses:['10 mg','20 mg'], route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Healthy', stockOnHand:200, minStock:60, batch:'LI-2603', expiry:'2027-03', instruction:'Check cough, potassium, and renal function. Avoid in pregnancy.' },
    { name:'Losartan', group:'hypertension', form:'Tablet', dose:'50 mg', doses:['50 mg','100 mg'], route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Low', stockOnHand:24, minStock:60, batch:'LO-2602', expiry:'2026-08', instruction:'ARB substitute for Lisinopril (use if cough). Avoid in pregnancy.' },
    { name:'Hydrochlorothiazide', group:'hypertension', form:'Tablet', dose:'25 mg', doses:['12.5 mg','25 mg'], route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Healthy', stockOnHand:310, minStock:70, batch:'HC-2601', expiry:'2027-01', instruction:'Take in the morning. Monitor potassium and sodium.' },
    { name:'Enalapril', group:'hypertension', form:'Tablet', dose:'5 mg', doses:['5 mg','10 mg'], route:'Oral', frequency:'Twice daily', duration:'30 days', quantity:'60 tablets', stockStatus:'Critical', stockOnHand:8, minStock:50, batch:'EN-2601', expiry:'2026-07', instruction:'Check cough, dizziness, potassium, and renal function.' },
    { name:'Metformin', group:'diabetes', form:'Tablet', dose:'500 mg', route:'Oral', frequency:'Twice daily', duration:'30 days', quantity:'60 tablets', stockStatus:'Healthy', stockOnHand:690, minStock:120, batch:'ME-2605', expiry:'2027-03', instruction:'Take with meals.' },
    { name:'Glibenclamide', group:'diabetes', form:'Tablet', dose:'5 mg', route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Low', stockOnHand:35, minStock:70, batch:'GL-2603', expiry:'2026-11', instruction:'Take with breakfast; counsel on hypoglycemia.' },
    { name:'Insulin NPH', group:'diabetes', form:'Injection', dose:'10 IU', route:'Subcutaneous', frequency:'Once daily', duration:'30 days', quantity:'30 doses', stockStatus:'Critical', stockOnHand:6, minStock:20, batch:'IN-2601', expiry:'2026-06', instruction:'Administer as prescribed; review glucose log.' },
    { name:'Furosemide', group:'heart failure', form:'Tablet', dose:'40 mg', route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Healthy', stockOnHand:180, minStock:50, batch:'FU-2602', expiry:'2026-12', instruction:'Monitor edema, weight, BP, and electrolytes.' },
    { name:'Spironolactone', group:'heart failure', form:'Tablet', dose:'25 mg', route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Low', stockOnHand:19, minStock:40, batch:'SP-2601', expiry:'2026-10', instruction:'Monitor potassium and renal function.' },
    { name:'Salbutamol', group:'asthma', form:'Inhaler', dose:'100 mcg/puff', route:'Inhaled', frequency:'As needed (PRN)', duration:'30 days', quantity:'1 inhaler', stockStatus:'Healthy', stockOnHand:42, minStock:12, batch:'SA-2604', expiry:'2027-01', instruction:'Teach inhaler technique.' },
    // 250 mcg is the strength the pharmacy stocks ("beclomethasone 250 ug aerosol
    // inhaler"). Suggesting 100 mcg/puff meant the order never matched a Medisoft
    // product and nothing reached the pharmacy.
    { name:'Beclomethasone', group:'asthma', form:'Inhaler', dose:'250 mcg/puff', route:'Inhaled', frequency:'Twice daily', duration:'30 days', quantity:'1 inhaler', stockStatus:'Low', stockOnHand:9, minStock:15, batch:'BE-2602', expiry:'2026-09', instruction:'Rinse mouth after use.' },
    { name:'Aspirin low-dose', group:'stroke', form:'Tablet', dose:'75 mg', route:'Oral', frequency:'Once daily', duration:'30 days', quantity:'30 tablets', stockStatus:'Healthy', stockOnHand:520, minStock:100, batch:'AS-2606', expiry:'2027-04', instruction:'Take after food if gastric irritation occurs.' },
    { name:'Atorvastatin', group:'stroke', form:'Tablet', dose:'20 mg', route:'Oral', frequency:'At night', duration:'30 days', quantity:'30 tablets', stockStatus:'Critical', stockOnHand:12, minStock:40, batch:'AT-2601', expiry:'2026-08', instruction:'Take at night; monitor muscle pain.' },
    { name:'Paracetamol', group:'general', form:'Tablet', dose:'500 mg', route:'Oral', frequency:'Every 8 hours', duration:'3 days', quantity:'9 tablets', stockStatus:'Healthy', stockOnHand:890, minStock:150, batch:'PA-2604', expiry:'2027-05', instruction:'Use only if needed for pain or fever.' },
    { name:'Amoxicillin', group:'general', form:'Capsule', dose:'500 mg', route:'Oral', frequency:'Three times daily', duration:'5 days', quantity:'15 capsules', stockStatus:'Low', stockOnHand:44, minStock:80, batch:'AX-2603', expiry:'2026-10', instruction:'Complete course if prescribed.' },
    { name:'Omeprazole', group:'general', form:'Capsule', dose:'20 mg', route:'Oral', frequency:'Once daily', duration:'14 days', quantity:'14 capsules', stockStatus:'Healthy', stockOnHand:260, minStock:60, batch:'OM-2601', expiry:'2027-02', instruction:'Take before meals.' }
  ];

  const searchInput = pane.querySelector('#medSearchInput');
  const resultsBox = pane.querySelector('#medSearchResults');
  const nameInput = pane.querySelector('#medName');
  const formInput = pane.querySelector('#medForm');
  const doseInput = pane.querySelector('#medDose');
  const routeInput = pane.querySelector('#medRoute');
  const frequencyInput = pane.querySelector('#medFrequency');
  const durationInput = pane.querySelector('#medDuration');
  const quantityInput = pane.querySelector('#medQuantity');
  const actionSelect = pane.querySelector('#medAction');
  const instructionInput = pane.querySelector('#medInstruction');
  const preview = pane.querySelector('#medPreview');
  const stockPanel = pane.querySelector('#medStockPanel');
  const addBtn = pane.querySelector('#addMedicationBtn');
  const sendPharmacyBtn = pane.querySelector('#sendPharmacyBtn');
  const visitList = pane.querySelector('#visitMedicationList');
  const protocolList = pane.querySelector('#protocolMedicationSuggestions'); // legacy: suggested list merged into prescribed section
  const protocolSummary = pane.querySelector('#protocolMedicationSummary');
  const protocolCount = pane.querySelector('#protocolMedicationCount');
  let currentCondition = '';
  let currentVitalContext = '';
  let currentStatusContext = '';
  let selectedMedication = null;
  let medSearchReq = 0;
  let currentRegimen = []; // the patient's REAL prescriptions (from fetchPrescriptions), drives the HTN step ladder
  let protocolAdvisory = ''; // safety advisory (e.g. pregnancy: ACE-inhibitor/ARB withheld) shown in the protocol summary

  // Catalog linkage: medicine name -> medication_catalog id, so saved prescriptions
  // link to the formulary (enables stock decrement + dispensing). Loaded once from
  // the backend; missing drugs simply stay free-text (medication_id NULL).
  let catalogByName = {};
  function medicationIdFor(name) {
    const k = String(name || '').toLowerCase();
    return Object.prototype.hasOwnProperty.call(catalogByName, k) ? catalogByName[k] : null;
  }
  (function loadCatalog() {
    if (typeof fetchMedicationCatalog !== 'function') return;
    Promise.resolve(fetchMedicationCatalog()).then(function (rows) {
      (rows || []).forEach(function (r) {
        if (r && r.medication_name && r.id != null) catalogByName[String(r.medication_name).toLowerCase()] = r.id;
      });
    }).catch(function () {});
  })();

  // Live stock from the medication_stock ledger (api/medication-stock.php),
  // keyed by lowercased medicine name. When present it overrides the static demo
  // stock numbers below; missing drugs fall back to the demo values.
  let stockByName = {};
  function upsertStockRow(name, row) {
    const k = String(name || '').toLowerCase();
    if (!k) return;
    stockByName[k] = Object.assign({}, stockByName[k] || {}, row || {});
  }
  function realStock(name) {
    const k = String(name || '').toLowerCase();
    if (!Object.prototype.hasOwnProperty.call(stockByName, k)) return null;
    return stockByName[k];
  }
  function applyStockRows(rows) {
    stockByName = {};
    (rows || []).forEach(function (r) {
      if (!r || !r.medication_name) return;
      const k = String(r.medication_name).toLowerCase();
      const incoming = {
        onHand: Number(r.on_hand || 0),
        min: (r.reorder_level != null) ? Number(r.reorder_level) : null,
        status: r.status || 'unknown',
        source: r.stock_source || null,   // 'medisoft' = pharmacy products.qtty (what sending deducts)
        batch: r.batch_no || null,
        expiry: r.expiry_date || null
      };
      // The catalog can contain duplicate names; keep the entry that actually
      // carries stock/levels so a stocked row never gets shadowed by an empty one.
      const existing = stockByName[k];
      const incomingKnown = incoming.min != null || incoming.onHand > 0;
      if (!existing || incomingKnown) stockByName[k] = incoming;
    });
    if (selectedMedication) { renderStockPanel(selectedMedication); }
  }
  function reloadStock() {
    if (typeof fetchMedicationStock !== 'function') return Promise.resolve();
    return Promise.resolve(fetchMedicationStock()).then(applyStockRows).catch(function () {});
  }
  reloadStock();

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char];
    });
  }

  function findMedication(name) {
    return MEDICATIONS.find(function (med) { return med.name.toLowerCase() === String(name || '').toLowerCase(); });
  }

  function medicationPayload(name, action, reason, opts) {
    const med = findMedication(name) || {};
    opts = opts || {};
    const dose = opts.dose || med.dose || '';
    return {
      id: String(name || '').toLowerCase().replace(/[^a-z0-9]+/g, '-'),
      name: med.name || name,
      dose: dose,
      form: med.form || '',
      route: med.route || '',
      details: [dose, med.form, med.route].filter(Boolean).join(' · ') || 'Protocol item',
      freq: opts.freq || med.frequency || '—',
      action: action || 'Continue',
      duration: opts.duration || med.duration || '30 days',
      quantity: med.quantity || '—',
      stock: med.name ? stockText(med) : 'Stock not verified',
      stockClass: med.name ? stockClass(med.stockStatus) : 'unknown',
      instruction: opts.instruction || med.instruction || '',
      reason: reason || 'Suggested by protocol and current context'
    };
  }

  function medGroupsForCondition(condition) {
    const c = String(condition || '').toLowerCase();
    const groups = [];
    if (c.includes('hypertension') || c.includes('htn') || c.includes('ckd')) groups.push('hypertension');
    if (c.includes('diabetes') || c.includes('t2dm')) groups.push('diabetes');
    if (c.includes('heart failure')) groups.push('heart failure');
    if (c.includes('asthma') || c.includes('copd')) groups.push('asthma');
    if (c.includes('stroke')) groups.push('stroke');
    return groups;
  }

  function relatedMedication(med) {
    return medGroupsForCondition(currentCondition).includes(med.group);
  }


  function stockClass(status) {
    const s = String(status || '').toLowerCase();
    if (s.includes('critical') || s.includes('out')) return 'critical';
    if (s.includes('low')) return 'low';
    return 'healthy';
  }

  // Effective stock class for a medicine: real ledger status when available,
  // else the demo stockStatus label. ('unknown' → no colour).
  function effStockClass(med) {
    const r = realStock(med && med.name);
    if (r) return r.status === 'unknown' ? '' : r.status;
    return stockClass(med && med.stockStatus);
  }

  function stockText(med) {
    if (!med) return 'Stock unknown';
    const r = realStock(med.name);
    if (r) {
      const label = ({ healthy: 'Healthy', low: 'Low', critical: 'Critical', unknown: 'Stock not tracked' })[r.status] || 'Unknown';
      if (r.status === 'unknown') return label;
      return label + ' · ' + Math.round(r.onHand) + ' in stock · Min ' + (r.min != null ? r.min : '—');
    }
    const onHand = med.stockOnHand;
    const status = med.stockStatus || (onHand == null ? 'Unknown' : (onHand <= 0 ? 'Critical' : 'Healthy'));
    return status + ' · ' + (onHand || '—') + ' in stock · Min ' + (med.minStock || '—');
  }

  function renderStockPanel(med) {
    if (!stockPanel) return;
    if (!med) {
      stockPanel.innerHTML = '<div class="med-stock-empty">Select a medicine to see facility stock before prescribing.</div>';
      return;
    }
    const r = realStock(med.name);
    // Prefer real ledger values; fall back to demo constants per drug.
    const hasMedisoftQty = !r && med && med.source === 'medisoft' && med.stockOnHand != null;
    const cls = r ? (r.status === 'unknown' ? '' : r.status) : stockClass(med.stockStatus || (hasMedisoftQty ? (med.stockOnHand <= 0 ? 'Critical' : 'Healthy') : 'Unknown'));
    const onHand = r ? Math.round(r.onHand) : (med.stockOnHand || '—');
    const min = r ? (r.min != null ? r.min : '—') : (med.minStock || '—');
    const batch = r ? (r.batch || '—') : (med.batch || '—');
    const expiry = r ? (r.expiry || '—') : (med.expiry || '—');
    const source = r ? 'Live facility stock' : (hasMedisoftQty ? 'Medisoft products.qtty' : 'Facility stock (sample)');
    const minNum = r ? r.min : med.minStock;
    const onNum = r ? r.onHand : Number(med.stockOnHand || 0);
    const percent = minNum ? Math.min(100, Math.round((Number(onNum || 0) / Number(minNum)) * 100)) : 0;
    const warning = cls === 'critical' ? 'Stock is critical. Confirm availability or choose an alternative before sending to pharmacy.' : cls === 'low' ? 'Low stock. Prescribe carefully and alert pharmacy if this is frequently used.' : (r && r.status === 'unknown') ? 'Stock not tracked for this medicine yet.' : (hasMedisoftQty ? 'Stock comes from Medisoft products.qtty.' : 'Enough stock available for today’s prescription.');
    stockPanel.innerHTML = '<div class="med-stock-card ' + cls + '">' +
      '<div><span class="med-stock-label">' + source + '</span><b>' + escapeHtml(med.name) + '</b><small>' + warning + '</small></div>' +
      '<div class="med-stock-numbers"><strong>' + onHand + '</strong><span>' + (hasMedisoftQty ? 'qtty' : 'On hand') + '</span></div>' +
      '<div class="med-stock-numbers"><strong>' + min + '</strong><span>Minimum</span></div>' +
      '<div class="med-stock-batch"><span>Batch</span><b>' + escapeHtml(batch) + '</b><span>Exp.</span><b>' + escapeHtml(expiry) + '</b></div>' +
      '<div class="med-stock-meter"><span style="width:' + percent + '%"></span></div>' +
    '</div>';
  }


  function durationDays(value) {
    const text = String(value || '').toLowerCase();
    const match = text.match(/(\d+)/);
    if (!match) return null;
    const n = Number(match[1]);
    if (text.includes('week')) return n * 7;
    if (text.includes('month')) return n * 30;
    return n;
  }

  // "1/2" / "3/4" / unicode fractions are one posologie amount, not two numbers.
  function posoAmount(token) {
    const t = String(token || '').trim();
    if (t === '¼') return 0.25;
    if (t === '½') return 0.5;
    if (t === '¾') return 0.75;
    const fr = t.match(/^(\d+)\s*\/\s*(\d+)$/);
    if (fr && Number(fr[2])) return Number(fr[1]) / Number(fr[2]);
    const n = Number(t);
    return Number.isFinite(n) ? n : 1;
  }

  function frequencyPlan(frequency) {
    const f = String(frequency || '').toLowerCase();
    if (!f || f.includes('prn') || f.includes('as needed')) return null;

    // Medisoft-style posologie: qty-per-dose x doses-per-day (e.g. 1x2, 2x3).
    // Halves and quarters count: "1/2x1" is half a tablet once a day, not 2x1,
    // so 30 days dispenses 15 tablets and not 60.
    const poso = f.match(/(\d+\s*\/\s*\d+|[¼½¾]|\d+(?:\.\d+)?)\s*[x×]\s*(\d+(?:\.\d+)?)/);
    if (poso) {
      return { perDose: posoAmount(poso[1]), perDay: Number(poso[2]) };
    }

    // 24 Nov 2026: Medisoft schedule form "1-0-1" (morning-midday-evening[-night]); the day's total counts.
    const sched = f.match(/^\s*(\d+(?:\/\d+)?|[¼½¾])\s*-\s*(\d+(?:\/\d+)?|[¼½¾])\s*-\s*(\d+(?:\/\d+)?|[¼½¾])(?:\s*-\s*(\d+(?:\/\d+)?|[¼½¾]))?/);
    if (sched) {
      const parts = [sched[1], sched[2], sched[3], sched[4]].filter(function (x) { return x != null; }).map(posoAmount);
      const total = parts.reduce(function (a, b) { return a + b; }, 0);
      if (total > 0) return { perDose: total, perDay: 1 };
    }

    // Hourly forms (q8h / every 8 hours).
    const qh = f.match(/q\s*(\d+)\s*h|every\s*(\d+)\s*(?:h|hour)/);
    if (qh) {
      const n = Number(qh[1] || qh[2]);
      if (n > 0) return { perDose: 1, perDay: 24 / n };
    }

    // Clinical shorthand.
    if (/(\bbid\b|twice|two|2x|2×)/.test(f)) return { perDose: 1, perDay: 2 };
    if (/(\btid\b|three|3x|3×)/.test(f)) return { perDose: 1, perDay: 3 };
    if (/(\bqid\b|four|4x|4×)/.test(f)) return { perDose: 1, perDay: 4 };
    if (f.includes('every 8')) return { perDose: 1, perDay: 3 };
    if (f.includes('every 12')) return { perDose: 1, perDay: 2 };
    if (f.includes('every 6')) return { perDose: 1, perDay: 4 };
    if (f.includes('once') || f.includes('daily') || f.includes('at night') || f.includes('morning')) return { perDose: 1, perDay: 1 };

    return null;
  }

  function unitForForm(form) {
    const f = String(form || '').toLowerCase();
    if (f.includes('capsule')) return 'capsules';
    if (f.includes('inhaler')) return 'inhaler';
    if (f.includes('injection')) return 'doses';
    if (f.includes('syrup')) return 'bottle';
    return 'tablets';
  }

  function calculateQuantity() {
    if (!quantityInput) return;
    const form = formInput?.value || '';
    const unit = unitForForm(form);
    if (unit === 'inhaler') {
      quantityInput.value = '1 inhaler';
      return;
    }
    if (unit === 'bottle') {
      quantityInput.value = '1 bottle';
      return;
    }
    const days = durationDays(durationInput?.value);
    // The posologie is the authoritative "how many, how often" once the nurse
    // has set it (2x2 = 2 tablets twice a day); frequency is the fallback.
    const plan = frequencyPlan(instructionInput?.value) || frequencyPlan(frequencyInput?.value);
    if (days && plan && plan.perDose && plan.perDay) {
      const qty = Math.ceil(days * plan.perDose * plan.perDay);
      quantityInput.value = qty + ' ' + unit;
    }
  }

  function updatePreview() {
    if (!preview) return;
    const name = String(nameInput?.value || '').trim();
    if (!name) {
      preview.classList.add('empty');
      preview.textContent = 'Select or type a medicine to preview the prescription line.';
      return;
    }
    preview.classList.remove('empty');
    preview.textContent = (actionSelect?.value || 'Start new') + ': ' + name + ' · ' + (doseInput?.value || 'dose not set') + ' · ' + (formInput?.value || 'form not set') + ' · ' + (routeInput?.value || 'route not set') + ' · ' + (frequencyInput?.value || 'frequency not set') + ' · Posologie: ' + (instructionInput?.value ? instructionInput.value + ((explainPosologie(instructionInput.value) || {}).text ? ' (' + explainPosologie(instructionInput.value).text + ')' : '') : 'not set') + ' · ' + (durationInput?.value || 'duration not set') + ' · Qty: ' + (quantityInput?.value || 'quantity not set');
  }

  function selectMedication(med) {
    selectedMedication = med;
    if (med && med.source === 'medisoft') {
      upsertStockRow(med.name, {
        onHand: med.stockOnHand != null ? Number(med.stockOnHand) : null,
        min: med.minStock != null ? Number(med.minStock) : null,
        status: med.stockStatus || 'healthy',
        batch: med.batch || null,
        expiry: med.expiry || null
      });
    }
    if (nameInput) nameInput.value = med.name;
    if (formInput) formInput.value = med.form;
    if (doseInput) doseInput.value = med.dose;
    if (routeInput) routeInput.value = med.route;
    if (frequencyInput) frequencyInput.value = med.frequency;
    if (durationInput) durationInput.value = med.duration;
    // Quantity follows Medisoft-style logic: qtty derived from posology/frequency
    // and duration, rather than a static catalog label.
    if (quantityInput) quantityInput.value = '';
    calculateQuantity();
    // Seed the posologie from the catalogue frequency instead of blanking it;
    // it stays editable and any manual edit wins from that point on.
    if (instructionInput) {
      instructionInput.dataset.userSet = '';
      instructionInput.value = posologieSuggestion(med.frequency);
    }
    if (typeof syncPosologieChips === 'function') syncPosologieChips();
    if (resultsBox) resultsBox.classList.remove('open');
    if (searchInput) searchInput.value = med.name;
    renderStockPanel(med);
    updatePreview();
  }

  function mapProductToMedication(prod) {
    const n = String(prod && prod.name ? prod.name : '').trim();
    if (!n) return null;
    const demo = findMedication(n) || {};
    const onHand = (prod && prod.on_hand != null) ? Number(prod.on_hand) : null;
    return {
      name: n,
      group: demo.group || 'general',
      form: demo.form || '',
      dose: demo.dose || '',
      route: demo.route || '',
      frequency: demo.frequency || '',
      duration: demo.duration || '30 days',
      quantity: demo.quantity || '',
      stockStatus: onHand == null ? 'Unknown' : (onHand <= 0 ? 'Critical' : 'Healthy'),
      stockOnHand: onHand,
      minStock: demo.minStock || null,
      batch: demo.batch || null,
      expiry: demo.expiry || null,
      instruction: demo.instruction || '',
      unit_price: (prod && prod.unit_price != null) ? Number(prod.unit_price) : null,
      source: 'medisoft'
    };
  }

  function uniqueByName(rows) {
    const seen = Object.create(null);
    return (rows || []).filter(function (r) {
      const k = String(r && r.name ? r.name : '').toLowerCase();
      if (!k || seen[k]) return false;
      seen[k] = true;
      return true;
    });
  }

  async function renderSearchResults(query) {
    if (!resultsBox) return;
    const q = String(query || '').toLowerCase().trim();
    let list = MEDICATIONS.filter(function (med) {
      return !q || med.name.toLowerCase().includes(q) || med.group.toLowerCase().includes(q) || med.form.toLowerCase().includes(q);
    });

    if (q.length >= 2 && typeof searchMedisoftProducts === 'function') {
      const reqId = ++medSearchReq;
      resultsBox.innerHTML = '<div class="med-search-item"><div><b>Searching full products catalog...</b><span>Checking all items from Medisoft products table.</span></div></div>';
      resultsBox.classList.add('open');
      try {
        const rows = await Promise.resolve(searchMedisoftProducts(q));
        if (reqId !== medSearchReq) return;
        const mapped = (rows || []).map(mapProductToMedication).filter(Boolean);
        list = uniqueByName(mapped.concat(list));
      } catch (e) {
        // Keep local fallback list when live catalogue is unavailable.
      }
    }

    list = list.sort(function (a, b) {
      return Number(relatedMedication(b)) - Number(relatedMedication(a)) || a.name.localeCompare(b.name);
    }).slice(0, q.length >= 2 ? 30 : 10);

    if (!list.length) {
      resultsBox.innerHTML = '<div class="med-search-item"><div><b>No match found</b><span>You can still type the medicine manually and fill the details.</span></div></div>';
      resultsBox.classList.add('open');
      return;
    }

    resultsBox.innerHTML = list.map(function (med, idx) {
      const related = relatedMedication(med);
      const r = realStock(med.name);
      const lineCls = r ? (r.status === 'unknown' ? '' : r.status) : stockClass(med.stockStatus);
      const tagLabel = related
        ? 'Related'
        : (med.source === 'medisoft'
          ? 'Catalog'
          : (r ? ({ healthy: 'Healthy', low: 'Low', critical: 'Critical', unknown: '—' })[r.status] : med.stockStatus));
      const tagCls = related ? 'related' : lineCls;
      const detail = [med.dose, med.form, med.route, med.frequency].filter(Boolean).join(' · ') || 'Medisoft product';
      const price = (med.unit_price != null && Number.isFinite(med.unit_price)) ? (' · Price: ' + med.unit_price) : '';
      return '<div class="med-search-item" data-med-index="' + idx + '"><div><b>' + med.name + '</b><span>' + detail + price + '</span><small class="med-stock-line ' + lineCls + '">' + stockText(med) + '</small></div><span class="med-search-tag ' + tagCls + '">' + tagLabel + '</span></div>';
    }).join('');

    resultsBox.querySelectorAll('.med-search-item[data-med-index]').forEach(function (item) {
      item.addEventListener('click', function () {
        selectMedication(list[Number(item.getAttribute('data-med-index'))]);
      });
    });
    resultsBox.classList.add('open');
  }

  function clearMedicationForm() {
    selectedMedication = null;
    [searchInput, nameInput, formInput, doseInput, routeInput, frequencyInput, durationInput, quantityInput, instructionInput].forEach(function (el) { if (el) el.value = ''; });
    if (instructionInput) { instructionInput.dataset.userSet = ''; instructionInput.dataset.touched = ''; }
    if (typeof syncPosologieChips === 'function') syncPosologieChips();
    if (actionSelect) actionSelect.value = 'Start new';
    renderStockPanel(null);
    updatePreview();
  }

  function addMedicationToVisit() {
    if (!visitList) return;
    const name = String(nameInput?.value || '').trim();
    if (!name) return;
    // Dedupe: same medicine + same action already in today's plan -> don't double-add.
    const action = actionSelect?.value || 'Start new';
    const dupKey = '[data-med-name="' + name.toLowerCase() + '"][data-med-action="' + action.toLowerCase() + '"]';
    if (visitList.querySelector(dupKey)) {
      if (preview) { preview.classList.remove('empty'); preview.textContent = name + ' (' + action + ') is already in today’s plan.'; }
      clearMedicationForm();
      return;
    }
    const medStock = selectedMedication ? stockText(selectedMedication) : 'Manual medicine · stock not verified';
    const stockCls = selectedMedication ? stockClass(selectedMedication.stockStatus) : 'unknown';
    const empty = visitList.querySelector('.empty-state-small');
    if (empty) empty.remove();
    const row = document.createElement('div');
    row.className = 'med-row prescribed-med-row';
    // Structured data so the close payload / pharmacy save read exact values
    // instead of re-parsing display text, and so the prescription links to the catalog.
    row.dataset.medName = name.toLowerCase();
    row.dataset.medAction = action.toLowerCase();
    row.dataset.medId = medicationIdFor(name) || '';
    row.dataset.drugName = name;
    row.dataset.dose = doseInput?.value || '';
    row.dataset.form = formInput?.value || '';
    row.dataset.route = routeInput?.value || '';
    row.dataset.freq = frequencyInput?.value || '';
    row.dataset.duration = durationInput?.value || '';
    row.dataset.qty = quantityInput?.value || '';
    row.dataset.posologie = instructionInput?.value || '';
    row.dataset.action = action;
    row.innerHTML = '<div class="med-main"><b>' + name + '</b><span>' + (doseInput?.value || '—') + ' · ' + (formInput?.value || '—') + ' · ' + (routeInput?.value || '—') + '</span></div>' +
      // Posologie is the one field on this row the nurse edits and the pharmacy
      // needs, so it gets its own column. Frequency / action / duration /
      // quantity are read-only facts: as five equal micro-cells they competed
      // with the medicine name; as one muted line they read in a glance.
      '<div class="rx-posologie">' + posologieSelectHTML(instructionInput?.value, posologieSuggestion(frequencyInput?.value)) + '</div>' +
      '<div class="rx-facts">' + [
        (frequencyInput?.value || ''), (durationInput?.value || ''),
        qtyLabel(quantityInput?.value), notableAction(actionSelect?.value || 'Start new'),
        stockChip(medStock)
      ].filter(Boolean).map(escapeHtml).join(' \u00b7 ') + '</div>' +
      '<div class="prescribed-med-status"><span class="dispense-status not-sent" data-dispense-status="not-sent">Not sent</span></div>' +
      '<button type="button" class="rm-btn" aria-label="Remove medication">×</button>';
    ensurePosologieOptions();
    const posInput = row.querySelector('.med-posologie-input');
    if (posInput) {
      const syncPosState = function () {
        const filled = String(posInput.value || '').trim().length > 0;
        posInput.style.borderColor = filled ? '#cbd5e1' : '#ef4444';
        posInput.style.background = filled ? '#fff' : '#fff1f2';
      };
      posInput.addEventListener('input', syncPosState);
      posInput.addEventListener('change', syncPosState);
      syncPosState();
    }
    row.querySelector('.rm-btn').addEventListener('click', function () {
      if (row.dataset.rxId && typeof voidPrescription === 'function') { try { voidPrescription(row.dataset.rxId, 'removed during visit'); } catch (e) {} }
      row.remove();
      if (!visitList.children.length) visitList.innerHTML = '<div class="empty-state-small">No medication changes added during this visit yet.</div>';
    });
    visitList.appendChild(row);
    if (window.refreshConsumableSuggestion) window.refreshConsumableSuggestion();
    clearMedicationForm();
  }

  /* ---------- posologie: suggest, and offer the usual choices ----------
     Posologie is required before a prescription can go to the pharmacy, but it
     used to be an empty free-text box the nurse had to fill from scratch on
     every line. It is now (a) pre-filled from the frequency already chosen
     (Once daily -> 1x1), (b) backed by one-tap chips for the usual patterns,
     and (c) backed by a dropdown on every prescribed row - while staying free
     text so anything unusual can still be typed. */
  var POSOLOGIE_PRESETS = [
    ['1x1', '1 once a day'],
    ['1x2', '1 twice a day'],
    ['1x3', '1 three times a day'],
    ['2x1', '2 once a day'],
    ['2x2', '2 twice a day'],
    ['2x3', '2 three times a day'],
    ['1x4', '1 four times a day'],
    ['1/2x1', 'Half once a day'],
    ['1/2x2', 'Half twice a day'],
    ['1x1 nocte', '1 at night'],
    ['5ml x2', '5 ml twice a day']
  ];
  // Chips are the fast path: the patterns that cover almost every NCD script.
  var POSOLOGIE_CHIPS = ['1x1', '1x2', '1x3', '1x4', '2x1', '2x2', '1/2x1', '1/2x2', '1x1 nocte'];
  // 24 Nov 2026: the short line under each chip (what the code means at a glance).
  var POSOLOGIE_CHIP_HINT = { '1x1': 'once a day', '1x2': '2× a day', '1x3': '3× a day', '1x4': '4× a day',
    '2x1': '2, once a day', '2x2': '2, 2× a day', '1/2x1': 'half, once', '1/2x2': 'half, 2× a day', '1x1 nocte': 'at night' };
  var FREQ_FOR_COUNT = { 1: 'Once daily', 2: 'Twice daily', 3: 'Three times daily', 4: 'Four times daily' };
  var FREQUENCY_PRESETS = [
    'Once daily', 'Twice daily', 'Three times daily', 'Four times daily',
    'Every 6 hours', 'Every 8 hours', 'Every 12 hours',
    'At night', 'In the morning', 'Weekly', 'As needed'
  ];

  function timesPerDayFromFreq(freq) {
    var f = String(freq || '').toLowerCase();
    if (/twice|2\s*x|\bbd\b|\bbid\b|every\s*12/.test(f)) return 2;
    if (/three|thrice|3\s*x|\btds\b|\btid\b|every\s*8/.test(f)) return 3;
    if (/four|4\s*x|\bqds\b|\bqid\b|every\s*6/.test(f)) return 4;
    if (/once|1\s*x|\bod\b|daily|day|night|nocte|morning|evening/.test(f)) return 1;
    return null;
  }
  function posologieSuggestion(freq) {
    var n = timesPerDayFromFreq(freq);
    return n ? ('1x' + n) : '';
  }
  /* Posologie as a picker, not a free-text box.
     Free text let "1-1" through (seen in a real plan) - which no parser reads
     as a posology, so the pharmacy gets nonsense and the quantity maths falls
     back to the frequency. The presets are the whole vocabulary in practice;
     anything already saved that is not in the list is kept as its own option so
     an existing prescription is never rewritten by the UI. */
  function posologieSelectHTML(current, suggested) {
    var value = String(current || suggested || '').trim();
    var opts = POSOLOGIE_PRESETS.map(function (o) { return o[0]; });
    if (value && opts.indexOf(value) === -1) { opts.unshift(value); }
    var html = '<select class="med-posologie-input" title="How the medicine is taken">';
    html += '<option value=""' + (value ? '' : ' selected') + '>\u2014</option>';
    opts.forEach(function (o) {
      var label = (POSOLOGIE_PRESETS.filter(function (x) { return x[0] === o; })[0] || [o, o])[1];
      // 24 Nov 2026: the option reads "1x2 — 1 twice a day", not the bare code
      html += '<option value="' + escapeHtml(o) + '"' + (o === value ? ' selected' : '')
            + ' title="' + escapeHtml(label) + '">' + escapeHtml(o === label ? o : o + ' \u2014 ' + label) + '</option>';
    });
    return html + '</select>';
  }

  // "Healthy \u00b7 420 in stock \u00b7 Min 80" is a column's worth of text. On the
  // facts line the useful part is the level and the number.
  function stockChip(txt) {
    var t = String(txt || '').trim();
    if (!t || t === '\u2014' || /unknown|not tracked/i.test(t)) { return ''; }
    var level = (t.match(/^(healthy|low|critical)/i) || [])[1];
    var onHand = (t.match(/(\d[\d,.]*)\s*in stock/i) || [])[1];
    if (level && onHand) { return level.charAt(0).toUpperCase() + level.slice(1).toLowerCase() + ' ' + onHand; }
    return t.length > 22 ? t.slice(0, 22) + '\u2026' : t;
  }

  function ensurePosologieOptions() {
    var dl = document.getElementById('posologieOptions');
    if (dl) return dl;
    dl = document.createElement('datalist');
    dl.id = 'posologieOptions';
    dl.innerHTML = POSOLOGIE_PRESETS.map(function (o) {
      return '<option value="' + o[0] + '">' + o[1] + '</option>';
    }).join('');
    document.body.appendChild(dl);
    return dl;
  }
  function ensureFrequencyOptions() {
    var dl = document.getElementById('medFrequencyOptions');
    if (dl) return dl;
    dl = document.createElement('datalist');
    dl.id = 'medFrequencyOptions';
    dl.innerHTML = FREQUENCY_PRESETS.map(function (f) {
      return '<option value="' + f + '"></option>';
    }).join('');
    document.body.appendChild(dl);
    return dl;
  }

  /* One-tap posologie chips under the entry field, plus keeping the field in
     step with the frequency until the nurse types something of their own. */
  function wirePosologieAssist() {
    ensurePosologieOptions();
    ensureFrequencyOptions();
    if (!instructionInput) return;
    instructionInput.setAttribute('list', 'posologieOptions');
    // 24 Nov 2026: no browser autofill here - it offered values typed in other boxes (a BMI "28.7" appeared as the
    // posologie). The posologie suggestions above (datalist) still show.
    instructionInput.setAttribute('autocomplete', 'off');
    if (frequencyInput) frequencyInput.setAttribute('list', 'medFrequencyOptions');

    var host = pane.querySelector('#medPosologieChips');
    if (!host) {
      // Works even against an index.html that has not been updated yet.
      host = document.createElement('div');
      host.id = 'medPosologieChips';
      host.className = 'posologie-chips';
      (instructionInput.parentNode || pane).appendChild(host);
    }
    if (!host.dataset.built) {
      ensurePosologieStyles();
      host.innerHTML = POSOLOGIE_CHIPS.map(function (v) {
        var label = (POSOLOGIE_PRESETS.filter(function (o) { return o[0] === v; })[0] || [v, v])[1];
        return '<button type="button" class="pos-chip" data-pos="' + v + '" title="' + label + '"><b>' + v + '</b>'
             + (POSOLOGIE_CHIP_HINT[v] ? '<small>' + POSOLOGIE_CHIP_HINT[v] + '</small>' : '') + '</button>';
      }).join('');
      host.dataset.built = '1';
      host.addEventListener('click', function (ev) {
        var btn = ev.target.closest('.pos-chip');
        if (!btn) return;
        ev.preventDefault();
        instructionInput.value = btn.dataset.pos;
        instructionInput.dataset.userSet = '1';
        syncPosologieChips();
        calculateQuantity();
        updatePreview();
      });
    }

    instructionInput.addEventListener('input', function () {
      instructionInput.dataset.userSet = String(instructionInput.value || '').trim() ? '1' : '';
      instructionInput.dataset.touched = '1';
      syncPosologieChips();
    });
    instructionInput.addEventListener('blur', function () {
      instructionInput.dataset.touched = '1';
      syncPosologieChips();
    });
    var applyFreqSuggestion = function () {
      if (instructionInput.dataset.userSet === '1') return;
      var sug = posologieSuggestion(frequencyInput?.value);
      if (sug && instructionInput.value !== sug) {
        instructionInput.value = sug;
        syncPosologieChips();
        updatePreview();
      }
    };
    if (frequencyInput) {
      frequencyInput.addEventListener('input', applyFreqSuggestion);
      frequencyInput.addEventListener('change', applyFreqSuggestion);
    }
    // 24 Nov 2026: the plain-language line follows every field it depends on.
    [frequencyInput, durationInput, formInput].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', renderPosologieExplain);
      el.addEventListener('change', renderPosologieExplain);
    });
    var hint = instructionInput.parentNode ? instructionInput.parentNode.querySelector('.field-hint') : null;
    if (hint) hint.innerHTML = 'Write it as <b>amount × times a day</b>: 1x2 = 1 twice a day, 1/2x1 = half once a day, 5ml x3, or 1-0-1 (morning-midday-evening). Tap a choice or type your own.';
    syncPosologieChips();
  }

  /* ---------- 24 Nov 2026: posologie in plain words ----------
     "1x3" is clear to the nurse who typed it, not always to the next reader, and nothing showed when the posologie and
     the frequency disagreed (Once daily + 1x3 billed 90 tablets for 30 days). The line under the field now says what
     the posologie means for THIS medicine (form, duration, total), warns when it contradicts the frequency (one tap
     to align it) and when it cannot be read. What is saved does not change (still "1x3"). */
  function parsePosologie(value) {
    var v = String(value || '').trim().toLowerCase().replace(/,/g, '.');
    if (!v) return null;
    var m = v.match(/^(\d+(?:\.\d+)?|\d+\s*\/\s*\d+|[¼½¾])\s*(ml)?\s*[x×*]\s*(\d+)\s*(nocte|night|at night|morning|mane)?\s*$/);
    if (m) {
      return { perDose: posoAmount(m[1].replace(/\s+/g, '')), perDay: Number(m[3]), ml: !!m[2],
               when: m[4] ? (/morning|mane/.test(m[4]) ? 'morning' : 'night') : null };
    }
    m = v.match(/^(\d+(?:\/\d+)?|[¼½¾])\s*-\s*(\d+(?:\/\d+)?|[¼½¾])\s*-\s*(\d+(?:\/\d+)?|[¼½¾])(?:\s*-\s*(\d+(?:\/\d+)?|[¼½¾]))?$/);
    if (m) {
      var names = ['morning', 'midday', 'evening', 'night'], slots = [];
      [m[1], m[2], m[3], m[4]].forEach(function (x, i) { if (x != null && posoAmount(x) > 0) slots.push({ when: names[i], n: posoAmount(x) }); });
      if (!slots.length) return null;
      return { schedule: slots, perDay: slots.length, perDose: null, ml: false,
               total: slots.reduce(function (a, b) { return a + b.n; }, 0) };
    }
    return null;
  }
  function amountWords(n, one, many) {
    var frac = { 0.25: 'a quarter', 0.5: 'half', 0.75: 'three quarters' }[n];
    if (frac) return frac + ' ' + (n === 0.5 ? 'a ' + one : one);
    var whole = Math.floor(n), rest = n - whole;
    var txt = rest === 0.5 ? whole + '\u00bd' : (Number.isInteger(n) ? String(n) : String(Math.round(n * 100) / 100));
    return txt + ' ' + (n > 1 ? many : one);
  }
  function timesWords(k) { return k === 1 ? 'once a day' : k === 2 ? 'twice a day' : k + ' times a day'; }
  function explainPosologie(value) {
    var p = parsePosologie(value);
    if (!p) return null;
    var unit = unitForForm(formInput?.value || '');
    var one = { tablets: 'tablet', capsules: 'capsule', doses: 'dose', bottle: 'dose', inhaler: 'puff' }[unit] || 'tablet';
    var many = { tablets: 'tablets', capsules: 'capsules', doses: 'doses', bottle: 'doses', inhaler: 'puffs' }[unit] || 'tablets';
    if (p.ml) { one = 'ml'; many = 'ml'; }
    var text;
    if (p.schedule) {
      var AT = { morning: 'in the morning', midday: 'at midday', evening: 'in the evening', night: 'at night' };
      text = p.schedule.map(function (s) { return amountWords(s.n, one, many) + ' ' + AT[s.when]; }).join(', ');
    } else {
      var dose = p.ml ? (p.perDose + ' ml') : amountWords(p.perDose, one, many);
      var when = p.when === 'night' ? 'at night' : p.when === 'morning' ? 'in the morning'
        : p.perDay === 2 ? 'twice a day (morning and evening)'
        : p.perDay === 3 ? '3 times a day (morning, midday and evening)'
        : p.perDay === 4 ? '4 times a day (about every 6 hours)'
        : timesWords(p.perDay);
      text = dose + ', ' + when;
    }
    var perDay = p.schedule ? p.total : p.perDose * p.perDay;
    var days = durationDays(durationInput?.value);
    var total = '';
    if (days && perDay > 0 && (p.ml || unit === 'tablets' || unit === 'capsules' || unit === 'doses')) {
      var t = Math.ceil(days * perDay);
      total = ' \u00b7 for ' + days + ' day' + (days === 1 ? '' : 's') + ' = ' + t + ' ' + (t === 1 ? one : many);
    }
    return { p: p, text: text, total: total };
  }
  function renderPosologieExplain() {
    if (!instructionInput) return;
    var box = pane.querySelector('#medPosologieExplain');
    if (!box) {
      ensurePosologieStyles();
      box = document.createElement('div');
      box.id = 'medPosologieExplain';
      box.className = 'pos-explain';
      box.setAttribute('aria-live', 'polite');
      var chips = pane.querySelector('#medPosologieChips');
      (chips && chips.parentNode ? chips.parentNode : instructionInput.parentNode).insertBefore(box, chips ? chips.nextSibling : null);
    }
    var v = String(instructionInput.value || '').trim();
    if (!v) { box.className = 'pos-explain'; box.innerHTML = ''; return; }
    var ex = explainPosologie(v);
    if (!ex) {
      box.className = 'pos-explain is-warn';
      box.innerHTML = '<b>Not a posologie the pharmacy can read.</b> Write amount \u00d7 times a day, e.g. <code>1x2</code>, <code>1/2x1</code>, <code>5ml x3</code> or <code>1-0-1</code>.';
      return;
    }
    var html = '<span class="pos-ex-code">' + escapeHtml(v) + '</span> \u2192 <b>' + escapeHtml(ex.text) + '</b>' + escapeHtml(ex.total);
    var fN = timesPerDayFromFreq(frequencyInput?.value);
    var pN = ex.p.perDay;
    var cls = 'pos-explain is-ok';
    if (fN && pN && fN !== pN) {
      var target = (ex.p.when === 'night' && pN === 1) ? 'At night' : (FREQ_FOR_COUNT[pN] || null);
      cls = 'pos-explain is-warn';
      html += '<div class="pos-ex-conflict">Frequency says <b>' + escapeHtml(frequencyInput.value) + '</b> but this posologie is <b>' + timesWords(pN) + '</b>. The quantity follows the posologie.'
            + (target ? ' <button type="button" class="pos-ex-fix" data-freq="' + escapeHtml(target) + '">Set frequency to ' + escapeHtml(target) + '</button>' : '') + '</div>';
    }
    box.className = cls;
    box.innerHTML = html;
    var fix = box.querySelector('.pos-ex-fix');
    if (fix) fix.addEventListener('click', function () {
      frequencyInput.value = fix.dataset.freq;
      frequencyInput.dispatchEvent(new Event('input', { bubbles: true }));
      frequencyInput.dispatchEvent(new Event('change', { bubbles: true }));
      calculateQuantity();
      updatePreview();
      renderPosologieExplain();
    });
  }
  function ensurePosologieStyles() {
    if (document.getElementById('posologieAssistStyles')) return;
    var st = document.createElement('style');
    st.id = 'posologieAssistStyles';
    st.textContent =
      '.posologie-chips .pos-chip{display:inline-flex;flex-direction:column;align-items:center;line-height:1.1;padding:4px 10px;min-width:52px}' +
      '.posologie-chips .pos-chip small{font-size:9.5px;font-weight:500;opacity:.75;margin-top:1px;white-space:nowrap}' +
      '.pos-explain{margin-top:6px;font-size:12px;line-height:1.45;border-radius:8px;padding:0}' +
      '.pos-explain.is-ok,.pos-explain.is-warn{padding:7px 10px;border:1px solid}' +
      '.pos-explain.is-ok{background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a}' +
      '.pos-explain.is-warn{background:#fffbeb;border-color:#fcd34d;color:#78350f}' +
      '.pos-explain .pos-ex-code{font-family:ui-monospace,Consolas,monospace;font-weight:700}' +
      '.pos-explain code{background:rgba(0,0,0,.06);padding:0 4px;border-radius:4px}' +
      '.pos-explain .pos-ex-conflict{margin-top:4px}' +
      '.pos-explain .pos-ex-fix{margin-left:6px;border:1px solid #d97706;background:#fff;color:#92400e;border-radius:6px;padding:1px 8px;font-size:11.5px;font-weight:600;cursor:pointer}';
    document.head.appendChild(st);
  }
  function syncPosologieChips() {
    var host = pane.querySelector('#medPosologieChips');
    if (!host || !instructionInput) return;
    var v = String(instructionInput.value || '').trim().toLowerCase();
    host.querySelectorAll('.pos-chip').forEach(function (b) {
      b.classList.toggle('active', b.dataset.pos.toLowerCase() === v);
    });
    // Required for the pharmacy push - but red on a pristine, untouched form
    // reads as "you did something wrong" before the nurse has typed anything.
    // Only flag it once the field has actually been used.
    instructionInput.classList.toggle('is-missing', !v && instructionInput.dataset.touched === '1');
    renderPosologieExplain();
  }

  // How many medicines are really in today's plan (the protocol prompt is not one).
  var lastSuggestionCount = 0;
  // 30.00 -> 30, 1.00 -> 1, 2.50 -> 2.5. Quantities come back from the database
  // as decimals and were being printed raw.
  function tidyNumber(v) {
    var t = String(v == null ? '' : v).trim();
    if (!/^\d+(?:\.\d+)?$/.test(t)) { return t; }
    var n = Number(t);
    return Number.isFinite(n) ? String(n) : t;
  }
  // "30 days · 30 · Continue" leaves the reader to guess what 30 is. A quantity
  // that carries its own unit ("30 tablets") is left alone; a bare number is
  // labelled.
  // "Continue" is the default and appears on nearly every row, so it pushed the
  // facts line onto two lines while telling the reader nothing. Anything else -
  // Start new, Modify, Stop, Replace - is exactly what needs to stand out.
  function notableAction(a) {
    var t = String(a || '').trim();
    return /^continue$/i.test(t) ? '' : t;
  }

  function qtyLabel(v) {
    var t = tidyNumber(v);
    if (!t) { return ''; }
    return /^\d+(?:\.\d+)?$/.test(t) ? ('Qty ' + t) : t;
  }

  function refreshPlanHeader() {
    var planned = visitList ? visitList.querySelectorAll('.prescribed-med-row').length : 0;
    // The badge and the subtitle used to describe the same thing at the same
    // moment - "1 protocol-based" sitting beside "Protocol-based draft · review
    // before sending". Once something is really prescribed, the number that
    // matters is how many medicines are going to the pharmacy.
    if (protocolCount) {
      protocolCount.textContent = planned
        ? (planned + (planned === 1 ? ' medicine' : ' medicines'))
        : (lastSuggestionCount ? lastSuggestionCount + ' suggested' : 'Manual');
      protocolCount.classList.toggle('is-planned', !!planned);
    }
    if (protocolSummary) {
      protocolSummary.textContent = protocolAdvisory
        ? protocolAdvisory
        : (planned
          ? 'Review, then send to pharmacy'
          : (lastSuggestionCount
            ? 'Protocol suggestion below — nothing prescribed yet'
            : 'Nothing prescribed yet — add a medicine'));
      protocolSummary.classList.toggle('is-advisory', !!protocolAdvisory);
    }
  }

  function ensureVisitMedicationPlaceholder() {
    if (!visitList) return;
    // The protocol prompt is not a prescription, so an otherwise empty plan must
    // still say so rather than looking populated - but it must not say it TWICE.
    // "No medication changes added yet" stacked directly above "Protocol
    // suggests: Amlodipine [+ Add]" is two messages for one empty state, and the
    // prompt is the one that tells the nurse what to do next.
    var realRows = visitList.querySelectorAll('.prescribed-med-row').length;
    var hasPrompt = !!visitList.querySelector('.protocol-suggestion-prompt');
    var existingEmpty = visitList.querySelector('.empty-state-small');
    if (!realRows && !hasPrompt && !existingEmpty) {
      var empty = document.createElement('div');
      empty.className = 'empty-state-small';
      empty.textContent = 'Nothing prescribed yet this visit — search for a medicine, or add one the patient is already on.';
      visitList.insertBefore(empty, visitList.firstChild);
    } else if ((realRows || hasPrompt) && existingEmpty) {
      existingEmpty.remove();
    }
    refreshPlanHeader();
  }

  function addMedicationRowToTodayPlan(medData) {
    if (!visitList || !medData || !medData.name || medData.name === 'No active prescription found') return null;
    const rowKey = medData.protocolId ? '[data-protocol-id="' + medData.protocolId + '"]' : '[data-med-name="' + String(medData.name).toLowerCase() + '"][data-med-action="' + String(medData.action || 'Continue').toLowerCase() + '"]';
    const existing = visitList.querySelector(rowKey);
    if (existing) return existing;
    const empty = visitList.querySelector('.empty-state-small');
    if (empty) empty.remove();
    const row = document.createElement('div');
    row.className = 'med-row prescribed-med-row today-plan-row' + (medData.protocolId ? ' protocol-draft-row' : '');
    row.setAttribute('data-med-name', String(medData.name).toLowerCase());
    row.setAttribute('data-med-action', String(medData.action || 'Continue').toLowerCase());
    if (medData.protocolId) row.setAttribute('data-protocol-id', medData.protocolId);
    // Structured data for the close payload / pharmacy save (parse details "dose · form · route").
    var dparts = String(medData.details || '').split('·').map(function (s) { return s.trim(); });
    row.dataset.medId = (medData.medId != null ? medData.medId : medicationIdFor(medData.name)) || '';
    row.dataset.drugName = medData.name || '';
    row.dataset.dose = medData.dose || dparts[0] || '';
    row.dataset.form = medData.form || dparts[1] || '';
    row.dataset.route = medData.route || dparts[2] || '';
    row.dataset.freq = medData.freq || '';
    row.dataset.duration = medData.duration || '';
    row.dataset.qty = medData.quantity || '';
    row.dataset.posologie = medData.posologie || '';
    row.dataset.action = medData.action || 'Continue';
    row.innerHTML = '<div class="med-main"><b>' + escapeHtml(medData.name) + '</b><span>' + escapeHtml(medData.details || '—') + '</span>' + (medData.protocolId ? '<small class="med-source-badge">Protocol</small>' : '') + '</div>' +
      '<div class="rx-posologie">' + posologieSelectHTML(medData.posologie, posologieSuggestion(medData.freq)) + '</div>' +
      '<div class="rx-facts">' + [
        (medData.freq || ''), (medData.duration || ''),
        qtyLabel(medData.quantity), notableAction(medData.action || 'Continue'),
        stockChip(medData.stock)
      ].filter(Boolean).map(escapeHtml).join(' \u00b7 ') + '</div>' +
      '<div class="prescribed-med-status"><span class="dispense-status not-sent" data-dispense-status="not-sent">Draft</span></div>' +
      '<button type="button" class="rm-btn" aria-label="Remove medication from today plan">×</button>';
    ensurePosologieOptions();
    const posInput = row.querySelector('.med-posologie-input');
    if (posInput) {
      const syncPosState = function () {
        const filled = String(posInput.value || '').trim().length > 0;
        posInput.style.borderColor = filled ? '#cbd5e1' : '#ef4444';
        posInput.style.background = filled ? '#fff' : '#fff1f2';
      };
      posInput.addEventListener('input', syncPosState);
      posInput.addEventListener('change', syncPosState);
      syncPosState();
    }
    row.querySelector('.rm-btn').addEventListener('click', function () {
      if (row.dataset.rxId && typeof voidPrescription === 'function') { try { voidPrescription(row.dataset.rxId, 'removed during visit'); } catch (e) {} }
      const protocolId = row.getAttribute('data-protocol-id');
      row.remove();
      if (protocolId && protocolList) {
        const cb = protocolList.querySelector('[data-protocol-toggle="' + protocolId + '"]');
        const card = protocolList.querySelector('[data-protocol-card="' + protocolId + '"]');
        if (cb) cb.checked = false;
        if (card) card.classList.remove('selected');
      }
      ensureVisitMedicationPlaceholder();
    });
    visitList.appendChild(row);
    if (window.refreshConsumableSuggestion) window.refreshConsumableSuggestion();
    return row;
  }



  function contextIsRaisedOrUncontrolled() {
    const c = (currentCondition + ' ' + currentVitalContext + ' ' + currentStatusContext).toLowerCase();
    return c.includes('raised') || c.includes('uncontrolled') || c.includes('high') || c.includes('awaiting confirmation');
  }

  // ---- HEARTS hypertension step-ladder helpers -------------------------------
  function parseBpPair(s) {
    const m = String(s || '').match(/(\d{2,3})\s*\/\s*(\d{2,3})/);
    return m ? { sys: +m[1], dia: +m[2] } : null;
  }
  // BP target: tighter (<=130/80) for diabetes / CKD / IHD / high CVD risk, else <140/90.
  function bpTargetFor(condition) {
    const c = String(condition || '').toLowerCase();
    var high = /diabet|ckd|kidney|renal|ischem|\bihd\b|cvd|coronary/.test(c)
      || (window.currentCarePatient && window.currentCarePatient.cvdHigh === true); // WHO CVD risk >=30%
    return high ? { sys: 130, dia: 80, tight: true } : { sys: 140, dia: 90, tight: false };
  }
  function isHtnDrugName(nm) {
    return /amlodipine|lisinopril|losartan|enalapril|captopril|ramipril|hydrochlorothiazide|hctz|thiazide|chlortalidone|chlorthalidone/.test(String(nm || '').toLowerCase());
  }
  // Where on the ladder is the patient, derived from the real regimen?
  function htnRegimenState(regimen) {
    const st = { onAmlo: false, amloDose: 0, onAceArb: false, aceArbDose: 0, aceArbName: '', aceArbHigh: false, onThiazide: false, drugs: [] };
    (regimen || []).forEach(function (r) {
      const nm = String((r && (r.catalog_name || r.drug_name || r.name)) || '');
      const lc = nm.toLowerCase();
      if (!isHtnDrugName(lc)) return;
      const doseNum = parseFloat(String((r && r.dose) || '').replace(/[^0-9.]/g, '')) || 0;
      st.drugs.push({ name: nm, dose: (r && r.dose) || '' });
      if (lc.indexOf('amlodipine') > -1) { st.onAmlo = true; st.amloDose = Math.max(st.amloDose, doseNum); }
      else if (/lisinopril|losartan|enalapril|captopril|ramipril/.test(lc)) {
        st.onAceArb = true; st.aceArbDose = Math.max(st.aceArbDose, doseNum); st.aceArbName = nm;
        // "High dose" differs by drug: Lisinopril 20, Losartan 100, Enalapril 10. A flat
        // >=20 wrongly treats Losartan 50 (the LOW dose) as maxed-out and skips Step 4.
        var hiDose = /losartan/.test(lc) ? 100 : (/enalapril/.test(lc) ? 10 : 20);
        if (doseNum >= hiDose) st.aceArbHigh = true;
      }
      else if (/hydrochlorothiazide|hctz|thiazide|chlortalidone|chlorthalidone/.test(lc)) { st.onThiazide = true; }
    });
    return st;
  }

  function buildProtocolSuggestions(condition, vital, status) {
    const groups = medGroupsForCondition(condition);
    const ctx = String([condition, vital, status].join(' ')).toLowerCase();
    const uncontrolledKw = contextIsRaisedOrUncontrolled();
    const suggestions = [];
    protocolAdvisory = '';
    const add = function (name, action, reason, opts) {
      const payload = medicationPayload(name, action, reason, opts);
      payload.protocolId = 'protocol-' + payload.id + '-' + String(action || 'continue').toLowerCase().replace(/[^a-z0-9]+/g, '-');
      if (!suggestions.some(function (x) { return x.protocolId === payload.protocolId; })) suggestions.push(payload);
    };

    if (groups.includes('hypertension') || (window.currentCarePatient && (window.currentCarePatient.htnStatus === 'active' || window.currentCarePatient.htnStatus === 'suspected'))) {
      const bp = parseBpPair(vital);
      const target = bpTargetFor(condition);
      const tgtTxt = target.sys + '/' + target.dia;
      const bpTxt = bp ? (bp.sys + '/' + bp.dia) : 'BP';
      // tight target (≤130/80 for DM/CKD/IHD/CVD) → controlled AT the target, so uncontrolled is strictly above;
      // standard target (<140/90) → uncontrolled at/above the target.
      const uncontrolled = bp ? (target.tight ? (bp.sys > target.sys || bp.dia > target.dia) : (bp.sys >= target.sys || bp.dia >= target.dia)) : uncontrolledKw;
      const st = htnRegimenState(currentRegimen);
      // ACE-inhibitor is first-line at Step 3; substitute the ARB if Lisinopril is out of stock.
      const lisOut = effStockClass(findMedication('Lisinopril')) === 'critical';
      const aceLow  = lisOut ? { name: 'Losartan', dose: '50 mg' }  : { name: 'Lisinopril', dose: '10 mg' };
      const aceHigh = lisOut ? { name: 'Losartan', dose: '100 mg' } : { name: 'Lisinopril', dose: '20 mg' };
      const subNote = lisOut ? ' (Lisinopril out of stock -> Losartan)' : ' (or Losartan substitute)';
      // Pregnancy safety guard: no ACE-inhibitor/ARB for pregnant women, nor for
      // child-bearing-age women not on effective contraception (from currentCarePatient).
      const cp = window.currentCarePatient || {};
      const sexF = /^f/.test(String(cp.sex || '').toLowerCase());
      const ageN = (cp.age != null && cp.age !== '') ? Number(cp.age) : null;
      const childbearing = sexF && (ageN == null || (ageN >= 15 && ageN <= 49));
      const pregnant = cp.pregnancyStatus === 'pregnant';
      const aceArbBlocked = pregnant || (childbearing && !cp.onContraception);
      // Add an ACE-inhibitor/ARB unless the guard blocks it; returns true if added.
      const addAceArb = function (drug, action, reason) {
        if (aceArbBlocked) {
          protocolAdvisory = pregnant
            ? '⚠ Pregnant — ACE-inhibitor/ARB withheld; refer to hospital.'
            : '⚠ Child-bearing age, not on contraception — ACE-inhibitor/ARB withheld; use alternative or refer to family planning.';
          return false;
        }
        add(drug.name, action, reason, { dose: drug.dose });
        return true;
      };
      // Uptitrate the patient's CURRENT ACE-inhibitor/ARB to ITS high dose (same drug),
      // not the stock-default — Losartan 50→100, Lisinopril 10→20, Enalapril 5→10.
      const aceUptitrate = function () {
        var n = String(st.aceArbName || '').toLowerCase();
        if (/losartan/.test(n)) return { name: 'Losartan', dose: '100 mg' };
        if (/enalapril/.test(n)) return { name: 'Enalapril', dose: '10 mg' };
        return { name: 'Lisinopril', dose: '20 mg' };
      };

      if (pregnant) {
        protocolAdvisory = '⚠ Pregnant — refer to hospital. Avoid ACE-inhibitor/ARB; continue only pregnancy-safe BP medicines.';
        st.drugs.forEach(function (d) {
          if (!/lisinopril|losartan|enalapril|captopril|ramipril/.test(String(d.name).toLowerCase())) {
            add(d.name, 'Continue', 'Pregnant — continue pregnancy-safe agent; refer to hospital', { dose: d.dose });
          }
        });
      } else if (window.currentCarePatient && window.currentCarePatient.htnStatus === 'suspected') {
        // Suspected (single elevated reading) → observe per protocol; do not start drugs yet.
        protocolAdvisory = 'Suspected hypertension — give lifestyle advice and recheck BP in 2 weeks before starting drugs.';
        st.drugs.forEach(function (d) { add(d.name, 'Continue', 'Suspected HTN — confirm at recheck before changing treatment', { dose: d.dose }); });
      } else if (!st.onAmlo && !st.onAceArb && !st.onThiazide) {
        // Not on treatment yet → entry point depends on severity (protocol overrides).
        if (bp && (bp.sys >= 180 || bp.dia >= 110)) {
          add('Amlodipine', 'Start new', 'EMERGENCY · ' + bpTxt + ' ≥180/110 — start Step 3 now and refer to emergency unit within 1 hour', { dose: '10 mg' });
          addAceArb(aceLow, 'Start new', 'Step 3 entry (severe BP)' + subNote);
        } else if (bp && (bp.sys >= 160 || bp.dia >= 100)) {
          add('Amlodipine', 'Start new', bpTxt + ' ≥160/100 — start directly at Step 3', { dose: '10 mg' });
          addAceArb(aceLow, 'Start new', 'Step 3 entry' + subNote);
        } else {
          add('Amlodipine', 'Start new', 'Step 1 · start treatment, review after 30 days', { dose: '5 mg' });
        }
      } else if (!uncontrolled) {
        // At target → continue the current regimen (one-tap refill), review in 30 days.
        if (st.drugs.length) st.drugs.forEach(function (d) { add(d.name, 'Continue', 'At target (' + bpTxt + ' < ' + tgtTxt + ') — continue, review in 30 days', { dose: d.dose }); });
        else add('Amlodipine', 'Continue', 'At target — continue current regimen', {});
      } else if (st.onAmlo && st.amloDose < 10 && !st.onAceArb && !st.onThiazide) {
        add('Amlodipine', 'Increase dose', 'Step 2 · ' + bpTxt + ' ≥ ' + tgtTxt + ' after ≥30 days — uptitrate 5→10 mg', { dose: '10 mg' });
      } else if (st.onAmlo && st.amloDose >= 10 && !st.onAceArb && !st.onThiazide) {
        add('Amlodipine', 'Continue', 'Continue Amlodipine 10 mg', { dose: '10 mg' });
        addAceArb(aceLow, 'Start new', 'Step 3 · ' + bpTxt + ' ≥ ' + tgtTxt + ' — add ' + aceLow.name + ' ' + aceLow.dose + subNote);
      } else if (st.onAmlo && st.onAceArb && !st.aceArbHigh && !st.onThiazide) {
        var up = aceUptitrate();
        if (!addAceArb(up, 'Increase dose', 'Step 4 · ' + bpTxt + ' ≥ ' + tgtTxt + ' — uptitrate to ' + up.name + ' ' + up.dose)) {
          add('Hydrochlorothiazide', 'Start new', 'ACE-inhibitor/ARB withheld (pregnancy risk) — add HCTZ 12.5 mg instead', { dose: '12.5 mg' });
        }
      } else if (st.onAmlo && st.onAceArb && st.aceArbHigh && !st.onThiazide) {
        add('Hydrochlorothiazide', 'Start new', 'Step 5 · ' + bpTxt + ' ≥ ' + tgtTxt + ' — add HCTZ 12.5 mg (monitor potassium/sodium)', { dose: '12.5 mg' });
      } else if (st.onThiazide) {
        st.drugs.forEach(function (d) { add(d.name, 'Continue', 'Step 6 · still ≥ ' + tgtTxt + ' on full ladder — REFER to specialist/hospital; continue meanwhile', { dose: d.dose }); });
      } else if (st.drugs.length) {
        // Uncontrolled but on a non-standard regimen (e.g. an ARB/ACE-inhibitor without Amlodipine) — off the Amlodipine-first ladder.
        protocolAdvisory = 'On a non-standard regimen and still ' + bpTxt + ' ≥ ' + tgtTxt + ' — bring onto the Amlodipine-first protocol or refer.';
        if (!st.onAmlo) add('Amlodipine', 'Start new', 'Not on Amlodipine (protocol first-line) — add Amlodipine 5 mg', { dose: '5 mg' });
        st.drugs.forEach(function (d) { add(d.name, 'Continue', 'Continue; review regimen against the protocol', { dose: d.dose }); });
      }
    }

    if (groups.includes('diabetes')) {
      add('Metformin', 'Continue', 'Protocol based · Diabetes');
      if (uncontrolledKw || ctx.includes('raised bs') || ctx.includes('mg/dl')) add('Glibenclamide', 'Consider add-on', 'Protocol based · Raised BS');
    }
    if (groups.includes('heart failure')) {
      add('Furosemide', 'Continue', 'Protocol based · Heart failure');
      if (uncontrolledKw) add('Spironolactone', 'Consider add-on', 'Protocol based · HF review');
    }
    if (groups.includes('asthma')) {
      add('Salbutamol', 'Continue', 'Protocol based · Asthma/COPD');
      add('Beclomethasone', 'Continue', 'Protocol based · Asthma/COPD');
    }
    return suggestions;
  }

  function renderProtocolSuggestions(condition, vital, status) {
    const suggestions = buildProtocolSuggestions(condition, vital, status);
    lastSuggestionCount = suggestions.length;
    refreshPlanHeader();
    // The protocol draft is NOT written into today's plan any more. The plan must
    // show only what was actually prescribed today; a ladder suggestion derived
    // from the patient's existing regimen looked exactly like a past prescription
    // sitting in today's visit. It is offered as a one-click prompt instead, so
    // the clinical suggestion is kept but nothing enters the plan unasked.
    if (visitList) {
      var oldPrompt = visitList.querySelector('.protocol-suggestion-prompt');
      if (oldPrompt) oldPrompt.remove();
      // Only suggest what is NOT already prescribed today. Offering "Protocol
      // suggests: Amlodipine" above a row that already says Amlodipine is noise
      // at best, and an invitation to prescribe it twice at worst.
      var already = {};
      visitList.querySelectorAll('.prescribed-med-row').forEach(function (r) {
        already[String(r.dataset.medName || '').toLowerCase()] = true;
      });
      var offer = suggestions.filter(function (s) { return !already[String(s.name || '').toLowerCase()]; });
      if (offer.length) {
        var names = offer.map(function (s) { return s.name; }).filter(Boolean).join(', ');
        var prompt = document.createElement('div');
        prompt.className = 'protocol-suggestion-prompt';
        prompt.style.cssText = 'margin:6px 0;padding:8px 10px;border:1px dashed #93c5fd;border-radius:8px;'
          + 'background:#f0f7ff;font-size:12px;color:#1e40af;display:flex;align-items:center;'
          + 'justify-content:space-between;gap:10px;flex-wrap:wrap;';
        prompt.innerHTML = '<span>Protocol suggests: <b>' + escapeHtml(names) + '</b></span>'
          + '<button type="button" class="btn btn-mini btn-blue protocol-apply-btn">+ Add to today\u2019s plan</button>';
        prompt.querySelector('.protocol-apply-btn').addEventListener('click', function () {
          offer.forEach(function (s) { addMedicationRowToTodayPlan(s); });
          prompt.remove();
          ensureVisitMedicationPlaceholder();
        });
        visitList.appendChild(prompt);
      }
    }
    ensureVisitMedicationPlaceholder();
  }
  // Reset the today-plan to just the protocol draft, then (re)render it. Called on
  // open and again once the real regimen loads, so the ladder reflects the true step.
  function refreshProtocolDraft() {
    if (!visitList) return;
    var drafts = visitList.querySelectorAll('.protocol-draft-row');
    for (var i = 0; i < drafts.length; i++) {
      drafts[i].remove();
    }
    renderProtocolSuggestions(currentCondition, currentVitalContext, currentStatusContext);
  }
  // Exposed so the Vitals-tab pregnancy control can re-run the ladder after the guard changes.
  window.refreshMedicationProtocol = refreshProtocolDraft;

  // Live update from the Vitals tab: today's BP becomes the protocol BP, then the
  // medication ladder, the CVD-risk SBP, and the next-appointment interval recompute.
  window.onCareVitalsSaved = function (sys, dia) {
    if (sys != null && dia != null) currentVitalContext = sys + '/' + dia + ' mmHg';
    if (typeof window.recomputeCvdRisk === 'function') window.recomputeCvdRisk({ sbp: (sys != null ? Number(sys) : null) });
    refreshProtocolDraft();
    if (typeof window.recomputeNextAppointment === 'function') window.recomputeNextAppointment();
  };

  // Protocol review cadence for the Next Appointment tab. Derives the interval from
  // the same signals as the medication ladder, so "escalated today → 30-day review"
  // is decided once. Returns {days,date,reason,visitType,emergency} or null (non-HTN).
  window.protocolReviewPlan = function () {
    var cond = currentCondition || (window.currentCarePatient && window.currentCarePatient.condition) || '';
    var _cp = window.currentCarePatient || {};
    if (!medGroupsForCondition(cond).includes('hypertension') && _cp.htnStatus !== 'active' && _cp.htnStatus !== 'suspected') return null;
    var bp = parseBpPair(currentVitalContext);
    var target = bpTargetFor(cond);
    // tight comorbidity target (≤130/80) is controlled AT target → uncontrolled only strictly above; standard (<140/90) at/above.
    var uncontrolled = bp ? (target.tight ? (bp.sys > target.sys || bp.dia > target.dia) : (bp.sys >= target.sys || bp.dia >= target.dia)) : contextIsRaisedOrUncontrolled();
    var cp = window.currentCarePatient || {};
    var pregnant = cp.pregnancyStatus === 'pregnant';
    var plan;
    if (bp && (bp.sys >= 180 || bp.dia >= 110)) plan = { days: 1, reason: 'BP ' + bp.sys + '/' + bp.dia + ' ≥180/110 — refer to emergency unit within 1 hour', visitType: 'BP confirmation', emergency: true };
    else if (pregnant) plan = { days: 7, reason: 'Pregnant — refer to hospital; early review', visitType: 'BP confirmation' };
    else if (cp.htnStatus === 'suspected') plan = { days: 14, reason: 'Suspected hypertension — 2-week BP recheck before treating', visitType: 'BP confirmation' };
    else if (uncontrolled) plan = { days: 30, reason: '30-day titration review (BP above target ' + target.sys + '/' + target.dia + ')', visitType: 'NCD follow-up' };
    else plan = { days: 90, reason: 'Routine review — BP at target ' + target.sys + '/' + target.dia, visitType: 'NCD follow-up' };
    var d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() + plan.days);
    plan.date = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    return plan;
  };
  window.renderMedicationPanelForPatient = function (condition, vital, status) {
    currentCondition = condition || '';
    currentVitalContext = vital || '';
    currentStatusContext = status || '';
    currentRegimen = []; // cleared per patient; the prescription fetch below repopulates it
    if (visitList) visitList.innerHTML = '<div class="empty-state-small">No medication changes added during this visit yet.</div>';
    const context = pane.querySelector('#medicationConditionContext');
    if (context) context.textContent = currentCondition ? currentCondition + ' medicines shown first' : 'Diagnosis-related medicines shown first';

    // The previous-prescription list now lives in #prevRxModal, which is a
    // sibling of the care modal rather than a child of this pane - so it must be
    // looked up document-wide. Scoping it to the pane returned null, paint()
    // threw on the first render, and that took the whole medication tab down
    // with it (no protocol suggestions, no plan).
    const list = pane.querySelector('#currentMedicationList') || document.getElementById('currentMedicationList');
    if (!list) return;
    const groups = medGroupsForCondition(currentCondition);

    // Condition-derived fallback (shown instantly / when backend is off or empty).
    function demoList() {
      return [{name:'No active prescription found', details:'Review patient history before prescribing', freq:'—', action:'—', duration:'—', quantity:'—', stock:'—'}];
    }

    // Map a DB prescription row to the previous-list display shape.
    // Flag undispensed-but-sent orders so the nurse notices them: pending = red,
    // partially dispensed = amber, dispensed = green.
    function statusStyle(key) {
      if (key === 'pending_dispensing') return ' style="color:#b91c1c;font-weight:600;"';
      if (key === 'partially_dispensed') return ' style="color:#b45309;font-weight:600;"';
      if (key === 'dispensed') return ' style="color:#15803d;"';
      return '';
    }
    function statusHint(key) {
      if (key === 'pending_dispensing') return 'Not dispensed yet';
      if (key === 'partially_dispensed') return 'Only part of this order was dispensed';
      if (key === 'dispensed') return 'Fully dispensed';
      return '';
    }
    function rxToItem(r) {
      const dose = r.dose || '';
      const form = r.form_name || '';
      const route = r.route_name || '';
      const details = [dose, form, route].filter(Boolean).join(' · ') || (r.drug_name || '—');
      var statusLabel = ({pending_dispensing:'Pending dispensing', dispensed:'Dispensed', partially_dispensed:'Partially dispensed', cancelled:'Cancelled', draft:'Draft'})[r.status] || (r.status || '—');
      // 24 Nov 2026: on the pharmacy fiche already (Medisoft order) = sent, whatever the dispensing step
      if (r.status === 'pending_dispensing' && Number(r.medisoft_order_id) > 0) statusLabel = 'Sent to pharmacy';
      return {
        id: r.id != null ? r.id : null,
        statusKey: r.status || '',
        reason: r.non_dispense_reason || '',
        name: r.catalog_name || r.drug_name || 'Medicine',
        details: details,
        freq: r.frequency_name || '—',
        action: 'Continue',
        duration: r.duration_days ? (r.duration_days + ' days') : '—',
        quantity: (r.quantity != null && r.quantity !== '') ? String(r.quantity) : '—',
        stock: statusLabel
      };
    }

    /* "Previous prescription" means the regimen the patient walked in on, so it
       must EXCLUDE anything prescribed today - today's medicines belong in the
       plan below, and showing them in both places made it look as though a
       medicine had been prescribed twice.

       It cannot simply be "the newest row per medicine" either: continuing
       amlodipine today makes today's row the newest, which would have dropped
       amlodipine out of the previous list entirely. So group the full history by
       medicine and keep the newest row dated BEFORE today. */
    function previousRegimenFrom(rows) {
      var visitDate = (typeof currentVisitDate === 'function' && currentVisitDate()) || localTodayIso();
      var byMed = {};
      (rows || []).forEach(function (r) {
        if (!r || r.voided_at) return;
        var st = String(r.status || '').toLowerCase();
        if (st === 'cancelled' || st === 'draft') return;
        var day = serverDateOnly(r.ordered_at);
        if (!day || day >= visitDate) return;             // today's, or undated
        var key = r.medication_id ? ('m' + r.medication_id)
                : ('n' + String(r.catalog_name || r.drug_name || '').toLowerCase().replace(/[^a-z0-9]+/g, ''));
        var prev = byMed[key];
        if (!prev || String(r.ordered_at || '') > String(prev.ordered_at || '')
            || (r.id != null && prev.id != null && Number(r.id) > Number(prev.id))) {
          byMed[key] = r;
        }
      });
      return Object.keys(byMed).map(function (k) { return byMed[k]; })
        .sort(function (a, b) { return String(b.ordered_at || '').localeCompare(String(a.ordered_at || '')); });
    }

    function restoreTodayPlanFromSavedRows(rows) {
      if (!visitList) return;
      var p = window.currentCarePatient || {};
      // Today's plan is decided by the DATE the prescription was ordered — the day
      // the worklist is showing, not necessarily the calendar date.
      //
      // It used to key off the encounter instead, and when the patient object had
      // no encounter id it adopted the encounter of the FIRST row returned (rows
      // come back newest-first), so a prescription from a previous visit was shown
      // as part of today's plan. An encounter left open from an earlier visit did
      // the same thing. The date is the only reliable test.
      var visitDate = (typeof currentVisitDate === 'function' && currentVisitDate())
        || localTodayIso();
      var todays = (rows || []).filter(function (r) {
        if (!r || String(r.status || '').toLowerCase() === 'cancelled' || r.voided_at) return false;
        var orderedDate = serverDateOnly(r.ordered_at);
        return orderedDate === visitDate;
      });
      // Adopt the encounter only from a prescription that really is today's.
      if (!p.encounterId) {
        var todayRow = todays.find(function (r) { return r && r.encounter_id; });
        if (todayRow && window.currentCarePatient) { window.currentCarePatient.encounterId = todayRow.encounter_id; }
      }
      if (!todays.length) {
        ensureVisitMedicationPlaceholder();
        return;
      }
      var existingReal = visitList.querySelectorAll('.today-plan-row:not(.protocol-draft-row)');
      for (var i = 0; i < existingReal.length; i++) {
        existingReal[i].remove();
      }
      var empty = visitList.querySelector('.empty-state-small');
      if (empty) empty.remove();
      todays.forEach(function (r) {
        var med = rxToItem(r);
        var row = addMedicationRowToTodayPlan({
          medId: r.medication_id || null,
          name: med.name,
          details: med.details,
          dose: r.dose || '',
          form: r.form_name || '',
          route: r.route_name || '',
          freq: med.freq,
          action: 'Continue',
          duration: med.duration,
          quantity: med.quantity,
          posologie: r.instructions || '',
          // NOT med.stock: rxToItem puts the DISPENSING STATUS there, so the
          // Stock column was echoing "Pending dispensing" beside a Pharmacy
          // status column already saying exactly that. Read the real ledger for
          // this medicine instead, so the column earns its width.
          stock: (realStock(med.name) ? stockText({ name: med.name }) : ''),
          stockClass: (realStock(med.name) ? effStockClass({ name: med.name }) : '')
        });
        if (!row) return;
        row.dataset.rxId = r.id || '';
        var st = row.querySelector('[data-dispense-status]');
        if (st) {
          var key = String(r.status || '').toLowerCase();
          if (key === 'dispensed') {
            st.className = 'dispense-status dispensed';
            st.setAttribute('data-dispense-status', 'dispensed');
            st.textContent = 'Dispensed';
          } else if (key === 'partially_dispensed') {
            st.className = 'dispense-status pending';
            st.setAttribute('data-dispense-status', 'partially_dispensed');
            st.textContent = 'Partially dispensed';
          } else if (Number(r.medisoft_order_id) > 0) {
            // 24 Nov 2026: posted to the pharmacy fiche (it has a Medisoft order) but not dispensed yet. It used to read
            // "Pending dispensing" after a reload, as if it had never been sent; it now reads like right after sending.
            st.className = 'dispense-status dispensed';
            st.setAttribute('data-dispense-status', 'sent');
            st.textContent = 'Sent to Pharmacy';
            st.title = 'On the pharmacy fiche (order ' + r.medisoft_order_id + '), waiting to be dispensed';
          } else {
            // saved here but it did not reach the pharmacy fiche: Send to pharmacy will try again
            st.className = 'dispense-status not-sent';
            st.setAttribute('data-dispense-status', 'pending_dispensing');
            st.textContent = 'Not sent';
            st.title = r.medisoft_note ? ('Not on the pharmacy fiche yet: ' + r.medisoft_note) : 'Not on the pharmacy fiche yet - press Send to pharmacy';
          }
          // Already at the pharmacy: its posologie is on the pharmacy fiche and is
          // not asked for again - no red "required" box on a dispensed medicine.
          if (key === 'dispensed' || key === 'partially_dispensed') {
            var pz = row.querySelector('.med-posologie-input');
            if (pz) {
              pz.disabled = true;
              pz.style.borderColor = '#cbd5e1'; pz.style.background = '#f8fafc';
              pz.title = 'Already at the pharmacy - not sent again';
            }
          }
        }
      });
      if (window.refreshConsumableSuggestion) window.refreshConsumableSuggestion();
      // The header AND the protocol prompt are both computed before these rows
      // exist - so the header claimed "nothing prescribed yet" above three
      // prescriptions, and the prompt offered medicines already in the plan.
      // Re-running the draft recomputes both (it ends in
      // ensureVisitMedicationPlaceholder -> refreshPlanHeader).
      refreshProtocolDraft();
    }

    // Common reasons a sent prescription wasn't dispensed (optional, free text allowed).
    function ensureReasonDatalist() {
      if (document.getElementById('ndReasonOptions')) return;
      const dl = document.createElement('datalist');
      dl.id = 'ndReasonOptions';
      dl.innerHTML = ['Stock out', 'Lack of money', 'Long queue', 'Patient declined',
        'Drug unavailable', 'Patient will return', 'Referred elsewhere']
        .map(function (o) { return '<option value="' + o + '"></option>'; }).join('');
      (pane || document.body).appendChild(dl);
    }
    function isNotDispensed(key) { return key === 'pending_dispensing' || key === 'partially_dispensed'; }

    /* One always-visible line naming what the patient is already on. The full
       list moved into a modal, but the regimen is safety context while
       prescribing, not just a re-order source - so it stays on screen. */
    function renderPrevRxSummary(meds) {
      var el = document.getElementById('prevRxSummaryText');
      var btn = document.getElementById('prevRxOpenBtn');
      if (!el) return;
      var real = (meds || []).filter(function (m) { return m && m.name && m.name !== 'No active prescription found'; });
      if (!real.length) {
        el.textContent = 'No earlier prescription on record';
        el.classList.add('is-empty');
        if (btn) { btn.disabled = true; btn.title = 'Nothing prescribed before today'; }
        return;
      }
      el.classList.remove('is-empty');
      var shown = real.slice(0, 3).map(function (m) {
        var dose = String(m.details || '').split('\u00b7')[0].trim();
        return m.name + (dose ? ' ' + dose : '');
      });
      el.textContent = shown.join(' \u00b7 ') + (real.length > shown.length ? '  +' + (real.length - shown.length) + ' more' : '');
      el.title = real.map(function (m) { return m.name + ' \u2014 ' + (m.details || ''); }).join('\n');
      if (btn) { btn.disabled = false; btn.title = 'Open the full list and re-order'; }
    }

    function openPrevRxModal() {
      var m = document.getElementById('prevRxModal');
      if (!m) return;
      m.classList.add('open');
      m.setAttribute('aria-hidden', 'false');
      var note = document.getElementById('prevRxAddedNote');
      if (note) note.textContent = '';
    }
    function closePrevRxModal() {
      var m = document.getElementById('prevRxModal');
      if (!m) return;
      m.classList.remove('open');
      m.setAttribute('aria-hidden', 'true');
    }

    /* Re-ordering has to answer to the protocol. If the ladder is asking for a
       step up (or withholding a drug class), quietly re-adding last visit's
       prescription is how a patient stays on an inadequate regimen for months -
       so say what the protocol wants and make the clinician confirm the
       override. It is a prompt, not a block: the decision stays theirs. */
    function protocolConcernFor(med) {
      var out = [];
      var suggestions = [];
      try { suggestions = buildProtocolSuggestions(currentCondition, currentVitalContext, currentStatusContext) || []; }
      catch (e) { return out; }
      var norm = function (v) { return String(v || '').toLowerCase().replace(/[^a-z0-9]+/g, ''); };
      var doseOf = function (v) { return (String(v || '').match(/\d+(?:\.\d+)?\s*(?:mg|mcg|g|ml|iu)/i) || [''])[0].replace(/\s+/g, '').toLowerCase(); };
      var medName = norm(med.name);

      if (protocolAdvisory) { out.push(protocolAdvisory); }

      var same = suggestions.filter(function (x) { return norm(x.name) === medName; })[0];
      if (same) {
        var want = doseOf(same.dose || same.details);
        var have = doseOf(med.details);
        if (want && have && want !== have) {
          out.push('Protocol suggests ' + same.name + ' ' + (same.dose || want) + ' today; this re-orders the previous ' + have + '.');
        }
      } else if (suggestions.length) {
        out.push('Protocol suggests ' + suggestions.map(function (x) { return x.name; }).join(', ')
                 + ' today. ' + med.name + ' is not part of that recommendation.');
      }
      return out;
    }

    function paint(current) {
      // Never let one missing element abort the tab's initialisation: the
      // summary line and the protocol draft still have to render.
      if (!list) { renderPrevRxSummary(current); return; }
      list.innerHTML = current.map(function (med, index) {
        const disabled = med.name === 'No active prescription found' ? ' disabled' : '';
        const reasonInput = (isNotDispensed(med.statusKey) && med.id)
          ? '<input class="nd-reason" list="ndReasonOptions" value="' + escapeHtml(med.reason || '') + '" placeholder="Reason not dispensed (optional)" title="Optional: why this medicine was not dispensed" style="display:block;margin-top:4px;width:160px;max-width:100%;font-size:11px;padding:2px 4px;" />'
          : '';
        return '<div class="med-row previous-med-row" data-prev-med-index="' + index + '" data-rx-id="' + (med.id || '') + '"><div class="med-main"><b>' + escapeHtml(med.name) + '</b><span>' + escapeHtml(med.details) + '</span></div>' +
          '<div><div class="med-field-label">Frequency</div><span>' + escapeHtml(med.freq) + '</span></div>' +
          '<div><div class="med-field-label">Today</div><select class="prev-med-action"' + disabled + '><option>' + escapeHtml(med.action) + '</option><option>Modify</option><option>Stop</option><option>Replace</option></select></div>' +
          '<div><div class="med-field-label">Duration</div><input class="prev-med-duration" value="' + escapeHtml(med.duration) + '"' + disabled + '></div>' +
          '<div><div class="med-field-label">Quantity</div><input class="prev-med-quantity" value="' + escapeHtml(med.quantity || '—') + '"' + disabled + '></div>' +
          '<div><div class="med-field-label">Status</div><span class="med-stock-mini"' + statusStyle(med.statusKey) + ' title="' + statusHint(med.statusKey) + '">' + escapeHtml(med.stock || '—') + '</span>' + reasonInput + '</div>' +
          '<button type="button" class="prev-add-today-btn" title="Add this medicine to today’s pharmacy plan"' + disabled + '>+ Add</button></div>';
      }).join('');
      ensureReasonDatalist();
      list.querySelectorAll('.nd-reason').forEach(function (inp) {
        const row = inp.closest('.previous-med-row');
        const rxId = row && row.getAttribute('data-rx-id');
        inp.addEventListener('change', function () {
          if (!rxId || typeof updatePrescription !== 'function') return;
          Promise.resolve(updatePrescription(rxId, { non_dispense_reason: inp.value.trim() })).then(function (res) {
            const okk = res && res.ok !== false;
            inp.style.borderColor = okk ? '#15803d' : '#b91c1c';
            inp.title = okk ? 'Reason saved' : 'Could not save reason';
          }).catch(function () { inp.style.borderColor = '#b91c1c'; });
        });
      });
      list.querySelectorAll('.prev-add-today-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const row = btn.closest('.previous-med-row');
          const med = current[Number(row?.getAttribute('data-prev-med-index') || 0)];
          if (!med) return;

          const concerns = protocolConcernFor(med);
          let overridden = false;
          if (concerns.length) {
            const ok = window.confirm('Re-ordering ' + med.name + ' does not follow the protocol.\n\n'
              + concerns.map(function (c) { return '\u2022 ' + c; }).join('\n')
              + '\n\nRe-order it anyway?');
            if (!ok) return;
            overridden = true;
          }

          const added = addMedicationRowToTodayPlan({
            name: med.name,
            details: med.details,
            freq: med.freq,
            action: row.querySelector('.prev-med-action')?.value || med.action || 'Continue',
            duration: row.querySelector('.prev-med-duration')?.value || med.duration,
            quantity: row.querySelector('.prev-med-quantity')?.value || med.quantity,
            stock: med.stock
          });
          // Record the override on the row itself, so it is visible to whoever
          // reviews the plan and not just to whoever clicked through the prompt.
          if (added && overridden) {
            added.classList.add('protocol-override-row');
            const badge = added.querySelector('.med-source-badge');
            if (badge) {
              badge.textContent = 'Off-protocol';
              badge.classList.add('off-protocol');
              badge.title = concerns.join(' ');
            }
          }
          // The modal stays open so several medicines can be re-ordered in one pass.
          const note = document.getElementById('prevRxAddedNote');
          if (note) {
            note.textContent = med.name + ' added to today\u2019s plan' + (overridden ? ' (off-protocol)' : '') + '.';
            note.classList.toggle('is-override', overridden);
          }
          btn.textContent = 'Added';
          btn.disabled = true;
        });
      });
      renderPrevRxSummary(current);
    }

    (function wirePrevRxModal() {
      var openBtn = document.getElementById('prevRxOpenBtn');
      var closeBtn = document.getElementById('prevRxModalClose');
      var doneBtn = document.getElementById('prevRxModalDone');
      var overlay = document.getElementById('prevRxModal');
      if (openBtn && !openBtn.dataset.bound) { openBtn.dataset.bound = '1'; openBtn.addEventListener('click', openPrevRxModal); }
      if (closeBtn && !closeBtn.dataset.bound) { closeBtn.dataset.bound = '1'; closeBtn.addEventListener('click', closePrevRxModal); }
      if (doneBtn && !doneBtn.dataset.bound) { doneBtn.dataset.bound = '1'; doneBtn.addEventListener('click', closePrevRxModal); }
      if (overlay && !overlay.dataset.bound) {
        overlay.dataset.bound = '1';
        overlay.addEventListener('click', function (e) { if (e.target === overlay) closePrevRxModal(); });
      }
    })();

    paint(demoList());

    // Load the patient's REAL prescription history and replace the demo list when present.
    const patient = window.currentCarePatient || {};
    if (typeof fetchPrescriptions === 'function' && (patient.id || patient.code)) {
      var painted = false;
      Promise.resolve(fetchPrescriptions(patient)).then(function (rows) {
        // currentRegimen drives the HTN step ladder and must keep TODAY's changes,
        // so it is never filtered - only the displayed "previous" list is.
        if (Array.isArray(rows) && rows.length) {
          currentRegimen = rows;
          if (!painted) { paint(previousRegimenFrom(rows).map(rxToItem)); }
        } else currentRegimen = [];
        // Share the regimen so lab/next-appt suggesters get drug-driven recommendations too.
        if (window.currentCarePatient) window.currentCarePatient.meds = currentRegimen;
        refreshProtocolDraft();   // re-run the ladder now that the real regimen (and step) is known
      }).catch(function (e) { try { console.error('[medication] regimen load failed', e); } catch (_) {} });

      Promise.resolve(fetchPrescriptions(Object.assign({}, patient, { includeAllPrescriptions: true }))).then(function (allRows) {
        if (!Array.isArray(allRows)) return;
        restoreTodayPlanFromSavedRows(allRows);
        // The full history is the only source that can show the last prescription
        // BEFORE today for a medicine that was also continued today.
        painted = true;
        paint(previousRegimenFrom(allRows).map(rxToItem));
      }).catch(function (e) { try { console.error('[medication] today plan restore failed', e); } catch (_) {} });
    }

    refreshProtocolDraft();
    renderSearchResults('');
    if (typeof loadCounselling === 'function') loadCounselling();
    if (typeof window.loadCareConsumables === 'function') window.loadCareConsumables();
    if (typeof window.loadCareActs === 'function') window.loadCareActs(window.currentCarePatient);
  };

  if (searchInput) {
    searchInput.addEventListener('focus', function () { renderSearchResults(searchInput.value); });
    searchInput.addEventListener('input', function () {
      selectedMedication = null;
      if (nameInput) nameInput.value = searchInput.value;
      renderStockPanel(null);
      renderSearchResults(searchInput.value);
      updatePreview();
    });
  }
  [nameInput, formInput, doseInput, routeInput, frequencyInput, durationInput, quantityInput, actionSelect, instructionInput].forEach(function (el) {
    if (el) el.addEventListener('input', updatePreview);
    if (el) el.addEventListener('change', updatePreview);
  });
  wirePosologieAssist();
  if (instructionInput) {
    instructionInput.addEventListener('input', function () { calculateQuantity(); updatePreview(); });
    instructionInput.addEventListener('change', function () { calculateQuantity(); updatePreview(); });
  }
  [formInput, frequencyInput, durationInput].forEach(function (el) {
    if (!el) return;
    el.addEventListener('input', function () { calculateQuantity(); updatePreview(); });
    el.addEventListener('change', function () { calculateQuantity(); updatePreview(); });
  });
  // Map the UI action label to the prescriptions.action enum.
  function rxAction(label) {
    const a = String(label || '').toLowerCase();
    if (a.indexOf('continue') > -1) return 'continue';
    if (a.indexOf('modify') > -1 || a.indexOf('change') > -1) return 'change';
    if (a.indexOf('stop') > -1) return 'stop';
    if (a.indexOf('replace') > -1 || a.indexOf('refill') > -1) return 'refill';
    return 'start';
  }
  function intOrNull(v) { const n = parseInt(String(v || ''), 10); return Number.isNaN(n) ? null : n; }

  // Build the POST body for one today-plan row from its structured data attributes.
  // 24 Nov 2026: a medicine refused for stock keeps its row (the nurse can change the quantity or
  // swap the medicine) but is clearly labelled and is not sent.
  function markOutOfStock(row, why) {
    const st = row.querySelector('[data-dispense-status]');
    if (st) {
      st.className = 'dispense-status not-sent';
      st.setAttribute('data-dispense-status', 'not-sent');
      st.textContent = 'Out of stock';
      st.title = '\u26a0 ' + why + '. Not sent to pharmacy.';
    }
    row.style.borderColor = '#fca5a5';
    row.style.background = '#fef2f2';
  }

  function rowToRxPayload(row) {
    const patient = window.currentCarePatient || {};
    return {
      id: row.dataset.rxId || null,
      patient_id: patient.id || null,
      patient_code: patient.code || null,
      encounter_id: patient.encounterId || null,
      medication_id: row.dataset.medId ? Number(row.dataset.medId) : null,
      drug_name: row.dataset.drugName || (row.querySelector('.med-main b') || {}).textContent || null,
      action: rxAction(row.dataset.action),
      dose: row.dataset.dose || null,
      form: row.dataset.form || null,
      route: row.dataset.route || null,
      frequency: row.dataset.freq || null,
      duration_days: intOrNull(row.dataset.duration),
      quantity: intOrNull(row.dataset.qty),
      instructions: (row.querySelector('.med-posologie-input')?.value || row.dataset.posologie || '').trim() || null,
      order_status: 'pending_dispensing'
    };
  }

  // Nurse point-of-care dispensing (when the drug is in her kit). The control
  // appears on rows already sent to pharmacy; dispensing decrements the same stock
  // ledger and flips the order to Dispensed / Partially dispensed. Pharmacy can
  // still dispense anything the nurse doesn't.
  function dispLabel(status) {
    return ({ dispensed: 'Dispensed', partially_dispensed: 'Partially dispensed' })[status] || 'Dispensed';
  }
  function addDispenseControl(row) {
    return;
  }
  function dispenseRow(row) {
    if (!row) return;
    const rxId = row.dataset.rxId || row.getAttribute('data-rx-id') || '';
    if (!rxId) {
      if (preview) {
        preview.classList.remove('empty');
        preview.textContent = 'This order has not been saved to pharmacy yet. Send it to pharmacy first, then dispense.';
      }
      return;
    }
    const ctrl = row.querySelector('.med-dispense-control');
    const qtyInput = row.querySelector('.med-dispense-qty');
    const btn = row.querySelector('.med-dispense-btn');
    const statusPill = row.querySelector('[data-dispense-status]');
    const qty = parseInt(qtyInput && qtyInput.value, 10);
    const name = row.dataset.drugName || '';
    if (!qty || qty < 1) { if (preview) { preview.classList.remove('empty'); preview.textContent = 'Enter a quantity to dispense.'; } return; }
    // Client-side stock pre-check (the server also blocks). Free-text drugs (no medId) skip.
    const r = realStock(name);
    if (row.dataset.medId && r && r.min != null && qty > Math.round(r.onHand)) {
      if (preview) { preview.classList.remove('empty'); preview.textContent = 'Cannot dispense ' + qty + ' — only ' + Math.round(r.onHand) + ' of ' + name + ' in stock.'; }
      return;
    }
    if (btn) { btn.disabled = true; btn.textContent = 'Dispensing…'; }
    Promise.resolve(dispenseMedication(rxId, qty)).then(function (res) {
      if (res && res.ok) {
        const st = res.status || 'dispensed';
        if (statusPill) {
          statusPill.className = 'dispense-status ' + (st === 'partially_dispensed' ? 'pending' : 'dispensed');
          statusPill.setAttribute('data-dispense-status', st);
          statusPill.textContent = dispLabel(st);
        }
        if (ctrl) ctrl.remove();
        if (preview) { preview.classList.remove('empty'); preview.textContent = 'Dispensed ' + qty + ' of ' + name + ' from kit. Stock updated.'; }
        reloadStock();
      } else {
        const avail = (res && res.available != null) ? (' Only ' + Math.round(res.available) + ' in stock.') : '';
        const errText = (res && (res.error || res.message)) ? (res.error || res.message) : 'Could not dispense.';
        if (preview) { preview.classList.remove('empty'); preview.textContent = errText + avail; }
        if (btn) { btn.disabled = false; btn.textContent = 'Dispense'; }
      }
    }).catch(function () {
      if (preview) { preview.classList.remove('empty'); preview.textContent = 'Could not dispense (network error).'; }
      if (btn) { btn.disabled = false; btn.textContent = 'Dispense'; }
    });
  }

  function sendMedicationToPharmacy() {
    if (!visitList) return;
    // Count real prescription rows: the protocol suggestion prompt is not one.
    const hasRows = visitList.querySelectorAll('.med-row').length > 0;
    if (!hasRows) {
      const msg = 'Nothing to send — today\u2019s plan is empty.\n\nAdd a medicine first: use "+ Add to today\u2019s plan" on the protocol suggestion, "+ Add" on a previous medicine, or prescribe a new one.';
      if (preview) { preview.classList.remove('empty'); preview.textContent = msg; }
      window.alert(msg);
      return;
    }

    const patient = window.currentCarePatient || {};
    const canSave = typeof savePrescription === 'function' && (patient.id || patient.code);
    // 2026-09-28: a medicine the pharmacy already has (dispensed, partly
    // dispensed, or sent in this session) is not sent again - and it is not
    // checked for a posologie either. A prescription reloaded from an earlier
    // send can come back without one (Medisoft keeps it on its own fiche), and
    // its empty box used to block the new medicines that DID have a posologie.
    const alreadyAtPharmacy = function (row) {
      const st = row.querySelector('[data-dispense-status]');
      const key = st ? String(st.getAttribute('data-dispense-status') || '') : '';
      if (!row.dataset.rxId || ['dispensed', 'partially_dispensed', 'sent'].indexOf(key) === -1) return false;
      // 24 Nov 2026: a sent (not yet dispensed) medicine whose posologie was changed IS sent again, so the pharmacy's
      // posologies line is updated (ncd_orders_bridge.php updates the existing order; no second order is created).
      if (key === 'sent') {
        const pz = row.querySelector('.med-posologie-input');
        if (pz && String(pz.value || '').trim() !== String(row.dataset.posologie || '').trim()) return false;
      }
      return true;
    };
    const rows = Array.from(visitList.querySelectorAll('.med-row')).filter(function (row) { return !alreadyAtPharmacy(row); });
    if (!rows.length) {
      const msg = 'Nothing new to send — every medicine in today\u2019s plan is already at the pharmacy.';
      if (preview) { preview.classList.remove('empty'); preview.textContent = msg; }
      window.alert(msg);
      return;
    }

    // Posologie is required. This used to fail QUIETLY: the send stopped and a
    // single line appeared in the preview box, which is easy to miss — the nurse
    // pressed "Send to pharmacy", nothing reached Medisoft, and nothing said why.
    // Now the blocked medicines are named, their field is marked, and the message
    // is put in front of the user.
    const missingRows = rows.filter(function (row) {
      const pos = row.querySelector('.med-posologie-input');
      return !String(pos && pos.value || '').trim();
    });
    if (missingRows.length) {
      const names = missingRows.map(function (row) {
        return row.dataset.drugName || (row.querySelector('.med-main b') || {}).textContent || 'medicine';
      });
      missingRows.forEach(function (row) {
        const i = row.querySelector('.med-posologie-input');
        if (!i) return;
        i.style.borderColor = '#dc2626';
        i.style.background = '#fef2f2';
        i.setAttribute('title', 'Posologie is required before sending to pharmacy');
        if (!i.dataset.clearBound) {
          i.dataset.clearBound = '1';
          i.addEventListener('input', function () {
            if (String(i.value || '').trim()) { i.style.borderColor = '#cbd5e1'; i.style.background = '#fff'; }
          });
        }
      });
      const msg = 'Not sent to pharmacy — Posologie is required.\n\nMissing for: ' + names.join(', ')
        + '\n\nType how the medicine is taken (for example "1 tablet once daily") next to each medicine, then send again.';
      if (preview) { preview.classList.remove('empty'); preview.textContent = msg; }
      window.alert(msg);
      const posInput = missingRows[0].querySelector('.med-posologie-input');
      if (posInput) { posInput.focus(); posInput.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
      return;
    }

    // 24 Nov 2026: do not send a medicine the pharmacy cannot give - out of stock, zero, or a
    // quantity that would take the pharmacy stock below 0. Checked here against the live stock
    // (only where it comes from the pharmacy itself) and again on the server, which has the last word.
    const stockBlocked = [];
    const stockNeed = {};
    const stockRows = rows.filter(function (row) {
      const name = row.dataset.drugName || (row.querySelector('.med-main b') || {}).textContent || '';
      const r = realStock(name);
      if (!r || r.source !== 'medisoft') return true;            // stock unknown here: the server decides
      const qty = intOrNull(row.dataset.qty) || intOrNull(row.dataset.duration) || 0;
      const key = String(name).toLowerCase();
      const need = (stockNeed[key] || 0) + qty;                   // same medicine twice in the plan adds up
      const onHand = Number(r.onHand || 0);
      if (onHand > 0 && onHand - need >= 0) { stockNeed[key] = need; return true; }
      const why = onHand <= 0
        ? (name + ' \u2014 out of stock (' + onHand + ' in stock)')
        : (name + ' \u2014 only ' + onHand + ' in stock, ' + qty + ' prescribed');
      stockBlocked.push(why);
      markOutOfStock(row, why);
      return false;
    });
    if (stockBlocked.length && !stockRows.length) {
      const msg = 'Not sent to pharmacy \u2014 not enough stock:\n\u2022 ' + stockBlocked.join('\n\u2022 ')
        + '\n\nLower the quantity, choose another medicine, or ask the pharmacy to restock.';
      if (preview) { preview.classList.remove('empty'); preview.textContent = msg; }
      window.alert(msg);
      return;
    }
    rows.length = 0; Array.prototype.push.apply(rows, stockRows);

    // Only send rows not already persisted (prevents duplicates + lets close skip them).
    if (!canSave) {
      // Backend off / no patient: keep the prior cosmetic behaviour.
      rows.forEach(function (row) {
        const status = row.querySelector('[data-dispense-status]');
        if (!status) return;
        status.className = 'dispense-status pending';
        status.setAttribute('data-dispense-status', 'pending');
        status.textContent = 'Pending dispensing';
      });
      if (preview) { preview.classList.remove('empty'); preview.textContent = 'Open a patient with the backend on to persist prescriptions.'; }
      return;
    }

    if (sendPharmacyBtn) { sendPharmacyBtn.disabled = true; sendPharmacyBtn.textContent = 'Sending...'; }
    const incomplete = [];   // required data missing — the nurse must fix these
    const failures = [];     // reached Medisoft but was rejected / not mapped
    const tasks = rows.map(function (row) {
      const status = row.querySelector('[data-dispense-status]');
      const drugName = row.dataset.drugName || 'Unknown';
      if (status) { status.textContent = 'Sending...'; }
      return Promise.resolve(savePrescription(rowToRxPayload(row))).then(function (res) {
        if (res && res.ok && res.id) {
          row.dataset.rxId = res.id;
          if (res.encounter_id && window.currentCarePatient) window.currentCarePatient.encounterId = res.encounter_id;
          
          // Check Medisoft push result
          var mStatus = res.medisoft && res.medisoft.status;
          var mMsg = res.medisoft && res.medisoft.message;
          var mReason = res.medisoft && res.medisoft.reason;
          // The column is already headed "Pharmacy status", so the labels say what
          // happened, not where it went: "Medisoft" is our plumbing, not something
          // the nurse acts on. The detail stays on hover.
          var statusText = 'Sent to Pharmacy';
          var statusKey = 'pending';
          var statusClass = 'dispense-status pending';
          var hint = '';
          
          if (mStatus === 'success') {
            statusText = 'Sent to Pharmacy';
            statusKey = 'sent';
            statusClass = 'dispense-status dispensed';
            hint = 'Order posted to the pharmacy (Medisoft fiche MUSA)';
          } else if (mStatus === 'exists') {
            statusText = 'Already sent';
            statusKey = 'sent';
            statusClass = 'dispense-status dispensed';
            hint = 'Already on the pharmacy fiche for today - no second order was created.';
          } else if (mStatus === 'skip') {
            statusText = 'Not sent';
            statusKey = 'not-sent';
            statusClass = 'dispense-status pending';
            hint = '⚠ ' + (mMsg || mReason || 'This medicine did not match a pharmacy product.');
          } else if (mStatus === 'invalid') {
            // Something required is missing (posology, quantity/duration). Say so
            // plainly instead of sending invented instructions to the pharmacy.
            statusText = 'Incomplete';
            statusKey = 'not-sent';
            statusClass = 'dispense-status not-sent';
            hint = '⚠ ' + (mMsg || 'Complete the prescription before sending.');
            incomplete.push(drugName + ' — ' + (mMsg || 'incomplete'));
          } else if (mStatus === 'out_of_stock') {
            statusText = 'Out of stock';
            statusKey = 'not-sent';
            statusClass = 'dispense-status not-sent';
            hint = '\u26a0 ' + (mMsg || 'Not enough stock in the pharmacy.');
            stockBlocked.push(drugName + ' \u2014 ' + (mMsg || 'not enough stock'));
          } else if (mStatus === 'error') {
            statusText = 'Send failed';
            statusKey = 'not-sent';
            statusClass = 'dispense-status not-sent';
            hint = '✖ ' + (mMsg || 'Could not send this to the pharmacy.');
            failures.push(drugName + ' — ' + (mMsg || 'error posting to Medisoft'));
          } else if (mStatus === 'skip') {
            failures.push(drugName + ' — ' + (mMsg || mReason || 'not posted to Medisoft'));
          }
          
          if (status) {
            status.className = statusClass;
            // Keyed by state, not by the label text, so rewording a badge cannot
            // change the value other code matches on.
            status.setAttribute('data-dispense-status', statusKey);
            status.textContent = statusText;
            status.title = hint;
          }
          const removeBtn = row.querySelector('button[data-remove-draft]');
          if (removeBtn) removeBtn.remove();
          addDispenseControl(row); // nurse can dispense from kit now that it's saved
          return true;
        }
        if (status) { status.className = 'dispense-status not-sent'; status.textContent = 'Not saved'; }
        return false;
      }).catch(function () {
        if (status) { status.className = 'dispense-status not-sent'; status.textContent = 'Not saved'; }
        return false;
      });
    });

    Promise.all(tasks).then(function (results) {
      const saved = results.filter(Boolean).length;
      const failed = results.length - saved;
      var previewText = '';
      var stockText = stockBlocked.length
        ? ('Not sent \u2014 not enough stock:\n\u2022 ' + stockBlocked.join('\n\u2022 ')
           + '\nLower the quantity, choose another medicine, or ask the pharmacy to restock.')
        : '';
      if (stockText) {
        previewText = stockText;
        if (incomplete.length) previewText += '\n\nAlso please complete:\n\u2022 ' + incomplete.join('\n\u2022 ');
        if (failures.length) previewText += '\n\nAlso not posted to Medisoft:\n\u2022 ' + failures.join('\n\u2022 ');
        window.alert(previewText);
      } else if (incomplete.length) {
        // Clearest, most actionable message first: what the nurse must complete.
        previewText = 'Not sent — please complete:\n• ' + incomplete.join('\n• ');
        if (failures.length) previewText += '\n\nAlso not posted to Medisoft:\n• ' + failures.join('\n• ');
        window.alert(previewText);
      } else if (failures.length) {
        previewText = saved + ' saved; these did NOT reach Medisoft:\n• ' + failures.join('\n• ');
        window.alert(previewText);
      } else if (failed) {
        previewText = saved + ' sent to pharmacy; ' + failed + ' could not be sent.\n\nHover the "Not sent" or "Send failed" label on a row for the reason.';
      } else {
        previewText = 'Sent ' + saved + ' medicine(s) to pharmacy. Check Medisoft fiche MUSA to confirm they were posted.';
      }
      if (preview) {
        preview.classList.remove('empty');
        preview.textContent = previewText;
      }
    }).then(function () {
      if (sendPharmacyBtn) { sendPharmacyBtn.disabled = false; sendPharmacyBtn.textContent = 'Send to pharmacy'; }
    });
  }

  if (addBtn) addBtn.addEventListener('click', addMedicationToVisit);
  if (sendPharmacyBtn) sendPharmacyBtn.addEventListener('click', sendMedicationToPharmacy);
  document.addEventListener('click', function (e) {
    if (!e.target.closest('#pane-c-medication .med-search-wrap')) resultsBox?.classList.remove('open');
  });

  // ---- Counselling notes: load on open, persist with the Save button ----
  const counsellingInput = pane.querySelector('#medCounsellingNotes');
  const saveCounsellingBtn = pane.querySelector('#saveCounsellingBtn');
  const counsellingStatus = pane.querySelector('#counsellingSaveStatus');
  function loadCounselling() {
    if (!counsellingInput) return;
    if (counsellingStatus) counsellingStatus.textContent = '';
    const p = window.currentCarePatient || {};
    if (typeof fetchCounsellingNote !== 'function' || !(p.id || p.code)) { counsellingInput.value = ''; return; }
    Promise.resolve(fetchCounsellingNote(p)).then(function (res) {
      counsellingInput.value = (res && res.counselling_note) || '';
      if (res && res.encounter_id && window.currentCarePatient && !window.currentCarePatient.encounterId) {
        window.currentCarePatient.encounterId = res.encounter_id;
      }
    }).catch(function () {});
  }
  window.loadCareCounselling = loadCounselling;
  if (saveCounsellingBtn) {
    saveCounsellingBtn.addEventListener('click', function () {
      const p = window.currentCarePatient || {};
      if (typeof saveCounsellingNote !== 'function' || !(p.id || p.code)) {
        if (counsellingStatus) { counsellingStatus.textContent = 'Open a patient first.'; counsellingStatus.style.color = '#b91c1c'; }
        return;
      }
      saveCounsellingBtn.disabled = true;
      if (counsellingStatus) { counsellingStatus.textContent = 'Saving…'; counsellingStatus.style.color = '#64748b'; }
      Promise.resolve(saveCounsellingNote({
        patient_id: p.id || null, patient_code: p.code || null,
        encounter_id: p.encounterId || null,
        counselling_note: counsellingInput ? counsellingInput.value.trim() : ''
      })).then(function (res) {
        const ok = res && res.ok;
        if (ok && res.encounter_id && window.currentCarePatient) window.currentCarePatient.encounterId = res.encounter_id;
        if (counsellingStatus) { counsellingStatus.textContent = ok ? 'Saved ✓' : (res && res.error ? res.error : 'Could not save'); counsellingStatus.style.color = ok ? '#15803d' : '#b91c1c'; }
      }).catch(function () {
        if (counsellingStatus) { counsellingStatus.textContent = 'Could not save'; counsellingStatus.style.color = '#b91c1c'; }
      }).then(function () { saveCounsellingBtn.disabled = false; });
    });
    // Clear the "saved" hint once the nurse edits again.
    if (counsellingInput) counsellingInput.addEventListener('input', function () { if (counsellingStatus) counsellingStatus.textContent = ''; });
  }

  updatePreview();
})();


/* Consumables: quick-add chips + per-visit usage (decrements stock), with an
   auto-suggested bundle when an injectable medicine is in today's plan. */
/* Consumables — shared factory used by BOTH the Medication tab (injection items)
   and the Lab Tests tab (sampling/reagent items). One encounter-level record set
   and one stock ledger are shared; each tab just shows category-relevant chips and
   its own context auto-suggest. */
(function initConsumablesModules() {
  if (!document.getElementById('pane-c-medication')) return;

  const reloaders = [];
  function refreshAll() { reloaders.forEach(function (fn) { try { fn(); } catch (e) {} }); }
  function el(id) { return document.getElementById(id); }
  function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]; }); }
  function chipColor(s) { return s === 'critical' ? '#b91c1c' : s === 'low' ? '#b45309' : '#15803d'; }
  function patient() { return window.currentCarePatient || {}; }

  // Injections implied by today's plan (doses/day × duration of injectables).
  function injectionsInPlan() {
    const rows = Array.prototype.slice.call(document.querySelectorAll('#visitMedicationList .prescribed-med-row'));
    let total = 0;
    rows.forEach(function (r) {
      const form = (r.dataset.form || '').toLowerCase(), name = (r.dataset.drugName || '').toLowerCase();
      if (form.indexOf('inject') === -1 && name.indexOf('insulin') === -1) return;
      const f = (r.dataset.freq || '').toLowerCase();
      let perDay = 1;
      if (f.indexOf('three') > -1 || f.indexOf('3') > -1) perDay = 3;
      else if (f.indexOf('twice') > -1 || f.indexOf('two') > -1 || f.indexOf('2') > -1) perDay = 2;
      let dur = parseInt(r.dataset.duration, 10); if (isNaN(dur) || dur < 1) dur = 30;
      total += perDay * dur;
    });
    return total;
  }

  function setupConsumables(cfg) {
    const chipsBox = el(cfg.chipsId), listBox = el(cfg.listId);
    if (!chipsBox || !listBox) return null;
    const qtyInput = el(cfg.qtyId), statusEl = el(cfg.statusId), suggestBox = el(cfg.suggestId),
      openBtn = el(cfg.openBtnId), closeBtn = el(cfg.closeBtnId), overlay = el(cfg.modalId),
      badge = el(cfg.badgeId), trigHint = el(cfg.hintId), selectedEl = el(cfg.selectedId),
      confirmBtn = el(cfg.confirmId), searchInput = el(cfg.searchId);
    let selected = null, catalog = [], catByName = {}, searchTimeout = null;

    function setStatus(msg, ok) { if (statusEl) { statusEl.textContent = msg || ''; statusEl.style.color = ok === true ? '#15803d' : ok === false ? '#b91c1c' : '#64748b'; } }
    function updateBadge(n) { if (!badge) return; if (n > 0) { badge.style.display = ''; badge.textContent = n; } else { badge.style.display = 'none'; } }
    function openModal() { refreshSuggestion(); if (overlay) overlay.style.display = 'flex'; }
    function closeModal() { if (overlay) overlay.style.display = 'none'; }

    function loadCatalog() {
      if (chipsBox) chipsBox.innerHTML = '<span style="font-size:12px;color:#94a3b8;">Type to search for a consumable...</span>';
      return Promise.resolve();
    }

    function renderChips(filter) {
      const q = String(filter != null ? filter : (searchInput ? searchInput.value : '')).toLowerCase().trim();
      if (!q) {
        if (chipsBox) chipsBox.innerHTML = '<span style="font-size:12px;color:#94a3b8;">Type to search for a consumable...</span>';
        return;
      }
      
      if (chipsBox) chipsBox.innerHTML = '<span style="font-size:12px;color:#94a3b8;">Searching...</span>';
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(function() {
        if (typeof fetchConsumableCatalog !== 'function') return;
        fetchConsumableCatalog(cfg.categories, q).then(function (rows) {
          catalog = rows || [];
          catalog.forEach(function (c) { catByName[String(c.consumable_name).toLowerCase()] = c; });
          
          if (!catalog.length) { chipsBox.innerHTML = '<span style="font-size:12px;color:#94a3b8;">No matching consumable.</span>'; return; }
          chipsBox.innerHTML = catalog.map(function (c) {
            const out = c.on_hand <= 0;
            const isSel = selected && selected.consumable_id === c.consumable_id;
            return '<button type="button" class="consumable-chip" data-cid="' + c.consumable_id + '" title="On hand: ' + Math.round(c.on_hand) + ' ' + esc(c.unit || '') + '"' +
              ' style="font-size:12px;padding:3px 9px;border:1px solid ' + (isSel ? '#1d4ed8' : '#e2e8f0') + ';border-radius:14px;background:' + (isSel ? '#eff6ff' : '#fff') + ';cursor:pointer;' + (out ? 'opacity:.45;' : '') + '">' +
              esc(c.consumable_name) + ' <span style="color:' + chipColor(c.status) + ';">●' + Math.round(c.on_hand) + '</span></button>';
          }).join('');
          chipsBox.querySelectorAll('.consumable-chip').forEach(function (b) {
            b.addEventListener('click', function () { selectConsumable(Number(b.getAttribute('data-cid')), b); });
          });
        }).catch(function() {
            if (chipsBox) chipsBox.innerHTML = '<span style="font-size:12px;color:#b91c1c;">Error searching.</span>';
        });
      }, 300);
    }

    function smartDefault(c) {
      if (cfg.injectionSmart) {
        const injItems = ['insulin syringe', 'needle', 'alcohol swab'];
        if (injItems.indexOf(String(c.consumable_name).toLowerCase()) > -1) { const inj = injectionsInPlan(); if (inj > 0) return inj; }
      }
      return c.default_qty || 1;
    }

    function selectConsumable(cid, btn) {
      const c = catalog.find(function (x) { return x.consumable_id === cid; });
      if (!c) return;
      selected = c;
      chipsBox.querySelectorAll('.consumable-chip').forEach(function (x) { x.style.borderColor = '#e2e8f0'; x.style.background = '#fff'; });
      if (btn) { btn.style.borderColor = '#1d4ed8'; btn.style.background = '#eff6ff'; }
      if (qtyInput) { qtyInput.disabled = false; qtyInput.value = smartDefault(c); }
      if (confirmBtn) { confirmBtn.disabled = false; confirmBtn.textContent = 'Add ' + c.consumable_name; }
      if (selectedEl) {
        const inj = (cfg.injectionSmart && ['insulin syringe', 'needle', 'alcohol swab'].indexOf(String(c.consumable_name).toLowerCase()) > -1 && injectionsInPlan() > 0);
        selectedEl.style.color = '#334155';
        selectedEl.textContent = c.consumable_name + ' (' + (c.unit || 'unit') + ') · ' + Math.round(c.on_hand) + ' in stock' + (inj ? ' · suggested = injections in plan' : '');
      }
      setStatus('');
    }

    function resetSelection() {
      selected = null;
      if (qtyInput) { qtyInput.value = ''; qtyInput.disabled = true; }
      if (confirmBtn) { confirmBtn.disabled = true; confirmBtn.textContent = 'Add'; }
      if (selectedEl) { selectedEl.textContent = 'Pick an item above…'; selectedEl.style.color = '#94a3b8'; }
    }

    function addConsumable(cid, qtyOverride) {
      const c = catalog.find(function (x) { return x.consumable_id === cid; });
      if (!c) return;
      const p = patient();
      if (typeof saveConsumable !== 'function' || !(p.id || p.code)) { setStatus('Open a patient first.', false); return; }
      let qty = (qtyOverride != null) ? qtyOverride : (qtyInput && qtyInput.value ? parseInt(qtyInput.value, 10) : (c.default_qty || 1));
      if (!qty || qty < 1) qty = c.default_qty || 1;
      if (c.reorder_level != null && qty > Math.round(c.on_hand)) { setStatus('Only ' + Math.round(c.on_hand) + ' ' + (c.unit || '') + ' of ' + c.consumable_name + ' in stock.', false); return; }
      setStatus('Saving...');
      Promise.resolve(saveConsumable({ patient_id: p.id || null, patient_code: p.code || null, encounter_id: p.encounterId || null, consumable_id: cid, quantity: qty })).then(function (res) {
        if (res && res.ok) {
          if (res.encounter_id && window.currentCarePatient) window.currentCarePatient.encounterId = res.encounter_id;
          setStatus('Added ' + qty + ' ' + (c.unit || '') + ' ' + c.consumable_name + ' ✓', true);
          resetSelection();
          refreshAll(); // keep both tabs (lists/badges/stock) in sync
          return;
        }
        const avail = (res && res.available != null) ? (' Only ' + Math.round(res.available) + ' in stock.') : '';
        setStatus((res && res.error ? res.error : 'Could not add.') + avail, false);
      }).catch(function () { setStatus('Could not add (network error).', false); });
    }

    function loadRecorded() {
      if (typeof fetchEncounterConsumables !== 'function') return Promise.resolve();
      const p = patient();
      if (!(p.id || p.code)) { renderList([]); return Promise.resolve(); }
      return Promise.resolve(fetchEncounterConsumables(p)).then(function (res) {
        if (res && res.encounter_id && window.currentCarePatient && !window.currentCarePatient.encounterId) window.currentCarePatient.encounterId = res.encounter_id;
        renderList((res && res.data) || []);
      }).catch(function () {});
    }

    function renderList(rows) {
      updateBadge(rows.length);
      if (!rows.length) { listBox.innerHTML = '<div class="empty-state-small">No consumables recorded.</div>'; return; }
      listBox.innerHTML = rows.map(function (r) {
        return '<div class="consumable-row" data-ecid="' + r.id + '" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:3px 0;border-bottom:1px solid #f1f5f9;">' +
          '<span style="font-size:13px;">' + esc(r.consumable_name) + ' <b>×' + (0 + Number(r.quantity)) + '</b> <span style="color:#94a3b8;">' + esc(r.unit || '') + '</span></span>' +
          '<button type="button" class="rm-consumable" title="Remove (restores stock)" style="border:none;background:none;color:#b91c1c;cursor:pointer;font-size:16px;line-height:1;">×</button>' +
          '</div>';
      }).join('');
      listBox.querySelectorAll('.rm-consumable').forEach(function (b) {
        b.addEventListener('click', function () {
          const row = b.closest('.consumable-row'); const id = row && row.getAttribute('data-ecid');
          if (!id || typeof voidConsumable !== 'function') return;
          b.disabled = true;
          Promise.resolve(voidConsumable(id)).then(function () { refreshAll(); }).catch(function () { b.disabled = false; });
        });
      });
    }

    function refreshSuggestion() {
      if (!suggestBox) return;
      const present = !!(cfg.suggest && cfg.suggest.detect && cfg.suggest.detect());
      const bundle = (cfg.suggest && cfg.suggest.bundle) || [];
      if (trigHint) trigHint.textContent = present ? (cfg.suggest.hint || '') : '';
      if (!present) { suggestBox.style.display = 'none'; suggestBox.innerHTML = ''; return; }
      suggestBox.style.display = '';
      suggestBox.innerHTML = '<span style="font-size:12px;color:#b45309;">' + esc(cfg.suggest.label || 'Suggested') + ': ' + esc(bundle.join(', ')) + '</span> ' +
        '<button type="button" class="cons-bundle-btn btn btn-blue" style="padding:2px 8px;font-size:12px;">Add bundle</button>';
      const bb = suggestBox.querySelector('.cons-bundle-btn');
      if (bb) bb.addEventListener('click', function () {
        bundle.forEach(function (nm) { const c = catByName[nm.toLowerCase()]; if (c) addConsumable(c.consumable_id, smartDefault(c)); });
      });
    }

    if (searchInput) searchInput.addEventListener('input', function () { renderChips(searchInput.value); });
    if (confirmBtn) confirmBtn.addEventListener('click', function () {
      if (!selected) { setStatus('Pick an item first.', false); return; }
      const q = qtyInput ? parseInt(qtyInput.value, 10) : 0;
      addConsumable(selected.consumable_id, (!q || q < 1) ? smartDefault(selected) : q);
    });
    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (overlay) overlay.addEventListener('click', function (e) { if (e.target === overlay) closeModal(); });

    function reloadData() { return loadCatalog().then(loadRecorded).then(refreshSuggestion); }
    function resetUi() { closeModal(); resetSelection(); if (searchInput) searchInput.value = ''; }
    reloaders.push(reloadData);
    loadCatalog();
    return { reloadData: reloadData, resetUi: resetUi, refreshSuggestion: refreshSuggestion };
  }

  const med = setupConsumables({
    openBtnId: 'openConsumablesBtn', closeBtnId: 'closeConsumablesBtn', modalId: 'consumablesModal',
    chipsId: 'consumableChips', listId: 'consumableList', qtyId: 'consumableQty', statusId: 'consumableStatus',
    suggestId: 'consumableSuggest', badgeId: 'consumableCountBadge', hintId: 'consumableSuggestHint',
    selectedId: 'consumableSelected', confirmId: 'addConsumableConfirmBtn', searchId: 'consumableSearchInput',
    categories: 'injection,general', injectionSmart: true,
    suggest: {
      detect: function () { return Array.prototype.some.call(document.querySelectorAll('#visitMedicationList .prescribed-med-row'), function (r) { const f = (r.dataset.form || '').toLowerCase(), n = (r.dataset.drugName || '').toLowerCase(); return f.indexOf('inject') > -1 || n.indexOf('insulin') > -1; }); },
      bundle: ['Insulin syringe', 'Needle', 'Alcohol swab'], hint: '💉 syringe/needle/swab suggested', label: '💉 Injectable in plan — suggested'
    }
  });

  const lab = setupConsumables({
    openBtnId: 'labOpenConsumablesBtn', closeBtnId: 'labCloseConsumablesBtn', modalId: 'labConsumablesModal',
    chipsId: 'labConsumableChips', listId: 'labConsumableList', qtyId: 'labConsumableQty', statusId: 'labConsumableStatus',
    suggestId: 'labConsumableSuggest', badgeId: 'labConsumableCountBadge', hintId: 'labConsumableSuggestHint',
    selectedId: 'labConsumableSelected', confirmId: 'labAddConsumableConfirmBtn', searchId: 'labConsumableSearchInput',
    categories: 'sampling,reagent,general', injectionSmart: false,
    suggest: {
      detect: function () { return document.querySelectorAll('#nurseRapidResultsList .nurse-rapid-chip').length > 0; },
      bundle: ['Lancet', 'Glucose test strip', 'Alcohol swab'], hint: '🩸 lancet/strip/swab suggested', label: '🩸 Point-of-care test — suggested'
    }
  });

  window.loadCareConsumables = function () { if (med) med.resetUi(); if (lab) lab.resetUi(); refreshAll(); };
  window.refreshConsumableSuggestion = function () { if (med) med.refreshSuggestion(); if (lab) lab.refreshSuggestion(); };
})();

/* Diagnosis tab: ICD-11 selection preview and visit diagnosis list */
(function initCareDiagnosisTab() {
  const pane = document.getElementById('pane-c-diagnosis');
  if (!pane) return;

  const searchBox = pane.querySelector('[data-icd11-search]');
  const codeInput = pane.querySelector('#icd11-code');
  const titleInput = pane.querySelector('#icd11-title');
  const visibleInput = pane.querySelector('#icd11-search');
  const statusSelect = pane.querySelector('#diagnosisStatus');
  const severitySelect = pane.querySelector('#diagnosisSeverity');
  const onsetInput = pane.querySelector('#diagnosisOnsetDate');
  const preview = pane.querySelector('#diagnosisSelectionPreview');
  const addBtn = pane.querySelector('#addDiagnosisBtn');
  const visitList = pane.querySelector('#todayDiagnosisList');
  const classifyValue = pane.querySelector('#diagnosisClassifyValue');

  // Default the onset/noted date to today (no stale hardcoded value).
  if (onsetInput && !onsetInput.value) {
    try { onsetInput.value = localTodayIso(); } catch (_) {}
  }

  // NCD catalog ICD-11 codes — used ONLY to show the nurse the automatic
  // classification. The nurse never decides chronic vs acute; the backend
  // always determines it from the catalog. New NCDs are added to the catalog.
  var ncdIcdSet = null;
  (function loadNcdCatalog() {
    try {
      fetch('api/catalogs.php?type=conditions', { headers: { Accept: 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var conds = (j && j.data && j.data.conditions) || [];
          ncdIcdSet = new Set(conds.map(function (c) { return String(c.icd11_code || '').toUpperCase(); }).filter(Boolean));
          updateClassifyIndicator();
        }).catch(function () {});
    } catch (_) {}
  })();
  function updateClassifyIndicator() {
    if (!classifyValue) { return; }
    var sel = selectedDiagnosis();
    if (!sel) {
      classifyValue.textContent = '— select a diagnosis';
      classifyValue.className = 'diagnosis-classify-value';
      return;
    }
    if (ncdIcdSet == null) { return; } // catalog not loaded yet
    var isNcd = ncdIcdSet.has(String(sel.code).toUpperCase());
    classifyValue.textContent = isNcd
      ? 'Chronic NCD — added to the problem list (recurs every visit)'
      : 'Acute — recorded for this visit only';
    classifyValue.className = 'diagnosis-classify-value ' + (isNcd ? 'is-chronic' : 'is-acute');
  }

  function selectedDiagnosis() {
    const code = String(codeInput?.value || '').trim();
    const title = String(titleInput?.value || '').trim();
    return code && title ? { code: code, title: title } : null;
  }

  function updatePreview() {
    const selected = selectedDiagnosis();
    if (!preview) return;
    if (!selected) {
      preview.classList.add('empty');
      preview.innerHTML = '<span>Search and select a diagnosis to preview what will be added.</span>';
      if (addBtn) addBtn.disabled = true;
      return;
    }
    const status = statusSelect?.value || 'Active';
    const severity = severitySelect?.value || 'Not specified';
    const onset = onsetInput?.value || 'today';
    preview.classList.remove('empty');
    preview.innerHTML = '<div><b>' + selected.code + ' — ' + selected.title + '</b><span>' + status + ' · ' + severity + ' · ' + onset + '</span></div>';
    if (addBtn) addBtn.disabled = false;
  }

  // BP-driven diagnosis suggestion: when there's no HTN diagnosis yet and the latest
  // BP is elevated, propose Hypertension with the protocol-correct status (Suspected
  // for 140–159/90–99, Active for ≥160/100). One tap records it via addDiagnosis().
  function renderDiagnosisSuggestion(sys, dia, htnStatus) {
    var slot = document.getElementById('diagnosisSuggestionSlot');
    if (!slot) return;
    if (htnStatus || sys == null || dia == null || (sys < 140 && dia < 90)) {
      slot.innerHTML = ''; slot.style.display = 'none'; return;
    }
    var severe = (sys >= 160 || dia >= 100);
    var status = severe ? 'Active' : 'Suspected';
    var msg = severe
      ? 'BP ' + sys + '/' + dia + ' (≥160/100) — confirm Hypertension and start treatment.'
      : 'BP ' + sys + '/' + dia + ' (140–159/90–99) — record as Suspected; lifestyle + recheck in 2 weeks before treating.';
    slot.style.display = '';
    slot.innerHTML =
      '<div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 10px;border:1px solid #bcdcff;background:#eef6ff;border-radius:12px;font-size:12px">'
      + '<b style="color:#185fa5">Suggested diagnosis</b>'
      + '<span style="flex:1;min-width:160px">' + msg + '</span>'
      + '<button type="button" id="dxSuggestBtn" class="btn btn-mini" style="border-color:#185fa5;color:#185fa5;white-space:nowrap">+ Hypertension (' + status + ')</button>'
      + '</div>';
    var btn = document.getElementById('dxSuggestBtn');
    if (btn) btn.addEventListener('click', function () {
      if (codeInput) codeInput.value = 'BA00';
      if (titleInput) titleInput.value = 'Hypertension';
      if (visibleInput) visibleInput.value = 'BA00 — Hypertension';
      if (statusSelect) statusSelect.value = status;
      if (typeof updatePreview === 'function') updatePreview();
      addDiagnosis();
      window.currentCarePatient = window.currentCarePatient || {};
      window.currentCarePatient.htnStatus = (status === 'Active') ? 'active' : 'suspected';
      if (typeof window.refreshMedicationProtocol === 'function') window.refreshMedicationProtocol();
      slot.innerHTML = ''; slot.style.display = 'none';
    });
  }
  window.renderDiagnosisSuggestion = renderDiagnosisSuggestion;

  function addDiagnosis() {
    const selected = selectedDiagnosis();
    if (!selected || !visitList) return;
    const status = statusSelect?.value || 'Active';
    const severity = severitySelect?.value || 'Not specified';
    const onset = onsetInput?.value || 'today';

    const empty = visitList.querySelector('.empty-state-small');
    if (empty) empty.remove();

    const item = document.createElement('div');
    item.className = 'visit-diagnosis-item';
    // Structured data so the close payload reads exact values (status enum,
    // severity, onset) instead of re-parsing the display text.
    item.dataset.icd11Code = selected.code;
    item.dataset.diagnosisTitle = selected.title;
    item.dataset.diagnosisStatus = status;
    item.dataset.severity = (severity && severity !== 'Not specified') ? severity : '';
    item.dataset.onsetDate = (onset && onset !== 'today') ? onset : '';
    item.innerHTML = '<div class="diagnosis-code">' + selected.code + '</div>' +
      '<div class="diagnosis-main"><b>' + selected.title + '</b><span>' + status + ' · ' + severity + ' · ' + onset + '</span></div>' +
      '<button type="button" class="mini-remove" aria-label="Remove diagnosis">×</button>';
    item.querySelector('.mini-remove').addEventListener('click', function () {
      // If it was persisted live, void it in the DB too (soft-delete).
      if (item.dataset.dxId && typeof voidDiagnosis === 'function') {
        try { voidDiagnosis(item.dataset.dxId, 'removed during visit'); } catch (e) {}
      }
      item.remove();
      refreshConditionFromVisitDiagnoses();
      if (!visitList.children.length) visitList.innerHTML = '<div class="empty-state-small">No new diagnosis added during this visit yet.</div>';
    });
    visitList.appendChild(item);
    refreshConditionFromVisitDiagnoses();

    // Persist immediately (don't wait for encounter close) so a new diagnosis is
    // saved the moment it's added — survives closing the modal without finalizing.
    const cp = window.currentCarePatient || {};
    if (typeof saveDiagnosis === 'function' && (cp.id || cp.code)) {
      const meta = item.querySelector('.diagnosis-main span');
      const body = {
        patient_id: cp.id || null,
        patient_code: cp.code || null,
        encounter_id: cp.encounterId || null,
        icd11_code: selected.code || null,
        diagnosis_title: selected.title,
        diagnosis_status: status,
        severity: item.dataset.severity || null,
        onset_date: item.dataset.onsetDate || null
      };
      // Note: is_chronic is intentionally NOT sent. The backend always classifies
      // chronic vs acute from the NCD catalog — the nurse never decides it.
      Promise.resolve(saveDiagnosis(body)).then(function (res) {
        if (res && res.id) {
          item.dataset.dxId = res.id;
          item.dataset.persisted = '1';
          if (res.encounter_id && window.currentCarePatient) {
            window.currentCarePatient.encounterId = res.encounter_id;
          }
        } else if (res && res.ok === false) {
          if (meta) meta.textContent += ' · not saved';
        }
      }).catch(function () { if (meta) meta.textContent += ' · not saved'; });
    } else if (!(cp.id || cp.code)) {
      const meta = item.querySelector('.diagnosis-main span');
      if (meta) meta.textContent += ' · open a patient to save';
    }

    if (visibleInput) visibleInput.value = '';
    if (codeInput) codeInput.value = '';
    if (titleInput) titleInput.value = '';
    if (searchBox) searchBox.classList.remove('has-selection');
    updatePreview();
  }

  function refreshConditionFromVisitDiagnoses() {
    if (!visitList || typeof window.updateCareConditionHeader !== 'function') return;
    var items = Array.prototype.slice.call(visitList.querySelectorAll('.visit-diagnosis-item'));
    if (!items.length) return;
    var active = [];
    var all = [];
    items.forEach(function (it) {
      var titleEl = it.querySelector('.diagnosis-main b');
      var title = String((titleEl && titleEl.textContent) || it.dataset.diagnosisTitle || '').trim();
      if (!title) return;
      var st = String(it.dataset.diagnosisStatus || '').toLowerCase();
      if (all.indexOf(title) === -1) all.push(title);
      if ((st === 'active' || st === 'suspected') && active.indexOf(title) === -1) active.push(title);
    });
    var cond = (active.length ? active : all).join(' + ');
    if (cond) window.updateCareConditionHeader(cond);
  }

  function renderDxItemFromRow(row) {
    if (!visitList || !row) return;
    const status = row.diagnosis_status || 'Active';
    const severity = row.severity || 'Not specified';
    const onset = row.onset_date || 'today';
    const item = document.createElement('div');
    item.className = 'visit-diagnosis-item';
    item.dataset.dxId = row.id || '';
    item.dataset.persisted = row.id ? '1' : '';
    item.dataset.icd11Code = row.icd11_code || '';
    item.dataset.diagnosisTitle = row.diagnosis_title || '';
    item.dataset.diagnosisStatus = status;
    item.dataset.severity = (severity && severity !== 'Not specified') ? severity : '';
    item.dataset.onsetDate = (onset && onset !== 'today') ? onset : '';
    item.innerHTML = '<div class="diagnosis-code">' + (row.icd11_code || '—') + '</div>' +
      '<div class="diagnosis-main"><b>' + (row.diagnosis_title || 'Diagnosis') + '</b><span>' + status + ' · ' + severity + ' · ' + onset + '</span></div>' +
      '<button type="button" class="mini-remove" aria-label="Remove diagnosis">×</button>';
    item.querySelector('.mini-remove').addEventListener('click', function () {
      if (item.dataset.dxId && typeof voidDiagnosis === 'function') {
        try { voidDiagnosis(item.dataset.dxId, 'removed during visit'); } catch (e) {}
      }
      item.remove();
      refreshConditionFromVisitDiagnoses();
      if (!visitList.children.length) visitList.innerHTML = '<div class="empty-state-small">No new diagnosis added during this visit yet.</div>';
    });
    visitList.appendChild(item);
  }

  // Show a one-line warning on the tab when a carried diagnosis did not reach
  // the Medisoft insurance file, so a missing claim line is never silent.
  function renderCarryWarning(warnings) {
    var slot = document.getElementById('dxCarryWarning');
    if (!slot) {
      slot = document.createElement('div');
      slot.id = 'dxCarryWarning';
      slot.style.cssText = 'margin:8px 0;padding:8px 10px;border-radius:8px;font-size:12px;font-weight:600;' +
        'background:#fef3c7;border:1px solid #fcd34d;color:#92400e;display:none;';
      if (visitList && visitList.parentNode) visitList.parentNode.insertBefore(slot, visitList);
    }
    if (!warnings || !warnings.length) { slot.style.display = 'none'; return; }
    slot.style.display = '';
    slot.textContent = '⚠ Not added to the insurance file — ' + warnings.join('; ');
  }

  window.loadCareDiagnoses = async function (patient) {
    if (!visitList) return;
    visitList.innerHTML = '<div class="empty-state-small">Loading diagnoses…</div>';
    if (!patient || (!patient.id && !patient.code)) {
      visitList.innerHTML = '<div class="empty-state-small">No new diagnosis added during this visit yet.</div>';
      return;
    }

    // Carry the chronic NCD problem list into this visit (records it locally and
    // on the Medisoft insurance file) so the nurse never re-types a known
    // condition. Idempotent: safe on every open of the modal.
    // Only once today's vitals exist. Opening a chart must never create an
    // encounter or bill a diagnosis to the patient's insurance file — vitals are
    // the app's proof the patient is actually here. (The endpoint enforces this
    // too; this just avoids a pointless round-trip.)
    var carried = [];
    var vitalsIn = !!(window.__careStepsDone && window.__careStepsDone.vitals) || !!window.__careCurrentVitalId;
    if (vitalsIn && typeof carryForwardDiagnoses === 'function') {
      try {
        var cf = await carryForwardDiagnoses(patient);
        carried = cf.carried || [];
        renderCarryWarning(cf.warnings);
        window.__careCarryDone = true;
      } catch (e) { /* keep the visit usable if the carry-forward fails */ }
    }
    
    // Map previous active diagnoses to "Added during this visit" as requested
    let rows = [];
    let seen = {};
    carried.forEach(function (d) {
      var key = String(d.diagnosis_title || '').toLowerCase().trim();
      if (key && !seen[key]) { rows.push(d); seen[key] = true; }
    });
    if (window.__careOverview && Array.isArray(window.__careOverview.active_diagnoses)) {
        window.__careOverview.active_diagnoses.forEach(function(d) {
           var key = String(d.diagnosis_title || d.diagnosis_name || '').toLowerCase().trim();
           if (key && !seen[key]) {
               rows.push(d);
               seen[key] = true;
           }
        });
    }
    // Also include NCD catalog diagnoses from old cases (Medisoft)
    if (Array.isArray(window.ncdCurrentDiagnoses)) {
        window.ncdCurrentDiagnoses.forEach(function(d) {
           var key = String(d.diagnosis_name || d.diagnosis_title || '').toLowerCase().trim();
           if (key && !seen[key]) {
               // Map NCD diagnosis format to encounter diagnosis format
               rows.push({
                   diagnosis_title: d.diagnosis_name,
                   icd11_code: d.diagnosis_code,
                   diagnosis_status: d.status || 'Active',
                   onset_date: d.diagnosis_date,
                   severity: 'unknown',
                   is_chronic: 1
               });
               seen[key] = true;
           }
        });
    }
    
    visitList.innerHTML = '';
    if (!rows.length) {
      visitList.innerHTML = '<div class="empty-state-small">No new diagnosis added during this visit yet.</div>';
      return;
    }
    rows.forEach(renderDxItemFromRow);
    refreshConditionFromVisitDiagnoses();
    if (typeof window.evaluateCareGates === 'function') window.evaluateCareGates();
  };

  if (searchBox) {
    searchBox.addEventListener('icd11:selected', function () { updateClassifyIndicator(); updatePreview(); });
    searchBox.addEventListener('icd11:cleared', updatePreview);
  }
  [statusSelect, severitySelect, onsetInput].forEach(function (control) {
    if (control) control.addEventListener('change', updatePreview);
  });
  if (addBtn) addBtn.addEventListener('click', addDiagnosis);
  updatePreview();
})();

/* ─────────────────────────────────────────────────────────────────────────────
   Shared vital-sign trend renderer (lightweight SVG).
   Smooth curves, gradient area fills, healthy-range band, out-of-range red
   points, soft y-axis gridlines, emphasised latest point, and hover tooltips.
   Used by BOTH the live-data path (renderTrends) and the in-form preview so the
   two always look identical. cfg:
     { min, max, unit, target:{value,label}|null, band:{lo,hi}|null,
       labels:[str], series:[{ values:[num|null], color, danger:(v)=>bool }],
       isLive:bool }
   ──────────────────────────────────────────────────────────────────────────── */
window.renderTrendChart = function (svg, cfg) {
  if (!svg) return;
  if (typeof svg === 'string') svg = document.getElementById(svg);
  if (!svg) return;
  var SVGNS = 'http://www.w3.org/2000/svg';
  var vb = (svg.getAttribute('viewBox') || '0 0 760 170').split(/\s+/).map(Number);
  var W = vb[2] || 760, H = vb[3] || 170;
  var left = 38, right = W - 12, top = 18, bottom = H - 22;
  var plotW = right - left, plotH = bottom - top;
  var labels = cfg.labels || [], n = labels.length;
  var min = cfg.min, max = cfg.max, span = (max - min) || 1;
  var X = function (i) { return n <= 1 ? left + plotW / 2 : left + i * (plotW / (n - 1)); };
  var Y = function (v) { var t = (v - min) / span; return bottom - Math.max(0, Math.min(1, t)) * plotH; };

  // Smooth path (Catmull-Rom → cubic bezier) through an array of {x,y}.
  function smooth(pts) {
    if (pts.length < 2) return pts.length ? ('M' + pts[0].x + ',' + pts[0].y) : '';
    var d = 'M' + pts[0].x.toFixed(1) + ',' + pts[0].y.toFixed(1);
    for (var i = 0; i < pts.length - 1; i++) {
      var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
      var c1x = p1.x + (p2.x - p0.x) / 6, c1y = p1.y + (p2.y - p0.y) / 6;
      var c2x = p2.x - (p3.x - p1.x) / 6, c2y = p2.y - (p3.y - p1.y) / 6;
      d += ' C' + c1x.toFixed(1) + ',' + c1y.toFixed(1) + ' ' + c2x.toFixed(1) + ',' + c2y.toFixed(1) + ' ' + p2.x.toFixed(1) + ',' + p2.y.toFixed(1);
    }
    return d;
  }

  var uid = 'g' + Math.random().toString(36).slice(2, 8);
  var m = '<defs>';
  (cfg.series || []).forEach(function (s, si) {
    m += '<linearGradient id="' + uid + '_' + si + '" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="' + s.color + '" stop-opacity="0.28"/>' +
      '<stop offset="100%" stop-color="' + s.color + '" stop-opacity="0"/>' +
      '</linearGradient>';
  });
  m += '</defs>';

  // Healthy-range band.
  if (cfg.band) {
    var yHi = Y(cfg.band.hi), yLo = Y(cfg.band.lo);
    m += '<rect class="trend-band" x="' + left + '" y="' + yHi.toFixed(1) + '" width="' + plotW + '" height="' + Math.max(0, yLo - yHi).toFixed(1) + '"/>';
  }

  // Soft horizontal gridlines + y labels (4 ticks).
  for (var t = 0; t <= 3; t++) {
    var val = min + (span * t / 3);
    var gy = Y(val);
    m += '<line class="trend-grid" x1="' + left + '" y1="' + gy.toFixed(1) + '" x2="' + right + '" y2="' + gy.toFixed(1) + '"/>';
    m += '<text class="trend-ytick" x="' + (left - 5) + '" y="' + (gy + 3).toFixed(1) + '" text-anchor="end">' + Math.round(val) + '</text>';
  }

  // Target line.
  if (cfg.target != null && cfg.target.value != null) {
    var tyv = Y(cfg.target.value);
    m += '<line class="trend-target" x1="' + left + '" y1="' + tyv.toFixed(1) + '" x2="' + right + '" y2="' + tyv.toFixed(1) + '"/>';
    if (cfg.target.label) m += '<text class="trend-target-label" x="' + right + '" y="' + (tyv - 4).toFixed(1) + '" text-anchor="end">' + cfg.target.label + '</text>';
  }

  // Series: area fill, smooth line, points (+ invisible hover hit targets).
  (cfg.series || []).forEach(function (s, si) {
    var pts = [];
    s.values.forEach(function (v, i) { if (v != null && !isNaN(v)) pts.push({ x: X(i), y: Y(v), v: v, i: i }); });
    if (!pts.length) return;
    var line = smooth(pts);
    if (pts.length > 1) {
      m += '<path class="trend-area" d="' + line + ' L' + pts[pts.length - 1].x.toFixed(1) + ',' + bottom + ' L' + pts[0].x.toFixed(1) + ',' + bottom + ' Z" fill="url(#' + uid + '_' + si + ')"/>';
    }
    m += '<path class="trend-line" d="' + line + '" stroke="' + s.color + '"/>';
    pts.forEach(function (p) {
      var danger = s.danger ? s.danger(p.v) : false;
      var isLast = p.i === (s.values.length - 1);
      var fill = danger ? '#dc2626' : s.color;
      var r = isLast ? 4.2 : 3;
      if (isLast && cfg.isLive) m += '<circle class="trend-pulse" cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="7" fill="' + fill + '"/>';
      m += '<circle class="trend-pt' + (isLast ? ' is-last' : '') + '" cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="' + r + '" fill="' + fill + '"/>';
      // Larger transparent hit area for hover.
      m += '<circle class="trend-hit" cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="12" fill="transparent" ' +
        'data-v="' + p.v + '" data-unit="' + (cfg.unit || '') + '" data-label="' + (labels[p.i] || '') + '" data-name="' + (s.name || '') + '"/>';
    });
  });

  // X labels.
  labels.forEach(function (lb, i) {
    m += '<text class="trend-xlabel' + (i === n - 1 && cfg.isLive ? ' is-today' : '') + '" x="' + X(i).toFixed(1) + '" y="' + (H - 5) + '" text-anchor="middle">' + lb + '</text>';
  });

  svg.innerHTML = m;

  // Tooltip (one shared element), wired once per svg via delegation.
  if (!svg.__tipBound) {
    svg.__tipBound = true;
    var tip = document.getElementById('vitalsTrendTip');
    if (!tip) { tip = document.createElement('div'); tip.id = 'vitalsTrendTip'; tip.className = 'vitals-trend-tip'; document.body.appendChild(tip); }
    var show = function (e) {
      var el = e.target;
      if (!el || !el.classList || !el.classList.contains('trend-hit')) return;
      tip.innerHTML = '<b>' + el.getAttribute('data-v') + ' ' + el.getAttribute('data-unit') + '</b>' +
        '<span>' + (el.getAttribute('data-name') ? el.getAttribute('data-name') + ' · ' : '') + el.getAttribute('data-label') + '</span>';
      tip.style.display = 'block';
      tip.style.left = (e.clientX + 12) + 'px';
      tip.style.top = (e.clientY - 10) + 'px';
    };
    svg.addEventListener('mouseover', show);
    svg.addEventListener('mousemove', function (e) { if (tip.style.display === 'block') { tip.style.left = (e.clientX + 12) + 'px'; tip.style.top = (e.clientY - 10) + 'px'; } });
    svg.addEventListener('mouseout', function (e) { if (e.target.classList && e.target.classList.contains('trend-hit')) tip.style.display = 'none'; });
  }
};

/* Record Vitals: empty entry fields with save-on-blur feedback, real-world validation, and abnormal warnings */
(function initRecordVitalsAutosave() {
  const pane = document.getElementById('pane-c-vitals-trend');
  if (!pane) return;

  const status = document.getElementById('vitalsAutosaveStatus');
  const bmiOutput = pane.querySelector('[data-bmi-output]');
  const weightInput = pane.querySelector('[data-autosave-vital="Weight"]');
  const heightInput = pane.querySelector('[data-autosave-vital="Height"]');
  const abnormalPanel = document.getElementById('vitalsAbnormalPanel');
  const warningList = document.getElementById('vitalsWarningList');
  const normalHint = document.getElementById('vitalsNormalHint');
  const lastChip = document.getElementById('vitalsLastRecorded');
  const saveBtn = document.getElementById('saveVitalsBtn');
  const noteInput = pane.querySelector('[data-autosave-vital="Clinical notes"]');
  const NOTE_COLUMN = 'clinical_note';

  // Single source of truth: HTML data-autosave-vital label → DB column + range.
  const FIELD_MAP = {
    'Systolic BP':       { col: 'systolic_bp',     min: 50, max: 300, unit: 'mmHg' },
    'Diastolic BP':      { col: 'diastolic_bp',    min: 30, max: 200, unit: 'mmHg' },
    'Pulse':             { col: 'pulse',           min: 20, max: 250, unit: 'bpm' },
    'Temp.':             { col: 'temperature_c',   min: 30, max: 45,  unit: '°C' },
    'Weight':            { col: 'weight_kg',       min: 1,  max: 400, unit: 'kg' },
    'Height':            { col: 'height_cm',       min: 30, max: 250, unit: 'cm' },
    'SpO2':              { col: 'spo2',            min: 50, max: 100, unit: '%' },
    'FBS':               { col: 'fbs_mg_dl',       min: 20, max: 900, unit: 'mg/dL' },
    'RBS':               { col: 'rbs_mg_dl',       min: 20, max: 900, unit: 'mg/dL' },
    'Respiratory rate':  { col: 'respiratory_rate',min: 5,  max: 80,  unit: '/min' },
    'Waist':             { col: 'waist_cm',        min: 30, max: 250, unit: 'cm' },
    'Pain':              { col: 'pain_score',      min: 0,  max: 10,  unit: '/10' }
  };
  const REQUIRED_LABELS = [
    'Systolic BP', 'Diastolic BP', 'Pulse', 'Temp.', 'Weight', 'Height',
    'SpO2', 'Pain', 'Respiratory rate', 'Waist'
  ];

  function controlFor(label) { return pane.querySelector('[data-autosave-vital="' + label + '"]'); }
  function friendlyLabel(label) {
    return label === 'FBS' ? 'Fasting blood sugar' : label === 'RBS' ? 'Random blood sugar'
      : label === 'Temp.' ? 'Temperature' : label;
  }

  function validateControl(control) {
    const label = control.getAttribute('data-autosave-vital');
    const rawValue = String(control.value || '').trim();
    const rule = FIELD_MAP[label];
    if (!label || !rawValue || !rule) { control.setCustomValidity(''); return { valid: true }; }
    const num = Number(rawValue);
    if (!Number.isFinite(num)) {
      const m = friendlyLabel(label) + ' must be a number.';
      control.setCustomValidity(m); return { valid: false, message: m };
    }
    if (num < rule.min || num > rule.max) {
      const m = friendlyLabel(label) + ' must be between ' + rule.min + ' and ' + rule.max + ' ' + rule.unit + '.';
      control.setCustomValidity(m); return { valid: false, message: m };
    }
    control.setCustomValidity(''); return { valid: true };
  }

  function validateAllControls() {
    const errors = [];
    pane.querySelectorAll('[data-autosave-vital]').forEach(function (control) {
      const r = validateControl(control); if (!r.valid) errors.push(r.message);
    });
    return errors;
  }

  function getVitalNumber(label) {
    const c = controlFor(label);
    if (!c || !validateControl(c).valid) return null;
    const v = String(c.value || '').trim();
    if (!v) return null;
    const n = Number(v);
    return Number.isFinite(n) ? n : null;
  }

  function setSaveLabel(control, text) {
    const field = control.closest('.autosave-field');
    const lbl = field && field.querySelector('.field-save');
    if (lbl) lbl.textContent = text;
  }

  function markSaved(control) {
    const field = control.closest('.autosave-field');
    if (!field) return;
    const hasValue = String(control.value || '').trim().length > 0;
    const validation = validateControl(control);
    field.classList.remove('is-invalid');
    field.classList.toggle('is-saved', hasValue && validation.valid);
    if (hasValue && !validation.valid) {
      field.classList.add('is-invalid');
      setSaveLabel(control, 'Invalid value');
      if (status) { status.textContent = 'Correct invalid value'; status.classList.remove('saved'); status.classList.add('invalid'); }
      return;
    }
    setSaveLabel(control, hasValue ? 'Entered' : 'Not entered');
    if (status && !status.classList.contains('saved')) {
      status.textContent = hasValue ? 'Ready to save' : 'Ready for entry';
      status.classList.remove('invalid');
    }
  }

  function markEditing(control) {
    const field = control.closest('.autosave-field');
    if (!field) return;
    const hasValue = String(control.value || '').trim().length > 0;
    field.classList.remove('is-saved', 'is-invalid');
    control.setCustomValidity('');
    setSaveLabel(control, hasValue ? 'Editing…' : 'Not entered');
    if (status) { status.textContent = hasValue ? 'Unsaved changes' : 'Ready for entry'; status.classList.remove('saved', 'invalid'); }
  }

  function updateBMI() {
    if (!weightInput || !heightInput || !bmiOutput) return;
    const weight = Number(weightInput.value);
    const heightM = Number(heightInput.value) / 100;
    bmiOutput.value = (validateControl(weightInput).valid && weight > 0 && heightM > 0)
      ? (weight / (heightM * heightM)).toFixed(1) : '';
  }

  function showAbnormal(items, invalidMode) {
    if (!abnormalPanel || !warningList) return;
    abnormalPanel.classList.toggle('has-issues', items.length > 0);
    warningList.innerHTML = items.map(function (t) { return '<li>' + t + '</li>'; }).join('');
    if (normalHint) {
      normalHint.style.display = items.length ? 'none' : '';
      if (!items.length) normalHint.textContent = 'No abnormal value entered yet.';
    }
  }

  // Clinical abnormality flags (re-used from existing logic).
  function renderWarnings() {
    const invalid = validateAllControls();
    if (invalid.length) { showAbnormal(invalid, true); return; }
    const warnings = [];
    const systolic = getVitalNumber('Systolic BP'), diastolic = getVitalNumber('Diastolic BP');
    const pulse = getVitalNumber('Pulse'), temp = getVitalNumber('Temp.'), spo2 = getVitalNumber('SpO2');
    const fbs = getVitalNumber('FBS'), rbs = getVitalNumber('RBS'), rr = getVitalNumber('Respiratory rate');
    const weight = getVitalNumber('Weight'), height = getVitalNumber('Height');
    if (systolic !== null || diastolic !== null) {
      if ((systolic !== null && systolic >= 180) || (diastolic !== null && diastolic >= 120)) warnings.push('Severely elevated blood pressure — urgent clinical review recommended.');
      else if ((systolic !== null && systolic >= 140) || (diastolic !== null && diastolic >= 90)) warnings.push('Blood pressure is above target control range.');
      else if ((systolic !== null && systolic < 90) || (diastolic !== null && diastolic < 60)) warnings.push('Blood pressure is low — assess for hypotension symptoms.');
    }
    if (pulse !== null) { if (pulse > 100) warnings.push('Pulse is high (tachycardia range).'); else if (pulse < 50) warnings.push('Pulse is low (bradycardia range).'); }
    if (temp !== null) { if (temp >= 38) warnings.push('Temperature suggests fever.'); else if (temp < 35) warnings.push('Temperature is low — possible hypothermia.'); }
    if (spo2 !== null && spo2 < 92) warnings.push('SpO₂ is low — check oxygenation and respiratory status.');
    if (fbs !== null) { if (fbs >= 126) warnings.push('Fasting blood sugar is above target range.'); else if (fbs < 70) warnings.push('Fasting blood sugar is low — assess for hypoglycemia.'); }
    if (rbs !== null) { if (rbs >= 200) warnings.push('Random blood sugar is high.'); else if (rbs < 70) warnings.push('Random blood sugar is low — assess for hypoglycemia.'); }
    if (rr !== null) { if (rr > 24) warnings.push('Respiratory rate is high (tachypnea).'); else if (rr < 12) warnings.push('Respiratory rate is low.'); }
    if (weight !== null && height && height > 0) {
      const bmi = weight / ((height / 100) * (height / 100));
      if (bmi >= 30) warnings.push('BMI is in the obesity range.'); else if (bmi < 18.5) warnings.push('BMI is in the underweight range.');
    }
    const pain = getVitalNumber('Pain');
    if (pain !== null && pain >= 7) warnings.push('Pain score is severe (' + pain + '/10) — assess and manage pain.');
    const waist = getVitalNumber('Waist');
    if (waist !== null) {
      // Same sex-normalization as whoCvdRisk(): accepts '1'/'male'/'m' and '2'/'female'/'f'.
      const sexRaw = String((window.currentCarePatient || {}).sex == null ? '' : window.currentCarePatient.sex).toLowerCase();
      const isMale = sexRaw === '1' || sexRaw === 'male' || sexRaw === 'm';
      const isFemale = sexRaw === '2' || sexRaw === 'female' || sexRaw === 'f';
      if (isMale && waist >= 102) warnings.push('Waist circumference indicates high metabolic risk (male ≥102 cm).');
      else if (isFemale && waist >= 88) warnings.push('Waist circumference indicates high metabolic risk (female ≥88 cm).');
    }
    showAbnormal(warnings, false);
  }

  /* ---------- DB: collect / prefill / load / save ---------- */
  function collectPayload() {
    const out = {};
    Object.keys(FIELD_MAP).forEach(function (label) {
      const n = getVitalNumber(label);
      if (n !== null) out[FIELD_MAP[label].col] = n;
    });
    if (noteInput) {
      const note = String(noteInput.value || '').trim();
      if (note) out[NOTE_COLUMN] = note;
    }
    return out;
  }

  function prefillFromRow(row) {
    if (!row) return;
    Object.keys(FIELD_MAP).forEach(function (label) {
      const c = controlFor(label);
      const v = row[FIELD_MAP[label].col];
      if (c && v !== null && v !== undefined && v !== '') { c.value = v; markSaved(c); }
    });
    if (noteInput && row[NOTE_COLUMN] !== null && row[NOTE_COLUMN] !== undefined && row[NOTE_COLUMN] !== '') {
      noteInput.value = row[NOTE_COLUMN]; markSaved(noteInput);
      // Surface the note instead of leaving it hidden in the collapsed card.
      const noteCard = document.getElementById('vitalsNoteCard');
      const noteToggle = document.getElementById('vitalsNoteToggle');
      if (noteCard) { noteCard.classList.add('open'); noteCard.classList.remove('collapsed'); }
      if (noteToggle) {
        noteToggle.setAttribute('aria-expanded', 'true');
        const strong = noteToggle.querySelector('strong');
        if (strong) strong.textContent = 'Hide note';
      }
    }
    updateBMI();
    renderWarnings();
  }

  function shortDate(s) {
    if (!s) return '';
    const d = new Date(String(s).replace(' ', 'T'));
    return isNaN(d) ? '' : d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
  }
  // "Today" for the care modal is the VISIT DATE chosen on the worklist
  // (2026-09-28): a nurse working on 26 Sept sees and edits 26 Sept's vitals.
  function careVisitDay() {
    var d = (typeof window.getWorklistDate === 'function') ? String(window.getWorklistDate() || '') : '';
    return /^\d{4}-\d{2}-\d{2}$/.test(d) ? d : localTodayIso();
  }
  window.careVisitDay = careVisitDay;
  function isToday(s) {
    var day = serverDateOnly(s);
    return /^\d{4}-\d{2}-\d{2}$/.test(day) && day === careVisitDay();
  }

  // Update a chart card's header stat: latest value + delta vs previous.
  function setTrendStat(id, latest, prev, unit, danger) {
    const el = document.getElementById(id);
    if (!el) return;
    if (latest == null || isNaN(latest)) { el.innerHTML = ''; return; }
    let html = '<b class="' + (danger ? 'is-high' : '') + '">' + latest + '<small>' + unit + '</small></b>';
    if (prev != null && !isNaN(prev)) {
      const d = Math.round((latest - prev) * 10) / 10;
      const dir = d > 0 ? 'up' : (d < 0 ? 'down' : 'flat');
      const arrow = d > 0 ? '▲ +' : (d < 0 ? '▼ ' : '■ ');
      html += '<i class="trend-delta ' + dir + '">' + arrow + d + '</i>';
    }
    el.innerHTML = html;
  }

  function emptyChart(svgId, msg) {
    const svg = document.getElementById(svgId);
    if (!svg) return;
    const vb = (svg.getAttribute('viewBox') || '0 0 760 170').split(/\s+/).map(Number);
    svg.innerHTML = '<text x="' + ((vb[2] || 760) / 2) + '" y="' + ((vb[3] || 170) / 2) +
      '" text-anchor="middle" fill="#94a3b8" font-size="12">' + msg + '</text>';
  }

  function renderTrends(rows) {
    const recent = (rows || []).slice(0, 12).reverse();          // oldest → newest
    const bpRows = recent.filter(r => r.systolic_bp != null || r.diastolic_bp != null);
    const sugarRows = recent.filter(r => r.fbs_mg_dl != null || r.rbs_mg_dl != null);
    const lastOf = a => { const f = a.filter(v => v != null && !isNaN(v)); return [f[f.length - 1], f[f.length - 2]]; };

    if (bpRows.length && window.renderTrendChart) {
      const sys = bpRows.map(r => r.systolic_bp != null ? Number(r.systolic_bp) : null);
      const dia = bpRows.map(r => r.diastolic_bp != null ? Number(r.diastolic_bp) : null);
      window.renderTrendChart('bp-chart-c', {
        min: 50, max: 200, unit: 'mmHg',
        target: { value: 140, label: 'Target <140/90' },
        band: { lo: 90, hi: 140 },
        labels: bpRows.map(r => shortDate(r.measured_at)),
        series: [
          { values: sys, color: '#ef4444', name: 'Systolic', danger: v => v >= 140 },
          { values: dia, color: '#0ea5e9', name: 'Diastolic', danger: v => v >= 90 }
        ]
      });
      const [cs, ps] = lastOf(sys), [cd] = lastOf(dia);
      const el = document.getElementById('bpTrendStat');
      if (el) {
        const high = (cs != null && cs >= 140) || (cd != null && cd >= 90);
        let html = '<b class="' + (high ? 'is-high' : '') + '">' + (cs != null ? cs : '–') + '/' + (cd != null ? cd : '–') + '<small>mmHg</small></b>';
        if (ps != null && cs != null) { const d = cs - ps; html += '<i class="trend-delta ' + (d > 0 ? 'up' : d < 0 ? 'down' : 'flat') + '">' + (d > 0 ? '▲ +' : d < 0 ? '▼ ' : '■ ') + d + '</i>'; }
        el.innerHTML = html;
      }
    } else {
      emptyChart('bp-chart-c', 'No blood pressure recorded yet');
      const el = document.getElementById('bpTrendStat'); if (el) el.innerHTML = '';
    }

    if (sugarRows.length && window.renderTrendChart) {
      const vals = sugarRows.map(r => (r.fbs_mg_dl != null ? Number(r.fbs_mg_dl) : Number(r.rbs_mg_dl)));
      window.renderTrendChart('bs-chart-c', {
        min: 50, max: 240, unit: 'mg/dL',
        target: { value: 126, label: 'Target <126' },
        band: { lo: 70, hi: 126 },
        labels: sugarRows.map(r => shortDate(r.measured_at)),
        series: [{ values: vals, color: '#8b5cf6', name: 'Glucose', danger: v => v >= 126 || v < 70 }]
      });
      const [cv, pv] = lastOf(vals);
      setTrendStat('bsTrendStat', cv, pv, 'mg/dL', cv != null && cv >= 126);
    } else {
      emptyChart('bs-chart-c', 'No blood sugar recorded yet');
      const el = document.getElementById('bsTrendStat'); if (el) el.innerHTML = '';
    }
    window.__careVitalsLive = true;
  }

  /* ---------- progressive gate on the consultation tabs ----------
     The visit follows a clinical order, and each tab opens only once the step it
     depends on actually has data:

       Vitals ─┬─> Complaints ──> Diagnosis ──> Medication
               ├─> Acts
               └─> Transfer

     Overview, Vitals & Trends, Lab Tests and Next Appointment are never locked.
     Lab Tests is deliberately outside the chain: most patients never go to the
     lab, so it must neither be blocked nor block the route to Diagnosis.

     A step counts as done when it has real content OR when the nurse ticks the
     matching "nothing today" toggle ("No complaints today", "No lab tests
     needed today") — without honouring those, a patient with nothing to record
     would dead-end the visit. Completion is read from the SAME DOM signals the
     close-encounter checklist uses, so the lock and the checklist can never
     disagree about the same visit.

     Unlocking is sticky for the visit: once a step is satisfied its dependants
     stay open, so clearing a field mid-consultation never yanks a tab away. */
  // 2026-09-28: vitals ON THE SELECTED VISIT DATE open every consultation tab
  // (asked by the facility). Complaints / diagnosis are no longer gates; the
  // close-encounter checklist still reports what is missing.
  const CARE_GATE_RULES = {
    'c-complaints': ['vitals'],
    'c-acts':       ['vitals'],
    'c-diagnosis':  ['vitals'],
    'c-medication': ['vitals'],
    'c-transfer':   ['vitals']
  };
  // Never gated, and never a prerequisite for anything:
  //  - Overview / Vitals & Trends: the landing tabs.
  //  - Lab Tests: most patients never go to the lab, so the step is optional —
  //    it must not sit in the path to Diagnosis, nor require complaints first.
  //  - Next Appointment: booking must be possible at any moment.
  const CARE_NEVER_GATED = ['c-overview', 'c-vitals-trend', 'c-labs', 'c-appointment', 'c-history'];   // Historic is read-only
  const CARE_STEP_HINT = {
    vitals:     "Record the vitals of this visit date first",
    complaints: 'Record complaints first (or tick "No complaints today")',
    diagnosis:  'Add a diagnosis first'
  };
  let careStepsDone = {};

  function careStepDone(step) {
    if (step === 'vitals') {
      if (window.__careCurrentVitalId) return true;
      const p = document.getElementById('pane-c-vitals-trend');
      if (!p) return false;
      const val = function (label) {
        const i = p.querySelector('[data-autosave-vital="' + label + '"]');
        if (!i) return '';
        const v = String(i.value || '').trim();
        if (!v) return '';
        if (typeof i.checkValidity === 'function' && !i.checkValidity()) return '';
        return v;
      };
      return !!(val('Systolic BP') && val('Diastolic BP') && val('Weight'));
    }
    if (step === 'complaints') {
      const none = document.getElementById('noComplaintsToday');
      if (none && none.checked) return true;
      if (document.querySelectorAll('#selectedComplaints [data-selected-complaint], #symptomQuickChips .symptom-chip.active, #selectedSymptoms .symptom-chip, #selectedSymptoms .selected-chip').length) return true;
      const note = document.getElementById('symptomAssessmentNote');
      return !!(note && String(note.value || '').trim());
    }
    if (step === 'diagnosis') {
      // Includes diagnoses carried forward from the problem list, so a returning
      // patient arrives already diagnosed and Medication opens without a click.
      return !!document.querySelector('#c-active-diagnosis div, #c-diagnosis-active-list > *, #todayDiagnosisList .visit-diagnosis-item');
    }
    return false;
  }

  function setCareTabLocked(paneId, locked, hint) {
    const tab = document.querySelector('.care-tab[data-pane="' + paneId + '"]');
    if (tab) {
      tab.classList.toggle('is-locked', locked);
      if (locked) {
        tab.setAttribute('aria-disabled', 'true');
        tab.setAttribute('title', hint || 'Complete the previous step first');
      } else {
        tab.removeAttribute('aria-disabled');
        tab.removeAttribute('title');
      }
    }
    // Lock the PANE itself, not just its tab: 'inert' makes the whole subtree
    // unclickable and unfocusable, so even if some other code path reveals the
    // pane, nothing inside it can be typed into. (.is-gated is the CSS fallback.)
    const pane = document.getElementById('pane-' + paneId);
    if (pane) {
      pane.classList.toggle('is-gated', locked);
      if (locked) pane.setAttribute('inert', ''); else pane.removeAttribute('inert');
    }
  }

  function evaluateCareGates() {
    ['vitals', 'complaints', 'diagnosis'].forEach(function (step) {
      if (careStepDone(step)) careStepsDone[step] = true;   // sticky
    });
    // Vitals just landed => the visit is real: carry the chronic problem list
    // into it now, so the nurse never has to open the Diagnosis tab for it.
    if (careStepsDone.vitals && !window.__careCarryDone && typeof window.loadCareDiagnoses === 'function') {
      window.__careCarryDone = true;          // guard against re-entry
      try { window.loadCareDiagnoses(window.currentCarePatient); } catch (e) {}
    }
    Object.keys(CARE_GATE_RULES).forEach(function (paneId) {
      const deps = CARE_GATE_RULES[paneId];
      const missing = deps.filter(function (d) { return !careStepsDone[d]; });
      setCareTabLocked(paneId, missing.length > 0, CARE_STEP_HINT[missing[0]]);
    });
    // Defensive: make sure the always-open tabs can never be left locked by a
    // stale state from an earlier build.
    CARE_NEVER_GATED.forEach(function (paneId) { setCareTabLocked(paneId, false); });
    window.__careStepsDone = careStepsDone;
    // If the user is standing on a tab that is (still) locked, move them to Vitals.
    const active = document.querySelector('.care-tab.active');
    if (active && active.classList.contains('is-locked')) {
      const vitalsTab = document.querySelector('.care-tab[data-pane="c-vitals-trend"]');
      if (vitalsTab) vitalsTab.click();
    }
  }
  window.evaluateCareGates = evaluateCareGates;

  // Reset for a new patient/visit, then lock everything down until the panes report in.
  function resetCareGates() { careStepsDone = {}; window.__careCarryDone = false; evaluateCareGates(); }
  window.resetCareGates = resetCareGates;

  // Back-compat shim: older call sites passed a single boolean for "vitals done".
  function applyCareTabsGate(unlocked) {
    if (unlocked) careStepsDone.vitals = true; else careStepsDone = {};
    evaluateCareGates();
  }
  window.applyCareTabsGate = applyCareTabsGate;

  // The steps are filled in by code spread across modals.js and several inline
  // scripts, so rather than hooking each one, re-evaluate whenever anything in
  // the care modal is touched (debounced) and whenever the diagnosis/complaint
  // lists are re-rendered.
  (function watchCareGateSignals() {
    const modal = document.getElementById('careModal');
    if (!modal) return;
    let t = null;
    const kick = function () { clearTimeout(t); t = setTimeout(evaluateCareGates, 120); };
    ['input', 'change', 'click'].forEach(function (evt) {
      modal.addEventListener(evt, kick, true);
    });
    ['selectedComplaints', 'c-active-diagnosis', 'c-diagnosis-active-list', 'selectedSymptoms'].forEach(function (id) {
      const el = document.getElementById(id);
      if (el && window.MutationObserver) new MutationObserver(kick).observe(el, { childList: true, subtree: true });
    });
  })();

  // Load the selected patient's vitals; render trends + prefill same-encounter edits.
  function loadVitals(patient) {
    pane.querySelectorAll('[data-autosave-vital]').forEach(function (c) {
      c.value = ''; markSaved(c);
    });
    updateBMI();
    window.__careCurrentVitalId = null;
    if (patient) patient.encounterId = patient.encounterId || null;

    if (typeof backendEnabled !== 'function' || !backendEnabled() || typeof fetchVitals !== 'function' || !patient || (!patient.id && !patient.code)) {
      window.__careVitalsLive = false;
      if (lastChip) lastChip.textContent = 'No previous vitals';
      renderWarnings();
      return Promise.resolve();
    }
    
    if (lastChip) lastChip.textContent = 'Loading...';
    return Promise.resolve(fetchVitals(patient)).then(function (rows) {
      rows = rows || [];
      renderTrends(rows);
      if (rows.length) {
        const latest = rows[0];
        if (lastChip) lastChip.textContent = 'Last: ' +
          (latest.systolic_bp ? latest.systolic_bp + '/' + (latest.diastolic_bp || '–') + ' mmHg' : '—') +
          ' · ' + (shortDate(latest.measured_at) || 'recent');
        // The form shows TODAY'S vitals only. If the newest row is from today we
        // load it so re-opening the modal continues the same entry; otherwise the
        // form stays empty for a fresh recording.
        //
        // It used to also prefill when the newest row merely belonged to the
        // patient's open encounter, whatever its date — so an encounter left open
        // from an earlier visit loaded that old reading and labelled it "today's",
        // and saving overwrote the older record. A stale encounter id is dropped
        // here too, so the save creates today's encounter instead of reusing it.
        // The row of the selected visit date (not simply the newest row: on a
        // back-dated visit, later readings exist). Found => that visit is open:
        // every consultation tab unlocks and edits go to that reading.
        var dayRow = null;
        for (var r = 0; r < rows.length; r++) { if (isToday(rows[r].measured_at)) { dayRow = rows[r]; break; } }
        var dayIsToday = careVisitDay() === localTodayIso();
        if (dayRow) {
          window.__careCurrentVitalId = dayRow.id;
          if (patient) patient.encounterId = dayRow.encounter_id || null;
          prefillFromRow(dayRow);
          if (status) { status.textContent = dayIsToday ? "Editing today's vitals" : ('Editing vitals of ' + shortDate(dayRow.measured_at)); status.classList.add('saved'); status.classList.remove('invalid'); }
          evaluateCareGates();
        } else {
          window.__careCurrentVitalId = null;
          if (patient && patient.encounterId && latest.encounter_id == patient.encounterId) {
            patient.encounterId = null;
          }
          if (status) { status.textContent = dayIsToday ? 'No vitals recorded today' : 'No vitals recorded on this visit date'; status.classList.remove('saved'); status.classList.remove('invalid'); }
          evaluateCareGates();
        }
        
        // Pre-fill height from previous visits (requested by user)
        var heightRow = null;
        for (var i = 0; i < rows.length; i++) {
          if (rows[i].height_cm) {
            heightRow = rows[i];
            break;
          }
        }
        
        if (heightInput) {
          var cellDiv = heightInput.closest('.field');
          if (cellDiv) {
            var hintId = 'prev-height-hint';
            var existingHint = document.getElementById(hintId);
            if (!existingHint) {
              existingHint = document.createElement('div');
              existingHint.id = hintId;
              existingHint.style.fontSize = '11px';
              existingHint.style.color = '#3b82f6';
              existingHint.style.marginTop = '4px';
              cellDiv.appendChild(existingHint);
            }
            
            if (heightRow) {
              existingHint.textContent = 'Previous Height taken: ' + heightRow.height_cm + ' cm';
              heightInput.placeholder = heightRow.height_cm;
              if (!heightInput.value) {
                heightInput.value = heightRow.height_cm;
                if (typeof markSaved === 'function') markSaved(heightInput);
                updateBMI();
              }
            } else {
              existingHint.textContent = 'No previous height recorded.';
              existingHint.style.color = '#94a3b8';
            }
          }
        }
      } else {
        // No vitals on record at all — nothing for today either.
        window.__careCurrentVitalId = null;
        if (lastChip) lastChip.textContent = 'No previous vitals';
        if (status) { status.textContent = careVisitDay() === localTodayIso() ? 'No vitals recorded today' : 'No vitals recorded on this visit date'; status.classList.remove('saved'); status.classList.remove('invalid'); }
        evaluateCareGates();
      }
      renderWarnings();
    }).catch(function () {
      window.__careVitalsLive = false;
      if (lastChip) lastChip.textContent = 'Vitals unavailable';
    });
  }
  window.loadCareVitals = loadVitals;

  /* ---------- real-time autosave ---------- */
  // Upsert keeps one vitals row per encounter, so blurring each field can POST
  // safely (it edits the same row instead of creating duplicates).
  let autosaveTimer = null, autosaveInFlight = false, autosaveQueued = false;

  function markEnteredSaved() {
    pane.querySelectorAll('[data-autosave-vital]').forEach(function (c) {
      if (String(c.value || '').trim()) {
        const f = c.closest('.autosave-field');
        if (f && !f.classList.contains('is-invalid')) { f.classList.add('is-saved'); setSaveLabel(c, 'Saved'); }
      }
    });
  }

  // Autosave only when the record is actually persistable: backend on, no invalid
  // values, and all required fields present. Otherwise stay silent and wait.
  function canAutosave() {
    if (typeof backendEnabled !== 'function' || !backendEnabled() || typeof saveVitals !== 'function') return false;
    if (validateAllControls().length) return false;
    if (REQUIRED_LABELS.some(function (l) { return getVitalNumber(l) === null; })) return false;
    const patient = window.currentCarePatient || {};
    return !!(patient.id || patient.code);
  }

  function autoSave() {
    if (!canAutosave()) return;
    if (autosaveInFlight) { autosaveQueued = true; return; }
    const patient = window.currentCarePatient || {};
    const payload = collectPayload();
    payload.patient_id = patient.id || null;
    payload.patient_code = patient.code || null;
    if (patient.encounterId) payload.encounter_id = patient.encounterId;

    autosaveInFlight = true;
    if (status) { status.textContent = 'Saving…'; status.classList.remove('invalid', 'saved'); }
    Promise.resolve(saveVitals(payload)).then(function (res) {
      if (res && res.ok === false) throw new Error(res.error || 'Save failed');
      if (res && res.encounter_id) patient.encounterId = res.encounter_id;
      if (res && res.id) window.__careCurrentVitalId = res.id;
      evaluateCareGates();   // today's vitals now exist
      markEnteredSaved();
      var _bs = getVitalNumber('Systolic BP'), _bd = getVitalNumber('Diastolic BP');
      if (_bs != null && _bd != null && typeof window.onCareVitalsSaved === 'function') window.onCareVitalsSaved(_bs, _bd);
      if (status) { status.textContent = 'Saved'; status.classList.add('saved'); status.classList.remove('invalid'); }
    }).catch(function (err) {
      if (status) { status.textContent = (err && err.message) || 'Could not save vitals'; status.classList.add('invalid'); status.classList.remove('saved'); }
    }).then(function () {
      autosaveInFlight = false;
      if (autosaveQueued) { autosaveQueued = false; autoSave(); }
    });
  }

  function scheduleAutosave() {
    clearTimeout(autosaveTimer);
    autosaveTimer = setTimeout(autoSave, 700);
  }

  function doSave() {
    const invalid = validateAllControls();
    if (invalid.length) { renderWarnings(); if (status) { status.textContent = 'Fix invalid values'; status.classList.add('invalid'); } return; }
    // Required fields for a vitals record.
    const missing = REQUIRED_LABELS.filter(function (l) { return getVitalNumber(l) === null; });
    if (missing.length) {
      missing.forEach(function (l) { const c = controlFor(l); if (c) { const f = c.closest('.autosave-field'); if (f) f.classList.add('is-invalid'); setSaveLabel(c, 'Required'); } });
      if (status) { status.textContent = 'Enter ' + missing.map(friendlyLabel).join(', '); status.classList.add('invalid'); status.classList.remove('saved'); }
      return;
    }
    const patient = window.currentCarePatient || {};
    const payload = collectPayload();
    payload.patient_id = patient.id || null;
    payload.patient_code = patient.code || null;
    if (patient.encounterId) payload.encounter_id = patient.encounterId;

    if (typeof saveVitals !== 'function') { if (status) status.textContent = 'Backend unavailable'; return; }
    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Saving…'; }
    if (status) { status.textContent = 'Saving…'; status.classList.remove('invalid', 'saved'); }

    Promise.resolve(saveVitals(payload)).then(function (res) {
      if (res && res.ok === false) throw new Error(res.error || 'Save failed');
      if (res && res.encounter_id) patient.encounterId = res.encounter_id;
      if (res && res.id) window.__careCurrentVitalId = res.id;
      evaluateCareGates();   // today's vitals now exist
      pane.querySelectorAll('[data-autosave-vital]').forEach(function (c) { if (String(c.value || '').trim()) { const f = c.closest('.autosave-field'); if (f) f.classList.add('is-saved'); setSaveLabel(c, 'Saved'); } });
      if (status) { status.textContent = 'Saved to record'; status.classList.add('saved'); status.classList.remove('invalid'); }
      loadVitals(patient);                      // refresh trends from the database
      var _bs = getVitalNumber('Systolic BP'), _bd = getVitalNumber('Diastolic BP');
      if (_bs != null && _bd != null && typeof window.onCareVitalsSaved === 'function') window.onCareVitalsSaved(_bs, _bd);
    }).catch(function (err) {
      if (status) { status.textContent = (err && err.message) || 'Could not save vitals'; status.classList.add('invalid'); status.classList.remove('saved'); }
    }).then(function () {
      if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save vitals'; }
    });
  }
  if (saveBtn) saveBtn.addEventListener('click', doSave);

  /* ---------- per-field interaction ---------- */
  pane.querySelectorAll('[data-autosave-vital]').forEach(function (control) {
    control.addEventListener('input', function () { markEditing(control); if (control === weightInput || control === heightInput) updateBMI(); });
    control.addEventListener('blur', function () { markSaved(control); if (control === weightInput || control === heightInput) updateBMI(); renderWarnings(); scheduleAutosave(); });
    control.addEventListener('change', function () {
      if (document.activeElement !== control) { markSaved(control); if (control === weightInput || control === heightInput) updateBMI(); renderWarnings(); }
      scheduleAutosave();
    });
  });

  renderWarnings();
})();



/* Chief complaints: searchable multi-select picker with onset and severity per complaint */
(function initChiefComplaintMultiPicker() {
  function clean(text) { return String(text || '').trim().replace(/\s+/g, ' '); }
  function normalize(text) { return clean(text).toLowerCase(); }
  function esc(value) { return String(value || '').replace(/[&<>"']/g, function (ch) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]; }); }

  var onsetOptions = ['Today', '1–3 days', '4–7 days', '1–4 weeks', 'More than 1 month'];
  var severityOptions = ['Mild', 'Moderate', 'Severe', 'Emergency'];

  function getEls() {
    return {
      input: document.getElementById('complaintSearchInput'),
      addBtn: document.getElementById('addComplaintBtn'),
      results: document.getElementById('complaintSearchResults'),
      selectedBox: document.getElementById('selectedComplaints'),
      hidden: document.getElementById('chiefComplaint'),
      onset: document.getElementById('complaintOnset'),
      severity: document.getElementById('complaintSeverity')
    };
  }

  function getDefaultOnset() {
    var el = document.getElementById('complaintOnset');
    return clean(el && el.value) || 'Today';
  }

  function getDefaultSeverity() {
    var el = document.getElementById('complaintSeverity');
    return clean(el && el.value) || 'Mild';
  }

  function getCatalog() {
    var base = ['Routine follow-up', 'Medication refill', 'Lab result review', 'Medication side effects', 'Numbness/tingling feet', 'Foot wound', 'Hypoglycemia symptoms', 'Chest discomfort', 'Palpitations', 'Swollen legs', 'Headache', 'Dizziness', 'Blurred vision', 'Fatigue', 'Poor adherence', 'Chest pain', 'Shortness of breath'];
    document.querySelectorAll('#conditionSymptomGrid span, #redFlagGrid span').forEach(function (span) {
      base.push(clean(span.textContent));
    });
    var seen = {};
    return base.filter(function (item) {
      var key = normalize(item);
      if (!key || seen[key]) return false;
      seen[key] = true;
      return true;
    });
  }

  function readSelected() {
    var els = getEls();
    if (!els.selectedBox) return [];
    return Array.prototype.slice.call(els.selectedBox.querySelectorAll('[data-selected-complaint]')).map(function (row) {
      return {
        name: row.getAttribute('data-selected-complaint') || '',
        onset: row.getAttribute('data-onset') || 'Today',
        severity: row.getAttribute('data-severity') || 'Mild'
      };
    }).filter(function (item) { return clean(item.name); });
  }

  function selectedNames() {
    return readSelected().map(function (item) { return item.name; });
  }

  function optionHtml(options, value) {
    return options.map(function (opt) {
      return '<option value="' + esc(opt) + '"' + (opt === value ? ' selected' : '') + '>' + esc(opt) + '</option>';
    }).join('');
  }

  function syncHiddenAndSummary() {
    var els = getEls();
    var selected = readSelected();
    if (els.hidden) {
      els.hidden.value = selected.map(function (item) {
        return item.name + ' | Onset: ' + item.onset + ' | Severity: ' + item.severity;
      }).join('; ');
      els.hidden.dispatchEvent(new Event('input', { bubbles: true }));
      els.hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  function renderSelected(selected) {
    var els = getEls();
    if (!els.selectedBox) return;
    selected = (selected || []).map(function (item) {
      if (typeof item === 'string') {
        return { name: clean(item), onset: getDefaultOnset(), severity: getDefaultSeverity() };
      }
      return {
        name: clean(item.name),
        onset: clean(item.onset) || 'Today',
        severity: clean(item.severity) || 'Mild'
      };
    }).filter(function (item) { return item.name; });

    if (!selected.length) {
      els.selectedBox.innerHTML = '<span class="empty-selected-tests">No main complaint selected yet.</span>';
      syncHiddenAndSummary();
      if (typeof scheduleComplaintSync === 'function') scheduleComplaintSync();
      return;
    }

    els.selectedBox.innerHTML = selected.map(function (item, index) {
      return '<div class="selected-complaint-row" data-selected-complaint="' + esc(item.name) + '" data-onset="' + esc(item.onset) + '" data-severity="' + esc(item.severity) + '">' +
        '<div class="selected-complaint-name">' + esc(item.name) + '</div>' +
        '<label><span>Onset</span><select data-complaint-onset="' + index + '">' + optionHtml(onsetOptions, item.onset) + '</select></label>' +
        '<label><span>Severity</span><select data-complaint-severity="' + index + '">' + optionHtml(severityOptions, item.severity) + '</select></label>' +
        '<button type="button" aria-label="Remove ' + esc(item.name) + '" data-remove-complaint="' + index + '" class="complaint-remove-btn" style="color:#b91c1c;border:1px solid #fecaca;background:#fff1f2;font-weight:700;">✕</button>' +
      '</div>';
    }).join('');
    syncHiddenAndSummary();
    if (typeof scheduleComplaintSync === 'function') scheduleComplaintSync();
  }

  function addComplaint(name) {
    var els = getEls();
    if (!els.input || !els.results) return;
    var cleanName = clean(name);
    if (!cleanName) return;
    var noComplaints = document.getElementById('noComplaintsToday');
    if (noComplaints) noComplaints.checked = false;
    document.getElementById('pane-c-complaints')?.classList.remove('complaints-none-selected');
    var selected = readSelected();
    if (!selected.some(function (item) { return normalize(item.name) === normalize(cleanName); })) {
      selected.push({ name: cleanName, onset: getDefaultOnset(), severity: getDefaultSeverity() });
      renderSelected(selected);
    }
    els.input.value = '';
    els.results.hidden = true;
    els.results.innerHTML = '';
    els.input.focus();
  }

  function renderResults() {
    var els = getEls();
    if (!els.input || !els.results) return;
    var q = normalize(els.input.value);
    if (!q) {
      els.results.hidden = true;
      els.results.innerHTML = '';
      return;
    }
    var selected = selectedNames().map(normalize);
    var catalog = getCatalog();
    var matches = catalog.filter(function (item) {
      return normalize(item).indexOf(q) !== -1 && selected.indexOf(normalize(item)) === -1;
    }).slice(0, 8);
    var exactExists = catalog.some(function (item) { return normalize(item) === q; }) || selected.indexOf(q) !== -1;
    var html = matches.map(function (item) {
      return '<li data-complaint-option="' + esc(item) + '"><span>' + esc(item) + '</span><small>Suggested</small></li>';
    }).join('');
    if (!exactExists) {
      html += '<li data-custom-complaint="1"><span>Add custom complaint: <b>' + esc(clean(els.input.value)) + '</b></span><small>Custom</small></li>';
    }
    els.results.innerHTML = html;
    els.results.hidden = !html;
  }

  document.addEventListener('input', function (event) {
    if (event.target && event.target.id === 'complaintSearchInput') renderResults();
  }, true);

  document.addEventListener('keydown', function (event) {
    if (!(event.target && event.target.id === 'complaintSearchInput')) return;
    if (event.key === 'Enter') {
      event.preventDefault();
      var els = getEls();
      var first = els.results && els.results.querySelector('li[data-complaint-option]');
      addComplaint(first ? first.getAttribute('data-complaint-option') : event.target.value);
    }
    if (event.key === 'Escape') {
      var els2 = getEls();
      if (els2.results) els2.results.hidden = true;
    }
  }, true);

  document.addEventListener('change', function (event) {
    var onsetSelect = event.target.closest && event.target.closest('[data-complaint-onset]');
    var severitySelect = event.target.closest && event.target.closest('[data-complaint-severity]');
    if (!onsetSelect && !severitySelect) return;
    var selected = readSelected();
    var index = Number((onsetSelect || severitySelect).getAttribute(onsetSelect ? 'data-complaint-onset' : 'data-complaint-severity'));
    if (!selected[index]) return;
    if (onsetSelect) selected[index].onset = onsetSelect.value;
    if (severitySelect) selected[index].severity = severitySelect.value;
    renderSelected(selected);
  }, true);

  document.addEventListener('click', function (event) {
    var addBtn = event.target.closest && event.target.closest('#addComplaintBtn');
    if (addBtn) {
      event.preventDefault();
      var els = getEls();
      addComplaint(els.input ? els.input.value : '');
      return;
    }
    var item = event.target.closest && event.target.closest('#complaintSearchResults li');
    if (item) {
      event.preventDefault();
      var els2 = getEls();
      addComplaint(item.getAttribute('data-complaint-option') || (els2.input ? els2.input.value : ''));
      return;
    }
    var removeBtn = event.target.closest && event.target.closest('[data-remove-complaint]');
    if (removeBtn) {
      event.preventDefault();
      var selected = readSelected();
      selected.splice(Number(removeBtn.getAttribute('data-remove-complaint')), 1);
      renderSelected(selected);
      return;
    }
    if (!event.target.closest || !event.target.closest('.complaint-search-wrap')) {
      var els3 = getEls();
      if (els3.results) els3.results.hidden = true;
    }
  }, true);

  document.addEventListener('change', function (event) {
    if (!(event.target && event.target.id === 'noComplaintsToday')) return;
    var pane = document.getElementById('pane-c-complaints');
    var checked = event.target.checked;
    if (pane) pane.classList.toggle('complaints-none-selected', checked);
    if (checked) {
      renderSelected([]);
      document.querySelectorAll('#conditionSymptomGrid input[type="checkbox"], #redFlagGrid input[type="checkbox"]').forEach(function (input) { input.checked = false; });
      var note = document.getElementById('symptomAssessmentNote');
      if (note && !clean(note.value)) note.value = 'No complaints reported today.';
      var summary = document.getElementById('selectedSymptomsList');
      if (summary) summary.innerHTML = '<div class="empty-state-small">No complaints reported today.</div>';
      var red = document.getElementById('redFlagSummary');
      if (red) red.textContent = 'No red flag selected.';
    }
    if (typeof scheduleComplaintSync === 'function') scheduleComplaintSync();
  }, true);

  // Real-time sync triggers for symptoms, red flags and the assessment note.
  document.addEventListener('change', function (event) {
    var t = event.target;
    if (!t || !t.matches) return;
    if (t.matches('#conditionSymptomGrid input[data-symptom], #customSymptomGrid input[data-custom-symptom], #redFlagGrid input[data-redflag], [data-symptom-onset], [data-symptom-severity], [data-redflag-onset]')) {
      if (typeof scheduleComplaintSync === 'function') scheduleComplaintSync();
    }
  }, true);
  document.addEventListener('input', function (event) {
    if (event.target && event.target.id === 'symptomAssessmentNote') {
      if (typeof scheduleComplaintSync === 'function') scheduleComplaintSync();
    }
  }, true);
  document.addEventListener('click', function (event) {
    var t = event.target;
    if (t && t.closest && (t.closest('#addCustomSymptomBtn') || t.closest('[data-remove-custom-symptom]'))) {
      if (typeof scheduleComplaintSync === 'function') setTimeout(scheduleComplaintSync, 60);
    }
  }, true);

  /* ---------- real-time persistence (replace-sync) ---------- */
  var complaintSyncTimer = null, complaintSyncing = false, complaintQueued = false, loadingComplaints = false;

  function collectComplaintPayload() {
    var patient = window.currentCarePatient || {};
    var list = readSelected().map(function (item) {
      return { complaint: item.name, onset: item.onset, severity: item.severity, role: 'chief', is_red_flag: 0 };
    });
    // Additional symptoms — condition grid (with onset/severity) + custom grid.
    document.querySelectorAll('#conditionSymptomGrid input[data-symptom]:checked').forEach(function (el) {
      var card = el.closest('.symptom-check');
      var on = card && card.querySelector('[data-symptom-onset]');
      var sv = card && card.querySelector('[data-symptom-severity]');
      list.push({ complaint: el.getAttribute('data-symptom'), onset: on ? on.value : null, severity: sv ? sv.value : 'Not specified', role: 'symptom', is_red_flag: 0 });
    });
    document.querySelectorAll('#customSymptomGrid input[data-custom-symptom]:checked').forEach(function (el) {
      list.push({ complaint: el.getAttribute('data-custom-symptom'), onset: null, severity: 'Not specified', role: 'symptom', is_red_flag: 0 });
    });
    // Red flags (with onset).
    document.querySelectorAll('#redFlagGrid input[data-redflag]:checked').forEach(function (el) {
      var card = el.closest('.symptom-check');
      var on = card && card.querySelector('[data-redflag-onset]');
      list.push({ complaint: el.getAttribute('data-redflag'), onset: on ? on.value : null, severity: 'Not specified', role: 'red_flag', is_red_flag: 1 });
    });
    var none = !!(document.getElementById('noComplaintsToday') && document.getElementById('noComplaintsToday').checked);
    var noteEl = document.getElementById('symptomAssessmentNote');
    return {
      patient_id: patient.id || null,
      patient_code: patient.code || null,
      encounter_id: patient.encounterId || null,
      complaints: list,
      no_complaints_today: none ? 1 : 0,
      assessment_note: noteEl ? noteEl.value : null
    };
  }

  function canSyncComplaints() {
    if (loadingComplaints) return false;
    if (typeof backendEnabled !== 'function' || !backendEnabled() || typeof syncComplaints !== 'function') return false;
    var p = window.currentCarePatient || {};
    return !!(p.id || p.code);
  }

  function doComplaintSync() {
    if (!canSyncComplaints()) return;
    if (complaintSyncing) { complaintQueued = true; return; }
    complaintSyncing = true;
    Promise.resolve(syncComplaints(collectComplaintPayload())).then(function (res) {
      if (res && res.encounter_id) {
        window.currentCarePatient = window.currentCarePatient || {};
        window.currentCarePatient.encounterId = res.encounter_id;
      }
    }).catch(function () {}).then(function () {
      complaintSyncing = false;
      if (complaintQueued) { complaintQueued = false; doComplaintSync(); }
    });
  }

  function scheduleComplaintSync() {
    if (loadingComplaints) return;
    clearTimeout(complaintSyncTimer);
    complaintSyncTimer = setTimeout(doComplaintSync, 700);
  }

  function setSelectValue(sel, val) {
    if (!sel || !val) return;
    for (var i = 0; i < sel.options.length; i++) { if (sel.options[i].value === val) { sel.value = val; return; } }
  }

  function resetComplaintsUi() {
    // Clear selected chief complaints.
    renderSelected([]);

    // Reset all predefined symptom and red-flag picks.
    document.querySelectorAll('#conditionSymptomGrid input[data-symptom], #redFlagGrid input[data-redflag]').forEach(function (el) {
      el.checked = false;
      var card = el.closest('.symptom-check');
      var dc = card && card.querySelector('.symptom-detail-controls');
      if (dc) dc.hidden = true;
      var onset = card && (card.querySelector('[data-symptom-onset]') || card.querySelector('[data-redflag-onset]'));
      var severity = card && card.querySelector('[data-symptom-severity]');
      if (onset && onset.options && onset.options.length) onset.selectedIndex = 0;
      if (severity && severity.options && severity.options.length) severity.selectedIndex = 0;
    });

    // Remove custom symptom chips injected from previous loads.
    var customGrid = document.getElementById('customSymptomGrid');
    if (customGrid) {
      customGrid.querySelectorAll('.custom-added').forEach(function (n) { n.remove(); });
    }

    var noteEl = document.getElementById('symptomAssessmentNote');
    if (noteEl) noteEl.value = '';
    var nc = document.getElementById('noComplaintsToday');
    if (nc) nc.checked = false;
    var pane = document.getElementById('pane-c-complaints');
    if (pane) pane.classList.remove('complaints-none-selected');
  }

  // Restore additional symptoms: check matching grid boxes (set onset/severity),
  // or inject as a checked custom symptom when not in the current condition grid.
  function restoreSymptoms(list) {
    var grid = document.getElementById('conditionSymptomGrid');
    var customGrid = document.getElementById('customSymptomGrid');
    var customBlock = document.getElementById('customSymptomsBlock');
    list.forEach(function (s) {
      var box = null;
      if (grid) grid.querySelectorAll('input[data-symptom]').forEach(function (i) { if (i.getAttribute('data-symptom') === s.name) box = i; });
      if (box) {
        box.checked = true;
        var card = box.closest('.symptom-check');
        var dc = card && card.querySelector('.symptom-detail-controls');
        if (dc) dc.hidden = false;
        setSelectValue(card && card.querySelector('[data-symptom-onset]'), s.onset);
        setSelectValue(card && card.querySelector('[data-symptom-severity]'), s.severity);
        box.dispatchEvent(new Event('change', { bubbles: true }));
      } else if (customGrid) {
        if (customBlock) customBlock.hidden = false;
        var label = document.createElement('label');
        label.className = 'symptom-check custom-added';
        label.innerHTML = '<input type="checkbox" data-custom-symptom="' + esc(s.name) + '" checked><span>' + esc(s.name) + '</span>' +
          '<button type="button" class="remove-custom-symptom" data-remove-custom-symptom="' + esc(s.name) + '" aria-label="Remove">×</button>';
        customGrid.appendChild(label);
      }
    });
  }

  // Restore red flags: check matching grid boxes (set onset), or inject a checked one.
  function restoreRedFlags(list) {
    var grid = document.getElementById('redFlagGrid');
    if (!grid) return;
    list.forEach(function (rf) {
      var box = null;
      grid.querySelectorAll('input[data-redflag]').forEach(function (i) { if (i.getAttribute('data-redflag') === rf.name) box = i; });
      if (box) {
        box.checked = true;
        var card = box.closest('.symptom-check');
        var dc = card && card.querySelector('.symptom-detail-controls');
        if (dc) dc.hidden = false;
        setSelectValue(card && card.querySelector('[data-redflag-onset]'), rf.onset);
        box.dispatchEvent(new Event('change', { bubbles: true }));
      } else {
        var div = document.createElement('div');
        div.className = 'symptom-check symptom-with-details red';
        div.innerHTML = '<label class="symptom-check-main"><input type="checkbox" data-redflag="' + esc(rf.name) + '" checked><span>' + esc(rf.name) + '</span></label>' +
          '<div class="symptom-detail-controls redflag-detail-controls"><label><span>Onset</span><select data-redflag-onset>' +
          ['Now / today', '1–3 days', '4–7 days', 'More than 1 week', 'Unknown'].map(function (o) { return '<option value="' + esc(o) + '"' + (o === rf.onset ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') +
          '</select></label></div>';
        grid.appendChild(div);
      }
    });
  }

  // Load saved complaints for the patient's current encounter and prefill the picker.
  function loadCareComplaints(patient) {
    var nc = document.getElementById('noComplaintsToday');
    var pane = document.getElementById('pane-c-complaints');
    if (typeof backendEnabled !== 'function' || !backendEnabled() || typeof fetchComplaints !== 'function' || !patient || (!patient.id && !patient.code)) {
      loadingComplaints = true;
      resetComplaintsUi();
      loadingComplaints = false;
      return;
    }
    loadingComplaints = true;
    resetComplaintsUi();
    Promise.resolve(fetchComplaints(patient)).then(function (resp) {
      resp = resp || {};
      if (resp.encounter_id) patient.encounterId = resp.encounter_id;
      var rows = resp.data || [];
      var chief = [], symptoms = [], redflags = [];
      rows.forEach(function (r) {
        var name = r.complaint || r.other_text || '';
        if (!clean(name)) return;
        var role = r.role || 'chief';
        if (Number(r.is_red_flag) || role === 'red_flag') {
          redflags.push({ name: name, onset: r.onset || '' });
        } else if (role === 'symptom') {
          symptoms.push({ name: name, onset: r.onset || '', severity: (r.severity && r.severity !== 'Not specified') ? r.severity : '' });
        } else {
          chief.push({ name: name, onset: r.onset || 'Today', severity: (r.severity && r.severity !== 'Not specified') ? r.severity : 'Mild' });
        }
      });
      if (!chief.length) {
        var dxNames = [];
        document.querySelectorAll('#c-diagnosis-active-list .diagnosis-main b').forEach(function (el) {
          var t = clean(el && el.textContent);
          if (t && dxNames.indexOf(t) < 0) dxNames.push(t);
        });
        var fallbackDx = dxNames.join(' + ') || clean((window.currentCarePatient && window.currentCarePatient.condition) || '') || clean((document.getElementById('c-condition-header') || {}).textContent || '');
        if (fallbackDx) chief.push({ name: 'Ancien Cas ' + fallbackDx, onset: 'Today', severity: 'Mild' });
      }
      renderSelected(chief);
      restoreSymptoms(symptoms);
      restoreRedFlags(redflags);
      var reasonText = chief.map(function (c) { return c.name; }).filter(Boolean).join(', ');
      var chiefEl = document.getElementById('chiefComplaint');
      if (chiefEl && reasonText && !clean(chiefEl.value)) chiefEl.value = reasonText;
      var mainEl = document.getElementById('c-complaint-main');
      if (mainEl && reasonText && !clean(mainEl.value)) mainEl.value = reasonText;
      var noteEl = document.getElementById('symptomAssessmentNote');
      if (noteEl && resp.assessment_note != null && String(resp.assessment_note).trim() !== '') noteEl.value = resp.assessment_note;
      var none = Number(resp.no_complaints_today) === 1;
      if (nc) nc.checked = none;
      if (pane) pane.classList.toggle('complaints-none-selected', none);
      // Nudge the summary list to rebuild from the restored DOM.
      var anyInput = document.querySelector('#conditionSymptomGrid input, #redFlagGrid input');
      if (anyInput) anyInput.dispatchEvent(new Event('change', { bubbles: true }));
    }).catch(function () {
      renderSelected([]);
    }).then(function () {
      loadingComplaints = false;
    });
  }
  window.loadCareComplaints = loadCareComplaints;

  renderSelected([]);
})();


  /* Robust fallback for the Complaints & Symptoms tab.
     Keeps listed options visible, and uses the text field only to add a new unlisted item. */
  (function bindComplaintSymptomFallback() {
    function clean(value) { return String(value || '').trim().replace(/\s+/g, ' '); }
    function norm(value) { return clean(value).toLowerCase(); }
    function esc(value) { return String(value || '').replace(/[&<>"']/g, function (ch) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch]; }); }
    function findByAttr(root, selector, attr, value) {
      var els = root ? root.querySelectorAll(selector) : [];
      for (var i = 0; i < els.length; i++) {
        if (els[i].getAttribute(attr) === value) return els[i];
      }
      return null;
    }
    function refreshSummary() {
      var selectedList = document.getElementById('selectedSymptomsList');
      if (!selectedList) return;
      var noComplaints = document.getElementById('noComplaintsToday');
      if (noComplaints && noComplaints.checked) {
        selectedList.innerHTML = '<div class="empty-state-small">No complaints reported today.</div>';
        return;
      }
      var chief = clean((document.getElementById('chiefComplaint') || {}).value);
      var chiefRows = Array.prototype.slice.call(document.querySelectorAll('#selectedComplaints [data-selected-complaint]')).map(function (el, idx) {
        return {
          label: el.getAttribute('data-selected-complaint'),
          onset: el.getAttribute('data-onset') || '',
          severity: el.getAttribute('data-severity') || '',
          idx: idx
        };
      });
      var rows = [];
      if (chiefRows.length) {
        chiefRows.filter(function (x) { return x.label; }).forEach(function (x) {
          rows.push({
            label: x.label,
            type: 'Chief complaint' + (x.onset || x.severity ? ' • ' + [x.onset, x.severity].filter(Boolean).join(' • ') : ''),
            cls: 'chief',
            removeAttr: ' data-remove-summary-chief="' + x.idx + '"'
          });
        });
      } else {
        (chief ? chief.split(/\s*,\s*/) : []).filter(Boolean).forEach(function (x) {
          rows.push({ label: x, type: 'Chief complaint', cls: 'chief', removeAttr: ' data-remove-summary-chieftext="' + esc(x) + '"' });
        });
      }
      document.querySelectorAll('#conditionSymptomGrid input[data-symptom]:checked, #customSymptomGrid input[data-custom-symptom]:checked').forEach(function (el) {
        var card = el.closest ? el.closest('.symptom-check') : null;
        var onset = card && card.querySelector('[data-symptom-onset]') ? card.querySelector('[data-symptom-onset]').value : '';
        var severity = card && card.querySelector('[data-symptom-severity]') ? card.querySelector('[data-symptom-severity]').value : '';
        var isCustom = el.hasAttribute('data-custom-symptom');
        var key = el.getAttribute('data-symptom') || el.getAttribute('data-custom-symptom');
        rows.push({
          label: key,
          type: 'Symptom' + (onset || severity ? ' • ' + [onset, severity].filter(Boolean).join(' • ') : ''),
          cls: 'symptom',
          removeAttr: ' data-remove-summary-symptom="' + esc(key) + '" data-remove-summary-symptom-custom="' + (isCustom ? '1' : '0') + '"'
        });
      });
      var redFlags = [];
      document.querySelectorAll('#redFlagGrid input[data-redflag]:checked').forEach(function (el) {
        var label = el.getAttribute('data-redflag');
        var card = el.closest ? el.closest('.symptom-check') : null;
        var onset = card && card.querySelector('[data-redflag-onset]') ? card.querySelector('[data-redflag-onset]').value : '';
        var status = card && card.querySelector('[data-redflag-status]') ? card.querySelector('[data-redflag-status]').value : '';
        redFlags.push(label);
        rows.push({
          label: label,
          type: 'Red flag' + (onset || status ? ' • ' + [onset, status].filter(Boolean).join(' • ') : ''),
          cls: 'danger',
          removeAttr: ' data-remove-summary-redflag="' + esc(label) + '"'
        });
      });
      selectedList.innerHTML = rows.length ? rows.map(function (row) {
        return '<div class="selected-symptom ' + row.cls + '">' +
          '<div class="selected-symptom-main" style="flex:1;display:flex;justify-content:space-between;align-items:center;gap:8px;min-width:0;">' +
            '<b>' + esc(row.label) + '</b><span>' + esc(row.type) + '</span>' +
          '</div>' +
          '<button type="button" class="selected-symptom-remove"' + row.removeAttr +
            ' aria-label="Remove ' + esc(row.label) + '"' +
            ' style="flex:0 0 auto;width:22px;height:22px;border-radius:999px;border:1px solid #fecaca;background:#fff1f2;color:#b91c1c;font-weight:800;font-size:13px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;">✕</button>' +
        '</div>';
      }).join('') : '<div class="empty-state-small">No complaints or symptoms selected yet.</div>';
      var summary = document.getElementById('redFlagSummary');
      if (summary) {
        summary.classList.toggle('has-redflag', redFlags.length > 0);
        summary.textContent = redFlags.length ? redFlags.length + ' red flag(s) selected: request clinician review before routine NCD closure.' : 'No red flag selected.';
      }
    }
    function existsAlready(text) {
      var key = norm(text);
      if (!key) return false;
      var found = false;
      document.querySelectorAll('#conditionSymptomGrid span, #redFlagGrid span, #customSymptomGrid span').forEach(function (span) {
        if (norm(span.textContent) === key) found = true;
      });
      return found;
    }
    function getChiefOptions() {
      var base = ['Routine follow-up', 'Medication refill', 'Lab result review', 'Medication side effects', 'Chest pain', 'Shortness of breath', 'Foot wound', 'Poor adherence'];
      document.querySelectorAll('#conditionSymptomGrid span').forEach(function (span) { base.push(clean(span.textContent)); });
      var seen = {};
      return base.filter(function (x) {
        var key = norm(x);
        if (!key || seen[key]) return false;
        seen[key] = true;
        return true;
      });
    }
    function hideChiefDropdown() {
      var row = document.getElementById('chiefComplaintSuggestionRow');
      if (row) row.hidden = true;
    }
    function updateChiefDropdown() {
      var chief = document.getElementById('chiefComplaint');
      var row = document.getElementById('chiefComplaintSuggestionRow');
      if (!chief || !row) return;
      var value = norm(chief.value);
      if (!value) {
        row.innerHTML = '';
        row.hidden = true;
        return;
      }
      var matches = getChiefOptions().filter(function (label) {
        return norm(label).indexOf(value) !== -1 && norm(label) !== value;
      }).slice(0, 8);
      if (!matches.length) {
        row.innerHTML = '';
        row.hidden = true;
        return;
      }
      row.innerHTML = '<div class="chief-suggestions-list">' + matches.map(function (label) {
        return '<button class="chief-suggestion-option" data-complaint="' + esc(label) + '" type="button">' + esc(label) + '</button>';
      }).join('') + '</div>';
      row.hidden = false;
    }
    function addOtherSymptom() {
      var input = document.getElementById('symptomSearchInput');
      var hint = document.getElementById('symptomSearchHint');
      var grid = document.getElementById('customSymptomGrid');
      var block = document.getElementById('customSymptomsBlock');
      if (!input || !grid || !block) return;
      var text = clean(input.value);
      if (!text) {
        if (hint) hint.textContent = 'Type another complaint or symptom first.';
        input.focus();
        return;
      }
      if (existsAlready(text)) {
        if (hint) hint.textContent = 'Already listed. Select it from the list instead.';
        input.select();
        return;
      }
      block.hidden = false;
      var id = 'customSymptom_' + Date.now();
      grid.insertAdjacentHTML('beforeend', '<label class="symptom-check custom-added"><input id="' + id + '" type="checkbox" data-custom-symptom="' + esc(text) + '" checked><span>' + esc(text) + '</span><button type="button" class="remove-custom-symptom" data-remove-added-symptom aria-label="Remove">×</button></label>');
      input.value = '';
      if (hint) hint.textContent = 'Added to additional complaints/symptoms.';
      refreshSummary();
      var added = document.getElementById(id);
      if (added) added.closest('label').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    document.addEventListener('click', function (event) {
      var addBtn = event.target.closest && event.target.closest('#addCustomSymptomBtn');
      if (addBtn) {
        event.preventDefault();
        addOtherSymptom();
        return;
      }
      var removeBtn = event.target.closest && event.target.closest('[data-remove-added-symptom]');
      if (removeBtn) {
        event.preventDefault();
        var label = removeBtn.closest('label');
        if (label) label.remove();
        var block = document.getElementById('customSymptomsBlock');
        var grid = document.getElementById('customSymptomGrid');
        if (block && grid && !grid.querySelector('label')) block.hidden = true;
        refreshSummary();
        return;
      }
      var summaryChiefBtn = event.target.closest && event.target.closest('[data-remove-summary-chief]');
      if (summaryChiefBtn) {
        event.preventDefault();
        var chiefIdx = summaryChiefBtn.getAttribute('data-remove-summary-chief');
        var chiefRowEls = document.querySelectorAll('#selectedComplaints [data-selected-complaint]');
        var chiefTargetEl = chiefRowEls[Number(chiefIdx)];
        var chiefInnerBtn = chiefTargetEl && chiefTargetEl.querySelector('[data-remove-complaint]');
        if (chiefInnerBtn) { chiefInnerBtn.click(); } else if (chiefTargetEl) { chiefTargetEl.remove(); }
        refreshSummary();
        return;
      }
      var summaryChiefTextBtn = event.target.closest && event.target.closest('[data-remove-summary-chieftext]');
      if (summaryChiefTextBtn) {
        event.preventDefault();
        var removeVal = summaryChiefTextBtn.getAttribute('data-remove-summary-chieftext') || '';
        var chiefField = document.getElementById('chiefComplaint');
        if (chiefField) {
          var parts = clean(chiefField.value).split(/\s*,\s*/).filter(function (p) { return p && norm(p) !== norm(removeVal); });
          chiefField.value = parts.join(', ');
        }
        refreshSummary();
        return;
      }
      var summarySymptomBtn = event.target.closest && event.target.closest('[data-remove-summary-symptom]');
      if (summarySymptomBtn) {
        event.preventDefault();
        var symLabel = summarySymptomBtn.getAttribute('data-remove-summary-symptom') || '';
        var symCustom = summarySymptomBtn.getAttribute('data-remove-summary-symptom-custom') === '1';
        if (symCustom) {
          var customInput = findByAttr(document.getElementById('customSymptomGrid'), '[data-custom-symptom]', 'data-custom-symptom', symLabel);
          var customLabelEl = customInput && customInput.closest('label');
          if (customLabelEl) customLabelEl.remove();
          var csBlock = document.getElementById('customSymptomsBlock');
          var csGrid = document.getElementById('customSymptomGrid');
          if (csBlock && csGrid && !csGrid.querySelector('label')) csBlock.hidden = true;
        } else {
          var gridInput = findByAttr(document.getElementById('conditionSymptomGrid'), '[data-symptom]', 'data-symptom', symLabel);
          if (gridInput) {
            gridInput.checked = false;
            var symCard = gridInput.closest('.symptom-check');
            var symDc = symCard && symCard.querySelector('.symptom-detail-controls');
            if (symDc) symDc.hidden = true;
          }
        }
        refreshSummary();
        return;
      }
      var summaryRedflagBtn = event.target.closest && event.target.closest('[data-remove-summary-redflag]');
      if (summaryRedflagBtn) {
        event.preventDefault();
        var rfLabel = summaryRedflagBtn.getAttribute('data-remove-summary-redflag') || '';
        var rfInput = findByAttr(document.getElementById('redFlagGrid'), '[data-redflag]', 'data-redflag', rfLabel);
        if (rfInput) {
          rfInput.checked = false;
          var rfCard = rfInput.closest('.symptom-check');
          var rfDc = rfCard && rfCard.querySelector('.symptom-detail-controls');
          if (rfDc) rfDc.hidden = true;
        }
        refreshSummary();
        return;
      }
      var chip = event.target.closest && event.target.closest('#chiefComplaintSuggestionRow [data-complaint]');
      if (chip) {
        var chief = document.getElementById('chiefComplaint');
        if (chief) chief.value = chip.getAttribute('data-complaint') || chip.textContent.trim();
        hideChiefDropdown();
        refreshSummary();
        return;
      }
      if (!event.target.closest || !event.target.closest('.chief-complaint-field')) {
        hideChiefDropdown();
      }
    }, true);
    document.addEventListener('keydown', function (event) {
      if (event.target && event.target.id === 'symptomSearchInput' && event.key === 'Enter') {
        event.preventDefault();
        addOtherSymptom();
      }
    }, true);
    document.addEventListener('input', function (event) {
      if (event.target && event.target.id === 'chiefComplaint') {
        refreshSummary();
        updateChiefDropdown();
      }
      if (event.target && event.target.id === 'symptomSearchInput') {
        var hint = document.getElementById('symptomSearchHint');
        var value = clean(event.target.value);
        if (hint) hint.textContent = !value ? 'Use this only when the complaint or symptom is not listed above.' : (existsAlready(value) ? 'Already listed. Select it from the list instead.' : 'Press Enter or click Add to include it as an additional symptom.');
      }
    }, true);
    document.addEventListener('focusin', function (event) {
      if (event.target && event.target.id === 'chiefComplaint') updateChiefDropdown();
    }, true);
    document.addEventListener('keydown', function (event) {
      if (event.target && event.target.id === 'chiefComplaint' && event.key === 'Escape') hideChiefDropdown();
    }, true);
    document.addEventListener('change', function (event) {
      if (event.target && event.target.closest && event.target.closest('#pane-c-complaints')) {
        if (event.target.matches && event.target.matches('#conditionSymptomGrid input[type="checkbox"], #redFlagGrid input[type="checkbox"], #customSymptomGrid input[type="checkbox"]') && event.target.checked) {
          var noComplaints = document.getElementById('noComplaintsToday');
          if (noComplaints) noComplaints.checked = false;
          document.getElementById('pane-c-complaints')?.classList.remove('complaints-none-selected');
        }
        refreshSummary();
      }
    }, true);
    window.addOtherComplaintSymptom = addOtherSymptom;
    window.__refreshVisitComplaintSummary = refreshSummary;
  })();

(function initCareLabTestSearch() {
  const LAB_TEST_CATALOG = [
    { name: 'Complete blood count (CBC)', group: 'Hematology' },
    { name: 'Malaria blood smear', group: 'Parasitology' },
    { name: 'Malaria rapid diagnostic test', group: 'Parasitology' },
    { name: 'Urinalysis', group: 'Urine' },
    { name: 'Urine pregnancy test', group: 'Pregnancy' },
    { name: 'Random blood sugar', group: 'Diabetes' },
    { name: 'Fasting blood sugar', group: 'Diabetes' },
    { name: 'HbA1c', group: 'Diabetes' },
    { name: 'Creatinine', group: 'Renal' },
    { name: 'Urea', group: 'Renal' },
    { name: 'Electrolytes (Na, K)', group: 'Renal' },
    { name: 'Lipid panel', group: 'Cardiovascular' },
    { name: 'Liver function tests (ALT/AST)', group: 'Liver' },
    { name: 'Hepatitis B surface antigen', group: 'Serology' },
    { name: 'HIV rapid test', group: 'Serology' },
    { name: 'Stool examination', group: 'Parasitology' },
    { name: 'Chest X-ray', group: 'Imaging' },
    { name: 'ECG', group: 'Cardiology' },
    { name: 'Microalbuminuria', group: 'Renal' },
    { name: 'Sputum AFB', group: 'TB' }
  ];

  let selectedAdditionalLabs = [];
  let nurseRapidLabResults = [];

  function clean(value) { return String(value || '').replace(/\s+/g, ' ').trim(); }
  function norm(value) { return clean(value).toLowerCase(); }
  function esc(value) {
    return String(value || '').replace(/[&<>'"]/g, function (ch) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' })[ch];
    });
  }
  function getProcessingTests() {
    const rows = Array.from(document.querySelectorAll('#c-lab-results .lab-processing-table tbody tr'));
    return rows.map(function (row) { return clean(row.cells && row.cells[0] ? row.cells[0].innerText : ''); }).filter(Boolean);
  }
  function existsInSelectedOrProcessing(name) {
    const n = norm(name);
    if (!n) return false;
    if (selectedAdditionalLabs.some(function (x) { return norm(x) === n; })) return true;
    return getProcessingTests().some(function (x) { return norm(x) === n; });
  }

  function selectedCommonLabInputs() {
    return Array.from(document.querySelectorAll('#lab-grid input[type="checkbox"]:checked'));
  }
  function updateCommonLabSelectedHint() {
    // The inline lab controller (index.html) owns the hint now; defer to it so the
    // two don't overwrite each other with conflicting text.
    if (typeof window.__labGridHint === 'function') { window.__labGridHint(); return; }
    const hint = document.getElementById('commonLabSelectedHint');
    if (!hint) return;
    const count = selectedCommonLabInputs().length;
    hint.textContent = count ? (count + ' common test' + (count === 1 ? '' : 's') + ' selected.') : 'No common lab test selected.';
  }

  // Repopulate the Next Appointment tab from the patient's saved appointment so
  // reopening the modal shows real persisted data instead of static placeholders.
  window.loadCareNextAppointment = function (patient) {
    patient = patient || window.currentCarePatient || {};
    if (typeof fetchPatientNextAppointment !== 'function') return;
    Promise.resolve(fetchPatientNextAppointment(patient)).then(function (appt) {
      // Only hydrate a genuinely FUTURE booking. An appointment dated today or earlier is
      // the CURRENT/past visit (today's appointment is why the patient is on the worklist) —
      // it must NOT suppress the protocol suggestion for the NEXT visit.
      var _td = new Date(); var _todayIso = _td.getFullYear() + '-' + ('0' + (_td.getMonth() + 1)).slice(-2) + '-' + ('0' + _td.getDate()).slice(-2);
      if (!appt || !appt.appointment_date || String(appt.appointment_date).slice(0, 10) <= _todayIso) { prefillNextAppointmentFromProtocol(); return; } // no future appt → propose next visit from protocol
      var enumToLabel = {
        ncd_followup: 'NCD follow-up', lab_review: 'Lab review',
        bp_confirmation: 'BP confirmation', bs_confirmation: 'BS confirmation',
        refill: 'Medication refill', counselling: 'Counselling',
        urgent: 'NCD follow-up', transfer_review: 'Lab review'
      };
      var dateEl = document.getElementById('nextAppointmentDate');
      if (dateEl) dateEl.value = String(appt.appointment_date).slice(0, 10);
      var vtEl = document.getElementById('nextAppointmentVisitType');
      if (vtEl && appt.visit_type && enumToLabel[appt.visit_type]) {
        var want = enumToLabel[appt.visit_type];
        Array.prototype.forEach.call(vtEl.options, function (o) { if (o.value === want || o.textContent === want) vtEl.value = o.value; });
      }
      var rsEl = document.getElementById('nextAppointmentReason');
      if (rsEl && appt.reason) rsEl.value = appt.reason;
      var inEl = document.getElementById('nextAppointmentInstructions');
      if (inEl && appt.instructions) inEl.value = appt.instructions;

      // Rebuild the selected planned-labs grid from saved rows (only what the user saved).
      prefillNextAppointmentLabs();
      if (Array.isArray(appt.planned_labs) && appt.planned_labs.length) {
        var grid = document.getElementById('nextAppointmentLabGrid');
        if (grid) {
          grid.innerHTML = '';
          appt.planned_labs.forEach(function (l) {
            var name = (l && (l.test_name || l.name)) ? (l.test_name || l.name) : String(l);
            if (!name) return;
            // Label with the catalogue name; data-remove-next-lab keeps the
            // stored name, which is what the remove handler matches on.
            var shown = (typeof window.labDisplayName === 'function') ? window.labDisplayName(name) : name;
            grid.insertAdjacentHTML('beforeend', '<label class="check-item"><input checked type="checkbox"/><span>' + esc(shown) + '</span><button class="next-lab-remove" data-remove-next-lab="' + esc(name) + '" type="button" aria-label="Remove ' + esc(name) + '">×</button></label>');
          });
          if (typeof updateNextAppointmentLabHint === 'function') updateNextAppointmentLabHint();
        }
      }

      // Refresh the header / overview "Next" chips.
      var iso = String(appt.appointment_date).slice(0, 10);
      var h = document.getElementById('c-next-header'); if (h) h.textContent = iso;
      var o = document.getElementById('c-overview-next'); if (o) o.textContent = iso;
      var sum = document.querySelector('#pane-c-appointment .appointment-fit-summary b');
      if (sum) sum.textContent = 'Next: ' + iso;
    }).catch(function () { prefillNextAppointmentLabs(); /* nothing pre-selected on error */ });
  };

  function nextAppointmentLabNames() {
    return Array.from(document.querySelectorAll('#nextAppointmentLabGrid .check-item span'))
      .map(function (span) { return clean(span.textContent); })
      .filter(Boolean);
  }
  function updateNextAppointmentLabHint() {
    const hint = document.getElementById('nextLabSearchHint');
    if (!hint) return;
    const count = nextAppointmentLabNames().length;
    hint.textContent = count ? (count + ' lab' + (count === 1 ? '' : 's') + ' selected for next visit.') : 'No lab selected for next visit.';
  }
  // Propose the next visit from the HEARTS protocol when nothing is saved yet:
  // interval-based date, matching visit type, rationale hint, and protocol-aware labs.
  function prefillNextAppointmentFromProtocol(skipLabs) {
    var plan = (typeof window.protocolReviewPlan === 'function') ? window.protocolReviewPlan() : null;
    var dateEl = document.getElementById('nextAppointmentDate');
    var vtEl = document.getElementById('nextAppointmentVisitType');
    var hint = document.getElementById('apptReviewHint');
    if (vtEl && plan && plan.visitType) {
      Array.prototype.forEach.call(vtEl.options, function (o) { if (o.textContent === plan.visitType || o.value === plan.visitType) vtEl.value = o.value; });
    }
    if (hint) hint.textContent = plan ? ((plan.emergency ? '⚠ ' : 'Suggested: ') + plan.reason) : '';
    if (dateEl && !dateEl.value && plan && plan.date && !plan.emergency) {
      dateEl.value = plan.date; // optimistic; rolled back to the latest open clinic day below
      if (typeof fetchPrevOpenDay === 'function') {
        Promise.resolve(fetchPrevOpenDay(plan.date)).then(function (r) {
          if (r && r.date) {
            dateEl.value = r.date;
            if (r.shifted && hint) hint.textContent = 'Suggested: ' + plan.reason + ' — clinic closed that day (' + (r.reason || 'closed') + '); moved earlier so medication lasts';
          }
        }).catch(function () {});
      }
    }
    if (!skipLabs) prefillNextAppointmentLabs();
  }
  // Live recompute when today's BP changes: refresh date/visit/rationale, keep selected labs.
  window.recomputeNextAppointment = function () {
    var d = document.getElementById('nextAppointmentDate'); if (d) d.value = '';
    prefillNextAppointmentFromProtocol(true);
  };
  // 2026-09-25: no lab is pre-selected for the next visit any more - the
  // clinician picks what the patient needs (suggestion buttons or search).
  // This only empties the grid so labs from the previous patient never stay.
  function prefillNextAppointmentLabs() {
    var grid = document.getElementById('nextAppointmentLabGrid');
    if (!grid) return;
    grid.innerHTML = '<div class="next-lab-empty">No lab selected yet.</div>';
    if (typeof updateNextAppointmentLabHint === 'function') updateNextAppointmentLabHint();
  }
  function hideNextAppointmentLabResults() {
    const results = document.getElementById('nextLabSearchResults');
    if (results) results.hidden = true;
  }
  function showNextAppointmentLabResults() {
    const input = document.getElementById('nextLabSearchInput');
    const results = document.getElementById('nextLabSearchResults');
    if (!input || !results) return;
    const q = norm(input.value);
    const selected = nextAppointmentLabNames().map(norm);
    const matches = LAB_TEST_CATALOG.filter(function (item) {
      return !selected.includes(norm(item.name)) && (!q || norm(item.name).includes(q) || norm(item.group).includes(q));
    }).slice(0, 8);
    results.innerHTML = '';
    if (!matches.length && q) {
      results.innerHTML = '<li data-next-lab-test="' + esc(input.value) + '"><span>Add “' + esc(input.value) + '”</span><small>Custom</small></li>';
    } else {
      matches.forEach(function (item) {
        results.insertAdjacentHTML('beforeend', '<li data-next-lab-test="' + esc(item.name) + '"><span>' + esc(item.name) + '</span></li>');
      });
    }
    results.hidden = false;
  }
  function addNextAppointmentLab(name) {
    const input = document.getElementById('nextLabSearchInput') || document.getElementById('nextOtherLabInput');
    const grid = document.getElementById('nextAppointmentLabGrid');
    const labName = clean(name || (input ? input.value : ''));
    if (!labName || !grid) return;
    const exists = nextAppointmentLabNames().some(function (x) { return norm(x) === norm(labName); });
    if (exists) {
      if (input) { input.value = ''; input.placeholder = 'This lab is already selected'; }
      hideNextAppointmentLabResults();
      return;
    }
    grid.insertAdjacentHTML('beforeend', '<label class="check-item"><input checked type="checkbox"/><span>' + esc(labName) + '</span><button class="next-lab-remove" data-remove-next-lab="' + esc(labName) + '" type="button" aria-label="Remove ' + esc(labName) + '">×</button></label>');
    if (input) { input.value = ''; input.placeholder = 'Search lab test or type another test…'; input.focus(); }
    hideNextAppointmentLabResults();
    updateNextAppointmentLabHint();
  }
  function renderSelectedAdditionalLabs() {
    const box = document.getElementById('selectedLabTests');
    if (!box) return;
    if (!selectedAdditionalLabs.length) {
      box.innerHTML = '<span class="empty-selected-tests">No extra lab selected.</span>';
      const k = document.getElementById('labKpiExtra'); if (k) k.textContent = '0';
      return;
    }
    box.innerHTML = selectedAdditionalLabs.map(function (name) {
      return '<span class="selected-lab-test" data-lab-chip="' + esc(name) + '"><span>' + esc(name) + '</span><button type="button" data-remove-lab-test="' + esc(name) + '" aria-label="Remove">×</button></span>';
    }).join('') + '<button type="button" class="btn btn-primary lab-order-extra-btn" id="orderAdditionalLabTestsBtn">Order selected extra tests</button>';
    const k = document.getElementById('labKpiExtra'); if (k) k.textContent = String(selectedAdditionalLabs.length);
  }

  const NURSE_RAPID_TESTS = {
    'Random blood glucose': { type: 'number', unit: 'mg/dL', units: ['mg/dL', 'mmol/L'], placeholder: 'e.g. 140', abnormal: function (v) { return Number(v) >= 200 ? 'High glucose' : ''; } },
    'Fasting blood glucose': { type: 'number', unit: 'mg/dL', units: ['mg/dL', 'mmol/L'], placeholder: 'e.g. 95', abnormal: function (v) { return Number(v) >= 126 ? 'High fasting glucose' : ''; } },
    'Urine dipstick protein': { type: 'select', options: ['Negative', 'Trace', '+', '++', '+++'], abnormal: function (v) { return v && v !== 'Negative' ? 'Protein positive' : ''; } },
    'Urine dipstick glucose': { type: 'select', options: ['Negative', 'Trace', '+', '++', '+++'], abnormal: function (v) { return v && v !== 'Negative' ? 'Glucose positive' : ''; } },
    'Urine dipstick ketones': { type: 'select', options: ['Negative', 'Trace', '+', '++', '+++'], abnormal: function (v) { return v && v !== 'Negative' ? 'Ketones positive' : ''; } },
    'Pregnancy test': { type: 'select', options: ['Negative', 'Positive'], abnormal: function () { return ''; } }, // both results are normal physiological states; not an abnormality
    'POC HbA1c': { type: 'number', unit: '%', units: ['%'], placeholder: 'e.g. 7.2', abnormal: function (v) { return Number(v) >= 7 ? 'Above target' : ''; } },
    'POC total cholesterol': { type: 'number', unit: 'mg/dL', units: ['mg/dL', 'mmol/L'], placeholder: 'e.g. 180', abnormal: function (v) { return Number(v) >= 200 ? 'High cholesterol' : ''; } }
  };

  function currentNurseRapidConfig() {
    const select = document.getElementById('nurseRapidTestSelect');
    const name = select && select.value ? select.value : 'Random blood glucose';
    return { name: name, config: NURSE_RAPID_TESTS[name] || NURSE_RAPID_TESTS['Random blood glucose'] };
  }

  function renderNurseRapidResultInput() {
    const slot = document.getElementById('nurseRapidResultSlot');
    if (!slot) return;
    const current = currentNurseRapidConfig();
    const cfg = current.config;
    if (cfg.type === 'select') {
      slot.innerHTML = '<select id="nurseRapidResultValue">' + cfg.options.map(function (option) { return '<option>' + esc(option) + '</option>'; }).join('') + '</select>';
      return;
    }
    const units = cfg.units || [cfg.unit || ''];
    slot.innerHTML = '<div class="rapid-result-pair"><input id="nurseRapidResultValue" inputmode="decimal" placeholder="' + esc(cfg.placeholder || 'Result') + '" type="number" step="0.1"/><select id="nurseRapidResultUnit">' + units.map(function (unit) { return '<option' + (unit === cfg.unit ? ' selected' : '') + '>' + esc(unit) + '</option>'; }).join('') + '</select></div>';
  }

  function nurseRapidResultText() {
    const valueEl = document.getElementById('nurseRapidResultValue');
    const unitEl = document.getElementById('nurseRapidResultUnit');
    const value = clean(valueEl ? valueEl.value : '');
    const unit = clean(unitEl ? unitEl.value : '');
    return value ? (value + (unit ? ' ' + unit : '')) : '';
  }

  function renderNurseRapidResults() {
    const list = document.getElementById('nurseRapidResultsList');
    const k = document.getElementById('labKpiNurseRapid');
    if (k) k.textContent = String(nurseRapidLabResults.length);
    if (!list) return;
    if (!nurseRapidLabResults.length) {
      list.innerHTML = '<span class="empty-selected-tests">No nurse rapid test recorded yet.</span>';
      return;
    }
    list.innerHTML = nurseRapidLabResults.map(function (item) {
      return '<span class="nurse-rapid-chip"><b>' + esc(item.test) + '</b><small>' + esc(item.result) + '</small>' + (item.flag ? '<em class="nurse-rapid-alert">' + esc(item.flag) + '</em>' : '') + '<button type="button" data-remove-nurse-rapid="' + esc(item.id) + '" aria-label="Remove rapid result">×</button></span>';
    }).join('');
  }

  // Load the patient's saved point-of-care (rapid) results into the list.
  window.loadCareRapid = function (patient) {
    patient = patient || window.currentCarePatient || {};
    if (typeof fetchRapidTests !== 'function' || !(patient.id || patient.code)) { return; }
    Promise.resolve(fetchRapidTests(patient)).then(function (rows) {
      nurseRapidLabResults = (rows || []).map(function (r) {
        return {
          id: 'nr-db-' + r.id, dbId: r.id, test: r.test_name,
          result: r.result_value + (r.result_unit ? (' ' + r.result_unit) : ''),
          flag: (r.result_flag && r.result_flag !== 'unknown' && r.result_flag !== 'normal') ? r.result_flag : '',
          note: '', status: 'Completed — nurse performed'
        };
      });
      renderNurseRapidResults();
    }).catch(function () {});
  };

  function saveNurseRapidResult() {
    const noLabs = document.getElementById('noLabTestsNeeded');
    if (noLabs && noLabs.checked) return;
    const current = currentNurseRapidConfig();
    const result = nurseRapidResultText();
    const resultEl = document.getElementById('nurseRapidResultValue');
    if (!result) {
      if (resultEl) resultEl.focus();
      return;
    }
    const noteEl = document.getElementById('nurseRapidNote');
    const rawValue = clean(resultEl ? resultEl.value : '');
    const flag = current.config.abnormal ? current.config.abnormal(rawValue) : '';
    const rapidItem = {
      id: 'nr-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
      test: current.name,
      result: result,
      flag: flag,
      note: clean(noteEl ? noteEl.value : ''),
      status: 'Completed — nurse performed'
    };
    nurseRapidLabResults.push(rapidItem);
    // Persist to rapid_tests (point-of-care). Surface failures instead of hiding them.
    var rp = window.currentCarePatient || {};
    // Fallback: recover the patient code from the open modal header if identity is missing.
    var domCode = (function () {
      var sub = document.getElementById('c-sub');
      var m = sub && String(sub.textContent || '').match(/\b[A-Z]{2,}-\d+\b/i);
      return m ? m[0] : null;
    })();
    var pid = rp.id || null;
    var pcode = rp.code || domCode || null;
    function rapidErr(msg) {
      var s = document.getElementById('c-lab-summary');
      if (s) s.innerHTML = '<div class="lab-status-card processing"><span class="lab-status-dot"></span><div><b>' + esc(msg) + '</b><small>Point-of-care result could not be saved to the record.</small></div></div>';
    }
    if (typeof saveRapidTest !== 'function' || !(pid || pcode)) {
      rapidErr('Open a patient before recording a rapid test');
    } else {
      const unitEl = document.getElementById('nurseRapidResultUnit');
      // positive/negative are the RESULT (already in result_value); the flag is the
      // interpretation only. Any non-empty abnormal label → 'abnormal', else 'normal'.
      const enumFlags = ['normal', 'high', 'low', 'critical', 'abnormal', 'unknown'];
      const fl = String(flag || '').toLowerCase();
      const resFlag = enumFlags.indexOf(fl) > -1 ? fl : (flag ? 'abnormal' : 'normal');
      Promise.resolve(saveRapidTest({ patient_id: pid, patient_code: pcode, encounter_id: rp.encounterId || null, test_name: current.name, result_value: rawValue, result_unit: unitEl ? clean(unitEl.value) : null, result_flag: resFlag }))
        .then(function (res) {
          if (res && res.ok === false) { rapidErr(res.error || 'Could not save rapid test'); return; }
          var data = res && res.data ? res.data : null;
          if (data && data.id) rapidItem.dbId = data.id;
          if (data && data.encounter_id && window.currentCarePatient) window.currentCarePatient.encounterId = data.encounter_id;
        })
        .catch(function (err) { rapidErr('Could not save rapid test: ' + (err && err.message || err)); });
    }
    if (noteEl) noteEl.value = '';
    renderNurseRapidResultInput();
    renderNurseRapidResults();
    const summary = document.getElementById('c-lab-summary');
    if (summary && !document.querySelector('#c-lab-results .lab-processing-table tbody tr')) {
      summary.innerHTML = '<div class="lab-status-card ready"><span class="lab-status-dot"></span><div><b>Nurse rapid result recorded</b><small>Point-of-care result saved directly by nurse. No laboratory pending status created.</small></div></div>';
    }
  }

    let labSearchTimeout = null;
  async function showLabSearchResults() {
    const input = document.getElementById('labTestSearchInput');
    const list = document.getElementById('labTestSearchResults');
    if (!input || !list) return;
    const q = norm(input.value);
    if (!q) { list.hidden = true; list.innerHTML = ''; return; }
    
    clearTimeout(labSearchTimeout);
    labSearchTimeout = setTimeout(async () => {
      try {
        const res = await apiCall('GET', API_BASE + '/lab-tests.php?action=catalog&q=' + encodeURIComponent(q));
        if (!res || !res.ok || !res.data || !res.data.data) return;
        const matches = res.data.data.slice(0, 8).map(t => ({ name: t.display_name, group: t.sample_type || 'Lab', id: t.id }));
        if (!matches.length) { list.hidden = true; list.innerHTML = ''; return; }
        list.innerHTML = matches.map(function (item) {
          const disabled = existsInSelectedOrProcessing(item.name);
          return '<li data-lab-test="' + esc(item.name) + '" class="' + (disabled ? 'disabled' : '') + '"><span>' + esc(item.name) + '</span>' + (disabled ? '<small>Already selected/processing</small>' : '') + '</li>';
        }).join('');
        list.hidden = false;
      } catch (e) { console.error(e); }
    }, 300);
  }
  function addAdditionalLabTest(name) {
    const input = document.getElementById('labTestSearchInput');
    const text = clean(name || (input ? input.value : ''));
    if (!text) { if (input) input.focus(); return; }
    if (existsInSelectedOrProcessing(text)) {
      if (input) { input.value = ''; input.placeholder = 'This test is already selected or being processed'; }
      hideLabSearchResults();
      return;
    }
    const noLabs = document.getElementById('noLabTestsNeeded');
    if (noLabs) noLabs.checked = false;
    document.getElementById('pane-c-labs')?.classList.remove('labs-none-selected');
    selectedAdditionalLabs.push(text);
    if (input) { input.value = ''; input.placeholder = 'Search lab test or type a custom test…'; input.focus(); }
    hideLabSearchResults();
    renderSelectedAdditionalLabs();
  }
  function hideLabSearchResults() {
    const list = document.getElementById('labTestSearchResults');
    if (list) { list.hidden = true; list.innerHTML = ''; }
  }

  // (Removed) confirmCommonLabTests() — was a demo-only "Confirm selected tests" path
  // whose button (#confirmCommonLabTestsBtn) no longer exists in the markup. The real
  // persistence path is the inline controller's "Save lab order" (window.persistLabOrder).

  function markAdditionalLabsOrdered() {
    if (!selectedAdditionalLabs.length) return;
    // Persist for real: the inline controller's persistLabOrder() harvests these chips
    // (via #selectedLabTests [data-remove-lab-test]) and POSTs them to lab-tests.php.
    // Only clear the chips once the save succeeds, then loadCareLabs re-renders the
    // real processing table.
    if (typeof window.persistLabOrder !== 'function') return;
    Promise.resolve(window.persistLabOrder()).then(function (res) {
      if (res && res.ok === false) return; // keep chips so the user can retry
      selectedAdditionalLabs = [];
      renderSelectedAdditionalLabs();
      const k = document.getElementById('labKpiExtra'); if (k) k.textContent = '0';
    }).catch(function () {});
  }

  document.addEventListener('input', function (event) {
    if (event.target && event.target.id === 'labTestSearchInput') showLabSearchResults();
    
  }, true);

  document.addEventListener('change', function (event) {
    if (event.target && event.target.closest && event.target.closest('#lab-grid')) {
      if (event.target.checked) { const noLabs = document.getElementById('noLabTestsNeeded'); if (noLabs) noLabs.checked = false; document.getElementById('pane-c-labs')?.classList.remove('labs-none-selected'); }
      updateCommonLabSelectedHint();
    }
    if (event.target && event.target.id === 'noLabTestsNeeded') applyNoLabTestsState();
    if (event.target && event.target.id === 'nurseRapidTestSelect') renderNurseRapidResultInput();
  }, true);
  document.addEventListener('keydown', function (event) {
    if (event.target && event.target.id === 'labTestSearchInput' && event.key === 'Enter') {
      event.preventDefault();
      const first = document.querySelector('#labTestSearchResults li:not(.disabled)');
      addAdditionalLabTest(first ? first.getAttribute('data-lab-test') : event.target.value);
    }
    if (event.target && event.target.id === 'labTestSearchInput' && event.key === 'Escape') hideLabSearchResults();
    
    
    if (event.target && event.target.id === 'nextOtherLabInput' && event.key === 'Enter') {
      event.preventDefault();
      addNextOtherLab();
    }
  }, true);
  document.addEventListener('click', function (event) {
    const addSearchNextLabBtn = event.target.closest && event.target.closest('#addNextLabBtn');
    if (addSearchNextLabBtn) {
      event.preventDefault();
      const first = document.querySelector('#nextLabSearchResults li');
      const input = document.getElementById('nextLabSearchInput');
      addNextAppointmentLab(input && input.value ? input.value : (first ? first.getAttribute('data-next-lab-test') : ''));
      return;
    }
    const nextLabItem = event.target.closest && event.target.closest('#nextLabSearchResults li');
    if (nextLabItem) {
      event.preventDefault();
      addNextAppointmentLab(nextLabItem.getAttribute('data-next-lab-test'));
      return;
    }
    const removeNextLab = event.target.closest && event.target.closest('[data-remove-next-lab]');
    if (removeNextLab) {
      event.preventDefault();
      removeNextLab.closest('.check-item')?.remove();
      updateNextAppointmentLabHint();
      return;
    }
    const addNextLabBtn = event.target.closest && event.target.closest('#addNextOtherLabBtn');
    if (addNextLabBtn) {
      event.preventDefault();
      addNextOtherLab();
      return;
    }
    const removeNextOtherLab = event.target.closest && event.target.closest('[data-remove-next-other-lab]');
    if (removeNextOtherLab) {
      event.preventDefault();
      const name = removeNextOtherLab.getAttribute('data-remove-next-other-lab');
      removeNextOtherLab.closest('[data-next-other-lab]')?.remove();
      Array.from(document.querySelectorAll('#nextAppointmentLabGrid .other-next-lab')).forEach(function (label) {
        if (norm(label.innerText) === norm(name)) label.remove();
      });
      const list = document.getElementById('nextOtherLabList');
      if (list && !list.querySelector('[data-next-other-lab]')) list.innerHTML = '<span class="empty-selected-tests">No other lab added.</span>';
      return;
    }
    const saveRapid = event.target.closest && event.target.closest('#saveNurseRapidTestBtn');
    if (saveRapid) {
      event.preventDefault();
      saveNurseRapidResult();
      return;
    }
    const removeRapid = event.target.closest && event.target.closest('[data-remove-nurse-rapid]');
    if (removeRapid) {
      event.preventDefault();
      const id = removeRapid.getAttribute('data-remove-nurse-rapid');
      const gone = nurseRapidLabResults.filter(function (item) { return item.id === id; })[0];
      if (gone && gone.dbId && typeof deleteRapidTest === 'function') { Promise.resolve(deleteRapidTest(gone.dbId)).catch(function () {}); }
      nurseRapidLabResults = nurseRapidLabResults.filter(function (item) { return item.id !== id; });
      renderNurseRapidResults();
      return;
    }
    const addBtn = event.target.closest && event.target.closest('#addCustomLabTestBtn');
    if (addBtn) {
      event.preventDefault();
      const first = document.querySelector('#labTestSearchResults li:not(.disabled)');
      const input = document.getElementById('labTestSearchInput');
      addAdditionalLabTest(input && input.value ? input.value : (first ? first.getAttribute('data-lab-test') : ''));
      return;
    }
    const item = event.target.closest && event.target.closest('#labTestSearchResults li');
    if (item) {
      event.preventDefault();
      if (!item.classList.contains('disabled')) addAdditionalLabTest(item.getAttribute('data-lab-test'));
      return;
    }
    const remove = event.target.closest && event.target.closest('[data-remove-lab-test]');
    if (remove) {
      event.preventDefault();
      const name = remove.getAttribute('data-remove-lab-test');
      selectedAdditionalLabs = selectedAdditionalLabs.filter(function (x) { return norm(x) !== norm(name); });
      renderSelectedAdditionalLabs();
      return;
    }
    const order = event.target.closest && event.target.closest('#orderAdditionalLabTestsBtn');
    if (order) {
      event.preventDefault();
      markAdditionalLabsOrdered();
      return;
    }
    if (!event.target.closest || !event.target.closest('.lab-test-search-card')) hideLabSearchResults();
    if (!event.target.closest || !event.target.closest('.next-lab-search-card')) hideNextAppointmentLabResults();
  }, true);

  function applyNoLabTestsState() {
    const cb = document.getElementById('noLabTestsNeeded');
    const pane = document.getElementById('pane-c-labs');
    const note = document.getElementById('noLabTestsNote');
    if (!cb || !pane) return;
    pane.classList.toggle('labs-none-selected', cb.checked);
    if (cb.checked) {
      selectedAdditionalLabs = [];
      renderSelectedAdditionalLabs();
      document.querySelectorAll('#lab-grid input[type="checkbox"]').forEach(function (input) { input.checked = false; });
      updateCommonLabSelectedHint();
      if (note) note.textContent = 'Documented: no lab tests needed today. Add/select a test to reverse this.';
    } else if (note) {
      note.textContent = 'Use this when labs were clinically reviewed and intentionally not requested.';
    }
  }

  function addNextOtherLab() {
    const input = document.getElementById('nextOtherLabInput');
    addNextAppointmentLab(input ? input.value : '');
  }

  renderNurseRapidResultInput();
  renderNurseRapidResults();

  window.resetAdditionalLabTests = function () {
    selectedAdditionalLabs = [];
    hideLabSearchResults();
    renderSelectedAdditionalLabs();
    updateCommonLabSelectedHint();
  };
  updateCommonLabSelectedHint();
  updateNextAppointmentLabHint();
})();
    

// --- MEDISOFT VITALS TRENDS ---
window.fetchAndRenderMedisoftTrends = function(patientId) {
    if (!patientId) return;
    fetch('api/vitals-trends.php?patient_id=' + patientId)
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.bp && data.sugar) {
                renderBpChart(data.bp);
                renderBsChart(data.sugar);
            }
        }).catch(function(err) { console.error(err); });
};

function renderBpChart(bpData) {
    if (!bpData || !bpData.length) {
        document.querySelectorAll('#bp-chart, #bp-chart-c').forEach(function(svg) {
            svg.innerHTML = '<text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle" fill="#666">No records in the last 12 months</text>';
        });
        return;
    }
    
    // Sort oldest to newest
    bpData.reverse();
    
    let w = 760, h = 170;
    let minX = 44, maxX = 730;
    let minY = 28, maxY = 132;
    
    // Map values to coordinates (assuming max BP ~200, min ~50)
    // 140 is at Y=72, 90 is... wait, Y axis is inverted.
    // Let's use simple scaling: 200 = 28, 50 = 132
    function gety(val) {
        val = parseFloat(val);
        if (isNaN(val)) return 132;
        let p = (200 - val) / 150; 
        let y = 28 + (p * (132 - 28));
        return Math.max(28, Math.min(132, y));
    }
    
    let stepX = bpData.length > 1 ? (maxX - minX - 10) / (bpData.length - 1) : 0;
    
    let redPts = [];
    let bluePts = [];
    let labels = [];
    
    for (let i = 0; i < bpData.length; i++) {
        let x = minX + 10 + (i * stepX);
        if (bpData.length === 1) x = (maxX + minX) / 2;
        
        let sys = bpData[i].systolic_bp;
        let dia = bpData[i].diastolic_bp;
        let date = new Date(bpData[i].visit_date);
        let month = date.toLocaleString('default', { month: 'short' });
        
        let sy = gety(sys);
        let dy = gety(dia);
        
        redPts.push(`${x},${sy}`);
        bluePts.push(`${x},${dy}`);
        
        labels.push(`
            <circle class="pt-red" cx="${x}" cy="${sy}" r="3.6"/>
            <text x="${x-7}" y="${sy-8}">${sys}</text>
            <circle class="pt-blue" cx="${x}" cy="${dy}" r="3.6"/>
            <text x="${x-6}" y="${dy-6}">${dia}</text>
            <text class="month-label" x="${x-7}" y="153">${month}</text>
        `);
    }
    
    const html = `
        <line class="axis" x1="44" y1="132" x2="730" y2="132"/><line class="axis" x1="44" y1="28" x2="44" y2="132"/>
        <line class="target" x1="44" y1="${gety(140)}" x2="730" y2="${gety(140)}"/><text x="50" y="${gety(140)-4}">Target 140/90</text>
        <polyline class="line-red" points="${redPts.join(' ')}"/>
        <polyline class="line-blue" points="${bluePts.join(' ')}"/>
        <g>${labels.join('')}</g>
    `;
    
    document.querySelectorAll('#bp-chart, #bp-chart-c').forEach(svg => {
        svg.innerHTML = html;
    });
}

function renderBsChart(bsData) {
    if (!bsData || !bsData.length) {
        document.querySelectorAll('#bs-chart, #bs-chart-c').forEach(svg => {
            svg.innerHTML = '<text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle" fill="#666">No records in the last 6 months</text>';
        });
        return;
    }
    
    bsData.reverse();
    let w = 380, h = 128;
    let minX = 32, maxX = 360;
    
    function gety(val) {
        val = parseFloat(val);
        if (isNaN(val)) return 98;
        let p = (300 - val) / 250; 
        let y = 20 + (p * (98 - 20));
        return Math.max(20, Math.min(98, y));
    }
    
    let stepX = bsData.length > 1 ? (maxX - minX - 10) / (bsData.length - 1) : 0;
    
    let pts = [];
    let labels = [];
    
    for (let i = 0; i < bsData.length; i++) {
        let x = minX + 8 + (i * stepX);
        if (bsData.length === 1) x = (maxX + minX) / 2;
        
        let val = bsData[i].sugar_level || bsData[i].fasting_blood_sugar;
        let date = new Date(bsData[i].visit_date);
        let month = date.toLocaleString('default', { month: 'short' });
        
        let y = gety(val);
        pts.push(`${x},${y}`);
        
        labels.push(`
            <circle class="pt-accent" cx="${x}" cy="${y}" r="3.6"/>
            <text x="${x-7}" y="${y-8}">${val}</text>
            <text class="month-label" x="${x-7}" y="118">${month}</text>
        `);
    }
    
    const html = `
        <line class="axis" x1="32" y1="98" x2="360" y2="98"/><line class="axis" x1="32" y1="20" x2="32" y2="98"/>
        <line class="target" x1="32" y1="${gety(120)}" x2="360" y2="${gety(120)}"/><text x="36" y="${gety(120)-4}">Target</text>
        <polyline class="line-accent" points="${pts.join(' ')}"/>
        <g>${labels.join('')}</g>
    `;
    
    document.querySelectorAll('#bs-chart, #bs-chart-c').forEach(svg => {
        svg.innerHTML = html;
    });
}



// --- NURSING ACTS & CONSULTATIONS LOGIC ---
// 2026-09-25: the list now holds nursing acts (acts.type = 'soins') AND
// consultations (acts.type = 'consultation'), both from Medisoft `acts`. The
// order is saved in Medisoft `orders` with the act's own type, so the cashier,
// journal and patient file see a consultation as a consultation. Today's
// ordered acts are reloaded when the care modal opens (window.loadCareActs).
document.addEventListener('DOMContentLoaded', function() {
    const actInput = document.getElementById('actSearchInput');
    const actResults = document.getElementById('actSearchResults');
    const actList = document.getElementById('orderedActsList');
    let actSearchTimeout;
    let actSearchSeq = 0;
    if (!actInput || !actResults || !actList) return;

    const esc = (s) => String(s == null ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    const isConsult = (t) => String(t || '').toLowerCase() === 'consultation';
    const typeBadge = (t) => isConsult(t)
        ? '<span style="font-size:10px;font-weight:700;letter-spacing:.3px;text-transform:uppercase;color:#7c3aed;background:#f5f3ff;border:1px solid #ddd6fe;padding:1px 6px;border-radius:999px;margin-left:6px;">Consultation</span>'
        : '<span style="font-size:10px;font-weight:700;letter-spacing:.3px;text-transform:uppercase;color:#0369a1;background:#f0f9ff;border:1px solid #bae6fd;padding:1px 6px;border-radius:999px;margin-left:6px;">Nursing act</span>';
    const patientId = () => (window.currentCarePatient && window.currentCarePatient.id) || '';
    const insBanner = document.getElementById('actInsuranceBanner');

    /* 2026-09-28: the patient's insurance as Medisoft records it
       (patients.insurance_id -> insurances), shown in the care-modal header and
       above the acts list. The header used to say "CBHI Active" for everybody. */
    window.careInsuranceLabel = function () {
        const ci = window.currentCareInsurance, cp = window.currentCarePatient;
        return (ci && cp && String(ci.pid) === String(cp.id) && ci.name) ? ci.name : '';
    };
    function paintInsurance(ins, pid) {
        const prev = window.currentCareInsurance && window.currentCareInsurance.name;
        window.currentCareInsurance = ins ? Object.assign({ pid: pid }, ins) : null;
        const name = (ins && ins.name) || '–';
        const h = document.getElementById('c-insurance-header');
        if (h) {
            h.textContent = name + (ins && ins.card ? ' · ' + ins.card : '');
            h.title = ins ? ('Priced with the ' + ins.tariff) : '';
        }
        const sub = document.getElementById('c-sub');
        if (sub) {
            const parts = String(sub.textContent || '').split(' · ').filter(p => p && p !== 'CBHI Active' && p !== prev && p !== (ins && ins.name));
            if (ins && ins.name) parts.push(ins.name);
            sub.textContent = parts.join(' · ');
        }
        if (insBanner) {
            if (!ins) { insBanner.style.display = 'none'; insBanner.innerHTML = ''; return; }
            const warn = !ins.known;
            insBanner.style.display = 'block';
            insBanner.style.background = warn ? '#fffbeb' : '#eff6ff';
            insBanner.style.borderColor = warn ? '#fcd34d' : '#bfdbfe';
            insBanner.style.color = warn ? '#92400e' : '#1e3a8a';
            insBanner.innerHTML = '<b>Insurance: ' + esc(ins.name) + '</b>' + (ins.card ? ' &middot; card ' + esc(ins.card) : '') +
                '<br><span style="font-size:12px;">' + (warn
                    ? 'This insurance has no tariff rule - acts and consultations are priced at the cash tariff. Check the patient\'s insurance in Medisoft.'
                    : 'Nursing acts and consultations are priced with the ' + esc(ins.tariff) + '.') + '</span>';
        }
    }
    window.loadCareInsurance = function (patient) {
        const pid = (patient && patient.id) || patientId();
        paintInsurance(null, pid);
        if (!pid) return;
        fetch('api/get-patient-insurance.php?patient_id=' + encodeURIComponent(pid), { headers: { Accept: 'application/json' } })
            .then(res => res.json())
            .then(data => {
                if (pid !== patientId()) return;   // another patient was opened meanwhile
                if (data && data.ok && data.insurance) paintInsurance(data.insurance, pid);
            })
            .catch(() => {});
    };

    function orderedRowHtml(o) {
        const orderId = Number(o.order_id || 0);
        const price = Number(o.price || 0).toLocaleString();
        return `
        <div class="ordered-act-row" data-order-id="${orderId || ''}" data-act-id="${esc(o.act_id)}" data-type="${esc(o.type)}" style="display:flex; justify-content:space-between; align-items:center; padding:14px 18px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:10px; box-shadow:0 1px 2px rgba(0,0,0,0.03);">
            <div style="display:flex; align-items:center; gap:14px;">
                <div style="width:36px; height:36px; border-radius:50%; background:${isConsult(o.type) ? '#f5f3ff' : '#eff6ff'}; color:${isConsult(o.type) ? '#7c3aed' : '#3b82f6'}; display:flex; align-items:center; justify-content:center; font-weight:bold;">
                    <svg width="18" height="18" fill="currentColor" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z"/></svg>
                </div>
                <div>
                    <div style="font-weight:600; color:#0f172a; font-size:15px; margin-bottom:2px;">${esc(o.act_name)}${typeBadge(o.type)}</div>
                    <div style="font-size:12px; color:#64748b;">Covered by <span style="font-weight:500; color:#475569;">${esc(o.insurance || 'Unknown')}</span></div>
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:700; color:#1e293b; font-size:16px;">${price} RWF</div>
                <div style="font-size:12px; color:#10b981; font-weight:600; display:flex; align-items:center; justify-content:flex-end; gap:4px; margin-top:2px;">
                    <svg width="10" height="10" fill="currentColor" viewBox="0 0 16 16"><circle cx="8" cy="8" r="8"/></svg> Ordered
                </div>
                ${orderId ? '<button type="button" class="remove-act-order" style="margin-top:6px;padding:3px 8px;border:1px solid #fecaca;background:#fff1f2;color:#b91c1c;border-radius:8px;font-size:11px;cursor:pointer;">Remove</button>' : ''}
            </div>
        </div>`;
    }

    /* today's ordered acts + consultations for the patient in the care modal */
    window.loadCareActs = function (patient) {
        const pid = (patient && patient.id) || patientId();
        actList.innerHTML = '';
        if (typeof window.loadCareInsurance === 'function') window.loadCareInsurance(patient);
        if (!pid) return;
        fetch('api/sync-order.php?patient_id=' + encodeURIComponent(pid), { headers: { Accept: 'application/json' } })
            .then(res => res.json())
            .then(data => {
                if (pid !== patientId()) return;   // another patient was opened meanwhile
                const rows = (data && data.ok && Array.isArray(data.data)) ? data.data : [];
                actList.innerHTML = rows.map(r => orderedRowHtml({
                    order_id: r.order_id, act_id: r.act_id, act_name: r.act_name, type: r.type,
                    price: r.price, insurance: r.insurance_name
                })).join('');
            })
            .catch(() => {});
    };

    function runActSearch(q) {
        const my = ++actSearchSeq;
        fetch('api/acts.php?q=' + encodeURIComponent(q) + '&patient_id=' + encodeURIComponent(patientId()))
            .then(res => res.json())
            .then(data => {
                if (my !== actSearchSeq) return;
                if (data && data.ok && data.insurance && !window.careInsuranceLabel()) paintInsurance(data.insurance, patientId());
                if (!data || !data.ok || !Array.isArray(data.data) || !data.data.length) {
                    actResults.innerHTML = '<div style="padding:8px 12px;color:#666;">' +
                        (data && data.ok === false ? esc(data.error || 'Search failed') : 'No acts or consultations found.') + '</div>';
                } else {
                    let lastType = null;
                    actResults.innerHTML = data.data.map(act => {
                        const head = act.type !== lastType
                            ? `<div style="padding:6px 16px;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:#64748b;background:#f8fafc;border-bottom:1px solid #eef2f7;">${isConsult(act.type) ? 'Consultations' : 'Nursing acts'}</div>`
                            : '';
                        lastType = act.type;
                        return head + `
                        <div class="act-result-item" data-id="${esc(act.act_id)}" data-name="${esc(act.act)}" data-type="${esc(act.type)}" style="padding:12px 16px; cursor:pointer; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center; transition:background 0.1s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                          <div>
                            <div style="font-weight:500; color:#0f172a; font-size:14px;">${esc(act.act)}${typeBadge(act.type)}</div>
                            <div style="font-size:11px; color:#64748b; margin-top:2px;">${esc(act.insurance || 'Cash')} · <b style="color:#0f172a;">${Number(act.price || 0).toLocaleString()} RWF</b></div>
                          </div>
                          <span style="font-size:12px; font-weight:600; color:#3b82f6; background:#eff6ff; padding:4px 8px; border-radius:6px;">Add +</span>
                        </div>`;
                    }).join('');
                }
                actResults.style.display = 'block';
            })
            .catch(err => {
                if (my !== actSearchSeq) return;
                actResults.innerHTML = '<div style="padding:8px 12px;color:#b91c1c;">Search failed: ' + esc(err.message) + '</div>';
                actResults.style.display = 'block';
            });
    }

    actInput.placeholder = 'Search nursing acts or consultations (e.g., Dressing, Consultation...)';
    actInput.addEventListener('input', function() {
        clearTimeout(actSearchTimeout);
        const q = this.value.trim();
        actSearchTimeout = setTimeout(() => runActSearch(q), 250);
    });
    /* click/focus on the empty box: the whole list (consultations first) */
    actInput.addEventListener('focus', function() { runActSearch(this.value.trim()); });

    document.addEventListener('click', function(e) {
        if (!actResults.contains(e.target) && e.target !== actInput) {
            actResults.style.display = 'none';
        }
    });

    actResults.addEventListener('click', function(e) {
        const item = e.target.closest('.act-result-item');
        if (!item) return;
        if (!patientId()) {
            alert('No patient selected.');
            return;
        }
        const actId = item.getAttribute('data-id');
        const actName = item.getAttribute('data-name');
        const actType = item.getAttribute('data-type');

        if (isConsult(actType) && actList.querySelector('.ordered-act-row[data-act-id="' + CSS.escape(actId) + '"]')) {
            alert('This consultation is already ordered for today.');
            return;
        }

        actInput.value = '';
        actResults.style.display = 'none';

        // Save in Medisoft orders (type = the act's type: soins / consultation)
        fetch('api/sync-order.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                patient_id: patientId(),
                act_id: actId
            })
        }).then(res => res.json()).then(res => {
            if (!res || res.error || res.ok === false) {
                const msg = (res && res.error) || 'unknown error';
                (window.ncdSaveFailed ? ncdSaveFailed('order ' + (isConsult(actType) ? 'consultation' : 'act') + ': ' + msg) : alert('Could not send the order: ' + msg));
                return;
            }
            actList.insertAdjacentHTML('beforeend', orderedRowHtml({
                order_id: res.order_id, act_id: actId, act_name: res.act || actName,
                type: res.type || actType, price: res.price, insurance: res.insurance
            }));
        }).catch(err => (window.ncdSaveFailed ? ncdSaveFailed('sync order: ' + err.message) : alert('Could not send the order.')));
    });

    actList.addEventListener('click', function(e) {
        var btn = e.target.closest('.remove-act-order');
        if (!btn) return;
        var row = btn.closest('.ordered-act-row');
        if (!row) return;
        var orderId = Number(row.getAttribute('data-order-id') || 0);
        if (!orderId) { row.remove(); return; }
        if (!confirm('Remove this ordered ' + (isConsult(row.getAttribute('data-type')) ? 'consultation' : 'act') + '?')) return;
        // relative URL: the old '/hie/hearts360/...' path does not exist under /hie/medisoft/hearts360
        fetch('api/sync-order.php?order_id=' + encodeURIComponent(orderId), { method: 'DELETE' })
          .then(function(res) { return res.json(); })
          .then(function(res) {
            if (!res || res.ok === false) {
              (window.ncdSaveFailed ? ncdSaveFailed('remove ordered act') : alert('Could not remove the ordered act.'));
              return;
            }
            row.remove();
          })
          .catch(function(err) { window.ncdSaveFailed ? ncdSaveFailed('remove ordered act: ' + err.message) : alert('Could not remove the ordered act.'); });
    });
});

// --- INSURANCE ELIGIBILITY LOGIC ---
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('btn-insurance-eligibility');
    const modal = document.getElementById('insuranceEligibilityModal');
    const closeBtn = document.getElementById('insuranceEligibilityClose');
    const form = document.getElementById('insuranceEligibilityForm');
    const resultDiv = document.getElementById('eligibilityResult');

    if (btn && modal) {
        btn.addEventListener('click', function() {
            modal.classList.add('active');
            resultDiv.style.display = 'none';
        });
        
        closeBtn.addEventListener('click', function() {
            modal.classList.remove('active');
        });
        
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const type = document.getElementById('eligibilityType').value;
            const idNumber = document.getElementById('eligibilityId').value;
            
            resultDiv.style.display = 'block';
            resultDiv.style.background = '#f8fafc';
            resultDiv.style.color = '#475569';
            resultDiv.innerHTML = 'Verifying...';
            
            // The API expects JSON.
            fetch('api/insurance-eligibility.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    insuranceType: type,
                    identifier: idNumber,
                    fosaid: '1'
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success === true) {
                    resultDiv.style.background = '#f0fdf4';
                    resultDiv.style.color = '#166534';
                    resultDiv.style.border = '1px solid #bbf7d0';
                    resultDiv.innerHTML = '<b>Eligible:</b> ' + (data.data.name || data.data.insurance_type || 'Active') + '<br>Status: ' + (data.data.status || 'Verified');
                    
                    if (btn) {
                        btn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Insurance Verified';
                        btn.style.color = '#166534';
                        btn.style.background = '#f0fdf4';
                        btn.style.border = '1px solid #bbf7d0';
                    }
                } else {
                    resultDiv.style.background = '#fef2f2';
                    resultDiv.style.color = '#b91c1c';
                    resultDiv.style.border = '1px solid #fecaca';
                    resultDiv.innerHTML = '<b>Verification Failed:</b> ' + (data.message || 'Unknown error');
                    
                    if (btn) {
                        btn.innerHTML = '<svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> Not Insured';
                        btn.style.color = '#b91c1c';
                        btn.style.background = '#fef2f2';
                        btn.style.border = '1px solid #fecaca';
                    }
                }
            })
            .catch(err => {
                resultDiv.style.background = '#fef2f2';
                resultDiv.style.color = '#b91c1c';
                resultDiv.innerHTML = '<b>Network Error:</b> ' + err.message;
            });
        });
    }
});

setInterval(function() {
  document.querySelectorAll('.lab-pending-result[data-ordered-at]').forEach(function(td) {
    var dtStr = td.getAttribute('data-ordered-at');
    if (!dtStr) return;
    var dt = new Date(dtStr);
    var now = new Date();
    var diffMs = now - dt;
    if (diffMs < 0) diffMs = 0;
    var totalSec = Math.floor(diffMs / 1000);
    var h = Math.floor(totalSec / 3600);
    var m = Math.floor((totalSec % 3600) / 60);
    var s = totalSec % 60;
    var hh = h < 10 ? '0' + h : h;
    var mm = m < 10 ? '0' + m : m;
    var ss = s < 10 ? '0' + s : s;
    var counter = td.querySelector('.clock-counter');
    if (counter) counter.textContent = hh + ':' + mm + ':' + ss;
  });
}, 1000);

/* 16 Nov 2026: "Internal transfer" in the care header works like the OPD pages: the same dialog (service to send the patient
   to + a reason) and the same endpoint, APIs/opd/internal_transfer.php, which puts the patient in the destination service's
   queue for the visit date and logs the transfer. The patient is the Medisoft patient of the care window; the sender is NCDs (10). */
(function () {
  var FROM_SERVICE = 10, EXCLUDED = [12, 16, 17];
  var loaded = false, busy = false;
  function G(id) { return document.getElementById(id); }
  function msg(text, kind) {
    var m = G('xferMsg'); if (!m) return;
    m.hidden = !text; m.textContent = text || '';
    m.style.color = kind === 'err' ? '#b91c1c' : '#15803d';
  }
  function close() { var o = G('xferModal'); if (o) o.classList.remove('open'); }
  function today() { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function loadServices() {
    if (loaded) return Promise.resolve();
    return fetch('../app/api/get_services.php', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (res) {
      var rows = (res && res.data || []).filter(function (s) { return EXCLUDED.indexOf(Number(s.id)) < 0; })
        .sort(function (a, b) { return String(a.service).localeCompare(String(b.service)); });
      G('xferTo').innerHTML = '<option value="">Select Service</option>' + rows.map(function (s) {
        return '<option value="' + Number(s.id) + '">' + String(s.service).replace(/[&<>"]/g, '') + '</option>';
      }).join('');
      loaded = true;
    });
  }
  function open() {
    var p = window.currentCarePatient || {};
    var o = G('xferModal'); if (!o) return;
    var who = G('xferPatient'); if (who) who.textContent = [p.name, p.medisoftPatientId ? 'Patient ID ' + p.medisoftPatientId : ''].filter(Boolean).join(' · ') || '\u00a0';
    G('xferReason').value = ''; msg('');
    o.classList.add('open');
    loadServices().catch(function () { msg('The list of services could not be loaded.', 'err'); });
  }
  function submit() {
    if (busy) return;
    var p = window.currentCarePatient || {};
    var client = p.medisoftPatientId || '';
    var to = G('xferTo').value, reason = G('xferReason').value.trim();
    if (!client) { msg('This patient is not linked to Medisoft, so he or she cannot be sent to another service.', 'err'); return; }
    if (!to) { msg('Choose the service to send this patient to.', 'err'); return; }
    if (!reason) { msg('A reason is required for every transfer.', 'err'); return; }
    var date = (typeof window.getWorklistDate === 'function' && window.getWorklistDate()) || today();
    var body = new URLSearchParams({ client_id: String(client), from_service_id: String(FROM_SERVICE), to_service_id: to, transfer_date: date, reason: reason });
    var go = G('xferGo'); busy = true; go.disabled = true; msg('Saving...', 'ok');
    fetch('../APIs/opd/internal_transfer.php', { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        busy = false; go.disabled = false;
        if (res && res.status === 'success') {
          msg(res.message || 'The patient was sent to the other service.', 'ok');
          setTimeout(close, 1400);
        } else {
          msg('Transfer NOT done: ' + ((res && res.message) || 'the server refused it.'), 'err');
        }
      })
      .catch(function () { busy = false; go.disabled = false; msg('Transfer NOT done: the server could not be reached.', 'err'); });
  }
  document.addEventListener('click', function (e) {
    var t = e.target; if (!t || !t.closest) return;
    if (t.closest('#btn-care-internal-transfer')) { open(); return; }
    if (t.closest('#xferClose') || t.closest('#xferCancel')) { close(); return; }
    if (t.closest('#xferGo')) { submit(); return; }
    if (t === G('xferModal')) close();
  });
})();
