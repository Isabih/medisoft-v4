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
            up.upid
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
        if ($age >= 5) {
            $sql = "
                SELECT COUNT(*) FROM evaluations_old 
                WHERE client_id = ? AND indicator_id IN (45, 7, 8, 37)
            ";
        } else {
            $sql = "
                SELECT COUNT(*) FROM evaluations 
                WHERE client_id = ? AND pcmid IN (215, 211, 212)
            ";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$client_id]);
        return $stmt->fetchColumn() > 0;
    }
}
