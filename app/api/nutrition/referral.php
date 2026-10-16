<?php
/** POST {patient_id, referred_from_service, referral_date, measurements, diagnosis, degree, notes} → a referral to the programme. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in) => $c->referralSave($in));
