<?php
// rhie/batches/generate_encounters_batch.php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$controller = new EncounterController();

echo "🟡 Starting batch encounter generation..." . PHP_EOL;

// --- VISIT ENCOUNTERS ---
echo "🔸 Generating visit encounters..." . PHP_EOL;
$visitResult = $controller->generateEncountersVisit('2026-01-01');
echo "✅ Visit: {$visitResult['message']}" . PHP_EOL;

// --- CONSULTATION ENCOUNTERS ---
echo "🔸 Generating consultation encounters..." . PHP_EOL;
$consultationResult = $controller->generateEncountersFromOrders('2026-01-01', 'consultation', 'CONSULTATION_ENCOUNTER');
echo "✅ Consultation: {$consultationResult['message']}" . PHP_EOL;

// --- Complaint ENCOUNTERS ---
echo "🔸 Generating Complaint encounters..." . PHP_EOL;
$complaintResult = $controller->generateComplaintEncounters('2026-01-01');
echo "✅ Complaint: {$complaintResult['message']}" . PHP_EOL;

// --- Vital ENCOUNTERS ---
echo "🔸 Generating Vital encounters..." . PHP_EOL;
$vitalResult = $controller->generateVitalSignEncounters();
echo "✅ Vital Sign: {$vitalResult['message']}" . PHP_EOL;

// --- lab request ENCOUNTERS ---
echo "🔸 Generating lab request encounters..." . PHP_EOL;
$labRequestResult = $controller->generateLabRequestEncounters('2026-01-01');
echo "✅ Lab Request: {$labRequestResult['message']}" . PHP_EOL;

// --- MEDICINE ENCOUNTERS ---
echo "🔸 Generating medicine encounters..." . PHP_EOL;
$medResult = $controller->generateEncountersFromOrders('2026-01-01', 'med', 'MEDICINE_ENCOUNTER');
echo "✅ Medicine: {$medResult['message']}" . PHP_EOL;

// --- LAB ENCOUNTERS ---
echo "🔸 Generating lab encounters..." . PHP_EOL;
$labResult = $controller->generateLabEncounters('2026-01-01');
echo "✅ Lab: {$labResult['message']}" . PHP_EOL;

// --- DIAG ENCOUNTERS ---
echo "🔸 Generating diag encounters..." . PHP_EOL;
$diagResult = $controller->generateDiagEncounters('2026-01-01');
echo "✅ Diagnostic: {$diagResult['message']}" . PHP_EOL;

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

// --- REFERRAL ENCOUNTERS ---
echo "🔸 Generating referral encounters..." . PHP_EOL;
$referralResult = $controller->generateReferralEncounters('2026-01-01');
echo "✅ Referral: {$referralResult['message']}" . PHP_EOL;

echo "🎉 All batch encounter generations complete." . PHP_EOL;
