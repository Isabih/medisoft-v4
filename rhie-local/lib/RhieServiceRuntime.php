<?php

/**
 * Production service runtime — locks, PID files, logging, graceful shutdown.
 * Does not modify upload/batch business logic.
 */
final class RhieServiceRuntime
{
    private array $config;
    private string $serviceName;
    private string $logChannel;
    /** @var resource|null */
    private $lockHandle = null;
    private bool $shutdownRequested = false;
    private float $startedAt;
    private ?RhieServiceStatus $status = null;
    private ?RhieLiveExecutionTracker $liveTracker = null;

    private int $bootFailCode = 0;

    public function __construct(string $serviceName, string $logChannel, ?array $config = null)
    {
        $this->serviceName = $serviceName;
        $this->logChannel = $logChannel;
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        $this->startedAt = microtime(true);
        $this->ensureDirectories();
        $this->status = new RhieServiceStatus($this->config);
    }

    /** Exit code for failed boot(): 0 = duplicate instance, 1 = hard failure */
    public function bootFailCode(): int
    {
        return $this->bootFailCode;
    }

    public function setLiveTracker(?RhieLiveExecutionTracker $tracker): void
    {
        $this->liveTracker = $tracker;
    }

    public function liveTracker(): ?RhieLiveExecutionTracker
    {
        return $this->liveTracker;
    }

    public function config(): array
    {
        return $this->config;
    }

    public function boot(): bool
    {
        $this->bootFailCode = 0;
        $acquired = $this->acquireServiceLock();
        if ($acquired === 'busy') {
            $this->bootFailCode = 0;
            $this->log('error', 'Another instance is already running — exiting.');
            return false;
        }
        if ($acquired !== true) {
            $this->bootFailCode = 1;
            $msg = 'Cannot acquire service lock at ' . $this->lockPath()
                . ' — check RHIE_LOCK_DIR permissions (logs/locks). User='
                . (function_exists('posix_getpwuid') && function_exists('posix_geteuid')
                    ? ((posix_getpwuid(posix_geteuid())['name'] ?? '?'))
                    : get_current_user());
            $this->log('error', $msg);
            fwrite(STDERR, $msg . PHP_EOL);
            return false;
        }

        $this->registerSignalHandlers();
        $this->writePidFile();
        $this->status->write($this->serviceName, [
            'state' => 'running',
            'pid' => getmypid(),
            'started_at' => date('c'),
            'message' => 'Service started',
        ]);

        $this->log('info', "{$this->serviceName} started (pid " . getmypid() . ')');
        return true;
    }

    public function shutdown(string $reason = 'Graceful shutdown'): void
    {
        if ($this->shutdownRequested) {
            return;
        }
        $this->shutdownRequested = true;
        $this->log('info', $reason);
        $this->status->write($this->serviceName, [
            'state' => 'stopped',
            'pid' => null,
            'stopped_at' => date('c'),
            'message' => $reason,
        ]);
        $this->releaseServiceLock();
        $this->removePidFile();
    }

    public function shouldShutdown(): bool
    {
        return $this->shutdownRequested;
    }

    public function heartbeat(array $extra = []): void
    {
        $this->status->write($this->serviceName, array_merge([
            'state' => 'running',
            'pid' => getmypid(),
            'uptime_seconds' => (int) (microtime(true) - $this->startedAt),
            'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
            'last_heartbeat' => date('c'),
        ], $extra));
    }

    public function markFailed(string $message): void
    {
        $this->status->write($this->serviceName, [
            'state' => 'failed',
            'pid' => getmypid(),
            'message' => $message,
            'failed_at' => date('c'),
        ]);
        $this->log('error', $message);
    }

    public function isHiePaused(): bool
    {
        return is_readable($this->config['hie_pause_flag']);
    }

    private function isGenerateStep(array $step): bool
    {
        $name = (string) ($step['name'] ?? '');

        return $name === 'generate_encounters'
            || $name === 'generate_encounters_backfill'
            || str_starts_with($name, 'generate_');
    }

    /**
     * Extra CLI args from pipeline step config (e.g. --scope=hot).
     */
    private function stepExtraArgs(array $step): string
    {
        if (empty($step['args']) || !is_array($step['args'])) {
            return '';
        }

        $out = '';
        foreach ($step['args'] as $arg) {
            $arg = trim((string) $arg);
            if ($arg !== '') {
                $out .= ' ' . escapeshellarg($arg);
            }
        }

        return $out;
    }

