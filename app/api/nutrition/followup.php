<?php
/** POST {enrolment_id, visit_date, measurements, test_hiv, screening_tb, oedema, diagnosis, degree, next_rdv, product_item, counselling, notes} → one malnutrition visit. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in) => $c->followupSave($in));
