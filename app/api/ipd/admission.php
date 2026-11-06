<?php
require_once __DIR__ . '/_api.php';
ipd_api(
    function (IpdController $c, array $q) {
        if (!empty($q['hospitals_id'])) return $c->byHospital((int) $q['hospitals_id']);
        return $c->getAdmission((int) ($q['id'] ?? 0), (int) ($q['patient_id'] ?? 0));
    },
    function (IpdController $c, array $in, string $action) {
        if ($action === 'open') return $c->open($in);
        if ($action === 'assign') return $c->assign($in);
        if ($action === 'discharge') return $c->discharge($in);
        return $c->save($in);
    }
);
