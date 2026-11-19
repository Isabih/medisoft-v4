<?php
header('Content-Type: application/json');
require_once(__DIR__ . '/../controllers/InsertMissingPatientsController.php');

try {
  $controller = new InsertMissingPatientsController();
  $insertedCount = $controller->insertMissingClients();

  echo json_encode([
    'status' => 'success',
    'message' => "$insertedCount clients inserted into patients table."
  ]);
} catch (Exception $e) {
  echo json_encode([
    'status' => 'error',
    'message' => $e->getMessage()
  ]);
}
