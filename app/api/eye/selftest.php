<?php
/** GET. Read-only module check. */
require_once __DIR__ . '/_api.php';
eye_api(fn($c, $q) => $c->selftest(), null);
