<?php
// app/models/reports/NcdReportModel.php

final class NcdReportModel
{
    public function __construct(private PDO $db) {}

    /**
     * Run a query and return all rows.
     */
    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Run a query and return one row.
     */
    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Run a query and return one column value.
     */
    private function fetchColumn(string $sql, array $params = []): mixed
    {
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }

    /**
     * Map service number to internal code.
     */
    private function serviceCode(int $service): ?int
    {
        return match ($service) {
            1 => 1,   // PCME
            2 => 2,   // PCME-RED
            3 => 3,   // PCME-YELLOW
            4 => 4,   // OPD
            10 => 10, // NCDS
            default => null,
        };
    }

    /**
     * Validate date format Y-m-d.
     */
    private function validateDate(string $date): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return $d && $d->format('Y-m-d') === $date;
    }

    /**
     * Main report builder.
     */
    public function getReport(string $dateFrom, string $dateTo, int $service): array
    {
        if (!$this->validateDate($dateFrom) || !$this->validateDate($dateTo)) {
            throw new InvalidArgumentException('Invalid date format. Use Y-m-d.');
        }

        $serviceCode = $this->serviceCode($service);
        if ($serviceCode === null) {
            throw new InvalidArgumentException('Invalid service value.');
        }

        $visits = $this->fetchVisits($dateFrom, $dateTo, $serviceCode);

        $rows = [];
        $monthlyNo = 0;
        $lastDate = null;
        $dailyNo = 0;

        foreach ($visits as $visit) {
            $monthlyNo++;

            if ($lastDate !== $visit['date']) {
                $dailyNo = 1;
                $lastDate = $visit['date'];
            } else {
                $dailyNo++;
            }

            $rows[] = $this->buildRow($visit, $monthlyNo, $dailyNo, $serviceCode);
        }

        return [
            'filters' => [
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
                'service'   => $serviceCode,
            ],
            'total' => count($rows),
            'rows'  => $rows,
        ];
    }

    /**
     * Fetch visits from orders based on service and date range.
     */
    private function fetchVisits(string $dateFrom, string $dateTo, int $serviceCode): array
    {
        $sql = "
            SELECT DISTINCT o.client_id, DATE(o.date) AS date, o.service
            FROM orders o
            WHERE DATE(o.date) BETWEEN :date_from AND :date_to
              AND o.service = :service
              AND COALESCE(o.deleted, 0) = 0
            ORDER BY DATE(o.date) ASC, o.client_id ASC
        ";

        return $this->fetchAll($sql, [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
            ':service'   => $serviceCode,
        ]);
    }

    /**
     * Build one report row for one patient visit.
     */
    private function buildRow(array $visit, int $monthlyNo, int $dailyNo, int $serviceCode): array
    {
        $clientId = (int)$visit['client_id'];
        $date     = $visit['date'];

        $patient = $this->fetchPatient($clientId);
        $evals   = $this->fetchEvaluations($clientId, $date);
        $ncds    = $this->fetchNcdData($clientId, $date);
        $labs    = $this->fetchLabExams($clientId, $date);
        $labRes  = $this->fetchLabResults($clientId, $date);
        $diag1   = $this->fetchPrimaryDiagnoses($clientId, $date);
        $diag2   = $this->fetchSecondaryDiagnoses($clientId, $date);
        $treat   = $this->fetchTreatments($clientId, $date);

        $ageInfo = $this->computeAgeBuckets($patient['age'] ?? null);

        $sectorInfo  = $this->fetchSectorDistrict((int)($patient['section'] ?? 0));
        $cellInfo    = $this->fetchCell((int)($patient['cellule'] ?? 0));
        $villageInfo = $this->fetchVillage((int)($patient['village'] ?? 0));

        $plainte = $this->fetchPlainteText($clientId, $date, $evals, $ncds);

        return [
            'row_no' => $monthlyNo,
            'monthly_serial_no' => $monthlyNo,
            'daily_serial_no' => $dailyNo,
            'date_of_visit' => $date,
            'patient_id' => $clientId,

            'patient_name' => $patient['beneficiary'] ?? null,
            'service_label' => $this->serviceLabel($serviceCode),

            // This is the ncds.comment that you wanted displayed under service label
            'disease' => $ncds['comment'] ?? null,

            'ncd_diagnostics' => $serviceCode === 10 ? ($ncds['diagnostics'] ?? []) : [],

            'family_head' => $patient['chef'] ?? null,
            'district' => $sectorInfo['district'] ?? null,
            'sector' => $sectorInfo['sector'] ?? null,
            'cell' => $cellInfo['cell'] ?? null,
            'village' => $villageInfo['village'] ?? null,

            'referred_by_chw' => $this->hasIndicator($evals, 1) ? 'Yes' : 'No',
            'catchment_area' => $patient['department_aff'] ?? null,
            'new_or_old_case' => $this->getNcAc($evals),
            'registration_status' => $this->getRegistrationStatus($evals),

            'age_buckets' => $ageInfo['buckets'],
            'sex' => ((string)($patient['sex'] ?? '') === '1') ? 'M' : 'F',

            // Corrected: weight and height stay as raw values from ncds
            'weight' => $ncds['poids'] ?? $this->getEvalValue($evals, 7),
            'height' => $ncds['height'] ?? $this->getEvalValue($evals, 8),

            'complaints' => $plainte,

            'tb_screening' => $this->getScreeningValue($evals, [26 => 'Y', 27 => 'N']),
            'hiv_screening' => $this->getScreeningValue($evals, [28 => 'P', 29 => 'N', 30 => 'PF']),
            'sti_screening' => $this->getScreeningValue($evals, [13 => 'P', 14 => 'N', 15 => 'PF', 16 => 'PA']),
            'nutrition_screening' => $this->getScreeningValue($evals, [17 => 'P', 18 => 'N', 19 => 'PF', 20 => 'PA']),
            'ncd_screening' => $this->getScreeningValue($evals, [31 => 'P', 32 => 'N', 33 => 'PF', 34 => 'PA']),
            'history_of_fever_48h' => $this->getScreeningValue($evals, [35 => 'O', 36 => 'N']),
            'temperature' => $this->getEvalValue($evals, 37),

            'lab_exams' => $labs,
            'lab_results' => $labRes,

            'parasitological_result' => $this->getPregnancyStatus($evals),
            'pregnancy_status' => $this->getPregnancyStatus($evals),

            'main_diagnosis' => $diag1,
            'main_icd10' => null,
            'secondary_diagnosis' => $diag2,
            'secondary_icd10' => null,

            'treatment' => $treat,
            'outcome' => $this->getScreeningValue($evals, [21 => 'A', 22 => 'H', 23 => 'R', 24 => 'C', 25 => 'D']),

            'insurance_type' => $patient['insurance_id'] ?? null,
            'insurance_code' => $patient['insurance_code'] ?? null,
        ];
    }

    /**
     * Fetch patient data.
     */
    private function fetchPatient(int $clientId): ?array
    {
        return $this->fetchOne("
            SELECT patient_id, age, sex, chef, district, section, cellule, village,
                   insurance_id, insurance_code, beneficiary, department_aff
            FROM patients
            WHERE patient_id = :client_id
            LIMIT 1
        ", [':client_id' => $clientId]);
    }

    /**
     * Fetch evaluation rows for the visit date.
     */
    private function fetchEvaluations(int $clientId, string $date): array
    {
        return $this->fetchAll("
            SELECT indicator_id, value, comment
            FROM evaluations_old
            WHERE client_id = :client_id
              AND DATE(date) = :date
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);
    }

    /**
     * Fetch NCD data for one patient on one date.
     *
     * Fixes:
     * - now fetches ncds.comment
     * - weight and height remain raw values
     * - plainte is resolved from plaintes table when vitael_id = 18
     */
    private function fetchNcdData(int $clientId, string $date): array
    {
        $rows = $this->fetchAll("
            SELECT vitael_id, value, comment
            FROM ncds
            WHERE client_id = :client_id
              AND DATE(date) = :date
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $diagnostics = [];
        $poids = null;
        $height = null;
        $plainte = null;
        $comments = [];

        foreach ($rows as $row) {
            $vitalId = (int)$row['vitael_id'];
            $value   = $row['value'];

            if (!empty($row['comment'])) {
                $comments[] = trim((string)$row['comment']);
            }

            // NCD diagnostics
            if ($vitalId === 19) {
                $label = match ((int)$value) {
                    1 => 'Asthma',
                    2 => 'Diabetes',
                    3 => 'Heart Failure',
                    4 => 'Hypertension',
                    default => null,
                };

                if ($label !== null) {
                    $diagnostics[] = $label;
                }
            }

            // Weight as raw value
            if ($vitalId === 3) {
                $poids = $value;
            }

            // Height as raw value
            if ($vitalId === 2) {
                $height = $value;
            }

            // Plainte text
            if ($vitalId === 18) {
                $plainte = $this->fetchColumn("
                    SELECT plainte
                    FROM plaintes
                    WHERE id = :id
                    LIMIT 1
                ", [':id' => (int)$value]);
            }
        }

        return [
            'diagnostics' => array_values(array_unique(array_filter($diagnostics))),
            'poids'       => $poids,
            'height'      => $height,
            'plainte'     => $plainte,
            'comment'     => implode(', ', array_values(array_unique(array_filter($comments)))),
        ];
    }

    /**
     * Fetch lab exams.
     */
    private function fetchLabExams(int $clientId, string $date): array
    {
        $rows = $this->fetchAll("
            SELECT a.act
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.client_id = :client_id
              AND o.type = 'laboratoire'
              AND DATE(o.date) = :date
              AND COALESCE(o.deleted, 0) = 0
            ORDER BY a.act ASC
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        return array_map(fn($r) => $r['act'], $rows);
    }

    /**
     * Fetch lab results.
     */
    private function fetchLabResults(int $clientId, string $date): array
    {
        $rows = $this->fetchAll("
            SELECT a.act, lr.pos_neg_result, lr.comment
            FROM lab_results lr
            INNER JOIN acts a ON a.act_id = lr.exam_id
            WHERE lr.client_id = :client_id
              AND DATE(lr.date) = :date
            ORDER BY a.act ASC
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $results = [];
        foreach ($rows as $row) {
            $value = match ((string)$row['pos_neg_result']) {
                '1' => 'Positif',
                '2' => $row['comment'],
                '3' => 'Negatif',
                default => $row['pos_neg_result'],
            };

            $results[] = [
                'exam' => $row['act'],
                'result' => $value,
            ];
        }

        return $results;
    }

    /**
     * Fetch primary diagnoses.
     */
    private function fetchPrimaryDiagnoses(int $clientId, string $date): array
    {
        $rows = $this->fetchAll("
            SELECT d.diagnostic
            FROM diag_client dc
            INNER JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id = :client_id
              AND DATE(dc.date) = :date
            ORDER BY d.diagnostic ASC
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        return array_map(fn($r) => $r['diagnostic'], $rows);
    }

    /**
     * Fetch secondary diagnoses.
     */
    private function fetchSecondaryDiagnoses(int $clientId, string $date): array
    {
        $rows = $this->fetchAll("
            SELECT d.diagnostic
            FROM diag_client dc
            INNER JOIN diagnostic d ON dc.diag_id_sec = d.id
            WHERE dc.client_id = :client_id
              AND DATE(dc.date) = :date
            ORDER BY d.diagnostic ASC
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        return array_map(fn($r) => $r['diagnostic'], $rows);
    }

    /**
     * Fetch treatments and their posology.
     */
    private function fetchTreatments(int $clientId, string $date): array
    {
        $meds = $this->fetchAll("
            SELECT p.description
            FROM orders o
            INNER JOIN products p ON o.item = p.prod_id
            WHERE o.client_id = :client_id
              AND o.type = 'med'
              AND DATE(o.date) = :date
              AND COALESCE(o.deleted, 0) = 0
            ORDER BY p.description ASC
        ", [
            ':client_id' => $clientId,
            ':date' => $date,
        ]);

        $result = [];
        foreach ($meds as $med) {
            $name = $med['description'];

            $posology = $this->fetchColumn("
                SELECT posologie
                FROM posologies
                WHERE item = :item
                  AND client_id = :client_id
                  AND DATE(date) = :date
                LIMIT 1
            ", [
                ':item' => $name,
                ':client_id' => $clientId,
                ':date' => $date,
            ]);

            $result[] = [
                'item' => $name,
                'posology' => $posology,
            ];
        }

        return $result;
    }

    /**
     * Fetch sector and district.
     */
    private function fetchSectorDistrict(int $sectorId): ?array
    {
        if ($sectorId <= 0) {
            return null;
        }

        return $this->fetchOne("
            SELECT s.sector, d.district
            FROM sectors_client s
            INNER JOIN districts_client d ON s.district_id = d.district_id
            WHERE s.sector_id = :sector_id
            LIMIT 1
        ", [':sector_id' => $sectorId]);
    }

    /**
     * Fetch cell.
     */
    private function fetchCell(int $cellId): ?array
    {
        if ($cellId <= 0) {
            return null;
        }

        return $this->fetchOne("
            SELECT cell
            FROM cells_client
            WHERE cell_id = :cell_id
            LIMIT 1
        ", [':cell_id' => $cellId]);
    }

    /**
     * Fetch village.
     */
    private function fetchVillage(int $villageId): ?array
    {
        if ($villageId <= 0) {
            return null;
        }

        return $this->fetchOne("
            SELECT village
            FROM villages
            WHERE village_id = :village_id
            LIMIT 1
        ", [':village_id' => $villageId]);
    }

    /**
     * Return plainte text from NCD data first, else fallback to evaluation comment.
     */
    private function fetchPlainteText(int $clientId, string $date, array $evals, array $ncds): ?string
    {
        if (!empty($ncds['plainte'])) {
            return $ncds['plainte'];
        }

        foreach ($evals as $eval) {
            if ((int)$eval['indicator_id'] === 9 && !empty($eval['comment'])) {
                return $eval['comment'];
            }
        }

        return null;
    }

    /**
     * Compute age buckets.
     */
    private function computeAgeBuckets(?string $birthDate): array
    {
        $empty = [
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
            '70_plus_years' => '',
        ];

        if (!$birthDate) {
            return ['years' => null, 'months' => null, 'buckets' => $empty];
        }

        try {
            $dob = new DateTime($birthDate);
            $today = new DateTime();
            $diff = $today->diff($dob);

            $years = (int)$diff->y;
            $months = ($years * 12) + (int)$diff->m;

            $buckets = $empty;

            if ($months >= 0 && $months <= 11) $buckets['0_11_months'] = $months;
            elseif ($years >= 1 && $years <= 4) $buckets['1_4_years'] = $years;
            elseif ($years >= 5 && $years <= 9) $buckets['5_9_years'] = $years;
            elseif ($years >= 10 && $years <= 14) $buckets['10_14_years'] = $years;
            elseif ($years >= 15 && $years <= 19) $buckets['15_19_years'] = $years;
            elseif ($years >= 20 && $years <= 24) $buckets['20_24_years'] = $years;
            elseif ($years >= 25 && $years <= 29) $buckets['25_29_years'] = $years;
            elseif ($years >= 30 && $years <= 34) $buckets['30_34_years'] = $years;
            elseif ($years >= 35 && $years <= 49) $buckets['35_49_years'] = $years;
            elseif ($years >= 50 && $years <= 70) $buckets['50_70_years'] = $years;
            elseif ($years > 70) $buckets['70_plus_years'] = $years;

            return [
                'years' => $years,
                'months' => $months,
                'buckets' => $buckets,
            ];
        } catch (Throwable) {
            return ['years' => null, 'months' => null, 'buckets' => $empty];
        }
    }

    /**
     * Check if indicator exists.
     */
    private function hasIndicator(array $evals, int $indicatorId): bool
    {
        foreach ($evals as $eval) {
            if ((int)$eval['indicator_id'] === $indicatorId) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get evaluation value by indicator.
     */
    private function getEvalValue(array $evals, int $indicatorId): ?string
    {
        foreach ($evals as $eval) {
            if ((int)$eval['indicator_id'] === $indicatorId) {
                return $eval['value'] ?? null;
            }
        }
        return null;
    }

    /**
     * NC / AC indicator.
     */
    private function getNcAc(array $evals): ?string
    {
        foreach ($evals as $eval) {
            $id = (int)$eval['indicator_id'];
            if ($id === 2) return 'NC';
            if ($id === 3) return 'AC';
        }
        return null;
    }

    /**
     * Registration status.
     */
    private function getRegistrationStatus(array $evals): ?string
    {
        foreach ($evals as $eval) {
            $id = (int)$eval['indicator_id'];
            if ($id === 4) return '1';
            if ($id === 5) return '2';
            if ($id === 6) return '3';
        }
        return null;
    }

    /**
     * Pregnancy status.
     */
    private function getPregnancyStatus(array $evals): ?string
    {
        foreach ($evals as $eval) {
            $id = (int)$eval['indicator_id'];
            if ($id === 10) return '1';
            if ($id === 11) return '2';
            if ($id === 12) return '3';
        }
        return null;
    }

    /**
     * Generic mapped screening reader.
     */
    private function getScreeningValue(array $evals, array $map): ?string
    {
        foreach ($evals as $eval) {
            $id = (int)$eval['indicator_id'];
            if (isset($map[$id])) {
                return $map[$id];
            }
        }
        return null;
    }

    /**
     * Convert service code to label.
     */
    private function serviceLabel(int $serviceCode): string
    {
        return match ($serviceCode) {
            1 => 'PCME',
            2 => 'PCME-RED',
            3 => 'PCME-YELLOW',
            4 => 'OPD',
            10 => 'NCDs',
            default => 'Unknown',
        };
    }
}