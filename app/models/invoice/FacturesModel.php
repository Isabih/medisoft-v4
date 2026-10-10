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
        /* orders.period is stored as text in several formats
           ('September-2026', '2026-09', '2025-12-02'). DATE_FORMAT() on the
           raw text returned NULL for most rows, so resolve it to a real date
           first. Anything still unreadable stays NULL and the dashboard
           reports it as "no readable month". */
        $periodDate = "COALESCE(
                STR_TO_DATE(CONCAT('01-', o.period), '%d-%M-%Y'),
                STR_TO_DATE(CONCAT(o.period, '-01'), '%Y-%m-%d'),
                STR_TO_DATE(o.period, '%Y-%m-%d')
            )";

        $sql = "
        SELECT 
            DATE_FORMAT($periodDate, '%Y-%m') AS period,
            DATE_FORMAT($periodDate, '%M-%Y') AS period_label,
            COALESCE(i.insurance, 'UNKNOWN') AS insurance,
            SUM(o.quantity * o.unityp) AS total_amount
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.deleted = 0
        GROUP BY period, period_label, insurance
        ORDER BY period ASC
    ";

        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }
}
