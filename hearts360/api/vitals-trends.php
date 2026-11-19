<?php
/**
 * api/vitals-trends.php — BP and blood-sugar series for the care modal's trend charts.
 *
 * REWRITTEN 2026-09-05. The previous version queried tables that do not exist in
 * this Medisoft schema (`blood_pressure`), so it threw *Table
 * 'zaza_445.blood_pressure' doesn't exist* on EVERY request and `safe_endpoint`
 * degraded it to an empty payload — the charts showed "No records" for every
 * patient, silently. See claude/silent-get-failures.md.
 *
 * Real sources, verified live 2026-09-05:
 *   BP     — MEDISOFT `vital_sign` rows, vital_id 11 = Systolic, 12 = Diastolic
 *            (labels confirmed in MEDISOFT `vitael_sign`; the same ids the
 *            push bridge writes, see includes/ncd_orders_bridge.php)
 *          + LOCAL `vitals` (systolic_bp / diastolic_bp). The local table is NOT
 *            redundant: 90 patient-days exist locally that never reached
 *            Medisoft, so a Medisoft-only query drops readings nurses took in
 *            this app.
 *   SUGAR  — MEDISOFT `ncds` EAV rows where vitael_id = the `vitael_sign` row
 *            labelled 'BG' (id 13 here; resolved by label, not hardcoded).
 *            97 readings across 34 patients. NOT `vital_sign` (vital_id 13 has
 *            zero rows) and NOT `view_ncd_vital_signs.blood_sugar` (zero
 *            non-null of 10,727).
 *          + LOCAL `vitals` fbs_mg_dl / rbs_mg_dl.
 *
 * Response contract (unchanged — modals.js renderBpChart / renderBsChart):
 *   bp:    [{ visit_date: 'YYYY-MM-DD', systolic_bp, diastolic_bp }, ...] newest first
 *   sugar: [{ visit_date: 'YYYY-MM-DD', sugar_level }, ...]              newest first
 * The frontend reverses each array to plot oldest → newest.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

/** Medisoft vital_sign ids — same map the push bridge uses. */
const VT_VITAL_SYSTOLIC  = 11;
const VT_VITAL_DIASTOLIC = 12;

/** Windows the care modal's empty states promise the clinician. */
const VT_BP_MONTHS    = 12;
const VT_SUGAR_MONTHS = 6;
const VT_BP_LIMIT     = 60;
const VT_SUGAR_LIMIT  = 30;

/**
 * Physiologically impossible readings are excluded from the CHART only.
 * There is no plausibility filter anywhere else in the pipeline (a 65/65 BP
 * counts as "controlled" on the dashboard, and this data holds a 4200 mg/dL
 * sugar) — dropping those here keeps one bad keystroke from flattening the
 * whole trend line. It changes no count, cohort or clinical rule.
 */
function vt_plausible_bp($sys, $dia): bool
{
    $okS = $sys === null || ($sys >= 40 && $sys <= 300);
    $okD = $dia === null || ($dia >= 20 && $dia <= 200);
    return ($sys !== null || $dia !== null) && $okS && $okD;
}

function vt_plausible_sugar($v): bool
{
    return $v !== null && $v >= 20 && $v <= 1000;
}

function vt_num($v): ?float
{
    if ($v === null || $v === '') { return null; }
    return is_numeric($v) ? (float) $v : null;
}

/** 'YYYY-MM-DD' from a DATE or DATETIME string, without a timezone round trip. */
function vt_date_only($v): ?string
{
    $s = trim((string) $v);
    return $s === '' ? null : substr($s, 0, 10);
}

/**
 * Resolve the ncds EAV attribute id for blood glucose by its label, so a
 * deployment that numbered `vitael_sign` differently still works. Falls back to
 * 13, which is 'BG' in this install.
 */
