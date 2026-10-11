<?php

ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

require_once __DIR__ . '/RhieRegistryModel.php';

class EncounterModel
{
  private PDO $db;
  private int $facilityId;
  private RhieRegistryModel $registry;

  public function __construct(PDO $db, int $facilityId, ?RhieRegistryModel $registry = null)
  {
    $this->db = $db;
    $this->facilityId = $facilityId;
    $this->registry = $registry ?? new RhieRegistryModel();
  }

  public function insertMainEncounter(array $data): bool
  {
    require_once dirname(__DIR__, 2) . '/rhie-local/lib/RhiePipelineGuard.php';
    RhiePipelineGuard::assertLegacyWriteAllowed('rhie/models/EncounterModel::insertMainEncounter');

    // data: encount_id, type, upid, client_id, date, time, rhie_status, rhie_uploaded_at
    $sql = "INSERT INTO encounter_main
            (encount_id, type, upid, client_id, date, time, rhie_status, rhie_uploaded_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                rhie_status = VALUES(rhie_status),
                rhie_uploaded_at = VALUES(rhie_uploaded_at)";

    $stmt = $this->db->prepare($sql);
    $ok = $stmt->execute($data);

    if ($ok) {
      $this->registry->stageEncounter(
        $this->facilityId,
        (string) $data[0],
        'main',
        (string) $data[1],
        (string) $data[2],
        (int) $data[3],
        null,
        null,
        (string) $data[4]
      );
    }

    return $ok;
  }

  public function insertEncounter(array $data): bool
  {
    require_once dirname(__DIR__, 2) . '/rhie-local/lib/RhiePipelineGuard.php';
    RhiePipelineGuard::assertLegacyWriteAllowed('rhie/models/EncounterModel::insertEncounter');

    // encount_id, type, upid, client_id, source_id, source_table, date, time, rhie_status, rhie_uploaded_at
    $sql = "INSERT INTO encounter_patients
            (encount_id, type, upid, client_id, source_id, source_table, date, time, rhie_status, rhie_uploaded_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $this->db->prepare($sql);
    $ok = $stmt->execute($data);

    if ($ok) {
      $this->registry->stageEncounter(
        $this->facilityId,
        (string) $data[0],
        'detail',
        (string) $data[1],
        (string) $data[2],
        (int) $data[3],
        (string) $data[5],
        (int) $data[4],
        (string) $data[6]
      );
    }

    return $ok;
  }

  /** @deprecated Clinical tables are no longer updated — use central rhie_source_processed */
  public function markVisitAsUploaded(int $clientId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'clientts',
      $clientId,
      $date,
      'staged'
    );
  }

  public function markOrderAsUploaded(int $orderId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'orders',
      $orderId,
      $date,
      'staged'
    );
  }

  public function markLabAsUploaded(int $testId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'lab_results',
      $testId,
      $date,
      'staged'
    );
  }

  public function markDiagAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'diag_client',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function markComplaintAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'vital_sign',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function markVitalSignAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'vital_sign',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function markVitalNCDsAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'ncds',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function markPlainteNCDsAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'ncds',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function markDiagnosticNCDsAsUploaded(int $sourceId, string $date): bool
  {
    return $this->registry->markSourceProcessed(
      $this->facilityId,
      'ncds',
      $sourceId,
      $date,
      'staged'
    );
  }

  public function checkMainEncounterExists(string $upid, int $clientId, string $date, string $type): bool
  {
    if ($this->registry->mainEncounterExists($this->facilityId, $upid, $clientId, $date, $type)) {
      return true;
    }

    $sql = "SELECT 1 FROM encounter_main
            WHERE upid = ? AND client_id = ? AND date = ? AND type = ? LIMIT 1";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([$upid, $clientId, $date, $type]);

    return (bool) $stmt->fetchColumn();
  }

  public function registry(): RhieRegistryModel
  {
    return $this->registry;
  }

  public function facilityId(): int
  {
    return $this->facilityId;
  }
}
