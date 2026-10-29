<?php
/** GET ?month=YYYY-MM | ?from=&to= → totals of both registers for the range (the report tab). */
require_once __DIR__ . '/_api.php';
asrh_api(fn(AsrhModel $m, array $q) => $m->summary(...AsrhModel::range($q)), null);
