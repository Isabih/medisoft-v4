<?php
/** GET → the growth-monitoring register. POST {patient_id, mother, father, birth_weight, birth_height, ubudehe, special_condition, gmfcs, ga_weeks} → the child's record. */
require_once __DIR__ . '/_api.php';
nut_api(fn($c) => $c->growthRegister(), fn($c, $in) => $c->growthSave($in));
