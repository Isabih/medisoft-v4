#!/usr/bin/env php
<?php
/**
 * RHIE Monitor Service — queue, failures, retries, alerts.
 *
 * Usage: php rhie-local/workers/monitor_daemon.php
 */

declare(ticks=1);

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once __DIR__ . '/../lib/RhieServiceRuntime.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieServiceMonitor.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionTracker.php';

$runtime = new RhieServiceRuntime('rhie-monitor', 'monitor');
$config = $runtime->config();
$liveTracker = new RhieLiveExecutionTracker($config);

if (!$runtime->boot()) {
    exit(0);
}

register_shutdown_function(static function () use ($runtime): void {
    $runtime->shutdown('Process exit');
});

$monitor = new RhieServiceMonitor($config);
$statusWriter = new RhieServiceStatus($config);

while (!$runtime->shouldShutdown()) {
    $started = microtime(true);

    try {
        $report = $monitor->collect();
        $monitor->persistAlerts($report);

        $statusWriter->write('rhie-monitor', [
            'state' => ($report['alert_count'] ?? 0) > 0 ? 'failed' : 'running',
            'last_execution' => date('c'),
            'alert_count' => $report['alert_count'] ?? 0,
            'message' => ($report['alert_count'] ?? 0) . ' active alert(s)',
        ]);

        if (($report['alert_count'] ?? 0) > 0) {
            foreach ($report['alerts'] as $alert) {
                $runtime->log('warn', '[' . ($alert['code'] ?? 'alert') . '] ' . ($alert['message'] ?? ''));
            }
        }

        $runtime->heartbeat(['phase' => 'monitor']);
        $liveTracker->publishWorker('rhie-monitor', [
            'state' => ($report['alert_count'] ?? 0) > 0 ? 'failed' : 'running',
            'phase' => 'monitor',
            'display_status' => ($report['alert_count'] ?? 0) . ' alert(s)',
            'alert_count' => $report['alert_count'] ?? 0,
            'failed_recent' => $report['queue']['failed_recent'] ?? null,
        ]);
    } catch (Throwable $e) {
        $runtime->markFailed($e->getMessage());
    }

    $elapsed = round(microtime(true) - $started, 2);
    $runtime->log('info', "Monitor cycle completed in {$elapsed}s");
    $liveTracker->publishWorker('rhie-monitor', [
        'state' => 'running',
        'phase' => 'sleep',
        'display_status' => 'Waiting for next monitor cycle',
        'next_in_seconds' => (int) $config['monitor_interval'],
    ]);
    $runtime->sleepUntilNextCycle((int) $config['monitor_interval']);
}

$runtime->shutdown('Monitor daemon stopped');
exit(0);
