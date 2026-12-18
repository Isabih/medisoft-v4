<?php

/**
 * Shared clinical constants and helpers for the worklists: PCIME/IMCI
 * (children under 5) and, since 11 Sep 2026, the adult queues (WHO IITT
 * triage for everyone 5 and over -- see hz_flags_iitt()).
 *
 * These values were duplicated across api/worklist.php and api/patient_search.php
 * and could drift apart silently. A clinical threshold must have exactly one
 * definition, so both now require this file.
 *
 * Read-only helpers: nothing here touches the database.
 *
 * NOTE: the JavaScript side has its own copies of the age bands
 * (js/care-modal.js HZ_BANDS, reports.php bandOf). They must be changed with
 * this file. Keeping them in sync is the price of not adding a build step.
 */

/* ---------------------------------------------------------------------------
 * Age bands
 *
 * These follow the host register's own convention, which is what the paper
 * PCIME registers at the facility are printed with:
 *   Yellow  0-7 days      (neonate, first week)
 *   Red     8-59 days     (young infant)
 *   White   60-1824 days  (2 months up to, but not including, 5 years)
 *   Adult   1825 days +   (out of IMCI scope; shown so a mis-queued adult is visible)
 *
 * KNOWN DISAGREEMENT, unresolved: the official HMIS Section III form splits at
 * "<7 days" and "7 days to <2 months", i.e. a 7-day-old lands in the second
 * band there and the first band here. One day of difference. Flagged to
 * Festus; not resolved in code because guessing would make the HMIS return
 * wrong in a way nobody would notice.
 * ------------------------------------------------------------------------- */
const HZ_BAND_YELLOW_MAX_DAYS = 7;      // inclusive
const HZ_BAND_RED_MAX_DAYS    = 59;     // inclusive
const HZ_BAND_WHITE_MAX_DAYS  = 1824;   // inclusive (under 5 years)

/**
 * The band, from the date of birth. THIS IS THE ONE TO USE.
 *
 * It reproduces exactly what the host's app/api/get_one_client_info.php does:
 *
 *   DATEDIFF(today, dob) <= 7                          -> Yellow
 *   DATEDIFF > 7 AND TIMESTAMPDIFF(MONTH, dob, today) < 2 -> Red
 *   TIMESTAMPDIFF(YEAR, dob, today) < 5                -> White
 *   else                                               -> Adult
 *
 * That host expression is what pcmi.php reads to decide which of the three
 * forms opens, so it is authoritative: if this module disagreed, a child shown
 * as Red on the worklist could land on the White form. Note the second and
 * third tests count CALENDAR months and years, not fixed day counts -- "under
 * 2 months" is 59, 60 or 61 days depending on which months are spanned, so a
 * day-based approximation drifts by a day or two at each boundary.
 */
function hz_group_for_dob($dob, $asOf)
{
    $days = hz_age_days($dob, $asOf);
    if ($days === null) return 'Unknown';
    if ($days <= HZ_BAND_YELLOW_MAX_DAYS) return 'Yellow';

    $d1 = date_create(hz_parse_dob($dob));
    $d2 = date_create($asOf);
    if (!$d1 || !$d2) return 'Unknown';
    $diff = $d1->diff($d2);
    $months = $diff->y * 12 + $diff->m;   // whole calendar months, like TIMESTAMPDIFF(MONTH,..)

    if ($months < 2) return 'Red';
    if ($diff->y < 5) return 'White';
    return 'Adult';
}

/**
 * The band from an age in days only, for callers that do not have the date of
 * birth. An approximation of hz_group_for_dob() that can differ by a day or two
 * at the 2-month and 5-year boundaries; prefer the DOB version wherever the
 * date of birth is at hand.
 */
function hz_group($days)
{
    if ($days === null) return 'Unknown';
    if ($days <= HZ_BAND_YELLOW_MAX_DAYS) return 'Yellow';
    if ($days <= HZ_BAND_RED_MAX_DAYS)    return 'Red';
    if ($days <= HZ_BAND_WHITE_MAX_DAYS)  return 'White';
    return 'Adult';
}

