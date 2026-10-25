<?php
/** GET ?patient_id&date  ·  POST {patient_id, date, items:[{item_no, right_code, left_code}]} upserts those items. */
require_once __DIR__ . '/_api.php';
eye_api(fn($c, $q) => $c->assessmentGet($q), fn($c, $in, $a) => $c->assessmentSave($in));
