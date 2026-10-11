#!/usr/bin/env php
<?php
/**
 * Phase 10.5 — FULL_E_TRANSFER aggregate pre-rollout validation.
 *
 * Validates database integrity, payload structure, payload size, and HIE dependencies
 * before any live upload or bulk rollout.
 *
 * Usage:
 *   php rhie-local/scripts/phase10_aggregate_validation.php
 *   php rhie-local/scripts/phase10_aggregate_validation.php --limit=50
 *   php rhie-local/scripts/phase10_aggregate_validation.php --skip-hie
 *   php rhie-local/scripts/phase10_aggregate_validation.php --json
 *
 * Exit 0 = PRODUCTION READINESS PASS
 * Exit 1 = PRODUCTION READINESS FAIL (bulk rollout blocked)
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieFullTransferPreRolloutAuditor.php';

$skipHie = in_array('--skip-hie', $argv ?? [], true);
$jsonOnly = in_array('--json', $argv ?? [], true);
$limit = 0;

foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$hieConfig = require __DIR__ . '/../config/hie_client.php';
$hieClient = $skipHie ? null : new RhieHieClient($hieConfig);

$auditor = new RhieFullTransferPreRolloutAuditor($db, $hieClient, $skipHie, $limit);
$report = $auditor->run();

$logPath = __DIR__ . '/../logs/phase10_aggregate_validation_' . date('Ymd_His') . '.json';
file_put_contents($logPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

if ($jsonOnly) {
    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    exit($report['production_readiness']['pass'] ? 0 : 1);
}

renderHumanReport($report, $logPath);

exit($report['production_readiness']['pass'] ? 0 : 1);

/**
 * @param array<string, mixed> $report
 */
