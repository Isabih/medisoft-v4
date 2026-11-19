<?php
/** GET. Read-only module check. */
require_once __DIR__ . '/_api.php';
ipd_api(fn(IpdController $c) => $c->selftest(), null);
