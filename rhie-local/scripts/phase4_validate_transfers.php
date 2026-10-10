#!/usr/bin/env php
<?php
/**
 * Phase 4 — Validate Transfer Encounter payloads against swagger (no upload).
 *
 * Usage: php rhie-local/scripts/phase4_validate_transfers.php [--samples=5]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieTransferEncounterValidator.php';
require_once __DIR__ . '/../models/GetTransferEncounterModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 5;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetTransferEncounterModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 4 TRANSFER ENCOUNTER VALIDATION ===\n\n";
echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

echo "--- SWAGGER ENDPOINT ---\n";
echo json_encode([
    'server'  => $hieConfig['base_url'] . '/shr',
    'path'    => '/Encounter/transfer',
    'method'  => 'POST',
    'schema'  => 'components/schemas/EncounterTransfer',
], JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingTransfers($sampleCount);
$allValid = true;

echo "--- PAYLOAD VALIDATION ({$sampleCount} samples) ---\n";

foreach ($rows as $idx => $row) {
    $built = RhieTransferEncounterPayloadBuilder::build($row);
    $validation = RhieTransferEncounterValidator::validate($built['payload'] ?? []);

    $report = [
        'sample'          => $idx + 1,
        'encount_id'      => $row['encount_id'],
        'parent_visit_id' => $row['parent_visit_id'],
        'referral_id'     => $row['referral_id'],
        'client_id'       => $row['client_id'],
        'patient_upid'    => $row['patient_upid'],
        'upid_status'     => $row['upid_status'],
        'visit_status'    => $row['visit_rhie_status'],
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
    'all_payloads_valid' => $allValid,
], JSON_PRETTY_PRINT) . "\n";

exit($allValid && count($rows) > 0 ? 0 : 1);
