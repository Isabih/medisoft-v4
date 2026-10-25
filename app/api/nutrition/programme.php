<?php
/** GET → active episodes by arm, due / overdue / defaulters, referred not enrolled, counts. */
require_once __DIR__ . '/_api.php';
nut_api(fn($c) => $c->programme(), null);
