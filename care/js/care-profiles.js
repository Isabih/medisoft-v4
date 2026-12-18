/* =============================================================================
   care/js/care-profiles.js — what differs between the care modal's four profiles (7 Oct 2026,
   code quality pass phase 3; the objects are the ones care-modal.js built inline since 11–13 Sep).
   The modal (care-modal.js) looks everything profile-specific up through one object, P, and never
   tests the profile itself. window.HZ_CARE.profile picks the factory:
     imci       the three PCIME pages — IMCI assessment, IMCI vital limits, band pill, growth trends
     adult      opd/opd-adult.php — the screening form, WHO IITT limits, fever history + outcome required
     anc        cpn/cpn.php — the ANC record as sub-pills, IITT + the 140/90 pregnancy BP rule, saved-row counts
     maternity  maternity/maternity.php — the maternity record as sub-pills, IITT without BP, outcome = Discharge status
   (+ 'eye', Eye-care, service 3: the adult profile plus care/js/eye-modal.js.)
   Each factory receives ctx = { HZ (the page config), rules (window.HZ_RULES), esc (HTML escape),
   assessFromCounters (sub-pill counters → summary lines) } and returns P with:
     assessRow · assessHint · checkedHint · ranges() · flags(v) · vitalWarn(id, v) · growth · todo(list) · doneText
     and optionally assessSummary() · countPane(pane) · outcomeOf() · outcomePane(pane).
   Loaded after care-rules.js and before care-modal.js. Exposes window.HZ_CARE_PROFILES.
   ========================================================================== */
