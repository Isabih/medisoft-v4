<?php
/** GET ?patient_id&date → the WHO eye assessment {item_no: {right, left}} (absent = not assessed).
 *  POST {patient_id, date, items:[{item_no, right?, left?, both?}]} → upserts the items given. */
require_once __DIR__ . '/_api.php';
ey_api(fn($c, $q) => $c->assessmentGet($q), fn($c, $in) => $c->assessmentSave($in));
