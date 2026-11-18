<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
$controller = new EncounterController();
$type = $_GET['type'] ?? 'medicine';
$startDate = $_GET['start'] ?? '2025-01-01';

if ($type === 'lab') {
  $controller->generateLabEncounters($startDate);
} elseif ($type === 'diagnostic') {
  $controller->generateDiagEncounters($startDate);
} elseif ($type === 'vital_eval_old') {
  $controller->generateVitalEvalOldEncounters($startDate);
} elseif ($type === 'plaint_eval_old') {
  $controller->generatePlaintEvalOldEncounters($startDate);
} else {
  $controller->generateEncounters($startDate);
}

echo json_encode(['status' => 'ok', 'type' => $type]);