/* ---------------------------------------------------------------------------
 * Date of birth from the host's patients.age column, as 'Y-m-d' or null.
 *
 * That column is a VARCHAR the host does not constrain. Two shapes occur in
 * real registers and both are read:
 *   Y-m-d   2009-01-01, also unpadded 2026-9-8   (most rows)
 *   d-m-Y   01-01-1998                          (some registrations)
 * d-m-Y is read day-first because that is how PHP's DateTime reads a dashed
 * date, and the host's own patient banner (sections/patient.php) prints the
 * age with DateTime -- so this agrees with what the nurse sees on screen.
 * Slashed dates are NOT read: "01/02/1998" is 1 Feb to a nurse and 2 Jan to
 * PHP, and a guessed birth date is worse than a dash.
 *
 * FIXED 11 Sep 2026: this used to refuse every year up to 1970 as "the zero
 * date placeholder", which silently dropped the age of every patient over 56
 * -- harmless for PCIME, where no child is that old, but 12 of 32 OPD Adults
 * on 14 Aug showed "Unknown". Only the real zero date (year 0000) and years
 * before 1900 are refused now.
 * ------------------------------------------------------------------------- */
function hz_parse_dob($dob)
{
    $dob = trim((string) $dob);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $dob, $m)) {
        $y = (int) $m[1];
        $mo = (int) $m[2];
        $dd = (int) $m[3];
    } elseif (preg_match('/^(\d{1,2})-(\d{1,2})-(\d{4})$/', $dob, $m)) {
        $y = (int) $m[3];
        $mo = (int) $m[2];
        $dd = (int) $m[1];
    } else {
        return null;
    }
    if ($y < 1900 || !checkdate($mo, $dd, $y)) return null;
    return sprintf('%04d-%02d-%02d', $y, $mo, $dd);
}

/* ---------------------------------------------------------------------------
 * Age in days. Anything unparseable returns null and the caller prints a
 * dash. Never guess an age: a wrong age moves a child into the wrong IMCI
 * band, or an adult onto the wrong triage limits.
 * ------------------------------------------------------------------------- */
function hz_age_days($dob, $asOf)
{
    $iso = hz_parse_dob($dob);
    if ($iso === null) return null;
    $d1 = date_create($iso);
    $d2 = date_create($asOf);
    if (!$d1 || !$d2 || $d1 > $d2) return null;
    return (int) $d1->diff($d2)->days;
}

/** Whole calendar years, like TIMESTAMPDIFF(YEAR, dob, asOf). Null if unknown. */
function hz_age_years($dob, $asOf)
{
    $iso = hz_parse_dob($dob);
    if ($iso === null) return null;
    $d1 = date_create($iso);
    $d2 = date_create($asOf);
    if (!$d1 || !$d2 || $d1 > $d2) return null;
    return (int) $d1->diff($d2)->y;
}

/* ---------------------------------------------------------------------------
 * Triage flags from the vitals recorded at triage.
 *
 * Thresholds are the IMCI/PCIME chart-booklet values:
 *   SpO2  < 90 %            severe hypoxaemia -> emergency
 *   MUAC  < 11.5 cm         severe acute malnutrition -> emergency
 *         < 12.5 cm         moderate acute malnutrition -> priority
 *   Temp  >= 39.0 C         high fever -> emergency
 *         >= 37.5 C         fever -> priority
 *   Fast breathing, by age:
 *         < 2 months        >= 60 /min
 *         2 - 11 months     >= 50 /min
 *         12 months - 5 yr  >= 40 /min
 *
 * A missing vital produces NO flag. It must never produce a reassuring one:
 * "not measured" and "normal" are different facts, and the worklist prints
 * the child as Untriaged instead.
 * ------------------------------------------------------------------------- */
