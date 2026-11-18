<?php
/** POST {patient_id, date, weight, height, recumbent, muac, head_circ, oedema} → live z-scores + classification; writes nothing. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in) => $c->assess($in));
