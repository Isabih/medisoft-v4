<?php
// app/api/zakhealth/display_vital_sign_online.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineController.php';

$controller = new VitalSignOnlineController();

$response = $controller->fetchByPatient([
    'patient_id'    => $_GET['patient_id']    ?? null,
    'ms_patient_id' => $_GET['ms_patient_id'] ?? null,
    'fosaid'        => $_GET['fosaid']         ?? null
]);

echo json_encode($response);

