<?php
require_once '../config/Database.php';
require_once '../controllers/EncounterController.php';

$controller = new EncounterController();
$type = $_GET['type'] ?? 'medicine';
$startDate = $_GET['start'] ?? '2025-01-01';

if ($type === 'lab') {
  $controller->generateLabEncounters($startDate);
} else {
  $controller->generateEncounters($startDate);
}

echo json_encode(['status' => 'ok', 'type' => $type]);

