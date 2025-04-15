<?php
require_once '../controllers/GetEncounterController.php';

header('Content-Type: application/json');

$controller = new EncounterController();
$response = $controller->fetchEncounterDetails();

echo json_encode([
	"status" => "success",
	"data" => $response
]);
