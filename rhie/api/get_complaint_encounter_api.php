<?php
// rhie/api/get_complaint_encounter_api.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once  __DIR__ . '/../controllers/GetEncounterController.php';

header('Content-Type: application/json');

// Get parameters from GET or POST
$date = $_GET['date'] ?? $_POST['date'] ?? null;
$client_id = $_GET['client_id'] ?? $_POST['client_id'] ?? null;
$facilityId =
    $_GET['facilityId']
    ?? $_GET['facility_id']
    ?? $_POST['facilityId']
    ?? $_POST['facility_id']
    ?? null;
		
// Validate inputs
if (!$date || !$client_id || !$facilityId) {
	echo json_encode([
		"status" => "error",
		"message" => "All parameters 'date', 'client_id', and 'facilityId' are required"
	]);
	exit;
}

$controller = new EncounterController();
$response = $controller->fetchComplaintEncounterDetails($date, $client_id, $facilityId);

echo json_encode([
	"status" => "success",
	"data" => $response
]);
