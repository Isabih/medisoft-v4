#!/usr/bin/env php
<?php
/**
 * Phase 10 — Validate FULL_E_TRANSFER payloads against schema (no upload).
 *
 * Usage: php rhie-local/scripts/phase10_validate_full_transfers.php [--samples=5]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 5;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetFullTransferEncounterModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$fullTransferConfig = require __DIR__ . '/../config/full_transfer.php';

echo "=== PHASE 10 FULL_E_TRANSFER VALIDATION ===\n\n";
echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/shr',
    'path'    => $fullTransferConfig['endpoint'] ?? '/Encounter/transfer',
    'method'  => 'POST',
    'type'    => 'FULL_E_TRANSFER',
], JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingFullTransfers($sampleCount);
$allValid = true;

echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

foreach ($rows as $idx => $row) {
    $built = RhieFullTransferPayloadBuilder::build($row);
    $validation = RhieFullTransferValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'          => $idx + 1,
        'encount_id'      => $row['encount_id'],
        'parent_visit_id' => $row['parent_visit_id'] ?? null,
        'referral_id'     => $row['referral']['referral_id'] ?? null,
        'client_id'       => $row['client_id'],
        'patient_upid'    => $row['patient_upid'] ?? null,
        'upid_status'     => $row['upid_status'] ?? null,
        'visit_status'    => $row['visit_encounter']['visit_rhie_status'] ?? null,
        'build_errors'    => $built['errors'],
        'validation'      => $validation,
        'payload'         => $built['payload'],
    ];

    if ($built['errors'] !== [] || !$validation['valid']) {
        $allValid = false;
    }

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

echo "--- SUMMARY ---\n";
echo json_encode([
    'samples_tested'     => count($rows),
    'all_payloads_valid' => $allValid && count($rows) > 0,
], JSON_PRETTY_PRINT) . "\n";

exit($allValid && count($rows) > 0 ? 0 : 1);
