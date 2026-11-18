<?php
require_once  __DIR__ . '/../../controllers/GetEncounterController.php';

header('Content-Type: application/json');

// Get parameters from GET or POST
$date = $_GET['date'] ?? $_POST['date'] ?? null;
$client_id = $_GET['client_id'] ?? $_POST['client_id'] ?? null;

// Validate inputs
if (!$date || !$client_id) {
	echo json_encode([
		"status" => "error",
		"message" => "Both 'date' and 'client_id' are required"
	]);
	exit;
}

$controller = new EncounterController();
$response = $controller->fetchNCDsPlaintEncounterData($date, $client_id);

echo json_encode([
	"status" => "success",
	"data" => $response
]);
