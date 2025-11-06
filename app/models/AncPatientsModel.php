<?php

class AncPatientsModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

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
              AND c.service_id = 2 AND p.sex = 2
            ORDER BY c.date ASC";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$fromDate, $toDate]);
    $stmt->setFetchMode(PDO::FETCH_ASSOC);
    $results = $stmt->fetchAll();

    return empty($results) ? null : $results;
  }

  public function getPaymentStatusByDateRangeMale($fromDate, $toDate)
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
              AND c.service_id = 2 AND p.sex = 1
            ORDER BY c.date ASC";

    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$fromDate, $toDate]);
    $stmt->setFetchMode(PDO::FETCH_ASSOC);
    $results = $stmt->fetchAll();

    return empty($results) ? null : $results;
  }
}
