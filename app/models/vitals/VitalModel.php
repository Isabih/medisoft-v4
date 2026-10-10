<?php

class VitalModel
{
  private $conn;

  public function __construct()
  {
    require_once '../../../link2.php';
    $this->conn = (new Database())->connect();
  }

  // ✅ LIST MODE
  public function getPatientsVitalsSummary($date, $service)
  {
    $sql = "
            SELECT 
                patient_id,
                user_id,
                service,
                date,
                COUNT(*) as total_vitals
            FROM vital_sign
            WHERE vital_id IN (1,2,3,5,11,12,20,27,28,29,30)
            AND date = :date AND service = :service
            GROUP BY patient_id, user_id, service, date
        ";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':date', $date);
    $stmt->bindParam(':service', $service);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // ✅ DETAIL MODE
  public function getPatientVitalsDetails($date, $patient_id, $service)
  {
    $sql = "
            SELECT 
                patient_id,
                user_id,
                service,
                date,
                vital_id,
                value
            FROM vital_sign
            WHERE vital_id IN (1,2,3,5,11,12,20,27,28,29,30)
            AND date = :date
            AND patient_id = :patient_id
            AND service = :service
        ";

    $stmt = $this->conn->prepare($sql);
    $stmt->bindParam(':date', $date);
    $stmt->bindParam(':patient_id', $patient_id);
    $stmt->bindParam(':service', $service);
    $stmt->execute();

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) return [];

    $data = [
      "patient_id" => $rows[0]['patient_id'],
      "user_id" => $rows[0]['user_id'],
      "service" => $rows[0]['service'],
      "date" => $rows[0]['date'],
      "total_vitals" => count($rows),
      "vitals" => []
    ];

    foreach ($rows as $row) {
      $data["vitals"][] = [
        "vital_id" => $row['vital_id'],
        "value" => $row['value']
      ];
    }

    return $data;
  }
}