function hz_flags($v, $ageMonths)
{
    $f = [];

    if ($v['spo2'] !== null && $v['spo2'] < 90) {
        $f[] = ['spo2', 'emergency', 'SpO₂ ' . $v['spo2'] . '%'];
    }

    if ($v['muac'] !== null && $v['muac'] < 11.5) {
        $f[] = ['muac', 'emergency', 'MUAC ' . $v['muac'] . ' cm, severe'];
    } elseif ($v['muac'] !== null && $v['muac'] < 12.5) {
        $f[] = ['muac', 'priority', 'MUAC ' . $v['muac'] . ' cm, moderate'];
    }

    if ($v['temp'] !== null && $v['temp'] >= 39) {
        $f[] = ['temp', 'emergency', 'Fever ' . $v['temp'] . ' °C'];
    } elseif ($v['temp'] !== null && $v['temp'] >= 37.5) {
        $f[] = ['temp', 'priority', 'Fever ' . $v['temp'] . ' °C'];
    }

    if ($v['resp'] !== null && $ageMonths !== null) {
        // IMCI uses three age bands for fast breathing, not two
        if ($ageMonths < 2)        $cut = 60;
        elseif ($ageMonths < 12)   $cut = 50;
        else                       $cut = 40;
        if ($v['resp'] >= $cut) {
            $f[] = ['resp', 'priority', 'RR ' . $v['resp'] . '/min, fast'];
        }
    }

    return $f;
}

/* ===========================================================================
 * Adult and older-child triage -- WHO Interagency Integrated Triage Tool
 * (IITT), with two local rules. Confirmed by Festus on 11 Sep 2026; the
 * reasoning and the real-data calibration are in the project document
 * adults-triage-thresholds.md. Do not change a number here without him.
 *
 * Who gets which rules is decided by AGE, not by which queue the patient is
 * in, so a patient queued in the wrong service is still graded correctly:
 *   under 5         -> hz_flags() above (IMCI)
 *   5 to 11 years   -> IITT "Age < 12" tool, 5-12 year band
 *   12 and over     -> IITT "Age >= 12" tool
 *
 * IITT separates signs that mean "see now" from signs that mean "see soon".
 * Mapped onto the worklist's two levels:
 *
 *   >= 12 years   EMERGENCY  HR < 50 or > 150            IITT red criterion
 *                            systolic < 90              local: Rwanda Emergency
 *                                                       Medicine guideline (shock)
 *                            SpO2 < 90 %                local (D4): matches the
 *                                                       IMCI rule for children
 *                 PRIORITY  HR < 60 or > 130            IITT high-risk vital sign (D1)
 *                            RR < 10 or > 30            IITT high-risk vital sign
 *                            Temp < 36 or > 39 C        IITT high-risk vital sign
 *                            SpO2 < 92 %                IITT high-risk vital sign
 *                            BP >= 180 / >= 110         Rwanda NCD guideline 2016,
 *                                                       hypertensive urgency (D2)
 *                            pain >= 7 / 10             IITT yellow "severe pain"
 *
 *   5-11 years    EMERGENCY  SpO2 < 90 %                D4 applied to this band too
 *                 PRIORITY  HR < 70 or > 140            IITT < 12, 5-12 yr band (D3)
 *                            RR < 10 or > 30            IITT < 12, 5-12 yr band
 *                            Temp < 36 or > 39 C, SpO2 < 92 %, pain >= 7
 *                 Blood pressure is NOT graded: the adult limits are wrong for
 *                 children and IITT gives no child BP line.
 *
 * Hypertension STAGING (140/90 and up) is deliberately absent: it belongs on
 * the record and in reports, never in the queue order.
 *
 * Age unknown: only the lines that are the same at every age from 5 up are
 * applied (SpO2, temperature, pain); heart rate, breathing rate and blood
 * pressure are left ungraded -- hz_triage_flags() returns rules
 * 'unknown-age' and the worklist says so on the row -- rather than grading
 * them against limits for an age we do not know.
 *
 * As everywhere in this file, a vital that was not measured raises NO flag.
 * ======================================================================== */
const HZ_IITT_CHILD_MIN_YEARS = 5;    // below this, IMCI applies
const HZ_IITT_ADULT_MIN_YEARS = 12;   // IITT's own split between its two tools

/**
 * Services whose consultation page is opd/opd-adult.php (the redirect map in
 * app/views/complete_token.php and opd/opd-adult.php): OPD Adults,
 * Ophthalmology, Dentistry, Mental Health, Emergency, Physiotherapy,
 * Nutrition (18), ASRH (19), Inter-transfer (20, 6 Nov 2026). One definition,
 * so the worklist, the search and the page agree on which queues are "adult".
 */
