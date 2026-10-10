/* mat-logic.js — the reference Maternity Dashboard clinical engine (localhost/maternity/assets/js/logic.js), copied
   UNCHANGED on 6 Oct 2026. One implementation of every cut-off; change it there and here together. */
/* =============================================================================
   Maternity Dashboard — logic.js
   Clinical computation engine. Pure functions, no DOM, no I/O.

   - Gestational age (LMP-based, EDD fallback) + trimester    [port of ANC]
   - Laboratory unit normalization (Hb, glucose)              [port of ANC]
   - Clinical thresholds: anemia, BP, glycemia, MUAC          [port of ANC]
   - Maternity risk profile: weighted risk FACTORS + SCORE over the ANC record
   - WHO postnatal (PNC) schedule: touchpoints, due dates, next check
   - Monthly maternity KPIs with explicit numerator / denominator logic,
     fixed calendar-month reporting periods
   - Worklist builders: expected deliveries · postnatal checks due

   The thresholds in the "port of ANC" sections are copied verbatim from
   anc/assets/js/logic.js so the two modules can never disagree about a
   cut-off. If a threshold changes there, change it here too.

   Backend note: db/risk_port.php mirrors riskProfile() for the seeder and
   the verify scripts. Keep the two in sync — the weights are the contract.
   ========================================================================== */

