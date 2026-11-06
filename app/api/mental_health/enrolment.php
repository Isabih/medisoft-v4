<?php
/** GET ?patient_id=  ·  POST action=open|save|discharge */
require_once __DIR__ . '/_api.php';
mh_api(
    fn($c, $q) => $c->enrolmentGet($q),
    fn($c, $in, $a) => $a === 'discharge' ? $c->discharge($in) : ($a === 'open' ? $c->enrolmentOpen($in) : $c->enrolmentSave($in))
);
