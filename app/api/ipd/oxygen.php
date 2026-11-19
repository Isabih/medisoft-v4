<?php
require_once __DIR__ . '/_api.php';
ipd_api(
    fn(IpdController $c, array $q) => $c->oxygen((int) ($q['admission_id'] ?? 0), (int) ($q['patient_id'] ?? 0)),
    function (IpdController $c, array $in, string $action) {
        if ($action === 'bill') return $c->billOxygen($in);
        return $c->saveOxygen($in);
    }
);
