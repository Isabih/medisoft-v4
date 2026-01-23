<?php

require_once __DIR__ . '/../../config/Database.php';

class ServiceMetricsModel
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

    private function serviceCase(): string
    {
        return "CASE
            WHEN LOWER(s.service) LIKE 'opd%' THEN 'OPD'
            WHEN LOWER(s.service) LIKE 'laboratory%' THEN 'Laboratory'
            WHEN LOWER(s.service) LIKE 'pharmacy%' THEN 'Pharmacy'
            WHEN LOWER(s.service) LIKE 'pcime%' OR LOWER(s.service) LIKE 'imci%' THEN 'IMCI'
            WHEN LOWER(s.service) LIKE 'maternity%' THEN 'Maternity'
            WHEN LOWER(s.service) LIKE 'cpn%' OR LOWER(s.service) LIKE 'anc%' THEN 'ANC'
            WHEN LOWER(s.service) LIKE 'pf%' OR LOWER(s.service) LIKE 'family planning%' THEN 'Family Planning'
            WHEN LOWER(s.service) LIKE 'mental health%' THEN 'Mental Health'
            WHEN LOWER(s.service) LIKE 'ncd%' THEN 'NCDs Management'
            WHEN LOWER(s.service) LIKE 'dentistry%' OR LOWER(s.service) LIKE 'dental%' THEN 'DENTISTRY'
            WHEN LOWER(s.service) LIKE 'transfer%' THEN 'TRANSFER'
            WHEN LOWER(s.service) LIKE 'ophthalmology%' OR LOWER(s.service) LIKE 'ophthalmology%' THEN 'OPHTALMOLOGY'
            WHEN LOWER(s.service) LIKE 'ipd%' OR LOWER(s.service) LIKE 'hospital%' THEN 'IPD'
            ELSE NULL
        END";
    }

    public function getServiceStats(?string $fromDate, ?string $toDate, string $today, ?int $serviceId): array
    {
        $useRange = ($fromDate && $toDate) ? 1 : 0;
        $serviceWhere = '';
        $params = [
            ':today' => $today,
            ':use_range' => $useRange,
            ':from_date' => $fromDate ?? $today,
            ':to_date' => $toDate ?? $today
        ];

        if ($serviceId !== null) {
            $serviceWhere = " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        $stmt = $this->db->prepare(
            "SELECT
                {$this->serviceCase()} AS service_group,
                COUNT(DISTINCT c.client_id) AS total_all,
                COUNT(DISTINCT CASE WHEN c.date = :today THEN c.client_id END) AS total_today,
                COUNT(DISTINCT CASE WHEN :use_range = 1 AND c.date BETWEEN :from_date AND :to_date THEN c.client_id END) AS total_range
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$serviceWhere}
             GROUP BY service_group
             HAVING service_group IS NOT NULL"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $serviceKeys = [
            'OPD',
            'Laboratory',
            'Pharmacy',
            'IMCI',
            'Maternity',
            'ANC',
            'Family Planning',
            'Mental Health',
            'NCDs Management',
            'IPD',
            'DENTISTRY',
            'TRANSFER',
            'OPHTALMOLOGY'

        ];
        $serviceStats = [];
        foreach ($serviceKeys as $key) {
            $serviceStats[$key] = [
                'service' => $key,
                'total_patients' => 0,
                'total_patients_today' => 0,
                'total_patients_range' => 0
            ];
        }

        foreach ($rows as $row) {
            $key = $row['service_group'];
            if (!isset($serviceStats[$key])) {
                continue;
            }
            $serviceStats[$key]['total_patients'] = (int) $row['total_all'];
            $serviceStats[$key]['total_patients_today'] = (int) $row['total_today'];
            $serviceStats[$key]['total_patients_range'] = (int) $row['total_range'];
        }

        if (!$useRange) {
            foreach ($serviceStats as $key => $stats) {
                $serviceStats[$key]['total_patients_range'] = $stats['total_patients'];
            }
        }

        return array_values($serviceStats);
    }

    public function countRecords(?string $fromDate, ?string $toDate, ?int $serviceId): int
    {
        $dateClause = '';
        $params = [];
        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }
        if ($serviceId !== null) {
            $dateClause .= " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total_records
             FROM clientts c
             INNER JOIN patients p ON p.patient_id = c.client_id
             LEFT JOIN services s ON s.id = c.service_id
             WHERE {$this->baseWhere()}{$dateClause}"
        );
        $stmt->execute($params);
        $row = $stmt->fetch();

        return (int) ($row['total_records'] ?? 0);
    }

    public function getRecords(?string $fromDate, ?string $toDate, ?int $serviceId, int $limit, int $offset): array
    {
        $dateClause = '';
        $params = [];
        if ($fromDate && $toDate) {
            $dateClause = " AND c.date BETWEEN :from_date AND :to_date";
            $params[':from_date'] = $fromDate;
            $params[':to_date'] = $toDate;
        }
        if ($serviceId !== null) {
            $dateClause .= " AND c.service_id = :service_id";
            $params[':service_id'] = $serviceId;
        }

        $stmt = $this->db->prepare(
            "SELECT
                c.mouvement_id,
                c.client_id,
                p.beneficiary AS patient_name,
                c.service_id,
                s.service AS service_name,
                {$this->serviceCase()} AS service_group,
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