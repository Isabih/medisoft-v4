<?php
/** GET ?patient_id&date  ·  POST {patient_id, date, item_code, response, specify} */
require_once __DIR__ . '/_api.php';
mh_api(fn($c, $q) => $c->mseGet($q), fn($c, $in, $a) => $c->mseSave($in));
