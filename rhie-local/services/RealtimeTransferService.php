<?php

/**
 * Realtime RHIE generation after referral save.
 *
 * Authoritative implementation — uses rhie-local EncounterController and upload controllers.
 * Invoked from transfert/controllers/ReferralController.php when a referral is saved.
 *
 * Business rule: only referred patients (referral row must exist — enforced in ensure* methods).
 */
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../controllers/UploadTransferEncounterController.php';
require_once __DIR__ . '/../models/GetVisitEncounterModel.php';
require_once __DIR__ . '/../models/VisitEncounterUploadModel.php';
require_once __DIR__ . '/../models/GetTransferEncounterModel.php';
require_once __DIR__ . '/../models/TransferEncounterUploadModel.php';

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
      'steps' => [],
    ];

    try {
      $generateController = new EncounterController($db);

      $visitEnsure = $generateController->ensureVisitEncounterForClient($clientId, $date);
      $result['steps'][] = array_merge(['step' => 'ensure_visit'], $visitEnsure);

      if (!$visitEnsure['ok']) {
        $result['message'] = $visitEnsure['reason'];
        return $result;
      }

      $referralEnsure = $generateController->ensureReferralEncounterForClient(
        $clientId,
        $date,
        $referralId > 0 ? $referralId : null
      );
      $result['steps'][] = array_merge(['step' => 'ensure_referral'], $referralEnsure);

      if (!$referralEnsure['ok']) {
        $result['message'] = $referralEnsure['reason'];
        return $result;
      }

      $visitStatus = $this->getVisitEncounterStatus($db, $clientId, $date);
      $result['steps'][] = ['step' => 'visit_status', 'status' => $visitStatus];

      $hieConfig = require __DIR__ . '/../config/hie_client.php';
      $readModel = new GetVisitEncounterModel($db);
      $writeModel = new VisitEncounterUploadModel($db);
      $visitController = new UploadVisitEncounterController(
        $readModel,
        $writeModel,
        new RhieHieClient($hieConfig),
        new RhieLogger('visit_encounter_realtime'),
        false
      );

      if ($visitStatus !== 1) {
        $encountId = $readModel->getEncountIdByClientAndDate($clientId, $date);
        $visitUpload = $encountId !== null
          ? $visitController->processVisit($encountId)
          : ['success' => false, 'errors' => ['No VISIT_ENCOUNTER row for client/date']];
        $result['steps'][] = ['step' => 'upload_visit', 'response' => $visitUpload];
        $visitStatus = $this->getVisitEncounterStatus($db, $clientId, $date);
        $result['steps'][] = ['step' => 'visit_status_after_upload', 'status' => $visitStatus];
      }

      if ($visitStatus !== 1) {
        $result['message'] = $visitStatus === null
          ? 'Visit encounter could not be created for this referred client and date.'
          : 'Parent visit encounter is not uploaded yet.';
        return $result;
      }

      $transferReadModel = new GetTransferEncounterModel($db);
      $transferWriteModel = new TransferEncounterUploadModel($db);
      $transferController = new UploadTransferEncounterController(
        $transferReadModel,
        $transferWriteModel,
        new RhieHieClient($hieConfig),
        new RhieLogger('transfer_encounter_realtime'),
        false
      );

      $transferEncountId = $transferReadModel->getEncountIdByClientAndDate($clientId, $date);
      $transferUpload = $transferEncountId !== null
        ? $transferController->processTransfer($transferEncountId)
        : ['success' => false, 'errors' => ['No E_TRANSFER row for client/date']];

      $result['steps'][] = ['step' => 'upload_transfer', 'response' => $transferUpload];
      $result['success'] = ($transferUpload['success'] ?? false) === true;
      $result['message'] = $result['success']
        ? 'Visit and transfer encounters uploaded to HIE.'
        : ($transferUpload['errors'][0] ?? 'Transfer upload failed.');

      if (!$result['success'] && !$fromRetry) {
        $queuePath = dirname(__DIR__, 2) . '/rhie/models/UploadQueueModel.php';
        if (is_file($queuePath)) {
          require_once $queuePath;
          (new UploadQueueModel($db))->enqueueTransfer(
            $clientId,
            $date,
            $referralId,
            $result['message'] ?? 'transfer upload failed'
          );
          $result['queued_for_retry'] = true;
        }
      }

      return $result;
    } catch (Throwable $e) {
      $result['message'] = $e->getMessage();

      try {
        if (!$fromRetry) {
          $queuePath = dirname(__DIR__, 2) . '/rhie/models/UploadQueueModel.php';
          if (is_file($queuePath)) {
            require_once $queuePath;
            (new UploadQueueModel($db))->enqueueTransfer(
              $clientId,
              $date,
              $referralId,
              $e->getMessage()
            );
            $result['queued_for_retry'] = true;
          }
        }
      } catch (Throwable $ignored) {
      }

      return $result;
    }
  }

  private function getVisitEncounterStatus(PDO $db, int $clientId, string $date): ?int
  {
    $sql = "SELECT rhie_status FROM encounter_main
            WHERE client_id = ? AND date = ? AND type = 'VISIT_ENCOUNTER' LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$clientId, $date]);
    $status = $stmt->fetchColumn();

    return $status === false ? null : (int) $status;
  }

  private function responsesSuccessful(array $responses): bool
  {
    foreach ($responses as $response) {
      $code = (int) ($response['http_code'] ?? 0);

      if (!in_array($code, [200, 201], true)) {
        return false;
      }
    }

    return !empty($responses);
  }
}
