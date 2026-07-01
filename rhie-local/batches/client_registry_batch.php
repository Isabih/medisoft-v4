<?php
/**
 * RHIE Phase 2 — Client Registry Batch (referred patients only).
 *
 * Flow: Database → Payload → Swagger Validation → HTTP → Response Validation → Status Update
 *
 * Usage:
 *   php rhie-local/batches/client_registry_batch.php
 *   php rhie-local/batches/client_registry_batch.php --dry-run
 */

define('APP_ROOT', realpath(__DIR__ . '/../../'));

if (!APP_ROOT) {
    echo "Failed to resolve APP_ROOT\n";
    exit(1);
}

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$batchConfig = require __DIR__ . '/../config/batch_config.php';
$maxClients = (int) ($batchConfig['max_clients_registry_per_run'] ?? 15);

try {
    $database = new Database();
    $db = $database->connect();
} catch (Throwable $e) {
    echo "Database connection failed: {$e->getMessage()}\n";
    exit(1);
}

$readModel  = new GetPatientModel($db);
$writeModel = new PatientRegistryModel($db);
$hieClient  = new RhieHieClient($hieConfig);
$logger     = new RhieLogger('patient_registry');
$controller = new UploadPatientController($readModel, $writeModel, $hieClient, $logger, $dryRun);

$clientIds = $readModel->getPendingClientIds($maxClients);

if ($clientIds === []) {
    rhieBatchChildDone('No referred patients pending upload.');
}

echo $dryRun ? "DRY RUN — Client Registry Batch\n" : "Client Registry Batch\n";
echo "=================================\n";
echo 'Pending clients this run: ' . count($clientIds) . "\n\n";

$summary = ['success' => 0, 'failed' => 0, 'skipped' => 0];

foreach ($clientIds as $clientId) {
    echo "Processing client ID: {$clientId}\n";

    try {
        $result = $controller->processClient($clientId);

        foreach ($result['results'] as $item) {
            if ($item['success']) {
                $summary['success']++;
                echo "  OK   UPID {$item['upid']}\n";
            } elseif (($item['stage'] ?? '') === 'fetch' || ($item['stage'] ?? '') === 'build' || ($item['stage'] ?? '') === 'validate') {
                $summary['skipped']++;
                echo "  SKIP UPID {$item['upid']} — " . implode('; ', $item['errors']) . "\n";
            } else {
                $summary['failed']++;
                echo "  FAIL UPID {$item['upid']} — " . implode('; ', $item['errors']) . "\n";
            }
        }
    } catch (Throwable $e) {
        echo "  ERROR client {$clientId}: {$e->getMessage()}\n";
    }

    echo "---------------------------------\n";
}

echo "\nBatch complete — success: {$summary['success']}, failed: {$summary['failed']}, skipped: {$summary['skipped']}\n";

if ($dryRun) {
    echo "Dry run: no HIE requests sent, no database status changes.\n";
}
