<?php

require_once __DIR__ . '/../../config/Database.php';

class PatientMetricsModel
{
    private $db;

    public function __construct($db = null)
    {
        if ($db) {
            $this->db = $db;
            return;
        }

        $database = new Database();
        $this->db = $database->connect();
        if (!$this->db) {
            throw new RuntimeException('DB connection failed');
        }
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    private function baseWhere(): string
    {
        return "c.discharge = 0 AND p.patient_id IS NOT NULL AND p.beneficiary IS NOT NULL AND p.beneficiary <> ''";
    }

    public function getTotals(string $today): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(DISTINCT c.client_id) AS total_all,
                COUNT(DISTINCT CASE WHEN c.date = :today THEN c.client_id END) AS total_today
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             WHERE {$this->baseWhere()}"
        );
        $stmt->execute([':today' => $today]);
        $row = $stmt->fetch();

        return [
            'total_all' => (int) ($row['total_all'] ?? 0),
            'total_today' => (int) ($row['total_today'] ?? 0)
        ];
    }

    public function getRangeTotal(string $fromDate, string $toDate): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(DISTINCT c.client_id) AS total_range
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             WHERE {$this->baseWhere()} AND c.date BETWEEN :from_date AND :to_date"
        );
        $stmt->execute([
            ':from_date' => $fromDate,
            ':to_date' => $toDate
        ]);
        $row = $stmt->fetch();

        return (int) ($row['total_range'] ?? 0);
    }

    public function countRecords(?string $fromDate, ?string $toDate): int
    {
        $dateClause = '';
        $params = [];
        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_records
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             WHERE {$this->baseWhere()}{$dateClause}"
        );
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total_records'] ?? 0);
    }

    public function getRecords(?string $fromDate, ?string $toDate, int $limit, int $offset): array
    {
        $dateClause = '';
        $params = [];
        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }

        $stmt = $this->db->prepare(
            "SELECT
                c.mouvement_id,
                c.client_id,
                p.beneficiary AS patient_name,
                c.service_id,
                s.service AS service_name,
                c.date
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$dateClause}
             ORDER BY c.date DESC, c.time DESC, c.mouvement_id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
