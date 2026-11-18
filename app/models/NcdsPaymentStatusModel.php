<?php

class NcdsPaymentStatusModel
{
  private $conn;

  public function __construct($db)
  {
    $this->conn = $db;
  }

  public function getPaymentStatusByDateRange($fromDate, $toDate)
{
    $sql = "
    SELECT DISTINCT
        n.client_id,
        n.date,
        s.service,
        c.service_id,
        p.beneficiary,
        i.insurance,
        up.upid,
        CASE 
            WHEN r.receipt_id IS NOT NULL THEN 'Paid' 
            ELSE 'Not Paid' 
        END AS payment_status
    FROM ncds n
    INNER JOIN patients p ON p.patient_id = n.client_id
    LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    LEFT JOIN clientts c ON c.client_id = n.client_id AND c.date = n.date
    LEFT JOIN services s ON s.id = c.service_id
    LEFT JOIN (
        SELECT client_id, MAX(receipt_id) AS receipt_id
        FROM receipts
        WHERE receipt_date BETWEEN ? AND ?
        GROUP BY client_id
    ) r ON r.client_id = n.client_id
    WHERE n.date BETWEEN ? AND ?
      AND c.service_id = 10
    ORDER BY payment_status = 'Paid', n.date ASC
";


    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$fromDate, $toDate, $fromDate, $toDate]);
    $stmt->setFetchMode(PDO::FETCH_ASSOC);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return empty($results) ? null : $results;
}

}
