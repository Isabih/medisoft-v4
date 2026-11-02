#!/usr/bin/env php
<?php
/**
 * RHIE Dashboard Service — refreshes cached metrics; optionally serves HTTP.
 *
 * Usage: php rhie-local/workers/dashboard_daemon.php
 */

declare(ticks=1);

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieServiceRuntime.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieDashboardCache.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionTracker.php';

$runtime = new RhieServiceRuntime('rhie-dashboard', 'dashboard');
$config = $runtime->config();
$liveTracker = new RhieLiveExecutionTracker($config);

if (!$runtime->boot()) {
    exit(0);
}

register_shutdown_function(static function () use ($runtime): void {
    $runtime->shutdown('Process exit');
});

$cache = new RhieDashboardCache($config);
$statusWriter = new RhieServiceStatus($config);
$httpPid = null;

if (!empty($config['dashboard_serve'])) {
    $host = $config['dashboard_host'];
    $port = $config['dashboard_port'];
    $docRoot = dirname(__DIR__);
    $cmd = sprintf(
        '%s -S %s:%d -t %s > /dev/null 2>&1 & echo $!',
        escapeshellarg($config['php_binary']),
        escapeshellarg($host),
        $port,
        escapeshellarg($docRoot)
    );
    $httpPid = (int) trim((string) shell_exec($cmd));
    $runtime->log('info', "Dashboard HTTP server on {$host}:{$port} (pid {$httpPid})");
}

while (!$runtime->shouldShutdown()) {
    $started = microtime(true);

    try {
        $db = (new Database())->connect();
        $hieConfig = require __DIR__ . '/../config/hie_client.php';
        $cache->refresh($db, $hieConfig);

        $statusWriter->write('rhie-dashboard', [
            'state' => 'running',
            'last_execution' => date('c'),
            'message' => 'Cache refreshed',
            'http_pid' => $httpPid,
            'http_url' => !empty($config['dashboard_serve'])
                ? 'http://' . $config['dashboard_host'] . ':' . $config['dashboard_port'] . '/ops-dashboard.php'
                : null,
        ]);
        $runtime->heartbeat(['phase' => 'refresh']);
        $liveTracker->publishWorker('rhie-dashboard', [
            'state' => 'running',
            'phase' => 'cache_refresh',
            'display_status' => 'Refreshing dashboard cache',
        ]);
    } catch (Throwable $e) {
        $runtime->markFailed($e->getMessage());
    }

    $elapsed = round(microtime(true) - $started, 2);
    $runtime->log('info', "Dashboard refresh completed in {$elapsed}s");
    $liveTracker->publishWorker('rhie-dashboard', [
        'state' => 'running',
        'phase' => 'sleep',
        'display_status' => 'Waiting for next cache refresh',
        'next_in_seconds' => (int) $config['dashboard_refresh_interval'],
    ]);
    $runtime->sleepUntilNextCycle((int) $config['dashboard_refresh_interval']);
}

if ($httpPid > 0 && function_exists('posix_kill')) {
    @posix_kill($httpPid, SIGTERM);
}

$runtime->shutdown('Dashboard daemon stopped');
exit(0);
