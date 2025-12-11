<?php
// app/models/reports/ComplaintModel.php
class ComplaintModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getComplaintsBetweenDates($clientId, $startDate, $endDate)
  {
    $sql1 = "SELECT 
                    eo.date,
                    eo.value,
                    p.plainte AS comment,
                    'evaluations_old' AS source
                 FROM evaluations_old eo
                 JOIN plaintes p ON eo.indicator_id = p.id 
                 WHERE eo.client_id = :client_id
                   AND eo.indicator_id = 9
                   AND eo.date BETWEEN :start AND :end";

    $sql2 = "SELECT 
                    vs.date,
                    vs.value,
                    p.plainte AS comment,
                    'vital_sign' AS source
                 FROM vital_sign vs
                 JOIN plaintes p ON vs.vital_id = p.id
                 WHERE vs.patient_id = :client_id
                   AND vs.vital_id = 9
                   AND vs.date BETWEEN :start AND :end";

    $sql = "($sql1) UNION ALL ($sql2) ORDER BY date ASC";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([
      ':client_id' => $clientId,
      ':start'     => $startDate,
      ':end'       => $endDate
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
