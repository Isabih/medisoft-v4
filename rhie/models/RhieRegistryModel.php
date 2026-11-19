<?php
// rhie/models/RhieRegistryModel.php
// Central HIE state in medisoft_hie — never touched by local→online clinical sync.

require_once __DIR__ . '/../../config/hie_link.php';

class RhieRegistryModel
{
  private PDO $central;

  public function __construct(?PDO $central = null)
  {
    $this->central = $central ?? getCentralPDOConnection();

    if (!$this->central) {
      throw new RuntimeException('Unable to connect to central medisoft_hie database.');
    }
  }

  public function central(): PDO
  {
    return $this->central;
  }

  /* ------------------------------------------------------------------
   | Source processed (replaces clinical rhie_status updates)
   |------------------------------------------------------------------ */

  public function isSourceProcessed(
    int $facilityId,
    string $sourceTable,
    int $sourceId,
    string $encounterDate,
    string $action = 'staged'
  ): bool {
    $sql = "SELECT 1 FROM rhie_source_processed
            WHERE facility_id = ? AND source_table = ? AND source_id = ?
              AND encounter_date = ? AND action = ?
            LIMIT 1";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $sourceTable, $sourceId, $encounterDate, $action]);

    return (bool) $stmt->fetchColumn();
  }

  public function markSourceProcessed(
    int $facilityId,
    string $sourceTable,
    int $sourceId,
    string $encounterDate,
    string $action = 'staged'
  ): bool {
    $sql = "INSERT IGNORE INTO rhie_source_processed
            (facility_id, source_table, source_id, encounter_date, action)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $this->central->prepare($sql);

    return $stmt->execute([$facilityId, $sourceTable, $sourceId, $encounterDate, $action]);
  }

  public function centralDbName(): string
  {
    return 'medisoft_hie';
  }

