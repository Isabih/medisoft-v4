<?php
/** POST oncology HPV lab results; optional lab_order_id links to host orders */
require_once __DIR__ . '/_api.php';
cancer_api(null, fn($c, $in, $a) => $c->hpvSave($in));
