<?php

class VitalSignOnlineSyncModel
{
  private $onlineDb;
  private $localDb;

  public function __construct(PDO $onlineDb, PDO $localDb)
  {
    $this->onlineDb = $onlineDb;
    $this->localDb  = $localDb;
  }

  public function getPendingOnlineRecords()
  {
    $sql = "SELECT * FROM vital_sign_online WHERE is_downloaded = 0 AND vital_value IS NOT NULL ORDER BY id ASC LIMIT 100";
    return $this->onlineDb->query($sql)->fetchAll();
  }

  public function insertLocalRecord(array $row)
  {
    unset($row['id'], $row['is_downloaded']);

    $cols = array_keys($row);
    $fields = implode(',', $cols);
    $params = ':' . implode(',:', $cols);

    $sql = "INSERT INTO vital_sign_online ($fields) VALUES ($params)";
    $stmt = $this->localDb->prepare($sql);
    return $stmt->execute($row);
  }

  public function markAsDownloaded($id)
  {
    $stmt = $this->onlineDb->prepare(
      "UPDATE vital_sign_online SET is_downloaded = 1 WHERE id = :id"
    );
    return $stmt->execute(['id' => $id]);
  }

  public function getByClientAndDate(int $client_id, string $date): array
  {
    $sql = "SELECT * FROM vital_sign_online WHERE patient_id = :client_id AND DATE(measurement_time) = :date AND is_transferred = 0 ORDER BY measurement_time ASC ";

    $stmt = $this->localDb->prepare($sql);
    $stmt->execute([
      ':client_id' => $client_id,
      ':date'      => $date
    ]);

    $results = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $results[] = $row;
    }

    return $results;
  }

  public function getVitalIdByName(string $name)
  {
    $stmt = $this->localDb->prepare("SELECT id FROM vital WHERE name = :name LIMIT 1");
    $stmt->execute([':name' => $name]);
    return $stmt->fetchColumn();
  }

  public function insertVitalSign(array $data)
  {
    $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, measurement_time)
        VALUES (:patient_id, :vital_id, :value, :measurement_time)
    ";

    $stmt = $this->localDb->prepare($sql);
    return $stmt->execute($data);
  }

  public function updateTransferStatus(array $ids, int $status)
  {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $sql = "UPDATE vital_sign_online SET is_transferred = ? WHERE id IN ($in)";

    $stmt = $this->localDb->prepare($sql);
    return $stmt->execute(array_merge([$status], $ids));
  }
}
