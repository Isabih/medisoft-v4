<?php

declare(strict_types=1);

final class ClientpcmiReportModel
{
    public function __construct(private PDO $db) {}

    public function getReport(string $color, string $dateFrom, string $dateTo): array
    {
        $patients = $this->fetchPatients($color, $dateFrom, $dateTo);

        if ($patients === []) {
            return [];
        }

        $sectorIds = [];
        $villageIds = [];
        $clientIds = [];

        foreach ($patients as $row) {
            $sectorIds[] = (int) $row['sector'];
            $villageIds[] = (int) $row['village'];
            $clientIds[] = (int) $row['client_id'];
        }

        $sectorIds = array_values(array_unique(array_filter($sectorIds)));
        $villageIds = array_values(array_unique(array_filter($villageIds)));
        $clientIds = array_values(array_unique(array_filter($clientIds)));

        $locations = $this->preloadLocations($sectorIds, $villageIds);
        $outcomes = $this->preloadOutcomes($clientIds, $dateFrom, $dateTo);
        $temperatures = $this->preloadVitalValues($clientIds, $dateFrom, $dateTo, 29);
        $muac = $color === 'white'
            ? $this->preloadVitalValues($clientIds, $dateFrom, $dateTo, 27)
            : [];
        $complaints = $this->preloadComplaints($clientIds, $dateFrom, $dateTo);
        $diagnoses = $this->preloadDiagnoses($clientIds, $dateFrom, $dateTo);
        $medicines = $this->preloadMedicines($clientIds, $dateFrom, $dateTo);
        $exams = $this->preloadExams($clientIds, $dateFrom, $dateTo);
        $acts = $this->preloadActs($clientIds, $dateFrom, $dateTo);
        $caseTypes = $this->preloadCaseTypes($clientIds, $dateFrom, $dateTo, $color);
        $consultants = $this->preloadConsultants($clientIds, $dateFrom, $dateTo);

        $rows = [];
        $i = 0;

        foreach ($patients as $patient) {
            $i++;

            $clientId = (int) $patient['client_id'];
            $sectorId = (int) $patient['sector'];
            $villageId = (int) $patient['village'];
            $visitDate = (string) $patient['date'];
            $serviceId = (int) $patient['service'];
            $insurance = (string) ($patient['insurance'] ?? '');
            $departmentAff = (string) ($patient['department_aff'] ?? '');

            $baseKey = $this->makeKey($clientId, $visitDate);
            $serviceKey = $this->makeServiceKey($clientId, $visitDate, $serviceId);

            $location = $this->resolveLocation($locations, $sectorId, $villageId);
            $tempValues = $temperatures[$baseKey] ?? [];

            $rows[] = [
                'no' => $i,
                'client_id' => $clientId,
                'beneficiary' => (string) ($patient['beneficiary'] ?? ''),
                'district' => $location['district'],
                'sector' => $location['sector'],
                'cell' => $location['cell'],
                'village' => $location['village'],
                'sex' => match ((string) ($patient['sex'] ?? '')) {
                    '1' => 'M',
                    '2' => 'F',
                    default => '',
                },
                'dob' => (string) ($patient['age'] ?? ''),
                'age_label' => $this->formatAge((string) ($patient['age'] ?? ''), $visitDate),
                'department' => $insurance !== 'MUSA' ? 'Z' : $departmentAff,
                'outcomes' => $outcomes[$baseKey] ?? [],
                'insurance' => $insurance,
                'date' => $visitDate,
                'service' => $this->mapServiceName($serviceId),
                'temperature' => $tempValues,
                'muac' => $color === 'white' ? ($muac[$baseKey] ?? []) : [],
                'complaints' => $complaints[$baseKey] ?? [],
                'diagnosis' => $diagnoses[$serviceKey] ?? [],
                'medicines' => $medicines[$serviceKey] ?? [],
                'exams' => $exams[$baseKey] ?? [],
                'acts' => $acts[$baseKey] ?? [],
                'fever_status' => $this->getFeverStatusFromValues($tempValues),
                'case_type' => $caseTypes[$baseKey] ?? [],
                'consultants' => $consultants[$serviceKey] ?? [],
            ];
        }

        return $rows;
    }