  /** SQL fragment: row not yet staged in central registry (for facility DB queries). */
  public function notStagedSql(
    int $facilityId,
    string $sourceTable,
    string $alias,
    string $idColumn,
    string $dateColumn
  ): string {
    $db = $this->centralDbName();
    $facilityId = (int) $facilityId;
    $sourceTable = addslashes($sourceTable);

    return "NOT EXISTS (
      SELECT 1 FROM `{$db}`.rhie_source_processed rsp
      WHERE rsp.facility_id = {$facilityId}
        AND rsp.source_table = '{$sourceTable}'
        AND rsp.source_id = {$alias}.{$idColumn}
        AND rsp.encounter_date = {$alias}.{$dateColumn}
        AND rsp.action = 'staged'
    )";
  }

  /** SQL fragment: row already staged (e.g. visit before transfer). */
  public function isStagedSql(
    int $facilityId,
    string $sourceTable,
    string $alias,
    string $idColumn,
    string $dateColumn
  ): string {
    $db = $this->centralDbName();
    $facilityId = (int) $facilityId;
    $sourceTable = addslashes($sourceTable);

    return "EXISTS (
      SELECT 1 FROM `{$db}`.rhie_source_processed rsp
      WHERE rsp.facility_id = {$facilityId}
        AND rsp.source_table = '{$sourceTable}'
        AND rsp.source_id = {$alias}.{$idColumn}
        AND rsp.encounter_date = {$alias}.{$dateColumn}
        AND rsp.action = 'staged'
    )";
  }

  /** SQL fragment with arbitrary expressions (e.g. DATE(nc.date)). */
  public function notStagedExprSql(
    int $facilityId,
    string $sourceTable,
    string $idExpression,
    string $dateExpression
  ): string {
    $db = $this->centralDbName();
    $facilityId = (int) $facilityId;
    $sourceTable = addslashes($sourceTable);

    return "NOT EXISTS (
      SELECT 1 FROM `{$db}`.rhie_source_processed rsp
      WHERE rsp.facility_id = {$facilityId}
        AND rsp.source_table = '{$sourceTable}'
        AND rsp.source_id = {$idExpression}
        AND rsp.encounter_date = {$dateExpression}
        AND rsp.action = 'staged'
    )";
  }

  public function sourceProcessedExistsSql(int $facilityId, string $sourceTable, string $alias, string $idColumn, string $dateColumn): string
  {
    $facilityId = (int) $facilityId;
    $sourceTable = addslashes($sourceTable);

    return "NOT EXISTS (
      SELECT 1 FROM rhie_source_processed rsp
      WHERE rsp.facility_id = {$facilityId}
        AND rsp.source_table = '{$sourceTable}'
        AND rsp.source_id = {$alias}.{$idColumn}
        AND rsp.encounter_date = {$alias}.{$dateColumn}
        AND rsp.action = 'staged'
    )";
  }

  /* ------------------------------------------------------------------
   | Encounter manifest
   |------------------------------------------------------------------ */

  public function mainEncounterExists(
    int $facilityId,
    string $upid,
    int $clientId,
    string $date,
    string $type
  ): bool {
    $sql = "SELECT 1 FROM rhie_encounter_manifest
            WHERE facility_id = ? AND upid = ? AND client_id = ?
              AND encounter_date = ? AND type = ? AND level = 'main'
            LIMIT 1";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $upid, $clientId, $date, $type]);

    return (bool) $stmt->fetchColumn();
  }

  public function detailEncounterExists(
    int $facilityId,
    string $type,
    int $clientId,
    string $date,
    int $sourceId,
    string $sourceTable
  ): bool {
    $sql = "SELECT 1 FROM rhie_encounter_manifest
            WHERE facility_id = ? AND type = ? AND client_id = ?
              AND encounter_date = ? AND source_id = ? AND source_table = ?
              AND level = 'detail'
            LIMIT 1";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $type, $clientId, $date, $sourceId, $sourceTable]);

    return (bool) $stmt->fetchColumn();
  }

  public function stageEncounter(
    int $facilityId,
    string $encountId,
    string $level,
    string $type,
    string $upid,
    int $clientId,
    ?string $sourceTable,
    ?int $sourceId,
    string $encounterDate
  ): bool {
    $sql = "INSERT INTO rhie_encounter_manifest
            (facility_id, encount_id, level, type, upid, client_id,
             source_table, source_id, encounter_date, push_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'staged')
            ON DUPLICATE KEY UPDATE
              push_status = IF(push_status = 'uploaded', push_status, VALUES(push_status)),
              staged_at = IF(push_status = 'uploaded', staged_at, CURRENT_TIMESTAMP)";

    $stmt = $this->central->prepare($sql);

    return $stmt->execute([
      $facilityId,
      $encountId,
      $level,
      $type,
      $upid,
      $clientId,
      $sourceTable,
      $sourceId,
      $encounterDate,
    ]);
  }

  public function markManifestUploaded(int $facilityId, string $encountId, ?int $httpStatus = null): bool
  {
    $sql = "UPDATE rhie_encounter_manifest
            SET push_status = 'uploaded', uploaded_at = NOW()
            WHERE facility_id = ? AND encount_id = ?";

    $stmt = $this->central->prepare($sql);
    $ok = $stmt->execute([$facilityId, $encountId]);

    if ($ok && $httpStatus !== null) {
      $this->logPush($facilityId, 'encounter', null, null, null, null, $encountId, '/shr/Encounter', $httpStatus, 'success');
    }

    return $ok;
  }

  public function markManifestFailed(int $facilityId, string $encountId, string $error): bool
  {
    $sql = "UPDATE rhie_encounter_manifest
            SET push_status = 'failed', last_error = ?
            WHERE facility_id = ? AND encount_id = ?";

    $stmt = $this->central->prepare($sql);

    return $stmt->execute([$error, $facilityId, $encountId]);
  }

  public function getManifestPushStatus(int $facilityId, string $encountId): ?string
  {
    $sql = "SELECT push_status FROM rhie_encounter_manifest
            WHERE facility_id = ? AND encount_id = ? LIMIT 1";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $encountId]);
    $status = $stmt->fetchColumn();

    return $status === false ? null : (string) $status;
  }

  /* ------------------------------------------------------------------
   | Patient registry
   |------------------------------------------------------------------ */

  public function getPatientRegistryStatus(int $facilityId, string $upid): ?string
  {
    $sql = "SELECT registry_status FROM rhie_patient_registry
            WHERE facility_id = ? AND upid = ? LIMIT 1";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $upid]);
    $status = $stmt->fetchColumn();

    return $status === false ? null : (string) $status;
  }

  public function isPatientRegistered(int $facilityId, string $upid): bool
  {
    return $this->getPatientRegistryStatus($facilityId, $upid) === 'registered';
  }

  public function updatePatientRegistry(
    int $facilityId,
    string $upid,
    int $clientId,
    string $status,
    ?int $httpStatus = null,
    ?string $error = null
  ): bool {
    $registeredAt = $status === 'registered' ? date('Y-m-d H:i:s') : null;

    $sql = "INSERT INTO rhie_patient_registry
            (facility_id, upid, client_id, registry_status, last_http_status, last_error, registered_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              client_id = VALUES(client_id),
              registry_status = VALUES(registry_status),
              last_http_status = VALUES(last_http_status),
              last_error = VALUES(last_error),
              registered_at = COALESCE(VALUES(registered_at), registered_at)";

    $stmt = $this->central->prepare($sql);

    return $stmt->execute([
      $facilityId,
      $upid,
      $clientId,
      $status,
      $httpStatus,
      $error,
      $registeredAt,
    ]);
  }

  public function markFacilityPatientsFailed(int $facilityId, int $clientId): void
  {
    $sql = "UPDATE rhie_patient_registry
            SET registry_status = 'failed', last_error = 'batch failure'
            WHERE facility_id = ? AND client_id = ? AND registry_status != 'registered'";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([$facilityId, $clientId]);
  }

  /* ------------------------------------------------------------------
   | Push log
   |------------------------------------------------------------------ */

  public function logPush(
    int $facilityId,
    string $resourceType,
    ?string $sourceTable,
    ?int $sourceId,
    ?int $clientId,
    ?string $encounterDate,
    ?string $encountId,
    ?string $endpoint,
    ?int $httpStatus,
    string $pushStatus,
    ?string $error = null
  ): void {
    $sql = "INSERT INTO rhie_push_log
            (facility_id, resource_type, source_table, source_id, client_id,
             encounter_date, encount_id, hie_endpoint, http_status, push_status,
             attempt_count, last_error, pushed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, IF(? = 'success', NOW(), NULL))";

    $stmt = $this->central->prepare($sql);
    $stmt->execute([
      $facilityId,
      $resourceType,
      $sourceTable,
      $sourceId,
      $clientId,
      $encounterDate,
      $encountId,
      $endpoint,
      $httpStatus,
      $pushStatus,
      $error,
      $pushStatus,
    ]);
  }

  /* ------------------------------------------------------------------
   | Backlog metrics (batch_status)
   |------------------------------------------------------------------ */

  public function collectBacklog(int $facilityId): array
  {
    $backlog = [
      'visits_pending' => 0,
      'observations_pending' => 0,
      'referrals_pending' => 0,
      'transfers_pending' => 0,
      'patients_pending' => 0,
    ];

    try {
      $stmt = $this->central->prepare(
        "SELECT COUNT(*) FROM rhie_encounter_manifest
         WHERE facility_id = ? AND push_status = 'staged'
           AND type = 'VISIT_ENCOUNTER' AND level = 'main'"
      );
      $stmt->execute([$facilityId]);
      $backlog['visits_pending'] = (int) $stmt->fetchColumn();

      $stmt = $this->central->prepare(
        "SELECT COUNT(*) FROM rhie_encounter_manifest
         WHERE facility_id = ? AND push_status = 'staged'
           AND level = 'detail'
           AND type NOT IN ('referral')"
      );
      $stmt->execute([$facilityId]);
      $backlog['observations_pending'] = (int) $stmt->fetchColumn();

      $stmt = $this->central->prepare(
        "SELECT COUNT(*) FROM rhie_encounter_manifest
         WHERE facility_id = ? AND push_status = 'staged'
           AND type = 'referral' AND level = 'detail'"
      );
      $stmt->execute([$facilityId]);
      $backlog['referrals_pending'] = (int) $stmt->fetchColumn();

      $stmt = $this->central->prepare(
        "SELECT COUNT(*) FROM rhie_encounter_manifest
         WHERE facility_id = ? AND push_status = 'staged'
           AND type = 'E_TRANSFER' AND level = 'main'"
      );
      $stmt->execute([$facilityId]);
      $backlog['transfers_pending'] = (int) $stmt->fetchColumn();

      $stmt = $this->central->prepare(
        "SELECT COUNT(*) FROM rhie_patient_registry
         WHERE facility_id = ? AND registry_status IN ('pending','failed')"
      );
      $stmt->execute([$facilityId]);
      $backlog['patients_pending'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
      $backlog['error'] = $e->getMessage();
    }

    return $backlog;
  }
}
