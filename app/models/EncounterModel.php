<?php
require_once '../../link2.php';
class EncounterModel
{
  private $db;

  public function __construct($db)
  {
    $this->db = $db;
  }

  // Check if the main encounter for the lab or medicine already exists
  public function checkMainEncounterExists($upid, $date, $type)
  {
    $stmt = $this->db->prepare("SELECT COUNT(*) FROM encounter_main WHERE upid = ? AND date = ? AND type = ?");
    $stmt->execute([$upid, $date, $type]);
    return $stmt->fetchColumn() > 0;
  }

  // Insert main encounter (medicine or lab)
  public function insertMainEncounter($data)
  {
    $sql = "INSERT INTO encounter_main (encount_id, type, upid, date, time, rhie_status, rhie_uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
  }

  // Insert medicine or lab encounter (into encounter_patients table)
  public function insertEncounter($data)
  {
    $sql = "INSERT INTO encounter_patients (encount_id, type, upid, order_id, date, time, rhie_status, rhie_uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute($data);
  }

  // Mark lab result or medicine order as uploaded
  public function markOrderAsUploaded($orderId, $type)
  {
    $table = ($type == 'medicine') ? 'orders' : 'lab_results';
    $stmt = $this->db->prepare("UPDATE $table SET rhie_status = 1 WHERE " . ($type == 'medicine' ? 'order_id' : 'test_id') . " = ?");
    return $stmt->execute([$orderId]);
  }

  // Log process result for encounters
  public function logEncounterProcess($orderId, $message, $status)
  {
    $sql = "INSERT INTO encounter_patient_logs (order_id, message, status) VALUES (?, ?, ?)";
    $stmt = $this->db->prepare($sql);
    return $stmt->execute([$orderId, $message, $status]);
  }
}