    private function fetchPatients(string $color, string $dateFrom, string $dateTo): array
    {
        $service = 7;

        $ageCondition = match ($color) {
            'white' => "DATEDIFF(DATE(o.date), DATE(p.age)) > 60 AND DATEDIFF(DATE(o.date), DATE(p.age)) <= 1825",
            'red' => "DATEDIFF(DATE(o.date), DATE(p.age)) > 7 AND DATEDIFF(DATE(o.date), DATE(p.age)) <= 60",
            'yellow' => "DATEDIFF(DATE(o.date), DATE(p.age)) <= 7",
            default => throw new InvalidArgumentException('Invalid service range selected.'),
        };

        $sql = "
            SELECT DISTINCT
                o.client_id,
                p.sector,
                p.cellule,
                p.village,
                i.insurance,
                p.beneficiary,
                p.age,
                p.sex,
                p.department_aff,
                DATE(o.date) AS date,
                o.service
            FROM orders o
            INNER JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.service = :service
              AND DATE(o.date) BETWEEN :date_from AND :date_to
              AND {$ageCondition}
            ORDER BY DATE(o.date) ASC, o.client_id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':service' => $service,
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function preloadLocations(array $sectorIds, array $villageIds): array
    {
        $result = [
            'sectors' => [],
            'villages' => [],
        ];

        if ($sectorIds !== []) {
            [$in, $params] = $this->makeInClause($sectorIds, 's');
            $sql = "
                SELECT s.sector_id, s.sector, d.district
                FROM sectors_client s
                INNER JOIN districts_client d ON s.district_id = d.district_id
                WHERE s.sector_id IN ($in)
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $result['sectors'][(int)$row['sector_id']] = [
                    'sector' => (string)$row['sector'],
                    'district' => (string)$row['district'],
                ];
            }
        }

        if ($villageIds !== []) {
            [$in, $params] = $this->makeInClause($villageIds, 'v');
            $sql = "
                SELECT v.village_id, v.village, c.cell
                FROM villages v
                LEFT JOIN cells_client c ON v.cell_id = c.cell_id
                WHERE v.village_id IN ($in)
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $result['villages'][(int)$row['village_id']] = [
                    'village' => (string)$row['village'],
                    'cell' => (string)($row['cell'] ?? ''),
                ];
            }
        }

