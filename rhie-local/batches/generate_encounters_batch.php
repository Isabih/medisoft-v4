<?php
// rhie-local/batches/generate_encounters_batch.php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/batch_helpers.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$rebuild = require __DIR__ . '/../config/rebuild.php';
$startDate = $rebuild['start_date'];

require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
echo '📅 Processing baseline (HC pull date): ' . RhieProcessingBaseline::startDate() . PHP_EOL;
$minReferralDate = RhieReferralScope::minReferralDate();
echo '📅 Min referral date (upload filter): '
    . ($minReferralDate ?? '(disabled)') . PHP_EOL;

$database = new Database();
$pdo = $database->connect();
$controller = new EncounterController($pdo);

echo "🟡 Starting batch encounter generation from {$startDate}..." . PHP_EOL;

echo "🔸 Generating visit encounters (same-day referral + clientts)..." . PHP_EOL;
$visitResult = $controller->generateEncountersVisit($startDate);
echo "✅ Visit: done"
    . " (inserted=" . ($visitResult['inserted'] ?? 0)
    . ", already=" . ($visitResult['already_exists'] ?? 0)
    . ", processed=" . ($visitResult['processed'] ?? 0) . ")"
    . PHP_EOL;

// echo "🔸 Generating E-TRANSFER encounters..." . PHP_EOL;
// $etransferResult = $controller->generateEncountersTransfer($startDate);
// echo "✅ E-TRANSFER: " . ($etransferResult['message'] ?? 'done') . PHP_EOL;

echo "🔸 Generating FULL_E_TRANSFER encounters (same-day visit + diagnosis + vitals)..." . PHP_EOL;
$fullTransferResult = $controller->generateEncountersFullTransfer($startDate);
echo "✅ FULL_E_TRANSFER: done"
    . " (inserted=" . ($fullTransferResult['inserted'] ?? 0)
    . ", no_visit=" . ($fullTransferResult['skipped_no_visit'] ?? 0)
    . ", no_diag=" . ($fullTransferResult['skipped_no_diagnosis'] ?? 0)
    . ", no_vitals=" . ($fullTransferResult['skipped_no_vitals'] ?? 0)
    . ", date_mismatch=" . ($fullTransferResult['skipped_date_mismatch'] ?? 0)
    . ", processed=" . ($fullTransferResult['processed'] ?? 0) . ")"
    . PHP_EOL;

echo "🔸 Generating referral encounter_patients..." . PHP_EOL;
$controller->generateReferralEncounters($startDate);
echo "✅ Referral: done" . PHP_EOL;

echo "🔸 Generating Complaint encounters..." . PHP_EOL;
$controller->generateComplaintEncounters($startDate);
echo "✅ Complaint: done" . PHP_EOL;

echo "🔸 Generating Vital encounters..." . PHP_EOL;
$controller->generateVitalSignEncounters($startDate);
echo "✅ Vital Sign: done" . PHP_EOL;

echo "🔸 Generating diag encounters..." . PHP_EOL;
$controller->generateDiagEncounters($startDate);
echo "✅ Diagnostic: done" . PHP_EOL;

echo "🔸 Generating lab request encounters..." . PHP_EOL;
$controller->generateLabRequestEncounters($startDate);
echo "✅ Lab Request: done" . PHP_EOL;

echo "🔸 Generating lab encounters..." . PHP_EOL;
$controller->generateLabEncounters($startDate);
echo "✅ Lab: done" . PHP_EOL;

echo "🔸 Generating medicine encounters..." . PHP_EOL;
$controller->generateEncountersFromOrders($startDate, 'med', 'MEDICINE_ENCOUNTER');
echo "✅ Medicine: done" . PHP_EOL;

echo "🎉 All batch encounter generations complete." . PHP_EOL;

if (defined('RHIE_BATCH_CHILD') && RHIE_BATCH_CHILD) {
    return;
}
