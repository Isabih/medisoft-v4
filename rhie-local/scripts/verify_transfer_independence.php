#!/usr/bin/env php
<?php
/**
 * Verify independent transfer mode sends the same FHIR payload as visit-first Preview.
 * Only upload gates differ (patient registry still required for live upload).
 *
 * Usage:
 *   php rhie-local/scripts/verify_transfer_independence.php [--encount-id=UUID] [--samples=3]
 */

define('APP_ROOT', realpath(__DIR__ . '/../..'));

require_once APP_ROOT . '/link2.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/../lib/RhieFullTransferPayloadBuilder.php';
require_once __DIR__ . '/../lib/RhieFullTransferValidator.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';
require_once __DIR__ . '/../config/hie_client.php';

$encountId = null;
$sampleCount = 3;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--encount-id=(.+)$/', $arg, $m)) {
        $encountId = trim($m[1]);
    }
    if (preg_match('/^--samples=(\d+)$/', $arg, $m)) {
        $sampleCount = max(1, (int) $m[1]);
    }
}

$db = (new Database())->connect();
$model = new GetFullTransferEncounterModel($db);
$hieConfig = require __DIR__ . '/../config/hie_client.php';

if ($encountId === null) {
    $sql = "SELECT encount_id FROM encounter_main
            WHERE type = 'FULL_E_TRANSFER'
            ORDER BY COALESCE(rhie_uploaded_at, date) DESC
            LIMIT " . (int) $sampleCount;
    $ids = $db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
} else {
    $ids = [$encountId];
}

if ($ids === []) {
    fwrite(STDERR, "No FULL_E_TRANSFER rows found.\n");
    exit(1);
}

function payloadFingerprint(array $payload): array
{
    $ext = $payload['extension'] ?? [];
    $urls = [];
    $transferNested = 0;
    foreach ($ext as $e) {
        $url = (string) ($e['url'] ?? '');
        $urls[] = $url;
        if (str_contains($url, 'transfer-details')) {
            $transferNested = count($e['extension'] ?? []);
        }
    }
    sort($urls);

    return [
        'top_level_keys' => array_values(array_diff(array_keys($payload), ['meta'])),
        'extension_urls' => $urls,
        'extension_count' => count($ext),
        'transfer_details_fields' => $transferNested,
        'has_partOf' => isset($payload['partOf']),
        'partOf_ref' => $payload['partOf']['reference'] ?? null,
        'diagnosis_count' => count($payload['diagnosis'] ?? []),
        'reasonCode_count' => count($payload['reasonCode'] ?? []),
        'subject' => $payload['subject']['reference'] ?? null,
        'type_display' => $payload['type'][0]['coding'][0]['display'] ?? null,
        'json_bytes' => strlen(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)),
    ];
}

function deepDiffKeys($a, $b, string $prefix = ''): array
{
    $diffs = [];
    if (is_array($a) && is_array($b)) {
        $keys = array_unique(array_merge(array_keys($a), array_keys($b)));
        sort($keys);
        foreach ($keys as $k) {
            $path = $prefix === '' ? (string) $k : "{$prefix}.{$k}";
            $hasA = array_key_exists($k, $a);
            $hasB = array_key_exists($k, $b);
            if (!$hasA || !$hasB) {
                $diffs[] = $path . ' (' . ($hasA ? 'only visit-first' : 'only independent') . ')';
                continue;
            }
            if (is_array($a[$k]) && is_array($b[$k])) {
                $diffs = array_merge($diffs, deepDiffKeys($a[$k], $b[$k], $path));
            } elseif ($a[$k] !== $b[$k]) {
                $diffs[] = $path;
            }
        }
    } elseif ($a !== $b) {
        $diffs[] = $prefix;
    }

    return $diffs;
}

$allOk = true;
echo "=== TRANSFER INDEPENDENCE PAYLOAD CHECK ===\n";
echo 'Policy (current env): ' . RhieTransferUploadPolicy::modeLabel() . "\n\n";

foreach ($ids as $id) {
    echo "--- encount_id: {$id} ---\n";

    putenv('RHIE_TRANSFER_REQUIRE_VISIT=1');
    putenv('RHIE_TRANSFER_INCLUDE_PARTOF=1');
    RhieTransferUploadPolicy::resetCache();
    $visitFirst = RhieFullTransferPayloadBuilder::build(
        $model->getAggregateByEncountId($id) ?? []
    );

    putenv('RHIE_TRANSFER_REQUIRE_VISIT=0');
    putenv('RHIE_TRANSFER_INCLUDE_PARTOF=1');
    RhieTransferUploadPolicy::resetCache();
    $independent = RhieFullTransferPayloadBuilder::build(
        $model->getAggregateByEncountId($id) ?? []
    );

    // Preview path (dry-run) under independent policy
    RhieTransferUploadPolicy::resetCache();
    $ctrl = new UploadFullTransferEncounterController(
        $model,
        new FullTransferEncounterUploadModel($db),
        new RhieHieClient($hieConfig),
        new RhieLogger('verify_independence'),
        false
    );
    $preview = $ctrl->previewPayload($id);

    $pVisit = $visitFirst['payload'] ?? null;
    $pIndep = $independent['payload'] ?? null;
    $pPreview = $preview['payload'] ?? null;

    if ($pVisit === null || $pIndep === null) {
        echo json_encode([
            'error' => 'build failed',
            'visit_first_errors' => $visitFirst['errors'],
            'independent_errors' => $independent['errors'],
        ], JSON_PRETTY_PRINT) . "\n\n";
        $allOk = false;
        continue;
    }

    $diff = deepDiffKeys($pVisit, $pIndep);
    $previewDiff = $pPreview !== null ? deepDiffKeys($pIndep, $pPreview) : ['preview missing payload'];
    $valIndep = RhieFullTransferValidator::validate($pIndep);

    $report = [
        'visit_first_fp' => payloadFingerprint($pVisit),
        'independent_fp' => payloadFingerprint($pIndep),
        'payload_identical' => $diff === [],
        'payload_diff_paths' => array_slice($diff, 0, 20),
        'preview_matches_independent' => $previewDiff === [],
        'preview_diff_paths' => array_slice($previewDiff, 0, 20),
        'preview_success' => (bool) ($preview['success'] ?? false),
        'preview_warnings' => $preview['warnings'] ?? [],
        'independent_validation' => $valIndep,
        'upload_policy' => RhieTransferUploadPolicy::modeLabel(),
    ];

    if ($diff !== [] || $previewDiff !== [] || !$valIndep['valid']) {
        $allOk = false;
    }

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";
}

echo "--- SUMMARY ---\n";
echo json_encode(['all_ok' => $allOk, 'samples' => count($ids)], JSON_PRETTY_PRINT) . "\n";
exit($allOk ? 0 : 1);
