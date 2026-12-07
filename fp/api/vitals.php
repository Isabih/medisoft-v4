<?php
/* =============================================================================
   /api/vitals.php - the consultation's vital signs, read and write.

   GET  ?patient_id=..[&date=YYYY-MM-DD]
        The latest value per vital recorded for the patient on the given day
        (default today) in Medisoft's `vital_sign` table. This is what prefills
        the "Vitals & Trends" stage from triage.

   POST {patientId, date?, weight, height, bmi, bpSys, bpDia, temp, rr, pulse,
         spo2, muac, pain}
        Writes those vitals to `vital_sign` under the PF service, exactly the way
        Medisoft's own app/api/save_vitals.php does (same columns, same vital_id
        map), so the reading shows up in the patient's Medisoft file, in the
        triage history and in this module's trend charts alike.

        The write is a REPLACE scoped to (patient, date, PF service): re-saving
        the tab edits today's PF reading instead of stacking a duplicate row.
        Rows another service wrote that day - triage, ANC, NCD - are never
        touched, so the PF nurse can never overwrite the triage nurse's numbers.

   vital_id map (from app/api/save_vitals.php, the single source of truth):
     3 weight kg, 2 height cm, 1 BMI, 11 systolic, 12 diastolic,
     29 temperature, 5 respiration, 30 heart rate, 20 SpO2, 27 MUAC, 28 pain
   ============================================================================= */
require __DIR__ . '/config.php';

/** field key => [vital_id, min, max, label] - ranges mirror save_vitals.php. */
const FP_VITAL_MAP = [
    'weight' => [3,   1,   250, 'Weight (kg)'],
    'height' => [2,   30,  250, 'Height (cm)'],
    'bmi'    => [1,   5,   150, 'BMI'],
    'bpSys'  => [11,  50,  250, 'Systolic BP'],
    'bpDia'  => [12,  30,  150, 'Diastolic BP'],
    'temp'   => [29,  30,  45,  'Temperature (C)'],
    'rr'     => [5,   5,   80,  'Respiratory rate'],
    'pulse'  => [30,  20,  250, 'Pulse'],
    'spo2'   => [20,  50,  100, 'SpO2 (%)'],
    'muac'   => [27,  5,   60,  'MUAC (cm)'],
    'pain'   => [28,  0,   10,  'Pain score'],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ------------------------------------------------------------------ GET --- */
if ($method === 'GET') {
    $patientId = (int)($_GET['patient_id'] ?? 0);
    if ($patientId <= 0) json_error('patient_id required');
    $date = date_param('date', date('Y-m-d'));

    $st = db()->prepare(
        "SELECT vital_id, value
         FROM vital_sign
         WHERE patient_id = ? AND date = ?
         ORDER BY created_at ASC");           /* later rows overwrite earlier ones */
    $st->execute([$patientId, $date]);

    $byId = [];
    foreach ($st as $r) { $byId[(int)$r['vital_id']] = (float)$r['value']; }

    json_ok([
        'patientId'  => $patientId,
        'date'       => $date,
        'hasVitals'  => !empty($byId),
        'weight'     => $byId[3]  ?? null,
        'height'     => $byId[2]  ?? null,
        'bmi'        => $byId[1]  ?? null,
        'bpSys'      => $byId[11] ?? null,
        'bpDia'      => $byId[12] ?? null,
        'temp'       => $byId[29] ?? null,
        'rr'         => $byId[5]  ?? null,
        'pulse'      => $byId[30] ?? null,
        'spo2'       => $byId[20] ?? null,
        'muac'       => $byId[27] ?? null,
        'pain'       => $byId[28] ?? null,
    ]);
}

/* ----------------------------------------------------------------- POST --- */
if ($method !== 'POST') json_error('Method not allowed', 405);

$body      = request_body();
$patientId = (int)($body['patientId'] ?? $body['patient_id'] ?? 0);
if ($patientId <= 0) json_error('patientId required');

$date = trim((string)($body['date'] ?? ''));
if ($date === '') $date = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_error('Bad date format, expected YYYY-MM-DD');

/* Collect the supplied values, validating each against its physiologic range.
   A blank field is "not measured", not zero - it is skipped, not stored as 0. */
$values = [];
$errors = [];
foreach (FP_VITAL_MAP as $key => [$vitalId, $min, $max, $label]) {
    if (!array_key_exists($key, $body)) continue;
    $raw = $body[$key];
    if ($raw === null || $raw === '' || $raw === false) continue;
    if (!is_numeric($raw)) { $errors[] = "$label must be a number."; continue; }
    $n = (float)$raw;
    if ($n < $min || $n > $max) { $errors[] = "$label must be between $min and $max."; continue; }
    $values[$vitalId] = $n;
}

/* BMI is derived, never trusted from the client: recompute whenever both
   weight and height are present, so the stored BMI can never disagree with
   the stored weight and height. */
$wId = FP_VITAL_MAP['weight'][0];
$hId = FP_VITAL_MAP['height'][0];
if (isset($values[$wId], $values[$hId]) && $values[$hId] > 0) {
    $m = $values[$hId] / 100;
    $values[FP_VITAL_MAP['bmi'][0]] = round($values[$wId] / ($m * $m), 2);
}

if ($errors) json_error(implode(' ', $errors), 422);
if (!$values) json_error('No vital signs supplied', 422);

$userId = current_provider_id();
$pdo    = db();

try {
    $pdo->beginTransaction();

    /* Replace this consultation's own PF-service readings for the day. Scoped to
       FP_SERVICE_ID so another service's rows for the same date survive. */
    $ids  = implode(',', array_map('intval', array_keys($values)));
    $del  = $pdo->prepare(
        "DELETE FROM vital_sign
         WHERE patient_id = ? AND date = ? AND service = ? AND vital_id IN ($ids)");
    $del->execute([$patientId, $date, FP_SERVICE_ID]);
    $replaced = $del->rowCount();

    $ins = $pdo->prepare(
        "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id)
         VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($values as $vitalId => $value) {
        $ins->execute([$patientId, $vitalId, $value, $date, FP_SERVICE_ID, $userId]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_error('Could not save vitals: ' . $e->getMessage(), 500);
}

json_ok([
    'patientId' => $patientId,
    'date'      => $date,
    'saved'     => count($values),
    'replaced'  => $replaced,
    'vitalIds'  => array_values(array_map('intval', array_keys($values))),
    'bmi'       => $values[FP_VITAL_MAP['bmi'][0]] ?? null,
    'savedBy'   => current_provider_name(),
]);
