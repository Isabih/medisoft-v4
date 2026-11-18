<?php
// app/api/zakhealth/display_vital_sign_online.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineController.php';

/**
 * ms_patient_id is REQUIRED and is the single source of truth
 */
$response = (new VitalSignOnlineController())->fetchByPatient([
    'ms_patient_id' => $_GET['ms_patient_id'] ?? null
]);

echo json_encode($response);
