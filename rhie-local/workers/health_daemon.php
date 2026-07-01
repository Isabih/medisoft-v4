#!/usr/bin/env php
<?php
/**
 * RHIE Health Service — DB/HIE/disk/memory/worker probes.
 *
 * Usage: php rhie-local/workers/health_daemon.php
 */

declare(ticks=1);

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/DashboardHealthChecker.php';
require_once __DIR__ . '/../lib/RhieServiceRuntime.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';

$runtime = new RhieServiceRuntime('rhie-health', 'health');
$config = $runtime->config();

if (!$runtime->boot()) {
    exit(0);
}

register_shutdown_function(static function () use ($runtime): void {
    $runtime->shutdown('Process exit');
});

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$checker = new DashboardHealthChecker($db, $hieConfig);
$statusWriter = new RhieServiceStatus($config);
$healthFile = rtrim($config['state_dir'], '/') . '/health.json';

while (!$runtime->shouldShutdown()) {
    $started = microtime(true);

    try {
        $system = $checker->getSystemHealth();
        $hie = $checker->checkHieConnectivity();
        $batch = $checker->getBatchEngineStatus();

        $payload = [
            'checked_at' => date('c'),
            'system_health' => $system,
            'hie' => $hie,
            'batch_engine' => $batch,
        ];
        file_put_contents($healthFile, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

        $hieOk = !empty($hie['reachable']) && !empty($hie['authenticated']);
        if ($hieOk) {
            if (is_file($config['hie_pause_flag'])) {
                @unlink($config['hie_pause_flag']);
            }
        } else {
            $reason = !empty($hie['authenticated']) === false && !empty($hie['reachable'])
                ? 'HIE authentication failed — uploads paused'
                : 'HIE unreachable — uploads paused';
            file_put_contents($config['hie_pause_flag'], $reason . ' @ ' . date('c'));
            $runtime->log('warn', $reason);
        }

        $statusWriter->write('rhie-health', [
            'state' => 'running',
            'last_execution' => date('c'),
            'message' => $hieOk ? 'All probes OK' : 'HIE degraded',
            'hie_status' => $hie['connection_status'] ?? 'unknown',
        ]);
        $runtime->heartbeat(['phase' => 'probe']);
    } catch (Throwable $e) {
        $runtime->markFailed($e->getMessage());
        file_put_contents($config['hie_pause_flag'], 'Health check error: ' . $e->getMessage());
    }

    $elapsed = round(microtime(true) - $started, 2);
    $runtime->log('info', "Health check completed in {$elapsed}s");
    $runtime->sleepUntilNextCycle((int) $config['health_check_interval']);
}

$runtime->shutdown('Health daemon stopped');
exit(0);
