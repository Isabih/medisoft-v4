<?php
/** GET ?patient_id → the whole nutrition record of one patient (episodes, measurements, visits, months, ledger, referrals, growth). */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->patientRecord($q), null);