const HZ_ADULT_PAGE_SERVICES = [1, 3, 9, 11, 13, 14, 15, 18, 19, 20, 27];   // 14 Ecography / Ultra-sound added 24 Nov 2026 (was the old vitals/triage-consult.php)

/**
 * Inter-transfer (service 20, 6 Nov 2026): the queue of patients another service sent here through
 * "Internal transfer" (the tab of the consultation pages, care/sections/orientation-modal.php). It opens
 * the OPD-style worklist and opd/opd-adult.php, like OPD Adults. Row added by
 * db/migrations/2026_11_06_service_inter_transfer.sql; checked on Settings > Internal Transfer.
 */
const HZ_INTER_TRANSFER_SERVICE = 20;

function hz_is_adult_service($service)
{
    return in_array((int) $service, HZ_ADULT_PAGE_SERVICES, true)
        || hz_is_surgery_service($service)
        || hz_is_cancer_service($service);
}

/**
 * Surgery (service 8, 2 Nov 2026, PLANS/12-surgery): an adult queue (adult triage, age groups, OPD register)
 * whose consultation page is its own file, opd/surgery.php -- built to look exactly like opd/opd-adult.php
 * (decision S1), with the surgical records inside tab 4. Read by care/worklist.php ("Open care" target).
 */
const HZ_SURGERY_SERVICES = [8];

function hz_is_surgery_service($service)
{
    return in_array((int) $service, HZ_SURGERY_SERVICES, true);
}

/**
 * Dentistry (service 9, added 14 Oct 2026): still an adult-page service (above) -- same page,
 * same adult triage -- but with the care modal's 'dental' profile, the dental worklist chips, the
 * Dental register tab and the tariff-gap link (PLANS/08-dental). One definition, read by
 * opd/opd-adult.php, care/worklist.php, care/reports.php and sections/sidebar.php.
 */
const HZ_DENTAL_SERVICES = [9];

function hz_is_dental_service($service)
{
    return in_array((int) $service, HZ_DENTAL_SERVICES, true);
}

/** Mental Health (service 11). Same adult page, care-modal profile 'mental'. */
const HZ_MENTAL_SERVICES = [11];

function hz_is_mental_service($service)
{
    return in_array((int) $service, HZ_MENTAL_SERVICES, true);
}

/** Physiotherapy (service 15, 18 Dec 2026). Same adult page, care-modal profile 'physio': an extra
    "Physio exam" step (care/js/physio-modal.js, table phy_exam). */
const HZ_PHYSIO_SERVICES = [15];

function hz_is_physio_service($service)
{
    return in_array((int) $service, HZ_PHYSIO_SERVICES, true);
}

/** Eye-care (service 3). The host names it OPHTALMOLOGY; screens say Eye-care. */
const HZ_EYE_SERVICES = [3];

function hz_is_eye_service($service)
{
    return in_array((int) $service, HZ_EYE_SERVICES, true);
}

/**
 * Cancer Screening (Breast + Cervical). Preferred id 27; resolved by name from services
 * (app/models/cancer/CancerService.php). Opens cancer/cancer-care.php via worklist profile.
 */
function hz_cancer_service_id($db = null): ?int
{
    require_once __DIR__ . '/../../app/models/cancer/CancerService.php';
    $db = $db ?: ($GLOBALS['dbh'] ?? null);
    if (!$db instanceof PDO) {
        return null;
    }
    try {
        return CancerService::id($db);
    } catch (Throwable $e) {
        return null;
    }
}

function hz_is_cancer_service($service, $db = null): bool
{
    $id = hz_cancer_service_id($db);

    return $id !== null && (int) $service === $id;
}

/** The name a screen shows: the host's own, except Eye-care / Cancer Screening. Display only. */
function hz_service_label($serviceId, $hostName)
{
    if (hz_is_eye_service($serviceId)) {
        return 'Eye-care';
    }
    if (hz_is_cancer_service($serviceId)) {
        return 'Cancer Screening';
    }

    return (string) $hostName;
}

