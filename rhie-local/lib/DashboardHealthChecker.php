<?php

require_once __DIR__ . '/RhieHieClient.php';

/**
 * System and HIE health probes for the operations dashboard (read-only).
 */
final class DashboardHealthChecker
{
    private PDO $db;
    private array $hieConfig;
    private array $batchConfig;

    public function __construct(PDO $db, array $hieConfig, ?array $batchConfig = null)
    {
        $this->db = $db;
        $this->hieConfig = $hieConfig;
        $this->batchConfig = $batchConfig ?? require dirname(__DIR__) . '/config/batch_config.php';
    }

    /**
     * @return array<string, mixed>
     */
    public function checkHieConnectivity(): array
    {
        $started = microtime(true);
        $client = new RhieHieClient($this->hieConfig);

        // Lightweight probe — search encounters with minimal page size
        $result = $client->request('GET', '/shr/Encounter?page=1&size=1');
        $latencyMs = round((microtime(true) - $started) * 1000, 1);

        $httpStatus = (int) ($result['http_status'] ?? 0);
        $curlOk = ($result['curl_error'] ?? null) === null;
        $reachable = $curlOk && $httpStatus > 0;
        $authOk = !in_array($httpStatus, [401, 403], true);

        $connectionStatus = 'offline';
        if ($reachable && $authOk) {
            $connectionStatus = $latencyMs > 2000 ? 'slow' : 'connected';
        } elseif ($reachable && !$authOk) {
            $connectionStatus = 'auth_failed';
        } elseif ($curlOk && $latencyMs > 0 && $httpStatus === 0) {
            $connectionStatus = 'slow';
        }

        return [
            'reachable'           => $reachable,
            'authenticated'       => $authOk,
            'http_status'         => $httpStatus,
            'latency_ms'          => $latencyMs,
            'last_response_ms'    => (float) ($result['processing_ms'] ?? $latencyMs),
            'avg_response_ms'     => (float) ($result['processing_ms'] ?? $latencyMs),
            'connection_status'   => $connectionStatus,
            'curl_error'          => $result['curl_error'] ?? null,
            'endpoint'            => $this->hieConfig['base_url'] . '/shr/Encounter',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSystemHealth(): array
    {
        $hie = $this->checkHieConnectivity();

        return [
            'api_reachable'    => $this->healthCard($hie['reachable'], $hie['latency_ms'] > 2000),
            'authentication'   => $this->healthCard($hie['authenticated']),
            'database'         => $this->healthCard($this->checkDatabase()),
            'worker_status'    => $this->getWorkerStatus(),
            'cron_status'      => $this->getCronStatus(),
            'disk_space'       => $this->getDiskHealth(),
            'memory'           => $this->getMemoryHealth(),
            'cpu'              => ['status' => 'green', 'label' => 'CPU', 'value' => 'N/A (shared host)'],
            'network'          => $this->healthCard($hie['reachable'] && ($hie['curl_error'] ?? null) === null, $hie['latency_ms'] > 2000),
            'hie'              => $hie,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getBatchEngineStatus(): array
    {
        $locks = [];
        $running = 0;
        $lockNames = ['rhie_master_batch', 'master_batch', 'client_registry_batch', 'upload_visit_encounters_batch'];

        foreach ($lockNames as $name) {
            $path = rtrim($this->batchConfig['lock_dir'], '/') . '/' . $name . '.lock';
            if (!is_readable($path)) {
                continue;
            }
            $raw = trim((string) file_get_contents($path));
            $meta = json_decode($raw, true);
            $alive = is_array($meta) && !empty($meta['pid']) && $this->pidAlive((int) $meta['pid']);
            if ($alive) {
                $running++;
                $locks[] = ['name' => $name, 'started_at' => $meta['started_at'] ?? null, 'pid' => $meta['pid']];
            }
        }

        $statusFile = $this->batchConfig['status_file'];
        $lastRun = null;
        $failed = false;
        if (is_readable($statusFile)) {
            $data = json_decode((string) file_get_contents($statusFile), true) ?: [];
            $lastRun = $data['updated_at'] ?? null;
            foreach ($data as $channel => $run) {
                if (is_array($run) && !empty($run['alert'])) {
                    $failed = true;
                }
            }
        }

        return [
            'running'  => $running,
            'idle'     => $running === 0 ? 1 : 0,
            'failed'   => $failed ? 1 : 0,
            'locks'    => $locks,
            'last_run' => $lastRun,
            'state'    => $running > 0 ? 'running' : ($failed ? 'failed' : 'idle'),
        ];
    }

    private function checkDatabase(): bool
    {
        try {
            $this->db->query('SELECT 1');

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getWorkerStatus(): array
    {
        $batch = $this->getBatchEngineStatus();
        $status = 'green';
        if ($batch['failed'] > 0) {
            $status = 'red';
        } elseif ($batch['running'] > 0) {
            $status = 'yellow';
        }

        return [
            'status' => $status,
            'label'  => 'Worker Status',
            'value'  => $batch['running'] > 0 ? 'Running (' . $batch['running'] . ')' : 'Idle',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getCronStatus(): array
    {
        $statusFile = $this->batchConfig['status_file'];
        $status = 'yellow';
        $value = 'Unknown';

        if (is_readable($statusFile)) {
            $data = json_decode((string) file_get_contents($statusFile), true) ?: [];
            $updated = $data['updated_at'] ?? null;
            if ($updated !== null) {
                $age = time() - strtotime($updated);
                $interval = ((int) $this->batchConfig['recommended_cron_minutes']) * 60;
                if ($age <= $interval * 2) {
                    $status = 'green';
                    $value = 'Last run ' . $this->humanAge($age) . ' ago';
                } else {
                    $status = 'red';
                    $value = 'Stale — ' . $this->humanAge($age) . ' ago';
                }
            }
        }

        return ['status' => $status, 'label' => 'Cron Status', 'value' => $value];
    }

    /**
     * @return array<string, mixed>
     */
    private function getDiskHealth(): array
    {
        $logDir = $this->batchConfig['log_dir'];
        $free = @disk_free_space($logDir);
        $total = @disk_total_space($logDir);

        if ($free === false || $total === false || $total <= 0) {
            return ['status' => 'yellow', 'label' => 'Disk Space', 'value' => 'Unknown'];
        }

        $pct = round($free / $total * 100, 1);
        $status = $pct > 20 ? 'green' : ($pct > 10 ? 'yellow' : 'red');

        return [
            'status' => $status,
            'label'  => 'Disk Space',
            'value'  => $pct . '% free (' . $this->formatBytes($free) . ')',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getMemoryHealth(): array
    {
        $used = memory_get_usage(true);
        $limit = ini_get('memory_limit');
        $limitBytes = $this->parseMemoryLimit($limit);
        $pct = $limitBytes > 0 ? round($used / $limitBytes * 100, 1) : 0;
        $status = $pct < 70 ? 'green' : ($pct < 90 ? 'yellow' : 'red');

        return [
            'status' => $status,
            'label'  => 'Memory',
            'value'  => $this->formatBytes($used) . ' / ' . $limit . " ({$pct}%)",
        ];
    }

    /**
     * @return array{status: string, label: string, value: string}
     */
    private function healthCard(bool $ok, bool $warn = false): array
    {
        $status = $ok ? ($warn ? 'yellow' : 'green') : 'red';

        return [
            'status' => $status,
            'label'  => '',
            'value'  => $ok ? ($warn ? 'Slow' : 'OK') : 'Failed',
        ];
    }

    private function pidAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        if (@is_dir('/proc/' . $pid)) {
            return true;
        }
        if (function_exists('posix_kill') && @posix_kill($pid, 0)) {
            return true;
        }
        if (!is_dir('/proc')) {
            $out = [];
            $code = 1;
            @exec('ps -p ' . $pid . ' -o pid= 2>/dev/null', $out, $code);
            return $code === 0 && trim(implode('', $out)) !== '';
        }

        return false;
    }

    private function humanAge(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return round($seconds / 60) . 'm';
        }

        return round($seconds / 3600, 1) . 'h';
    }

    private function formatBytes(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 1) . ' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        return round($bytes / 1024, 1) . ' KB';
    }

    private function parseMemoryLimit(string $limit): int
    {
        $limit = trim($limit);
        if ($limit === '-1') {
            return PHP_INT_MAX;
        }
        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;

        return match ($unit) {
            'g' => $value * 1073741824,
            'm' => $value * 1048576,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
