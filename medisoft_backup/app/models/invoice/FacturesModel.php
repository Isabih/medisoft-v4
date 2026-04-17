<?php
class FacturesModel
{
    private $db;

    public function __construct($link)
    {
        $this->db = $link;
    }

    public function getInsuranceData()
    {
        $sql = "
        SELECT 
            DATE_FORMAT(o.period, '%Y-%m') AS period,
            DATE_FORMAT(o.period, '%M-%Y') AS period_label,
            COALESCE(i.insurance, 'UNKNOWN') AS insurance,
            SUM(o.quantity * o.unityp) AS total_amount
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.deleted = 0
        GROUP BY period, insurance
        ORDER BY period ASC
    ";

        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
}