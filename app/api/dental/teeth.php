<?php
/** GET ?patient_id&date → every dental act line of the visit with its teeth / quadrants / arches and note.
 *  POST {patient_id, date, order_id, items:[{tooth|quadrant|arch, surface?}]} → replaces the set for that act line.
 *  POST ?action=note {patient_id, date, order_id, note} → sets (blank: removes) the act line's note. */
require_once __DIR__ . '/_api.php';
dn_api(fn($c, $q) => $c->teethGet($q),
       fn($c, $in, $a) => $a === 'note' ? $c->noteSave($in) : ($a === 'save' ? $c->teethSave($in) : ['ok' => false, 'error' => 'unknown action', 'http' => 400]));
