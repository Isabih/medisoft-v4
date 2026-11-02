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

$clinicalFailures = 0;

$runClinical = static function (string $label, callable $fn) use (&$clinicalFailures): void {
    echo "🔸 Generating {$label}..." . PHP_EOL;
    try {
        $fn();
        echo "✅ {$label}: done" . PHP_EOL;
    } catch (Throwable $e) {
        $clinicalFailures++;
        echo "⚠️ {$label}: skipped — " . $e->getMessage() . PHP_EOL;
        error_log('[generate_encounters] ' . $label . ': ' . $e->getMessage());
    }
};

echo "🟡 Starting batch encounter generation from {$startDate}..." . PHP_EOL;

echo "🔸 Generating visit encounters (same-day referral + clientts)..." . PHP_EOL;
$visitResult = $controller->generateEncountersVisit($startDate);
echo "✅ Visit: done"
    . " (inserted=" . ($visitResult['inserted'] ?? 0)
    . ", already=" . ($visitResult['already_exists'] ?? 0)
    . ", processed=" . ($visitResult['processed'] ?? 0) . ")"
    . PHP_EOL;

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

$runClinical('referral encounter_patients', static function () use ($controller, $startDate) {
    $controller->generateReferralEncounters($startDate);
});

$runClinical('Complaint encounters', static function () use ($controller, $startDate) {
    $controller->generateComplaintEncounters($startDate);
});

$runClinical('Vital encounters', static function () use ($controller, $startDate) {
    $controller->generateVitalSignEncounters($startDate);
});

$runClinical('diag encounters', static function () use ($controller, $startDate) {
    $controller->generateDiagEncounters($startDate);
});

$runClinical('lab request encounters', static function () use ($controller, $startDate) {
    $controller->generateLabRequestEncounters($startDate);
});

$runClinical('lab encounters', static function () use ($controller, $startDate) {
    $controller->generateLabEncounters($startDate);
});

$runClinical('medicine encounters', static function () use ($controller, $startDate) {
    $controller->generateEncountersFromOrders($startDate, 'med', 'MEDICINE_ENCOUNTER');
});

if ($clinicalFailures > 0) {
    echo "⚠️ All transfer staging complete; {$clinicalFailures} clinical step(s) had errors (non-fatal)." . PHP_EOL;
} else {
    echo "🎉 All batch encounter generations complete." . PHP_EOL;
}

if (defined('RHIE_BATCH_CHILD') && RHIE_BATCH_CHILD) {
    return;
}
