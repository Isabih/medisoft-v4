<?php

class VitalSignOnlineSyncModel
{
  private PDO $onlineDb;
  private PDO $localDb;

  public function __construct(PDO $onlineDb, PDO $localDb)
  {
    $this->onlineDb = $onlineDb;
    $this->localDb  = $localDb;
  }

  /** 🔹 Fetch pending ONLINE records for SAME FOSAID ONLY */
  public function getPendingOnlineRecords(string $fosaid): array
  {
    $sql = "SELECT *
            FROM vital_sign_online
            WHERE is_downloaded = 0
              AND vital_value IS NOT NULL
              AND fosaid = :fosaid 
            ORDER BY id ASC
            LIMIT 100
        ";

    $stmt = $this->onlineDb->prepare($sql);
    $stmt->execute([':fosaid' => $fosaid]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /** 🔹 Insert into LOCAL vital_sign_online */
  public function insertLocalRecord(array $row): bool
  {
    unset($row['id'], $row['is_downloaded']);

    $cols   = array_keys($row);
    $fields = implode(',', $cols);
    $params = ':' . implode(',:', $cols);

    $sql = "INSERT INTO vital_sign_online ($fields) VALUES ($params)";
    $stmt = $this->localDb->prepare($sql);

    return $stmt->execute($row);
  }

  /** 🔹 Mark ONLINE record as downloaded */
  public function markAsDownloaded(int $id): bool
  {
    $stmt = $this->onlineDb->prepare(
      "UPDATE vital_sign_online SET is_downloaded = 1 WHERE id = :id"
    );
    return $stmt->execute([':id' => $id]);
  }

  /** 🔹 Fetch LOCAL records by patient + date */
  public function getByClientAndDate(int $patientId, string $date): array
  {
    $sql = "SELECT *
            FROM vital_sign_online
            WHERE patient_id = :patient_id
              AND DATE(measurement_time) = :date
              AND is_transferred = 0
            ORDER BY measurement_time ASC
        ";

    $stmt = $this->localDb->prepare($sql);
    $stmt->execute([
      ':patient_id' => $patientId,
      ':date'       => $date
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /** 🔹 Get vital ID */
  public function getVitalIdByName(string $name)
  {
    $stmt = $this->localDb->prepare(
      "SELECT id FROM vital WHERE name = :name LIMIT 1"
    );
    $stmt->execute([':name' => $name]);
    return $stmt->fetchColumn();
  }

  /** 🔹 Insert final vital sign */
  public function insertVitalSign(array $data): bool
  {
    $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, measurement_time)
            VALUES (:patient_id, :vital_id, :value, :measurement_time)
        ";

    $stmt = $this->localDb->prepare($sql);
    return $stmt->execute($data);
  }

  /** 🔹 Update transfer status */
  public function updateTransferStatus(array $ids, int $status): bool
  {
    if (empty($ids)) return true;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE vital_sign_online SET is_transferred = ? WHERE id IN ($placeholders)";

    $stmt = $this->localDb->prepare($sql);
    return $stmt->execute(array_merge([$status], $ids));
  }
}
