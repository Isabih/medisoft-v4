<?php
require_once '../controllers/EncounterController.php';

$controller = new EncounterController();
$response = $controller->generateEncounters('2025-01-01');
echo $response['message'] . "\n";
echo "Status: " . $response['status'] . "\n";
echo "Generated encounters for date: " . date('Y-m-d H:i:s') . "\n";