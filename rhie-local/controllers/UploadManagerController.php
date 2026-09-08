<?php

require_once __DIR__ . '/../models/UploadManagerModel.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieServiceStatus.php';
require_once __DIR__ . '/../lib/RhieLiveExecutionReader.php';
require_once __DIR__ . '/../lib/DashboardHealthChecker.php';

/**
 * HIE Transfer Upload Manager — queue, preview, resync, service controls.
 */
final class UploadManagerController
{
    private PDO $db;
    private array $hieConfig;
    private UploadManagerModel $model;
    private array $servicesConfig;

    public function __construct(PDO $db, array $hieConfig)
    {
        $this->db = $db;
        $this->hieConfig = $hieConfig;
        $this->model = new UploadManagerModel($db);
        $this->servicesConfig = require dirname(__DIR__) . '/config/services.php';
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        $health = new DashboardHealthChecker($this->db, $this->hieConfig);
        $hie = $health->checkHieConnectivity();
        $serviceStatus = new RhieServiceStatus($this->servicesConfig);
        $live = new RhieLiveExecutionReader($this->servicesConfig);

        return [
            'summary' => $this->model->getSummaryCounts(),
            'migration' => [
                'sync_columns' => $this->model->hasSyncColumns(),
                'sync_log' => $this->model->hasSyncLogTable(),
            ],
            'hie' => $hie,
            'services' => $serviceStatus->readAll(),
            'live' => $live->getLivePanel(),
            'hie_paused' => is_readable($this->servicesConfig['hie_pause_flag'] ?? ''),
            'pause_reason' => $this->readPauseReason(),
            'generated_at' => date('c'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listQueue(array $filters, int $limit = 50, int $offset = 0): array
    {
        return [
            'items' => $this->model->listTransfers($filters, $limit, $offset),
            'summary' => $this->model->getSummaryCounts(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(string $encountId): array
    {
        $controller = $this->makeUploadController(true);
        $result = $controller->previewPayload($encountId);

        return [
            'encount_id' => $encountId,
            'success' => (bool) ($result['success'] ?? false),
            'stage' => $result['stage'] ?? null,
            'errors' => $result['errors'] ?? [],
            'sync_action' => $result['sync_action'] ?? 'preview',
            'content_hash' => $result['content_hash'] ?? null,
            'payload_summary' => $result['payload_summary'] ?? null,
            'validation' => $result['validation'] ?? null,
            'payload' => $result['payload'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function uploadOne(string $encountId, bool $dryRun = false): array
    {
        $controller = $this->makeUploadController($dryRun);
        $result = $controller->processFullTransfer($encountId);

        // Strip huge payload from API response unless dry-run preview requested
        if (!$dryRun && isset($result['payload'])) {
            $result['payload_preview'] = $result['payload_summary'] ?? null;
            unset($result['payload']);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function resetForResync(string $encountId): array
    {
        $write = new FullTransferEncounterUploadModel($this->db);
        $write->markPendingForResync($encountId, 'manual_reset_from_upload_manager');
        $write->logSyncAttempt($encountId, 'reset', true, null, null, 'manual_reset_from_upload_manager');

        return [
            'encount_id' => $encountId,
            'success' => true,
            'message' => 'Marked PENDING for resync (same Encounter id will PUT/update on HIE)',
            'status_after' => (new GetFullTransferEncounterModel($this->db))->getRhieStatus($encountId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resetErrors(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $stmt = $this->db->query(
            "SELECT encount_id FROM encounter_main
             WHERE type = 'FULL_E_TRANSFER' AND rhie_status = " . RhieStatus::ERROR . "
             ORDER BY date DESC LIMIT {$limit}"
        );
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $write = new FullTransferEncounterUploadModel($this->db);
        $count = 0;
        foreach ($ids as $id) {
            $write->markPendingForResync((string) $id, 'bulk_reset_errors');
            $count++;
        }

        return ['success' => true, 'reset_count' => $count];
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyOnHie(string $encountId): array
    {
        $controller = $this->makeUploadController(false);

        return $controller->verifyOnHie($encountId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function syncLog(int $limit = 40, ?string $encountId = null): array
    {
        return $this->model->getSyncLog($limit, $encountId);
    }

    /**
     * @return array<string, mixed>
     */
    public function serviceAction(string $action): array
    {
        $action = strtolower(trim($action));
        $pauseFlag = $this->servicesConfig['hie_pause_flag'] ?? '';

        return match ($action) {
            'status' => $this->getOverview(),
            'pause' => $this->setPause(true, 'Paused from Upload Manager @ ' . date('c')),
            'resume' => $this->setPause(false),
            'restart_sync' => $this->restartSyncService(),
            'run_generate' => $this->runBatchScript('rhie-local/batches/generate_encounters_batch.php', 'generate_encounters'),
            'run_upload' => $this->runBatchScript(
                'rhie-local/batches/upload_full_transfer_encounters_batch.php',
                'upload_full_transfer',
                ['--limit=15']
            ),
            default => ['success' => false, 'error' => 'Unknown action: ' . $action],
        };
    }

    private function makeUploadController(bool $dryRun): UploadFullTransferEncounterController
    {
        return new UploadFullTransferEncounterController(
            new GetFullTransferEncounterModel($this->db),
            new FullTransferEncounterUploadModel($this->db),
            new RhieHieClient($this->hieConfig),
            new RhieLogger('full_transfer_encounter'),
            $dryRun
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function setPause(bool $pause, string $reason = ''): array
    {
        $flag = $this->servicesConfig['hie_pause_flag'] ?? '';
        $dir = dirname($flag);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if ($pause) {
            file_put_contents($flag, $reason !== '' ? $reason : ('Paused @ ' . date('c')));
            return ['success' => true, 'hie_paused' => true, 'message' => 'HIE uploads paused'];
        }

        if (is_file($flag)) {
            @unlink($flag);
        }

        return ['success' => true, 'hie_paused' => false, 'message' => 'HIE uploads resumed'];
    }

    /**
     * @return array<string, mixed>
     */
    private function restartSyncService(): array
    {
        $script = dirname(__DIR__) . '/deploy/restart-services.sh';
        $tried = [];

        // Prefer systemd if available (may require passwordless sudo)
        if (is_executable('/bin/systemctl') || is_executable('/usr/bin/systemctl')) {
            $cmd = 'sudo -n systemctl restart rhie-sync.service 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $tried[] = ['cmd' => $cmd, 'exit' => $code, 'output' => implode("\n", $out)];
            if ($code === 0) {
                return [
                    'success' => true,
                    'message' => 'rhie-sync.service restarted',
                    'method' => 'systemctl',
                    'tried' => $tried,
                ];
            }
        }

        if (is_readable($script)) {
            $cmd = 'sudo -n ' . escapeshellarg($script) . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $tried[] = ['cmd' => $cmd, 'exit' => $code, 'output' => implode("\n", $out)];
            if ($code === 0) {
                return [
                    'success' => true,
                    'message' => 'RHIE services restarted via deploy script',
                    'method' => 'restart-services.sh',
                    'tried' => $tried,
                ];
            }
        }

        // Fallback for localhost / XAMPP (no passwordless sudo): start sync_daemon in background.
        $worker = dirname(__DIR__) . '/workers/sync_daemon.php';
        $php = $this->servicesConfig['php_binary'] ?? PHP_BINARY;
        $logDir = $this->servicesConfig['log_dir'] ?? (dirname(__DIR__) . '/logs');
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $outLog = rtrim($logDir, '/') . '/sync_spawn.log';

        if (is_readable($worker)) {
            $cmd = sprintf(
                'nohup %s %s >> %s 2>&1 & echo $!',
                escapeshellarg($php),
                escapeshellarg($worker),
                escapeshellarg($outLog)
            );
            $out = [];
            exec($cmd, $out);
            $pid = (int) ($out[0] ?? 0);
            $tried[] = ['cmd' => 'spawn sync_daemon', 'pid' => $pid, 'log' => $outLog];
            if ($pid > 0) {
                return [
                    'success' => true,
                    'message' => 'Local/dev fallback: sync_daemon started (pid '
                        . $pid . '). systemd restart needs sudo on the server. '
                        . 'On this Mac/XAMPP host use “Upload pending now” or run: php rhie-local/workers/sync_daemon.php. '
                        . 'Log: rhie-local/logs/sync_spawn.log',
                    'method' => 'spawn',
                    'pid' => $pid,
                    'log_file' => $outLog,
                    'hint' => 'Production (HC): ssh then: cd rhie-local/deploy && sudo ./restart-services.sh',
                    'tried' => $tried,
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'Could not restart via systemd (sudo password required) and could not spawn sync_daemon. '
                . 'On the HC server run: cd /opt/lampp/htdocs/hie/medisoft/rhie-local/deploy && sudo ./restart-services.sh. '
                . 'On localhost run: php rhie-local/workers/sync_daemon.php  OR use “Upload pending now”.',
            'tried' => $tried,
        ];
    }

    /**
     * @param list<string> $extraArgs
     * @return array<string, mixed>
     */
    private function runBatchScript(string $relativeScript, string $label, array $extraArgs = []): array
    {
        $root = $this->servicesConfig['project_root'] ?? dirname(__DIR__, 2);
        $script = $root . '/' . ltrim($relativeScript, '/');
        if (!is_readable($script)) {
            return ['success' => false, 'error' => 'Script not found: ' . $relativeScript];
        }

        $php = $this->servicesConfig['php_binary'] ?? PHP_BINARY;
        $args = '';
        foreach ($extraArgs as $arg) {
            $args .= ' ' . escapeshellarg($arg);
        }

        $cmd = sprintf(
            '%s %s%s 2>&1',
            escapeshellarg($php),
            escapeshellarg($script),
            $args
        );

        $started = microtime(true);
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        $duration = round(microtime(true) - $started, 2);

        return [
            'success' => $code === 0,
            'label' => $label,
            'exit_code' => $code,
            'duration_seconds' => $duration,
            'output' => implode("\n", array_slice($output, -80)),
        ];
    }

    private function readPauseReason(): ?string
    {
        $flag = $this->servicesConfig['hie_pause_flag'] ?? '';
        if (!is_readable($flag)) {
            return null;
        }

        return trim((string) file_get_contents($flag)) ?: 'Paused';
    }
}
