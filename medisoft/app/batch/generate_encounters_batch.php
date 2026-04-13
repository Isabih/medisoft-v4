<?php
// app/batch/generate_encounters_batch.php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$controller = new EncounterController();

echo "🟡 Starting batch encounter generation..." . PHP_EOL;

// --- MEDICINE ENCOUNTERS ---
echo "🔸 Generating medicine encounters..." . PHP_EOL;
$medResult = $controller->generateEncounters();
echo "✅ Medicine: {$medResult['message']}" . PHP_EOL;

// --- LAB ENCOUNTERS ---
echo "🔸 Generating lab encounters..." . PHP_EOL;
$labResult = $controller->generateLabEncounters();
echo "✅ Lab: {$labResult['message']}" . PHP_EOL;

// --- DIAG ENCOUNTERS ---
echo "🔸 Generating diag encounters..." . PHP_EOL;
$diagResult = $controller->generateDiagEncounters();
echo "✅ Diagnostic: {$diagResult['message']}" . PHP_EOL;

// --- Plaint ENCOUNTERS ---
echo "🔸 Generating plaint encounters..." . PHP_EOL;
$plaintResult = $controller->generatePlaintEvalOldEncounters();
echo "✅ Plaint Eval Old: {$plaintResult['message']}" . PHP_EOL;

// --- Vital ENCOUNTERS ---
echo "🔸 Generating Vital encounters..." . PHP_EOL;
$vitalResult = $controller->generateVitalEvalOldEncounters();
echo "✅ Vital Eval Old: {$vitalResult['message']}" . PHP_EOL;

// --- NCDs Vital ENCOUNTERS ---
echo "🔸 Generating NCDs Vital encounters..." . PHP_EOL;
$NCDsvitalResult = $controller->generateVitalNCDsEncounters();
echo "✅ NCDs Vital: {$NCDsvitalResult['message']}" . PHP_EOL;

// --- NCDs Plaints ENCOUNTERS ---
echo "🔸 Generating NCDs Plaints encounters..." . PHP_EOL;
$NCDsplaintResult = $controller->generatePlaintesNCDsEncounters();
echo "✅ NCDs Plaints: {$NCDsplaintResult['message']}" . PHP_EOL;

// --- NCDs Diagnostic ENCOUNTERS ---
echo "🔸 Generating NCDs Diagnostic encounters..." . PHP_EOL;
$NCDsDiagnosticResult = $controller->generateDiagnosticNCDsEncounters();
echo "✅ NCDs Diagnostic: {$NCDsDiagnosticResult['message']}" . PHP_EOL;

echo "🎉 All batch encounter generations complete." . PHP_EOL;
