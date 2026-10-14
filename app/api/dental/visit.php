<?php
/** GET ?patient_id&date → the dental visit (dn_visit) + return-visit flag + presumptive list.
 *  POST {patient_id, date, field, value} → saves one dn_visit field, returns the stored row. */
require_once __DIR__ . '/_api.php';
dn_api(fn($c, $q) => $c->visitGet($q), fn($c, $in) => $c->visitSave($in));
