<?php
// rhie/batches/generate_encounters_batch.php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

// Create PDO connection
$database = new Database();
$pdo = $database->connect();

// Pass PDO to the controller
$controller = new EncounterController($pdo);

$generate_from = date('Y-m-d');
$start_from='2026-06-20';

echo "🟡 Starting batch encounter generation..." . PHP_EOL;

// --- VISIT ENCOUNTERS ---
echo "🔸 Generating visit encounters..." . PHP_EOL;
$visitResult = $controller->generateEncountersVisit($start_from);
echo "✅ Visit:" . ($visitResult['message'] ?? 'No message') . PHP_EOL;;

// // ---E-TRANSFER ---
// echo "🔸 Generating visit encounters..." . PHP_EOL;
// $etransferResult = $controller->generateEncountersTransfer($start_from);
// echo "✅ E-TRANSFER:" . ($etransferResult['message'] ?? 'No message') . PHP_EOL;;

// // --- Complaint ENCOUNTERS ---
// echo "🔸 Generating Complaint encounters..." . PHP_EOL;
// $complaintResult = $controller->generateComplaintEncounters($generate_from);
// echo "✅ Complaint:" .($complaintResult['message']?? 'No message') . PHP_EOL;

// // --- Vital ENCOUNTERS ---
// echo "🔸 Generating Vital encounters..." . PHP_EOL;
// $vitalResult = $controller->generateVitalSignEncounters($generate_from);
// echo "✅ Vital Sign:" .($vitalResult['message']?? 'No message') . PHP_EOL;

// // --- lab request ENCOUNTERS ---
// echo "🔸 Generating lab request encounters..." . PHP_EOL;
// $labRequestResult = $controller->generateLabRequestEncounters($generate_from);
// echo "✅ Lab Request:" .($labRequestResult['message']?? 'No message') . PHP_EOL;

// // --- MEDICINE ENCOUNTERS ---
// echo "🔸 Generating medicine encounters..." . PHP_EOL;
// $medResult = $controller->generateEncountersFromOrders($generate_from, 'med','MEDICINE_ENCOUNTER');;
// echo "✅ Medicine:" .($medResult['message']?? 'No message') . PHP_EOL;

// // --- LAB ENCOUNTERS ---
// echo "🔸 Generating lab encounters..." . PHP_EOL;
// $labResult = $controller->generateLabEncounters($generate_from);
// echo "✅ Lab:" .($labResult['message']?? 'No message') . PHP_EOL;

// // --- DIAG ENCOUNTERS ---
// echo "🔸 Generating diag encounters..." . PHP_EOL;
// $diagResult = $controller->generateDiagEncounters($generate_from);
// echo "✅ Diagnostic:" .($diagResult['message']?? 'No message') . PHP_EOL;

// // --- NCDs Vital ENCOUNTERS ---
// echo "🔸 Generating NCDs Vital encounters..." . PHP_EOL;
// $NCDsvitalResult = $controller->generateVitalNCDsEncounters($generate_from);
// echo "✅ NCDs Vital:" .($NCDsvitalResult['message']?? 'No message') . PHP_EOL;

// // --- NCDs Plaints ENCOUNTERS ---
// echo "🔸 Generating NCDs Plaints encounters..." . PHP_EOL;
// $NCDsplaintResult = $controller->generatePlaintesNCDsEncounters($generate_from);
// echo "✅ NCDs Plaints:" .($NCDsplaintResult['message']?? 'No message') . PHP_EOL;

// // --- NCDs Diagnostic ENCOUNTERS ---
// echo "🔸 Generating NCDs Diagnostic encounters..." . PHP_EOL;
// $NCDsDiagnosticResult = $controller->generateDiagnosticNCDsEncounters($generate_from);
// echo "✅ NCDs Diagnostic:" .($NCDsDiagnosticResult['message']?? 'No message') . PHP_EOL;

echo "🎉 All batch encounter generations complete." . PHP_EOL;
