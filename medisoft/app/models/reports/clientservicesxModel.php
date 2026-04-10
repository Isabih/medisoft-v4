<?php
class ClientServicesxModel
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Get full client services report
     * 
     * @param int $service Service ID
     * @param string $p1 Start date (YYYY-MM-DD)
     * @param string $p2 End date (YYYY-MM-DD)
     * @param int $limit Number of rows to fetch (default 1000)
     * @param int $offset Offset for pagination (default 0)
     * @return array
     */
    public function getFullReport($service, $p1, $p2, $limit = 1000, $offset = 0)
    {
        // Ensure limit and offset are integers
        $limit = (int)$limit;
        $offset = (int)$offset;

        // MAIN QUERY: fetch client basic info
        $sql = "
        SELECT 
            o.client_id,
            p.beneficiary,
            p.sex,
            p.age,
            p.sector,
            p.cellule,
            p.village,
            p.department_aff,
            o.date,
            o.service,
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
        ORDER BY o.date ASC
        LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([$service, $p1, $p2]);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($clients)) return [];

        // Collect client IDs
        $clientIds = array_column($clients, 'client_id');
        $ids = implode(',', array_map('intval', $clientIds)); // safe for SQL IN

        // Fetch related data in batches
        $diagnostics = $this->fetchGrouped("
            SELECT dc.client_id, di.english
            FROM diag_client dc
            JOIN diags di ON dc.diag_id = di.id
            WHERE dc.client_id IN ($ids)
              AND dc.date BETWEEN '$p1' AND '$p2'
        ", 'client_id');

        $medicines = $this->fetchGrouped("
            SELECT o.client_id, CONCAT(p.description,' (',o.quantity,')') AS med
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.type='med'
              AND o.client_id IN ($ids)
              AND o.date BETWEEN '$p1' AND '$p2'
        ", 'client_id');

        $exams = $this->fetchGrouped("
            SELECT o.client_id, a.act
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='laboratoire'
              AND o.client_id IN ($ids)
              AND o.date BETWEEN '$p1' AND '$p2'
        ", 'client_id');

        $evaluations = $this->fetchGrouped("
            SELECT client_id, indicator_id
            FROM evaluations_old
            WHERE client_id IN ($ids)
              AND date BETWEEN '$p1' AND '$p2'
        ", 'client_id');

        // Map all related data to clients
        $services = [
            1=>'OPD ADULTS',2=>'CPN',3=>'OPTHALMOLOGY',4=>'PF',
            5=>'Maternity',6=>'ARV',7=>'OPD KIDS',8=>'SURGERY',
            9=>'DENTISTRY',10=>'NCDs',11=>'MENTAL HEALTH',
            12=>'BABYL',13=>'EMERGENCY',14=>'ECHOGRAPHY',15=>'PHYSIOTHERAPY'
        ];

        foreach ($clients as &$row) {
            $cid = $row['client_id'];
            
            $row['sex'] = $row['sex'] == 1 ? 'M' : 'F';
            $row['service_name'] = $services[$row['service']] ?? '';

            $row['diagnostics'] = $diagnostics[$cid] ?? [];
            $row['medicines'] = $medicines[$cid] ?? [];
            $row['exams'] = $exams[$cid] ?? [];

            // Map outcomes (A,H,R,C,D)
            $row['outcome'] = [];
            if (isset($evaluations[$cid])) {
                foreach ($evaluations[$cid] as $ev) {
                    switch ($ev['indicator_id']) {
                        case 21: $row['outcome'][]='A'; break;
                        case 22: $row['outcome'][]='H'; break;
                        case 23: $row['outcome'][]='R'; break;
                        case 24: $row['outcome'][]='C'; break;
                        case 25: $row['outcome'][]='D'; break;
                    }
                }
            }
        }

        return $clients;
    }

    /**
     * Helper function to fetch and group data by client_id
     */
    private function fetchGrouped($sql, $groupBy)
    {
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $grouped = [];
        foreach ($rows as $r) {
            $key = $r[$groupBy];
            unset($r[$groupBy]);
            $grouped[$key][] = count($r) === 1 ? array_values($r)[0] : $r;
        }
        return $grouped;
    }
}