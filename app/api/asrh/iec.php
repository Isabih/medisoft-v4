<?php
/**
 * ASRH IEC group register.
 *   GET  ?month=YYYY-MM | ?from=&to=     → sessions in the range
 *   POST ?action=save   {id?, session_date, topic, provider_name, f_10_14 … m_20_24, comments}
 *   POST ?action=delete {id}             → soft delete
 */
require_once __DIR__ . '/_api.php';
asrh_api(
    fn(AsrhModel $m, array $q) => $m->iecList(...AsrhModel::range($q)),
    fn(AsrhModel $m, array $in, string $a) => $a === 'delete' ? $m->softDelete('iec', (int) ($in['id'] ?? 0)) : $m->iecSave($in)
);
