<?php
/** GET ?patient_id&date  ·  POST {patient_id, date, item_no, score} or {difficulty} */
require_once __DIR__ . '/_api.php';
mh_api(fn($c, $q) => $c->phqGet($q), fn($c, $in, $a) => $c->phqSave($in));
