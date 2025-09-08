<?php
require_once(__DIR__ . '/../controllers/NcdsController.php');

header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id = $_POST['client_id'] ?? null;
  $data = [
    'BMI' => $_POST['BMI'] ?? null,
    'Height' => $_POST['Height'] ?? null,
    'Poids' => $_POST['Poids'] ?? null,
    'Pressure' => $_POST['Pressure'] ?? null,
    'Rate' => $_POST['Rate'] ?? null,
  ];

  if ($client_id) {
    $controller = new NcdsController();
    $controller->insertData($client_id, $data);
    echo json_encode(['status' => 'success']);
  } else {
    echo json_encode(['status' => 'error', 'message' => 'Client ID is required']);
  }
}
