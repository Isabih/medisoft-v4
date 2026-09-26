<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/ncd_orders_bridge.php'; // shared eGFR derivation (ncd_egfr_upsert)

/**
 * v2: results attach to lab_order_tests. Accepts lab_order_id (+ optional test_id)
 * and resolves the order test. Closes the lab loop.
 *   GET  api/lab-results.php?lab_order_id=ID
 *   POST { lab_order_id, test_id?, result_value, result_unit?, result_flag? }
 *
 * Side effect: entering a serum-creatinine result auto-derives eGFR
 * (CKD-EPI Creatinine 2021, race-free) and stores it as a derived result.
 */

/* egfr_ckdepi_2021 / egfr_flag / is_serum_creatinine now live in
   includes/ncd_orders_bridge.php (shared with the Medisoft result sync, which
   must derive eGFR too). The derivation itself is ncd_egfr_upsert() there. */

/**
 * Auto-flag a numeric result against a test's reference + critical ranges.
 * Returns 'critical' | 'low' | 'high' | 'normal', or null when the test has no
 * range defined (so the caller can fall back to the manual/unknown flag).
 */
function range_flag(float $v, $refLow, $refHigh, $critLow, $critHigh): ?string
{
    $rl = is_numeric($refLow)  ? (float) $refLow  : null;
    $rh = is_numeric($refHigh) ? (float) $refHigh : null;
    $cl = is_numeric($critLow) ? (float) $critLow : null;
    $ch = is_numeric($critHigh)? (float) $critHigh: null;
    if ($rl === null && $rh === null && $cl === null && $ch === null) { return null; }
    if ($cl !== null && $v < $cl) { return 'critical'; }
    if ($ch !== null && $v > $ch) { return 'critical'; }
    if ($rl !== null && $v < $rl) { return 'low'; }
    if ($rh !== null && $v > $rh) { return 'high'; }
    return 'normal';
}

