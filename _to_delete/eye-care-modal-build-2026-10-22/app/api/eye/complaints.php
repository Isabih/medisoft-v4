<?php
/** GET ?patient_id&date → the ticked presenting eye complaints + other_symptoms.
 *  POST {patient_id, date, complaints:[{symptom_code, affected_eye}], other_symptoms} → replaces the set. */
require_once __DIR__ . '/_api.php';
ey_api(fn($c, $q) => $c->complaintsGet($q), fn($c, $in) => $c->complaintsSave($in));
