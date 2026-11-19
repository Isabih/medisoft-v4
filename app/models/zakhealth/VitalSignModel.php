<?php
// app/models/zakhealth/VitalSignModel.php
require_once __DIR__ . '/../../../link_postgres.php';

class VitalSignModel
{
  private $conn;

  public function __construct()
  {
    $this->conn = (new DatabasePgsql())->connect();
  }

  /** GET all vital signs */ 
  public function getAll()
  {
    $sql = "SELECT patient_id,beneficiary FROM vital_sign ORDER BY created_at DESC";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /** INSERT vital sign (ZakHealth) */
  public function insert($data)
  {
    $sql = "INSERT INTO vital_sign
            (patient_id, vital_name, vital_value, recorded_at, source)
            VALUES
            (:patient_id, :vital_name, :vital_value, :recorded_at, :source)
        ";

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
      ':patient_id'  => $data['patient_id'],
      ':vital_name'  => $data['vital_name'] ?? null,
      ':vital_value' => $data['vital_value'] ?? null,
      ':recorded_at' => $data['recorded_at'] ?? null,
      ':source'      => 'zakhealth'
    ]);
  }
}
