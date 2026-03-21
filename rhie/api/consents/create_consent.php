<?php
// rhie/api/consents/create_consent.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../models/consents/ConsentModel.php';
require_once __DIR__ . '/../../controllers/consents/ConsentController.php';

$creds = [
  "url" => "http://10.10.69.42:9096/shr",
  "username" => "MRS_TEST",
  "password" => "Ubuzima1."
];

$model = new ConsentModel($creds);
$controller = new ConsentController($model);

$patientId = $_GET['patient_id'] ?? null;

if (!$patientId) {
  echo json_encode([
    "status" => "error",
    "message" => "patient_id is required"
  ]);
  exit;
}

$result = $controller->create($patientId);

echo json_encode($result);
