<?php
/** GET ?view=active|due|overdue|defaulters|discharged. Read only. */
require_once __DIR__ . '/_api.php';
mh_api(fn($c, $q) => $c->programme($q), null);
