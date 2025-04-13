<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';

$controller = new EncounterController();

echo "⏳ Starting batch generation for medicine encounters..." . PHP_EOL;
$med = $controller->generateEncounters('2025-01-01', 'medicine');
echo "✅ Medicine encounters: " . $med['message'] . PHP_EOL;

echo PHP_EOL;

echo "⏳ Starting batch generation for lab encounters..." . PHP_EOL;
$lab = $controller->generateEncounters('2025-01-01', 'lab');
echo "✅ Lab encounters: " . $lab['message'] . PHP_EOL;

echo PHP_EOL . "🎉 Batch process completed." . PHP_EOL;
