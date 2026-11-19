<?php
/** Surgery selftest, read only, login required. */
require_once __DIR__ . '/_api.php';
sg_api(fn($c, $q) => $c->selftest(), null);
