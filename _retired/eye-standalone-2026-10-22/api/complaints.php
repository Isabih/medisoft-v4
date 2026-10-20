<?php
/* =============================================================================
   /api/complaints.php - the presenting eye complaints of a visit
   -----------------------------------------------------------------------------
   POST {patient_id, date, complaints:[{symptom_code, affected_eye}], other_symptoms}
        The full set replaces the stored one, atomically. A row exists only for a ticked symptom
        (leaf codes 1-24 of config/eye-catalogue.json); affected_eye 1 RE, 2 LE, 3 BE, 4 None,
        null = ticked but the eye is not stated yet (flagged, never defaulted).
        "Other symptoms" (24) needs text in other_symptoms.
   Answers the whole record, like visit.php.
   ============================================================================= */
require __DIR__ . '/config.php';
require_once __DIR__ . '/_record.php';
require_method('POST');
eye_require_writer();
require_json_write();
eye_require_tables();

$b = request_body();
[$pid, $date] = eye_key($b);
if (!array_key_exists('complaints', $b)) json_error('complaints is required');
$rec = new EyeRecord(db(), (int)current_provider_id());
eye_run(fn() => $rec->saveComplaints($pid, $date, $b['complaints'], $b['other_symptoms'] ?? null));
