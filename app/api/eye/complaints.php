<?php
/** GET ?patient_id&date  ·  POST {patient_id, date, complaints:[{symptom_code, affected_eye}], other_symptoms} replaces the set. */
require_once __DIR__ . '/_api.php';
eye_api(fn($c, $q) => $c->complaintsGet($q), fn($c, $in, $a) => $c->complaintsSave($in));
