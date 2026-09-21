<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

define('APP_ROOT', realpath(__DIR__ . '/../../'));
define('RHIE_BATCH_DIRECT', true);

require_once __DIR__ . '/batch_helpers.php';

$config = rhieBatchConfig();

if (!rhieBatchAcquireLock($config['master_lock_name'])) {
    exit(0);
}

$startedAt = rhieBatchInitRuntime('master_batch');
$totalFailed = 0;

/**
 * Pipeline order — each stage must complete before the next resource type is uploaded.
 * Business rule: all upload batches INNER JOIN referral (referred patients only).
 */
$batches = [
    __DIR__ . '/client_registry_batch.php',        // Phase 2: Patient Registry
    __DIR__ . '/generate_encounters_batch.php',    // Phase 1: Encounter generation
    __DIR__ . '/upload_visit_encounters_batch.php', // Phase 3: Visit Encounter
];

if (!empty($config['enable_transfer_batch'])) {
    $batches[] = __DIR__ . '/upload_visit_ref_encounters_batch.php'; // Phase 4: legacy E_TRANSFER
}

// Phase 10: complete referral package (create if new id, update if same Encounter UUID)
$batches[] = __DIR__ . '/upload_full_transfer_encounters_batch.php';

$batches[] = __DIR__ . '/upload_observations_batch.php'; // Phases 5–9: Observations

define('RHIE_BATCH_CHILD', true);

foreach ($batches as $batch) {
    if (rhieBatchShouldStop()) {
        rhieBatchLog('Stopping master_batch before ' . basename($batch));
        break;
    }

    $batchStarted = microtime(true);
    rhieBatchLog('Running ' . basename($batch));

    try {
        include $batch;
        $duration = round(microtime(true) - $batchStarted, 2);
        rhieBatchLog('Finished ' . basename($batch) . " in {$duration}s");
        rhieBatchRecordStageMetric(basename($batch), 1, 0, ['duration_seconds' => $duration]);
    } catch (Throwable $e) {
        rhieBatchLog('ERROR in ' . basename($batch) . ': ' . $e->getMessage());
        rhieBatchRecordStageMetric(basename($batch), 0, 1, ['error' => $e->getMessage()]);
        $totalFailed++;
        break;
    }
}

rhieBatchWriteStatus([
    'channel' => 'master_batch',
    'started_at' => $GLOBALS['rhie_batch_started_iso'] ?? date('c'),
    'processed_stages' => count($batches) - $totalFailed,
    'failed_stages' => $totalFailed,
]);

rhieBatchFinish($startedAt, 'master_batch');
