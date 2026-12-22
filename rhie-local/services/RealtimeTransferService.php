<?php

/**
 * Realtime RHIE push after referral save (and retries).
 *
 * Priority path (ambulance / same-day transfer):
 *   1) FULL_E_TRANSFER staged (diagnosis + vitals already required by referral UI)
 *   2) FULL_E_TRANSFER create or update on HIE immediately (transfer-first:
 *      the patient Client Registry upload no longer blocks or precedes it)
 *   3) Patient registered on Client Registry right after the transfer;
 *      upid_patients.status = 2 only when the registry confirms
 *   4) Same-day visit / other clinical encounters (visit-first mode only
 *      gates the transfer; otherwise they follow in parallel via sync)
 *
 * Nurse updates reuse the same referral row + Encounter UUID → HIE PUT.
 *
 * Invoked from transfert/controllers/ReferralController.php on referral save.
 */
require_once __DIR__ . '/../lib/RhieProcessingBaseline.php';
require_once __DIR__ . '/../lib/RhieReferralScope.php';
require_once __DIR__ . '/../lib/RhieStatus.php';
require_once __DIR__ . '/../lib/RhieSyncPriority.php';
require_once __DIR__ . '/../lib/RhieTransferUploadPolicy.php';
require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/../controllers/EncounterController.php';
require_once __DIR__ . '/../config/hie_client.php';
require_once __DIR__ . '/../lib/RhieHieClient.php';
require_once __DIR__ . '/../lib/RhieLogger.php';
require_once __DIR__ . '/../controllers/UploadPatientController.php';
require_once __DIR__ . '/../controllers/UploadVisitEncounterController.php';
require_once __DIR__ . '/../controllers/UploadFullTransferEncounterController.php';
require_once __DIR__ . '/../models/GetPatientModel.php';
require_once __DIR__ . '/../models/PatientRegistryModel.php';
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
    bool $fromRetry = false,
    bool $forceResync = false,
    bool $immediate = false
  ): array {
    if (!defined('RHIE_BATCH_DIRECT')) {
      define('RHIE_BATCH_DIRECT', true);
    }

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
      'force_resync' => $forceResync,
    ];

    try {
      $hieConfig = require __DIR__ . '/../config/hie_client.php';
      $hieClient = new RhieHieClient($hieConfig);

      $transferStatus = $this->getEncounterStatus($db, $clientId, $date, 'FULL_E_TRANSFER');
      $restartChain = $forceResync
        || $transferStatus === RhieStatus::PENDING
        || $transferStatus === RhieStatus::ERROR
        || $this->needsResyncFlag($db, $clientId, $date);

      // Pending, error, or a same-client update: walk patient → visit → transfer → clinical again.
      // A button click sends now and does not knock an uploaded visit back to pending.
      if ($restartChain) {
        $this->resetSameDayChainToPending($db, $clientId, $date, !$immediate);
        $result['steps'][] = ['step' => 'reset_chain_pending', 'immediate' => $immediate];
      }

      // Transfer-first: only a valid UPID is needed to build/send the transfer.
      // The patient is posted to the Client Registry right AFTER the transfer
      // succeeds (UploadFullTransferEncounterController) and marked uploaded
      // (status 2) only on registry confirmation — no patient HTTP call here,
      // so the transfer leaves immediately. Set
      // RHIE_TRANSFER_SEND_BEFORE_REGISTRY=0 to restore the old blocking order.
      if (RhieTransferUploadPolicy::sendBeforeClientRegistry()) {
        $upidRow = $this->getPrimaryUpidRow($db, $clientId);
        if ($upidRow === null) {
          $patientStep = [
            'ok' => false,
            'reason' => 'Patient has no valid UPID — register client before transfer.',
          ];
          $result['steps'][] = array_merge(['step' => 'ensure_patient'], $patientStep);
          $result['message'] = $patientStep['reason'];
          $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
          $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
          return $result;
        }
        $result['steps'][] = [
          'step' => 'ensure_patient',
          'ok' => true,
          'upid' => $upidRow['upid'],
          'status' => $upidRow['status'],
          'note' => (int) $upidRow['status'] === RhieStatus::UPID_UPLOADED
            ? 'already_registered'
            : 'deferred_until_after_transfer',
        ];
        $result['patient_upid'] = $upidRow['upid'];
      } else {
        // Legacy order: client register must upload before the transfer.
        $patientStep = $this->ensurePatientUploaded($db, $hieClient, $clientId, $restartChain);
        $result['steps'][] = array_merge(['step' => 'ensure_patient'], $patientStep);
        if (empty($patientStep['ok'])) {
          $result['message'] = $patientStep['reason']
            ?? ($immediate
              ? 'Patient (client register) was not uploaded to HIE.'
              : 'Patient (client register) must upload to HIE before transfer. Will retry automatically.');
          $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
          $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
          return $result;
        }
      }

      $generateController = new EncounterController($db);

      if (RhieTransferUploadPolicy::requireVisitForUpload()) {
        $visitEnsure = $generateController->ensureVisitEncounterForClient($clientId, $date);
        $result['steps'][] = array_merge(['step' => 'ensure_visit'], $visitEnsure);

        if (!$visitEnsure['ok']) {
          $result['skipped'] = true;
          $result['message'] = $visitEnsure['reason']
            ?? ($immediate
              ? 'Visit is not ready, so this transfer was not sent.'
              : 'Visit not ready — transfer will retry when same-day visit exists.');
          $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
          $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
          return $result;
        }

        $referralEnsure = $generateController->ensureReferralEncounterForClient(
          $clientId,
          $date,
          $referralId > 0 ? $referralId : null
        );
        $result['steps'][] = array_merge(['step' => 'ensure_referral'], $referralEnsure);

        $visitRead = new GetVisitEncounterModel($db);
        $visitWrite = new VisitEncounterUploadModel($db);
        $visitController = new UploadVisitEncounterController(
          $visitRead,
          $visitWrite,
          $hieClient,
          new RhieLogger('visit_encounter_realtime'),
          false,
          // Transfer-first: patient registers after the transfer, not after its visit.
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
          $result['message'] = $immediate
            ? 'Visit was not uploaded to HIE, so this transfer was not sent.'
            : 'Visit must upload to HIE before transfer. Will retry automatically.';
          $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
          $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
          return $result;
        }
      } else {
        $result['steps'][] = [
          'step' => 'upload_policy',
          'mode' => RhieTransferUploadPolicy::modeLabel(),
          'ok' => true,
        ];
        // Independent upload still needs a local visit UUID when MoH payload includes partOf.
        if (RhieTransferUploadPolicy::includePartOfInPayload()) {
          $visitForPartOf = $generateController->ensureVisitEncounterForPartOf($clientId, $date);
          $result['steps'][] = array_merge(['step' => 'ensure_visit_for_partof'], $visitForPartOf);
        }
      }

      // FULL_E_TRANSFER when same-day diagnosis + vitals exist (referral UI already requires them).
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
        $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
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
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
        $this->noteImmediateFailure($db, $clientId, $date, (string) $result['message'], $immediate);
        return $result;
      }

      $already = $this->getEncounterStatus($db, $clientId, $date, 'FULL_E_TRANSFER');
      $needsResync = $forceResync
        || $already !== RhieStatus::UPLOADED
        || $this->needsResyncFlag($db, $clientId, $date);

      // Nurse update / dirty: reset to PENDING so processFullTransfer GETs UUID → PUT on HIE.
      if ($needsResync && $already === RhieStatus::UPLOADED) {
        $transferWrite->markDirtyForClientDate($clientId, $date, $forceResync ? 'nurse_referral_update' : 'realtime_resync');
        $result['steps'][] = ['step' => 'mark_dirty_for_update', 'encount_id' => $transferEncountId];
      }

      if (!$needsResync) {
        $result['success'] = true;
        $result['message'] = 'Transfer already on HIE.';
        $result['steps'][] = ['step' => 'full_transfer_status', 'status' => $already];
        return $result;
      }

      // Collect transfer_id/qr automatically before upload (no manual Collect click).
      if ($referralId > 0) {
        $identityStep = $this->ensureTransferIdentity($db, $referralId);
        $result['steps'][] = array_merge(['step' => 'ensure_transfer_identity'], $identityStep);
      }

      $transferUpload = $transferController->processFullTransfer($transferEncountId);
      $result['steps'][] = ['step' => 'upload_full_transfer', 'response' => $transferUpload];
      $result['success'] = ($transferUpload['success'] ?? false) === true;
      $result['patient_registration'] = $transferUpload['patient_registration'] ?? null;
      $syncAction = (string) ($transferUpload['sync_action'] ?? '');
      if ($result['success']) {
        $result['message'] = $syncAction === 'update' || $forceResync
          ? 'Transfer updated on HIE (receiving hospital can see latest).'
          : 'Transfer sent to HIE (receiving hospital can see it).';
        $registration = $result['patient_registration'];
        if (is_array($registration) && !empty($registration['attempted']) && empty($registration['success'])) {
          $result['message'] .= ' Patient client-registry upload pending — will retry automatically.';
        }
      } else {
        $result['message'] = $transferUpload['errors'][0] ?? 'Transfer upload failed — will retry.';
      }

      if (!$result['success']) {
        $this->maybeEnqueue($db, $clientId, $date, $referralId, $result['message'], $fromRetry, $immediate);
      } elseif ($restartChain && !$immediate) {
        $clinical = $this->uploadSameDayClinical($db, $hieConfig, $clientId, $date);
        $result['steps'][] = ['step' => 'upload_other_encounters', 'response' => $clinical];
      } elseif ($restartChain) {
        // Immediate save: the transfer is already on HIE. Same-day clinical
        // encounters follow via the sync daemon's hot cycle instead of
        // delaying this response (and they were uploaded twice previously).
        $result['steps'][] = [
          'step' => 'defer_other_encounters',
          'ok' => true,
          'note' => 'same-day clinical encounters deferred to sync hot cycle',
        ];
      }

      return $result;
    } catch (Throwable $e) {
      $result['message'] = $e->getMessage();
      $this->maybeEnqueue($db, $clientId, $date, $referralId, $e->getMessage(), $fromRetry, $immediate);
      $this->noteImmediateFailure($db, $clientId, $date, $e->getMessage(), $immediate);
      return $result;
    }
  }

  /**
   * Upload client register (patient) to HIE if not already uploaded.
   * A restart still posts an already-uploaded patient; HTTP 409 counts as present.
   *
   * @return array{ok:bool,reason?:string,uploaded?:bool,status?:int|null,response?:mixed,note?:string}
   */
  private function noteImmediateFailure(PDO $db, int $clientId, string $date, string $message, bool $immediate): void
  {
    if (!$immediate) {
      return;
    }
    $message = trim($message);
    if ($message === '') {
      return;
    }
    $stmt = $db->prepare(
      "SELECT encount_id FROM encounter_main
       WHERE client_id = ? AND date = ? AND type = 'FULL_E_TRANSFER'
       LIMIT 1"
    );
    $stmt->execute([$clientId, $date]);
    $encountId = $stmt->fetchColumn();
    if ($encountId === false || $encountId === '') {
      return;
    }
    $write = new FullTransferEncounterUploadModel($db);
    $write->markError((string) $encountId, $message, null, 'upload');
  }

  private function ensurePatientUploaded(PDO $db, RhieHieClient $hieClient, int $clientId, bool $repostIfUploaded = false): array
  {
    $upidRow = $this->getPrimaryUpidRow($db, $clientId);
    if ($upidRow === null) {
      return [
        'ok' => false,
        'reason' => 'Patient has no valid UPID — register client before transfer.',
      ];
    }

    $upid = (string) $upidRow['upid'];
    $status = isset($upidRow['status']) ? (int) $upidRow['status'] : null;

    if ($status === RhieStatus::UPID_UPLOADED && !$repostIfUploaded) {
      return ['ok' => true, 'uploaded' => false, 'status' => $status, 'upid' => $upid];
    }

    $patientController = new UploadPatientController(
      new GetPatientModel($db),
      new PatientRegistryModel($db),
      $hieClient,
      new RhieLogger('patient_registry_realtime'),
      false
    );

    $upload = $patientController->processUpid($upid, $clientId);
    $statusAfter = $this->getUpidStatus($db, $upid);

    if (($upload['success'] ?? false) === true || $statusAfter === RhieStatus::UPID_UPLOADED) {
      return [
        'ok' => true,
        'uploaded' => true,
        'status' => $statusAfter,
        'upid' => $upid,
        'response' => $upload,
      ];
    }

    // Already registered locally: a failed re-post must not block this transfer.
    if ($repostIfUploaded && $status === RhieStatus::UPID_UPLOADED) {
      return [
        'ok' => true,
        'uploaded' => false,
        'status' => $status,
        'upid' => $upid,
        'response' => $upload,
        'note' => 'already_registered',
      ];
    }

    if ($repostIfUploaded && $this->patientFoundOnHie($hieClient, $upid)) {
      return [
        'ok' => true,
        'uploaded' => false,
        'status' => $statusAfter,
        'upid' => $upid,
        'response' => $upload,
        'note' => 'already_on_hie',
      ];
    }

    return [
      'ok' => false,
      'reason' => $upload['errors'][0] ?? 'Patient client-register upload to HIE failed.',
      'status' => $statusAfter,
      'upid' => $upid,
      'response' => $upload,
    ];
  }

  /**
   * Pending / same-client update: clinical rows go back to pending.
   * The upload timestamp is left as-is (column is NOT NULL).
   * A manual Upload/Resync does not reset a visit that is already on HIE.
   */
  private function resetSameDayChainToPending(PDO $db, int $clientId, string $date, bool $resetVisit): void
  {
    if ($resetVisit) {
      $visit = $db->prepare(
        "UPDATE encounter_main
         SET rhie_status = :status
         WHERE client_id = :client_id
           AND date = :date
           AND type = 'VISIT_ENCOUNTER'"
      );
      $visit->execute([
        ':status' => RhieStatus::PENDING,
        ':client_id' => $clientId,
        ':date' => $date,
      ]);
    }

    $clinical = $db->prepare(
      "UPDATE encounter_patients
       SET rhie_status = :status
       WHERE client_id = :client_id
         AND date = :date
         AND type IN ('complaint','vital_sign','diagnostic','lab_request','lab','MEDICINE_ENCOUNTER','referral')"
    );
    $clinical->execute([
      ':status' => RhieStatus::PENDING,
      ':client_id' => $clientId,
      ':date' => $date,
    ]);
  }

  /**
   * @param array<string, mixed> $hieConfig
   * @return array{attempted:int,uploaded:int,failed:int,details:list<array<string,mixed>>}
   */
  private function uploadSameDayClinical(PDO $db, array $hieConfig, int $clientId, string $date): array
  {
    require_once __DIR__ . '/../controllers/UploadManagerController.php';

    return (new UploadManagerController($db, $hieConfig))->uploadSameDayClinicalEncounters($clientId, $date);
  }

  private function patientFoundOnHie(RhieHieClient $hieClient, string $upid): bool
  {
    try {
      $check = $hieClient->getPatientByIdentifier($upid);
    } catch (Throwable $ignored) {
      return false;
    }

    $response = $check['response_json'] ?? null;
    if (!is_array($response)) {
      return false;
    }
    if (($response['resourceType'] ?? '') === 'Patient') {
      return true;
    }
    if (($response['resourceType'] ?? '') !== 'Bundle') {
      return false;
    }
    foreach ($response['entry'] ?? [] as $entry) {
      if (($entry['resource']['resourceType'] ?? '') === 'Patient') {
        return true;
      }
    }

    return false;
  }

  /**
   * @return array{upid:string,status:int|null}|null
   */
  private function getPrimaryUpidRow(PDO $db, int $clientId): ?array
  {
    $sql = "SELECT upid, status FROM upid_patients
            WHERE patient_id = ?
              AND upid NOT LIKE 'UP%'
              AND upid REGEXP '^[0-9]{6}-[0-9]{4}-[0-9]{4}$'
            ORDER BY
              CASE WHEN status = " . (int) RhieStatus::UPID_UPLOADED . " THEN 0 ELSE 1 END,
              updated_at DESC,
              upid ASC
            LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$clientId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row === false ? null : [
      'upid' => (string) $row['upid'],
      'status' => isset($row['status']) ? (int) $row['status'] : null,
    ];
  }

  private function getUpidStatus(PDO $db, string $upid): ?int
  {
    $stmt = $db->prepare('SELECT status FROM upid_patients WHERE upid = ? LIMIT 1');
    $stmt->execute([$upid]);
    $status = $stmt->fetchColumn();

    return $status === false ? null : (int) $status;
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

  private function needsResyncFlag(PDO $db, int $clientId, string $date): bool
  {
    try {
      $sql = 'SELECT rhie_needs_resync FROM encounter_main
              WHERE client_id = ? AND date = ? AND type = \'FULL_E_TRANSFER\' LIMIT 1';
      $stmt = $db->prepare($sql);
      $stmt->execute([$clientId, $date]);
      $flag = $stmt->fetchColumn();

      return $flag !== false && (int) $flag === 1;
    } catch (Throwable $ignored) {
      return false;
    }
  }

  private function maybeEnqueue(
    PDO $db,
    int $clientId,
    string $date,
    int $referralId,
    string $message,
    bool $fromRetry,
    bool $immediate = false
  ): void {
    // Keep FULL_E_TRANSFER in the sync retry pool (PENDING/ERROR) so the daemon
    // re-sends without requiring a manual Upload/Resync click.
    $this->markTransferForAutomaticRetry($db, $clientId, $date, $message);

    if ($fromRetry || $immediate) {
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

  /**
   * Assign transfer_id + qr_code when missing so upload can proceed automatically.
   *
   * @return array{ok:bool,collected?:bool,skipped?:bool,transfer_id?:string,reason?:string}
   */
  private function ensureTransferIdentity(PDO $db, int $referralId): array
  {
    try {
      $stmt = $db->prepare(
        'SELECT transfer_id, qr_code FROM referral WHERE id = ? AND deleted = 0 LIMIT 1'
      );
      $stmt->execute([$referralId]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($row === false) {
        return ['ok' => false, 'reason' => 'Referral not found'];
      }
      $transferId = trim((string) ($row['transfer_id'] ?? ''));
      $qrCode = trim((string) ($row['qr_code'] ?? ''));
      if ($transferId !== '' && $qrCode !== '') {
        return ['ok' => true, 'skipped' => true, 'collected' => false, 'transfer_id' => $transferId];
      }

      $modelPath = dirname(__DIR__, 2) . '/transfert/models/ReferralModel.php';
      if (!is_file($modelPath)) {
        return ['ok' => false, 'reason' => 'ReferralModel not found'];
      }
      require_once $modelPath;
      $result = (new ReferralModel())->collectTransferIdentityAndResetFullETransfer($referralId);

      return [
        'ok' => trim((string) ($result['transfer_id'] ?? '')) !== ''
          && trim((string) ($result['qr_code'] ?? '')) !== '',
        'collected' => !empty($result['collected']),
        'transfer_id' => (string) ($result['transfer_id'] ?? ''),
      ];
    } catch (Throwable $e) {
      return ['ok' => false, 'reason' => $e->getMessage()];
    }
  }

  private function markTransferForAutomaticRetry(PDO $db, int $clientId, string $date, string $message): void
  {
    try {
      $stmt = $db->prepare(
        "SELECT encount_id, rhie_status FROM encounter_main
         WHERE client_id = ? AND date = ? AND type = 'FULL_E_TRANSFER'
         LIMIT 1"
      );
      $stmt->execute([$clientId, $date]);
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      if ($row === false) {
        return;
      }
      $encountId = (string) ($row['encount_id'] ?? '');
      if ($encountId === '') {
        return;
      }
      $status = (int) ($row['rhie_status'] ?? 0);
      $write = new FullTransferEncounterUploadModel($db);
      if ($status === RhieStatus::UPLOADED) {
        $write->markPendingForResync($encountId, $message !== '' ? $message : 'auto_retry_after_realtime_failure');
      } elseif ($status !== RhieStatus::ERROR && $status !== RhieStatus::PENDING) {
        $write->markPendingForResync($encountId, $message !== '' ? $message : 'auto_retry_after_realtime_failure');
      }
      // PENDING/ERROR already eligible for getPendingFullTransfers — leave as-is.
    } catch (Throwable $ignored) {
    }
  }
}
