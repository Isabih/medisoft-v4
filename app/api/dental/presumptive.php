<?php
/** POST ?action=add|remove {patient_id, date, diag_id} → the visit's presumptive diagnoses (host diags ids).
 *  The list itself is returned by visit.php (GET). */
require_once __DIR__ . '/_api.php';
dn_api(null, fn($c, $in, $a) => $c->presumptiveSave($in, $a));
