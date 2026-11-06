<?php
/** POST {enrolment_id, month_label, visit_date, ...} → one FBF Women / FBF Children month. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in) => $c->fbfSave($in));