/**
 * Nutrition (16 Oct 2026, PLANS/09-nutrition): an adult-page service (above: id 18 is already routed to
 * opd/opd-adult.php) with the care modal's 'nutrition' profile, the nutrition worklist chips and the
 * programme pages. Unlike the constants above, its id is read BY NAME from the host catalogue
 * (services.service = 'NUTRITION', app/models/nutrition/NutritionService.php), never typed: this is the
 * one function that reads the database in this file. $db defaults to the page's $dbh (link.php).
 * Null when the centre has no Nutrition row yet (app/api/nutrition/register_service.php adds it).
 */
function hz_nutrition_service_id($db = null)
{
    require_once __DIR__ . '/../../app/models/nutrition/NutritionService.php';
    $db = $db ?: ($GLOBALS['dbh'] ?? null);
    if (!$db instanceof PDO) return null;
    try {
        return NutritionService::id($db);
    } catch (Throwable $e) {
        return null;
    }
}

function hz_is_nutrition_service($service, $db = null)
{
    $id = hz_nutrition_service_id($db);
    return $id !== null && (int) $service === $id;
}

/**
 * Antenatal care (CPN, service 2): its consultation page is cpn/cpn.php. The
 * worklist shows the queue with ANC wording and the ANC record's own age bands
 * (the record asks "age < 18 or > 35"); the vitals are graded with the general
 * IITT limits only -- ANC-specific danger signs are not configured (13 Sep 2026).
 */
const HZ_ANC_SERVICES = [2];
const HZ_ANC_AGE_MIN_YEARS = 18;
const HZ_ANC_AGE_MAX_YEARS = 35;

function hz_is_anc_service($service)
{
    return in_array((int) $service, HZ_ANC_SERVICES, true);
}

/**
 * Maternity (labour & delivery, service 5): its consultation page is
 * maternity/maternity.php. The worklist shows the queue with maternity wording
 * and the same age-risk bands as ANC (adolescent < 18, advanced maternal age
 * > 35 -- universal obstetric risk, not a graded vital). Vitals are graded with
 * the general adult limits EXCEPT blood pressure, which is deliberately NOT
 * graded here: the general adult BP rule (< 90, or >= 180/110) under-flags
 * pre-eclampsia, and the pregnancy rule (>= 140/90, as used for ANC) has not
 * been confirmed for the maternity/postpartum population. Obstetric danger
 * signs (haemorrhage, eclampsia, fetal distress) are not configured either.
 * Both await Festus's clinical thresholds -- see maternity-start-here.md §9.
 */
const HZ_MATERNITY_SERVICES = [5];

function hz_is_maternity_service($service)
{
    return in_array((int) $service, HZ_MATERNITY_SERVICES, true);
}

/** Round a reading for display: 37.0 -> "37", 36.55 -> "36.6". */
function hz_num($x)
{
    $r = round((float) $x, 1);
    return ($r == (int) $r) ? (string) (int) $r : (string) $r;
}

/**
 * IITT flags. $years null = age unknown (see above). $v keys, any may be
 * null: temp, spo2, resp, hr, sbp, dbp, pain.
 * Returns the same [kind, level, text] triples as hz_flags().
 */