        return $result;
    }

    private function resolveLocation(array $locations, int $sectorId, int $villageId): array
    {
        $sectorData = $locations['sectors'][$sectorId] ?? ['sector' => '', 'district' => ''];
        $villageData = $locations['villages'][$villageId] ?? ['village' => '', 'cell' => ''];

        return [
            'district' => $sectorData['district'],
            'sector' => $sectorData['sector'],
            'cell' => $villageData['cell'],
            'village' => $villageData['village'],
        ];
    }

    private function preloadOutcomes(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');
        $sql = "
            SELECT client_id, DATE(date) AS date, pcmid
            FROM evaluations
            WHERE client_id IN ($in)
              AND pcmid IN (404,405,406,407,408)
              AND DATE(date) BETWEEN :date_from AND :date_to
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $map = [
            404 => 'A',
            405 => 'H',
            406 => 'R',
            407 => 'C',
            408 => 'D',
        ];

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['client_id'], (string)$row['date']);
            $pcmid = (int)$row['pcmid'];
            if (isset($map[$pcmid])) {
                $result[$key][] = $map[$pcmid];
            }
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values(array_unique($vals));
        }

        return $result;
    }

    private function preloadVitalValues(array $clientIds, string $dateFrom, string $dateTo, int $vitalId): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'p');
        $sql = "
            SELECT patient_id, DATE(date) AS date, value
            FROM vital_sign
            WHERE patient_id IN ($in)
              AND vital_id = :vital_id
              AND DATE(date) BETWEEN :date_from AND :date_to
            ORDER BY patient_id, DATE(date)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':vital_id' => $vitalId,
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['patient_id'], (string)$row['date']);
            $result[$key][] = (string)$row['value'];
        }

        return $result;
    }

    private function preloadComplaints(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'p');
        $sql = "
            SELECT DISTINCT v.patient_id, DATE(v.date) AS date, pl.plainte
            FROM vital_sign v
            INNER JOIN plaintes pl ON v.value = pl.id
            WHERE v.patient_id IN ($in)
              AND v.vital_id = 9
              AND DATE(v.date) BETWEEN :date_from AND :date_to
            ORDER BY pl.plainte DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['patient_id'], (string)$row['date']);
            $result[$key][] = (string)$row['plainte'];
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values(array_unique($vals));
        }

        return $result;
    }

    private function preloadDiagnoses(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');
        $sql = "
            SELECT DISTINCT dc.client_id, DATE(dc.date) AS date, o.service, d.french
            FROM diag_client dc
            INNER JOIN diags d ON d.id = dc.diag_id
            INNER JOIN orders o ON o.client_id = dc.client_id AND DATE(o.date) = DATE(dc.date)
            WHERE dc.client_id IN ($in)
              AND DATE(dc.date) BETWEEN :date_from AND :date_to
              AND COALESCE(dc.deleted, 0) = 0
            ORDER BY d.french DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeServiceKey((int)$row['client_id'], (string)$row['date'], (int)$row['service']);
            $result[$key][] = (string)$row['french'];
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values(array_unique($vals));
        }

        return $result;
    }

    private function preloadMedicines(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');
        $sql = "
            SELECT o.client_id, DATE(o.date) AS date, o.service, p.description, o.quantity
            FROM orders o
            INNER JOIN products p ON o.item = p.prod_id
            WHERE o.client_id IN ($in)
              AND o.type = 'med'
              AND DATE(o.date) BETWEEN :date_from AND :date_to
            ORDER BY o.client_id, DATE(o.date), o.service, o.item
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeServiceKey((int)$row['client_id'], (string)$row['date'], (int)$row['service']);
            $result[$key][] = [
                'description' => (string)$row['description'],
                'quantity' => $row['quantity'],
            ];
        }

        return $result;
    }

    private function preloadExams(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');
        $sql = "
            SELECT o.client_id, DATE(o.date) AS date, o.item AS exam_id, a.act, lr.pos_neg_result, lr.comment
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item 
               AND lr.client_id = o.client_id
               AND DATE(lr.date) = DATE(o.date)
            WHERE o.client_id IN ($in)
              AND o.type = 'laboratoire'
              AND DATE(o.date) BETWEEN :date_from AND :date_to
              AND o.date = lr.date
            ORDER BY o.client_id, DATE(o.date), o.item
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['client_id'], (string)$row['date']);
            $resultText = '';

            if ($row['pos_neg_result'] !== null) {
                $pnr = (int)$row['pos_neg_result'];
                if ($pnr === 1) {
                    $resultText = 'Positive';
                } elseif ($pnr === 3) {
                    $resultText = 'Negative';
                } else {
                    $resultText = (string)($row['comment'] ?? '');
                }
            }

            $item = [
                'exam' => (string)$row['act'],
                'result' => $resultText,
            ];

            $itemHash = md5(json_encode($item));
            $result[$key][$itemHash] = $item;
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values($vals);
        }

        return $result;
    }

    private function preloadActs(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');
        $result = [];

        $sqlActs = "
            SELECT
                o.client_id,
                DATE(o.date) AS date,
                o.service,
                a.act,
                o.quantity
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id IN ($in)
              AND o.type = 'soins'
              AND DATE(o.date) BETWEEN :date_from AND :date_to
            ORDER BY o.client_id, DATE(o.date), o.service, o.item
        ";

        $stmtActs = $this->db->prepare($sqlActs);
        $stmtActs->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        foreach ($stmtActs->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['client_id'], (string)$row['date']);
            $result[$key][] = [
                'act' => (string)$row['act'],
                'quantity' => $row['quantity'],
            ];
        }

        $sqlHospital = "
            SELECT
                dc.client_id,
                DATE(dc.date) AS date,
                h.entry_date,
                h.exit_date,
                p.description AS hospital_item
            FROM diag_client dc
            INNER JOIN orders o
                ON o.client_id = dc.client_id
               AND DATE(o.date) = DATE(dc.date)
               AND o.type = 'hospitalisation'
            LEFT JOIN hospitals h
                ON h.client_id = dc.client_id
               AND DATE(h.date) = DATE(dc.date)
            LEFT JOIN products p
                ON p.prod_id = o.item
            WHERE dc.client_id IN ($in)
              AND DATE(dc.date) BETWEEN :date_from AND :date_to
            ORDER BY dc.client_id, DATE(dc.date), o.order_id
        ";

        $stmtHospital = $this->db->prepare($sqlHospital);
        $stmtHospital->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $addedDates = [];

        foreach ($stmtHospital->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['client_id'], (string)$row['date']);

            if (!isset($addedDates[$key])) {
                if (!empty($row['entry_date'])) {
                    $result[$key][] = [
                        'act' => 'Hospital Entry: ' . (string)$row['entry_date'],
                        'quantity' => '',
                    ];
                }

                if (!empty($row['exit_date'])) {
                    $result[$key][] = [
                        'act' => 'Hospital Exit: ' . (string)$row['exit_date'],
                        'quantity' => '',
                    ];
                }

                $addedDates[$key] = true;
            }

            $hospitalItem = trim((string)($row['hospital_item'] ?? ''));
            if ($hospitalItem !== '') {
                $result[$key][] = [
                    'act' => $hospitalItem,
                    'quantity' => '',
                ];
            }
        }

        return $result;
    }

    private function preloadCaseTypes(array $clientIds, string $dateFrom, string $dateTo, string $color): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');

        $table = match ($color) {
            'white' => 'evaluations',
            'red' => 'evaluations_red',
            'yellow' => 'evaluations_yellow',
            default => 'evaluations',
        };

        $sql = "
            SELECT client_id, DATE(date) AS date, pcmid AS case_value
            FROM {$table}
            WHERE client_id IN ($in)
              AND DATE(date) BETWEEN :date_from AND :date_to
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeKey((int)$row['client_id'], (string)$row['date']);
            $value = (int)$row['case_value'];

            if ($value === 214) {
                $result[$key][] = 'NC';
            }
            if ($value === 213) {
                $result[$key][] = 'AC';
            }
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values(array_unique($vals));
        }

        return $result;
    }

    private function preloadConsultants(array $clientIds, string $dateFrom, string $dateTo): array
    {
        if ($clientIds === []) {
            return [];
        }

        [$in, $params] = $this->makeInClause($clientIds, 'c');

        $sql = "
            SELECT DISTINCT
                dc.client_id,
                DATE(dc.date) AS date,
                o.service,
                u.fullname
            FROM diag_client dc
            INNER JOIN orders o
                ON o.client_id = dc.client_id
               AND DATE(o.date) = DATE(dc.date)
            LEFT JOIN users u
                ON u.id = dc.user
            WHERE dc.client_id IN ($in)
              AND DATE(dc.date) BETWEEN :date_from AND :date_to
              AND COALESCE(dc.deleted, 0) = 0
            ORDER BY u.fullname ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params + [
            ':date_from' => $dateFrom,
            ':date_to' => $dateTo,
        ]);

        $result = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $key = $this->makeServiceKey(
                (int) $row['client_id'],
                (string) $row['date'],
                (int) $row['service']
            );

            $fullname = trim((string) ($row['fullname'] ?? ''));
            if ($fullname !== '') {
                $result[$key][] = $fullname;
            }
        }

        foreach ($result as $k => $vals) {
            $result[$k] = array_values(array_unique($vals));
        }

        return $result;
    }

    private function getFeverStatusFromValues(array $temps): string
    {
        if ($temps === []) {
            return 'NO TEMPERATURE';
        }

        foreach ($temps as $temp) {
            if ((float)$temp >= 37.5) {
                return 'YES';
            }
        }

        return 'NO';
    }

    private function formatAge(string $dob, string $visitDate): string
    {
        if ($dob === '' || $visitDate === '') {
            return '';
        }

        $dobTs = strtotime($dob);
        $visitTs = strtotime($visitDate);

        if (!$dobTs || !$visitTs || $visitTs < $dobTs) {
            return '';
        }

        $days = (int) floor(($visitTs - $dobTs) / 86400);
        $months = (int) floor($days / 30);
        $years = (int) floor($months / 12);

        if ($years > 0 && $months >= 12) {
            return $years . ' Years';
        }

        if ($months > 0 && $months < 12) {
            return $months . ' Months';
        }

        return $days . ' Days';
    }

    private function mapServiceName(int $serviceId): string
    {
        return match ($serviceId) {
            1 => 'OPD ADULTS',
            2 => 'CPN',
            3 => 'IPD',
            4 => 'PF',
            5 => 'Maternity',
            6 => 'ARV',
            7 => 'OPD KIDS',
            8 => 'SURGERY',
            9 => 'DENTISTRY',
            10 => 'NCDs',
            11 => 'MENTAL HEALTH',
            12 => 'BABYL',
            default => 'UNKNOWN',
        };
    }

    private function makeKey(int $clientId, string $date): string
    {
        return $clientId . '|' . $date;
    }

    private function makeServiceKey(int $clientId, string $date, int $serviceId): string
    {
        return $clientId . '|' . $date . '|' . $serviceId;
    }

    private function makeInClause(array $values, string $prefix): array
    {
        $placeholders = [];
        $params = [];

        foreach (array_values($values) as $index => $value) {
            $key = ':' . $prefix . $index;
            $placeholders[] = $key;
            $params[$key] = $value;
        }

        return [implode(',', $placeholders), $params];
    }
}