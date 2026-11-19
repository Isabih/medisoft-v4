<?php
require_once(__DIR__ . '/../models/MaternityModel.php');
require_once(__DIR__ . '/../../link2.php');

class MaternityController
{
  private $model;
  private $conn;

  public function __construct()
  {
    $this->model = new MaternityModel();
    $db = new Database();
    $this->conn = $db->connect();
  }

 public function upsertField($patient_id, $field, $value, $date = null)
{
    $vital_map = [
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

    if (!isset($vital_map[$field])) {
        return false; // Unknown field
    }

    $vital_id = $vital_map[$field];
    if ($date === null) {
        $date = date('Y-m-d');
    }

    try {
        // Check if record exists
        $stmt = $this->conn->prepare("
            SELECT vital_sign_id FROM vital_sign 
            WHERE patient_id = ? AND vital_id = ? AND date = ?
        ");
        $stmt->execute([$patient_id, $vital_id, $date]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update
            $sql = "UPDATE vital_sign 
                    SET value = :value 
                    WHERE patient_id = :patient_id AND vital_id = :vital_id AND date = :date";
        } else {
            // Insert
            $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date) 
                    VALUES (:patient_id, :vital_id, :value, :date)";
        }

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':patient_id' => $patient_id,
            ':vital_id' => $vital_id,
            ':value' => $value,
            ':date' => $date
        ]);
    } catch (PDOException $e) {
        error_log("DB Error in upsertField: " . $e->getMessage());
        return false;
    }
}


}
