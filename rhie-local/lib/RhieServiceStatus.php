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
        self::shareWithWeb($path);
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
        $alive = $pid > 0 && $this->pidAlive($pid);
        $via = $alive ? 'pid' : null;

        // Status JSON can be missing after a reboot or stale after a worker restart.
        // On Linux, systemd is authoritative and is readable by the web process.
        $systemd = $this->readSystemdStatus((string) ($status['service'] ?? ''));
        if (!empty($systemd['active'])) {
            $alive = true;
            $via = 'systemd';
            if (!empty($systemd['pid'])) {
                $status['pid'] = (int) $systemd['pid'];
            }
        }

        // Apache often cannot see /proc for systemd workers — use fresh heartbeat.
        // Long generate batches can exceed 3 minutes; keep "alive" for 10 minutes of heartbeats.
        if (!$alive) {
            $hb = $status['last_heartbeat'] ?? $status['updated_at'] ?? null;
            if (is_string($hb) && $hb !== '') {
                $ts = strtotime($hb);
                if ($ts !== false && (time() - $ts) <= 600) {
                    $alive = true;
                    $via = 'heartbeat';
                }
            }
        }

        if ($alive) {
            $status['process_alive'] = true;
            $status['alive_via'] = $via;
            if (($status['state'] ?? '') === 'stopped' || ($status['state'] ?? '') === '') {
                $status['state'] = 'running';
            }
            if (!empty($status['started_at'])) {
                $started = strtotime((string) $status['started_at']);
                if ($started !== false) {
                    $status['uptime_seconds'] = time() - $started;
                }
            } elseif (!empty($status['last_heartbeat'])) {
                // Keep existing uptime_seconds if daemon wrote it; else leave null
            }
        } else {
            $status['process_alive'] = false;
            $status['alive_via'] = null;
            if (($status['state'] ?? '') === 'running') {
                $status['state'] = 'stopped';
            }
        }

        return $status;
    }

    private function readSystemdStatus(string $serviceName): array
    {
        if ($serviceName === '' || !is_dir('/run/systemd/system') || !function_exists('exec')) {
            return ['active' => false, 'pid' => 0];
        }

        $unit = preg_match('/^rhie-(sync|health|monitor|dashboard)$/', $serviceName)
            ? $serviceName . '.service'
            : '';
        if ($unit === '') {
            return ['active' => false, 'pid' => 0];
        }

        $lines = [];
        @exec('systemctl show ' . escapeshellarg($unit) . ' --property=ActiveState,MainPID --no-pager 2>/dev/null', $lines);

        $values = [];
        foreach ($lines as $line) {
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $values[$parts[0]] = trim($parts[1]);
            }
        }

        return [
            'active' => ($values['ActiveState'] ?? '') === 'active',
            'pid' => (int) ($values['MainPID'] ?? 0),
        ];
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

    /**
     * Make status/live JSON readable by Apache after daemon writes (umask 0022 → 0644/0755).
     */
    public static function shareWithWeb(string $path): void
    {
        if ($path === '' || !file_exists($path)) {
            return;
        }
        if (is_dir($path)) {
            @chmod($path, 0755);
            return;
        }
        @chmod($path, 0644);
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