safe_endpoint(function (): void {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $orderId = require_query_param('lab_order_id');
        $rows = run_select('SELECT lr.* FROM ncd_lab_results lr JOIN ncd_lab_order_tests lot ON lot.id = lr.lab_order_test_id
            WHERE lot.lab_order_id = :id', ['id' => $orderId]);
        json_response(['ok' => true, 'data' => $rows]);
    }

    if ($method === 'POST') {
        $body = request_json();
        require_payload_fields($body, ['lab_order_id', 'result_value']);
        validate_enum($body, 'result_flag', ['normal', 'high', 'low', 'critical', 'abnormal', 'unknown']);

        $result = with_transaction(function (PDO $pdo) use ($body) {
            // Resolve the order-test row (+ patient / test / catalog unit, code, name).
            // A cancelled row is ordered last so a result never attaches to a test
            // that was removed from the order while an active one exists.
            $sel = $pdo->prepare('SELECT lot.id, lot.test_id, lo.patient_id, t.unit AS catalog_unit, t.code, t.name,
                    t.ref_low, t.ref_high, t.crit_low, t.crit_high
                FROM ncd_lab_order_tests lot
                JOIN ncd_lab_orders lo ON lo.id = lot.lab_order_id
                LEFT JOIN ncd_lab_test_catalog t ON t.id = lot.test_id
                WHERE lot.lab_order_id = :o' . (!empty($body['test_id']) ? ' AND lot.test_id = :t' : '') . ' ORDER BY (lot.status = \'cancelled\'), lot.id DESC LIMIT 1');
            $sel->execute(!empty($body['test_id']) ? ['o' => $body['lab_order_id'], 't' => $body['test_id']] : ['o' => $body['lab_order_id']]);
            $ot = $sel->fetch();
            if (!$ot) { json_error('Lab order/test not found', 404); }

            $numeric = is_numeric($body['result_value']) ? $body['result_value'] : null;
            // patient_id/test_id are maintained denormalization (trend index); result_unit is a
            // point-in-time snapshot (explicit unit if given, else the catalog unit at result time).
            $unit = (isset($body['result_unit']) && $body['result_unit'] !== '') ? $body['result_unit'] : ($ot['catalog_unit'] ?? null);

            // Flag: a manual selection (validated enum) always wins. When the clinician leaves
            // it on "Auto" (flag omitted/empty/unknown), derive it from the test's reference +
            // critical ranges — but only when the result is numeric AND its unit matches the
            // catalog unit (otherwise a mmol/L value vs a mg/dL range would mis-flag, so skip).
            $flag = $body['result_flag'] ?? null;
            if (($flag === null || $flag === '' || $flag === 'unknown') && $numeric !== null) {
                $cu = $ot['catalog_unit'] ?? null;
                $unitMatches = ($unit === null || $unit === '' || $cu === null || $cu === ''
                    || strcasecmp(trim((string) $unit), trim((string) $cu)) === 0);
                if ($unitMatches) {
                    // Effective ranges: catalog defaults, overridden by a sex-specific row
                    // (lab_reference_range) when the patient's sex is Male/Female.
                    $rl = $ot['ref_low'] ?? null; $rh = $ot['ref_high'] ?? null;
                    $cl = $ot['crit_low'] ?? null; $ch = $ot['crit_high'] ?? null;
                    try {
                        $psex = $pdo->query('SELECT sex FROM ncd_patients WHERE id = ' . (int) $ot['patient_id'])->fetchColumn();
                        if (in_array($psex, ['Male', 'Female'], true)) {
                            $sr = $pdo->prepare('SELECT ref_low, ref_high, crit_low, crit_high FROM ncd_lab_reference_range WHERE test_id = :t AND sex = :s LIMIT 1');
                            $sr->execute(['t' => $ot['test_id'], 's' => $psex]);
                            if ($srow = $sr->fetch()) { $rl = $srow['ref_low']; $rh = $srow['ref_high']; $cl = $srow['crit_low']; $ch = $srow['crit_high']; }
                        }
                    } catch (Throwable $e) { /* table absent / lookup failed → keep catalog ranges */ }
                    $auto = range_flag((float) $numeric, $rl, $rh, $cl, $ch);
                    if ($auto !== null) { $flag = $auto; }
                }
            }
            if ($flag === null || $flag === '') { $flag = 'unknown'; }

            $pdo->prepare('INSERT INTO ncd_lab_results (lab_order_test_id, patient_id, test_id, result_value, result_numeric, result_unit, result_flag, resulted_by, resulted_at, created_at)
                VALUES (:ot,:p,:t,:val,:num,:unit,:flag,:by,NOW(),NOW())
                ON DUPLICATE KEY UPDATE result_value=VALUES(result_value), result_numeric=VALUES(result_numeric),
                  result_unit=VALUES(result_unit), result_flag=VALUES(result_flag), resulted_at=NOW()')
               ->execute(['ot' => $ot['id'], 'p' => $ot['patient_id'], 't' => $ot['test_id'], 'val' => $body['result_value'],
                 'num' => $numeric, 'unit' => $unit, 'flag' => $flag, 'by' => current_user_id()]);

            $pdo->prepare('UPDATE ncd_lab_order_tests SET status="result_ready" WHERE id=:id')->execute(['id' => $ot['id']]);
            $pdo->prepare('UPDATE ncd_lab_orders SET status="result_ready", updated_at=NOW() WHERE id=:id')->execute(['id' => $body['lab_order_id']]);

            // The creatinine result id (for the response + as eGFR's derived_from_id).
            $rid = $pdo->prepare('SELECT id FROM ncd_lab_results WHERE lab_order_test_id = :id');
            $rid->execute(['id' => $ot['id']]);
            $mainResultId = (int) $rid->fetchColumn();

            // --- Auto-derive eGFR from a serum-creatinine result (CKD-EPI 2021) ----
            // Shared with the Medisoft result sync: includes/ncd_orders_bridge.php
            // resolves sex/age (local + Medisoft fallback), converts µmol/L (and
            // unitless values >30, which are µmol/L by magnitude), computes, and
            // upserts the derived "Estimated GFR" result onto this order.
            if (is_serum_creatinine($ot['code'] ?? null, $ot['name'] ?? null) && $numeric !== null && (float) $numeric > 0) {
                try {
                    ncd_egfr_upsert($pdo, (int) $ot['patient_id'], (int) $body['lab_order_id'],
                        $mainResultId ?: null, (float) $numeric, $unit);
                } catch (Throwable $e) { /* derivation is best-effort; the creatinine result stands */ }
            }

            return $mainResultId;
        });

        audit('enter_lab_result', 'lab_order', (int) $body['lab_order_id']);
        json_response(['ok' => true, 'id' => $result], 201);
    }

    require_method(['GET', 'POST']);
}, 'lab-results');
