<?php
require_once __DIR__ . '/_api.php';
ipd_api(fn(IpdController $c, array $q) => $c->census($q), null);
