<?php

require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../models/EncounterModel.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/../models/UploadEncounterModel.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';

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
    require_once dirname(__DIR__, 2) . '/config/hie.php';

    $date = date('Y-m-d', strtotime($referralDate));
    $result = [
      'success' => false,
      'steps' => [],
    ];

    try {
      $generateController = new EncounterController($db);
      ob_start();
      $generateController->generateEncountersVisit($date);
      $generateController->generateReferralEncounters($date);
      ob_end_clean();

      $visitStatus = $this->getVisitStatus($db, $clientId, $date);
      $result['steps'][] = ['step' => 'visit_status', 'status' => $visitStatus];

      $creds = [
        'url' => $GLOBALS['hie_url'] ?? '',
        'username' => $GLOBALS['hie_username'] ?? '',
        'password' => $GLOBALS['hie_password'] ?? '',
      ];

      $uploadModel = new UploadEncounterModel($db);
      $uploadController = new UploadVisitEncounterController($uploadModel, $creds);

      if ($visitStatus === 2) {
        $visitUpload = $uploadController->upload($clientId, $date, 'VISIT_ENCOUNTER', $facilityId);
        $result['steps'][] = ['step' => 'upload_visit', 'response' => $visitUpload];
        $visitStatus = $this->getVisitStatus($db, $clientId, $date);
      }

      if ($visitStatus !== 1) {
        $result['message'] = 'Parent visit encounter is not uploaded yet.';
        return $result;
      }

      $encounterResult = $uploadController->upload(
        $clientId,
        $date,
        'VISIT_ENCOUNTER_REF',
        $facilityId
      );
      $transferResult = $uploadController->upload(
        $clientId,
        $date,
        'TRANSFER_ENCOUNTER',
        $facilityId
      );

      $result['steps'][] = ['step' => 'upload_referral_encounter', 'response' => $encounterResult];
      $result['steps'][] = ['step' => 'upload_transfer', 'response' => $transferResult];
      $result['success'] = $this->responsesSuccessful($transferResult);
      $result['message'] = $result['success']
        ? 'Referral and transfer sent to HIE.'
        : 'Referral saved locally but HIE transfer upload failed.';

      if (!$result['success'] && !$fromRetry) {
        require_once __DIR__ . '/../models/UploadQueueModel.php';
        (new UploadQueueModel($db))->enqueueTransfer(
          $clientId,
          $date,
          $referralId,
          $result['message'] ?? 'transfer upload failed'
        );
        $result['queued_for_retry'] = true;
      }

      return $result;
    } catch (Throwable $e) {
      $result['message'] = $e->getMessage();

      try {
        if (!$fromRetry) {
          require_once __DIR__ . '/../models/UploadQueueModel.php';
          (new UploadQueueModel($db))->enqueueTransfer(
            $clientId,
            $date,
            $referralId,
            $e->getMessage()
          );
          $result['queued_for_retry'] = true;
        }
      } catch (Throwable $ignored) {
      }

      return $result;
    }
  }

  private function getVisitStatus(PDO $db, int $clientId, string $date): ?int
  {
    $sql = "SELECT rhie_status
            FROM encounter_main
            WHERE client_id = ?
              AND date = ?
              AND type = 'VISIT_ENCOUNTER'
            LIMIT 1";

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
