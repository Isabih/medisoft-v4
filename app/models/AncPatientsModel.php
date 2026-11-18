<?php

class AncPatientsModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  /**
   * Get all female ANC patients by date range
   */
  public function getPaymentStatusByDateRange($fromDate, $toDate)
  {
    $sql = "SELECT DISTINCT
      c.client_id,
      c.date,
      s.service,
      c.service_id,
      p.beneficiary,
      i.insurance,
      up.upid
    FROM clientts c
    INNER JOIN patients p ON p.patient_id = c.client_id
    LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    LEFT JOIN services s ON s.id = c.service_id
    WHERE c.date BETWEEN ? AND ?
      AND c.service_id = 2
      AND p.sex = 2
    ORDER BY c.date ASC";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$fromDate, $toDate]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  /**
   * Search for male patients (partners) by UPID
   * Only those with ANC service_id = 2
   */
  public function getMaleByUPID($search)
  {
    $sql = "SELECT DISTINCT
              p.patient_id,
              p.beneficiary,
              up.upid,
              c.date,
              s.service
            FROM patients p
            INNER JOIN clientts c ON c.client_id = p.patient_id
            LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
            LEFT JOIN services s ON s.id = c.service_id
            WHERE p.sex = 1
              AND c.service_id = 2
              AND (
                    up.upid LIKE ?
                    OR p.beneficiary LIKE ?
                    OR p.patient_id LIKE ?
                  )
            ORDER BY c.date DESC
            LIMIT 5";

    $stmt = $this->conn->prepare($sql);
    $like = "%$search%";
    $stmt->execute([$like, $like, $like]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }


  /**
   * Link or update partner in anc_patient_details
   */
  public function linkPartner($femaleId, $maleId)
  {
    $checkSql = "SELECT * FROM anc_patient_details WHERE patient_id = ?";
    $checkStmt = $this->conn->prepare($checkSql);
    $checkStmt->execute([$femaleId]);

    if ($checkStmt->rowCount() > 0) {
      $sql = "UPDATE anc_patient_details 
        SET partner_name = ? 
        WHERE patient_id = ?";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$maleId, $femaleId]);
      return ["status" => "updated"];
    } else {
      $sql = "INSERT INTO anc_patient_details (patient_id, partner_name) 
        VALUES (?, ?)";
      $stmt = $this->conn->prepare($sql);
      $stmt->execute([$femaleId, $maleId]);
      return ["status" => "inserted"];
    }
  }
}