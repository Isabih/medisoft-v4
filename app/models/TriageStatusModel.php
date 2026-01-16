<?php

class TriageStatusModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getTriageStatusByDateRange($fromDate, $toDate)
    {
        $params = [$fromDate, $toDate];

        $sql = "
        SELECT
            c.client_id,
            c.date,
            c.token_start,
            c.token_end,
            s.service,
            p.beneficiary,
            p.age AS birth_date,
            up.upid,
            c.service_id
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
        LEFT JOIN services s ON s.id = c.service_id
        WHERE c.date BETWEEN ? AND ?
        AND c.token_end IS NULL
        AND s.service NOT IN ('DENTISTRY', 'NCDs', 'CPN', 'LABORATORY')
    ";

        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $sql .= " AND (p.beneficiary LIKE ? OR c.client_id LIKE ?)";
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY c.date DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $stmt->setFetchMode(PDO::FETCH_ASSOC);
        $clients = $stmt->fetchAll();

        // Add status: Pending / Completed
        foreach ($clients as &$client) {
            $client['age'] = $this->calculateAge($client['birth_date']);
            $client['triage_status'] = $this->hasTriage($client['client_id'], $client['age']) ? "Completed" : "Pending";
        }

        return $clients;
    }


    private function calculateAge($birthDate)
    {
        $today = new DateTime();
        $birth = new DateTime($birthDate);
        $age = $today->diff($birth);
        return $age->y;
    }

    private function hasTriage($client_id, $age)
    {
        $required_vitals = $age >= 5 ? [3, 2, 29, 11, 12] : [3, 2, 29, 27]; // example
        $placeholders = implode(',', array_fill(0, count($required_vitals), '?'));

        $sql = "SELECT COUNT(DISTINCT vital_id) FROM vital_sign 
            WHERE patient_id = ? AND vital_id IN ($placeholders) AND date = CURDATE()";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(array_merge([$client_id], $required_vitals));

        return $stmt->fetchColumn() == count($required_vitals);
    }
}