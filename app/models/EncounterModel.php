<?php
require_once '../../link2.php';

class EncounterModel
{
  private $conn;

  public function __construct()
  {
    $db = new Database();
    $this->conn = $db->connect();
  }

  public function getPendingMedicineOrders($startDate)
  {
    $sql = "SELECT o.order_id, o.date, o.time, o.type, o.item, o.client_id, u.upid
                FROM orders o
                JOIN upid_patients u ON o.client_id = u.client_id
                WHERE o.type = 'med' AND o.rhie_status = 0 AND o.date BETWEEN ? AND CURRENT_DATE()
                ORDER BY o.date, o.time";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$startDate]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function insertEncounter($data)
  {
    $sql = "INSERT INTO encounter_patients 
                (encount_id, type, upid, order_id, date, time, rhie_status, rhie_uploaded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute($data);
  }

  public function checkMainEncounterExists($client_id, $date)
  {
    $sql = "SELECT 1 FROM encounter_patients 
                WHERE type = 'encountermedicine' 
                AND date = ? 
                AND upid = (SELECT upid FROM upid_patients WHERE client_id = ?)";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$date, $client_id]);
    return $stmt->fetchColumn() !== false;
  }

  public function markOrderAsProcessed($order_id)
  {
    $sql = "UPDATE orders SET rhie_status = 1 WHERE order_id = ?";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$order_id]);
  }

  public function logEncounterProcess($order_id, $message, $status = 'success')
  {
    $sql = "INSERT INTO encounter_patient_logs (order_id, message, status) VALUES (?, ?, ?)";
    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([$order_id, $message, $status]);
  }
}
