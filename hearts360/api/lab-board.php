<?php
/**
 * GET api/lab-board.php?date=YYYY-MM-DD   (2026-09-28)
 * The list behind the worklist card "Got lab results": every patient with a lab
 * order placed on that date, each test with its result when it is back.
 * Results are pulled from Medisoft first (ncd_sync_lab_results), exactly as the
 * Lab Tests tab does, so the list and the tab always agree.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php';

safe_endpoint(function (): void {
    require_method(['GET']);
    $date = (string) query_param('date', clinical_date());
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { json_error('date must be YYYY-MM-DD', 422); }
    $pdo = db();

    $pids = array_map('intval', array_column(run_select(
        "SELECT DISTINCT lo.patient_id FROM ncd_lab_orders lo
          WHERE lo.voided_at IS NULL AND lo.status <> 'cancelled' AND DATE(lo.ordered_at) = :d", ['d' => $date]), 'patient_id'));
    foreach ($pids as $pid) {
        try { ncd_sync_lab_results($pdo, $pid); } catch (Throwable $e) { error_log('[lab-board] sync ' . $pid . ': ' . $e->getMessage()); }
    }
    if (!$pids) { json_response(['ok' => true, 'date' => $date, 'data' => []]); }

    $in = implode(',', $pids);
    $rows = run_select(
        "SELECT pt.id AS patient_id, pt.patient_code, pt.medisoft_patient_id, pt.full_name,
                lo.id AS lab_order_id, lo.ordered_at, lo.status AS order_status,
                lot.id AS order_test_id, COALESCE(lt.name, 'Lab test') AS test_name,
                lr.result_value, COALESCE(lr.result_unit, lt.unit) AS result_unit, lr.result_flag, lr.resulted_at
           FROM ncd_lab_orders lo
           JOIN ncd_patients pt ON pt.id = lo.patient_id
      LEFT JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id
      LEFT JOIN ncd_lab_test_catalog lt ON lt.id = lot.test_id
      LEFT JOIN (SELECT r1.* FROM ncd_lab_results r1
                   JOIN (SELECT lab_order_test_id, MAX(id) AS max_id FROM ncd_lab_results GROUP BY lab_order_test_id) m ON m.max_id = r1.id
                ) lr ON lr.lab_order_test_id = lot.id
          WHERE lo.patient_id IN ($in) AND lo.voided_at IS NULL AND lo.status <> 'cancelled' AND DATE(lo.ordered_at) = :d
          ORDER BY pt.full_name, lo.ordered_at, lot.id", ['d' => $date]);

    $out = [];
    foreach ($rows as $r) {
        $k = (int) $r['patient_id'];
        if (!isset($out[$k])) {
            $out[$k] = ['patient_id' => $k, 'patient_code' => $r['patient_code'], 'medisoft_patient_id' => $r['medisoft_patient_id'],
                        'name' => $r['full_name'], 'tests' => [], 'results' => 0];
        }
        if ($r['order_test_id'] === null) { continue; }
        $has = $r['result_value'] !== null && $r['result_value'] !== '';
        if ($has) { $out[$k]['results']++; }
        $out[$k]['tests'][] = [
            'test' => $r['test_name'], 'ordered_at' => $r['ordered_at'],
            'result' => $has ? (string) $r['result_value'] : null, 'unit' => $r['result_unit'],
            'flag' => $r['result_flag'], 'resulted_at' => $r['resulted_at'],
        ];
    }
    // patients with results first, then those still waiting
    $list = array_values($out);
    usort($list, static fn($a, $b) => [$a['results'] > 0 ? 0 : 1, (string) $a['name']] <=> [$b['results'] > 0 ? 0 : 1, (string) $b['name']]);
    json_response(['ok' => true, 'date' => $date, 'data' => $list]);
}, 'lab-board');
