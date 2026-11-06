<?php
/** GET ?id=<patient_id> → name, age, sex and address (as names) to pre-fill the counselling form (read only). */
require_once __DIR__ . '/_api.php';
asrh_api(fn(AsrhModel $m, array $q) => $m->patient((int) ($q['id'] ?? 0), date('Y-m-d')), null);
