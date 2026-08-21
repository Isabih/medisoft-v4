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
            p.sex,
            up.upid,
            c.service_id
        FROM clientts c
        INNER JOIN patients p ON p.patient_id = c.client_id
        LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
        LEFT JOIN services s ON s.id = c.service_id
        WHERE c.date BETWEEN ? AND ?
        AND c.token_end IS NULL
        AND s.service NOT IN ('DENTISTRY',  'LABORATORY')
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

        if (!$clients) {
            return [];
        }

        // Compute ages first — needed to know each client's required-vitals set.
        foreach ($clients as &$client) {
            $client['age'] = $this->calculateAge($client['birth_date']);
        }
        unset($client);

        // Batch-fetch today's vitals for every listed client in a single
        // query instead of calling hasTriage() once per row (was N+1 queries
        // — same class of fix as the Triage Consultation list slowness).
        $clientIds = array_values(array_unique(array_map(
            fn($c) => (int) $c['client_id'],
            $clients
        )));
        $vitalsByClient = $this->fetchVitalsForClients($clientIds, $fromDate, $toDate);

        // Add status: Pending / Completed
        foreach ($clients as &$client) {
            $key = (int) $client['client_id'] . '|' . substr((string) $client['date'], 0, 10);
            $present = $vitalsByClient[$key] ?? [];
            // Must mirror REQUIRED_FIELDS in app/views/triage.php: weight 3,
            // height 2, temperature 29, systolic 11, diastolic 12, oxygen 20,
            // MUAC 27, pain 28, heart rate 30, respiration rate 5. That form
            // asks every patient for all ten, so there is no age branch here
            // either — the previous placeholder sets disagreed with the form
            // and marked rows Completed while fields were still outstanding.
            $required = [3, 2, 29, 20, 27, 28, 30, 5, 11, 12];
            $client['triage_status'] = count(array_diff($required, $present)) === 0 ? "Completed" : "Pending";
        }
        unset($client);

        return $clients;
    }


    private function calculateAge($birthDate)
    {
        $today = new DateTime();
        $birth = new DateTime($birthDate);
        $age = $today->diff($birth);
        return $age->y;
    }

    /**
     * Distinct vital_id set per patient per visit date, for every client_id in
     * $clientIds, in one query. Only fetches the vital_ids that appear in a
     * required-vitals set, the same scope hasTriage() checked one row at a time.
     *
     * Keyed by "patientId|date" rather than by patient alone: the queue is
     * filtered by an arbitrary date range, so a visit from an earlier day has
     * to be judged against that day's vitals. The old CURDATE() filter left
     * every past-dated visit stuck on Pending.
     *
     * @return array<string, int[]> "patientId|date" => vital_ids recorded then
     */
    private function fetchVitalsForClients(array $clientIds, $fromDate, $toDate): array
    {
        if (empty($clientIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($clientIds), '?'));

        $sql = "SELECT DISTINCT patient_id, DATE(date) AS vital_date, vital_id
                FROM vital_sign
                WHERE patient_id IN ($placeholders)
                  AND vital_id IN (2, 3, 5, 11, 12, 20, 27, 28, 29, 30)
                  AND date BETWEEN ? AND ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(array_merge($clientIds, [$fromDate, $toDate]));
        $stmt->setFetchMode(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $key = (int) $row['patient_id'] . '|' . $row['vital_date'];
            $map[$key][] = (int) $row['vital_id'];
        }

        return $map;
    }
}