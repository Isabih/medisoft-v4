<?php
require_once '../controllers/EncounterController.php';

header('Content-Type: application/json');

$controller = new EncounterController();
$result = $controller->generateEncounters('2025-01-01');
echo json_encode($result);
