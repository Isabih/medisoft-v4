<?php
require_once '../controllers/EncounterController.php';

$action = $_GET['action'] ?? null;

$controller = new EncounterController();

if ($action == 'generate_medicine') {
  $result = $controller->generateMedicineEncounters();
  echo json_encode($result);
} elseif ($action == 'generate_lab') {
  $result = $controller->generateLabEncounters();
  echo json_encode($result);
} else {
  echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
