/* =============================================================================
   care/js/care-rules.js — the clinical limits the care modal grades vitals with (7 Oct 2026,
   code quality pass phase 3; the objects are the ones care-modal.js carried since 11–13 Sep).
     bands          the three IMCI forms by age in days (yellow / red / white) + bandForDays()
     limits         IMCI chart-booklet thresholds (fever, SpO₂, MUAC, fast breathing by age)
     iitt.flags()   WHO IITT limits for everyone 5 and over (Festus, 11 Sep 2026)
     anc.flags()    IITT with the pregnancy blood-pressure rule 140/90 · 160/110 (Festus, 13 Sep 2026)
     maternity.flags()  IITT without blood pressure (maternity thresholds pending)
   Every one of these is MIRRORED in care/api/hz_clinical.php (hz_group, hz_flags, hz_flags_iitt,
   hz_flags_anc, hz_flags_maternity) for the worklist; change both together. A missing reading must
   never produce a reassuring result — callers check for null before consulting these.
   Loaded before care-profiles.js and care-modal.js on every consultation page. Exposes window.HZ_RULES.
   ========================================================================== */
(function () {
    /* The three IMCI forms, by the colour the register and the paper form use.
       The day boundaries must match api/hz_clinical.php (hz_group) exactly --
       they previously did not, and a child of exactly 60 days was shown as Red
       here and White on the worklist. */
    var HZ_BANDS = {
        yellow: { label: 'Yellow form', range: 'birth to 7 days',      lo: 0,  hi: 7 },
        red:    { label: 'Red form',    range: '8 days to 2 months',   lo: 8,  hi: 59 },
        white:  { label: 'White form',  range: '2 months to 5 years',  lo: 60, hi: 1824 }
    };
    function hzBandForDays(d) {
        if (d === null || d < 0) return '';
        if (d <= 7) return 'yellow';
        if (d <= 59) return 'red';
        if (d <= 1824) return 'white';
        return 'over5';
    }

    /* IMCI/PCIME chart-booklet thresholds, defined once. They are mirrored in
       api/hz_clinical.php (hz_flags) for the worklist's triage flags; change
       both together. A missing reading must never produce a reassuring result --
       every caller checks for null before consulting these. */
    var HZ_VITAL_LIMITS = {
        feverC:        37.5,   // priority
        highFeverC:    39,     // emergency
        spo2LowPct:    90,     // below this is severe hypoxaemia
        muacSevereCm:  11.5,   // severe acute malnutrition
        muacModerateCm: 12.5,  // moderate acute malnutrition
        /* fast breathing, IMCI's three age bands (breaths/min) */
        fastRR: function (ageMonths) {
            if (ageMonths === null || ageMonths === undefined) return null;
            if (ageMonths < 2)  return 60;
            if (ageMonths < 12) return 50;
            return 40;
        }
    };
    /* WHO IITT limits for everyone aged 5 and over, as confirmed by Festus on
       11 Sep 2026 (project doc adults-triage-thresholds.md). Mirrored from
       api/hz_clinical.php hz_flags_iitt(); change both together. Returns the
       same shape as the IMCI checks: [label, detail] or null. */
    var HZ_IITT = {
        flags: function (v, years) {
            var out = [], adult = years !== null && years >= 12;
            var n = function (x) { return x === null || x === undefined || x === '' ? null : parseFloat(x); };
            var spo2 = n(v.oxygen), temp = n(v.temp), pain = n(v.pain), hr = n(v.heart), rr = n(v.resp), sbp = n(v.systolic), dbp = n(v.diastolic);
            if (spo2 !== null && spo2 < 90) out.push(['Low SpO\u2082', spo2 + '% (< 90): see now']);
            else if (spo2 !== null && spo2 < 92) out.push(['Low SpO\u2082', spo2 + '% (< 92)']);
            if (temp !== null && temp > 39) out.push(['Fever', temp + ' \u00b0C (> 39)']);
            else if (temp !== null && temp < 36) out.push(['Low temperature', temp + ' \u00b0C (< 36)']);
            if (pain !== null && pain >= 7) out.push(['Severe pain', pain + '/10']);
            if (years === null) {
                if (hr !== null || rr !== null || sbp !== null || dbp !== null) out.push(['Age unknown', 'heart rate, breathing rate and blood pressure not graded']);
                return out;
            }
            if (hr !== null) {
                if (adult && (hr < 50 || hr > 150)) out.push(['Heart rate', hr + '/min (< 50 or > 150): see now']);
                else if (adult && (hr < 60 || hr > 130)) out.push(['Heart rate', hr + '/min (< 60 or > 130)']);
                else if (!adult && (hr < 70 || hr > 140)) out.push(['Heart rate', hr + '/min (< 70 or > 140 at 5\u201311)']);
            }
            if (rr !== null && (rr < 10 || rr > 30)) out.push(['Breathing rate', rr + '/min (< 10 or > 30)']);
            if (adult) {
                var bp = (sbp === null ? '\u2013' : sbp) + '/' + (dbp === null ? '\u2013' : dbp);
                if (sbp !== null && sbp < 90) out.push(['Low blood pressure', bp + ' (systolic < 90): see now']);
                else if ((sbp !== null && sbp >= 180) || (dbp !== null && dbp >= 110)) out.push(['High blood pressure', bp + ' (\u2265 180/110): check danger signs']);
            }
            return out;
        }
    };

    /* Antenatal (CPN): the IITT limits with the blood-pressure rule replaced by
       the ANC ones confirmed by Festus on 13 Sep 2026 -- 140/90 or more is abnormal
       in pregnancy (systolic >= 140 OR diastolic >= 90), 160/110 or more is severe
       (ISSHP 2021, Rwanda Obs/Gyn protocol). Mirrored from
       api/hz_clinical.php hz_flags_anc(); change both together. */
    var HZ_ANC = {
        flags: function (v, years) {
            var out = HZ_IITT.flags(v, years).filter(function (f) { return !/blood pressure/i.test(f[0]); });
            var n = function (x) { return x === null || x === undefined || x === '' ? null : parseFloat(x); };
            var sbp = n(v.systolic), dbp = n(v.diastolic);
            if (sbp === null && dbp === null) return out;
            var bp = (sbp === null ? '\u2013' : sbp) + '/' + (dbp === null ? '\u2013' : dbp);
            if (sbp !== null && sbp < 90) out.push(['Low blood pressure', bp + ' (systolic < 90): see now']);
            else if ((sbp !== null && sbp >= 160) || (dbp !== null && dbp >= 110)) out.push(['Severe hypertension', bp + ' (\u2265 160/110): repeat in 15 min, treat within 60 min']);
            else if ((sbp !== null && sbp >= 140) || (dbp !== null && dbp >= 90)) out.push(['Raised blood pressure', bp + ' (\u2265 140/90 in pregnancy)']);
            return out;
        }
    };


    /* Maternity (service 5, added 13 Sep 2026). Host consultation half only; the
       labour-guide forms are folded in as the assessment step's sub-pills, their
       internals untouched. Vitals are SHOWN with plain reference ranges. Graded
       are the general adult limits for temp/SpO2/HR/RR/pain; blood pressure is
       deliberately NOT graded (the adult rule under-flags pre-eclampsia and the
       pregnancy rule is not confirmed for the maternity/postpartum population),
       and obstetric danger signs are not configured -- both await Festus's
       thresholds (maternity-start-here.md §9). Mirrors api/hz_clinical.php
       hz_flags_maternity(); change both together. */
    var HZ_MAT = {
        flags: function (v, years) {
            return HZ_IITT.flags(v, years).filter(function (f) { return !/blood pressure/i.test(f[0]); });
        }
    };

    window.HZ_RULES = { bands: HZ_BANDS, bandForDays: hzBandForDays, limits: HZ_VITAL_LIMITS, iitt: HZ_IITT, anc: HZ_ANC, maternity: HZ_MAT };
})();
