<?php
require_once(__DIR__ . '/../../link2.php');

class MaternityModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  public function insert($patient_id, $vital_id, $value, $date = null)
{
    if ($date === null) {
        $date = date('Y-m-d');
    }

    $sql = "INSERT INTO vital_sign (patient_id, vital_id, value, date) 
            VALUES (:patient_id, :vital_id, :value, :date)";

    $stmt = $this->conn->prepare($sql);
    return $stmt->execute([
        ':patient_id' => $patient_id,
        ':vital_id' => $vital_id,
        ':value' => $value,
        ':date' => $date
    ]);
}

}
