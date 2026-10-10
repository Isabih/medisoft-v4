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

    private function makeInPlaceholders(array $values, string $prefix): array
    {
        $placeholders = [];
        $params = [];

        $values = array_values(array_unique(array_filter(
            $values,
            static fn($v) => $v !== null && $v !== ''
        )));

        foreach ($values as $i => $value) {
            $key = ':' . $prefix . $i;
            $placeholders[] = $key;
            $params[$key] = $value;
        }

        return [$placeholders, $params];
    }

    private function visitKey(int|string $clientId, string $date): string
    {
        return $clientId . '|' . $date;
    }

    private function mapIndicatorFromVisit(array $visitIndicators, array $map): string
    {
        foreach ($map as $indicatorId => $label) {
            if (array_key_exists($indicatorId, $visitIndicators)) {
                return $label;
            }
        }
        return '';
    }

    private function buildAgeGroups(?string $birthDate): array
    {
        $groups = [
            '0_11_months' => '',
            '1_4_years'   => '',
            '5_9_years'   => '',
            '10_14_years' => '',
            '15_19_years' => '',
            '20_24_years' => '',
            '25_29_years' => '',
            '30_34_years' => '',
            '35_49_years' => '',
            '50_70_years' => '',
            '70_plus'     => '',
        ];

        if (empty($birthDate) || strtotime($birthDate) === false) {
            return $groups;
        }

        $today = new DateTime();
        $dob = new DateTime($birthDate);
        $diff = $dob->diff($today);

        $years = (int) $diff->y;
        $months = ($years * 12) + (int) $diff->m;

        if ($months >= 0 && $months <= 11) {
            $groups['0_11_months'] = $months;
        } elseif ($years >= 1 && $years <= 4) {
            $groups['1_4_years'] = $years;
        } elseif ($years >= 5 && $years <= 9) {
            $groups['5_9_years'] = $years;
        } elseif ($years >= 10 && $years <= 14) {
            $groups['10_14_years'] = $years;
        } elseif ($years >= 15 && $years <= 19) {
            $groups['15_19_years'] = $years;
        } elseif ($years >= 20 && $years <= 24) {
            $groups['20_24_years'] = $years;
        } elseif ($years >= 25 && $years <= 29) {
            $groups['25_29_years'] = $years;
        } elseif ($years >= 30 && $years <= 34) {
            $groups['30_34_years'] = $years;
        } elseif ($years >= 35 && $years <= 49) {
            $groups['35_49_years'] = $years;
        } elseif ($years >= 50 && $years <= 70) {
            $groups['50_70_years'] = $years;
        } elseif ($years >= 70) {
            $groups['70_plus'] = $years;
        }

        return $groups;
    }

    public function getOpdReport(string $dateFrom, string $dateTo): array
    {
        // Follow old file logic: keep exact visit date value.
        $visitsSql = "
            SELECT
                e.client_id,
                e.date,
                MAX(e.mensuel) AS mensuel,
                MAX(e.journalier) AS journalier
            FROM evaluations_old e
            WHERE DATE(e.date) BETWEEN :date_from AND :date_to
            GROUP BY e.client_id, e.date
            ORDER BY e.date ASC, e.client_id ASC
        ";

        $visits = $this->fetchAll($visitsSql, [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ]);

        if (!$visits) {
            return [];
        }

        $clientIds = array_values(array_unique(array_map(
            static fn($v) => (int) $v['client_id'],
            $visits
        )));

        [$clientPlaceholders, $clientParams] = $this->makeInPlaceholders($clientIds, 'cid');

        if (!$clientPlaceholders) {
            return [];
        }

        // Patients
        $patients = [];
        $patientRows = $this->fetchAll(
            "SELECT *
             FROM patients
             WHERE patient_id IN (" . implode(',', $clientPlaceholders) . ")",
            $clientParams
        );

        foreach ($patientRows as $row) {
            $patients[(int) $row['patient_id']] = $row;
        }

        // Locations
        $villageIds = [];
        foreach ($patients as $patient) {
            if (!empty($patient['village'])) {
                $villageIds[] = (int) $patient['village'];
            }
        }

        $locations = [];
        if ($villageIds) {
            [$villagePlaceholders, $villageParams] = $this->makeInPlaceholders($villageIds, 'vid');

            $locationRows = $this->fetchAll(
                "
                SELECT
                    v.village_id,
                    d.district AS district_name,
                    s.sector   AS sector_name,
                    c.cell     AS cell_name,
                    v.village  AS village_name
                FROM villages v
                JOIN cells_client c ON v.cell_id = c.cell_id
                JOIN sectors_client s ON c.sector_id = s.sector_id
                JOIN districts_client d ON s.district_id = d.district_id
                WHERE v.village_id IN (" . implode(',', $villagePlaceholders) . ")
                ",
                $villageParams
            );

            foreach ($locationRows as $row) {
                $locations[(int) $row['village_id']] = $row;
            }
        }

        // Indicators - keep exact date value
        $indicatorMap = [];
        $indicatorRows = $this->fetchAll(
            "
            SELECT client_id, date, indicator_id, value
            FROM evaluations_old
            WHERE client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(date) BETWEEN :date_from AND :date_to
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($indicatorRows as $row) {
            $key = $this->visitKey((int) $row['client_id'], $row['date']);
            $indicatorId = (int) $row['indicator_id'];

            if (!isset($indicatorMap[$key])) {
                $indicatorMap[$key] = [];
            }

            $indicatorMap[$key][$indicatorId] = $row['value'];
        }

        // Plaintes - exact date
        $plaintesMap = [];
        $plainteRows = $this->fetchAll(
            "
            SELECT v.patient_id, v.date, p.plainte
            FROM vital_sign v
            INNER JOIN plaintes p ON v.value = p.id
            WHERE v.vital_id = 9
              AND v.patient_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(v.date) BETWEEN :date_from AND :date_to
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($plainteRows as $row) {
            $key = $this->visitKey((int) $row['patient_id'], $row['date']);
            $plaintesMap[$key][] = $row['plainte'];
        }

        // Lab exams - exact date
        $labExamsMap = [];
        $labExamRows = $this->fetchAll(
            "
            SELECT o.client_id, o.date, a.act, a.act_id
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.type = 'laboratoire' AND o.deleted = 0
              AND o.client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(o.date) BETWEEN :date_from AND :date_to
            ORDER BY o.client_id, o.date, a.act
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($labExamRows as $row) {
            $key = $this->visitKey((int) $row['client_id'], $row['date']);
            $labExamsMap[$key][] = [
                'act'    => $row['act'],
                'act_id' => $row['act_id'],
            ];
        }

        // Lab results - exact date
        $labResultsMap = [];
        $labResultRows = $this->fetchAll(
            "
            SELECT lr.client_id, lr.date, lr.exam_id, lr.pos_neg_result, lr.comment, a.act
            FROM lab_results lr
            INNER JOIN acts a ON a.act_id = lr.exam_id
            WHERE lr.client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(lr.date) BETWEEN :date_from AND :date_to
            ORDER BY lr.client_id, lr.date, lr.exam_id
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($labResultRows as $row) {
            $result = (string) $row['pos_neg_result'];

            if ($result === '3') {
                $label = 'Negatif';
            } elseif ($result === '1') {
                $label = 'Positif';
            } elseif ($result === '2') {
                $label = $row['comment'] ?? '';
            } else {
                $label = $result;
            }

            $key = $this->visitKey((int) $row['client_id'], $row['date']);
            $labResultsMap[$key][] = [
                'exam_id' => $row['exam_id'],
                'exam'    => $row['act'],
                'result'  => $label,
                'comment' => $row['comment'] ?? '',
            ];
        }

        $temperatures = [];
        $resTemp = $this->fetchAll("
            SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS temperature
            FROM vital_sign vs
            JOIN vital v ON vs.vital_id = v.vital_id
            WHERE v.vital_name = 'Temperature'
            AND DATE(vs.date) BETWEEN :date_from AND :date_to
            AND vs.patient_id IN (" . implode(',', $clientPlaceholders) . ")
        ", $clientParams + [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ]);

        foreach ($resTemp as $row) {
            $key = $this->visitKey((int) $row['patient_id'], $row['date']);
            $temperatures[$key][] = $row['temperature'];
        }

        $heights = [];
        $resHeight = $this->fetchAll("
            SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS height
            FROM vital_sign vs
            JOIN vital v ON vs.vital_id = v.vital_id
            WHERE v.vital_name = 'Height'
            AND DATE(vs.date) BETWEEN :date_from AND :date_to
            AND vs.patient_id IN (" . implode(',', $clientPlaceholders) . ")
        ", $clientParams + [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ]);

        foreach ($resHeight as $row) {
            $key = $this->visitKey((int) $row['patient_id'], $row['date']);
            $heights[$key][] = $row['height'];
        }

        $weights = [];
        $resWeight = $this->fetchAll("
            SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS weight
            FROM vital_sign vs
            JOIN vital v ON vs.vital_id = v.vital_id
            WHERE v.vital_name = 'Poids'
            AND DATE(vs.date) BETWEEN :date_from AND :date_to
            AND vs.patient_id IN (" . implode(',', $clientPlaceholders) . ")
        ", $clientParams + [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ]);

        foreach ($resWeight as $row) {
            $key = $this->visitKey((int) $row['patient_id'], $row['date']);
            $weights[$key][] = $row['weight'];
        }

        // Primary diagnosis - exact date
        $primaryDiagnosisMap = [];
        $primaryRows = $this->fetchAll(
            "
            SELECT dc.client_id, dc.date, d.english
            FROM diag_client dc
            INNER JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(dc.date) BETWEEN :date_from AND :date_to
            ORDER BY dc.client_id, dc.date, d.english
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($primaryRows as $row) {
            $key = $this->visitKey((int) $row['client_id'], $row['date']);
            $primaryDiagnosisMap[$key][] = $row['english'];
        }

        // Secondary diagnosis - exact date
        $secondaryDiagnosisMap = [];
        $secondaryRows = $this->fetchAll(
            "
            SELECT dc.client_id, dc.date, d.diagnostic
            FROM diag_client dc
            INNER JOIN diagnostic d ON dc.diag_id_sec = d.id
            WHERE dc.client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(dc.date) BETWEEN :date_from AND :date_to
            ORDER BY dc.client_id, dc.date, d.diagnostic
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        foreach ($secondaryRows as $row) {
            $key = $this->visitKey((int) $row['client_id'], $row['date']);
            $secondaryDiagnosisMap[$key][] = $row['diagnostic'];
        }

        // Treatments - exact date
        $treatmentsMap = [];
        $treatmentRows = $this->fetchAll(
            "
            SELECT o.client_id, o.date, p.description
            FROM orders o
            INNER JOIN products p ON o.item = p.prod_id
            WHERE o.type = 'med'
              AND o.client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(o.date) BETWEEN :date_from AND :date_to
            ORDER BY o.client_id, o.date, p.description
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        $posologyRows = $this->fetchAll(
            "
            SELECT client_id, date, item, posologie
            FROM posologies
            WHERE client_id IN (" . implode(',', $clientPlaceholders) . ")
              AND DATE(date) BETWEEN :date_from AND :date_to
            ",
            $clientParams + [
                ':date_from' => $dateFrom,
                ':date_to'   => $dateTo,
            ]
        );

        $posologyMap = [];
        foreach ($posologyRows as $row) {
            $posologyMap[$this->visitKey((int) $row['client_id'], $row['date']) . '|' . $row['item']] = $row['posologie'];
        }

        foreach ($treatmentRows as $row) {
            $visitKey = $this->visitKey((int) $row['client_id'], $row['date']);
            $item = $row['description'];

            $treatmentsMap[$visitKey][] = [
                'item'      => $item,
                'posologie' => $posologyMap[$visitKey . '|' . $item] ?? '',
            ];
        }

        $rows = [];
        $monthlyCounters = [];
        $dailyCounters = [];

        foreach ($visits as $visit) {
            $clientId = (int) $visit['client_id'];
            $date = $visit['date'];

            $patient = $patients[$clientId] ?? null;
            if (!$patient) {
                continue;
            }

            $location = $locations[(int) ($patient['village'] ?? 0)] ?? null;

            $district = $location['district_name'] ?? 'Unknown';
            $sector   = $location['sector_name'] ?? 'Unknown';
            $cellule  = $location['cell_name'] ?? 'Unknown';
            $village  = $location['village_name'] ?? 'Unknown';

            $monthKey = date('Y-m', strtotime($date));
            if (!isset($monthlyCounters[$monthKey])) {
                $monthlyCounters[$monthKey] = 0;
            }
            $monthlyCounters[$monthKey]++;

            $dayKey = date('Y-m-d', strtotime($date));
            if (!isset($dailyCounters[$dayKey])) {
                $dailyCounters[$dayKey] = 0;
            }
            $dailyCounters[$dayKey]++;

            $ageInfo = $this->buildAgeGroups($patient['age'] ?? null);
            $visitKey = $this->visitKey($clientId, $date);
            $visitIndicators = $indicatorMap[$visitKey] ?? [];

            $rows[] = [
                'no'                  => count($rows) + 1,
                'month_serial'        => $monthlyCounters[$monthKey],
                'day_serial'          => $dailyCounters[$dayKey],
                'date'                => $date,
                'client_id'           => $clientId,
                'mensuel'             => $visit['mensuel'],
                'journalier'          => $visit['journalier'],
                'patient_name'        => $patient['beneficiary'] ?? '',
                'services'            => 'OPD',
                'family_head'         => $patient['chef'] ?? '',
                'sex'                 => $patient['sex'] == 1 ? 'Male' : 'Female',
                'insurance'           => $patient['insurance'] ?? '',
                'insurance_code'      => $patient['insurance_code'] ?? '',
                'department_aff'      => $patient['department_aff'] ?? '',
                'district'            => $district,
                'sector'              => $sector,
                'cellule'             => $cellule,
                'village'             => $village,
                'chw_referred'        => array_key_exists(1, $visitIndicators) ? 'Yes' : 'No',
                'nc_ac'               => $this->mapIndicatorFromVisit($visitIndicators, [2 => 'NC', 3 => 'AC']),
                'registration_status' => $this->mapIndicatorFromVisit($visitIndicators, [4 => '1', 5 => '2', 6 => '3']),
                'weight'              => $weights[$visitKey] ?? [],
                'height'              => $heights[$visitKey] ?? [],
                'temperature'         => $temperatures[$visitKey] ?? [],
                'plaintes'            => $plaintesMap[$visitKey] ?? [],
                'tb'                  => $this->mapIndicatorFromVisit($visitIndicators, [26 => 'Y', 27 => 'N']),
                'vih'                 => $this->mapIndicatorFromVisit($visitIndicators, [28 => 'P', 29 => 'N', 30 => 'PF']),
                'sti'                 => $this->mapIndicatorFromVisit($visitIndicators, [13 => 'P', 14 => 'N', 15 => 'PF', 16 => 'PA']),
                'nutrition'           => $this->mapIndicatorFromVisit($visitIndicators, [17 => 'P', 18 => 'N', 19 => 'PF', 20 => 'PA']),
                'ncd'                 => $this->mapIndicatorFromVisit($visitIndicators, [31 => 'P', 32 => 'N', 33 => 'PF', 34 => 'PA']),
                'fever_48h'           => $this->mapIndicatorFromVisit($visitIndicators, [35 => 'O', 36 => 'N']),
                'pregnancy_status'    => $this->mapIndicatorFromVisit($visitIndicators, [10 => '1', 11 => '2', 12 => '3']),
                'outcome'             => $this->mapIndicatorFromVisit($visitIndicators, [21 => 'A', 22 => 'H', 23 => 'R', 24 => 'C', 25 => 'D']),
                'age_groups'          => $ageInfo,
                'lab_exams'           => $labExamsMap[$visitKey] ?? [],
                'lab_results'         => $labResultsMap[$visitKey] ?? [],
                'primary_diagnosis'   => $primaryDiagnosisMap[$visitKey] ?? [],
                'secondary_diagnosis' => $secondaryDiagnosisMap[$visitKey] ?? [],
                'treatments'          => $treatmentsMap[$visitKey] ?? [],
            ];
        }

        return $rows;
    }
}