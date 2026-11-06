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
        if (is_dir($this->config['state_dir'])) {
            self::shareWithWeb($this->config['state_dir']);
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
            $status = $this->defaultStatus($serviceName);
            $dir = dirname($path);
            if (is_dir($dir) && (!is_readable($dir) || !is_executable($dir))) {
                $status['message'] = 'Status folder is not readable by the web server';
            } elseif (is_file($path)) {
                $status['message'] = 'Status file is not readable by the web server';
            } else {
                $status['message'] = 'Service is not running';
            }
            return $status;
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

        // Web user often cannot posix_kill other users' PIDs; fall back to fresh heartbeat.
        if (!$alive) {
            $hb = $status['last_heartbeat'] ?? $status['updated_at'] ?? null;
            if (is_string($hb) && $hb !== '') {
                $ts = strtotime($hb);
                if ($ts !== false && (time() - $ts) <= 180) {
                    $alive = true;
                }
            }
        }

        if ($alive) {
            $status['process_alive'] = true;
            if (($status['state'] ?? '') === 'stopped' && $pid > 0) {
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

    /** Leave logs and status files readable by the web server, even when the daemon umask is private. */
    public static function shareWithWeb(string $path): void
    {
        if (is_dir($path)) {
            @chmod($path, 0755);
            return;
        }
        if (is_file($path)) {
            @chmod($path, 0644);
        }
    }

    private function pidAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        // Prefer /proc: posix_kill(0) fails with EPERM for PIDs owned by another
        // user (systemd service vs Apache), which looks like "dead" in the UI.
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
}