    public function sleepUntilNextCycle(int $seconds): void
    {
        $next = time() + $seconds;
        $this->status->write($this->serviceName, [
            'next_execution' => date('c', $next),
        ]);

        $hiePaused = $this->isHiePaused();
        if ($this->liveTracker !== null) {
            $this->liveTracker->publishWaiting($seconds, $hiePaused);
        }

        while ($seconds > 0 && !$this->shouldShutdown()) {
            $chunk = min(2, $seconds);
            sleep($chunk);
            $seconds -= $chunk;

            if ($this->liveTracker !== null) {
                $this->liveTracker->publishWaiting($seconds, $this->isHiePaused());
            }
            $this->heartbeat(['phase' => $hiePaused ? 'paused' : 'waiting']);
        }
    }

    /**
     * Run batch with streaming stdout for live progress (no batch logic changes).
     *
     * @return array{ok: bool, exit_code: int, duration: float, stdout: string, stderr: string, skipped: bool, no_work: bool}
     */
    public function runBatchWithLiveProgress(array $step, int $stepIndex, int $totalSteps): array
    {
        if ($this->shouldShutdown()) {
            return ['ok' => false, 'exit_code' => 130, 'duration' => 0, 'stdout' => '', 'stderr' => 'shutdown', 'skipped' => true, 'no_work' => false];
        }

        if (!empty($step['optional']) && empty($this->config['enable_transfer_encounter'])) {
            $this->log('info', 'Skipping optional step: ' . $step['name']);
            $this->liveTracker?->completeBatchStep($step, true, false);
            return ['ok' => true, 'exit_code' => 0, 'duration' => 0, 'stdout' => '', 'stderr' => '', 'skipped' => true, 'no_work' => false];
        }

        if ($this->isHiePaused() && !$this->isGenerateStep($step)) {
            $this->log('warn', 'HIE paused — skipping upload step: ' . $step['name']);
            $this->liveTracker?->completeBatchStep($step, true, false);
            return ['ok' => true, 'exit_code' => 0, 'duration' => 0, 'stdout' => '', 'stderr' => 'hie_paused', 'skipped' => true, 'no_work' => false];
        }

        $scriptPath = $this->config['project_root'] . '/' . ltrim($step['script'], '/');
        if (!is_readable($scriptPath)) {
            $this->log('error', 'Batch script not found: ' . $scriptPath);
            return ['ok' => false, 'exit_code' => 127, 'duration' => 0, 'stdout' => '', 'stderr' => 'not found', 'skipped' => false, 'no_work' => false];
        }

        $this->liveTracker?->beginBatchStep($step, $stepIndex, $totalSteps);

        $lockName = $step['lock'] ?? basename($step['script'], '.php');
        $lockPath = rtrim($this->config['lock_dir'], '/') . '/rhie_' . $lockName . '.lock';
        $limit = (int) $this->config['max_batch_size'];
        $php = $this->config['php_binary'];
        $timeout = (int) $this->config['subprocess_timeout_seconds'];
        $limitArg = !empty($step['limit']) ? ' --limit=' . $limit : '';
        $extraArgs = $this->stepExtraArgs($step);
        $cmd = $this->buildBatchShellCommand($lockPath, $php, $scriptPath, $limitArg, $extraArgs, $timeout);

        $this->log('info', 'Running batch: ' . ($step['name'] ?? basename($scriptPath)));
        $started = microtime(true);

        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open($cmd, $descriptors, $pipes, $this->config['project_root']);

        if (!is_resource($process)) {
            return ['ok' => false, 'exit_code' => 1, 'duration' => 0, 'stdout' => '', 'stderr' => 'proc_open failed', 'skipped' => false, 'no_work' => false];
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $parser = $this->liveTracker?->getParser();
        $progressState = ['step_started_at' => $started, 'processed_count' => 0, 'total_count' => 0];
        $lastPublish = 0.0;
        $lastServiceHb = 0.0;
        $noWork = false;

        $exitCode = -1;
        while (true) {
            if ($this->shouldShutdown()) {
                proc_terminate($process, 15);
                break;
            }

            $read = [$pipes[1], $pipes[2]];
            $write = null;
            $except = null;
            stream_select($read, $write, $except, 1);

            foreach ($read as $stream) {
                $chunk = stream_get_contents($stream);
                if ($chunk === false || $chunk === '') {
                    continue;
                }
                if ($stream === $pipes[1]) {
                    $stdout .= $chunk;
                    foreach (explode("\n", $chunk) as $line) {
                        if ($parser !== null) {
                            $parser->parseLine($line, $progressState);
                            if (!empty($progressState['no_work'])) {
                                $noWork = true;
                            }
                        }
                    }
                } else {
                    $stderr .= $chunk;
                }
            }

            $status = proc_get_status($process);
            if (!$status['running']) {
                // Must capture exitcode HERE — proc_close() returns -1 after proc_get_status saw exit
                $exitCode = (int) $status['exitcode'];
                break;
            }

            $now = microtime(true);
            if ($this->liveTracker !== null && ($now - $lastPublish) >= 0.5) {
                $this->liveTracker->updateBatchProgress($step, $progressState, $stepIndex, $totalSteps);
                $lastPublish = $now;
            }
            // Keep service status fresh during long batches so Upload Manager does not show "stale?".
            if (($now - $lastServiceHb) >= 10.0) {
                $this->heartbeat([
                    'state' => 'running',
                    'phase' => (string) ($step['name'] ?? 'batch'),
                    'message' => 'Batch running: ' . (string) ($step['name'] ?? $lockName),
                ]);
                $lastServiceHb = $now;
            }
        }

        foreach ([$pipes[1], $pipes[2]] as $pipe) {
            $remaining = stream_get_contents($pipe);
            if ($remaining !== false && $remaining !== '') {
                if ($pipe === $pipes[1]) {
                    $stdout .= $remaining;
                    foreach (explode("\n", $remaining) as $line) {
                        $parser?->parseLine($line, $progressState);
                    }
                } else {
                    $stderr .= $remaining;
                }
            }
            fclose($pipe);
        }

        $closeCode = proc_close($process);
        if ($exitCode < 0) {
            $exitCode = (int) $closeCode;
        }
        $duration = round(microtime(true) - $started, 2);
        $text = trim($stdout . "\n" . $stderr);

        if ($exitCode === 1 && str_contains($text, 'already running')) {
            $this->log('warn', "Batch lock held for {$lockName} — skipped");
            $this->liveTracker?->completeBatchStep($step, true, false);
            return ['ok' => true, 'exit_code' => 0, 'duration' => $duration, 'stdout' => $text, 'stderr' => '', 'skipped' => true, 'no_work' => false];
        }

        // flock(1) uses sysexits EX_NOINPUT=66 when the lock file cannot be opened
        if ($exitCode === 66) {
            $hint = 'Cannot open lock file ' . $lockPath
                . ' (exit 66). Fix: mkdir -p rhie-local/logs/locks && chown the web/service user;'
                . ' set RHIE_LOCK_DIR to that path (not /tmp).';
            $this->log('error', $hint);
            $text = trim($text . "\n" . $hint);
        }

        if (preg_match('/no pending|nothing to upload|no referred patients pending/i', $text)) {
            $noWork = true;
        }

        $this->liveTracker?->updateBatchProgress($step, $progressState, $stepIndex, $totalSteps);
        $this->liveTracker?->completeBatchStep($step, false, $noWork);

        $ok = in_array($exitCode, [0, 124], true);
        $level = $ok ? 'info' : 'error';
        $this->log($level, sprintf('Batch %s finished exit=%d duration=%ss', $step['name'] ?? $lockName, $exitCode, $duration));

        if (!$ok && $text === '') {
            $text = sprintf(
                'Batch %s exit=%d with no output (%.2ss). Often PHP fatal or DB connect failure. Check errors.log',
                $step['name'] ?? $lockName,
                $exitCode,
                $duration
            );
            $this->log('error', $text);
        }

        if (!$ok && $text !== '') {
            $this->appendErrorLog($step['name'] ?? $lockName, $text);
            $this->status?->write($this->serviceName, [
                'last_batch_error' => substr($text, 0, 500),
                'last_batch_name' => $step['name'] ?? $lockName,
                'last_batch_exit' => $exitCode,
            ]);
        }

        return [
            'ok' => $ok,
            'exit_code' => $exitCode,
            'duration' => $duration,
            'stdout' => $text,
            'stderr' => $stderr,
            'skipped' => false,
            'no_work' => $noWork,
        ];
    }

    /**
     * Run a batch script as a separate PHP process with file lock (no batch logic changes).
     *
     * @return array{ok: bool, exit_code: int, duration: float, stdout: string, stderr: string, skipped: bool}
     */
    public function runBatch(array $step): array
    {
        if ($this->shouldShutdown()) {
            return ['ok' => false, 'exit_code' => 130, 'duration' => 0, 'stdout' => '', 'stderr' => 'shutdown', 'skipped' => true];
        }

        if (!empty($step['optional']) && empty($this->config['enable_transfer_encounter'])) {
            $this->log('info', 'Skipping optional step: ' . $step['name']);
            return ['ok' => true, 'exit_code' => 0, 'duration' => 0, 'stdout' => '', 'stderr' => '', 'skipped' => true];
        }

        if ($this->isHiePaused() && !$this->isGenerateStep($step)) {
            $this->log('warn', 'HIE paused — skipping upload step: ' . $step['name']);
            return ['ok' => true, 'exit_code' => 0, 'duration' => 0, 'stdout' => '', 'stderr' => 'hie_paused', 'skipped' => true];
        }

        $scriptPath = $this->config['project_root'] . '/' . ltrim($step['script'], '/');
        if (!is_readable($scriptPath)) {
            $this->log('error', 'Batch script not found: ' . $scriptPath);
            return ['ok' => false, 'exit_code' => 127, 'duration' => 0, 'stdout' => '', 'stderr' => 'not found', 'skipped' => false];
        }

        $lockName = $step['lock'] ?? basename($step['script'], '.php');
        $lockPath = rtrim($this->config['lock_dir'], '/') . '/rhie_' . $lockName . '.lock';

        $limit = (int) $this->config['max_batch_size'];
        $php = $this->config['php_binary'];
        $timeout = (int) $this->config['subprocess_timeout_seconds'];

        $limitArg = !empty($step['limit']) ? ' --limit=' . $limit : '';
        $extraArgs = $this->stepExtraArgs($step);
        $cmd = $this->buildBatchShellCommand($lockPath, $php, $scriptPath, $limitArg, $extraArgs, $timeout);

        $this->log('info', 'Running batch: ' . ($step['name'] ?? basename($scriptPath)));
        $started = microtime(true);

        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);

        $duration = round(microtime(true) - $started, 2);
        $text = implode("\n", $output);

        if ($exitCode === 1 && str_contains($text, 'already running')) {
            $this->log('warn', "Batch lock held for {$lockName} — skipped");
            return ['ok' => true, 'exit_code' => 0, 'duration' => $duration, 'stdout' => $text, 'stderr' => '', 'skipped' => true];
        }

        if ($exitCode === 66) {
            $hint = 'Cannot open lock file ' . $lockPath
                . ' (exit 66). Fix ownership of rhie-local/logs/locks or RHIE_LOCK_DIR.';
            $this->log('error', $hint);
            $text = trim($text . "\n" . $hint);
        }

        $ok = in_array($exitCode, [0, 124], true);
        $level = $ok ? 'info' : 'error';
        $this->log($level, sprintf('Batch %s finished exit=%d duration=%ss', $step['name'] ?? $lockName, $exitCode, $duration));

        if (!$ok && $text !== '') {
            $this->appendErrorLog($step['name'] ?? $lockName, $text);
        }

        return [
            'ok' => $ok,
            'exit_code' => $exitCode,
            'duration' => $duration,
            'stdout' => $text,
            'stderr' => '',
            'skipped' => false,
        ];
    }

