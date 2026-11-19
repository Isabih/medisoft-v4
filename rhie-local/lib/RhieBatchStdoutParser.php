<?php

/**
 * Parses batch CLI stdout for live progress (read-only — no batch changes).
 */
final class RhieBatchStdoutParser
{
    /**
     * @param array<string, mixed> $state
     */
    public function parseLine(string $line, array &$state): void
    {
        $line = trim($line);
        if ($line === '') {
            return;
        }

        if (preg_match('/UPIDs to process:\s*(\d+)/i', $line, $m)) {
            $state['total_count'] = (int) $m[1];
            return;
        }

        if (preg_match('/Pending:\s*(\d+)/i', $line, $m)) {
            $state['total_count'] = (int) $m[1];
            return;
        }

        if (preg_match('/Processing UPID\s+(\S+)\s+\(client\s+(\d+)\)/i', $line, $m)) {
            $state['current_upid'] = $m[1];
            $state['current_record'] = 'client_id=' . $m[2];
            return;
        }

        if (preg_match('/Processing\s+(\S+)\s+client=(\d+)/i', $line, $m)) {
            $state['current_record'] = $m[1] . ' (client ' . $m[2] . ')';
            return;
        }

        if (preg_match('/Processing\s+(\S+)/i', $line, $m)) {
            $state['current_record'] = $m[1];
            return;
        }

        if (preg_match('/^\s*OK\s+HTTP/i', $line) || preg_match('/^\s+OK\s+HTTP/i', $line)) {
            $state['processed_count'] = (int) ($state['processed_count'] ?? 0) + 1;
            $state['last_successful_upload'] = [
                'at' => date('c'),
                'upid' => $state['current_upid'] ?? null,
                'record' => $state['current_record'] ?? null,
                'detail' => substr($line, 0, 200),
            ];
            return;
        }

        if (preg_match('/Generating|Starting batch/i', $line)) {
            $state['stage_active'] = true;
            return;
        }

        if (preg_match('/no pending|nothing to upload|no referred patients pending/i', $line)) {
            $state['no_work'] = true;
            $state['total_count'] = 0;
            $state['processed_count'] = 0;
        }
    }

    /**
     * @param array<string, mixed> $state
     */
    public function computeMetrics(array &$state, float $stepStartedAt): void
    {
        $processed = (int) ($state['processed_count'] ?? 0);
        $total = (int) ($state['total_count'] ?? 0);
        $elapsed = max(0.001, microtime(true) - $stepStartedAt);

        $state['percent_complete'] = $total > 0
            ? round(min(100, ($processed / $total) * 100), 1)
            : ($processed > 0 ? 100.0 : 0.0);

        $state['records_per_second'] = $processed > 0
            ? round($processed / $elapsed, 2)
            : 0.0;

        $remaining = max(0, $total - $processed);
        $speed = (float) ($state['records_per_second'] ?? 0);
        $state['queue_remaining'] = $remaining;

        if ($speed > 0 && $remaining > 0) {
            $state['eta_seconds'] = (int) ceil($remaining / $speed);
            $state['eta_human'] = $this->humanDuration($state['eta_seconds']);
        } else {
            $state['eta_seconds'] = null;
            $state['eta_human'] = null;
        }
    }

    private function humanDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return (int) round($seconds / 60) . 'm';
        }

        return round($seconds / 3600, 1) . 'h';
    }
}