function hz_flags_iitt($v, $years)
{
    $f = [];
    $get = function ($k) use ($v) {
        return isset($v[$k]) && $v[$k] !== null ? (float) $v[$k] : null;
    };
    $temp = $get('temp');
    $spo2 = $get('spo2');
    $rr = $get('resp');
    $hr = $get('hr');
    $sbp = $get('sbp');
    $dbp = $get('dbp');
    $pain = $get('pain');

    $adult = $years !== null && $years >= HZ_IITT_ADULT_MIN_YEARS;
    $child = $years !== null && !$adult;          // 5-11; under-5s never reach here

    /* --- the same at every age from 5 up ----------------------------------- */
    if ($spo2 !== null && $spo2 < 90) {
        $f[] = ['spo2', 'emergency', 'SpO₂ ' . hz_num($spo2) . '%'];
    } elseif ($spo2 !== null && $spo2 < 92) {
        $f[] = ['spo2', 'priority', 'SpO₂ ' . hz_num($spo2) . '%, low'];
    }

    if ($temp !== null && $temp > 39) {
        $f[] = ['temp', 'priority', 'Fever ' . hz_num($temp) . ' °C'];
    } elseif ($temp !== null && $temp < 36) {
        $f[] = ['temp', 'priority', 'Temp ' . hz_num($temp) . ' °C, low'];
    }

    if ($pain !== null && $pain >= 7) {
        $f[] = ['pain', 'priority', 'Pain ' . hz_num($pain) . '/10, severe'];
    }

    /* --- age-dependent: heart rate, breathing rate, blood pressure ---------- */
    if ($years === null) return $f;   // the caller reports rules = 'unknown-age'

    if ($hr !== null) {
        if ($adult) {
            if ($hr < 50 || $hr > 150)      $f[] = ['hr', 'emergency', 'HR ' . hz_num($hr) . '/min, ' . ($hr < 50 ? 'slow' : 'fast')];
            elseif ($hr < 60 || $hr > 130)  $f[] = ['hr', 'priority',  'HR ' . hz_num($hr) . '/min, ' . ($hr < 60 ? 'slow' : 'fast')];
        } elseif ($hr < 70 || $hr > 140) {
            $f[] = ['hr', 'priority', 'HR ' . hz_num($hr) . '/min, ' . ($hr < 70 ? 'slow' : 'fast')];
        }
    }

    if ($rr !== null && ($rr < 10 || $rr > 30)) {
        $f[] = ['resp', 'priority', 'RR ' . hz_num($rr) . '/min, ' . ($rr < 10 ? 'slow' : 'fast')];
    }

    if ($adult) {
        $bp = ($sbp !== null ? hz_num($sbp) : '–') . '/' . ($dbp !== null ? hz_num($dbp) : '–');
        if ($sbp !== null && $sbp < 90) {
            $f[] = ['bp', 'emergency', 'BP ' . $bp . ', low'];
        } elseif (($sbp !== null && $sbp >= 180) || ($dbp !== null && $dbp >= 110)) {
            $f[] = ['bp', 'priority', 'BP ' . $bp . ', check danger signs'];
        }
    }

    return $f;
}

/**
 * The one entry point the APIs call: picks IMCI or IITT by age.
 *   $v        vitals, keys as in hz_flags() and hz_flags_iitt()
 *   $dob      patients.age as stored
 *   $date     the visit date (age is taken on that day)
 *   $service  only used when the age is unknown: the PCIME queue keeps its
 *             IMCI behaviour, every other queue gets the age-free IITT lines
 * Returns [flags, rules] where rules is 'imci' | 'iitt-child' | 'iitt-adult'
 * | 'unknown-age', so the page can say which limits were used.
 */
/**
 * Antenatal (CPN): the general IITT limits, with the blood-pressure rule
 * replaced by the ANC one confirmed by Festus on 13 Sep 2026 -- a reading of
 * 140/90 or more (systolic >= 140 OR diastolic >= 90) is abnormal in pregnancy.
 * Low BP (< 90 systolic) stays an emergency as in IITT. Graded whatever the age.
 * Mirrored in js/care-modal.js HZ_ANC; change both together.
 */
const HZ_ANC_SBP_HIGH   = 140;
const HZ_ANC_DBP_HIGH   = 90;
/* severe hypertension in pregnancy (ISSHP 2021; Rwanda Obs/Gyn protocol "severe
   pre-eclampsia BP >= 160/110"): repeat within 15 min, treat within 60 min.
   Confirmed by Festus, 13 Sep 2026. */
const HZ_ANC_SBP_SEVERE = 160;
const HZ_ANC_DBP_SEVERE = 110;

function hz_flags_anc($v, $years)
{
    $f = [];
    foreach (hz_flags_iitt($v, $years) as $fl) {
        if ($fl[0] !== 'bp') $f[] = $fl;
    }
    $get = function ($k) use ($v) {
        return isset($v[$k]) && $v[$k] !== null ? (float) $v[$k] : null;
    };
    $sbp = $get('sbp');
    $dbp = $get('dbp');
    if ($sbp === null && $dbp === null) return $f;
    $bp = ($sbp !== null ? hz_num($sbp) : '–') . '/' . ($dbp !== null ? hz_num($dbp) : '–');
    if ($sbp !== null && $sbp < 90) {
        $f[] = ['bp', 'emergency', 'BP ' . $bp . ', low'];
    } elseif (($sbp !== null && $sbp >= HZ_ANC_SBP_SEVERE) || ($dbp !== null && $dbp >= HZ_ANC_DBP_SEVERE)) {
        $f[] = ['bp', 'emergency', 'BP ' . $bp . ', severe (≥ 160/110): repeat in 15 min, treat within 60 min'];
    } elseif (($sbp !== null && $sbp >= HZ_ANC_SBP_HIGH) || ($dbp !== null && $dbp >= HZ_ANC_DBP_HIGH)) {
        $f[] = ['bp', 'priority', 'BP ' . $bp . ', raised (≥ 140/90)'];
    }
    return $f;
}

