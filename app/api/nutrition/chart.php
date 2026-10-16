<?php
/** GET ?patient_id&index=wfa|lhfa|wfh|hcfa|bfa → WHO reference lines + the patient's points (drawn as inline SVG by the page). */
require_once __DIR__ . '/_api.php';
nut_api(fn($c, $q) => $c->chart($q), null);