function renderHumanReport(array $report, string $logPath): void
{
    $s = $report['full_transfer_summary'] ?? [];
    $i = $report['integrity'] ?? [];
    $p = $report['payload'] ?? [];
    $h = $report['hie'] ?? [];
    $pass = (bool) ($report['production_readiness']['pass'] ?? false);

    echo "================================================\n";
    echo " PHASE 10.5 — FULL_E_TRANSFER PRE-ROLLOUT AUDIT\n";
    echo "================================================\n";
    echo 'Generated: ' . ($report['generated_at'] ?? '') . "\n";
    if ($report['limit'] ?? null) {
        echo 'Limit: ' . $report['limit'] . " pending records\n";
    }
    if ($report['skip_hie'] ?? false) {
        echo "HIE checks: SKIPPED (--skip-hie)\n";
    }
    echo "\n";

    echo "--- FULL_E_TRANSFER Summary ---\n";
    echo 'Generated:  ' . ($s['generated'] ?? 0) . "\n";
    echo 'Pending:    ' . ($s['pending'] ?? 0) . "\n";
    echo 'Uploaded:   ' . ($s['uploaded'] ?? 0) . "\n";
    echo 'Failed:     ' . ($s['failed'] ?? 0) . "\n\n";

    echo "--- Integrity ---\n";
    echo 'Duplicate encounters:     ' . ($i['duplicate_encounters'] ?? 0) . "\n";
    echo 'Missing visit parent:     ' . ($i['missing_visit_parent'] ?? 0) . "\n";
    echo 'Invalid parent UUID:      ' . ($i['invalid_parent_uuid'] ?? 0) . "\n";
    echo 'Parent not uploaded:      ' . ($i['parent_not_uploaded'] ?? 0) . "\n";
    echo 'Parent wrong type:        ' . ($i['parent_wrong_type'] ?? 0) . "\n";
    echo 'Missing patient:          ' . ($i['missing_patient'] ?? 0) . "\n";
    echo 'Missing referral:         ' . ($i['missing_referral'] ?? 0) . "\n";
    echo 'Missing practitioner:     ' . ($i['missing_practitioner'] ?? 0) . "\n";
    echo 'Missing diagnosis:        ' . ($i['missing_diagnosis'] ?? 0) . "\n";
    echo 'Missing referral reason:  ' . ($i['missing_referral_reason'] ?? 0) . "\n";
    echo 'Missing origin:           ' . ($i['missing_origin'] ?? 0) . "\n";
    echo 'Missing destination:      ' . ($i['missing_destination'] ?? 0) . "\n\n";

    echo "--- Payload ---\n";
    echo 'Pending audited:          ' . ($p['pending_audited'] ?? 0) . "\n";
    echo 'Valid payloads:           ' . ($p['valid_payloads'] ?? 0) . "\n";
    echo 'Invalid payloads:         ' . ($p['invalid_payloads'] ?? 0) . "\n";
    echo 'Placeholder violations:   ' . ($p['placeholder_violations'] ?? 0) . "\n";
    echo 'Oversized payloads:       ' . ($p['oversized_payloads'] ?? 0) . "\n";
    echo 'Average payload size:     ' . formatBytes($p['average_payload_bytes'] ?? 0) . "\n";
    echo 'Largest payload:          ' . formatBytes($p['largest_payload_bytes'] ?? 0) . "\n";
    echo 'Smallest payload:         ' . formatBytes($p['smallest_payload_bytes'] ?? 0) . "\n";
    echo 'Size warn threshold:      ' . formatBytes($p['payload_size_warn_bytes'] ?? 0) . "\n";
    echo 'Size max threshold:       ' . formatBytes($p['payload_size_max_bytes'] ?? 0) . "\n\n";

    echo "--- HIE ---\n";
    if ($h['skipped'] ?? false) {
        echo 'Status: SKIPPED — ' . ($h['reason'] ?? '') . "\n\n";
    } else {
        echo 'Patients available:       ' . ($h['patients_available'] ?? 0) . "\n";
        echo 'Patients missing:         ' . ($h['patients_missing'] ?? 0) . "\n";
        echo 'Visits available:         ' . ($h['visits_available'] ?? 0) . "\n";
        echo 'Visits missing:           ' . ($h['visits_missing'] ?? 0) . "\n";
        echo 'Ready for upload:         ' . ($h['ready_for_upload'] ?? 0) . "\n";
        echo 'Blocked uploads:          ' . ($h['blocked_uploads'] ?? 0) . "\n\n";
    }

    echo "================================================\n";
    echo " PRODUCTION READINESS\n";
    echo "================================================\n";

    if ($pass) {
        echo "\n PASS\n\n";
        echo "Ready for staged rollout\n\n";
        echo "Suggested order:\n";
        echo "  1 encounter\n";
        echo "    ↓\n";
        echo "  5 encounters\n";
        echo "    ↓\n";
        echo "  10 encounters\n";
        echo "    ↓\n";
        echo "  Bulk upload\n\n";
    } else {
        echo "\n FAIL\n\n";
        echo "Bulk rollout blocked.\n\n";
        renderBlockingIssues($report['production_readiness']['blocking_issues'] ?? []);
    }

    echo "Full report: {$logPath}\n";
}

/**
 * @param array<string, list<array<string, mixed>>> $grouped
 */
function renderBlockingIssues(array $grouped): void
{
    if ($grouped === []) {
        echo "No grouped blocking issues recorded (see full JSON log).\n";
        return;
    }

    foreach ($grouped as $category => $issues) {
        echo strtoupper($category) . "\n";
        echo str_repeat('-', 40) . "\n";
        foreach ($issues as $issue) {
            echo '• ' . ($issue['message'] ?? '') . ' (' . ($issue['count'] ?? 0) . ")\n";
            $records = $issue['records'] ?? [];
            $shown = 0;
            foreach ($records as $record) {
                if ($shown >= 5) {
                    echo "  … and " . (count($records) - 5) . " more\n";
                    break;
                }
                if (is_array($record)) {
                    $parts = [];
                    foreach (['encount_id', 'client_id', 'issue', 'reasons', 'build_errors', 'placeholder_hits'] as $key) {
                        if (isset($record[$key]) && $record[$key] !== [] && $record[$key] !== null) {
                            $val = is_array($record[$key]) ? json_encode($record[$key]) : $record[$key];
                            $parts[] = "{$key}={$val}";
                        }
                    }
                    if ($parts !== []) {
                        echo '  - ' . implode(' ', $parts) . "\n";
                        $shown++;
                    }
                }
            }
        }
        echo "\n";
    }
}

function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }

    return round($bytes / 1048576, 2) . ' MB';
}
