<?php
require_once '../../link2.php';

class EncounterModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function insertMainEncounter($data)
  {
    $sql = "INSERT INTO encounter_main (encount_id, type, upid, date, time, rhie_status, rhie_uploaded_at)
              VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute($data);
  }

  public function insertEncounter($data)
  {
    $sql = "INSERT INTO encounter_patients (encount_id, type, upid, order_id, date, time, rhie_status, rhie_uploaded_at)
              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute($data);
  }

  public function logEncounterProcess($orderId, $message, $status)
  {
    $sql = "INSERT INTO encounter_patient_logs (order_id, message, status, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$orderId, $message, $status]);
  }

  public function checkMainEncounterExists($upid, $date)
  {
    $sql = "SELECT COUNT(*) FROM encounter_main WHERE upid = ? AND date = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$upid, $date]);
    return $stmt->fetchColumn() > 0;
  }

  public function markOrderAsUploaded($orderId)
  {
    $sql = "UPDATE orders SET rhie_status = 1 WHERE order_id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$orderId]);
  }
}


