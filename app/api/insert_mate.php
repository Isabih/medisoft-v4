<?php
require_once(__DIR__ . '/../controllers/MaternityController.php');
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id = $_POST['client_id'] ?? null;
  $field = $_POST['field'] ?? null;
  $value = $_POST['value'] ?? null;
  $date = $_POST['date'] ?? null;

  if ($client_id && $field && $value !== null && $value !== '' && $date !== null) {
    $controller = new MaternityController();
    $controller->upsertField($client_id, $field, $value, $date);
    echo json_encode(['status' => 'success']);
  } else {
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid parameters']);
  }
}
