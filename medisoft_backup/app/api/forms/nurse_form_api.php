<?php
// app/api/forms/nurse_form_api.php
header("Content-Type: application/json");
error_reporting(E_ALL);
ini_set('display_errors', 1);


require_once __DIR__ . '/../../controllers/forms/NurseFormController.php';

$client_id = $_GET['client_id'] ?? 3;
$date = $_GET['date'] ?? date('Y-m-d');

$controller = new NurseFormController();
$response = $controller->getNurseFormData($client_id, $date);

echo json_encode($response);
