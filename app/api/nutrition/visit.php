<?php
/** GET ?patient_id&date → what the care modal needs for one visit (open episode, that day's follow-up / month, host vitals, dispensings). */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->visit($q), null);
