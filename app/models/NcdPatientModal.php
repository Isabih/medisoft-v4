<?php

class NcdPatientModal
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getNcdsPatients($date)
    {
        $sql = "SELECT 
                    c.client_id,
                    c.token,
                    c.token_start,
                    s.service,
                    p.beneficiary,
                    i.insurance,
                    up.upid,
                    CASE 
                        WHEN r.receipt_id IS NOT NULL THEN 'Paid' 
                        ELSE 'Not Paid' 
                    END AS payment_status
                FROM clientts c
                LEFT JOIN (
                    SELECT client_id, MAX(receipt_id) AS receipt_id
                    FROM receipts
                    WHERE receipt_date = ?
                    GROUP BY client_id
                ) r ON r.client_id = c.client_id
                LEFT JOIN upid_patients up ON up.patient_id = c.client_id
                LEFT JOIN patients p ON p.patient_id = up.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                LEFT JOIN services s ON s.id = c.service_id
                WHERE c.date = ?
                ORDER BY 
                    payment_status = 'Paid', 
                    c.token_start ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$date, $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
