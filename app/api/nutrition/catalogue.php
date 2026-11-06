<?php
/** GET → arms, lists, thresholds (care/config/nut-catalogue.json), services, nutrition products, the Nutrition service id. */
require_once __DIR__ . '/_api.php';
nut_api(fn($c) => $c->catalogue(), null);
