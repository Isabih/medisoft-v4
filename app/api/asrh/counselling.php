<?php
/**
 * ASRH individual counselling register.
 *   GET  ?month=YYYY-MM | ?from=&to=     → records in the range
 *   POST ?action=save   {id?, counsel_date, patient_id?, names, age, sex, school_status, sector, cell, village, reason, action_taken}
 *   POST ?action=delete {id}             → soft delete
 */
require_once __DIR__ . '/_api.php';
asrh_api(
    fn(AsrhModel $m, array $q) => $m->counsList(...AsrhModel::range($q)),
    fn(AsrhModel $m, array $in, string $a) => $a === 'delete' ? $m->softDelete('counselling', (int) ($in['id'] ?? 0)) : $m->counsSave($in)
);
