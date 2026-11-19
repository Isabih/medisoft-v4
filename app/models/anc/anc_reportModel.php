<?php
class ReportModel
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getFacility()
    {
        return $this->db->query("SELECT hc FROM address LIMIT 1")
            ->fetch(PDO::FETCH_ASSOC);
    }

    public function getYears()
    {
        return $this->db->query("
SELECT DISTINCT SUBSTRING_INDEX(period, '-', -1) AS year
FROM orders
ORDER BY year DESC
")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getMonths($year)
    {
        $stmt = $this->db->prepare("
SELECT DISTINCT SUBSTRING_INDEX(period, '-', 1) AS month
FROM orders
WHERE SUBSTRING_INDEX(period, '-', -1) = ?
");
        $stmt->execute([$year]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    public function getAncReportData($start, $end)
    {
        $baseQuery = function ($condition = '') use ($start, $end) {
            return "
    SELECT 
        CASE
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 15 AND 19 THEN '15-19'
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 20 AND 24 THEN '20-24'
            ELSE '25+'
        END AS age_group,
        COUNT(*) as total
    FROM anc_general_info agi
    JOIN patients p ON p.patient_id = agi.patient_id
    LEFT JOIN anc_patient_details apd ON apd.patient_id = agi.patient_id
    WHERE DATE(agi.created_at) BETWEEN '$start' AND '$end'
    $condition
    GROUP BY age_group
    ";
        };

        $format = function ($rows) {
            $data = ['15-19' => 0, '20-24' => 0, '25+' => 0];
            foreach ($rows as $r) {
                $data[$r['age_group']] = (int)$r['total'];
            }
            return $data;
        };

        $data = [];

        $data[1] = $format($this->db->query($baseQuery())->fetchAll(PDO::FETCH_ASSOC));

        $data[2] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Positive' 
        AND agi.hiv_status_type = 'known'
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[3] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Positive'
        AND agi.hiv_status_type = 'known'
        AND agi.on_art = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[4] = $format($this->db->query($baseQuery("
        AND (agi.hiv_test IS NULL OR agi.hiv_test = 'Unknown')
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[5] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Positive'
        AND agi.hiv_status_type = 'new'
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[6] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Positive'
        AND agi.on_art = 1
        AND DATE(agi.art_start_date) BETWEEN '$start' AND '$end'
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[7] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Positive'
        AND agi.on_art = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[8] = $format($this->db->query($baseQuery("
        AND agi.hiv_test = 'Negative'
        AND apd.partner_hiv_status = 'Positive'
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[9] = $format($this->db->query($baseQuery("
        AND apd.accompanied_by_partner = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[10] = $format($this->db->query($baseQuery("
        AND apd.partner_hiv_status = 'Positive'
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[11] = $format($this->db->query($baseQuery("
        AND apd.partner_hiv_status = 'Positive'
        AND apd.partner_on_art = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        return $data;
    }
    // maternity pcmtct report
    public function getMaternityReportData($start, $end)
    {
        $baseQuery = function ($condition = '') use ($start, $end) {
            return "
    SELECT 
        CASE
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 15 AND 19 THEN '15-19'
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 20 AND 24 THEN '20-24'
            ELSE '25+'
        END AS age_group,
        COUNT(*) as total
    FROM maternity m
    JOIN patients p ON p.patient_id = m.patient_id
    WHERE DATE(m.date_time_delivery) BETWEEN '$start' AND '$end'
    $condition
    GROUP BY age_group
    ";
        };

        $format = function ($rows) {
            $data = ['15-19' => 0, '20-24' => 0, '25+' => 0];
            foreach ($rows as $r) {
                $data[$r['age_group']] = (int)$r['total'];
            }
            return $data;
        };

        $data = [];

        $data[1] = $format($this->db->query($baseQuery("AND m.date_time_delivery IS NOT NULL"))->fetchAll(PDO::FETCH_ASSOC));

        $data[2] = $format($this->db->query($baseQuery("
        AND LOWER(m.hiv_status_admission) = 'positive'
        AND m.delivery_location = 2
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[3] = $format($this->db->query($baseQuery("
        AND LOWER(m.hiv_status_admission) = 'positive'
        AND m.delivery_location = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[4] = $format($this->db->query($baseQuery("
        AND m.hiv_testing IS NOT NULL
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[5] = $format($this->db->query($baseQuery("
        AND LOWER(m.hiv_status_admission) = 'negative'
        AND m.hiv_testing = 2
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[6] = $format($this->db->query($baseQuery("
        AND (m.hiv_status_admission IS NULL OR LOWER(m.hiv_status_admission) = 'not done')
        AND m.hiv_testing = 2
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[7] = $format($this->db->query($baseQuery("
        AND m.arv_initiated_during_labor = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        // Indicator 8 (newborns)
        $sql = "SELECT 
        CASE
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 15 AND 19 THEN '15-19'
            WHEN TIMESTAMPDIFF(YEAR, p.age, CURDATE()) BETWEEN 20 AND 24 THEN '20-24'
            ELSE '25+'
        END AS age_group,
        COUNT(nd.id) as total
    FROM maternity m
    JOIN patients p ON p.patient_id = m.patient_id
    JOIN newborn_details nd ON nd.patient_id = m.patient_id
    JOIN clients c ON c.client_id = m.patient_id
    WHERE DATE(c.date) BETWEEN '$start' AND '$end'
    AND LOWER(m.hiv_status_admission) = 'positive'
    GROUP BY age_group ";
        $data[8] = $format($this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC));

        $data[9] = $format($this->db->query($baseQuery("
        AND LOWER(m.hiv_status_admission) = 'positive'
        AND m.azt_nvp_syrup IS NOT NULL
        AND m.azt_nvp_syrup != ''
    "))->fetchAll(PDO::FETCH_ASSOC));

        $data[10] = $format($this->db->query($baseQuery("
        AND LOWER(m.hiv_status_admission) = 'positive'
        AND LOWER(m.infant_feeding_choice) = 'breastfeeding'
        AND m.arv_initiated_during_labor = 1
    "))->fetchAll(PDO::FETCH_ASSOC));

        return $data;
    }
}