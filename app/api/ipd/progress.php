<?php
require_once __DIR__ . '/_api.php';
ipd_api(
    fn(IpdController $c, array $q) => $c->progress((int) ($q['admission_id'] ?? 0), (int) ($q['patient_id'] ?? 0)),
    null
);
