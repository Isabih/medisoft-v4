<?php
require_once(__DIR__ . '/../models/CpnModel.php');
require_once(__DIR__ . '/../../link2.php');

class CpnController
{
  private $model;
  private $conn;

  public function __construct()
  {
    $this->model = new CpnModel();
    $db = new Database();
    $this->conn = $db->connect();
  }

  public function upsertField($client_id, $field, $value, $date = null)
{
    $vitael_map = [
        'bmi' => 1,
        'height' => 2,
        'poids' => 3,
        'pressure' => 4,
        'rate' => 5,
        'zone' => 8,
        'case' => 9,
        'systolic' => 11,
        'diastolic' => 12,
        'bg' => 13,
        'hba1c' => 14,
        'oxygene' => 20,
    ];

    if (!isset($vitael_map[$field])) {
        return false; // Unknown field
    }

    $vitael_id = $vitael_map[$field];
    if ($date === null) {
        $date = date('Y-m-d'); // Default to today
    }

    try {
        // Check if a record exists
        $stmt = $this->conn->prepare("
            SELECT id FROM cpns_2 
            WHERE client_id = ? AND vitael_id = ? AND date = ?
        ");
        $stmt->execute([$client_id, $vitael_id, $date]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update existing record
            $sql = "UPDATE cpns_2 SET value = :value WHERE client_id = :client_id AND vitael_id = :vitael_id AND date = :date";
        } else {
            // Insert new record
            $sql = "INSERT INTO cpns_2 (client_id, vitael_id, value, date, created_at) 
                    VALUES (:client_id, :vitael_id, :value, :date, NOW())";
        }

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':client_id' => $client_id,
            ':vitael_id' => $vitael_id,
            ':value' => $value,
            ':date' => $date
        ]);
    } catch (PDOException $e) {
        error_log("DB Error in upsertField: " . $e->getMessage());
        return false;
    }
}

}