    public function log(string $level, string $message): void
    {
        if (!$this->shouldLog($level)) {
            return;
        }

        $line = sprintf('[%s] [%s] [%s] %s', date('Y-m-d H:i:s'), strtoupper($level), $this->serviceName, $message) . PHP_EOL;
        $file = $this->config['log_dir'] . '/' . $this->logChannel . '.log';
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);

        if ($level === 'error') {
            @file_put_contents($this->config['log_dir'] . '/errors.log', $line, FILE_APPEND | LOCK_EX);
        }

        // Under systemd, StandardOutput already appends to the same log file — avoid duplicates
        $underSystemd = getenv('INVOCATION_ID') !== false && getenv('INVOCATION_ID') !== '';
        if (PHP_SAPI === 'cli' && !$underSystemd) {
            echo $line;
        }
    }

    private function shouldLog(string $level): bool
    {
        $order = ['debug' => 0, 'info' => 1, 'warn' => 2, 'error' => 3];
        $configured = $order[$this->config['log_level']] ?? 1;
        $current = $order[$level] ?? 1;
        return $current >= $configured;
    }

    private function appendErrorLog(string $context, string $text): void
    {
        $line = sprintf('[%s] [%s] %s', date('c'), $context, substr($text, 0, 2000)) . PHP_EOL;
        file_put_contents($this->config['log_dir'] . '/errors.log', $line, FILE_APPEND | LOCK_EX);
    }

    private function ensureDirectories(): void
    {
        foreach (['log_dir', 'state_dir', 'cache_dir', 'lock_dir'] as $key) {
            $dir = $this->config[$key] ?? null;
            if (!is_string($dir) || $dir === '') {
                continue;
            }
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
        }
    }

    /**
     * @return true|string true on success, 'busy' if another live instance holds the lock, 'error' otherwise
     */
    private function acquireServiceLock()
    {
        $path = $this->lockPath();
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            return 'error';
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            // Stale lock? Steal when recorded pid is dead or not our daemon.
            rewind($handle);
            $raw = stream_get_contents($handle);
            $meta = is_string($raw) ? json_decode($raw, true) : null;
            $oldPid = is_array($meta) ? (int) ($meta['pid'] ?? 0) : 0;
            fclose($handle);

            $holderAlive = $oldPid > 0 && $this->pidExists($oldPid);
            $holderIsOurs = $holderAlive && $this->pidIsOurDaemon($oldPid);
            if ($holderIsOurs) {
                return 'busy';
            }

            // Dead pid, recycled pid, or foreign process — clear and retry once.
            @unlink($path);
            $handle = @fopen($path, 'c+');
            if ($handle === false) {
                return 'error';
            }
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                fclose($handle);
                return 'busy';
            }
        }

        ftruncate($handle, 0);
        fwrite($handle, json_encode([
            'pid' => getmypid(),
            'service' => $this->serviceName,
            'started_at' => date('c'),
        ], JSON_UNESCAPED_SLASHES));
        fflush($handle);

        $this->lockHandle = $handle;
        return true;
    }

    private function pidExists(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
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

    private function pidIsOurDaemon(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }
        $map = [
            'rhie-sync' => 'workers/sync_daemon.php',
            'rhie-health' => 'workers/health_daemon.php',
            'rhie-monitor' => 'workers/monitor_daemon.php',
            'rhie-dashboard' => 'workers/dashboard_daemon.php',
        ];
        $needle = $map[$this->serviceName] ?? ('workers/' . $this->serviceName);

        if (is_readable('/proc/' . $pid . '/cmdline')) {
            $cmd = str_replace("\0", ' ', (string) @file_get_contents('/proc/' . $pid . '/cmdline'));
            return str_contains($cmd, $needle);
        }

        $out = [];
        @exec('ps -p ' . $pid . ' -o command= 2>/dev/null', $out);
        $cmd = trim(implode(' ', $out));

        return $cmd !== '' && str_contains($cmd, $needle);
    }

    private function releaseServiceLock(): void
    {
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
            $this->lockHandle = null;
        }
        @unlink($this->lockPath());
    }

    /**
     * Build batch shell command. On macOS, util-linux `flock`/`timeout` are often missing
     * (exit 127) — fall back to plain PHP; batch_helpers.php already uses PHP flock().
     */
    private function buildBatchShellCommand(
        string $lockPath,
        string $php,
        string $scriptPath,
        string $limitArg,
        string $extraArgs,
        int $timeout
    ): string {
        $inner = sprintf(
            '%s %s%s%s',
            escapeshellarg($php),
            escapeshellarg($scriptPath),
            $limitArg,
            $extraArgs
        );

        $hasTimeout = $this->shellCommandExists('timeout');
        $hasFlock = $this->shellCommandExists('flock');

        if ($hasTimeout) {
            $inner = sprintf('timeout %d %s', max(1, $timeout), $inner);
        }

        if ($hasFlock) {
            if (!is_file($lockPath)) {
                @touch($lockPath);
            }
            return sprintf('flock -n %s %s 2>&1', escapeshellarg($lockPath), $inner);
        }

        return $inner . ' 2>&1';
    }

    private function shellCommandExists(string $name): bool
    {
        static $cache = [];
        if (array_key_exists($name, $cache)) {
            return $cache[$name];
        }
        $out = [];
        $code = 1;
        @exec('command -v ' . escapeshellarg($name) . ' 2>/dev/null', $out, $code);
        $cache[$name] = ($code === 0 && ($out[0] ?? '') !== '');

        return $cache[$name];
    }

    private function lockPath(): string
    {
        return rtrim($this->config['lock_dir'], '/') . '/' . $this->serviceName . '.service.lock';
    }

    private function pidPath(): string
    {
        return rtrim($this->config['state_dir'], '/') . '/' . $this->serviceName . '.pid';
    }

    private function writePidFile(): void
    {
        file_put_contents($this->pidPath(), (string) getmypid());
    }

    private function removePidFile(): void
    {
        @unlink($this->pidPath());
    }

    private function registerSignalHandlers(): void
    {
        if (!function_exists('pcntl_async_signals')) {
            return;
        }

        pcntl_async_signals(true);
        $handler = function (int $signal): void {
            $this->shutdown("Received signal {$signal}");
            exit(0);
        };

        pcntl_signal(SIGTERM, $handler);
        pcntl_signal(SIGINT, $handler);
        if (defined('SIGHUP')) {
            pcntl_signal(SIGHUP, function (): void {
                $this->log('info', 'SIGHUP received — config reload not required; continuing');
            });
        }
    }
}