(function () {
    var PROFILES = {};

    /* The OPD Adults page (profile 'adult'). */
    PROFILES.adult = function (ctx) {
    var HZ = ctx.HZ, HZ_IITT = ctx.rules.iitt;
    return {
        assessRow:   'Screening',
        assessHint:  'nothing answered yet',
        checkedHint: 'Temp, SpO\u2082, heart rate, breathing rate, blood pressure and pain are checked (WHO IITT).',
        ranges: function () {
            var y = HZ.ageYears, adult = y === null || y >= 12;
            return { 1: '18.5\u201324.9', 27: adult ? '\u2265 23' : '\u2013', 28: '0\u201310', 29: '36.1\u201337.2', 20: '95\u2013100',
                     5: adult ? '12\u201320' : '18\u201325', 30: adult ? '60\u2013100' : '70\u2013120', 11: adult ? '90\u2013139' : '\u2013', 12: adult ? '60\u201389' : '\u2013' };
        },
        flags: function (v) { return HZ_IITT.flags(v, HZ.ageYears); },
        vitalWarn: function (id, v) {
            var m = { 29: 'temp', 20: 'oxygen', 28: 'pain', 30: 'heart', 5: 'resp', 11: 'systolic', 12: 'diastolic' };
            if (!m[id]) return null;
            var one = {}; one[m[id]] = v;
            if (id == 11 || id == 12) {   // grade the pair, not a lone half, so the message reads 150/95
                var s = document.getElementById('vital-systolic'), d = document.getElementById('vital-diastolic');
                one.systolic = s && s.value !== '' ? s.value : null; one.diastolic = d && d.value !== '' ? d.value : null;
                if (id == 12 && one.systolic !== null) return null;   // reported once, on the systolic card
            }
            var f = HZ_IITT.flags(one, HZ.ageYears);
            return f.length ? f[0][0] + ': ' + f[0][1] : null;
        },
        growth: false,
        todo: function (todo) {
            var fever = document.querySelector('input[name="fever_history"]:checked');
            if (!fever) todo.push(['History of fever in the last 48 h not answered', 'nav-imci-tab']);
        },
        doneText: 'Vitals, complaint, fever history, diagnosis and outcome are all recorded.'
    };
    };

    /* The three PCIME pages (profile 'imci', the default). */
    PROFILES.imci = function () {
    return {
        assessRow:   'IMCI',
        assessHint:  'nothing ticked yet',
        checkedHint: 'Temp, SpO2, MUAC and respiratory rate are checked.',
        ranges: null,
        flags: null,
        vitalWarn: null,
        growth: true,
        todo: function () {},
        doneText: 'Vitals, complaint, diagnosis and outcome are all recorded.'
    };
    };

    /* CPN / antenatal (added 13 Sep 2026). Host consultation half only: the ANC
       forms are folded in as the assessment step's sub-pills, their internals
       untouched. Vitals are SHOWN with plain reference ranges but NOT graded --
       ANC danger thresholds (pre-eclampsia = BP + proteinuria, bleeding, reduced
       fetal movement) are a clinical decision still to be confirmed by Festus and
       must not be invented here, so flags and per-tile warnings are off. The
       vitals-history table's own age-based grading is unaffected (it is not read
       from this profile). */
    PROFILES.anc = function (ctx) {
    var HZ = ctx.HZ, HZ_ANC = ctx.rules.anc, hzAssessFromCounters = ctx.assessFromCounters;
    return {
        assessRow:   'ANC record',
        assessHint:  'nothing captured yet',
        checkedHint: 'Temp, SpO₂, heart rate, breathing rate and pain are checked (WHO IITT); blood pressure against the ANC limit of 140/90.',
        ranges: function () {
            return { 1: '18.5–24.9', 27: '≥ 23', 28: '0–10', 29: '36.1–37.2', 20: '95–100',
                     5: '12–20', 30: '60–100', 11: '90–139', 12: '60–89' };
        },
        flags: function (v) { return HZ_ANC.flags(v, HZ.ageYears); },
        vitalWarn: function (id, v) {
            var m = { 29: 'temp', 20: 'oxygen', 28: 'pain', 30: 'heart', 5: 'resp', 11: 'systolic', 12: 'diastolic' };
            if (!m[id]) return null;
            var one = {}; one[m[id]] = v;
            if (id == 11 || id == 12) {
                var s = document.getElementById('vital-systolic'), d = document.getElementById('vital-diastolic');
                one.systolic = s && s.value !== '' ? s.value : null; one.diastolic = d && d.value !== '' ? d.value : null;
                if (id == 12 && one.systolic !== null) return null;
            }
            var f = HZ_ANC.flags(one, HZ.ageYears);
            return f.length ? f[0][0] + ': ' + f[0][1] : null;
        },
        growth: false,
        todo: function () {},
        doneText: 'Vitals, complaint, diagnosis and outcome are recorded.',
        assessSummary: function () { return hzAssessFromCounters(); },
        /* 7 Oct 2026 (live test): the ANC forms pre-fill many fields (visit date, practitioner, 14 education
           boxes ticked by default, TD1…), so counting filled fields read "Follow-up 34" on a woman with one
           package. What counts for an ANC section is its SAVED rows: the "Existing entries" tables. */
        countPane: function (pane) {
            var n = 0;
            pane.querySelectorAll('table tbody tr').forEach(function (tr) {
                if (tr.closest('.modal')) return;
                if (tr.querySelector('td') && !/no records|no .*found|nothing|no data|no .*yet/i.test(tr.textContent)) n++;
            });
            return n;
        }
    };
    };

    /* Maternity (service 5, added 13 Sep 2026). Host consultation half only; the labour-guide forms are
       folded in as the assessment step's sub-pills. Vitals graded with HZ_RULES.maternity (no BP). */
    PROFILES.maternity = function (ctx) {
    var HZ = ctx.HZ, HZ_MAT = ctx.rules.maternity, hzAssessFromCounters = ctx.assessFromCounters, hzEsc = ctx.esc;
    var P = {
        assessRow:   'Maternity record',
        assessHint:  'nothing captured yet',
        checkedHint: 'Temp, SpO₂, heart rate, breathing rate and pain are checked (WHO IITT). Blood pressure is shown but not graded, and obstetric danger signs are not configured — maternity thresholds pending.',
        ranges: function () {
            return { 1: '18.5–24.9', 27: '≥ 23', 28: '0–10', 29: '36.1–37.2', 20: '95–100',
                     5: '12–20', 30: '60–100', 11: '90–139', 12: '60–89' };
        },
        flags: function (v) { return HZ_MAT.flags(v, HZ.ageYears); },
        vitalWarn: function (id, v) {
            var m = { 29: 'temp', 20: 'oxygen', 28: 'pain', 30: 'heart', 5: 'resp', 11: 'systolic', 12: 'diastolic' };
            if (!m[id]) return null;
            var one = {}; one[m[id]] = v;
            if (id == 11 || id == 12) {   // BP is not graded for maternity; the flags filter drops it, so this returns null
                var s = document.getElementById('vital-systolic'), d = document.getElementById('vital-diastolic');
                one.systolic = s && s.value !== '' ? s.value : null; one.diastolic = d && d.value !== '' ? d.value : null;
                if (id == 12 && one.systolic !== null) return null;
            }
            var f = HZ_MAT.flags(one, HZ.ageYears);
            return f.length ? f[0][0] + ': ' + f[0][1] : null;
        },
        growth: false,
        todo: function () {},
        doneText: 'Vitals, complaint, diagnosis and outcome are recorded.',
        /* 28 Sep: the maternity record is autosave fields, not ticked boxes, so the
           overview summarises it from the sub-pill counters ("Mother's details 7 · …") */
        assessSummary: hzAssessFromCounters,
        /* the outcome of an admission is the Discharge sub-tab's patient status */
        outcomeOf: function () {
            var sel = document.querySelector('#v-pills-tabContent [data-field="patient_status"]');
            if (!sel || !sel.value) return [];
            var o = sel.options[sel.selectedIndex];
            return [o ? o.textContent.replace(/\s+/g, ' ').trim() : sel.value];
        },
        outcomePane: function (pane) {
            var d = document.createElement('div');
            d.className = 'hz-orders hz-outcome-mat';
            d.innerHTML = '<div class="hz-orders-title">Outcome of this admission</div>' +
                '<div class="hz-outcome-mat-body">For a maternity admission the outcome is the <b>patient status</b> on the ' +
                '<b>Discharge</b> sheet of the maternity record (discharged, transferred out, died…), with the discharge date and clinical summary. ' +
                '<div id="hzMatOutcomeNow" class="hz-outcome-mat-now"></div>' +
                '<button type="button" class="hz-btn hz-btn-primary" id="hzMatOutcomeGo">Open the Discharge sheet &rarr;</button></div>';
            pane.insertBefore(d, pane.firstChild);
            var refresh = function () {
                var v = P.outcomeOf();
                var n = document.getElementById('hzMatOutcomeNow');
                if (n) n.innerHTML = v.length ? 'Recorded: <b>' + hzEsc(v[0]) + '</b>' : '<span class="hz-ov-none">No patient status recorded yet.</span>';
            };
            d.querySelector('#hzMatOutcomeGo').addEventListener('click', function () {
                var t = document.getElementById('nav-imci-tab'); if (t) t.click();
                var pills = document.querySelectorAll('#v-pills-tab .nav-link, .hz-imci-nav .nav-link');
                var last = null; pills.forEach(function (b) { if (/discharge/i.test(b.textContent)) last = b; });
                if (last) last.click();
            });
            document.addEventListener('change', refresh); refresh();
            var k = 0, t = setInterval(function () { refresh(); if (++k > 10) clearInterval(t); }, 800);
        }
    };
    return P;
    };

    /* Dentistry (service 9). The adult profile unchanged (same screening save rules, IITT limits, fever
       todo, outcome), plus the dental delta. Dental records are NOT extra care-modal tabs: care/js/dental-modal.js
       mounts them as an internal sidebar inside the shared Screening step (tab 4, labelled Dental Records).
       The tooth selector stays under Acts, and action taken / education stay on Diagnosis / Treatment.
       The vitals gate is the adult one: positions 3–10 (Complaints through Referral). */
    PROFILES.dental = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_DENTAL_UI;
        if (!UI || !ctx.rules.dental) throw new Error('care-profiles.js: the dental profile needs js/dental-modal.js and the dental catalogue (window.HZ_DN_CATALOGUE).');
        var adultTodo = P.todo;
        P.assessRow = 'Dental Records';
        P.doneText = 'Vitals, complaint, fever history, diagnosis, outcome and the dental follow-up are recorded.';
        P.todo = function (todo) { adultTodo(todo); UI.todo(todo); };
        P.extend = function (x) { UI.extend(x, ctx); };
        P.stepIcons = UI.stepIcons;
        P.gateRange = function () { return [3, 11]; };
        P.invoiceNote = function (line) { return UI.invoiceNote(line); };
        P.overviewRows = function (dl, none) { return UI.overviewRows(dl, none); };
        return P;
    };

    /* Nutrition (service resolved by name, 16 Oct 2026, PLANS/09-nutrition Phase 3). The adult profile unchanged
       (same screening, IITT limits, outcome), plus the nutrition delta built by care/js/nut-modal.js
       (window.HZ_NUT_UI) through the same optional hooks as dental: Programme, Anthropometry and Follow-up
       steps, distribution details under Treatment, discharge under Outcome. bpOptionalUnder5: a child seen
       on a nutrition visit saves vitals without blood pressure, as PCIME does (care-modal.js Vitals step). */
    PROFILES.nutrition = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_NUT_UI;
        if (!UI) throw new Error('care-profiles.js: the nutrition profile needs js/nut-modal.js.');
        var adultTodo = P.todo;
        P.doneText = 'Vitals, complaint, diagnosis, outcome and the nutrition follow-up are recorded.';
        P.todo = function (todo) { adultTodo(todo); UI.todo(todo); };
        P.extend = function (x) { UI.extend(x, ctx); };
        P.stepIcons = UI.stepIcons;
        P.gateRange = function (total) { return [3, total - 1]; };
        P.overviewRows = function (dl, none) { return UI.overviewRows(dl, none); };
        P.bpOptionalUnder5 = true;
        P.referToNutrition = false;   // the generic "Refer to nutrition" action is for the other profiles
        return P;
    };

    /* Mental Health (service 11). The adult profile unchanged. Programme sections are an internal
       sidebar inside tab 4 (labelled Mental Health Records), built by care/js/mental-modal.js.
       No extra top-level tab. The vitals gate stays the adult one: positions 3–10. */
    PROFILES.mental = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_MH_UI;
        if (!UI) throw new Error('care-profiles.js: the mental profile needs js/mental-modal.js.');
        var adultTodo = P.todo;
        P.assessRow = 'Mental Health Records';
        P.doneText = 'Vitals, complaint, fever history, diagnosis and outcome are recorded.';
        P.todo = function (todo) { adultTodo(todo); UI.todo(todo); };
        P.extend = function (x) { UI.extend(x, ctx); };
        P.gateRange = function () { return [3, 11]; };
        P.overviewRows = function (dl, none) { return UI.overviewRows(dl, none); };
        return P;
    };

    /* Primary eye care (service 3). The adult profile unchanged, plus the eye delta in
       care/js/eye-modal.js: structured complaints, an Eye assessment step, consultation context,
       treatment action and prescribed-to. Host medicines and Dépistage Œil stay as they are. */
    PROFILES.eye = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_EYE_UI;
        if (!UI) throw new Error('care-profiles.js: the eye profile needs js/eye-modal.js.');
        var adultTodo = P.todo;
        P.doneText = 'Vitals, complaint, diagnosis, outcome and the eye record are recorded.';
        P.todo = function (todo) { adultTodo(todo); UI.todo(todo); };
        P.extend = function (x) { UI.extend(x, ctx); };
        P.stepIcons = UI.stepIcons;
        P.gateRange = function (total) { return [3, Math.max(3, total - 1)]; };
        P.overviewRows = function (dl, none) { return UI.overviewRows(dl, none); };
        return P;
    };

    /* Physiotherapy (service 15, 18 Dec 2026): the adult profile plus its own "Physio exam" step, built by
       care/js/physio-modal.js (window.HZ_PHYSIO_UI), right after Screening. */
    PROFILES.physio = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_PHYSIO_UI;
        if (!UI) throw new Error('care-profiles.js: the physio profile needs js/physio-modal.js.');
        var adultTodo = P.todo;
        P.doneText = 'Vitals, complaint, fever history, diagnosis, outcome and the physiotherapy examination are recorded.';
        P.todo = function (todo) { adultTodo(todo); UI.todo(todo); };
        P.extend = function (x) { UI.extend(x, ctx); };
        P.stepIcons = UI.stepIcons;
        P.gateRange = function (total) { return [3, Math.max(3, total - 1)]; };
        P.overviewRows = function (dl, none) { return UI.overviewRows(dl, none); };
        return P;
    };

    /* Inpatient is not a queue service. This profile is used only when opd-adult.php is opened
       for a linked admission (?ipd=). Step 4 is labelled Inpatient. Other services keep Screening. */
    PROFILES.inpatient = function (ctx) {
        var P = PROFILES.adult(ctx);
        var UI = window.HZ_IPD_UI;
        if (!UI) throw new Error('care-profiles.js: the inpatient profile needs js/ipd-modal.js.');
        P.assessRow = 'Inpatient';
        P.extend = function (x) { UI.extend(x, ctx); };
        return P;
    };

    window.HZ_CARE_PROFILES = PROFILES;
})();
