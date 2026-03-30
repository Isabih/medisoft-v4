<?php
class ClientServicesxModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getFullReport($service, $p1, $p2, $limit = 1000, $offset = 0)
    {
        $limit = (int)$limit;
        $offset = (int)$offset;

        // ✅ MAIN QUERY (VISIT-BASED)
        $sql = "
        SELECT 
            o.client_id,
            o.date,
            o.service,
            p.beneficiary,
            p.sex,
            p.age,
            p.sector,
            p.cellule,
            p.village,
            p.department_aff,
            i.insurance,
            d.district,
            sct.sector AS sector_name,
            c.cell AS cell_name,
            v.village AS village_name
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        LEFT JOIN sectors_client sct ON p.sector = sct.sector_id
        LEFT JOIN districts_client d ON sct.district_id = d.district_id
        LEFT JOIN villages v ON p.village = v.village_id
        LEFT JOIN cells_client c ON v.cell_id = c.cell_id
        WHERE o.service = ?
          AND o.date BETWEEN ? AND ?
        GROUP BY o.client_id, o.date, o.service
        ORDER BY o.date ASC
        LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$service, $p1, $p2]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) return [];

        // Build keys (client_id + date)
        $keys = [];
        foreach ($rows as $r) {
            $keys[] = "('{$r['client_id']}','{$r['date']}')";
        }
        $keyList = implode(',', $keys);

        // =========================
        // ✅ EVALUATIONS (OUTCOME, TEMP, FEVER, CASE)
        // =========================
        $evals = $this->fetchMulti("
            SELECT client_id, date, indicator_id, value
            FROM evaluations_old
            WHERE (client_id, date) IN ($keyList)
        ");

        // =========================
        // ✅ DIAGNOSTICS
        // =========================
        $diagnostics = $this->fetchMulti("
            SELECT dc.client_id, dc.date, di.english
            FROM diag_client dc
            JOIN diags di ON dc.diag_id = di.id
            WHERE (dc.client_id, dc.date) IN ($keyList)
        ");

        // =========================
        // ✅ MEDICINES
        // =========================
        $medicines = $this->fetchMulti("
            SELECT o.client_id, o.date, p.description, o.quantity
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.type='med'
            AND (o.client_id, o.date) IN ($keyList)
        ");

        // =========================
        // ✅ LAB EXAMS + RESULTS
        // =========================
        $labs = $this->fetchMulti("
            SELECT o.client_id, o.date, a.act, lr.pos_neg_result, lr.comment
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item 
                AND lr.client_id = o.client_id
            WHERE o.type='laboratoire'
            AND (o.client_id, o.date) IN ($keyList)
        ");

        // =========================
        // ✅ SOINS (ACTS)
        // =========================
        $soins = $this->fetchMulti("
            SELECT o.client_id, o.date, a.act, o.quantity
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='soins'
            AND (o.client_id, o.date) IN ($keyList)
        ");

        // =========================
        // ✅ COMPLAINTS (MERGED)
        // =========================
        $complaints = $this->fetchMulti("
            SELECT ct.client_id, ct.date,
            COALESCE(p1.plainte, p2.plainte, p3.plainte) AS plainte
            FROM clientts ct
            LEFT JOIN evaluations_old eo 
                ON eo.client_id = ct.client_id AND eo.date = ct.date AND eo.indicator_id = 9
            LEFT JOIN plaintes p1 ON eo.value = p1.id
            LEFT JOIN cpns_2 cpn 
                ON cpn.client_id = ct.client_id AND cpn.vitael_id = 9
            LEFT JOIN plaintes p2 ON cpn.value = p2.id
            LEFT JOIN vital_sign vs 
                ON vs.patient_id = ct.client_id AND vs.vital_id = 9
            LEFT JOIN plaintes p3 ON vs.value = p3.id
            WHERE (ct.client_id, ct.date) IN ($keyList)
        ");

        // =========================
        // ✅ CONSULTANT
        // =========================
        $consultants = $this->fetchMulti("
            SELECT dc.client_id, dc.date, dc.user
            FROM diag_client dc
            WHERE (dc.client_id, dc.date) IN ($keyList)
        ");

        // =========================
        // ✅ FINAL MERGE
        // =========================
        foreach ($rows as &$row) {
            $key = $row['client_id'] . '_' . $row['date'];

            // Sex
            $row['sex'] = $row['sex'] == 1 ? 'M' : 'F';

            // Service name
            $row['service_name'] = $this->mapService($row['service']);

            // Initialize
            $row['outcome'] = [];
            $row['temperature'] = null;
            $row['fever'] = null;
            $row['case_type'] = null;

            // Evaluations
            if (isset($evals[$key])) {
                foreach ($evals[$key] as $ev) {
                    switch ($ev['indicator_id']) {
                        case 21: $row['outcome'][]='A'; break;
                        case 22: $row['outcome'][]='H'; break;
                        case 23: $row['outcome'][]='R'; break;
                        case 24: $row['outcome'][]='C'; break;
                        case 25: $row['outcome'][]='D'; break;
                        case 37: $row['temperature'] = $ev['value']; break;
                        case 35: $row['fever'] = 'YES'; break;
                        case 36: $row['fever'] = 'NO'; break;
                        case 2: $row['case_type'] = 'NC'; break;
                        case 3: $row['case_type'] = 'AC'; break;
                    }
                }
            }

            $row['diagnostics'] = $this->pluck($diagnostics[$key] ?? [], 'english');
            $row['complaints'] = $this->pluck($complaints[$key] ?? [], 'plainte');

            $row['medicines'] = array_map(function ($m) {
                return $m['description'] . ' (Qtty=' . $m['quantity'] . ')';
            }, $medicines[$key] ?? []);

            $row['labs'] = $labs[$key] ?? [];
            $row['soins'] = $soins[$key] ?? [];

            $row['consultant'] = $this->pluck($consultants[$key] ?? [], 'user');
        }

        return $rows;
    }

    // =========================
    // HELPERS
    // =========================

    private function fetchMulti($sql)
    {
        $stmt = $this->conn->query($sql);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($data as $r) {
            $key = $r['client_id'] . '_' . $r['date'];
            $grouped[$key][] = $r;
        }
        return $grouped;
    }

    private function pluck($array, $field)
    {
        return array_values(array_filter(array_column($array, $field)));
    }

    private function mapService($id)
    {
        $map = [
            1=>'OPD ADULTS',2=>'CPN',3=>'OPTHALMOLOGY',4=>'PF',
            5=>'Maternity',6=>'ARV',7=>'OPD KIDS',8=>'SURGERY',
            9=>'DENTISTRY',10=>'NCDs',11=>'MENTAL HEALTH',
            12=>'BABYL',13=>'EMERGENCY',14=>'ECHOGRAPHY',15=>'PHYSIOTHERAPY'
        ];
        return $map[$id] ?? '';
    }
}