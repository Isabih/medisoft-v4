<?php
/** GET ?kind=distribution|register|fbf|growth&from&to → the programme reports. */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->report($q), null);
