<?php
/** GET. Labels and codes for the consultation page. */
require_once __DIR__ . '/_api.php';
mh_api(fn($c, $q) => $c->catalogue(), null);
