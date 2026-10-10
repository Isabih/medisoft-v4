<?php
// app/models/anc/VitalSignsModel.php

require_once __DIR__ . '/../../../link2.php';

class VitalSignsModel
{
  private $conn;

  public function __construct()
  {
    $database = new Database();
    $this->conn = $database->connect();
  }

  /**
   * Fetch all vital signs for a patient on a specific date.
   */
  public function getVitalSigns($patient_id, $date)
  {
    try {
      $query = "SELECT 
                    vs.vital_id,
                    v.vital_name,
                    vs.value,
                    vs.date,
                    vs.service,
                    vs.user_id
                FROM vital_sign vs
                INNER JOIN vital v 
                    ON vs.vital_id = v.vital_id
                WHERE vs.patient_id = :patient_id
                  AND vs.date = :date
                ORDER BY vs.vital_id ASC
            ";

      $stmt = $this->conn->prepare($query);
      $stmt->execute([
        ':patient_id' => $patient_id,
        ':date'       => $date
      ]);

      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
      return ["error" => $e->getMessage()];
    }
  }
}
