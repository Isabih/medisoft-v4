<?php
/** GET ?date=YYYY-MM-DD → patients queued to the ASRH service that day (read only). */
require_once __DIR__ . '/_api.php';
asrh_api(function (AsrhModel $m, array $q) {
    $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($q['date'] ?? '')) ? $q['date'] : date('Y-m-d');
    return $m->arrivals($d);
}, null);