const MATLogic = (() => {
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
  const inMonth = (iso, month) => !!iso && monthKey(iso) === month;

  /* ---------- gestational age (EDD/LMP-based) — port of ANC ---------- */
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

  function trimester(gaWeeks) {
    if (gaWeeks == null) return null;
    if (gaWeeks < 14) return 1;
    if (gaWeeks < 28) return 2;
    return 3;
  }

  /**
   * The working EDD: the recorded one when present, else Naegele from LMP
   * (LMP + 280 days) — exactly how the ANC module derives it. The register
   * mostly stores LMP only, so every EDD-based KPI and worklist uses this.
   */
  function derivedEdd(pregnancy) {
    if (pregnancy.edd) return pregnancy.edd;
    const lmp = parseDate(pregnancy.lmp);
    return lmp ? fmtISO(addDays(lmp, 280)) : null;
  }

  /* ---------- laboratory normalization — port of ANC ---------- */
  function normalizeHb(hb) {
    if (!hb || hb.value == null) return null;
    let v = Number(hb.value), unit = (hb.unit || '').toLowerCase(), converted = false;
    if (unit === 'g/l' || (!unit && v > 25) || (unit === 'g/dl' && v > 25)) {
      v = v / 10; converted = true;
    }
    return { value: Math.round(v * 10) / 10, unit: 'g/dL', original: `${hb.value} ${hb.unit || '?'}`, converted };
  }

  function normalizeGlucose(gl) {
    if (!gl || gl.value == null) return null;
    let v = Number(gl.value), unit = (gl.unit || '').toLowerCase(), converted = false;
    if (unit === 'mmol/l' || (!unit && v < 30)) {
      v = v * 18.016; converted = true;
    }
    return { value: Math.round(v), unit: 'mg/dL', type: gl.type || 'fasting', original: `${gl.value} ${gl.unit || '?'}`, converted };
  }

  /* ---------- clinical thresholds — port of ANC ---------- */
  // WHO pregnancy anemia cut-offs (Hb g/dL): ≥11 none · 10–10.9 mild · 7–9.9 moderate · <7 severe
  function anemiaRisk(hbGdl) {
    if (hbGdl == null) return { level: 0, code: 'no_data', label: 'Hb not done' };
    if (hbGdl < 7)    return { level: 3, code: 'severe',   label: `Severe anemia (Hb ${hbGdl})` };
    if (hbGdl < 10)   return { level: 2, code: 'moderate', label: `Moderate anemia (Hb ${hbGdl})` };
    if (hbGdl < 11)   return { level: 1, code: 'mild',     label: `Mild anemia (Hb ${hbGdl})` };
    return { level: 0, code: 'none', label: 'No anemia' };
  }

  // <140/90 normal · ≥140/90 HTN · ≥160/110 severe · HTN + proteinuria at ≥20w → pre-eclampsia risk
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

  // IADPSG fasting (mg/dL): <92 normal · 92–125 GDM · ≥126 overt DM · random ≥200 overt DM
  function glycemiaRisk(gluc) {
    if (!gluc) return { level: 0, code: 'no_data', label: 'Glucose not done' };
    const v = gluc.value;
    if (gluc.type === 'random') {
      if (v >= 200) return { level: 3, code: 'overt_dm', label: `Overt DM (RBS ${v})` };
      if (v >= 140) return { level: 1, code: 'elevated', label: `Elevated RBS (${v})` };
      return { level: 0, code: 'none', label: 'Glycemia normal' };
    }
    if (v >= 126) return { level: 3, code: 'overt_dm', label: `Overt DM (FBG ${v})` };
    if (v >= 92)  return { level: 2, code: 'gdm', label: `GDM range (FBG ${v})` };
    return { level: 0, code: 'none', label: 'Glycemia normal' };
  }

  // MUAC cm: ≥23 normal · 21–22.9 moderate undernutrition · <21 severe
  function muacRisk(cm) {
    if (cm == null) return { level: 0, code: 'no_data', label: 'MUAC not taken' };
    if (cm < 21) return { level: 3, code: 'severe',   label: `Severe undernutrition (MUAC ${cm})` };
    if (cm < 23) return { level: 2, code: 'moderate', label: `Undernutrition (MUAC ${cm})` };
    return { level: 0, code: 'none', label: 'MUAC normal' };
  }

  /* =========================================================================
     MATERNITY RISK PROFILE
     -----------------------------------------------------------------------
     A woman's risk for DELIVERY is scored over her whole ANC record:

       Clinical factors — the LATEST recorded value of each measurement
       (a severe Hb from contact 2 still counts if contact 3 had no lab):
         severe anemia +3 · moderate +2 · mild +1
         severe HTN / pre-eclampsia risk +3 · raised BP +2
         overt DM +3 · GDM +2 · elevated RBS +1
         severe undernutrition +3 · moderate +2
         danger signs at the most recent contact +3

       Obstetric / demographic factors:
         previous C-section scar +2
         age < 18 at reporting date +2 · age ≥ 35 +1
         grand multipara (para ≥ 5) +1 · gravida ≥ 8 +1
         HIV positive +1 · syphilis positive +1 · HBV positive +1
         disability +1

     Classification:
       HIGH      any weight-3 factor, or score ≥ 4
       MODERATE  score 2–3
       LOW       score 0–1

     The "high-risk vs normal-risk" filter everywhere in the app means
     HIGH vs (MODERATE + LOW).

     db/risk_port.php is the PHP mirror of this function. Keep in sync.
     ========================================================================= */
  function latestValue(visits, pick) {
    for (let i = visits.length - 1; i >= 0; i--) {
      const v = pick(visits[i]);
      if (v !== null && v !== undefined) return { value: v, visit: visits[i] };
    }
    return null;
  }

  function age(dob, asOfISO) {
    if (!dob) return null;
    const d = parseDate(dob), asOf = parseDate(asOfISO || todayISO());
    if (!d) return null;
    let a = asOf.getFullYear() - d.getFullYear();
    const m = asOf.getMonth() - d.getMonth();
    if (m < 0 || (m === 0 && asOf.getDate() < d.getDate())) a--;
    return a;
  }

  function riskProfile(patient, asOfISO) {
    const asOf = asOfISO || todayISO();
    const visits = patient.visits || [];
    const factors = [];
    const add = (code, label, weight) => factors.push({ code, label, weight });

    /* ---- clinical: latest recorded value of each measurement ---- */
    const hbLatest = latestValue(visits, (v) => v.hb);
    if (hbLatest) {
      const norm = normalizeHb(hbLatest.value);
      const a = anemiaRisk(norm ? norm.value : null);
      if (a.level === 3) add('anemia_severe', a.label, 3);
      else if (a.level === 2) add('anemia_moderate', a.label, 2);
      else if (a.level === 1) add('anemia_mild', a.label, 1);
    }

    const bpLatest = latestValue(visits, (v) => (v.sbp != null && v.dbp != null ? v : null));
    if (bpLatest) {
      const v = bpLatest.value;
      const ga = gestationalAge(patient.pregnancy, v.date);
      const b = bpRisk(v.sbp, v.dbp, ga && !ga.invalid ? ga.weeks : null, v.proteinuria);
      if (b.level === 3) add(b.code === 'preeclampsia' ? 'preeclampsia' : 'htn_severe', b.label, 3);
      else if (b.level === 2) add('htn', b.label, 2);
    }

    const gluLatest = latestValue(visits, (v) => v.glucose);
    if (gluLatest) {
      const g = glycemiaRisk(normalizeGlucose(gluLatest.value));
      if (g.level === 3) add('overt_dm', g.label, 3);
      else if (g.level === 2) add('gdm', g.label, 2);
      else if (g.level === 1) add('rbs_elevated', g.label, 1);
    }

    const muacLatest = latestValue(visits, (v) => v.muacCm);
    if (muacLatest) {
      const m = muacRisk(muacLatest.value);
      if (m.level === 3) add('muac_severe', m.label, 3);
      else if (m.level === 2) add('muac_moderate', m.label, 2);
    }

    const last = visits[visits.length - 1];
    if (last && last.dangerSigns && last.dangerSigns.length) {
      add('danger_signs', 'Danger signs: ' + last.dangerSigns.join(', '), 3);
    }

    /* ---- obstetric / demographic ---- */
    const preg = patient.pregnancy || {};
    if (preg.previousScar) add('previous_scar', 'Previous C-section scar', 2);

    const a = age(patient.dob, asOf);
    if (a != null && a < 18) add('teen', `Age ${a} (adolescent pregnancy)`, 2);
    else if (a != null && a >= 35) add('age35', `Age ${a} (advanced maternal age)`, 1);

    if (preg.para != null && preg.para >= 5) add('grand_multipara', `Grand multipara (P${preg.para})`, 1);
    if (preg.gravida != null && preg.gravida >= 8) add('gravida8', `Gravida ${preg.gravida}`, 1);

    if (preg.hivTest && preg.hivTest.positive) add('hiv', 'HIV positive', 1);
    if (preg.syphilisTest && preg.syphilisTest.positive) add('syphilis', 'Syphilis positive', 1);
    if (preg.hbvPositive) add('hbv', 'Hepatitis B positive', 1);
    if (patient.disability) add('disability', 'Disability recorded', 1);

    const score = factors.reduce((s, f) => s + f.weight, 0);
    const anySevere = factors.some((f) => f.weight >= 3);
    const high = anySevere || score >= 4;
    const level = high ? 'high' : (score >= 2 ? 'moderate' : 'low');
    const label = high ? 'High' : (score >= 2 ? 'Moderate' : 'Low');
    return { score, factors, high, level, label };
  }

  /* =========================================================================
     WHO POSTNATAL (PNC) SCHEDULE
     -----------------------------------------------------------------------
     Four touchpoints after every delivery:
       within_24h  due day 1   satisfied by a contact on day 0–1
       day3        due day 3   satisfied on day 2–6
       day7        due day 7   satisfied on day 7–14
       week6       due day 42  satisfied on day 28–56

     A touchpoint is satisfied by a PNC visit recorded with that `timing`, or
     by any PNC visit whose (visit date − delivery date) falls in the window.
     The postpartum cohort is active for 56 days after delivery.
     ========================================================================= */
  /** Postpartum family-planning methods, code → display label. */
  const FP_METHODS = {
    pop: 'Progestin-only pills', coc: 'Combined oral pills', injectable: 'Injectable',
    implant: 'Implant', iud: 'IUD', condoms: 'Condoms', lam: 'LAM',
    sterilization: 'Sterilization', other: 'Other', declined: 'Declined',
  };

  const PNC_SCHEDULE = [
    { key: 'within_24h', label: 'Within 24 h', short: '24 h',  due: 1,  win: [0, 1] },
    { key: 'day3',       label: 'Day 3',       short: 'Day 3', due: 3,  win: [2, 6] },
    { key: 'day7',       label: 'Day 7–14',    short: 'Day 7', due: 7,  win: [7, 14] },
    { key: 'week6',      label: 'Week 6',      short: 'Wk 6',  due: 42, win: [28, 56] },
  ];
  const PNC_COHORT_DAYS = 56;

  function pncStatus(delivery, pncVisits) {
    const dDate = parseDate(delivery.date);
    const offsets = (pncVisits || []).map((v) => ({
      timing: v.timing,
      off: daysBetween(dDate, parseDate(v.date)),
      visit: v,
    }));
    return PNC_SCHEDULE.map((tp) => {
      const match = offsets.find((o) => o.timing === tp.key)
        || offsets.find((o) => o.off >= tp.win[0] && o.off <= tp.win[1]);
      return {
        ...tp,
        done: !!match,
        visit: match ? match.visit : null,
        dueDate: fmtISO(addDays(dDate, tp.due)),
      };
    });
  }

  /**
   * The next postnatal check owed for a delivery, or null when the schedule
   * is complete / the cohort window has passed with nothing pending.
   *
   * A touchpoint whose satisfaction window has already CLOSED unsatisfied is
   * MISSED, not pending — a 24 h check cannot be done on day 12. The pending
   * check is the first unsatisfied touchpoint whose window is still open.
   * The APPOINTMENT date is the booked next_pnc_date when it falls inside
   * the pending touchpoint's window, otherwise the schedule's due date.
   */
  function nextPnc(delivery, pncVisits, asOfISO) {
    if (!delivery || delivery.outcome === 'maternal_death') return null;
    const asOf = asOfISO || todayISO();
    const daysPP = daysBetween(parseDate(delivery.date), parseDate(asOf));
    if (daysPP > PNC_COHORT_DAYS) return null;

    const schedule = pncStatus(delivery, pncVisits)
      .map((tp) => ({ ...tp, missed: !tp.done && daysPP > tp.win[1] }));
    const pending = schedule.find((tp) => !tp.done && !tp.missed);
    if (!pending) return null;

    const windowOpens = fmtISO(addDays(parseDate(delivery.date), pending.win[0]));
    const appointment = (delivery.nextPncDate && delivery.nextPncDate >= windowOpens)
      ? delivery.nextPncDate
      : pending.dueDate;
    const overdueDays = daysBetween(parseDate(appointment), parseDate(asOf));
    return {
      touchpoint: pending,
      dueDate: pending.dueDate,
      appointment,
      daysPP,
      overdueDays,                                   // >0 overdue, 0 today, <0 upcoming
      status: overdueDays > 0 ? 'overdue' : (overdueDays === 0 ? 'today' : 'upcoming'),
      schedule,
      done: schedule.filter((t) => t.done).length,
      missed: schedule.filter((t) => t.missed).length,
      total: schedule.length,
    };
  }

  /* =========================================================================
     MONTHLY KPIs — fixed calendar-month reporting periods
     -----------------------------------------------------------------------
     Every indicator is an explicit numerator over an explicit denominator,
     each defined against the SELECTED CALENDAR MONTH (never a rolling
     window). Women are deduplicated by UPID inside every set — a woman
     referred twice in the month counts once.

       Expected deliveries (month M)  women whose EDD falls inside M
       Deliveries in M                mat delivery date inside M (any place)
       Facility deliveries in M      delivery date inside M, place = Facility
       Referred in M                  ≥1 referral to a higher level inside M
       High-risk                      riskProfile(...).high — see above

     Headline indicators (the two the module was asked for):
       MAT_05  high-risk women who delivered AT THE FACILITY in M and/or were
               REFERRED in M ÷ ALL expected deliveries in M
       MAT_06  facility deliveries in M that received a PNC contact within
               24 h ÷ ALL facility deliveries in M
     ========================================================================= */
  function computeKPIs(patients, month, asOfISO) {
    const asOf = asOfISO || todayISO();

    const rows = patients.map((p) => {
      const del = p.maternity && p.maternity.delivery;
      const referralsInMonth = ((p.maternity && p.maternity.referrals) || [])
        .filter((r) => inMonth(r.date, month));
      const risk = riskProfile(p, asOf);
      const deliveredInMonth = !!(del && inMonth(del.date, month));
      const sched = del ? pncStatus(del, p.maternity.pncVisits) : null;
      const edd = derivedEdd(p.pregnancy);
      return {
        patient: p,
        risk,
        edd,
        expected: inMonth(edd, month),
        delivery: del || null,
        deliveredInMonth,
        facilityInMonth: deliveredInMonth && del.place === 'Facility',
        homeInMonth: deliveredInMonth && del.place === 'Home',
        referredInMonth: referralsInMonth.length > 0,
        referralsInMonth,
        pnc24h: !!(sched && sched[0].done),
        pncDay3: !!(sched && sched[1].done),
        stillbirthInMonth: deliveredInMonth && del.outcome === 'stillbirth',
        fpInMonth: deliveredInMonth && !!(del.fp && del.fp.method && del.fp.method !== 'declined'),
      };
    });

    const expected     = rows.filter((r) => r.expected);
    const expectedHigh = expected.filter((r) => r.risk.high);
    const delivered    = rows.filter((r) => r.deliveredInMonth);
    const facility     = rows.filter((r) => r.facilityInMonth);
    const referred     = rows.filter((r) => r.referredInMonth);

    // MAT_05 numerator: high-risk AND (facility delivery in M OR referral in M)
    const highManaged = rows.filter(
      (r) => r.risk.high && (r.facilityInMonth || r.referredInMonth)
    );

    // MAT_07 denominator: deliveries in M already ≥3 days old at `asOf`
    const day3Eligible = delivered.filter(
      (r) => daysBetween(parseDate(r.delivery.date), parseDate(asOf)) >= 3
    );

    // dir: how to read the percentage — 'up' higher is better, 'down' lower is
    // better, 'neutral' descriptive (case-mix, not performance). Drives the
    // meter color in the UI; never changes a numerator or denominator.
    const ind = (code, name, num, den, note, headline, dir) => ({
      code, name, num, den,
      pct: den ? Math.round((num / den) * 1000) / 10 : null,
      note, headline: !!headline, dir: dir || 'neutral',
    });

    return {
      month, asOf, rows,
      indicators: [
        ind('MAT_01', 'Expected deliveries this month', expected.length, null,
          'Women in the ANC register whose EDD falls inside the calendar month', false, 'count'),
        ind('MAT_02', 'High-risk pregnancies among expected deliveries', expectedHigh.length, expected.length,
          'Risk profile HIGH (any severe factor, or risk score ≥ 4)', false, 'neutral'),
        ind('MAT_03', 'Deliveries recorded this month (all places)', delivered.length, expected.length,
          'Delivery date inside the month, wherever it happened', false, 'up'),
        ind('MAT_04', 'Facility deliveries this month', facility.length, delivered.length,
          'Of deliveries recorded this month, those at this facility', false, 'up'),
        ind('MAT_05', 'High-risk delivered at facility and/or referred', highManaged.length, expected.length,
          'High-risk women with a facility delivery and/or a referral to a higher level this month, over ALL expected deliveries', true, 'up'),
        ind('MAT_06', 'Immediate postpartum care (within 24 h)', facility.filter((r) => r.pnc24h).length, facility.length,
          'Facility deliveries this month with a documented PNC contact within 24 h of birth', true, 'up'),
        ind('MAT_07', 'PNC contact by day 3', day3Eligible.filter((r) => r.pncDay3).length, day3Eligible.length,
          'Deliveries this month at least 3 days old, with the day-3 touchpoint satisfied', false, 'up'),
        ind('MAT_08', 'Referred to a higher-level facility', referred.length, expected.length,
          'Women with ≥ 1 referral (district / referral hospital) dated inside the month', false, 'neutral'),
        ind('MAT_09', 'Home deliveries', rows.filter((r) => r.homeInMonth).length, delivered.length,
          'Of deliveries recorded this month, those that happened at home', false, 'down'),
        ind('MAT_10', 'Stillbirths', rows.filter((r) => r.stillbirthInMonth).length, delivered.length,
          'Of deliveries recorded this month', false, 'down'),
        ind('MAT_11', 'Postpartum family planning uptake', rows.filter((r) => r.fpInMonth).length, delivered.length,
          'Deliveries this month with an FP method enrolled (declined not counted)', false, 'up'),
      ],
    };
  }

  /* =========================================================================
     WORKLIST A — women expected to deliver in a calendar month
     From the ANC records: every woman whose EDD falls inside `month`.
     `riskFilter`: 'all' | 'high' | 'normal' (normal = moderate + low).
     ========================================================================= */
  function expectedDeliveries(patients, month, riskFilter, asOfISO) {
    const asOf = asOfISO || todayISO();
    const rows = patients
      .filter((p) => inMonth(derivedEdd(p.pregnancy), month))
      .map((p) => {
        const ga = gestationalAge(p.pregnancy, asOf);
        const risk = riskProfile(p, asOf);
        const del = p.maternity && p.maternity.delivery;
        const refs = (p.maternity && p.maternity.referrals) || [];
        const status = del ? 'delivered' : (refs.length ? 'referred' : 'pending');
        return { patient: p, ga, risk, edd: derivedEdd(p.pregnancy), delivery: del || null, referrals: refs, status };
      })
      .filter((r) => riskFilter === 'high' ? r.risk.high : (riskFilter === 'normal' ? !r.risk.high : true))
      .sort((a, b) => (a.edd || '').localeCompare(b.edd || ''));
    return rows;
  }

  /* =========================================================================
     WORKLIST B — postpartum women due for postnatal checks
     Every woman with a delivery in the active PNC window (56 days) that
     still owes a touchpoint. `riskFilter` as above.
     ========================================================================= */
  function pncDue(patients, riskFilter, asOfISO) {
    const asOf = asOfISO || todayISO();
    const rows = [];
    patients.forEach((p) => {
      const del = p.maternity && p.maternity.delivery;
      if (!del) return;
      const next = nextPnc(del, p.maternity.pncVisits, asOf);
      if (!next) return;
      rows.push({ patient: p, delivery: del, next, risk: riskProfile(p, asOf) });
    });
    return rows
      .filter((r) => riskFilter === 'high' ? r.risk.high : (riskFilter === 'normal' ? !r.risk.high : true))
      .sort((a, b) => b.next.overdueDays - a.next.overdueDays);
  }

  return {
    parseDate, fmtISO, addDays, daysBetween, monthKey, todayISO, inMonth,
    gestationalAge, trimester, derivedEdd, normalizeHb, normalizeGlucose,
    anemiaRisk, bpRisk, glycemiaRisk, muacRisk,
    age, riskProfile,
    FP_METHODS, PNC_SCHEDULE, PNC_COHORT_DAYS, pncStatus, nextPnc,
    computeKPIs, expectedDeliveries, pncDue,
  };
})();
