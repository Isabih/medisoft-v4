<?php

require_once __DIR__ . '/DashboardLogReader.php';

/**
 * Monitors upload queue, failures, retries, and batch health (read-only on business data).
 */
final class RhieServiceMonitor
{
    private array $config;
    private DashboardLogReader $logs;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        $this->logs = new DashboardLogReader();
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        $stats = $this->logs->getUploadStatistics();
        $errors = $this->logs->readErrors(20);
        $recent = $this->logs->readRecentUploads(30);
        $batchHistory = $this->logs->getBatchHistory();

        $failedRecent = array_filter($recent, static fn ($r) => ($r['outcome'] ?? '') === 'failed' || ($r['status'] ?? '') === 'failed');
        $retryQueue = array_filter($recent, static fn ($r) => !empty($r['retryable']));

        $longRunning = array_filter($batchHistory, static function ($b) {
            $duration = (float) ($b['duration_seconds'] ?? 0);
            return $duration > 480;
        });

        $alerts = $this->buildAlerts($stats, $errors, $failedRecent, $longRunning);

        return [
            'collected_at' => date('c'),
            'queue' => [
                'recent_uploads' => count($recent),
                'failed_recent' => count($failedRecent),
                'retry_queue' => count($retryQueue),
            ],
            'statistics' => $stats,
            'long_running_batches' => array_values($longRunning),
            'recent_errors' => array_slice($errors, 0, 10),
            'alerts' => $alerts,
            'alert_count' => count($alerts),
        ];
    }

    public function persistAlerts(array $report): void
    {
        $payload = [
            'updated_at' => date('c'),
            'alert_count' => $report['alert_count'] ?? 0,
            'alerts' => $report['alerts'] ?? [],
            'queue' => $report['queue'] ?? [],
        ];
        file_put_contents(
            $this->config['alerts_file'],
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    /**
     * @param array<string, mixed> $stats
     * @param list<array<string, mixed>> $errors
     * @param array<int, array<string, mixed>> $failedRecent
     * @param array<int, array<string, mixed>> $longRunning
     * @return list<array<string, mixed>>
     */
    private function buildAlerts(array $stats, array $errors, array $failedRecent, array $longRunning): array
    {
        $alerts = [];

        if (($stats['failed'] ?? 0) > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'upload_failures',
                'message' => (int) $stats['failed'] . ' failed uploads in recent window',
                'at' => date('c'),
            ];
        }

        if (count($failedRecent) >= 5) {
            $alerts[] = [
                'severity' => 'critical',
                'code' => 'failure_spike',
                'message' => count($failedRecent) . ' failures in last 30 uploads',
                'at' => date('c'),
            ];
        }

        if (count($longRunning) > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'long_running_batch',
                'message' => count($longRunning) . ' batch run(s) exceeded 8 minutes',
                'at' => date('c'),
            ];
        }

        if (is_readable($this->config['hie_pause_flag'])) {
            $alerts[] = [
                'severity' => 'info',
                'code' => 'hie_paused',
                'message' => trim((string) file_get_contents($this->config['hie_pause_flag'])),
                'at' => date('c'),
            ];
        }

        foreach (array_slice($errors, 0, 3) as $err) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'recent_error',
                'message' => ($err['message'] ?? $err['error'] ?? 'Unknown error'),
                'at' => $err['timestamp'] ?? date('c'),
            ];
        }

        return $alerts;
    }
}
