<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$controller = new EncounterController();

echo "🟡 Starting batch encounter generation..." . PHP_EOL;

// --- MEDICINE ENCOUNTERS ---
// echo "🔸 Generating medicine encounters..." . PHP_EOL;
// $medResult = $controller->generateEncounters();
// echo "✅ Medicine: {$medResult['message']}" . PHP_EOL;

// // --- LAB ENCOUNTERS ---
// echo "🔸 Generating lab encounters..." . PHP_EOL;
// $labResult = $controller->generateLabEncounters();
// echo "✅ Lab: {$labResult['message']}" . PHP_EOL;

// // --- DIAG ENCOUNTERS ---
// echo "🔸 Generating diag encounters..." . PHP_EOL;
// $diagResult = $controller->generateDiagEncounters();
// echo "✅ Diagnostic: {$diagResult['message']}" . PHP_EOL;

// --- Plaint ENCOUNTERS ---
echo "🔸 Generating plaint encounters..." . PHP_EOL;
$plaintResult = $controller->generatePlaintEvalOldEncounters();
echo "✅ Plaint Eval Old: {$plaintResult['message']}" . PHP_EOL;

// --- Vital ENCOUNTERS ---
// echo "🔸 Generating Vital encounters..." . PHP_EOL;
// $vitalResult = $controller->generateVitalEvalOldEncounters();
// echo "✅ Vital Eval Old: {$vitalResult['message']}" . PHP_EOL;

// --- OPTIONAL: More types like radiology, vitals etc.
// echo "🔸 Generating radiology encounters..." . PHP_EOL;
// $radResult = $controller->generateEncounters('2025-01-01', 'radiology');
// echo "✅ Radiology: {$radResult['message']}" . PHP_EOL;

echo "🎉 All batch encounter generations complete." . PHP_EOL;
