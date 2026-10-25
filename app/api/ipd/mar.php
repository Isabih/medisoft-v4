<?php
require_once __DIR__ . '/_api.php';
ipd_api(
    fn(IpdController $c, array $q) => $c->mar((int) ($q['admission_id'] ?? 0), (int) ($q['patient_id'] ?? 0), (string) ($q['day'] ?? date('Y-m-d'))),
    function (IpdController $c, array $in, string $action) {
        if ($action === 'stop') return $c->stopMar($in);
        return $c->recordDose($in);
    }
);
