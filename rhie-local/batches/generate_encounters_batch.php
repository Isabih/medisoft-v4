<?php
// rhie-local/batches/generate_encounters_batch.php
//
// Usage:
//   php generate_encounters_batch.php                # all (hot-first order within range)
//   php generate_encounters_batch.php --scope=hot     # today / RHIE_HOT_DAYS only (sync priority)
//   php generate_encounters_batch.php --scope=backfill  # older than hot window (background)

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/batch_helpers.php';
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

$rebuild = require __DIR__ . '/../config/rebuild.php';
$baselineStart = $rebuild['start_date'];

$scope = RhieSyncPriority::SCOPE_ALL;
foreach ($argv ?? [] as $arg) {
    if (preg_match('/^--scope=(hot|backfill|all)$/i', $arg, $m)) {
        $scope = strtolower($m[1]);
    }
}

[$rangeStart, $rangeEnd, $resolvedScope] = RhieSyncPriority::resolveGenerateRange($baselineStart, $scope);

echo '📅 Processing baseline (HC pull date): ' . RhieProcessingBaseline::startDate() . PHP_EOL;
$minReferralDate = RhieReferralScope::minReferralDate();
echo '📅 Min referral date (upload filter): '
    . ($minReferralDate ?? '(disabled)') . PHP_EOL;
echo '🔥 Sync priority: hot_days=' . RhieSyncPriority::hotDays()
    . ' hot_since=' . RhieSyncPriority::hotSinceDate()
    . " scope={$resolvedScope} range={$rangeStart} → {$rangeEnd}" . PHP_EOL;

if ($resolvedScope === RhieSyncPriority::SCOPE_BACKFILL
    && $rangeStart === $rangeEnd
    && $rangeEnd >= RhieSyncPriority::hotSinceDate()) {
    echo "ℹ️ Backfill skipped — nothing older than the hot window." . PHP_EOL;
    exit(0);
}

$database = new Database();
$pdo = $database->connect();
$controller = new EncounterController($pdo);

echo "🟡 Starting batch encounter generation ({$resolvedScope}) from {$rangeStart} to {$rangeEnd}..." . PHP_EOL;

// Hot / express: only stage what unblocks transfer upload. Full clinical staging
// (complaint/vitals/diag/lab/med) ran for ~5 minutes and hit subprocess timeout,
// leaving today's transfers "Not queued" while MySQL flapped.
$hotOnly = ($resolvedScope === RhieSyncPriority::SCOPE_HOT);

echo "🔸 Generating visit encounters (same-day referral + clientts)..." . PHP_EOL;
$visitResult = $controller->generateEncountersVisit($rangeStart, $rangeEnd);
echo "✅ Visit: done"
    . " (inserted=" . ($visitResult['inserted'] ?? 0)
    . ", already=" . ($visitResult['already_exists'] ?? 0)
    . ", processed=" . ($visitResult['processed'] ?? 0) . ")"
    . PHP_EOL;

echo "🔸 Generating FULL_E_TRANSFER encounters (diagnosis + vitals" 
    . (RhieTransferUploadPolicy::requireVisitForUpload() ? ' + visit' : '; independent') . ")..." . PHP_EOL;
$fullTransferResult = $controller->generateEncountersFullTransfer($rangeStart, $rangeEnd);
echo "✅ FULL_E_TRANSFER: done"
    . " (inserted=" . ($fullTransferResult['inserted'] ?? 0)
    . ", no_visit=" . ($fullTransferResult['skipped_no_visit'] ?? 0)
    . ", no_diag=" . ($fullTransferResult['skipped_no_diagnosis'] ?? 0)
    . ", no_vitals=" . ($fullTransferResult['skipped_no_vitals'] ?? 0)
    . ", date_mismatch=" . ($fullTransferResult['skipped_date_mismatch'] ?? 0)
    . ", processed=" . ($fullTransferResult['processed'] ?? 0) . ")"
    . PHP_EOL;

// Auto-collect transfer_id/qr for hot referrals — no manual Collect click.
$collected = 0;
try {
    $modelPath = dirname(__DIR__, 2) . '/transfert/models/ReferralModel.php';
    if (is_file($modelPath)) {
        require_once $modelPath;
        $referralModel = new ReferralModel();
        $ids = $pdo->query(
            "SELECT r.id
             FROM referral r
             INNER JOIN upid_patients up ON up.patient_id = r.client_id
               AND up.status = 2
               AND up.upid NOT LIKE 'UP%'
               AND up.upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
             WHERE r.deleted = 0
               AND r.referral_date >= '{$rangeStart} 00:00:00'
               AND r.referral_date <= '{$rangeEnd} 23:59:59'
               AND (r.transfer_id IS NULL OR r.transfer_id = '' OR r.qr_code IS NULL OR r.qr_code = '')
             ORDER BY r.id DESC
             LIMIT 200"
        )->fetchAll(PDO::FETCH_COLUMN) ?: [];
        foreach ($ids as $rid) {
            try {
                $out = $referralModel->collectTransferIdentityAndResetFullETransfer((int) $rid);
                if (!empty($out['collected']) || trim((string) ($out['transfer_id'] ?? '')) !== '') {
                    $collected++;
                }
            } catch (Throwable $ignored) {
            }
        }
    }
} catch (Throwable $e) {
    echo '⚠️ Auto-collect transfer IDs skipped: ' . $e->getMessage() . PHP_EOL;
}
if ($collected > 0) {
    echo "⚡ Auto-collected transfer_id/qr for {$collected} referral(s)." . PHP_EOL;
}

if ($hotOnly) {
    echo "⚡ Hot scope: skipping clinical/referral bulk staging (runs on full/backfill cycles)." . PHP_EOL;
    echo "🎉 Encounter generation complete (scope={$resolvedScope}, transfer-fast)." . PHP_EOL;
    exit(0);
}

echo "🔸 Generating referral encounter_patients..." . PHP_EOL;
$controller->generateReferralEncounters($rangeStart, $rangeEnd);
echo "✅ Referral: done" . PHP_EOL;

echo "🔸 Generating Complaint encounters..." . PHP_EOL;
$controller->generateComplaintEncounters($rangeStart, $rangeEnd);
echo "✅ Complaint: done" . PHP_EOL;

echo "🔸 Generating Vital encounters..." . PHP_EOL;
$controller->generateVitalSignEncounters($rangeStart, $rangeEnd);
echo "✅ Vital Sign: done" . PHP_EOL;

echo "🔸 Generating diag encounters..." . PHP_EOL;
$controller->generateDiagEncounters($rangeStart, $rangeEnd);
echo "✅ Diagnostic: done" . PHP_EOL;

echo "🔸 Generating lab request encounters..." . PHP_EOL;
$controller->generateLabRequestEncounters($rangeStart, $rangeEnd);
echo "✅ Lab Request: done" . PHP_EOL;

echo "🔸 Generating lab encounters..." . PHP_EOL;
$controller->generateLabEncounters($rangeStart, $rangeEnd);
echo "✅ Lab: done" . PHP_EOL;

echo "🔸 Generating medicine encounters..." . PHP_EOL;
$controller->generateEncountersFromOrders($rangeStart, 'med', 'MEDICINE_ENCOUNTER', $rangeEnd);
echo "✅ Medicine: done" . PHP_EOL;

echo "🎉 Encounter generation complete (scope={$resolvedScope})." . PHP_EOL;

if (defined('RHIE_BATCH_CHILD') && RHIE_BATCH_CHILD) {
    exit(0);
}
