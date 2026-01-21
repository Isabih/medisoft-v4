<?php
require_once __DIR__ . '/../controllers/ConsentController.php';

header("Content-Type: application/json");

// Get Authorization header
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

$input = json_decode(file_get_contents("php://input"), true);

$patientId = $input['patient_id'] ?? null;
$scope = $input['scope'] ?? 'treatment';

$controller = new ConsentController();
echo json_encode($controller->create($patientId, $scope, $authHeader));