/**
 * Maternity (service 5): the general IITT limits with blood pressure removed --
 * see the note on HZ_MATERNITY_SERVICES for why BP is left ungraded. Temperature,
 * SpO2, heart rate, breathing rate and pain are graded as for any adult.
 * When Festus confirms the maternity BP / obstetric danger-sign thresholds this
 * becomes the place to add them (mirror in js/care-modal.js, like HZ_ANC).
 */
function hz_flags_maternity($v, $years)
{
    $f = [];
    foreach (hz_flags_iitt($v, $years) as $fl) {
        if ($fl[0] !== 'bp') $f[] = $fl;
    }
    return $f;
}

function hz_triage_flags($v, $dob, $date, $service)
{
    $days  = hz_age_days($dob, $date);
    $years = hz_age_years($dob, $date);

    if (hz_is_anc_service($service)) return [hz_flags_anc($v, $years), 'anc'];
    if (hz_is_maternity_service($service)) return [hz_flags_maternity($v, $years), 'maternity'];

    if ($days === null) {
        if ((int) $service === 7) return [hz_flags($v, null), 'imci'];
        return [hz_flags_iitt($v, null), 'unknown-age'];
    }
    if ($years < HZ_IITT_CHILD_MIN_YEARS) {
        return [hz_flags($v, (int) floor($days / 30.4375)), 'imci'];
    }
    return [hz_flags_iitt($v, $years), $years >= HZ_IITT_ADULT_MIN_YEARS ? 'iitt-adult' : 'iitt-child'];
}

/**
 * The age chip a queue shows. PCIME: the host's IMCI form band (White / Red /
 * Yellow, or Adult for anyone 5 and over). Adult queues: which triage limits
 * apply -- Adult (12 and over), Child (5-11) -- or Under5 for a child who
 * belongs in PCIME. Unknown when the date of birth cannot be read.
 * One definition, used by api/worklist.php and api/patient_search.php.
 */
/* 10 Dec 2026: PCIME (service 7) takes children up to 5 years (whole years <= 5); older patients belong in OPD.
   Used by the worklist (chips, the Open care check) and by pcmi/pcmi.php (server side). */
if (!defined('HZ_PCIME_SERVICE_ID')) define('HZ_PCIME_SERVICE_ID', 7);
if (!defined('HZ_PCIME_MAX_YEARS')) define('HZ_PCIME_MAX_YEARS', 5);
if (!defined('HZ_OPD_SERVICE_ID')) define('HZ_OPD_SERVICE_ID', 1);
/** True when the patient is too old for PCIME (more than 5 whole years). Unknown date of birth: false (not refused). */
function hz_pcime_too_old($dob, $date): bool
{
    $y = hz_age_years($dob, $date);
    return $y !== null && $y > HZ_PCIME_MAX_YEARS;
}

function hz_queue_group($dob, $date, $service)
{
    $g = hz_group_for_dob($dob, $date);
    if ($g === 'Unknown') return $g;
    /* 10 Dec 2026: on the PCIME queue a 5-year-old is still a PCIME child (White); "Over 5" means more than 5 years */
    if ((int) $service === HZ_PCIME_SERVICE_ID && $g === 'Adult' && !hz_pcime_too_old($dob, $date)) return 'White';
    if (hz_is_anc_service($service) || hz_is_maternity_service($service)) {
        /* ANC age-risk bands, on today's age -- adolescent (<18) and advanced
           maternal age (>35) are obstetric risk on the maternity queue too */
        $y = hz_age_years($dob, $date);
        if ($y < HZ_ANC_AGE_MIN_YEARS) return 'Under18';
        if ($y > HZ_ANC_AGE_MAX_YEARS) return 'Over35';
        return 'Age18to35';
    }
    if (!hz_is_adult_service($service)) return $g;
    if ($g !== 'Adult') return 'Under5';
    return hz_age_years($dob, $date) >= HZ_IITT_ADULT_MIN_YEARS ? 'Adult' : 'Child';
}

