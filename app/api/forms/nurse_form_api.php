<?php
header("Content-Type: application/json");

require_once __DIR__ . '/../controllers/NurseFormController.php';

$client_id = $_GET['client_id'] ?? null;
$date = $_GET['date'] ?? null;

$controller = new NurseFormController();
$response = $controller->getNurseFormData($client_id, $date);

echo json_encode($response);
