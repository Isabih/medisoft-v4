<?php

/**
 * Reads structured RHIE log files for dashboard activity, errors, and queue data.
 */
final class DashboardLogReader
{
    private string $logDir;

    public function __construct(?string $logDir = null)
    {
        $config = require dirname(__DIR__) . '/config/batch_config.php';
        $this->logDir = $logDir ?? $config['log_dir'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readRecentUploads(int $limit = 50, ?array $filters = null): array
    {
        $channels = [
            'patient_registry',
            'patient_registry_bulk',
            'visit_encounter',
            'visit_encounter_bulk',
            'visit_encounter_live',
            'visit_encounter_api',
            'transfer_encounter',
            'transfer_encounter_bulk',
            'transfer_encounter_live',
            'transfer_encounter_realtime',
            'complaint_observation',
            'complaint_observation_bulk',
            'complaint_observation_live',
            'vital_sign_observation',
            'vital_sign_observation_bulk',
            'vital_sign_observation_live',
            'diagnosis_condition',
            'diagnosis_condition_bulk',
            'diagnosis_condition_live',
            'lab_service_request',
            'lab_service_request_bulk',
            'lab_service_request_live',
            'lab_result_observation',
            'lab_result_observation_bulk',
            'lab_result_observation_live',
            'medication',
            'medication_bulk',
            'medication_live',
        ];

        $entries = [];
        foreach ($channels as $channel) {
            $entries = array_merge($entries, $this->tailJsonl($channel . '.jsonl', 200));
        }

        usort($entries, static fn ($a, $b) => strcmp($b['ts'] ?? '', $a['ts'] ?? ''));

        $filtered = [];
        foreach ($entries as $entry) {
            if (($entry['level'] ?? '') !== 'upload' && ($entry['event'] ?? '') !== 'hie_request') {
                if (($entry['level'] ?? '') === 'error') {
                    // include errors below
                } else {
                    continue;
                }
            }

            if ($filters !== null && !$this->matchesFilters($entry, $filters)) {
                continue;
            }

            $filtered[] = $this->normalizeUploadEntry($entry);
        }

        return array_slice($filtered, 0, $limit);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readRecentActivity(int $limit = 30): array
    {
        $entries = [];
        foreach (glob($this->logDir . '/*.jsonl') ?: [] as $file) {
            $entries = array_merge($entries, $this->tailJsonl(basename($file, '.jsonl'), 100, $file));
        }

        usort($entries, static fn ($a, $b) => strcmp($b['ts'] ?? '', $a['ts'] ?? ''));

        $activity = [];
        foreach (array_slice($entries, 0, $limit * 3) as $entry) {
            $item = $this->activityFromEntry($entry);
            if ($item !== null) {
                $activity[] = $item;
            }
            if (count($activity) >= $limit) {
                break;
            }
        }

        return $activity;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function readErrors(int $limit = 50): array
    {
        $entries = [];
        foreach (glob($this->logDir . '/*.jsonl') ?: [] as $file) {
            $entries = array_merge($entries, $this->tailJsonl(basename($file, '.jsonl'), 300, $file));
        }

        $errors = [];
        foreach ($entries as $entry) {
            if (($entry['success'] ?? true) === false
                || ($entry['level'] ?? '') === 'error'
                || !empty($entry['errors'])) {
                $errors[] = $this->normalizeErrorEntry($entry);
            }
        }

        usort($errors, static fn ($a, $b) => strcmp($b['last_occurrence'] ?? '', $a['last_occurrence'] ?? ''));

        return $this->groupErrors(array_slice($errors, 0, $limit * 2), $limit);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUploadStatistics(): array
    {
        $entries = [];
        foreach (glob($this->logDir . '/*.jsonl') ?: [] as $file) {
            $entries = array_merge($entries, $this->tailJsonl(basename($file, '.jsonl'), 500, $file));
        }

        $today = date('Y-m-d');
        $hourly = array_fill(0, 24, 0);
        $todayCount = 0;
        $successCount = 0;
        $failCount = 0;
        $totalMs = 0;
        $msCount = 0;
        $responseMs = 0;
        $responseCount = 0;

        foreach ($entries as $entry) {
            if (($entry['event'] ?? '') !== 'hie_request' && ($entry['level'] ?? '') !== 'upload') {
                continue;
            }

            $ts = $entry['ts'] ?? '';
            $day = substr($ts, 0, 10);
            if ($day === $today) {
                $todayCount++;
                $hour = (int) date('G', strtotime($ts));
                if ($hour >= 0 && $hour < 24) {
                    $hourly[$hour]++;
                }
            }

            if (($entry['success'] ?? false) === true) {
                $successCount++;
            } elseif (isset($entry['success'])) {
                $failCount++;
            }

            if (isset($entry['total_ms'])) {
                $totalMs += (float) $entry['total_ms'];
                $msCount++;
            }
            if (isset($entry['processing_ms'])) {
                $responseMs += (float) $entry['processing_ms'];
                $responseCount++;
            }
        }

        $total = $successCount + $failCount;

        return [
            'uploads_today'       => $todayCount,
            'uploads_per_hour'    => $hourly,
            'success_rate'        => $total > 0 ? round($successCount / $total * 100, 1) : 100.0,
            'failure_rate'        => $total > 0 ? round($failCount / $total * 100, 1) : 0.0,
            'avg_upload_time_ms'  => $msCount > 0 ? round($totalMs / $msCount, 1) : 0,
            'avg_response_time_ms' => $responseCount > 0 ? round($responseMs / $responseCount, 1) : 0,
            'sample_size'         => count($entries),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getBatchHistory(): array
    {
        $batches = [];

        $stateFiles = [
            'visit_bulk_rollout_state.json' => 'Visit Encounter Bulk',
            'bulk_rollout_state.json'       => 'Patient Registry Bulk',
        ];

        foreach ($stateFiles as $file => $label) {
            $path = $this->logDir . '/' . $file;
            if (!is_readable($path)) {
                continue;
            }
            $state = json_decode((string) file_get_contents($path), true);
            if (!is_array($state) || empty($state['batches'])) {
                continue;
            }
            foreach ($state['batches'] as $batch) {
                $batches[] = [
                    'batch'      => $label . ' #' . ($batch['batch_number'] ?? '?'),
                    'start_time' => $batch['started_at'] ?? null,
                    'end_time'   => $batch['finished_at'] ?? null,
                    'duration'   => $this->durationBetween($batch['started_at'] ?? null, $batch['finished_at'] ?? null),
                    'records'    => $batch['attempted'] ?? 0,
                    'success'    => ($batch['uploaded'] ?? 0) + ($batch['already_exists'] ?? 0),
                    'failed'     => ($batch['validation_failures'] ?? 0)
                        + ($batch['network_failures'] ?? 0)
                        + ($batch['auth_failures'] ?? 0)
                        + ($batch['other_failures'] ?? 0),
                    'operator'   => 'system',
                ];
            }
        }

        $statusFile = $this->logDir . '/batch_status.json';
        if (is_readable($statusFile)) {
            $status = json_decode((string) file_get_contents($statusFile), true) ?: [];
            foreach ($status as $channel => $run) {
                if ($channel === 'updated_at' || !is_array($run)) {
                    continue;
                }
                $batches[] = [
                    'batch'      => $channel,
                    'start_time' => $run['started_at'] ?? null,
                    'end_time'   => $run['finished_at'] ?? null,
                    'duration'   => isset($run['duration_seconds']) ? $run['duration_seconds'] . 's' : null,
                    'records'    => $run['processed'] ?? '-',
                    'success'    => $run['processed'] ?? '-',
                    'failed'     => $run['failed'] ?? 0,
                    'operator'   => 'cron',
                ];
            }
        }

        usort($batches, static fn ($a, $b) => strcmp($b['start_time'] ?? '', $a['start_time'] ?? ''));

        return $batches;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getUploadDetail(string $resourceId): ?array
    {
        foreach (glob($this->logDir . '/*.jsonl') ?: [] as $file) {
            foreach ($this->tailJsonl(basename($file, '.jsonl'), 1000, $file) as $entry) {
                $matchId = $entry['encounter_uuid'] ?? $entry['encount_id'] ?? $entry['upid'] ?? $entry['patient_upid'] ?? null;
                if ($matchId === $resourceId) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tailJsonl(string $channel, int $lines, ?string $absolutePath = null): array
    {
        $path = $absolutePath ?? ($this->logDir . '/' . $channel . '.jsonl');
        if (!is_readable($path)) {
            return [];
        }

        $content = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($content === false) {
            return [];
        }

        $slice = array_slice($content, -$lines);
        $parsed = [];
        foreach ($slice as $line) {
            $row = json_decode($line, true);
            if (is_array($row)) {
                $parsed[] = $row;
            }
        }

        return $parsed;
    }

    private function matchesFilters(array $entry, array $filters): bool
    {
        if (!empty($filters['resource']) && ($entry['channel'] ?? '') !== $filters['resource']) {
            return false;
        }
        if (!empty($filters['status']) && ($entry['success'] ?? null) !== ($filters['status'] === 'success')) {
            return false;
        }

        return true;
    }

    private function normalizeUploadEntry(array $entry): array
    {
        return [
            'time'        => $entry['ts'] ?? null,
            'patient'     => $entry['client_id'] ?? null,
            'upid'        => $entry['patient_upid'] ?? $entry['upid'] ?? null,
            'resource'    => $this->channelToResource($entry['channel'] ?? ''),
            'batch'       => $entry['channel'] ?? '',
            'status'      => ($entry['success'] ?? false) ? 'success' : 'failed',
            'duration_ms' => $entry['total_ms'] ?? $entry['processing_ms'] ?? null,
            'retry_count' => $entry['retry_count'] ?? 0,
            'error'       => is_array($entry['errors'] ?? null) ? implode('; ', $entry['errors']) : ($entry['errors'] ?? null),
            'encount_id'  => $entry['encounter_uuid'] ?? $entry['encount_id'] ?? null,
            'http_status' => $entry['http_status'] ?? null,
        ];
    }

    private function activityFromEntry(array $entry): ?array
    {
        $event = $entry['event'] ?? '';
        $channel = $entry['channel'] ?? '';
        $success = $entry['success'] ?? null;

        if ($event === 'hie_request' || ($entry['level'] ?? '') === 'upload') {
            $resource = $this->channelToResource($channel);
            $action = ($success === true) ? 'uploaded' : (($success === false) ? 'failed' : 'processed');

            return [
                'time'     => $entry['ts'] ?? null,
                'message'  => ucfirst($resource) . ' ' . $action,
                'resource' => $resource,
                'success'  => $success,
                'detail'   => $entry['encounter_uuid'] ?? $entry['upid'] ?? $entry['patient_upid'] ?? null,
            ];
        }

        if (($entry['level'] ?? '') === 'error') {
            return [
                'time'     => $entry['ts'] ?? null,
                'message'  => 'Error: ' . ($entry['event'] ?? 'unknown'),
                'resource' => $channel,
                'success'  => false,
                'detail'   => is_array($entry['errors'] ?? null) ? implode('; ', $entry['errors']) : null,
            ];
        }

        return null;
    }

    private function normalizeErrorEntry(array $entry): array
    {
        $category = 'unknown';
        $httpStatus = (int) ($entry['http_status'] ?? 0);
        $errors = implode(' ', is_array($entry['errors'] ?? null) ? $entry['errors'] : [(string) ($entry['errors'] ?? '')]);
        $failureCat = $entry['failure_category'] ?? '';

        if ($httpStatus === 401 || $httpStatus === 403 || str_contains(strtolower($errors), 'auth')) {
            $category = 'authentication';
        } elseif (str_contains(strtolower($errors), 'curl') || str_contains(strtolower($errors), 'network') || str_contains(strtolower($failureCat), 'network')) {
            $category = 'network';
        } elseif (str_contains(strtolower($errors), 'valid') || str_contains(strtolower($failureCat), 'validation')) {
            $category = 'validation';
        } elseif (str_contains(strtolower($errors), 'timeout')) {
            $category = 'timeout';
        } elseif (str_contains(strtolower($errors), 'operationoutcome') || !empty($entry['operation_outcome'])) {
            $category = 'operation_outcome';
        } elseif (str_contains(strtolower($errors), 'fhir')) {
            $category = 'fhir';
        } elseif (str_contains(strtolower($errors), 'referral') || str_contains(strtolower($errors), 'patient')) {
            $category = 'business_rule';
        }

        return [
            'category'         => $category,
            'last_occurrence'  => $entry['ts'] ?? null,
            'resource'         => $entry['encounter_uuid'] ?? $entry['upid'] ?? $entry['patient_upid'] ?? $entry['encount_id'] ?? 'unknown',
            'resource_type'    => $this->channelToResource($entry['channel'] ?? ''),
            'message'          => $errors ?: ($entry['event'] ?? 'Unknown error'),
            'http_status'      => $httpStatus ?: null,
            'operation_outcome' => $entry['operation_outcome'] ?? null,
            'retryable'        => in_array($category, ['network', 'timeout', 'authentication'], true),
            'raw'              => $entry,
        ];
    }

    /**
     * @param list<array<string, mixed>> $errors
     * @return list<array<string, mixed>>
     */
    private function groupErrors(array $errors, int $limit): array
    {
        $grouped = [];
        foreach ($errors as $error) {
            $key = $error['category'] . '|' . substr($error['message'], 0, 80);
            if (!isset($grouped[$key])) {
                $grouped[$key] = array_merge($error, ['count' => 1]);
            } else {
                $grouped[$key]['count']++;
                if (($error['last_occurrence'] ?? '') > ($grouped[$key]['last_occurrence'] ?? '')) {
                    $grouped[$key]['last_occurrence'] = $error['last_occurrence'];
                    $grouped[$key]['resource'] = $error['resource'];
                }
            }
        }

        $result = array_values($grouped);
        usort($result, static fn ($a, $b) => strcmp($b['last_occurrence'] ?? '', $a['last_occurrence'] ?? ''));

        return array_slice($result, 0, $limit);
    }

    private function channelToResource(string $channel): string
    {
        return match (true) {
            str_contains($channel, 'patient') => 'Patient',
            str_contains($channel, 'visit')   => 'Visit Encounter',
            str_contains($channel, 'transfer') => 'Transfer Encounter',
            str_contains($channel, 'complaint') => 'Complaint',
            str_contains($channel, 'vital')   => 'Vital Signs',
            default => ucwords(str_replace('_', ' ', $channel)),
        };
    }

    private function durationBetween(?string $start, ?string $end): ?string
    {
        if ($start === null || $end === null) {
            return null;
        }
        $s = strtotime($start);
        $e = strtotime($end);
        if ($s === false || $e === false) {
            return null;
        }

        return round($e - $s, 1) . 's';
    }
}
