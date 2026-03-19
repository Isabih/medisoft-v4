<?php
// app/models/reports/OpdReportModel.php

final class OpdReportModel
{
    public function __construct(private PDO $db) {}

    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchColumn(string $sql, array $params = []): mixed
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    public function getOpdReport(string $dateFrom, string $dateTo): array
    {
        $visitsSql = "
            SELECT DISTINCT e.client_id, e.date, e.mensuel, e.journalier
            FROM evaluations_old e
            INNER JOIN orders o
                ON o.client_id = e.client_id
               AND o.date = e.date
               AND o.service = 1
            WHERE e.date BETWEEN :date_from AND :date_to
            ORDER BY e.date ASC, e.client_id ASC
        ";

        $visits = $this->fetchAll($visitsSql, [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ]);

        $rows = [];
        $monthlyCounters = [];
        $dailyCounters = [];

        foreach ($visits as $visit) {
            $clientId = (int) $visit['client_id'];
            $date     = $visit['date'];

            $patient = $this->fetchOne(
                "SELECT * FROM patients WHERE patient_id = :patient_id LIMIT 1",
                [':patient_id' => $clientId]
            );

            if (!$patient) {
                continue;
            }

            $location = $this->fetchOne(
                "
                SELECT 
                    d.district AS district_name,
                    s.sector   AS sector_name,
                    c.cell     AS cell_name,
                    v.village  AS village_name
                FROM villages v
                JOIN cells_client c ON v.cell_id = c.cell_id
                JOIN sectors_client s ON c.sector_id = s.sector_id
                JOIN districts_client d ON s.district_id = d.district_id
                WHERE v.village_id = :village_id
                LIMIT 1
                ",
                [':village_id' => (int) ($patient['village'] ?? 0)]
            );

            $district = $location['district_name'] ?? 'Unknown';
            $sector   = $location['sector_name'] ?? 'Unknown';
            $cellule  = $location['cell_name'] ?? 'Unknown';
            $village  = $location['village_name'] ?? 'Unknown';

            $monthKey = date('Y-m', strtotime($date));
            if (!isset($monthlyCounters[$monthKey])) {
                $monthlyCounters[$monthKey] = 0;
            }
            $monthlyCounters[$monthKey]++;

            if (!isset($dailyCounters[$date])) {
                $dailyCounters[$date] = 0;
            }
            $dailyCounters[$date]++;

            $ageInfo = $this->buildAgeGroups($patient['age'] ?? null);

            $rows[] = [
                'no' => count($rows) + 1,
                'month_serial' => $monthlyCounters[$monthKey],
                'day_serial' => $dailyCounters[$date],
                'date' => $date,
                'client_id' => $clientId,
                'mensuel' => $visit['mensuel'],
                'journalier' => $visit['journalier'],
                'patient_name' => $patient['beneficiary'] ?? '',
                'services' => $this->getServices($clientId, $date) ? '1' : '',
                'family_head' => $patient['chef'] ?? '',
                'sex' => $patient['sex'] ?? '',
                'insurance' => $patient['insurance'] ?? '',
                'insurance_code' => $patient['insurance_code'] ?? '',
                'department_aff' => $patient['department_aff'] ?? '',
                'district' => $district,
                'sector' => $sector,
                'cellule' => $cellule,
                'village' => $village,
                'chw_referred' => $this->hasIndicator($clientId, $date, 1) ? 'Yes' : 'No',
                'nc_ac' => $this->getNcAc($clientId, $date),
                'registration_status' => $this->getRegistrationStatus($clientId, $date),
                'weight' => $this->getIndicatorValue($clientId, $date, 7),
                'height' => $this->getIndicatorValue($clientId, $date, 8),
                'temperature' => $this->getIndicatorValue($clientId, $date, 37),
                'plaintes' => $this->getPlaintes($clientId, $date),
                'tb' => $this->mapIndicatorGroup($clientId, $date, [26 => 'Y', 27 => 'N']),
                'vih' => $this->mapIndicatorGroup($clientId, $date, [28 => 'P', 29 => 'N', 30 => 'PF']),
                'sti' => $this->mapIndicatorGroup($clientId, $date, [13 => 'P', 14 => 'N', 15 => 'PF', 16 => 'PA']),
                'nutrition' => $this->mapIndicatorGroup($clientId, $date, [17 => 'P', 18 => 'N', 19 => 'PF', 20 => 'PA']),
                'ncd' => $this->mapIndicatorGroup($clientId, $date, [31 => 'P', 32 => 'N', 33 => 'PF', 34 => 'PA']),
                'fever_48h' => $this->mapIndicatorGroup($clientId, $date, [35 => 'O', 36 => 'N']),
                'pregnancy_status' => $this->mapIndicatorGroup($clientId, $date, [10 => '1', 11 => '2', 12 => '3']),
                'outcome' => $this->mapIndicatorGroup($clientId, $date, [21 => 'A', 22 => 'H', 23 => 'R', 24 => 'C', 25 => 'D']),
                'age_groups' => $ageInfo,
                'lab_exams' => $this->getLabExams($clientId, $date),
                'lab_results' => $this->getLabResults($clientId, $date),
                'primary_diagnosis' => $this->getPrimaryDiagnosis($clientId, $date),
                'secondary_diagnosis' => $this->getSecondaryDiagnosis($clientId, $date),
                'treatments' => $this->getTreatments($clientId, $date),
            ];
        }

        return $rows;
    }

