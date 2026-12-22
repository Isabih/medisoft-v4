<?php

// Stray echo/notices from included libraries must never corrupt the JSON body.
ob_start();
ini_set('display_errors', '0');
register_shutdown_function(static function (): void {
    $out = '';
    while (ob_get_level() > 0) {
        $out = ob_get_clean() . $out;
    }
    $start = strpos($out, '{');
    if ($start !== false && $start > 0) {
        error_log('push_all_transfers.php stray output: ' . substr($out, 0, $start));
        $out = substr($out, $start);
    }
    echo $out;
});

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../models/TransferDashboardModel.php';
require_once __DIR__ . '/../../rhie-local/services/RealtimeTransferService.php';
require_once __DIR__ . '/../../config/hie_link.php';

session_start();
if (empty($_SESSION['name'])) {
  http_response_code(401);
  echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
  exit;
}
session_write_close();

$from = trim((string) ($_POST['from'] ?? $_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_POST['to'] ?? $_GET['to'] ?? date('Y-m-d')));
$limit = (int) ($_POST['limit'] ?? $_GET['limit'] ?? 10);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
  http_response_code(422);
  echo json_encode(['status' => 'error', 'message' => 'Invalid date range']);
  exit;
}

$limit = max(1, min(50, $limit));
$excludeIds = array_map('intval', explode(',', (string) ($_POST['exclude'] ?? $_GET['exclude'] ?? '')));
// Each candidate can involve HIE calls (transfer + patient registry); give
// the chunk room to finish. The dashboard calls this repeatedly in small
// chunks so progress is visible and one slow transfer cannot stall the rest.
set_time_limit(300);

try {
  $model = new TransferDashboardModel();
  $db = $model->getConnection();
  $candidates = $model->listPushCandidates($from, $to, $limit, $excludeIds);

  $facilityId = (int) (function_exists('resolveFacilityIdFromDbName')
    ? (resolveFacilityIdFromDbName() ?? 0)
    : 0);
  if ($facilityId <= 0) {
    $facilityId = 1;
  }

  $uploaded = 0;
  $already = 0;
  $skipped = 0;
  $failed = 0;
  $results = [];
  $service = new RealtimeTransferService();

  foreach ($candidates as $candidate) {
    $referralId = (int) ($candidate['referral_id'] ?? 0);
    $entry = [
      'referral_id' => $referralId,
      'client_id' => (int) ($candidate['client_id'] ?? 0),
      'patient_name' => (string) ($candidate['patient_name'] ?? ''),
      'upid' => (string) ($candidate['upid'] ?? ''),
      'success' => false,
      'already_on_hie' => false,
      'skipped' => false,
      'message' => '',
      'patient_registration' => null,
    ];

    try {
      // Same path as a nurse save: stage if needed, collect transfer ID if
      // missing, send transfer first, then register the patient.
      $res = $service->processAfterReferralSave(
        $db,
        $facilityId,
        (int) ($candidate['client_id'] ?? 0),
        (string) ($candidate['referral_date'] ?? $from),
        $referralId,
        false,
        true,
        true
      );

      $entry['success'] = !empty($res['success']);
      $entry['skipped'] = !empty($res['skipped']);
      $entry['message'] = (string) ($res['message'] ?? '');
      $entry['patient_registration'] = $res['patient_registration'] ?? null;
      $entry['already_on_hie'] = $entry['success']
        && str_contains($entry['message'], 'already on HIE');

      if ($entry['already_on_hie']) {
        $already++;
      } elseif ($entry['success']) {
        $uploaded++;
      } elseif ($entry['skipped']) {
        $skipped++;
      } else {
        $failed++;
      }
    } catch (Throwable $e) {
      $failed++;
      $entry['message'] = $e->getMessage();
    }

    $results[] = $entry;
  }

  echo json_encode([
    'status' => 'success',
    'data' => [
      'attempted' => count($candidates),
      'uploaded' => $uploaded,
      'already_on_hie' => $already,
      'skipped' => $skipped,
      'failed' => $failed,
      'results' => $results,
    ],
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode([
    'status' => 'error',
    'message' => $e->getMessage(),
  ], JSON_UNESCAPED_UNICODE);
}
