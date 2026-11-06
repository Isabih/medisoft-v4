<?php
/** GET ?patient_id&date  ·  POST {patient_id, date, field, value} */
require_once __DIR__ . '/_api.php';
eye_api(fn($c, $q) => $c->visitGet($q), fn($c, $in, $a) => $c->visitSave($in));
