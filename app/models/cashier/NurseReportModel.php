<?php
// app/models/cashier/NurseReportModel.php  

declare(strict_types=1);

final class NurseReportModel
{
    public function __construct(private PDO $db) {}

    public function listProviders(): array
    {
        // list providers (user id + fullname)
        $sql = "
            SELECT DISTINCT o.user AS user_id, u.fullname
            FROM orders o
            JOIN users u ON o.user = u.id
            ORDER BY o.user ASC
        ";
        return $this->db->query($sql)->fetchAll();
    }

    public function getReportRows(int $userId, string $from, string $to): array
    {
        // Base consultations rows (1 per client per date/service)
        $sql = "
            SELECT DISTINCT
                o.client_id AS client_id,
                p.beneficiary,
                p.sector AS sector_id,
                p.cellule,
                p.village AS village_id,
                p.sex,
                p.age AS dob_or_age,
                p.department_aff,
                o.date AS visit_date,
                o.service AS service_id,
                i.insurance
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.user = :user
              AND o.date BETWEEN :p1 AND :p2
            ORDER BY o.date ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user' => $userId,
            ':p1' => $from,
            ':p2' => $to,
        ]);

        $rows = $stmt->fetchAll();
        if (!$rows) return [];

        // 🚀 Speed: prefetch lookup maps (avoid 20 queries per row)
        $sectorMap  = $this->getSectorDistrictMap();
        $villageMap = $this->getVillageCellMap();

        // Prefetch all related data in bulk
        $clientIds = array_values(array_unique(array_map(fn($r) => (int)$r['client_id'], $rows)));
        $dateKeys  = array_values(array_unique(array_map(fn($r) => $r['visit_date'], $rows)));

        $outcomes   = $this->getOutcomesBulk($clientIds, $from, $to);
        $temps      = $this->getTemperaturesBulk($clientIds, $from, $to);
        $complaints = $this->getComplaintsBulk($clientIds, $from, $to);
        $diagnoses  = $this->getDiagnosesBulk($clientIds, $from, $to);
        $medicines  = $this->getMedicinesBulk($clientIds, $from, $to);
        $labs       = $this->getLabsBulk($clientIds, $from, $to);
        $acts       = $this->getActsBulk($clientIds, $from, $to);
        $fever      = $this->getFeverBulk($clientIds, $from, $to);
        $caseTypes  = $this->getCaseTypesBulk($clientIds, $from, $to);

        // Build final rows (normalized)
        $final = [];
        $i = 0;

        foreach ($rows as $r) {
            $i++;

            $clientId  = (int)$r['client_id'];
            $visitDate = $r['visit_date'];
            $serviceId = (string)$r['service_id'];

            $sectorId = (int)$r['sector_id'];
            $district = $sectorMap[$sectorId]['district'] ?? '';
            $sector   = $sectorMap[$sectorId]['sector'] ?? '';

            $villageId = (int)$r['village_id'];
            $cel = $villageMap[$villageId]['cell'] ?? '';
            $vil = $villageMap[$villageId]['village'] ?? '';

            $sex = ((int)$r['sex'] === 1) ? 'M' : (((int)$r['sex'] === 2) ? 'F' : '');

            $insurance = (string)($r['insurance'] ?? '');
            $department = ($insurance !== 'MUSA') ? 'Z' : (string)($r['department_aff'] ?? '');

            $serviceName = $this->mapService($serviceId);

            $key = $clientId . '|' . $visitDate . '|' . $serviceId;

            $final[] = [
                // 23 columns, matching your header order
                'no' => $i,
                'client_id' => $clientId,
                'beneficiary' => (string)$r['beneficiary'],
                'district' => $district,
                'sector' => $sector,
                'cell' => $cel,
                'village' => $vil,
                'sex' => $sex,
                'dob' => (string)$r['dob_or_age'], // your DB seems to store date in "age" column
                'age_display' => $this->formatAge((string)$r['dob_or_age']),
                'department' => $department,
                'outcome' => $outcomes[$clientId][$visitDate] ?? [], // list of codes
                'insurance' => $insurance,
                'date' => $visitDate,
                'service' => $serviceName,
                'temperature' => $temps[$clientId][$visitDate] ?? null,
                'complaints' => $complaints[$clientId][$visitDate] ?? [],
                'diagnoses' => $diagnoses[$clientId] ?? [],
                'medicines' => $medicines[$key] ?? [],
                'labs' => $labs[$clientId][$visitDate] ?? [],
                'acts' => $acts[$clientId][$visitDate] ?? [],
                'fever_history' => $fever[$clientId][$visitDate] ?? [],
                'case_type' => $caseTypes[$clientId][$visitDate] ?? [],
            ];
        }

        return $final;
    }

    private function getSectorDistrictMap(): array
    {
        $sql = "
            SELECT sc.sector_id, sc.sector, dc.district
            FROM sectors_client sc
            JOIN districts_client dc ON sc.district_id = dc.district_id
        ";
        $rows = $this->db->query($sql)->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['sector_id']] = [
                'sector' => (string)$r['sector'],
                'district' => (string)$r['district'],
            ];
        }
        return $map;
    }

    private function getVillageCellMap(): array
    {
        $sql = "
            SELECT v.village_id, v.village, cc.cell
            FROM villages v
            LEFT JOIN cells_client cc ON v.cell_id = cc.cell_id
        ";
        $rows = $this->db->query($sql)->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['village_id']] = [
                'village' => (string)($r['village'] ?? ''),
                'cell' => (string)($r['cell'] ?? ''),
            ];
        }
        return $map;
    }

    private function getOutcomesBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (21,22,23,24,25)
              AND client_id IN ($in)
              AND date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $cid = (int)$r['client_id'];
            $date = (string)$r['date'];
            $code = match ((int)$r['indicator_id']) {
                21 => 'A',
                22 => 'H',
                23 => 'R',
                24 => 'C',
                25 => 'D',
                default => '',
            };
            if ($code !== '') $map[$cid][$date][] = $code;
        }
        return $map;
    }

    private function getTemperaturesBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT client_id, date, value
            FROM evaluations_old
            WHERE indicator_id = 37
              AND client_id IN ($in)
              AND date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $map[(int)$r['client_id']][(string)$r['date']] = $r['value'];
        }
        return $map;
    }

    private function getComplaintsBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT eo.client_id, eo.date, pl.plainte
            FROM evaluations_old eo
            JOIN plaintes pl ON eo.value = pl.id
            WHERE eo.indicator_id = 9
              AND eo.client_id IN ($in)
              AND eo.date BETWEEN ? AND ?
            ORDER BY pl.plainte DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $map[(int)$r['client_id']][(string)$r['date']][] = (string)$r['plainte'];
        }
        return $map;
    }

    private function getDiagnosesBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT dc.client_id, d.diagnostic
            FROM diag_client dc
            JOIN diagnostic d ON dc.diag_id = d.id
            WHERE dc.client_id IN ($in)
              AND dc.date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $map[(int)$r['client_id']][] = (string)$r['diagnostic'];
        }
        return $map;
    }

    private function getMedicinesBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT o.client_id, o.date, o.service, pr.description, o.quantity
            FROM orders o
            JOIN products pr ON o.item = pr.prod_id
            WHERE o.type='med'
              AND o.client_id IN ($in)
              AND o.date BETWEEN ? AND ?
            ORDER BY o.item ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $key = (int)$r['client_id'] . '|' . (string)$r['date'] . '|' . (string)$r['service'];
            $map[$key][] = [
                'name' => (string)$r['description'],
                'qty' => (string)$r['quantity'],
            ];
        }
        return $map;
    }

    private function getLabsBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT o.client_id, o.date, a.act, o.item AS exam_id
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='laboratoire'
              AND o.client_id IN ($in)
              AND o.date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        // Prefetch lab_results for these clients (simpler: fetch all results in range)
        $resSql = "
            SELECT client_id, date, exam_id, pos_neg_result, comment
            FROM lab_results
            WHERE client_id IN ($in)
        ";
        $resStmt = $this->db->prepare($resSql);
        $resStmt->execute($clientIds);

        $resMap = [];
        while ($r = $resStmt->fetch()) {
            $cid = (int)$r['client_id'];
            $exam = (string)$r['exam_id'];
            $resMap[$cid][$exam][] = [
                'pos_neg_result' => $r['pos_neg_result'],
                'comment' => $r['comment'],
                'date' => (string)($r['date'] ?? ''),
            ];
        }

        $map = [];
        while ($r = $stmt->fetch()) {
            $cid = (int)$r['client_id'];
            $date = (string)$r['date'];
            $examId = (string)$r['exam_id'];

            $status = 'No results';
            if (isset($resMap[$cid][$examId])) {
                foreach ($resMap[$cid][$examId] as $rr) {
                    $pn = (int)($rr['pos_neg_result'] ?? 0);
                    $cm = (string)($rr['comment'] ?? '');
                    if ($pn === 1) { $status = 'Positive'; break; }
                    if ($pn === 3) { $status = 'Negative'; break; }
                    if ($cm !== '') { $status = $cm; break; }
                }
            }

            $map[$cid][$date][] = [
                'exam' => (string)$r['act'],
                'status' => $status,
            ];
        }

        return $map;
    }

    private function getActsBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT o.client_id, o.date, a.act, o.quantity
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='soins'
              AND o.client_id IN ($in)
              AND o.date BETWEEN ? AND ?
            ORDER BY o.item ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $map[(int)$r['client_id']][(string)$r['date']][] = [
                'act' => (string)$r['act'],
                'qty' => (string)$r['quantity'],
            ];
        }
        return $map;
    }

    private function getFeverBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (35,36)
              AND client_id IN ($in)
              AND date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $cid = (int)$r['client_id'];
            $date = (string)$r['date'];
            if ((int)$r['indicator_id'] === 35) $map[$cid][$date][] = 'YES';
            if ((int)$r['indicator_id'] === 36) $map[$cid][$date][] = 'NO';
        }
        return $map;
    }

    private function getCaseTypesBulk(array $clientIds, string $from, string $to): array
    {
        if (!$clientIds) return [];

        $in = implode(',', array_fill(0, count($clientIds), '?'));
        $sql = "
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (2,3)
              AND client_id IN ($in)
              AND date BETWEEN ? AND ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([...$clientIds, $from, $to]);

        $map = [];
        while ($r = $stmt->fetch()) {
            $cid = (int)$r['client_id'];
            $date = (string)$r['date'];
            if ((int)$r['indicator_id'] === 2) $map[$cid][$date][] = 'NC';
            if ((int)$r['indicator_id'] === 3) $map[$cid][$date][] = 'AC';
        }
        return $map;
    }

    private function mapService(string $serviceId): string
    {
        return match ($serviceId) {
            '1' => 'OPD ADULTS',
            '2' => 'CPN',
            '3' => 'OPTHALMOLOGY',
            '4' => 'PF',
            '5' => 'Maternity',
            '6' => 'ARV',
            '7' => 'OPD KIDS',
            '8' => 'SURGERY',
            '9' => 'DENTISTRY',
            '10' => 'NCDs',
            '11' => 'MENTAL HEALTH',
            '12' => 'BABYL',
            '13' => 'EMERGENCY',
            '14' => 'ECHOGRAPHY',
            '15' => 'PHYSIOTHERAPY',
            '19' => 'ASRH',
            default => 'UNKNOWN',
        };
    }

    private function formatAge(string $dob): string
    {
        // If dob is empty/invalid, return N/A
        if ($dob === '' || strtotime($dob) === false) return 'N/A';

        $today = date('Y-m-d');
        $years = (int)round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24 / 30 / 12, 0);
        $months = (int)round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24 / 30, 0);
        $days = (int)round((strtotime($today) - strtotime($dob)) / 60 / 60 / 24, 0);

        if ($years > 0 && $months >= 12) return "{$years} Years";
        if ($months > 0 && $months < 12) return "{$months} Months";
        if ($days > 0 && $days <= 31 && $months === 0) return "{$days} Days";
        return 'N/A';
    }
}
