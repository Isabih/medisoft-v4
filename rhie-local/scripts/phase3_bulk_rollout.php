#!/usr/bin/env php
<?php
/**
 * Phase 3 — Progressive Visit Encounter bulk rollout.
 *
 * Batch sequence: 20 → 20 → 22 (remaining)
 * Pauses and verifies after each batch. Stops on safety violations.
 *
 * Usage:
 *   php rhie-local/scripts/phase3_bulk_rollout.php --auto
 *   php rhie-local/scripts/phase3_bulk_rollout.php --batch-size=20
 *   php rhie-local/scripts/phase3_bulk_rollout.php --reconcile-final
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';

const BATCH_SEQUENCE = [20, 20, 22];
const EXPECTED_HTTP = [200, 201, 409];
const STATE_FILE = __DIR__ . '/../logs/visit_bulk_rollout_state.json';

$auto           = in_array('--auto', $argv ?? [], true);
$reconcileFinal = in_array('--reconcile-final', $argv ?? [], true);
$batchSizeArg   = null;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--batch-size=(\d+)$/', $arg, $m)) {
        $batchSizeArg = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$readModel = new GetVisitEncounterModel($db);
$writeModel = new VisitEncounterUploadModel($db);
$hieClient = new RhieHieClient($hieConfig);
$logger = new RhieLogger('visit_encounter_bulk');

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
        'attempted'             => 0,
        'uploaded'              => 0,
        'already_exists'        => 0,
        'validation_failures'   => 0,
        'network_failures'      => 0,
        'auth_failures'         => 0,
        'other_failures'        => 0,
        'get_reconciliation_ok' => 0,
        'db_updates'            => 0,
        'unexpected_http'       => 0,
        'patient_hie_missing'   => 0,
    ];
}

function runBatch(
    GetVisitEncounterModel $readModel,
    UploadVisitEncounterController $controller,
    int $size,
    int $batchNumber
): array {
    $pending = $readModel->getPendingVisits($size);
    $batch = [
        'batch_number'          => $batchNumber,
        'batch_size'            => $size,
        'started_at'            => date('c'),
        'attempted'             => 0,
        'uploaded'              => 0,
        'already_exists'        => 0,
        'validation_failures'   => 0,
        'network_failures'      => 0,
        'auth_failures'         => 0,
        'other_failures'        => 0,
        'get_reconciliation_ok' => 0,
        'db_updates'            => 0,
        'unexpected_http'       => 0,
        'patient_hie_missing'   => 0,
        'remaining_after'       => 0,
        'safety'                => [],
        'failures'              => [],
        'processed_encount_ids' => [],
    ];

    echo "\n" . str_repeat('=', 60) . "\n";
    echo "BATCH #{$batchNumber} — size {$size}\n";
    echo str_repeat('=', 60) . "\n";

    foreach ($pending as $row) {
        $batch['attempted']++;
        $encountId = $row['encount_id'];

        if (in_array($encountId, $batch['processed_encount_ids'], true)) {
            $batch['safety'][] = "Duplicate processing detected: {$encountId}";
            continue;
        }

        echo "  {$encountId} client={$row['client_id']} upid={$row['patient_upid']}... ";
        $result = $controller->processVisit($encountId);
        $batch['processed_encount_ids'][] = $encountId;

        $httpStatus = (int) ($result['http_status'] ?? 0);
        $outcome = $result['outcome'] ?? ($result['success'] ? 'uploaded' : 'upload_failed');

        if ($httpStatus > 0 && !in_array($httpStatus, EXPECTED_HTTP, true)) {
            $batch['unexpected_http']++;
            $batch['failures'][] = failureRecord($result, 'unexpected_http');
        }

        if (($result['stage'] ?? '') === 'patient_check') {
            $batch['patient_hie_missing']++;
            echo "SKIP patient not on HIE\n";
            $batch['failures'][] = failureRecord($result, 'patient_hie_missing');
            continue;
        }

        if (($result['stage'] ?? '') === 'validate' || ($result['stage'] ?? '') === 'build') {
            $batch['validation_failures']++;
            echo "SKIP validation\n";
            $batch['failures'][] = failureRecord($result, 'validation_failed');
            continue;
        }

        if (($result['http']['curl_error'] ?? null) !== null) {
            $batch['network_failures']++;
            echo "FAIL network\n";
            $batch['failures'][] = failureRecord($result, 'network_failed');
            continue;
        }

        if ($httpStatus === 401 || $httpStatus === 403) {
            $batch['auth_failures']++;
            echo "FAIL auth\n";
            $batch['failures'][] = failureRecord($result, 'auth_failed');
            continue;
        }

        switch ($outcome) {
            case 'already_exists':
                $batch['already_exists']++;
                $batch['db_updates']++;
                echo "OK (409 exists)\n";
                break;
            case 'uploaded':
                if ($result['success']) {
                    $batch['uploaded']++;
                    $batch['db_updates']++;
                    echo "OK ({$httpStatus})\n";
                } else {
                    $batch['other_failures']++;
                    echo "FAIL (HTTP {$httpStatus})\n";
                    $batch['failures'][] = failureRecord($result, 'upload_failed');
                }
                break;
            default:
                if ($result['success']) {
                    $batch['uploaded']++;
                    $batch['db_updates']++;
                    echo "OK ({$httpStatus})\n";
                } else {
                    $batch['other_failures']++;
                    echo "FAIL\n";
                    $batch['failures'][] = failureRecord($result, $outcome);
                }
        }

        if ($result['success']) {
            $verify = $controller->verifyOnHie($encountId);
            if ($verify['found_on_hie']) {
                $batch['get_reconciliation_ok']++;
            } else {
                $batch['safety'][] = "GET reconciliation failed for {$encountId}";
            }

            if ((int) ($result['status_after'] ?? 0) !== RhieStatus::UPLOADED) {
                $batch['safety'][] = "Partial DB update: {$encountId} success but status={$result['status_after']}";
            }
        } elseif (($result['status_after'] ?? null) !== ($result['status_before'] ?? null)) {
            $batch['safety'][] = "Partial DB update on failure: {$encountId}";
        }
    }

    $batch['remaining_after'] = $readModel->countPending();
    $batch['finished_at'] = date('c');
    $batch['stop_triggered'] = evaluateStopConditions($batch);

    printBatchSummary($batch);

    return $batch;
}

function failureRecord(array $result, string $outcome): array
{
    return [
        'encount_id'        => $result['encount_id'] ?? null,
        'client_id'         => $result['client_id'] ?? null,
        'patient_upid'      => $result['patient_upid'] ?? null,
        'http_status'       => $result['http_status'] ?? null,
        'outcome'           => $outcome,
        'failure_category'  => $result['failure_category'] ?? null,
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
    echo "Patient HIE missing:    {$batch['patient_hie_missing']}\n";
    echo "Network failures:       {$batch['network_failures']}\n";
    echo "Auth failures:          {$batch['auth_failures']}\n";
    echo "GET reconciliation OK:  {$batch['get_reconciliation_ok']}\n";
    echo "DB updates:             {$batch['db_updates']}\n";
    echo "Remaining visits:       {$batch['remaining_after']}\n";

    if ($batch['stop_triggered']) {
        echo "\n⛔ STOP: {$batch['stop_triggered']}\n";
    } else {
        echo "\n✅ Batch passed safety checks\n";
    }
}

function mergeCumulative(array $cum, array $batch): array
{
    foreach (['attempted', 'uploaded', 'already_exists', 'validation_failures', 'network_failures',
              'auth_failures', 'other_failures', 'get_reconciliation_ok', 'db_updates',
              'unexpected_http', 'patient_hie_missing'] as $key) {
        $cum[$key] += $batch[$key];
    }

    return $cum;
}

function runFinalReconciliation(PDO $db, GetVisitEncounterModel $readModel, UploadVisitEncounterController $controller): array
{
    $uploadedRows = $db->query(
        "SELECT encount_id, client_id FROM encounter_main
         WHERE type = 'VISIT_ENCOUNTER' AND rhie_status = " . RhieStatus::UPLOADED . "
         ORDER BY date ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $pendingEligible = $readModel->countPending();
    $pendingAll = (int) $db->query(
        "SELECT COUNT(*) FROM encounter_main
         WHERE type = 'VISIT_ENCOUNTER' AND rhie_status = " . RhieStatus::PENDING
    )->fetchColumn();

    $duplicateUuids = $db->query(
        "SELECT encount_id, COUNT(*) AS cnt FROM encounter_main
         WHERE type = 'VISIT_ENCOUNTER'
         GROUP BY encount_id HAVING cnt > 1"
    )->fetchAll(PDO::FETCH_ASSOC);

    $report = [
        'total_visit_encounters' => (int) $db->query(
            "SELECT COUNT(*) FROM encounter_main WHERE type = 'VISIT_ENCOUNTER'"
        )->fetchColumn(),
        'total_uploaded_status_1' => count($uploadedRows),
        'pending_eligible'        => $pendingEligible,
        'pending_all'             => $pendingAll,
        'duplicate_uuids'         => $duplicateUuids,
        'hie_verified'            => 0,
        'hie_missing'             => [],
        'sample_checks'           => count($uploadedRows),
    ];

    foreach ($uploadedRows as $row) {
        $encountId = $row['encount_id'];
        $verify = $controller->verifyOnHie($encountId);
        if ($verify['found_on_hie']) {
            $report['hie_verified']++;
        } else {
            $report['hie_missing'][] = [
                'encount_id' => $encountId,
                'client_id'  => $row['client_id'],
                'http_status' => $verify['http_status'],
            ];
        }
    }

    $report['all_on_hie'] = $report['hie_missing'] === [];
    $report['no_pending_eligible'] = $pendingEligible === 0;
    $report['all_uploaded_or_excluded'] = $pendingEligible === 0;

    return $report;
}

// --- Main ---

$controller = new UploadVisitEncounterController($readModel, $writeModel, $hieClient, $logger, false);

if ($reconcileFinal) {
    $final = runFinalReconciliation($db, $readModel, $controller);
    $path = __DIR__ . '/../logs/phase3_final_reconciliation_' . date('Ymd_His') . '.json';
    file_put_contents($path, json_encode($final, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo json_encode($final, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    echo "Report: {$path}\n";
    exit($final['all_on_hie'] && $final['no_pending_eligible'] && $final['duplicate_uuids'] === [] ? 0 : 1);
}

$state = loadState();

if ($state['stopped'] ?? false) {
    echo "Rollout previously stopped: {$state['stop_reason']}\n";
    echo "Reset state file to continue.\n";
    exit(1);
}

echo "Visit Encounter Bulk Rollout\n";
echo "Pending eligible: " . $readModel->countPending() . "\n";
echo "Already uploaded (status=1): " . (int) $db->query(
    "SELECT COUNT(*) FROM encounter_main WHERE type = 'VISIT_ENCOUNTER' AND rhie_status = " . RhieStatus::UPLOADED
)->fetchColumn() . "\n";

if ($batchSizeArg === null && !$auto) {
    fwrite(STDERR, "Usage: --auto | --batch-size=N | --reconcile-final\n");
    exit(1);
}

$runBatchFn = static function (int $size) use ($readModel, $controller, &$state): bool {
    if ($readModel->countPending() === 0) {
        return false;
    }

    $actualSize = min($size, $readModel->countPending());
    $batchNumber = count($state['batches']) + 1;
    $batch = runBatch($readModel, $controller, $actualSize, $batchNumber);

    $state['batches'][] = $batch;
    $state['cumulative'] = mergeCumulative($state['cumulative'], $batch);
    $state['batch_index'] = $batchNumber;

    $reportFile = __DIR__ . '/../logs/visit_bulk_batch_' . $batchNumber . '_' . date('Ymd_His') . '.json';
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

if ($batchSizeArg !== null) {
    $runBatchFn($batchSizeArg);
} else {
    while ($readModel->countPending() > 0) {
        $idx = count($state['batches']);
        $size = $idx < count(BATCH_SEQUENCE)
            ? BATCH_SEQUENCE[$idx]
            : $readModel->countPending();

        if (!$runBatchFn($size)) {
            break;
        }
    }
}

saveState($state);

echo "\n" . str_repeat('=', 60) . "\n";
echo "CUMULATIVE SUMMARY\n";
echo json_encode($state['cumulative'], JSON_PRETTY_PRINT) . "\n";
echo "Remaining: " . $readModel->countPending() . "\n";

exit(0);
