<?php

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../rhie-local/lib/RhieTransferIdHelper.php';
require_once __DIR__ . '/../../rhie-local/lib/RhieStatus.php';

class ReferralDuplicateException extends RuntimeException
{
}

class ReferralModel
{
  public const DUPLICATE_REFERRAL_MESSAGE =
    'A referral has already been created for this patient today. Only one referral is allowed per patient per day.';

  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function getConnection(): PDO
  {
    return $this->conn;
  }

  public function insertReferral($data)
  {
    try {
      $this->conn->beginTransaction();

      $calendarDate = date('Y-m-d', strtotime((string) $data['referral_date']));
      $requestedReferralId = (int) ($data['referral_id'] ?? 0);
      if ($requestedReferralId > 0) {
        $existingId = $this->findActiveReferralIdById(
          $requestedReferralId,
          (int) $data['client_id']
        );
        if ($existingId === null) {
          throw new RuntimeException('The transfer to edit was not found for this patient.');
        }
        $referralId = $this->updateReferralRow($existingId, $data);
        $isUpdate = true;
      } else {
        $existingId = $this->findActiveReferralIdForClientOnDate((int) $data['client_id'], $calendarDate);
        $isUpdate = $existingId !== null;

        if ($isUpdate) {
          $referralId = $this->updateReferralRow($existingId, $data);
        } else {
          $referralId = $this->insertReferralRow($data);
        }
      }

      if ($referralId <= 0) {
        throw new RuntimeException('Referral save did not return an ID. Is the referral table migrated?');
      }

      // Keep existing transfer_id on update; assign only when missing (new or legacy rows).
      $this->assignTransferIdentityIfMissing($referralId, (int) $data['client_id'], (string) $data['referral_date']);

      $this->conn->commit();

      $diagWarning = $this->insertDiagClientForReferral($data);

      $out = [
        'referral_id' => $referralId,
        'updated' => $isUpdate,
      ];
      if ($diagWarning !== null) {
        $out['diag_warning'] = $diagWarning;
      }

      return $out;
    } catch (ReferralDuplicateException $e) {
      // Race: another insert won — treat as update of that row.
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }

      if ((int) ($data['referral_id'] ?? 0) > 0) {
        return [
          'success' => false,
          'message' => 'This transfer conflicts with another transfer for the same patient and date.',
        ];
      }

      try {
        $this->conn->beginTransaction();
        $calendarDate = date('Y-m-d', strtotime((string) $data['referral_date']));
        $existingId = $this->findActiveReferralIdForClientOnDate((int) $data['client_id'], $calendarDate);
        if ($existingId === null) {
          throw $e;
        }
        $referralId = $this->updateReferralRow($existingId, $data);
        $this->assignTransferIdentityIfMissing($referralId, (int) $data['client_id'], (string) $data['referral_date']);
        $this->conn->commit();
        $diagWarning = $this->insertDiagClientForReferral($data);

        $out = [
          'referral_id' => $referralId,
          'updated' => true,
        ];
        if ($diagWarning !== null) {
          $out['diag_warning'] = $diagWarning;
        }

        return $out;
      } catch (Throwable $inner) {
        if ($this->conn->inTransaction()) {
          $this->conn->rollBack();
        }

        return [
          'success' => false,
          'duplicate' => true,
          'message' => self::DUPLICATE_REFERRAL_MESSAGE,
        ];
      }
    } catch (Throwable $e) {
      if ($this->conn->inTransaction()) {
        $this->conn->rollBack();
      }

      return [
        'success' => false,
        'message' => $e->getMessage(),
      ];
    }
  }

  /**
   * Lock + return active referral id for client/day, or null if none.
   */
  private function findActiveReferralIdForClientOnDate(int $clientId, string $calendarDate): ?int
  {
    $stmt = $this->conn->prepare(
      'SELECT id FROM referral
       WHERE client_id = :client_id
         AND DATE(referral_date) = :referral_date
         AND deleted = 0
       ORDER BY id DESC
       LIMIT 1
       FOR UPDATE'
    );
    $stmt->execute([
      ':client_id' => $clientId,
      ':referral_date' => $calendarDate,
    ]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
  }

  private function findActiveReferralIdById(int $referralId, int $clientId): ?int
  {
    $stmt = $this->conn->prepare(
      'SELECT id FROM referral
       WHERE id = :id
         AND client_id = :client_id
         AND deleted = 0
       LIMIT 1
       FOR UPDATE'
    );
    $stmt->execute([
      ':id' => $referralId,
      ':client_id' => $clientId,
    ]);
    $id = $stmt->fetchColumn();

    return $id === false ? null : (int) $id;
  }

  /**
   * @param array<string, mixed> $data
   */
  private function insertReferralRow(array $data): int
  {
    $columns = $this->referralWriteColumns();
    $placeholders = array_map(static fn (string $c): string => ':' . $c, $columns);
    $sql = 'INSERT INTO referral (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $params = $this->referralWriteParams($data, $columns);

    $stmt = $this->conn->prepare($sql);
    try {
      $stmt->execute($params);
    } catch (PDOException $e) {
      if ($this->isDuplicateKeyException($e)) {
        throw new ReferralDuplicateException(self::DUPLICATE_REFERRAL_MESSAGE, 0, $e);
      }
      throw $e;
    }

    return (int) $this->conn->lastInsertId();
  }

  /**
   * @param array<string, mixed> $data
   */
  private function updateReferralRow(int $referralId, array $data): int
  {
    $columns = $this->referralWriteColumns();
    // Never overwrite transfer identity during nurse update.
    $columns = array_values(array_filter(
      $columns,
      static fn (string $c): bool => !in_array($c, ['transfer_id', 'qr_code'], true)
    ));

    $sets = [];
    foreach ($columns as $column) {
      $sets[] = $column . ' = :' . $column;
    }
    $sql = 'UPDATE referral SET ' . implode(', ', $sets) . ' WHERE id = :id AND deleted = 0';
    $params = $this->referralWriteParams($data, $columns);
    $params[':id'] = $referralId;

    $stmt = $this->conn->prepare($sql);
    $stmt->execute($params);

    return $referralId;
  }

  /**
   * @return list<string>
   */
  private function referralWriteColumns(): array
  {
    $columns = [
      'client_id',
      'referral_type',
      'referral_date',
      'referral_reason_id',
      'reference_hospital_id',
      'referral_status',
      'ambulance_call_time',
      'departure_time',
      'receiving_clinician_contact',
      'receiving_clinician_name',
      'receiving_clinician_title',
      'insurance_type',
      'caregiver_id',
      'caregiver_contact',
      'service_type',
    ];

    $optionalColumns = [
      'receiving_service',
      'rhie_transfer_type',
      'transport_type',
      'ambulance_source',
      'provider_facility_id',
      'private_provider_name',
      'provider_phone',
      'parent_referral_id',
      'transport_required',
      'ambulance_id',
      'vehicle_registration',
      'transport_comments',
      'recorded_by',
    ];

    foreach ($optionalColumns as $column) {
      if ($this->tableHasColumn('referral', $column)) {
        $columns[] = $column;
      }
    }

    return $columns;
  }

  /**
   * @param array<string, mixed> $data
   * @param list<string> $columns
   * @return array<string, mixed>
   */
  private function referralWriteParams(array $data, array $columns): array
  {
    $map = [
      'client_id' => $data['client_id'] ?? null,
      'referral_type' => $data['referral_type'] ?? null,
      'referral_date' => $data['referral_date'] ?? null,
      'referral_reason_id' => $data['referral_reason_id'] ?? null,
      'reference_hospital_id' => $data['receiving_facility_id'] ?? null,
      'referral_status' => $data['referral_status'] ?? null,
      'ambulance_call_time' => $data['ambulance_call_time'] ?? null,
      'departure_time' => $data['departure_time'] ?? null,
      'receiving_clinician_contact' => $data['receiving_clinician_contact'] ?? null,
      'receiving_clinician_name' => $data['receiving_clinician_name'] ?? null,
      'receiving_clinician_title' => $data['receiving_clinician_title'] ?? null,
      'insurance_type' => $data['insurance_type'] ?? null,
      'caregiver_id' => $data['caregiver_id'] ?? null,
      'caregiver_contact' => $data['caregiver_contact'] ?? null,
      'service_type' => $data['service_type'] ?? null,
      'receiving_service' => $data['receiving_service'] ?? null,
      'rhie_transfer_type' => $data['rhie_transfer_type'] ?? 2,
      'transport_type' => $data['transport_type'] ?? null,
      'ambulance_source' => $data['ambulance_source'] ?? null,
      'provider_facility_id' => $data['provider_facility_id'] ?? null,
      'private_provider_name' => $data['private_provider_name'] ?? null,
      'provider_phone' => $data['provider_phone'] ?? null,
      'parent_referral_id' => $data['parent_referral_id'] ?? null,
      'transport_required' => $data['transport_required'] ?? 0,
      'ambulance_id' => $data['ambulance_id'] ?? null,
      'vehicle_registration' => $data['vehicle_registration'] ?? null,
      'transport_comments' => $data['transport_comments'] ?? null,
      'recorded_by' => $data['recorded_by'] ?? null,
    ];

    $params = [];
    foreach ($columns as $column) {
      $params[':' . $column] = $map[$column] ?? null;
    }

    return $params;
  }

  /**
   * Final race-safe check inside the open write transaction.
   * @deprecated Prefer findActiveReferralIdForClientOnDate + upsert.
   */
  private function assertNoActiveReferralForClientOnDate(int $clientId, string $calendarDate): void
  {
    if ($this->findActiveReferralIdForClientOnDate($clientId, $calendarDate) !== null) {
      throw new ReferralDuplicateException(self::DUPLICATE_REFERRAL_MESSAGE);
    }
  }

  private function assignTransferIdentityIfMissing(int $referralId, int $clientId, string $referralDate): void
  {
    if (!$this->tableHasColumn('referral', 'transfer_id')) {
      return;
    }

    $stmt = $this->conn->prepare(
      'SELECT transfer_id, qr_code FROM referral WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $referralId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $existingTransferId = trim((string) ($row['transfer_id'] ?? ''));
    $existingQr = trim((string) ($row['qr_code'] ?? ''));
    if ($existingTransferId !== '' && $existingQr !== '') {
      return;
    }

    $this->assignTransferIdentity($referralId, $clientId, $referralDate);
  }

  private function assignTransferIdentity(int $referralId, int $clientId, string $referralDate): void
  {
    if (!$this->tableHasColumn('referral', 'transfer_id')) {
      return;
    }

    $transferId = RhieTransferIdHelper::buildTransferId($referralId, $referralDate);
    $upid = '';
    $stmt = $this->conn->prepare(
      'SELECT upid FROM upid_patients WHERE patient_id = :client_id LIMIT 1'
    );
    $stmt->execute([':client_id' => $clientId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row !== false) {
      $upid = trim((string) ($row['upid'] ?? ''));
    }

    $qrCode = $upid !== '' ? RhieTransferIdHelper::buildQrCode($transferId, $upid) : null;
    $update = $this->conn->prepare(
      'UPDATE referral SET transfer_id = :transfer_id, qr_code = :qr_code WHERE id = :id'
    );
    $update->execute([
      ':transfer_id' => $transferId,
      ':qr_code'     => $qrCode,
      ':id'          => $referralId,
    ]);
  }

  /**
   * Backfill referral.transfer_id + referral.qr_code and reset FULL_E_TRANSFER rhie_status to pending
   * so the RHIE batch can re-send the payload.
   *
   * @return array<string, mixed>
   */
  public function collectTransferIdentityAndResetFullETransfer(int $referralId): array
  {
    $referralId = (int) $referralId;
    if ($referralId <= 0) {
      throw new InvalidArgumentException('referralId is required');
    }

    if (!$this->tableHasColumn('referral', 'transfer_id')) {
      throw new RuntimeException('referral.transfer_id column missing. Run RHIE transfer migrations.');
    }

    $transferIdCol = $this->tableHasColumn('referral', 'transfer_id')
      ? 'r.transfer_id'
      : "'' AS transfer_id";
    $qrCol = $this->tableHasColumn('referral', 'qr_code')
      ? 'r.qr_code'
      : "'' AS qr_code";
    $parentReferralCol = $this->tableHasColumn('referral', 'parent_referral_id')
      ? 'r.parent_referral_id'
      : 'NULL AS parent_referral_id';
    $rhieTypeCol = $this->tableHasColumn('referral', 'rhie_transfer_type')
      ? 'COALESCE(r.rhie_transfer_type, 2)'
      : '2 AS rhie_transfer_type';

    $sql = "SELECT
                r.id AS referral_row_id,
                r.client_id,
                r.referral_date,
                {$transferIdCol} AS transfer_id,
                {$qrCol} AS qr_code,
                {$rhieTypeCol} AS rhie_transfer_type,
                {$parentReferralCol} AS parent_referral_id
            FROM referral r
            WHERE r.id = :id AND r.deleted = 0
            LIMIT 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $referralId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row === false) {
      throw new RuntimeException('Referral not found');
    }

    $clientId = (int) ($row['client_id'] ?? 0);
    $referralDate = (string) ($row['referral_date'] ?? '');
    $existingTransferId = trim((string) ($row['transfer_id'] ?? ''));
    $existingQr = trim((string) ($row['qr_code'] ?? ''));

    $referralDateOnly = date('Y-m-d', strtotime($referralDate));
    if ($referralDateOnly === '1970-01-01') {
      throw new RuntimeException('Referral referral_date is invalid');
    }

    // Collect transfer id if missing (or QR missing as it depends on UPID).
    $needCollect = $existingTransferId === '' || $existingQr === '';

    $newTransferId = $existingTransferId;
    $newQr = $existingQr;

    if ($needCollect) {
      $newTransferId = RhieTransferIdHelper::buildTransferId($referralId, $referralDate);

      $upid = '';
      $upidStmt = $this->conn->prepare(
        'SELECT upid FROM upid_patients WHERE patient_id = :client_id LIMIT 1'
      );
      $upidStmt->execute([':client_id' => $clientId]);
      $upidRow = $upidStmt->fetch(PDO::FETCH_ASSOC);
      if ($upidRow !== false) {
        $upid = trim((string) ($upidRow['upid'] ?? ''));
      }

      $newQr = $upid !== '' ? RhieTransferIdHelper::buildQrCode($newTransferId, $upid) : '';

      if ($newQr === '') {
        throw new RuntimeException('UPID is missing for this patient; cannot build qr_code. Ensure patient has UPID before re-sending RHIE.');
      }

      $update = $this->conn->prepare(
        'UPDATE referral
         SET transfer_id = :transfer_id, qr_code = :qr_code
         WHERE id = :id'
      );
      $update->execute([
        ':transfer_id' => $newTransferId,
        ':qr_code' => $newQr !== '' ? $newQr : null,
        ':id' => $referralId,
      ]);
    }

    // Reset FULL_E_TRANSFER so the batch can re-send (same Encounter UUID → PUT update on HIE).
    $encountStmt = $this->conn->prepare(
      'SELECT encount_id, rhie_status
       FROM encounter_main
       WHERE client_id = :client_id
         AND date = :date
         AND type = \'FULL_E_TRANSFER\'
       LIMIT 1'
    );
    $encountStmt->execute([
      ':client_id' => $clientId,
      ':date'      => $referralDateOnly,
    ]);
    $encountRow = $encountStmt->fetch(PDO::FETCH_ASSOC);

    $encounterUpdate = null;
    if ($encountRow !== false) {
      $encountId = (string) ($encountRow['encount_id'] ?? '');
      $before = (int) ($encountRow['rhie_status'] ?? 0);

      if ($encountId !== '') {
        require_once __DIR__ . '/../../rhie-local/models/FullTransferEncounterUploadModel.php';
        $uploadModel = new FullTransferEncounterUploadModel($this->conn);
        $uploadModel->markPendingForResync(
          $encountId,
          $needCollect ? 'transfer_id_collected' : 'transfer_identity_refresh'
        );
        $uploadModel->logSyncAttempt(
          $encountId,
          'reset',
          true,
          null,
          null,
          $needCollect ? 'transfer_id_collected' : 'transfer_identity_refresh',
          $clientId,
          $newTransferId !== '' ? $newTransferId : null
        );

        $afterStmt = $this->conn->prepare(
          'SELECT rhie_status FROM encounter_main WHERE encount_id = :encount_id LIMIT 1'
        );
        $afterStmt->execute([':encount_id' => $encountId]);
        $after = (int) ($afterStmt->fetchColumn() ?? RhieStatus::PENDING);

        $encounterUpdate = [
          'encount_id' => $encountId,
          'rhie_status_before' => $before,
          'rhie_status_after' => $after,
        ];
      }
    }

    // If this is a counter-referral, ensure the parent transfer has an id too.
    $didCollectParent = false;
    $parentReferralId = (int) ($row['parent_referral_id'] ?? 0);
    $rhieTransferType = (int) ($row['rhie_transfer_type'] ?? 2);
    if ($rhieTransferType === 3 && $parentReferralId > 0) {
      $didCollectParent = true;
      try {
        $parentResult = $this->collectTransferIdentityAndResetFullETransfer($parentReferralId);
        // We only return parent summary; parent can have more nested effects.
        unset($parentResult['encounterUpdate']);
      } catch (Throwable $e) {
        $didCollectParent = false;
      }
    }

    return [
      'referral_id' => $referralId,
      'client_id' => $clientId,
      'referral_date' => $referralDateOnly,
      'transfer_id' => $newTransferId,
      'qr_code' => $newQr,
      'collected' => $needCollect,
      'encounterUpdate' => $encounterUpdate,
      'didCollectParent' => $didCollectParent,
    ];
  }

  /**
   * Collect transfer_id + qr_code for every active referral in the date range that is missing either.
   *
   * @return array{from: string, to: string, found: int, collected: int, already_ok: int, failed: int, items: list<array<string, mixed>>}
   */
  public function collectAllMissingTransferIdentities(string $from, string $to): array
  {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
      throw new InvalidArgumentException('Invalid date range');
    }

    if (!$this->tableHasColumn('referral', 'transfer_id')) {
      throw new RuntimeException('referral.transfer_id column missing. Run RHIE transfer migrations.');
    }

    $qrPred = $this->tableHasColumn('referral', 'qr_code')
      ? 'OR r.qr_code IS NULL OR TRIM(r.qr_code) = \'\''
      : '';

    $sql = "SELECT r.id
            FROM referral r
            WHERE r.deleted = 0
              AND DATE(r.referral_date) BETWEEN :from_date AND :to_date
              AND (r.transfer_id IS NULL OR TRIM(r.transfer_id) = '' {$qrPred})
            ORDER BY r.id ASC";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':from_date' => $from, ':to_date' => $to]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

    $items = [];
    $collected = 0;
    $alreadyOk = 0;
    $failed = 0;

    foreach ($ids as $id) {
      try {
        $result = $this->collectTransferIdentityAndResetFullETransfer($id);
        if (!empty($result['collected'])) {
          $collected++;
        } else {
          $alreadyOk++;
        }
        $items[] = [
          'status' => 'success',
          'referral_id' => $id,
          'transfer_id' => $result['transfer_id'] ?? null,
          'qr_code' => $result['qr_code'] ?? null,
          'collected' => (bool) ($result['collected'] ?? false),
        ];
      } catch (Throwable $e) {
        $failed++;
        $items[] = [
          'status' => 'error',
          'referral_id' => $id,
          'message' => $e->getMessage(),
        ];
      }
    }

    return [
      'from' => $from,
      'to' => $to,
      'found' => count($ids),
      'collected' => $collected,
      'already_ok' => $alreadyOk,
      'failed' => $failed,
      'items' => $items,
    ];
  }

  private function isDuplicateKeyException(PDOException $e): bool
  {
    $sqlState = (string) $e->getCode();
    $driverCode = isset($e->errorInfo[1]) ? (int) $e->errorInfo[1] : 0;
    $message = $e->getMessage();

    return $sqlState === '23000'
      || $driverCode === 1062
      || stripos($message, 'Duplicate entry') !== false
      || stripos($message, 'uq_referral_one_per_client_day') !== false;
  }

  private function insertDiagClientForReferral(array $data): ?string
  {
    $date = date('Y-m-d', strtotime($data['referral_date']));
    $userId = $_SESSION['user_id'] ?? 1;
    $baseParams = [
      ':client_id' => $data['client_id'],
      ':diag_id' => $data['diag_id'] ?? 0,
      ':diag_id_sec' => 0,
      ':date' => $date,
      ':ref' => $data['receiving_facility_id'],
      ':user' =>  $userId,
      ':rhie_status' => 0,
      ':time' => date('Y-m-d H:i:s'),
      ':deleted' => 0,
    ];

    if ($this->tableHasColumn('diag_client', 'reference_reason')) {
      try {
        $sql = "INSERT INTO diag_client (
                  client_id, diag_id, diag_id_sec, date, ref, reference_reason,
                  user, rhie_status, time, deleted
                ) VALUES (
                  :client_id, :diag_id, :diag_id_sec, :date, :ref, :reference_reason,
                  :user, :rhie_status, :time, :deleted
                )";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($baseParams + [
          ':reference_reason' => $data['referral_reason_id'],
        ]);

        return null;
      } catch (Throwable $e) {
        error_log('diag_client insert (with reference_reason) failed: ' . $e->getMessage());
      }
    }

    try {
      $sql = "INSERT INTO diag_client (
                client_id, diag_id, diag_id_sec, date, ref, user, rhie_status, time, deleted
              ) VALUES (
                :client_id, :diag_id, :diag_id_sec, :date, :ref, :user, :rhie_status, :time, :deleted
              )";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute($baseParams);

      return null;
    } catch (Throwable $e) {
      error_log('diag_client insert failed: ' . $e->getMessage());

      return 'Referral saved but diag_client mirror row failed: ' . $e->getMessage();
    }
  }

  private function tableHasColumn(string $table, string $column): bool
  {
    $stmt = $this->conn->prepare(
      'SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$table, $column]);

    return (int) $stmt->fetchColumn() > 0;
  }

  public function getReferenceReasons()
  {
    $sql = "SELECT * FROM reference_reasons WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getFacilities()
  {
    $sql = "SELECT id,name,ref_fosaid FROM reference_hospital WHERE 1";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function getUsers()
  {
    $extra = '';
    if ($this->tableHasColumn('users', 'license_number')) {
      $extra .= ', license_number, qualification_code, specialty_code';
    }
    if ($this->tableHasColumn('users', 'email')) {
      $extra .= ', email';
    }
    if ($this->tableHasColumn('users', 'gender')) {
      $extra .= ', gender';
    }

    $sql = "SELECT id, fullname, post, contact, role{$extra}
            FROM users
            WHERE post NOT IN ('laboratin','caissiere', 'accountant', 'manager')
            ORDER BY fullname ASC";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * RHIE doctor-details profile for a staff user.
   *
   * @return array<string, mixed>|null
   */
  public function getUserRhieProfile(int $userId): ?array
  {
    if ($userId <= 0) {
      return null;
    }

    $cols = ['id', 'fullname', 'post', 'contact'];
    foreach (['license_number', 'qualification_code', 'specialty_code', 'email', 'gender'] as $c) {
      if ($this->tableHasColumn('users', $c)) {
        $cols[] = $c;
      }
    }

    $sql = 'SELECT ' . implode(', ', $cols) . ' FROM users WHERE id = :id LIMIT 1';
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row === false) {
      return null;
    }

    $qualCode = trim((string) ($row['qualification_code'] ?? ''));
    if ($qualCode === '') {
      $qualCode = self::qualificationFromPost((string) ($row['post'] ?? ''));
    }

    return [
      'id'                    => (int) $row['id'],
      'name'                  => trim((string) ($row['fullname'] ?? '')),
      'phone'                 => trim((string) ($row['contact'] ?? '')),
      'email'                 => trim((string) ($row['email'] ?? '')),
      'gender'                => trim((string) ($row['gender'] ?? '')),
      'license_number'        => trim((string) ($row['license_number'] ?? '')),
      'qualification_code'    => $qualCode,
      'qualification_display' => self::qualificationDisplay($qualCode),
      'specialty_code'        => trim((string) ($row['specialty_code'] ?? '')),
      'specialty_display'     => trim((string) ($row['specialty_code'] ?? '')),
    ];
  }

  private static function qualificationFromPost(string $post): string
  {
    return match (strtolower(trim($post))) {
      'doctor', 'dentist' => 'MD',
      'nurse', 'midwife'  => 'RN',
      default             => '',
    };
  }

  private static function qualificationDisplay(string $code): string
  {
    return match (strtoupper(trim($code))) {
      'MD' => 'Medical Doctor',
      'RN' => 'Registered Nurse',
      default => $code,
    };
  }

  public function hasReferralForClientOnDate(int $clientId, string $calendarDate): bool
  {
    $stmt = $this->conn->prepare(
      'SELECT COUNT(*) FROM referral
       WHERE client_id = :client_id
         AND DATE(referral_date) = :referral_date
         AND deleted = 0'
    );
    $stmt->execute([
      ':client_id' => $clientId,
      ':referral_date' => $calendarDate,
    ]);

    return (int) $stmt->fetchColumn() > 0;
  }

  public function updateUserRhieProfile(int $userId, array $data): bool
  {
    $sets = [];
    $params = [':id' => $userId];

    if ($this->tableHasColumn('users', 'contact') && isset($data['contact'])) {
      $sets[] = 'contact = :contact';
      $params[':contact'] = $data['contact'];
    }
    if ($this->tableHasColumn('users', 'license_number') && array_key_exists('license_number', $data)) {
      $sets[] = 'license_number = :license_number';
      $params[':license_number'] = $data['license_number'] ?: null;
    }
    if ($this->tableHasColumn('users', 'qualification_code') && array_key_exists('qualification_code', $data)) {
      $sets[] = 'qualification_code = :qualification_code';
      $params[':qualification_code'] = $data['qualification_code'] ?: null;
    }
    if ($this->tableHasColumn('users', 'specialty_code') && array_key_exists('specialty_code', $data)) {
      $sets[] = 'specialty_code = :specialty_code';
      $params[':specialty_code'] = $data['specialty_code'] ?: null;
    }

    if ($sets === []) {
      return false;
    }

    $sql = 'UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = :id';
    $stmt = $this->conn->prepare($sql);

    return $stmt->execute($params);
  }

  public function getUserContact(int $userId): ?string
  {
    $stmt = $this->conn->prepare(
      'SELECT contact FROM users WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $userId]);
    $contact = $stmt->fetchColumn();

    if ($contact === false) {
      return null;
    }

    return self::normalizeContact((string) $contact);
  }

  public function updateUserContact(int $userId, string $contact): bool
  {
    $normalized = self::normalizeContact($contact);
    if ($normalized === null) {
      return false;
    }

    $stmt = $this->conn->prepare(
      'UPDATE users SET contact = :contact WHERE id = :id'
    );

    return $stmt->execute([
      ':contact' => $normalized,
      ':id' => $userId,
    ]);
  }

  public static function normalizeContact(?string $contact): ?string
  {
    if ($contact === null) {
      return null;
    }

    $value = trim($contact);
    if ($value === '') {
      return null;
    }

    if (!preg_match('/^07\d{8}$/', $value)) {
      return null;
    }

    return $value;
  }
}