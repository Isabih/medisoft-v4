<?php
/** GET ?ids=1,2,3 → per-patient chips for the Nutrition queue on care/worklist.php (arm, last degree, next RDV, MUAC / oedema). */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->worklistExtra($q), null);
