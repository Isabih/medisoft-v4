<?php
// app/api/zakhealth/display_vital_sign_online.php
error_reporting(E_ALL);
ini_set('display_errors', 0);

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once __DIR__ . '/../../controllers/zakhealth/VitalSignOnlineController.php';

$patientId = $_GET['patient_id'] ?? null;

$controller = new VitalSignOnlineController();
$response = $controller->fetchByPatient($patientId);

echo json_encode($response);