function vt_bg_vitael_id(PDO $pdo, string $md): ?int
{
    $cols = table_col_set($md, 'vitael_sign');
    if (!isset($cols['id'], $cols['vitael'])) { return null; }
    try {
        $st = $pdo->query("SELECT id FROM `$md`.`vitael_sign`
                           WHERE UPPER(TRIM(vitael)) IN ('BG','GLUCOSE','BLOOD GLUCOSE','BLOOD SUGAR')
                           ORDER BY id LIMIT 1");
        $id = $st->fetchColumn();
        return $id !== false ? (int) $id : 13;
    } catch (Throwable $e) {
        return 13;
    }
}

safe_endpoint(function (): void {
    require_method(['GET']);

    $patientId = (int) query_param('patient_id') ?: resolve_patient_id($_GET);
    if (!$patientId) { json_error('patient_id is required', 422); }

    $pdo = db();
    $md  = MEDISOFT_DB;

    $st = $pdo->prepare('SELECT medisoft_patient_id FROM ncd_patients WHERE id = :id LIMIT 1');
    $st->execute(['id' => $patientId]);
    $raw = $st->fetchColumn();
    $medisoftId = ($raw === false || $raw === null || $raw === '') ? null : (int) $raw;

    $sources = [];

    // ---------------------------------------------------------------- BP ----
    // Keyed by date. Local readings win a same-day collision: they are what the
    // nurse typed into this app, and the Medisoft copy is a push of the same value.
    $bpByDate = [];

    $vsCols = table_col_set($md, 'vital_sign');
    if ($medisoftId && isset($vsCols['patient_id'], $vsCols['vital_id'], $vsCols['value'], $vsCols['date'])) {
        $sql = "SELECT vs.date AS d,
                       MAX(CASE WHEN vs.vital_id = :sys THEN vs.value END) AS systolic_bp,
                       MAX(CASE WHEN vs.vital_id = :dia THEN vs.value END) AS diastolic_bp
                FROM `$md`.`vital_sign` vs
                WHERE vs.patient_id = :pid
                  AND vs.vital_id IN (:sys2, :dia2)
                  AND vs.date >= DATE_SUB(CURDATE(), INTERVAL " . VT_BP_MONTHS . " MONTH)
                GROUP BY vs.date
                ORDER BY vs.date DESC";
        $q = $pdo->prepare($sql);
        $q->execute([
            'pid' => $medisoftId,
            'sys' => VT_VITAL_SYSTOLIC, 'dia' => VT_VITAL_DIASTOLIC,
            'sys2' => VT_VITAL_SYSTOLIC, 'dia2' => VT_VITAL_DIASTOLIC,
        ]);
        $n = 0;
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = vt_date_only($r['d']);
            $sys = vt_num($r['systolic_bp']);
            $dia = vt_num($r['diastolic_bp']);
            if (!$d || !vt_plausible_bp($sys, $dia)) { continue; }
            $bpByDate[$d] = ['visit_date' => $d, 'systolic_bp' => $sys, 'diastolic_bp' => $dia];
            $n++;
        }
        $sources['bp_medisoft'] = $n;
    }

    if (column_exists('ncd_vitals', 'systolic_bp')) {
        $voided = column_exists('ncd_vitals', 'voided_at') ? ' AND v.voided_at IS NULL' : '';
        $sql = "SELECT DATE(v.measured_at) AS d, v.systolic_bp, v.diastolic_bp
                FROM ncd_vitals v
                WHERE v.patient_id = :pid
                  AND v.measured_at >= DATE_SUB(CURDATE(), INTERVAL " . VT_BP_MONTHS . " MONTH)
                  AND (v.systolic_bp IS NOT NULL OR v.diastolic_bp IS NOT NULL)
                  $voided
                ORDER BY v.measured_at ASC";
        $q = $pdo->prepare($sql);
        $q->execute(['pid' => $patientId]);
        $n = 0;
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = vt_date_only($r['d']);
            $sys = vt_num($r['systolic_bp']);
            $dia = vt_num($r['diastolic_bp']);
            if (!$d || !vt_plausible_bp($sys, $dia)) { continue; }
            // ASC order means the last row for a day (the latest reading) wins.
            $bpByDate[$d] = ['visit_date' => $d, 'systolic_bp' => $sys, 'diastolic_bp' => $dia];
            $n++;
        }
        $sources['bp_local'] = $n;
    }

    krsort($bpByDate);
    $bp = array_slice(array_values($bpByDate), 0, VT_BP_LIMIT);

    // ------------------------------------------------------------- SUGAR ----
    $sugarByDate = [];

    $ncdsCols = table_col_set($md, 'ncds');
    $bgId = vt_bg_vitael_id($pdo, $md);
    if ($medisoftId && $bgId && isset($ncdsCols['client_id'], $ncdsCols['vitael_id'], $ncdsCols['value'], $ncdsCols['date'])) {
        $del = isset($ncdsCols['deleted']) ? ' AND n.deleted = 0' : '';
        $sql = "SELECT n.date AS d, n.value AS sugar_level
                FROM `$md`.`ncds` n
                WHERE n.client_id = :pid
                  AND n.vitael_id = :bg
                  AND n.value IS NOT NULL
                  AND n.date >= DATE_SUB(CURDATE(), INTERVAL " . VT_SUGAR_MONTHS . " MONTH)
                  $del
                ORDER BY n.date ASC";
        $q = $pdo->prepare($sql);
        $q->execute(['pid' => $medisoftId, 'bg' => $bgId]);
        $n = 0;
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = vt_date_only($r['d']);
            $v = vt_num($r['sugar_level']);
            if (!$d || !vt_plausible_sugar($v)) { continue; }
            $sugarByDate[$d] = ['visit_date' => $d, 'sugar_level' => $v];
            $n++;
        }
        $sources['sugar_medisoft'] = $n;
    }

    if (column_exists('ncd_vitals', 'fbs_mg_dl') || column_exists('ncd_vitals', 'rbs_mg_dl')) {
        $voided = column_exists('ncd_vitals', 'voided_at') ? ' AND v.voided_at IS NULL' : '';
        $fbs = column_exists('ncd_vitals', 'fbs_mg_dl') ? 'v.fbs_mg_dl' : 'NULL';
        $rbs = column_exists('ncd_vitals', 'rbs_mg_dl') ? 'v.rbs_mg_dl' : 'NULL';
        $sql = "SELECT DATE(v.measured_at) AS d, COALESCE($fbs, $rbs) AS sugar_level
                FROM ncd_vitals v
                WHERE v.patient_id = :pid
                  AND v.measured_at >= DATE_SUB(CURDATE(), INTERVAL " . VT_SUGAR_MONTHS . " MONTH)
                  AND COALESCE($fbs, $rbs) IS NOT NULL
                  $voided
                ORDER BY v.measured_at ASC";
        $q = $pdo->prepare($sql);
        $q->execute(['pid' => $patientId]);
        $n = 0;
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $d = vt_date_only($r['d']);
            $v = vt_num($r['sugar_level']);
            if (!$d || !vt_plausible_sugar($v)) { continue; }
            $sugarByDate[$d] = ['visit_date' => $d, 'sugar_level' => $v];
            $n++;
        }
        $sources['sugar_local'] = $n;
    }

    krsort($sugarByDate);
    $sugar = array_slice(array_values($sugarByDate), 0, VT_SUGAR_LIMIT);

    json_response([
        'bp'    => $bp,
        'sugar' => $sugar,
        'meta'  => [
            'patient_id'   => $patientId,
            'medisoft_id'  => $medisoftId,
            'bp_months'    => VT_BP_MONTHS,
            'sugar_months' => VT_SUGAR_MONTHS,
            'sources'      => $sources,
        ],
    ]);
}, 'vitals-trends');
