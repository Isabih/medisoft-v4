<?php
/// app/api/zakhealth/confirm_zakhealth_vital_api.php

header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../../app/controllers/zakhealth/VitalSignOnlineSyncController.php';

$localDb = (new Database())->connect();
$controller = new VitalSignOnlineSyncController($localDb, $localDb);

echo json_encode($controller->confirmVitals());
