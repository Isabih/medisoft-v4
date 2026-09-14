<?php

/**
 * Realtime RHIE push after referral save (and retries).
 *
 * Sends ASAP when requirements are met:
 *   1) Patient UPID on HIE (or already uploaded)
 *   2) Same-day visit staged + uploaded
 *   3) Same-day diagnosis + vitals → FULL_E_TRANSFER staged
 *   4) FULL_E_TRANSFER uploaded (receiving hospital can see it)
 *
 * If clinical requirements are incomplete, returns a clear skip reason;
 * rhie-sync continues today-first + backfill in the normal way.
 *
 * Invoked from transfert/controllers/ReferralController.php on referral save.
 */
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';
require_once __DIR__ . '/../models/GetFullTransferEncounterModel.php';
require_once __DIR__ . '/../models/FullTransferEncounterUploadModel.php';

class RealtimeTransferService
{
  public function processAfterReferralSave(
    PDO $db,
    int $facilityId,
    int $clientId,
    string $referralDate,
    int $referralId,
    bool $fromRetry = false
  ): array {
    if (!defined('RHIE_BATCH_DIRECT')) {
      define('RHIE_BATCH_DIRECT', true);
    }

    require_once dirname(__DIR__, 2) . '/config/hie.php';

    $date = date('Y-m-d', strtotime($referralDate));
    $baseline = RhieProcessingBaseline::startDate();
    if ($date < $baseline) {
      return [
        'success' => false,
        'skipped' => true,
        'reason'  => "Referral date {$date} is before processing baseline {$baseline}",
        'steps'   => [],
      ];
    }

    $minReferralDate = RhieReferralScope::minReferralDate();
    if ($minReferralDate !== null && $date < $minReferralDate) {
      return [
        'success' => false,
        'skipped' => true,
        'reason'  => "Referral date {$date} is before upload.min_referral_date {$minReferralDate}",
        'steps'   => [],
      ];
    }

    $result = [
      'success' => false,
      'skipped' => false,
      'steps' => [],
    ];

    try {
      $generateController = new EncounterController($db);

      $visitEnsure = $generateController->ensureVisitEncounterForClient($clientId, $date);
      $result['steps'][] = array_merge(['step' => 'ensure_visit'], $visitEnsure);

      if (!$visitEnsure['ok']) {
        $result['skipped'] = true;
        $result['message'] = $visitEnsure['reason']
          ?? 'Visit not ready — transfer will retry when same-day visit exists.';
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry);
        return $result;
      }

      $referralEnsure = $generateController->ensureReferralEncounterForClient(
        $clientId,
        $date,
        $referralId > 0 ? $referralId : null
      );
      $result['steps'][] = array_merge(['step' => 'ensure_referral'], $referralEnsure);

      $hieConfig = require __DIR__ . '/../config/hie_client.php';
      $hieClient = new RhieHieClient($hieConfig);

      $visitRead = new GetVisitEncounterModel($db);
      $visitWrite = new VisitEncounterUploadModel($db);
      $visitController = new UploadVisitEncounterController(
        $visitRead,
        $visitWrite,
        $hieClient,
        new RhieLogger('visit_encounter_realtime'),
        false
      );

      $visitStatus = $this->getEncounterStatus($db, $clientId, $date, 'VISIT_ENCOUNTER');
      $result['steps'][] = ['step' => 'visit_status', 'status' => $visitStatus];

      if ($visitStatus !== RhieStatus::UPLOADED) {
        $visitEncountId = $visitRead->getEncountIdByClientAndDate($clientId, $date);
        $visitUpload = $visitEncountId !== null
          ? $visitController->processVisit($visitEncountId)
          : ['success' => false, 'errors' => ['No VISIT_ENCOUNTER row for client/date']];
        $result['steps'][] = ['step' => 'upload_visit', 'response' => $visitUpload];
        $visitStatus = $this->getEncounterStatus($db, $clientId, $date, 'VISIT_ENCOUNTER');
        $result['steps'][] = ['step' => 'visit_status_after_upload', 'status' => $visitStatus];
      }

      if ($visitStatus !== RhieStatus::UPLOADED) {
        $result['message'] = 'Visit must upload to HIE before transfer. Will retry automatically.';
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry);
        return $result;
      }

      // FULL_E_TRANSFER only when same-day diagnosis + vitals exist (receiving hospital package).
      $fullEnsure = $generateController->ensureFullTransferEncounterForClient(
        $clientId,
        $date,
        $referralId > 0 ? $referralId : null
      );
      $result['steps'][] = array_merge(['step' => 'ensure_full_transfer'], $fullEnsure);

      if (empty($fullEnsure['ready']) || empty($fullEnsure['ok'])) {
        $result['skipped'] = true;
        $result['message'] = $fullEnsure['reason']
          ?? 'Transfer not complete yet (need same-day diagnosis + vitals). Sync will send when ready.';
        // Do not treat incomplete clinical as hard failure — normal sync / later retry.
        return $result;
      }

      $transferRead = new GetFullTransferEncounterModel($db);
      $transferWrite = new FullTransferEncounterUploadModel($db);
      $transferController = new UploadFullTransferEncounterController(
        $transferRead,
        $transferWrite,
        $hieClient,
        new RhieLogger('full_transfer_encounter_realtime'),
        false
      );

      $transferEncountId = $fullEnsure['encount_id']
        ?? $transferRead->getEncountIdByClientAndDate($clientId, $date);

      if ($transferEncountId === null) {
        $result['message'] = 'FULL_E_TRANSFER staged but encount_id not found.';
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry);
        return $result;
      }

      $already = $this->getEncounterStatus($db, $clientId, $date, 'FULL_E_TRANSFER');
      if ($already === RhieStatus::UPLOADED) {
        $result['success'] = true;
        $result['message'] = 'Transfer already on HIE.';
        $result['steps'][] = ['step' => 'full_transfer_status', 'status' => $already];
        return $result;
      }

      $transferUpload = $transferController->processFullTransfer($transferEncountId);
      $result['steps'][] = ['step' => 'upload_full_transfer', 'response' => $transferUpload];
      $result['success'] = ($transferUpload['success'] ?? false) === true;
      $result['message'] = $result['success']
        ? 'Visit and transfer sent to HIE (receiving hospital can see it).'
        : ($transferUpload['errors'][0] ?? 'Transfer upload failed — will retry.');

      if (!$result['success']) {
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry);
      }

      return $result;
    } catch (Throwable $e) {
      $result['message'] = $e->getMessage();
      $this->maybeEnqueue($db, $clientId, $date, $referralId, $e->getMessage(), $fromRetry);
      return $result;
    }
  }

  private function getEncounterStatus(PDO $db, int $clientId, string $date, string $type): ?int
  {
    $sql = 'SELECT rhie_status FROM encounter_main
            WHERE client_id = ? AND date = ? AND type = ? LIMIT 1';
    $stmt = $db->prepare($sql);
    $stmt->execute([$clientId, $date, $type]);
    $status = $stmt->fetchColumn();

    return $status === false ? null : (int) $status;
  }

  private function maybeEnqueue(
    PDO $db,
    int $clientId,
    string $date,
    int $referralId,
    string $message,
    bool $fromRetry
  ): void {
    if ($fromRetry) {
      return;
    }

    try {
      $queuePath = dirname(__DIR__, 2) . '/rhie/models/UploadQueueModel.php';
      if (!is_file($queuePath)) {
        return;
      }
      require_once $queuePath;
      (new UploadQueueModel($db))->enqueueTransfer($clientId, $date, $referralId, $message);
    } catch (Throwable $ignored) {
    }
  }
}
