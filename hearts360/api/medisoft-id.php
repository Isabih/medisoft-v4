<?php
require __DIR__ . '/../includes/bootstrap.php';

/**
 * GET ?patient_id=<HEARTS360 id> | ?patient_code=<code>   ->   {ok, medisoft_patient_id}
 *
 * The Medisoft client number of a HEARTS360 patient (ncd_patients.medisoft_patient_id; for a patient created from Medisoft
 * whose code is "MS-1215", the number in the code). The e-transfer is the OPD form (transfert/referral_embed.php) and
 * needs that number; the care window asks here when its own patient record has not got it yet (16 Nov 2026).
 * Read only.
 */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(['ok' => false, 'error' => 'GET only'], 405);
}

$id   = query_param('patient_id');
$code = query_param('patient_code');
$row  = null;
if ($id !== null && ctype_digit($id)) {
    $row = run_select('SELECT medisoft_patient_id, patient_code FROM ncd_patients WHERE id = :i LIMIT 1', ['i' => (int) $id])[0] ?? null;
} elseif ($code !== null && $code !== '') {
    $row = run_select('SELECT medisoft_patient_id, patient_code FROM ncd_patients WHERE patient_code = :c LIMIT 1', ['c' => $code])[0] ?? null;
}

$mid = $row && !empty($row['medisoft_patient_id']) ? (int) $row['medisoft_patient_id'] : 0;
if ($mid <= 0 && $row && preg_match('/^MS-(\d+)$/i', (string) ($row['patient_code'] ?? ''), $m)) {
    $mid = (int) $m[1];
}
json_response(['ok' => true, 'medisoft_patient_id' => $mid > 0 ? $mid : null]);
