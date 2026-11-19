<?php
/**
 * GET  ?patient_id&date  → {procedures, acts, history, can_write}
 * POST ?action=create    {patient_id, date, order_id | procedure_name}
 *      ?action=save      {patient_id, id, field, value}
 *      ?action=checklist {patient_id, id, item_code, response}
 *      ?action=complete  {patient_id, id}          409 {missing: [...]} when not complete-able
 *      ?action=reopen    {patient_id, id, reason}
 *      ?action=delete    {patient_id, id}          draft only, soft
 */
require_once __DIR__ . '/_api.php';
sg_api(fn($c, $q) => $c->visit($q), fn($c, $in, $a) => $c->write($in, $a));
