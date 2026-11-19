<?php
/** POST ?action=save {patient_id, id?, entered_on, referred_from_service, arm, ...} | ?action=discharge {id, discharge_status, discharge_date, discharge_diagnosis, discharge_degree}. */
require_once __DIR__ . '/_api.php';
nut_api(null, fn($c, $in, $a) => $a === 'discharge' ? $c->discharge($in) : $c->enrolmentSave($in));
