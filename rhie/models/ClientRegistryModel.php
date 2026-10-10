<?php
// rhie/models/ClientRegistryModel.php

require_once __DIR__ . '/../config/upid_filter.php';
require_once __DIR__ . '/RhieRegistryModel.php';

class ClientRegistryModel
{
  private PDO $db;
  private int $facilityId;
  private RhieRegistryModel $registry;

  public function __construct(PDO $db, int $facilityId = 0, ?RhieRegistryModel $registry = null)
  {
    $this->db = $db;
    $this->facilityId = $facilityId;
    $this->registry = $registry ?? new RhieRegistryModel();
  }

  /**
   * UPIDs for a client that still need HIE registry processing.
   */
  public function getUpidsByClient(int $clientID): array
  {
    $sql = "SELECT DISTINCT u.upid
            FROM upid_patients u
            WHERE u.client_id = :clientID
              AND u.upid NOT LIKE 'UP%'
            ORDER BY u.upid ASC";

    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':clientID', $clientID, PDO::PARAM_INT);
    $stmt->execute();

    $upids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return array_values(array_filter($upids, function ($upid) {
      $upid = rhieSanitizeUpid($upid) ?? '';
      if ($upid === '' || rhieUpidIsExcluded($upid)) {
        return false;
      }

      return !$this->registry->isPatientRegistered($this->facilityId, $upid);
    }));
  }

  public function getClientDataByUpid(string $upid): ?array
  {
    $upid = rhieSanitizeUpid($upid) ?? '';

    if ($upid === '') {
      return null;
    }

    if ($this->registry->isPatientRegistered($this->facilityId, $upid)) {
      return null;
    }

    $sql = "SELECT u.upid AS UPID,u.document_number AS nida,

                c.beneficiary AS full_names,
                c.family_name AS last_name,
                c.given_name  AS first_name,
                c.sex AS gender,
                c.marital_status AS marital_status,
                c.tel AS phone,

                c.age AS birthdate,
                u.status AS rhie_status,

                p.province AS state,
                p.province_id AS state_id,

                d.district AS district,
                s.sector AS sector,
                ce.cell  AS cell,CONCAT(d.district, ', ', s.sector, ', ', ce.cell) AS line
                , CASE WHEN r.id IS NOT NULL THEN TRUE ELSE FALSE END AS referral

            FROM upid_patients u
            INNER JOIN patients c ON u.patient_id = c.patient_id
            INNER JOIN districts_client d ON c.district = d.district_id
            INNER JOIN provinces p ON d.province_id = p.province_id
            INNER JOIN sectors_client s ON s.sector_id = c.sector AND s.district_id = d.district_id
            INNER JOIN cells_client ce ON ce.cell_id = c.cellule AND ce.sector_id = s.sector_id
            LEFT JOIN referral r ON c.patient_id = r.client_id

            WHERE u.upid = :upid AND u.upid NOT LIKE 'UP%'
            LIMIT 1
        ";

    $stmt = $this->db->prepare($sql);
    $stmt->bindValue(':upid', $upid, PDO::PARAM_STR);
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
  }

  /**
   * Record registry outcome in central DB only (does not touch facility upid_patients).
   */
  public function updateUpidStatus(string $upid, int $status, int $clientId = 0, ?int $httpStatus = null, ?string $error = null): void
  {
    $mapped = ((int) $status === 2) ? 'registered' : (((int) $status === 3) ? 'failed' : 'pending');

    $this->registry->updatePatientRegistry(
      $this->facilityId,
      $upid,
      $clientId,
      $mapped,
      $httpStatus,
      $error
    );
  }

  public function markClientAsFailed(int $clientID): void
  {
    $this->registry->markFacilityPatientsFailed($this->facilityId, $clientID);
  }

  public function registry(): RhieRegistryModel
  {
    return $this->registry;
  }
}
