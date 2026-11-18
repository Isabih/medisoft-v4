<?php

require_once __DIR__ . '/RhieBatchStdoutParser.php';

/**
 * Publishes live worker + sync execution state for the ops dashboard.
 */
final class RhieLiveExecutionTracker
{
    private array $config;
    private RhieBatchStdoutParser $parser;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? require dirname(__DIR__) . '/config/services.php';
        $this->parser = new RhieBatchStdoutParser();
        $this->ensureDirs();
    }

    /**
     * @return array<string, mixed>
     */
    public function readLiveExecution(): array
    {
        return $this->readJson($this->liveExecutionPath(), $this->defaultLiveExecution());
    }

    /**
     * @return array<string, mixed>
     */
    public function readWorkersSnapshot(): array
    {
        return $this->readJson($this->workersSnapshotPath(), ['workers' => [], 'updated_at' => null]);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function publishLiveExecution(array $data): void
    {
        $existing = $this->readLiveExecution();
        $payload = array_merge($existing, $data, [
            'heartbeat_at' => date('c'),
            'updated_at' => date('c'),
        ]);
        $this->writeJson($this->liveExecutionPath(), $payload);
        $this->touchWorkersSnapshot('rhie-sync', $payload);
    }

    /**
     * @param array<string, mixed> $activity
     */
    public function publishWorker(string $workerName, array $activity): void
    {
        $snapshot = $this->readWorkersSnapshot();
        $workers = $snapshot['workers'] ?? [];
        $workers[$workerName] = array_merge($workers[$workerName] ?? [], $activity, [
            'worker' => $workerName,
            'heartbeat_at' => date('c'),
        ]);
        $snapshot['workers'] = $workers;
        $snapshot['updated_at'] = date('c');
        $this->writeJson($this->workersSnapshotPath(), $snapshot);
    }

    /**
     * @param list<array<string, mixed>> $pipelineSteps
     */
    public function beginCycle(int $cycleNumber, array $pipelineSteps): void
    {
        $pipeline = [];
        foreach ($pipelineSteps as $step) {
            if (!empty($step['optional']) && empty($this->config['enable_transfer_encounter'])) {
                continue;
            }
            $pipeline[] = [
                'name' => $step['name'],
                'label' => $step['label'] ?? $this->labelFor($step['name']),
                'state' => 'pending',
                'percent' => 0,
            ];
        }

        $this->publishLiveExecution([
            'sync_state' => 'running',
            'display_status' => 'Starting synchronization cycle',
            'cycle_number' => $cycleNumber,
            'cycle_started_at' => date('c'),
            'overall_percent_complete' => 0,
            'pipeline' => $pipeline,
            'hie_paused' => $this->isHiePaused(),
            'message' => 'Cycle started',
        ]);
    }

    /**
     * @param array<string, mixed> $step
     * @param int $stepIndex
     * @param int $totalSteps
     */
    public function beginBatchStep(array $step, int $stepIndex, int $totalSteps): void
    {
        $live = $this->readLiveExecution();
        $pipeline = $live['pipeline'] ?? [];

        foreach ($pipeline as &$p) {
            if ($p['name'] === $step['name']) {
                $p['state'] = 'running';
            } elseif (($p['state'] ?? '') === 'running') {
                $p['state'] = 'done';
                $p['percent'] = 100;
            }
        }
        unset($p);

        $label = $step['label'] ?? $this->labelFor($step['name']);
        $overall = $totalSteps > 0 ? round(($stepIndex / $totalSteps) * 100, 1) : 0;

        $this->publishLiveExecution([
            'sync_state' => 'running',
            'display_status' => 'Processing ' . $label,
            'current_batch' => $step['name'],
            'current_stage' => $step['name'],
            'current_stage_label' => $label,
            'current_resource_type' => $step['resource_type'] ?? $label,
            'current_upid' => null,
            'current_record' => null,
            'processed_count' => 0,
            'total_count' => 0,
            'percent_complete' => 0,
            'overall_percent_complete' => $overall,
            'records_per_second' => 0,
            'eta_seconds' => null,
            'eta_human' => null,
            'queue_remaining' => null,
            'pipeline' => $pipeline,
            'step_index' => $stepIndex,
            'step_total' => $totalSteps,
            'hie_paused' => false,
            'message' => 'Running ' . ($step['lock'] ?? $step['name']),
        ]);
    }

    /**
     * @param array<string, mixed> $step
     * @param array<string, mixed> $progressState
     * @param int $stepIndex
     * @param int $totalSteps
     */
    public function updateBatchProgress(array $step, array $progressState, int $stepIndex, int $totalSteps): void
    {
        $this->parser->computeMetrics($progressState, (float) ($progressState['step_started_at'] ?? microtime(true)));

        $stepPct = (float) ($progressState['percent_complete'] ?? 0);
        $overall = $totalSteps > 0
            ? round((($stepIndex + ($stepPct / 100)) / $totalSteps) * 100, 1)
            : $stepPct;

        $live = $this->readLiveExecution();
        $pipeline = $live['pipeline'] ?? [];
        foreach ($pipeline as &$p) {
            if ($p['name'] === $step['name']) {
                $p['state'] = 'running';
                $p['percent'] = $stepPct;
            }
        }
        unset($p);

        $label = $step['label'] ?? $this->labelFor($step['name']);

        $this->publishLiveExecution([
            'sync_state' => 'running',
            'display_status' => 'Processing ' . $label,
            'current_batch' => $step['name'],
            'current_stage' => $step['name'],
            'current_stage_label' => $label,
            'current_resource_type' => $step['resource_type'] ?? $label,
            'current_upid' => $progressState['current_upid'] ?? null,
            'current_record' => $progressState['current_record'] ?? null,
            'processed_count' => (int) ($progressState['processed_count'] ?? 0),
            'total_count' => (int) ($progressState['total_count'] ?? 0),
            'percent_complete' => $stepPct,
            'overall_percent_complete' => min(100, $overall),
            'records_per_second' => $progressState['records_per_second'] ?? 0,
            'eta_seconds' => $progressState['eta_seconds'] ?? null,
            'eta_human' => $progressState['eta_human'] ?? null,
            'queue_remaining' => $progressState['queue_remaining'] ?? null,
            'last_successful_upload' => $progressState['last_successful_upload'] ?? ($live['last_successful_upload'] ?? null),
            'pipeline' => $pipeline,
            'message' => trim(sprintf(
                '%d / %d records',
                (int) ($progressState['processed_count'] ?? 0),
                (int) ($progressState['total_count'] ?? 0)
            )),
        ]);
    }

    /**
     * @param array<string, mixed> $step
     */
    public function completeBatchStep(array $step, bool $skipped, bool $noWork): void
    {
        $live = $this->readLiveExecution();
        $pipeline = $live['pipeline'] ?? [];
        foreach ($pipeline as &$p) {
            if ($p['name'] === $step['name']) {
                $p['state'] = $skipped ? 'skipped' : 'done';
                $p['percent'] = 100;
            }
        }
        unset($p);

        $this->publishLiveExecution([
            'pipeline' => $pipeline,
            'current_upid' => null,
            'current_record' => null,
            'percent_complete' => 100,
            'message' => $noWork ? 'No records in batch' : ($skipped ? 'Step skipped' : 'Step complete'),
        ]);
    }

    public function publishWaiting(int $secondsUntilNext, bool $hiePaused, string $reason = ''): void
    {
        $live = $this->readLiveExecution();
        $pipeline = $live['pipeline'] ?? [];
        foreach ($pipeline as &$p) {
            if (($p['state'] ?? '') === 'running') {
                $p['state'] = 'done';
                $p['percent'] = 100;
            }
        }
        unset($p);

        $syncState = $hiePaused ? 'paused' : 'waiting';
        $display = $hiePaused
            ? 'Paused (HIE unavailable)'
            : 'Waiting for new records';

        $this->publishLiveExecution([
            'sync_state' => $syncState,
            'display_status' => $display,
            'current_batch' => null,
            'current_stage' => null,
            'current_stage_label' => null,
            'current_resource_type' => null,
            'current_upid' => null,
            'current_record' => null,
            'processed_count' => 0,
            'total_count' => 0,
            'percent_complete' => 100,
            'overall_percent_complete' => 100,
            'records_per_second' => 0,
            'eta_seconds' => null,
            'eta_human' => null,
            'queue_remaining' => null,
            'pipeline' => $pipeline,
            'next_cycle_in_seconds' => $secondsUntilNext,
            'hie_paused' => $hiePaused,
            'message' => $reason !== '' ? $reason : $display,
        ]);
    }

    public function getParser(): RhieBatchStdoutParser
    {
        return $this->parser;
    }

    /**
     * @param list<string>|null $onlyNames When set (transfer express), keep only these step names in order.
     * @return list<array<string, mixed>>
     */
    public function enabledPipelineSteps(?array $onlyNames = null): array
    {
        $byName = [];
        foreach ($this->config['sync_pipeline'] as $step) {
            if (!empty($step['optional']) && empty($this->config['enable_transfer_encounter'])) {
                continue;
            }
            $name = (string) ($step['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $byName[$name] = $step;
        }

        if ($onlyNames === null || $onlyNames === []) {
            return array_values($byName);
        }

        $steps = [];
        foreach ($onlyNames as $name) {
            $name = (string) $name;
            if (isset($byName[$name])) {
                $steps[] = $byName[$name];
            }
        }

        return $steps;
    }

    private function labelFor(string $name): string
    {
        return match ($name) {
            'patient_registry' => 'Patient Registry',
            'generate_encounters' => 'Generate Encounters',
            'visit_encounter' => 'Visit Encounter',
            'transfer_encounter' => 'Transfer Encounter',
            'complaint' => 'Complaint',
            'vital_signs' => 'Vital Signs',
            'diagnosis' => 'Diagnosis',
            'lab_request' => 'Laboratory Request',
            'lab_result' => 'Laboratory Result',
            'medication' => 'Medication',
            default => ucwords(str_replace('_', ' ', $name)),
        };
    }

    private function isHiePaused(): bool
    {
        return is_readable($this->config['hie_pause_flag']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function touchWorkersSnapshot(string $worker, array $payload): void
    {
        $this->publishWorker($worker, [
            'state' => $payload['sync_state'] ?? 'running',
            'phase' => $payload['current_stage'] ?? ($payload['sync_state'] ?? 'active'),
            'display_status' => $payload['display_status'] ?? null,
            'percent_complete' => $payload['overall_percent_complete'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultLiveExecution(): array
    {
        return [
            'heartbeat_at' => null,
            'sync_state' => 'waiting',
            'display_status' => 'Waiting for new records',
            'current_batch' => null,
            'current_stage' => null,
            'current_stage_label' => null,
            'current_resource_type' => null,
            'current_upid' => null,
            'current_record' => null,
            'processed_count' => 0,
            'total_count' => 0,
            'queue_remaining' => null,
            'percent_complete' => 0,
            'overall_percent_complete' => 0,
            'records_per_second' => 0,
            'eta_seconds' => null,
            'eta_human' => null,
            'last_successful_upload' => null,
            'pipeline' => [],
            'hie_paused' => $this->isHiePaused(),
            'message' => 'No live sync data yet',
        ];
    }

    private function liveExecutionPath(): string
    {
        return rtrim($this->config['state_dir'], '/') . '/live_execution.json';
    }

    private function workersSnapshotPath(): string
    {
        return rtrim($this->config['state_dir'], '/') . '/live_workers.json';
    }

    /**
     * @return array<string, mixed>
     */
    private function readJson(string $path, array $default): array
    {
        if (!is_readable($path)) {
            return $default;
        }
        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? array_merge($default, $data) : $default;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function writeJson(string $path, array $data): void
    {
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
        if (class_exists('RhieServiceStatus') && method_exists('RhieServiceStatus', 'shareWithWeb')) {
            RhieServiceStatus::shareWithWeb($path);
        } else {
            @chmod($path, 0644);
        }
    }

    private function ensureDirs(): void
    {
        if (!is_dir($this->config['state_dir'])) {
            mkdir($this->config['state_dir'], 0755, true);
        }
        if (class_exists('RhieServiceStatus') && method_exists('RhieServiceStatus', 'shareWithWeb')) {
            RhieServiceStatus::shareWithWeb($this->config['state_dir']);
        } else {
            @chmod($this->config['state_dir'], 0755);
        }
    }
}
