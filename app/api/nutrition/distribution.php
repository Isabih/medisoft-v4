<?php
/** GET ?patient_id[&date] → host dispensings of nutrition products. POST {enrolment_id, order_id, funder, criteria_code, tracnet} → one ledger row. */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->dispensings($q), fn($c, $in) => $c->distributionSave($in));
