<?php
// app/api/zakhealth/get_vital_sign.php

header("Content-Type: application/json");
require_once __DIR__ . '/../../controllers/zakhealth/VitalSignController.php';

$controller = new VitalSignController();
$controller->store();
