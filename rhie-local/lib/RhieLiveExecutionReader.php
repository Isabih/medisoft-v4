<?php

require_once __DIR__ . '/RhieLiveExecutionTracker.php';
require_once __DIR__ . '/RhieServiceStatus.php';

/**
 * Read-only aggregator for live execution dashboard panel.
 */
final class RhieLiveExecutionReader
{
    private RhieLiveExecutionTracker $tracker;
    private RhieServiceStatus $serviceStatus;
    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        $this->tracker = new RhieLiveExecutionTracker($this->config);
        $this->serviceStatus = new RhieServiceStatus($this->config);
    }

    /**
     * @param array<string, mixed>|null $databaseTotals from DashboardMetricsModel overview
     * @return array<string, mixed>
     */
    public function getLivePanel(?array $databaseTotals = null): array
    {
        $execution = $this->tracker->readLiveExecution();
        $workersSnap = $this->tracker->readWorkersSnapshot();
        $services = $this->serviceStatus->readAll();

        $hiePaused = is_readable($this->config['hie_pause_flag']);
        if ($hiePaused && ($execution['sync_state'] ?? '') === 'waiting') {
            $execution['sync_state'] = 'paused';
            $execution['display_status'] = 'Paused (HIE unavailable)';
        }

        $heartbeatAge = $this->secondsSince($execution['heartbeat_at'] ?? null);
        $isStale = $heartbeatAge !== null && $heartbeatAge > 120;

        return [
            'live_execution' => $execution,
            'workers' => $workersSnap['workers'] ?? [],
            'services' => $services,
            'database_totals' => $databaseTotals,
            'meta' => [
                'generated_at' => date('c'),
                'heartbeat_age_seconds' => $heartbeatAge,
                'is_stale' => $isStale,
                'hie_paused' => $hiePaused,
                'poll_interval_seconds' => (int) ($this->config['live_poll_interval_seconds'] ?? 3),
            ],
        ];
    }

    private function secondsSince(?string $iso): ?int
    {
        if ($iso === null || $iso === '') {
            return null;
        }
        $ts = strtotime($iso);
        if ($ts === false) {
            return null;
        }

        return time() - $ts;
    }
}
