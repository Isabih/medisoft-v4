<?php
/** GET ?patient_id=  ·  POST action=save|delete */
require_once __DIR__ . '/_api.php';
mh_api(
    fn($c, $q) => $c->relativesGet($q),
    fn($c, $in, $a) => $a === 'delete' ? $c->relativeDelete($in) : $c->relativeSave($in)
);