/* ---------------------------------------------------------------------------
 * The same date-of-birth reading as hz_parse_dob(), for use inside SQL.
 *
 * Returns a CASE expression yielding a DATE or NULL for the given column.
 * Accepts padded and unpadded Y-m-d and d-m-Y, like hz_parse_dob(). The
 * host's own HmisModel::dobExpr() only accepts padded dates, so 0.6 % of
 * patients (37 of 6,430 at Gisenyi) fall out of every host HMIS count; an
 * age computed here keeps them. Years before 1900 and the zero date give
 * NULL, and a birth date after the visit is left to the caller.
 * ------------------------------------------------------------------------- */
function hz_dob_sql($col)
{
    return "(CASE
        WHEN NULLIF(TRIM($col), '') IS NULL THEN NULL
        WHEN TRIM($col) REGEXP '^(19|20)[0-9]{2}-[0-9]{1,2}-[0-9]{1,2}$' THEN STR_TO_DATE(TRIM($col), '%Y-%m-%d')
        WHEN TRIM($col) REGEXP '^[0-9]{1,2}-[0-9]{1,2}-(19|20)[0-9]{2}$' THEN STR_TO_DATE(TRIM($col), '%d-%m-%Y')
        ELSE NULL
    END)";
}

/* ---------------------------------------------------------------------------
 * The eleven age columns of the national OPD register ("Registre des
 * Consultations Externes"), as printed on the paper form and in the host's
 * opd_report.php. Age is taken at the visit date, not today: the host's
 * OpdReportModel::buildAgeGroups() uses today's date, which moves a patient
 * across a band when a past month is printed later.
 * Returns [key, label] or null when the birth date cannot be read.
 * ------------------------------------------------------------------------- */
const HZ_REGISTER_BANDS = [
    ['0_11m',  '0-11 mois'],
    ['1_4',   '1-4 ans'],
    ['5_9',   '5-9 ans'],
    ['10_14', '10-14 ans'],
    ['15_19',  '15-19 ans'],
    ['20_24', '20-24 ans'],
    ['25_29', '25-29 ans'],
    ['30_34', '30-34 ans'],
    ['35_49',  '35-49 ans'],
    ['50_70', '50-70 ans'],
    ['70p',   '70+ ans'],
];
function hz_register_band($dob, $date)
{
    $years = hz_age_years($dob, $date);
    if ($years === null) return null;
    if ($years < 1)  return HZ_REGISTER_BANDS[0];
    if ($years < 5)  return HZ_REGISTER_BANDS[1];
    if ($years < 10) return HZ_REGISTER_BANDS[2];
    if ($years < 15) return HZ_REGISTER_BANDS[3];
    if ($years < 20) return HZ_REGISTER_BANDS[4];
    if ($years < 25) return HZ_REGISTER_BANDS[5];
    if ($years < 30) return HZ_REGISTER_BANDS[6];
    if ($years < 35) return HZ_REGISTER_BANDS[7];
    if ($years < 50) return HZ_REGISTER_BANDS[8];
    if ($years <= 70) return HZ_REGISTER_BANDS[9];   // the form prints "50-70" and "70+"; 70 goes in the first, as in the host
    return HZ_REGISTER_BANDS[10];
}

/* ---------------------------------------------------------------------------
 * A host datetime column that may hold MySQL's zero value.
 *
 * clientts.time, token_start and token_end are written by several host pages
 * and some rows carry '0000-00-00 00:00:00'. That string is truthy in PHP, so
 * a plain `$row['time'] ?: null` would render it as a real 00:00 arrival.
 * Everything reading those columns goes through here instead.
 * ------------------------------------------------------------------------- */
function hz_real_datetime($value)
{
    $s = (string) $value;
    return ($s !== '' && $s > '1970-01-01') ? $s : null;
}