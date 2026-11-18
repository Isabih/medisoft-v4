<?php
/** POST breast CBE encounter */
require_once __DIR__ . '/_api.php';
cancer_api(null, fn($c, $in, $a) => $c->breastSave($in));
