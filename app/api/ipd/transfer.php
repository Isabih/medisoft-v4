<?php
require_once __DIR__ . '/_api.php';
ipd_api(null, fn(IpdController $c, array $in) => $c->transfer($in));
