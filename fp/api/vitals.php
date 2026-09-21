<?php
/* =============================================================================
   GET /api/vitals.php?patient_id=..[&date=YYYY-MM-DD]
   Triage vitals for the consultation prefill: the latest value per vital
   recorded for the patient on the given day (default today) in Medisoft's
   vital_sign table. Read-only.

   vital_id map (from app/api/save_vitals.php):
     3 weight kg, 2 height cm, 1 BMI, 11 systolic, 12 diastolic,
     29 temperature, 5 respiration, 30 heart rate, 20 SpO2, 27 MUAC, 28 pain
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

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
]);
