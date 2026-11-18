/* anc-logic.js — the reference ANC app's clinical engine (localhost/anc assets/js/logic.js), copied UNCHANGED on 6 Oct 2026 for care/anc-dashboard.php & co. Rules: Hb <7/10/11 · BP ≥140/90, ≥160/110, + proteinuria ≥20 w · IADPSG glycemia 92/126 · MUAC <21/<23. Update from the reference file, never by hand. */
/* =============================================================================
   ANC Worklists - logic.js
   Clinical computation engine. Pure functions, no DOM.
   - Gestational age (LMP-based, EDD fallback) + trimester classification
   - Laboratory unit normalization (Hb, glucose)
   - Risk stratification: anemia, hypertension/pre-eclampsia, glycemia, MUAC
   - HMIS calendar-month indicators with deduplication (one woman per month)
   - Structured data-quality audit checks
   Backend note: every function here maps 1:1 to a SQL view / PHP endpoint.
   ========================================================================== */

const ANCLogic = (() => {
  const DAY = 86400000;

  /* ---------- date helpers ---------- */
  const parseDate = (s) => (s ? new Date(s + 'T00:00:00') : null);
  const fmtISO = (d) => {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
  };
  const addDays = (d, n) => new Date(d.getTime() + n * DAY);
  const daysBetween = (a, b) => Math.round((b - a) / DAY);
  const monthKey = (iso) => (iso || '').slice(0, 7); // 'YYYY-MM'
  const todayISO = () => fmtISO(new Date());

  /* ---------- gestational age (EDD/LMP-based) ---------- */
  // Priority: LMP (Naegele: EDD = LMP + 280d). If LMP missing, derive from EDD.
  // Returns { days, weeks, remDays, label, edd, method } or null when not computable.
  function gestationalAge(pregnancy, asOfISO) {
    const asOf = parseDate(asOfISO || todayISO());
    let lmp = parseDate(pregnancy.lmp);
    let method = 'LMP';
    if (!lmp && pregnancy.edd) {
      lmp = addDays(parseDate(pregnancy.edd), -280);
      method = 'EDD-derived';
    }
    if (!lmp) return null;
    const days = daysBetween(lmp, asOf);
    if (days < 0) return { days, weeks: null, remDays: null, label: 'Invalid (future LMP)', edd: null, method, invalid: true };
    const weeks = Math.floor(days / 7);
    const remDays = days % 7;
    const edd = pregnancy.edd || fmtISO(addDays(lmp, 280));
    return { days, weeks, remDays, label: `${weeks}w ${remDays}d`, edd, method, invalid: false };
  }

  // T1 < 14w · T2 14w0d-27w6d · T3 ≥ 28w
  function trimester(gaWeeks) {
    if (gaWeeks == null) return null;
    if (gaWeeks < 14) return 1;
    if (gaWeeks < 28) return 2;
    return 3;
  }

  /* ---------- laboratory normalization ---------- */
  // Hb -> g/dL. Explicit unit wins; heuristic: value > 25 assumed g/L.
  function normalizeHb(hb) {
    if (!hb || hb.value == null) return null;
    let v = Number(hb.value), unit = (hb.unit || '').toLowerCase(), converted = false;
    if (unit === 'g/l' || (!unit && v > 25) || (unit === 'g/dl' && v > 25)) {
      v = v / 10; converted = true;
    }
    return { value: Math.round(v * 10) / 10, unit: 'g/dL', original: `${hb.value} ${hb.unit || '?'}`, converted };
  }

  // Glucose -> mg/dL. Explicit unit wins; heuristic: value < 30 assumed mmol/L.
  function normalizeGlucose(gl) {
    if (!gl || gl.value == null) return null;
    let v = Number(gl.value), unit = (gl.unit || '').toLowerCase(), converted = false;
    if (unit === 'mmol/l' || (!unit && v < 30)) {
      v = v * 18.016; converted = true;
    }
    return { value: Math.round(v), unit: 'mg/dL', type: gl.type || 'fasting', original: `${gl.value} ${gl.unit || '?'}`, converted };
  }

  /* ---------- risk stratification ---------- */
  // WHO pregnancy anemia cut-offs (Hb g/dL): ≥11 none · 10-10.9 mild · 7-9.9 moderate · <7 severe
  function anemiaRisk(hbGdl) {
    if (hbGdl == null) return { level: 0, code: 'no_data', label: 'Hb not done' };
    if (hbGdl < 7)    return { level: 3, code: 'severe',   label: `Severe anemia (Hb ${hbGdl})` };
    if (hbGdl < 10)   return { level: 2, code: 'moderate', label: `Moderate anemia (Hb ${hbGdl})` };
    if (hbGdl < 11)   return { level: 1, code: 'mild',     label: `Mild anemia (Hb ${hbGdl})` };
    return { level: 0, code: 'none', label: 'No anemia' };
  }

  // <140/90 normal · ≥140/90 HTN · ≥160/110 severe · HTN + proteinuria at ≥20w -> pre-eclampsia risk
  function bpRisk(sbp, dbp, gaWeeks, proteinuria) {
    if (sbp == null || dbp == null) return { level: 0, code: 'no_data', label: 'BP not taken' };
    if (sbp >= 160 || dbp >= 110) return { level: 3, code: 'severe', label: `Severe HTN (${sbp}/${dbp})` };
    if (sbp >= 140 || dbp >= 90) {
      if (proteinuria && gaWeeks != null && gaWeeks >= 20)
        return { level: 3, code: 'preeclampsia', label: `Pre-eclampsia risk (${sbp}/${dbp} + proteinuria)` };
      return { level: 2, code: 'htn', label: `Raised BP (${sbp}/${dbp})` };
    }
    return { level: 0, code: 'none', label: 'BP normal' };
  }

  // IADPSG fasting (mg/dL): <92 normal · 92-125 GDM · ≥126 overt DM · random ≥200 overt DM
  function glycemiaRisk(gluc) {
    if (!gluc) return { level: 0, code: 'no_data', label: 'Glucose not done' };
    const v = gluc.value;
    if (gluc.type === 'random') {
      if (v >= 200) return { level: 3, code: 'overt_dm', label: `Overt DM (RBS ${v})` };
      if (v >= 140) return { level: 1, code: 'elevated', label: `Elevated RBS (${v}) - order FBG` };
      return { level: 0, code: 'none', label: 'Glycemia normal' };
    }
    if (v >= 126) return { level: 3, code: 'overt_dm', label: `Overt DM (FBG ${v})` };
    if (v >= 92)  return { level: 2, code: 'gdm', label: `GDM range (FBG ${v})` };
    return { level: 0, code: 'none', label: 'Glycemia normal' };
  }

  // MUAC cm: ≥23 normal · 21-22.9 moderate undernutrition · <21 severe
  function muacRisk(cm) {
    if (cm == null) return { level: 0, code: 'no_data', label: 'MUAC not taken' };
    if (cm < 21) return { level: 3, code: 'severe',   label: `Severe undernutrition (MUAC ${cm})` };
    if (cm < 23) return { level: 2, code: 'moderate', label: `Undernutrition (MUAC ${cm})` };
    return { level: 0, code: 'none', label: 'MUAC normal' };
  }

  const RISK_LABELS = ['Low', 'Watch', 'Moderate', 'High'];

  // Full per-visit assessment: computed GA, normalized labs, all four risk axes, overall class.
  function assessVisit(patient, visit, asOfISO) {
    const ga = gestationalAge(patient.pregnancy, asOfISO || visit.date);
    const tri = ga && !ga.invalid ? trimester(ga.weeks) : null;
    const hb = normalizeHb(visit.hb);
    const gluc = normalizeGlucose(visit.glucose);
    const risks = {
      anemia: anemiaRisk(hb ? hb.value : null),
      bp: bpRisk(visit.sbp, visit.dbp, ga && !ga.invalid ? ga.weeks : null, visit.proteinuria),
      glycemia: glycemiaRisk(gluc),
      muac: muacRisk(visit.muacCm),
    };
    const level = Math.max(risks.anemia.level, risks.bp.level, risks.glycemia.level, risks.muac.level,
      (visit.dangerSigns && visit.dangerSigns.length) ? 3 : 0);
    const flags = Object.values(risks).filter((r) => r.level >= 1).map((r) => r);
    if (visit.dangerSigns && visit.dangerSigns.length)
      flags.push({ level: 3, code: 'danger_signs', label: 'Danger signs: ' + visit.dangerSigns.join(', ') });
    return { ga, trimester: tri, hb, glucose: gluc, risks, flags, riskLevel: level, riskLabel: RISK_LABELS[level] };
  }

  /* ---------- HMIS monthly indicators (fixed calendar month, deduplicated) ---------- */
  // Dedup rule: ONE WOMAN PER MONTH - for each patient keep her LAST visit inside the
  // calendar month; clinical classification for the month uses that visit's assessment,
  // except "any ANC1 in month" which scans all her in-month visits.
  function dedupeMonth(patients, month) {
    const byWoman = new Map();
    patients.forEach((p) => {
      const inMonth = p.visits.filter((v) => monthKey(v.date) === month);
      if (!inMonth.length) return;
      inMonth.sort((a, b) => a.date.localeCompare(b.date));
      byWoman.set(p.id, {
        patient: p,
        visit: inMonth[inMonth.length - 1],
        allVisits: inMonth,
        rawVisitCount: inMonth.length,
      });
    });
    return byWoman;
  }

  function computeHMIS(patients, month) {
    const dedup = dedupeMonth(patients, month);
    const rows = [...dedup.values()].map((e) => ({
      ...e,
      assess: assessVisit(e.patient, e.visit, e.visit.date),
      anc1: e.allVisits.some((v) => v.contactNo === 1),
    }));
    const D = rows.length;
    const rawVisits = rows.reduce((s, r) => s + r.rawVisitCount, 0);
    const n = (fn) => rows.filter(fn).length;

    const anc1Rows = rows.filter((r) => r.anc1);
    const ind = (code, name, num, den, note) => ({
      code, name, num, den,
      pct: den ? Math.round((num / den) * 1000) / 10 : null, note,
    });

    return {
      month, distinctWomen: D, rawVisits, duplicatesRemoved: rawVisits - D,
      rows,
      indicators: [
        ind('ANC_01', 'New ANC registrations (ANC 1st contact)', anc1Rows.length, D, 'Distinct women with a 1st contact this month'),
        ind('ANC_02', 'ANC 1st contact in 1st trimester (early booking)', anc1Rows.filter((r) => {
          const v = r.allVisits.find((x) => x.contactNo === 1);
          const g = gestationalAge(r.patient.pregnancy, v.date);
          return g && !g.invalid && trimester(g.weeks) === 1;
        }).length, anc1Rows.length, 'Of ANC1 women, GA < 14w at 1st contact'),
        ind('ANC_03', '4th+ ANC contact reached', n((r) => r.visit.contactNo >= 4), D, 'Latest in-month contact is 4th or later'),
        ind('ANC_04', 'Screened for anemia (Hb done)', n((r) => r.assess.hb), D, 'Any normalized Hb result in month'),
        ind('ANC_05', 'Anemia detected (Hb < 11 g/dL)', n((r) => r.assess.risks.anemia.level >= 1), n((r) => r.assess.hb), 'Denominator: women screened'),
        ind('ANC_06', 'Severe anemia (Hb < 7 g/dL)', n((r) => r.assess.risks.anemia.level >= 3 && r.assess.risks.anemia.code === 'severe'), n((r) => r.assess.hb), 'Denominator: women screened'),
        ind('ANC_07', 'Hypertensive disorder detected (≥140/90)', n((r) => r.assess.risks.bp.level >= 2), D, 'Includes severe HTN and pre-eclampsia risk'),
        ind('ANC_08', 'Pre-eclampsia risk flagged', n((r) => r.assess.risks.bp.code === 'preeclampsia'), D, 'HTN + proteinuria at ≥ 20 weeks'),
        ind('ANC_09', 'GDM range / overt DM (glycemia)', n((r) => r.assess.risks.glycemia.level >= 2), D, 'IADPSG fasting thresholds, normalized to mg/dL'),
        ind('ANC_10', 'Undernutrition (MUAC < 23 cm)', n((r) => r.assess.risks.muac.level >= 2), D, 'Moderate + severe'),
        ind('ANC_11', 'High-risk pregnancies identified', n((r) => r.assess.riskLevel >= 3), D, 'Any severe flag or danger sign'),
        ind('ANC_12', 'Third-trimester women in care', n((r) => r.assess.trimester === 3), D, 'GA ≥ 28w at last in-month contact'),
      ],
    };
  }

  /* ---------- structured data-quality audit ---------- */
  function runAudit(patients, asOfISO) {
    const asOf = asOfISO || todayISO();
    const checks = [];
    const add = (id, rule, severity, description, affected) =>
      checks.push({ id, rule, severity, description, affected, count: affected.length });
    const ref = (p, detail, v) => ({
      patientId: p.id, name: p.name, facility: (v && v.facility) || p.facility || '-',
      date: (v && v.date) || '-', detail,
    });

    const all = (fn) => {
      const out = [];
      patients.forEach((p) => p.visits.forEach((v) => { const r = fn(p, v); if (r) out.push(r); }));
      return out;
    };

    add('DQ-01', 'Gestational age not computable', 'error',
      'Both LMP and EDD are missing - GA, trimester and EDD cannot be derived.',
      patients.filter((p) => !p.pregnancy.lmp && !p.pregnancy.edd).map((p) => ref(p, 'LMP = null, EDD = null')));

    add('DQ-02', 'LMP in the future', 'error',
      'LMP after the reporting date produces a negative gestational age.',
      patients.filter((p) => p.pregnancy.lmp && p.pregnancy.lmp > asOf).map((p) => ref(p, `LMP = ${p.pregnancy.lmp}`)));

    add('DQ-03', 'GA beyond 43 weeks (stale or wrong dating)', 'warning',
      'Pregnancy passed plausible term - record is stale, outcome missing, or dating is wrong.',
      patients.filter((p) => {
        const g = gestationalAge(p.pregnancy, asOf);
        return g && !g.invalid && g.weeks > 43;
      }).map((p) => ref(p, `GA = ${gestationalAge(p.pregnancy, asOf).label}`)));

    add('DQ-04', 'EDD inconsistent with LMP', 'warning',
      'Recorded EDD differs from LMP + 280 days by more than 14 days.',
      patients.filter((p) => {
        if (!p.pregnancy.lmp || !p.pregnancy.edd) return false;
        const expect = addDays(parseDate(p.pregnancy.lmp), 280);
        return Math.abs(daysBetween(expect, parseDate(p.pregnancy.edd))) > 14;
      }).map((p) => ref(p, `LMP ${p.pregnancy.lmp} -> expected EDD ${fmtISO(addDays(parseDate(p.pregnancy.lmp), 280))}, recorded ${p.pregnancy.edd}`)));

    add('DQ-05', 'Implausible hemoglobin after normalization', 'error',
      'Normalized Hb outside 3-20 g/dL - measurement or entry error.',
      all((p, v) => {
        const h = normalizeHb(v.hb);
        return h && (h.value < 3 || h.value > 20) ? ref(p, `Hb = ${h.original} -> ${h.value} g/dL`, v) : null;
      }));

    add('DQ-06', 'Suspected unit mismatch (auto-normalized)', 'warning',
      'Raw value pattern implies wrong unit (e.g. Hb entered in g/L, glucose in mmol/L). Value was auto-converted; source entry should be fixed.',
      all((p, v) => {
        const h = normalizeHb(v.hb), g = normalizeGlucose(v.glucose);
        const parts = [];
        if (h && h.converted) parts.push(`Hb ${h.original} -> ${h.value} g/dL`);
        if (g && g.converted) parts.push(`Glucose ${g.original} -> ${g.value} mg/dL`);
        return parts.length ? ref(p, parts.join(' · '), v) : null;
      }));

    add('DQ-07', 'Implausible blood pressure', 'error',
      'SBP outside 60-260 or DBP outside 30-160 mmHg.',
      all((p, v) => (v.sbp != null && (v.sbp < 60 || v.sbp > 260 || v.dbp < 30 || v.dbp > 160))
        ? ref(p, `BP = ${v.sbp}/${v.dbp}`, v) : null));

    add('DQ-08', 'Implausible MUAC', 'error',
      'MUAC outside 15-40 cm.',
      all((p, v) => (v.muacCm != null && (v.muacCm < 15 || v.muacCm > 40))
        ? ref(p, `MUAC = ${v.muacCm} cm`, v) : null));

    add('DQ-09', 'Visit before registration date', 'error',
      'Contact recorded earlier than the woman\'s ANC registration.',
      all((p, v) => (p.pregnancy.registrationDate && v.date < p.pregnancy.registrationDate)
        ? ref(p, `Visit ${v.date} < registered ${p.pregnancy.registrationDate}`, v) : null));

    add('DQ-10', 'Location not cleaned / incomplete', 'warning',
      'Missing standardized village/cell mapping - raw free-text only. Breaks facility & catchment reporting.',
      patients.filter((p) => !p.location || !p.location.village || !p.location.cell || p.location.cleaned === false)
        .map((p) => ref(p, p.location ? `raw = "${p.location.raw || '-'}"` : 'location missing')));

    add('DQ-11', 'Missing provider attribution', 'warning',
      'Contact has no provider recorded - breaks provider workload and accountability reporting.',
      all((p, v) => (!v.provider || !v.provider.name) ? ref(p, `Contact #${v.contactNo} has no provider`, v) : null));

    const seen = new Map();
    const dups = [];
    patients.forEach((p) => {
      const key = (p.name || '').toLowerCase().trim() + '|' + (p.dob || '');
      if (seen.has(key)) dups.push(ref(p, `Same name + DOB as ${seen.get(key)}`));
      else seen.set(key, p.id);
    });
    add('DQ-12', 'Possible duplicate registration', 'warning',
      'Same name and date of birth under two patient IDs - would double-count in HMIS without dedup.', dups);

    const errors = checks.filter((c) => c.severity === 'error').reduce((s, c) => s + c.count, 0);
    const warnings = checks.filter((c) => c.severity === 'warning').reduce((s, c) => s + c.count, 0);
    const flaggedIds = new Set();
    checks.forEach((c) => c.affected.forEach((a) => flaggedIds.add(a.patientId)));
    return {
      asOf, checks, errors, warnings,
      totalPatients: patients.length,
      totalVisits: patients.reduce((s, p) => s + p.visits.length, 0),
      cleanPatients: patients.length - flaggedIds.size,
    };
  }

  return {
    parseDate, fmtISO, addDays, daysBetween, monthKey, todayISO,
    gestationalAge, trimester, normalizeHb, normalizeGlucose,
    anemiaRisk, bpRisk, glycemiaRisk, muacRisk, assessVisit,
    dedupeMonth, computeHMIS, runAudit, RISK_LABELS,
  };
})();