    private function hasIndicator(int $clientId, string $date, int $indicatorId): bool
    {
        $sql = "
            SELECT 1
            FROM evaluations_old
            WHERE client_id = :client_id
              AND date = :date
              AND indicator_id = :indicator_id
            LIMIT 1
        ";

        return (bool) $this->fetchColumn($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
            ':indicator_id' => $indicatorId,
        ]);
    }

    private function getIndicatorValue(int $clientId, string $date, int $indicatorId): ?string
    {
        $sql = "
            SELECT value
            FROM evaluations_old
            WHERE client_id = :client_id
              AND date = :date
              AND indicator_id = :indicator_id
            LIMIT 1
        ";

        $value = $this->fetchColumn($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
            ':indicator_id' => $indicatorId,
        ]);

        return $value !== false ? (string) $value : null;
    }

    private function getIndicatorIds(int $clientId, string $date, array $indicatorIds): array
    {
        if (empty($indicatorIds)) {
            return [];
        }

        $params = [
            ':client_id' => $clientId,
            ':date' => $date,
        ];

        $placeholders = [];
        foreach ($indicatorIds as $i => $id) {
            $key = ":id_$i";
            $placeholders[] = $key;
            $params[$key] = $id;
        }

        $sql = "
            SELECT indicator_id
            FROM evaluations_old
            WHERE client_id = :client_id
              AND date = :date
              AND indicator_id IN (" . implode(',', $placeholders) . ")
        ";

        $rows = $this->fetchAll($sql, $params);

        return array_map(fn($row) => (int) $row['indicator_id'], $rows);
    }

    private function mapIndicatorGroup(int $clientId, string $date, array $map): string
    {
        $ids = $this->getIndicatorIds($clientId, $date, array_keys($map));

        foreach ($map as $id => $label) {
            if (in_array($id, $ids, true)) {
                return $label;
            }
        }

        return '';
    }

    private function getNcAc(int $clientId, string $date): string
    {
        return $this->mapIndicatorGroup($clientId, $date, [2 => 'NC', 3 => 'AC']);
    }

    private function getRegistrationStatus(int $clientId, string $date): string
    {
        return $this->mapIndicatorGroup($clientId, $date, [4 => '1', 5 => '2', 6 => '3']);
    }

    private function getPlaintes(int $clientId, string $date): array
    {
        $sql = "
            SELECT p.plainte
            FROM plaintes p
            INNER JOIN vital_sign v ON v.value = p.id
            WHERE v.vital_id = 9
              AND v.date = :date
              AND v.patient_id = :patient_id
        ";

        $rows = $this->fetchAll($sql, [
            ':date' => $date,
            ':patient_id' => $clientId,
        ]);

        return array_column($rows, 'plainte');
    }

    private function getServices(int $clientId, string $date): bool
    {
        $sql = "
            SELECT 1
            FROM orders o
            WHERE o.service = 1
              AND o.client_id = :patient_id
              AND o.date = :date
            LIMIT 1
        ";

        return (bool) $this->fetchColumn($sql, [
            ':date' => $date,
            ':patient_id' => $clientId,
        ]);
    }

    private function getLabExams(int $clientId, string $date): array
    {
        $sql = "
            SELECT a.act, a.act_id
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = :client_id
              AND o.type = 'laboratoire'
              AND o.date = :date
        ";

        return $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);
    }

    private function getLabResults(int $clientId, string $date): array
    {
        $sql = "
            SELECT lr.exam_id, lr.pos_neg_result, lr.comment, a.act
            FROM lab_results lr
            INNER JOIN acts a ON a.act_id = lr.exam_id
            WHERE lr.client_id = :client_id
              AND lr.date = :date
        ";

        $rows = $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $out = [];

        foreach ($rows as $row) {
            $result = $row['pos_neg_result'];

            if ($result === '3') {
                $label = 'Negatif';
            } elseif ($result === '1') {
                $label = 'Positif';
            } elseif ($result === '2') {
                $label = $row['comment'] ?? '';
            } else {
                $label = $result;
            }

            $out[] = [
                'exam_id' => $row['exam_id'],
                'exam' => $row['act'],
                'result' => $label,
                'comment' => $row['comment'] ?? '',
            ];
        }

        return $out;
    }

    private function getPrimaryDiagnosis(int $clientId, string $date): array
    {
        $sql = "
            SELECT d.diagnostic
            FROM diag_client dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
              AND dc.date = :date
        ";

        $rows = $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        return array_column($rows, 'diagnostic');
    }

    private function getSecondaryDiagnosis(int $clientId, string $date): array
    {
        $sql = "
            SELECT d.diagnostic
            FROM diag_client dc
            INNER JOIN diagnostic d ON dc.diag_id_sec = d.id
            WHERE dc.client_id = :client_id
              AND dc.date = :date
        ";

        $rows = $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        return array_column($rows, 'diagnostic');
    }

    private function getTreatments(int $clientId, string $date): array
    {
        $sql = "
            SELECT p.description
            FROM orders o
            INNER JOIN products p ON o.item = p.prod_id
            WHERE o.client_id = :client_id
              AND o.type = 'med'
              AND o.date = :date
        ";

        $meds = $this->fetchAll($sql, [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $out = [];

        foreach ($meds as $med) {
            $posologie = $this->fetchColumn(
                "
                SELECT posologie
                FROM posologies
                WHERE item = :item
                  AND client_id = :client_id
                  AND date = :date
                LIMIT 1
                ",
                [
                    ':item' => $med['description'],
                    ':client_id' => $clientId,
                    ':date' => $date,
                ]
            );

            $out[] = [
                'item' => $med['description'],
                'posologie' => $posologie ?: '',
            ];
        }

        return $out;
    }

    private function buildAgeGroups(?string $birthDate): array
    {
        $groups = [
            '0_11_months' => '',
            '1_4_years' => '',
            '5_9_years' => '',
            '10_14_years' => '',
            '15_19_years' => '',
            '20_24_years' => '',
            '25_29_years' => '',
            '30_34_years' => '',
            '35_49_years' => '',
            '50_70_years' => '',
            '70_plus' => '',
        ];

        if (empty($birthDate) || strtotime($birthDate) === false) {
            return $groups;
        }

        $today = new DateTime();
        $dob = new DateTime($birthDate);
        $diff = $dob->diff($today);

        $years = (int) $diff->y;
        $months = ($years * 12) + (int) $diff->m;

        if ($months <= 11) $groups['0_11_months'] = $months;
        elseif ($years >= 1 && $years <= 4) $groups['1_4_years'] = $years;
        elseif ($years >= 5 && $years <= 9) $groups['5_9_years'] = $years;
        elseif ($years >= 10 && $years <= 14) $groups['10_14_years'] = $years;
        elseif ($years >= 15 && $years <= 19) $groups['15_19_years'] = $years;
        elseif ($years >= 20 && $years <= 24) $groups['20_24_years'] = $years;
        elseif ($years >= 25 && $years <= 29) $groups['25_29_years'] = $years;
        elseif ($years >= 30 && $years <= 34) $groups['30_34_years'] = $years;
        elseif ($years >= 35 && $years <= 49) $groups['35_49_years'] = $years;
        elseif ($years >= 50 && $years <= 70) $groups['50_70_years'] = $years;
        elseif ($years >= 70) $groups['70_plus'] = $years;

        return $groups;
    }
}