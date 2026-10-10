#!/usr/bin/env php
<?php
/**
 * Phase 2 — Progressive Patient Registry bulk rollout.
 *
 * Batch sequence: 10 → 20 → 50 → 100 → 200 → remaining
 * Pauses and verifies after each batch. Stops on safety violations.
 *
 * Usage:
 *   php rhie-local/scripts/phase2_bulk_rollout.php --auto
 *   php rhie-local/scripts/phase2_bulk_rollout.php --batch-size=10
 *   php rhie-local/scripts/phase2_bulk_rollout.php --reconcile-final
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieUploadFailureClassifier.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';

const BATCH_SEQUENCE = [10, 20, 50, 100, 200];
const EXPECTED_HTTP = [200, 201, 400, 409, 422];
const STATE_FILE = __DIR__ . '/../logs/bulk_rollout_state.json';

$auto         = in_array('--auto', $argv ?? [], true);
$reconcileFinal = in_array('--reconcile-final', $argv ?? [], true);
$batchSizeArg = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--batch-size=(\d+)$/', $arg, $m)) {
        $batchSizeArg = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetPatientModel($db);
$writeModel = new PatientRegistryModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('patient_registry_bulk');

function loadState(): array
{
    if (!is_file(STATE_FILE)) {
        return [
            'batch_index' => 0,
            'cumulative'  => emptyCumulative(),
            'batches'     => [],
            'stopped'     => false,
            'stop_reason' => null,
        ];
    }

    return json_decode((string) file_get_contents(STATE_FILE), true) ?: [
        'batch_index' => 0,
        'cumulative'  => emptyCumulative(),
        'batches'     => [],
        'stopped'     => false,
        'stop_reason' => null,
    ];
}

function saveState(array $state): void
{
    file_put_contents(STATE_FILE, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

function emptyCumulative(): array
{
    return [
        'attempted'              => 0,
        'uploaded'               => 0,
        'already_exists'         => 0,
        'validation_failures'    => 0,
        'network_failures'       => 0,
        'auth_failures'          => 0,
        'other_failures'         => 0,
        'get_reconciliation_ok'  => 0,
        'db_updates'             => 0,
        'unexpected_http'        => 0,
    ];
}

function runBatch(
    GetPatientModel $readModel,
    UploadPatientController $controller,
    int $size,
    int $batchNumber
): array {
    $pending = $readModel->getPendingUpidsForUpload($size);
    $batch = [
        'batch_number'   => $batchNumber,
        'batch_size'     => $size,
        'started_at'     => date('c'),
        'attempted'      => 0,
        'uploaded'       => 0,
        'already_exists' => 0,
        'validation_failures' => 0,
        'network_failures'    => 0,
        'auth_failures'       => 0,
        'other_failures'      => 0,
        'get_reconciliation_ok' => 0,
        'db_updates'         => 0,
        'unexpected_http'    => 0,
        'remaining_after'    => 0,
        'safety'             => [],
        'failures'           => [],
        'processed_upids'    => [],
    ];

    echo "\n" . str_repeat('=', 60) . "\n";
    echo "BATCH #{$batchNumber} — size {$size}\n";
    echo str_repeat('=', 60) . "\n";

    foreach ($pending as $item) {
        $batch['attempted']++;
        $upid = $item['upid'];

        if (in_array($upid, $batch['processed_upids'], true)) {
            $batch['safety'][] = "Duplicate processing detected: {$upid}";
            continue;
        }

        echo "  {$upid} (client {$item['patient_id']})... ";
        $result = $controller->processUpid($upid, $item['patient_id']);
        $batch['processed_upids'][] = $upid;

        $outcome = $result['outcome'] ?? ($result['success'] ? 'uploaded' : 'upload_failed');
        $httpStatus = (int) ($result['http_status'] ?? 0);

        if ($httpStatus > 0 && !in_array($httpStatus, EXPECTED_HTTP, true)) {
            $batch['unexpected_http']++;
            $batch['failures'][] = [
                'upid' => $upid,
                'client_id' => $result['client_id'],
                'http_status' => $httpStatus,
                'reason' => 'Unexpected HTTP status',
            ];
        }

        switch ($outcome) {
            case 'uploaded':
                $batch['uploaded']++;
                $batch['db_updates']++;
                echo "OK (201)\n";
                break;
            case 'already_exists':
                $batch['already_exists']++;
                $batch['db_updates']++;
                echo "OK (409 exists)\n";
                break;
            case 'validation_failed':
                $batch['validation_failures']++;
                echo "SKIP validation\n";
                $batch['failures'][] = failureRecord($result, $outcome);
                break;
            case 'network_failed':
                $batch['network_failures']++;
                echo "FAIL network\n";
                $batch['failures'][] = failureRecord($result, $outcome);
                break;
            case 'auth_failed':
                $batch['auth_failures']++;
                echo "FAIL auth\n";
                $batch['failures'][] = failureRecord($result, $outcome);
                break;
            default:
                $batch['other_failures']++;
                echo "FAIL (HTTP {$httpStatus})\n";
                $batch['failures'][] = failureRecord($result, $outcome);
        }

        if ($result['success']) {
            $verify = $controller->verifyOnHie($upid);
            if ($verify['found_on_hie']) {
                $batch['get_reconciliation_ok']++;
            } else {
                $batch['safety'][] = "GET reconciliation failed for {$upid}";
            }

            if ($result['status_after'] !== RhieStatus::UPID_UPLOADED) {
                $batch['safety'][] = "Partial DB update: {$upid} success but status={$result['status_after']}";
            }
        } elseif (($result['status_after'] ?? null) !== ($result['status_before'] ?? null)) {
            $batch['safety'][] = "Partial DB update on failure: {$upid}";
        }
    }

    $batch['remaining_after'] = $readModel->countPendingEligible();
    $batch['finished_at'] = date('c');
    $batch['stop_triggered'] = evaluateStopConditions($batch);

    printBatchSummary($batch);

    return $batch;
}

function failureRecord(array $result, string $outcome): array
{
    return [
        'upid'              => $result['upid'],
        'client_id'         => $result['client_id'],
        'http_status'       => $result['http_status'],
        'outcome'           => $outcome,
        'failure_category'  => $result['failure_category'],
        'reason'            => implode('; ', $result['errors'] ?? []),
        'operation_outcome' => $result['http']['operation_outcome'] ?? null,
    ];
}

function evaluateStopConditions(array $batch): ?string
{
    if ($batch['auth_failures'] > 0) {
        return 'Authentication failure detected';
    }

    if ($batch['attempted'] > 0) {
        $networkRate = $batch['network_failures'] / $batch['attempted'];
        if ($networkRate > 0.05) {
            return sprintf('Network failure rate %.1f%% exceeds 5%%', $networkRate * 100);
        }

        $validationRate = $batch['validation_failures'] / $batch['attempted'];
        if ($validationRate > 0.02) {
            return sprintf('Validation failure rate %.1f%% exceeds 2%%', $validationRate * 100);
        }
    }

    if ($batch['unexpected_http'] > 0) {
        return 'Unexpected HTTP status detected';
    }

    if ($batch['safety'] !== []) {
        return 'Safety check failed: ' . $batch['safety'][0];
    }

    return null;
}

function printBatchSummary(array $batch): void
{
    echo "\n--- Batch #{$batch['batch_number']} Summary ---\n";
    echo "Attempted:              {$batch['attempted']}\n";
    echo "Uploaded (201):         {$batch['uploaded']}\n";
    echo "Already exists (409):   {$batch['already_exists']}\n";
    echo "Validation failures:    {$batch['validation_failures']}\n";
    echo "Network failures:       {$batch['network_failures']}\n";
    echo "Auth failures:          {$batch['auth_failures']}\n";
    echo "GET reconciliation OK:  {$batch['get_reconciliation_ok']}\n";
    echo "DB updates:             {$batch['db_updates']}\n";
    echo "Remaining patients:     {$batch['remaining_after']}\n";

    if ($batch['stop_triggered']) {
        echo "\n⛔ STOP: {$batch['stop_triggered']}\n";
    } else {
        echo "\n✅ Batch passed safety checks\n";
    }
}

function mergeCumulative(array $cum, array $batch): array
{
    foreach (['attempted', 'uploaded', 'already_exists', 'validation_failures', 'network_failures',
              'auth_failures', 'other_failures', 'get_reconciliation_ok', 'db_updates', 'unexpected_http'] as $key) {
        $cum[$key] += $batch[$key];
    }

    return $cum;
}

function runFinalReconciliation(GetPatientModel $readModel, UploadPatientController $controller): array
{
    $uploaded = $readModel->getUploadedUpids();
    $report = [
        'total_status_2'     => count($uploaded),
        'hie_verified'       => 0,
        'hie_missing'        => [],
        'pending_eligible'   => $readModel->countPendingEligible(),
        'sample_checks'      => min(20, count($uploaded)),
    ];

    $sample = array_slice($uploaded, 0, 20);
    foreach ($sample as $upid) {
        $v = $controller->verifyOnHie($upid);
        if ($v['found_on_hie']) {
            $report['hie_verified']++;
        } else {
            $report['hie_missing'][] = $upid;
        }
    }

    return $report;
}

// --- Main ---

if ($reconcileFinal) {
    $controller = new UploadPatientController($readModel, $writeModel, $hieClient, $logger, false);
    $final = runFinalReconciliation($readModel, $controller);
    echo json_encode($final, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit($final['hie_missing'] === [] && $final['pending_eligible'] === 0 ? 0 : 1);
}

$state = loadState();

if ($state['stopped'] ?? false) {
    echo "Rollout previously stopped: {$state['stop_reason']}\n";
    echo "Reset state file to continue.\n";
    exit(1);
}

$controller = new UploadPatientController($readModel, $writeModel, $hieClient, $logger, false);

echo "Patient Registry Bulk Rollout\n";
echo "Pending eligible: " . $readModel->countPendingEligible() . "\n";
echo "Already uploaded (status=2): " . count($readModel->getUploadedUpids()) . "\n";

if ($batchSizeArg !== null) {
    $sizesToRun = [$batchSizeArg];
} elseif ($auto) {
    $sizesToRun = null; // dynamic loop
} else {
    fwrite(STDERR, "Usage: --auto | --batch-size=N | --reconcile-final\n");
    exit(1);
}

$runBatch = static function (int $size) use ($readModel, $controller, &$state): bool {
    if ($readModel->countPendingEligible() === 0) {
        return false;
    }

    $actualSize = min($size, $readModel->countPendingEligible());
    $batchNumber = count($state['batches']) + 1;
    $batch = runBatch($readModel, $controller, $actualSize, $batchNumber);

    $state['batches'][] = $batch;
    $state['cumulative'] = mergeCumulative($state['cumulative'], $batch);
    $state['batch_index'] = $batchNumber;

    $reportFile = __DIR__ . '/../logs/bulk_batch_' . $batchNumber . '_' . date('Ymd_His') . '.json';
    file_put_contents($reportFile, json_encode($batch, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo "Report: {$reportFile}\n";

    if ($batch['stop_triggered']) {
        $state['stopped'] = true;
        $state['stop_reason'] = $batch['stop_triggered'];
        saveState($state);
        echo "\nRollout stopped. Awaiting approval to continue.\n";
        exit(2);
    }

    saveState($state);
    sleep(2);

    return true;
};

if ($sizesToRun !== null) {
    foreach ($sizesToRun as $size) {
        if (!$runBatch($size)) {
            break;
        }
    }
} else {
    while ($readModel->countPendingEligible() > 0) {
        $idx = count($state['batches']);
        $size = $idx < count(BATCH_SEQUENCE)
            ? BATCH_SEQUENCE[$idx]
            : $readModel->countPendingEligible();

        if (!$runBatch($size)) {
            break;
        }
    }
}

saveState($state);

echo "\n" . str_repeat('=', 60) . "\n";
echo "CUMULATIVE SUMMARY\n";
echo json_encode($state['cumulative'], JSON_PRETTY_PRINT) . "\n";
echo "Remaining: " . $readModel->countPendingEligible() . "\n";

exit(0);
