<?php
// app/api/anc/vital_signs_api.php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

// Debug (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Load controller
require_once __DIR__ . '/../../controllers/anc/VitalSignsController.php';

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);
if (!$input) { $input = $_POST; }

$patient_id = $input['patient_id'] ?? null;
$date       = $input['date'] ?? null;

$controller = new VitalSignsController();
$response   = $controller->getVitals($patient_id, $date);

echo json_encode($response);
