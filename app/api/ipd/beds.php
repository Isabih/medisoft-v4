<?php
require_once __DIR__ . '/_api.php';
ipd_api(
    fn(IpdController $c) => $c->rooms(),
    function (IpdController $c, array $in, string $action) {
        if ($action === 'bed') return $c->saveBed($in);
        return $c->saveRoom($in);
    }
);
