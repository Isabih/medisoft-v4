<?php

/**
 * Persists systemd worker status for dashboard and ops scripts (read/write JSON).
 */
final class RhieServiceStatus
{
    private array $config;

    /** @var list<string> */
    public const SERVICE_NAMES = [
        'rhie-sync',
        'rhie-health',
        'rhie-monitor',
        'rhie-dashboard',
    ];

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        if (!is_dir($this->config['state_dir'])) {
            mkdir($this->config['state_dir'], 0755, true);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public function write(string $serviceName, array $data): void
    {
        $path = $this->pathFor($serviceName);
        $existing = $this->read($serviceName);
        $merged = array_merge($existing, $data, [
            'service' => $serviceName,
            'updated_at' => date('c'),
        ]);
        file_put_contents($path, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    /**
     * @return array<string, mixed>
     */
    public function read(string $serviceName): array
    {
        $path = $this->pathFor($serviceName);
        if (!is_readable($path)) {
            return $this->defaultStatus($serviceName);
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return $this->defaultStatus($serviceName);
        }

        return array_merge($this->defaultStatus($serviceName), $data);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readAll(): array
    {
        $services = [];
        foreach (self::SERVICE_NAMES as $name) {
            $services[] = $this->enrichWithProcessInfo($this->read($name));
        }
        return $services;
    }

    /**
     * @return array<string, mixed>
     */
    private function enrichWithProcessInfo(array $status): array
    {
        $pid = isset($status['pid']) ? (int) $status['pid'] : 0;
        if ($pid > 0 && $this->pidAlive($pid)) {
            $status['process_alive'] = true;
            // Do not downgrade a live process to "stopped" (common when Apache
            // and systemd use different users — posix_kill(0) can return EPERM).
            if (($status['state'] ?? '') === 'stopped' || ($status['state'] ?? '') === '') {
                $status['state'] = 'running';
            }
            if (!empty($status['started_at'])) {
                $started = strtotime((string) $status['started_at']);
                if ($started !== false) {
                    $status['uptime_seconds'] = time() - $started;
                }
            }
        } else {
            $status['process_alive'] = false;
            if (($status['state'] ?? '') === 'running') {
                $status['state'] = 'stopped';
            }
        }

        return $status;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultStatus(string $serviceName): array
    {
        return [
            'service' => $serviceName,
            'state' => 'stopped',
            'pid' => null,
            'started_at' => null,
            'last_execution' => null,
            'next_execution' => null,
            'memory_mb' => null,
            'cpu_pct' => null,
            'uptime_seconds' => null,
            'message' => 'No status recorded',
            'updated_at' => null,
        ];
    }

    private function pathFor(string $serviceName): string
    {
        return rtrim($this->config['state_dir'], '/') . '/' . $serviceName . '.json';
    }

    private function pidAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        // /proc is authoritative on Linux even when we cannot signal another user's PID
        if (is_dir('/proc/' . $pid)) {
            return true;
        }
        if (function_exists('posix_kill') && @posix_kill($pid, 0)) {
            return true;
        }
        // macOS / no /proc
        if (!is_dir('/proc')) {
            $out = [];
            $code = 1;
            @exec('ps -p ' . $pid . ' -o pid= 2>/dev/null', $out, $code);
            return $code === 0 && trim(implode('', $out)) !== '';
        }

        return false;
    }
}
