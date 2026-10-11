<?php
/**
 * api/ms-vitals.php - status and control for the local vitals snapshot.
 *
 *   GET                      status (read-only)
 *   GET ?action=refresh      incremental refresh now
 *   GET ?action=rebuild      full rebuild from the Medisoft view (~2.5 s)
 *   GET ?action=parity       read-only diff: snapshot vs view for every NCD patient
 *
 * Admin-only once APP_AUTH is enabled (protected_endpoint), like users.php.
 * See includes/ms_vitals.php and claude/performance-plan.md.
 */
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

protected_endpoint(function (): void {
    require_method(['GET']);
    if (!function_exists('ms_vitals_status')) { json_error('ms_vitals module not loaded', 500); }

    $action = (string) (query_param('action', '') ?? '');

    if ($action === 'refresh') {
        json_response(['ok' => true, 'data' => ms_vitals_refresh_incremental(), 'status' => ms_vitals_status()]);
    }
    if ($action === 'rebuild') {
        set_time_limit(120);
        json_response(['ok' => true, 'data' => ms_vitals_rebuild_full(), 'status' => ms_vitals_status()]);
    }
    if ($action === 'parity') {
        set_time_limit(120);
        $pdo = db(); $md = MEDISOFT_DB; $ld = DB_NAME;
        $cols = ms_vitals_columns();
        $measures = array_slice($cols, 2);
        // Compare every (patient, date) row for NCD patients, value by value.
        $cmp = [];
        foreach ($measures as $c) { $cmp[] = "NOT (s.`$c` <=> v.`$c`)"; }
        $diffCond = implode(' OR ', $cmp);
        $t0 = microtime(true);
        $sql = "
          WITH ncd AS (SELECT DISTINCT medisoft_patient_id AS pid FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL),
               v AS (SELECT x.* FROM `$md`.view_ncd_vital_signs x JOIN ncd ON ncd.pid = x.patient_id WHERE x.measured_date IS NOT NULL),
               s AS (SELECT * FROM `$ld`.`" . MS_VITALS_TABLE . "`)
          SELECT
            (SELECT COUNT(*) FROM v) AS view_rows,
            (SELECT COUNT(*) FROM s) AS snapshot_rows,
            (SELECT COUNT(*) FROM v LEFT JOIN s ON s.patient_id = v.patient_id AND s.measured_date = v.measured_date WHERE s.patient_id IS NULL) AS only_in_view,
            (SELECT COUNT(*) FROM s LEFT JOIN v ON v.patient_id = s.patient_id AND v.measured_date = s.measured_date WHERE v.patient_id IS NULL) AS only_in_snapshot,
            (SELECT COUNT(*) FROM s JOIN v ON v.patient_id = s.patient_id AND v.measured_date = s.measured_date WHERE $diffCond) AS value_mismatches";
        $r = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC);
        foreach ($r as $k => $val) { $r[$k] = (int) $val; }
        $r['identical'] = ($r['only_in_view'] === 0 && $r['only_in_snapshot'] === 0 && $r['value_mismatches'] === 0);
        $r['ms'] = (int) round((microtime(true) - $t0) * 1000);
        json_response(['ok' => true, 'data' => $r]);
    }

    json_response(['ok' => true, 'data' => ms_vitals_status()]);
}, 'ms-vitals', ['admin']);
