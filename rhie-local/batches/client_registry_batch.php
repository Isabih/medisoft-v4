<?php
/**
 * RHIE Phase 2 — Client Registry Batch (referred patients only).
 *
 * Flow: Database → Payload → Swagger Validation → HTTP → Response Validation → Status Update
 *
 * Usage:
 *   php rhie-local/batches/client_registry_batch.php
 *   php rhie-local/batches/client_registry_batch.php --dry-run
 *   php rhie-local/batches/client_registry_batch.php --limit=5
 *   php rhie-local/batches/client_registry_batch.php --limit=5 --dry-run
 *
 * --limit=N caps UPIDs processed (Phase 2.5 live validation). Default: unlimited.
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
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

/**
 * @return array{dry_run: bool, limit: int|null, transfer_hot_only: bool}
 */
function rhieParseClientRegistryArgs(array $argv): array
{
    $dryRun = in_array('--dry-run', $argv, true);
    $transferHotOnly = in_array('--transfer-hot-only', $argv, true);
    $limit  = null;

    foreach ($argv as $arg) {
        if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
            $limit = max(1, (int) $m[1]);
        }
    }

    return ['dry_run' => $dryRun, 'limit' => $limit, 'transfer_hot_only' => $transferHotOnly];
}

$args = rhieParseClientRegistryArgs($argv ?? []);
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$batchConfig = require __DIR__ . '/../config/batch_config.php';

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
$controller = new UploadPatientController($readModel, $writeModel, $hieClient, $logger, $args['dry_run']);

$summary = [
    'attempted'  => 0,
    'successful' => 0,
    'failed'     => 0,
    'skipped'    => 0,
    'failures_by_category' => [],
    'failure_details' => [],
];

// --transfer-hot-only: only patients with a referral in the hot window (unblocks today's transfers).
// Always use the capped UPID query so the sync daemon cannot hang on a huge historical backlog.
$cap = $args['limit'] ?? (int) ($batchConfig['max_clients_registry_per_run'] ?? 15);
$pending = $readModel->getPendingUpidsForUpload(max(1, $cap), $args['transfer_hot_only']);

if ($pending === []) {
    rhieBatchChildDone('No referred patients pending upload.');
}

$modeLabel = $args['dry_run'] ? 'DRY RUN' : 'LIVE';
echo "{$modeLabel} — Client Registry Batch\n";
echo "=================================\n";
echo 'UPIDs to process: ' . count($pending);
if ($args['limit'] !== null) {
    echo " (limit={$args['limit']})";
}
echo "\n\n";

foreach ($pending as $item) {
    $summary['attempted']++;
    echo "Processing UPID {$item['upid']} (client {$item['patient_id']})\n";

    try {
        $result = $controller->processUpid($item['upid'], $item['patient_id']);

        if ($result['success']) {
            $summary['successful']++;
            echo "  OK   HTTP {$result['http_status']} — {$result['status_change']}\n";
        } elseif (in_array($result['stage'], ['fetch', 'build', 'validate', 'dry_run'], true)) {
            $summary['skipped']++;
            echo "  SKIP — " . implode('; ', $result['errors']) . "\n";
        } else {
            $summary['failed']++;
            $classified = RhieUploadFailureClassifier::classify($result);
            $category = $classified['category'];
            $summary['failures_by_category'][$category] = ($summary['failures_by_category'][$category] ?? 0) + 1;
            $summary['failure_details'][] = [
                'upid'              => $result['upid'],
                'client_id'         => $result['client_id'],
                'http_status'       => $result['http_status'],
                'failure_category'  => $category,
                'reason'            => $classified['reason'],
                'operation_outcome' => $result['http']['operation_outcome'] ?? null,
            ];
            echo "  FAIL [{$category}] HTTP {$result['http_status']} — {$classified['reason']}\n";
        }
    } catch (Throwable $e) {
        $summary['failed']++;
        $summary['failures_by_category']['Network'] = ($summary['failures_by_category']['Network'] ?? 0) + 1;
        echo "  ERROR: {$e->getMessage()}\n";
    }

    echo "---------------------------------\n";
}

echo "\nBatch complete\n";
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

if ($args['dry_run']) {
    echo "\nDry run: no HIE requests sent, no database status changes.\n";
}

exit($summary['failed'] > 0 ? 1 : 0);
