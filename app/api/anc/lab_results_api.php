<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


require_once __DIR__ . '/../../controllers/anc/LabResultsController.php';

$input = json_decode(file_get_contents("php://input"), true);

$client_id = $input['client_id'] ?? null;
$date = $input['date'] ?? null;

$controller = new LabResultsController();
$response = $controller->getResults($client_id, $date);

echo json_encode($response);
