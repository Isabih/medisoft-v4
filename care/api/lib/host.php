<?php
/**
 * care/api/lib/host.php — the host's conventions in one place (7 Oct 2026, code quality pass phase 1).
 *
 * Numbers that mean something in Medisoft's own tables and must never be typed twice:
 *   - service ids (clientts.service_id, services.id)
 *   - vital_sign.vital_id as the triage form and the care modal WRITE them. Note: the `vital` lookup table
 *     labels 5 "Heart Rate" and 30 "Respiration Rate", the forms write them the other way round
 *     (vitals/triage-consult.php data-vital-id). All of care/ follows the forms, as the worklist always did.
 *   - lab_results.pos_neg_result codes, documented by the host's own anc/sections/followup.php ($computeVal).
 *   - the SQL expression that reads the free-text patients.age column as a date.
 *
 * Called by: care/api/*.php. Reads/writes: nothing.
 */
declare(strict_types=1);

/* ---- services (services.id) ---- */
const HZ_SVC_OPD_ADULTS = 1;
const HZ_SVC_CPN        = 2;    // antenatal care (ANC)
const HZ_SVC_MATERNITY  = 5;
const HZ_SVC_PCIME      = 7;    // children (IMCI)

/* ---- vital_sign.vital_id, as written by the triage form / care modal ---- */
const HZ_VITAL = [
    'bmi' => 1, 'height' => 2, 'weight' => 3, 'resp' => 5, 'systolic' => 11, 'diastolic' => 12,
    'spo2' => 20, 'muac' => 27, 'pain' => 28, 'temp' => 29, 'hr' => 30,
];

/* ---- lab_results.pos_neg_result codes (host anc/sections/followup.php, $computeVal) ---- */
const HZ_LAB_POSITIVE   = '1';
const HZ_LAB_IN_COMMENT = '2';   // the measured value / text is in lab_results.comment
const HZ_LAB_NEGATIVE   = '3';
const HZ_LAB_NOT_DONE   = '4';

/* ---- clientts.token_end holds this when the encounter was never closed ---- */
const HZ_NEVER = '0000-00-00 00:00:00';

/**
 * SQL that reads the host's free-text date-of-birth column as a DATE (NULL when it is not one).
 * Accepts 'YYYY-M-D' and 'D-M-YYYY'. hz_clinical.php's hz_dob_sql() is the same with the year
 * limited to 19xx/20xx; the reports used this looser form, kept here so their output does not move.
 */
function hz_dob_expr(string $col): string
{
    return "(CASE
        WHEN NULLIF(TRIM($col), '') IS NULL THEN NULL
        WHEN TRIM($col) REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$' THEN STR_TO_DATE(TRIM($col), '%Y-%m-%d')
        WHEN TRIM($col) REGEXP '^[0-9]{1,2}-[0-9]{1,2}-[0-9]{4}$' THEN STR_TO_DATE(TRIM($col), '%d-%m-%Y')
        ELSE NULL
    END)";
}
