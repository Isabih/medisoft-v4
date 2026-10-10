#!/usr/bin/env php
<?php
/**
 * Phase 9 — Validate Medication payloads (no upload).
 *
 * Usage: php rhie-local/scripts/phase9_validate_medications.php [--samples=10]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieMedicationRequestValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieMedicationAdministrationValidator.php';
require_once __DIR__ . '/../lib/RhieMedicationSnomedMapper.php';
require_once __DIR__ . '/../models/GetMedicationModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$sampleCount = 10;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetMedicationModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

echo "=== PHASE 9 MEDICATION VALIDATION ===\n\n";
echo "--- WORKFLOW (from swagger.yaml) ---\n";
echo "1. POST /shr/MedicationRequest  (all prescriptions — SNOMED CT)\n";
echo "2. POST /shr/MedicationAdministration  (injections only — after request on HIE)\n";
echo "MedicationDispense: in swagger but NOT staged in Medisoft — not used\n";
echo "MedicationStatement / Medication resource: NOT in swagger\n\n";

echo "--- DATABASE SELECTION AUDIT ---\n";
echo json_encode($model->getSelectionAudit(), JSON_PRETTY_PRINT) . "\n\n";

$rows = $model->getPendingMedications($sampleCount);
$requestValid = 0;
$adminValid = 0;
$adminCount = 0;

echo "--- MEDICATION REQUEST PAYLOAD SAMPLES ---\n";
foreach ($rows as $i => $row) {
    $built = RhieMedicationRequestPayloadBuilder::build($row);
    $validation = $built['payload'] !== null
        ? RhieMedicationRequestValidator::validate($built['payload'])
        : ['valid' => false, 'errors' => $built['errors']];

    if ($validation['valid']) {
        $requestValid++;
    }

    echo "\nSample " . ($i + 1) . " REQUEST — {$row['encount_id']} {$row['product_name']}\n";
    echo 'Valid: ' . ($validation['valid'] ? 'YES' : 'NO') . "\n";
    if (!$validation['valid']) {
        echo 'Errors: ' . json_encode($validation['errors']) . "\n";
    }
    if ($built['payload'] !== null) {
        echo json_encode($built['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    if (RhieMedicationSnomedMapper::requiresAdministration((int) $row['prod_id'], (string) $row['product_name'])) {
        $adminCount++;
        $adminBuilt = RhieMedicationAdministrationPayloadBuilder::build($row);
        $adminValidation = $adminBuilt['payload'] !== null
            ? RhieMedicationAdministrationValidator::validate($adminBuilt['payload'])
            : ['valid' => false, 'errors' => $adminBuilt['errors']];

        if ($adminValidation['valid']) {
            $adminValid++;
        }

        echo "\nSample " . ($i + 1) . " ADMIN — {$adminBuilt['admin_uuid']}\n";
        echo 'Valid: ' . ($adminValidation['valid'] ? 'YES' : 'NO') . "\n";
        if (!$adminValidation['valid']) {
            echo 'Errors: ' . json_encode($adminValidation['errors']) . "\n";
        }
        if ($adminBuilt['payload'] !== null) {
            echo json_encode($adminBuilt['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        }
    }
}

echo "\n--- SUMMARY ---\n";
echo json_encode([
    'samples_tested'         => count($rows),
    'request_payloads_valid' => $requestValid,
    'admin_samples'          => $adminCount,
    'admin_payloads_valid'   => $adminValid,
    'all_payloads_valid'     => $requestValid === count($rows) && $adminValid === $adminCount,
    'endpoints'              => [
        'medication_request' => $hieConfig['base_url'] . '/shr/MedicationRequest',
        'medication_admin'   => $hieConfig['base_url'] . '/shr/MedicationAdministration',
    ],
], JSON_PRETTY_PRINT) . "\n";

exit($requestValid === count($rows) && $adminValid === $adminCount ? 0 : 1);
