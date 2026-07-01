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
require_once __DIR__ . '/../lib/RhieDashboardCache.php';

$runtime = new RhieServiceRuntime('rhie-sync', 'sync');
$config = $runtime->config();

if (!$runtime->boot()) {
    exit(0);
}

register_shutdown_function(static function () use ($runtime): void {
    $runtime->shutdown('Process exit');
});

$runtime->log('info', 'Sync interval: ' . $config['sync_interval_seconds'] . 's');
$runtime->log('info', 'Max batch size: ' . $config['max_batch_size']);

while (!$runtime->shouldShutdown()) {
    $cycleStarted = microtime(true);
    $runtime->heartbeat(['state' => 'running', 'phase' => 'cycle_start']);
    $results = [];

    foreach ($config['sync_pipeline'] as $step) {
        if ($runtime->shouldShutdown()) {
            break;
        }

        $runtime->heartbeat(['state' => 'running', 'phase' => $step['name']]);
        $results[$step['name']] = $runtime->runBatch($step);
    }

    // Dashboard cache refresh at end of each sync cycle
    try {
        $cache = new RhieDashboardCache($config);
        $cache->refresh();
        $runtime->log('info', 'Dashboard cache refreshed');
    } catch (Throwable $e) {
        $runtime->log('warn', 'Dashboard cache refresh failed: ' . $e->getMessage());
    }

    $duration = round(microtime(true) - $cycleStarted, 2);
    $failed = array_filter($results, static fn ($r) => empty($r['ok']) && empty($r['skipped']));

    (new RhieServiceStatus($config))->write('rhie-sync', [
        'state' => empty($failed) ? 'running' : 'failed',
        'last_execution' => date('c'),
        'last_cycle_seconds' => $duration,
        'last_cycle_results' => array_map(static fn ($r) => [
            'ok' => $r['ok'],
            'skipped' => $r['skipped'],
            'exit_code' => $r['exit_code'],
            'duration' => $r['duration'],
        ], $results),
        'message' => empty($failed) ? 'Cycle completed' : count($failed) . ' step(s) failed',
    ]);

    if (!empty($failed)) {
        $runtime->log('warn', count($failed) . ' pipeline step(s) failed — will retry next cycle');
    } else {
        $runtime->log('info', "Sync cycle completed in {$duration}s");
    }

    $runtime->sleepUntilNextCycle((int) $config['sync_interval_seconds']);
}

$runtime->shutdown('Sync daemon stopped');
exit(0);
