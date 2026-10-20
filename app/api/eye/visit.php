<?php
/** GET ?patient_id&date → the eye-care visit (eye_visit) + queue flag.
 *  POST {patient_id, date, field, value} → saves one eye_visit field, returns the stored row. */
require_once __DIR__ . '/_api.php';
ey_api(fn($c, $q) => $c->visitGet($q), fn($c, $in) => $c->visitSave($in));
