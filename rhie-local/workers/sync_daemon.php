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
    exit(0);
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
    $liveTracker->beginCycle($cycleNumber, $config['sync_pipeline']);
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
        $cached = $cache->readCached();
        $cacheAge = null;
        if (is_array($cached) && !empty($cached['cache']['generated_at'])) {
            $ts = strtotime((string) $cached['cache']['generated_at']);
            if ($ts !== false) {
                $cacheAge = time() - $ts;
            }
        }
        // Prefer dashboard_daemon for heavy refresh; keep sync cycles snappy.
        if ($cacheAge !== null && $cacheAge <= 90) {
            $runtime->log('info', 'Dashboard cache fresh (' . $cacheAge . 's) — skip refresh');
        } else {
            $runtime->heartbeat(['phase' => 'dashboard_cache']);
            $runtime->log('info', 'Refreshing dashboard cache...');
            $cache->refresh();
            $runtime->log('info', 'Dashboard cache refreshed');
        }
    } catch (Throwable $e) {
        $runtime->log('warn', 'Dashboard cache refresh failed: ' . $e->getMessage());
    }

    $duration = round(microtime(true) - $cycleStarted, 2);
    $failed = array_filter($results, static fn ($r) => empty($r['ok']) && empty($r['skipped']));

    // Clinical uploads must not alarm the transfer-focused status when core steps succeeded.
    $softSteps = [
        'complaint', 'vital_signs', 'diagnosis',
        'lab_request', 'lab_result', 'medication', 'referral_summary',
    ];
    $blockingFailed = array_filter(
        $failed,
        static fn ($r, $name) => !in_array((string) $name, $softSteps, true),
        ARRAY_FILTER_USE_BOTH
    );
    $softFailed = array_filter(
        $failed,
        static fn ($r, $name) => in_array((string) $name, $softSteps, true),
        ARRAY_FILTER_USE_BOTH
    );

    $hiePaused = $runtime->isHiePaused();
    $displayStatus = $hiePaused
        ? 'Paused (HIE unavailable)'
        : ($cycleHadWork ? 'Cycle completed' : 'Waiting for new records');

    if (!empty($blockingFailed)) {
        $statusMessage = count($blockingFailed) . ' step(s) failed: ' . implode(', ', array_keys($blockingFailed));
        $syncState = 'failed';
    } elseif (!empty($softFailed)) {
        $statusMessage = $displayStatus . ' · clinical warn: ' . implode(', ', array_keys($softFailed));
        $syncState = 'running';
    } else {
        $statusMessage = $displayStatus;
        $syncState = 'running';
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
        'message' => $statusMessage,
    ]);

    (new RhieServiceStatus($config))->write('rhie-sync', [
        'state' => $syncState,
        'last_execution' => date('c'),
        'last_cycle_seconds' => $duration,
        'last_cycle_results' => array_map(static fn ($r) => [
            'ok' => $r['ok'],
            'skipped' => $r['skipped'],
            'no_work' => $r['no_work'] ?? false,
            'exit_code' => $r['exit_code'],
            'duration' => $r['duration'],
        ], $results),
        'message' => $statusMessage,
    ]);

    if (!empty($blockingFailed)) {
        $runtime->log('warn', count($blockingFailed) . ' pipeline step(s) failed — will retry next cycle');
    } elseif (!empty($softFailed)) {
        $runtime->log('warn', 'Clinical step(s) failed (non-blocking for transfers): ' . implode(', ', array_keys($softFailed)));
    } else {
        $runtime->log('info', "Sync cycle #{$cycleNumber} completed in {$duration}s — {$displayStatus}");
    }

    $runtime->sleepUntilNextCycle((int) $config['sync_interval_seconds']);
}

$runtime->shutdown('Sync daemon stopped');
exit(0);
