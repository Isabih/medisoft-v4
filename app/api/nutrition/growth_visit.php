<?php
/** POST {growth_id, visit_date, measurements, feeding, treatment, observation} → one growth-monitoring visit. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in) => $c->growthVisitSave($in));
