#!/usr/bin/env php
<?php
/**
 * RHIE Sync Service — continuous HC → HIE synchronization daemon.
 * Invokes existing batch scripts only; does not modify upload logic.
 *
 * Usage: php rhie-local/workers/sync_daemon.php
 */

declare(ticks=1);

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once __DIR__ . '/../lib/RhieServiceRuntime.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionTracker.php';
require_once __DIR__ . '/../lib/RhieDashboardCache.php';

$runtime = new RhieServiceRuntime('rhie-sync', 'sync');
$config = $runtime->config();
$liveTracker = new RhieLiveExecutionTracker($config);
$runtime->setLiveTracker($liveTracker);

if (!$runtime->boot()) {
    exit($runtime->bootFailCode());
}

register_shutdown_function(static function () use ($runtime): void {
    $runtime->shutdown('Process exit');
});

$pipeline = $liveTracker->enabledPipelineSteps();
$totalSteps = count($pipeline);
$cycleNumber = 0;

$runtime->log('info', 'Sync interval: ' . $config['sync_interval_seconds'] . 's');
$runtime->log('info', 'Max batch size: ' . $config['max_batch_size']);

while (!$runtime->shouldShutdown()) {
    $cycleNumber++;
    $cycleStarted = microtime(true);

    // Transfer express: when today's transfers are waiting, skip clinical/backfill and only
    // run patient→generate→visit→transfer hot path so ambulance cases leave pending faster.
    $expressNames = $config['transfer_express_pipeline'] ?? null;
    $useExpress = false;
    $hotReady = 0;
    $visitsBlocking = 0;
    $patientsBlocking = 0;
    $unstagedHot = 0;
    try {
        require_once __DIR__ . '/../lib/RhieSyncPriority.php';
        require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
        require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
        require_once __DIR__ . '/../models/GetPatientModel.php';
        require_once APP_ROOT . '/link2.php';
        $pdo = (new Database())->connect();
        if ($pdo instanceof PDO) {
            $hotSince = RhieSyncPriority::hotSinceDate();
            $ftModel = new GetFullTransferEncounterModel($pdo);
            $hotReady = $ftModel->countPendingReady($hotSince);
            $unstagedHot = $ftModel->countUnstagedHotReferrals($hotSince);
            $visitsBlocking = (new GetVisitEncounterModel($pdo))->countPendingBlockingTransfers($hotSince);
            $patientsBlocking = (new GetPatientModel($pdo))->countPendingTransferPatients($hotSince);
            // Also express when referrals exist but are "Not queued" — otherwise sync
            // idles as "Waiting for new records" while Time-to-HIE keeps climbing.
            $useExpress = is_array($expressNames) && $expressNames !== []
                && ($hotReady + $visitsBlocking + $patientsBlocking + $unstagedHot) > 0;
        }
    } catch (Throwable $e) {
        $runtime->log('warn', 'Transfer express check failed: ' . $e->getMessage());
    }

    $pipeline = $useExpress
        ? $liveTracker->enabledPipelineSteps($expressNames)
        : $liveTracker->enabledPipelineSteps();
    $totalSteps = count($pipeline);
    if ($useExpress) {
        $runtime->log(
            'info',
            "Transfer EXPRESS cycle: patients_blocking={$patientsBlocking}, visits_blocking={$visitsBlocking}, transfers_ready={$hotReady}, unstaged={$unstagedHot}"
        );
    }

    $liveTracker->beginCycle($cycleNumber, $pipeline);
    $runtime->heartbeat(['state' => 'running', 'phase' => 'cycle_start', 'cycle' => $cycleNumber]);
    $results = [];
    $cycleHadWork = false;

    foreach ($pipeline as $stepIndex => $step) {
        if ($runtime->shouldShutdown()) {
            break;
        }

        $runtime->heartbeat(['state' => 'running', 'phase' => $step['name']]);
        $result = $runtime->runBatchWithLiveProgress($step, $stepIndex, $totalSteps);
        $results[$step['name']] = $result;

        if (empty($result['skipped']) && empty($result['no_work'])) {
            $cycleHadWork = true;
        }
    }

    try {
        $cache = new RhieDashboardCache($config);
        $cache->refresh();
        $runtime->log('info', 'Dashboard cache refreshed');
    } catch (Throwable $e) {
        $runtime->log('warn', 'Dashboard cache refresh failed: ' . $e->getMessage());
    }

    $duration = round(microtime(true) - $cycleStarted, 2);
    $failed = array_filter($results, static fn ($r) => empty($r['ok']) && empty($r['skipped']));

    $hiePaused = $runtime->isHiePaused();
    $displayStatus = $hiePaused
        ? 'Paused (HIE unavailable)'
        : ($cycleHadWork ? 'Cycle completed' : 'Waiting for new records');
    if ($useExpress && !$hiePaused) {
        $displayStatus = ($cycleHadWork ? 'Transfer express cycle completed' : 'Transfer express waiting');
    }

    $liveTracker->publishLiveExecution([
        'sync_state' => $hiePaused ? 'paused' : ($cycleHadWork ? 'cycle_complete' : 'waiting'),
        'display_status' => $displayStatus,
        'overall_percent_complete' => 100,
        'percent_complete' => 100,
        'current_batch' => null,
        'current_stage' => null,
        'last_cycle_seconds' => $duration,
        'cycle_had_work' => $cycleHadWork,
        'hie_paused' => $hiePaused,
        'transfer_express' => $useExpress,
        'message' => empty($failed) ? $displayStatus : count($failed) . ' step(s) failed',
    ]);

    (new RhieServiceStatus($config))->write('rhie-sync', [
        'state' => empty($failed) ? 'running' : 'failed',
        'last_execution' => date('c'),
        'last_cycle_seconds' => $duration,
        'last_cycle_results' => array_map(static fn ($r) => [
            'ok' => $r['ok'],
            'skipped' => $r['skipped'],
            'no_work' => $r['no_work'] ?? false,
            'exit_code' => $r['exit_code'],
            'duration' => $r['duration'],
        ], $results),
        'message' => empty($failed) ? $displayStatus : count($failed) . ' step(s) failed',
    ]);

    if (!empty($failed)) {
        $runtime->log('warn', count($failed) . ' pipeline step(s) failed — will retry next cycle');
    } else {
        $runtime->log('info', "Sync cycle #{$cycleNumber} completed in {$duration}s — {$displayStatus}");
    }

    $sleepSeconds = (int) $config['sync_interval_seconds'];
    $hotSleep = (int) ($config['hot_sync_interval_seconds'] ?? 15);
    $hotWaiting = $hotReady + $visitsBlocking + $patientsBlocking + $unstagedHot;
    if ($hotWaiting > 0) {
        $sleepSeconds = min($sleepSeconds, max(10, $hotSleep));
        $runtime->log(
            'info',
            "Hot ASAP: {$patientsBlocking} patient(s), {$visitsBlocking} visit(s), {$hotReady} transfer(s), {$unstagedHot} unstaged — next cycle in {$sleepSeconds}s"
        );
    }

    $runtime->sleepUntilNextCycle($sleepSeconds);
}

$runtime->shutdown('Sync daemon stopped');
exit(0);
