<?php
/** GET ?patient_id&date  ·  POST header fields / payload */
require_once __DIR__ . '/_api.php';
cancer_api(fn($c, $q) => $c->visitGet($q), fn($c, $in, $a) => $c->visitSave($in));
