<?php 
require_once __DIR__ . '/../../../link2.php';

class ClientservicesxModel
{
    private $link;

    public function __construct()
    {
        global $link;
        $this->link = $link;
        set_time_limit(300);
    }

    public function getFullReport($service, $p1, $p2, $request)
    {
        $start = (int)($request['start'] ?? 0);
        $length = (int)($request['length'] ?? 25);

        $data = [];

        // 1️⃣ Clients
        $sqlClients = "
            SELECT DISTINCT 
                o.client_id, 
                p.beneficiary, 
                p.sex, 
                p.age, 
                o.date, 
                o.service,
                s.service AS serviceName,  
                i.insurance, 
                p.department_aff,
                sc.sector, 
                dc.district,
                c.cell, 
                v.village
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN services s ON o.service = s.id   
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
            LEFT JOIN districts_client dc ON sc.district_id = dc.district_id
            LEFT JOIN villages v ON p.village = v.village_id
            LEFT JOIN cells_client c ON v.cell_id = c.cell_id
            WHERE o.service=? AND o.date BETWEEN ? AND ?
            ORDER BY o.date ASC
        ";

        $stmt = $this->link->prepare($sqlClients);
        $stmt->bind_param("sss", $service, $p1, $p2);
        $stmt->execute();
        $res = $stmt->get_result();

        $clients = [];

        while ($row = $res->fetch_assoc()) {
            $key = $row['client_id'].'_'.$row['date'];
            $clients[$key] = $row;
        }

        if (empty($clients)) {
            return ["draw"=>$request['draw'],"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]];
        }

        /* =========================
           2️⃣ Diagnostics (DEDUP)
        ==========================*/
        $diagnostics = [];
        $diagSeen = [];

        $resDiag = $this->link->query("
            SELECT dc.client_id, dc.date, d.english 
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.date BETWEEN '$p1' AND '$p2'
              AND COALESCE(dc.deleted, 0) = 0
        ");

        while ($r = $resDiag->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['english'];

            if (!isset($diagSeen[$k])) {
                $diagSeen[$k] = true;
                $base = $r['client_id'].'_'.$r['date'];
                $diagnostics[$base][] = $r['english'];
            }
        }

        /* =========================
           3️⃣ Medicines (DEDUP)
        ==========================*/
        $medicines = [];
        $medSeen = [];

        $resMed = $this->link->query("
            SELECT o.client_id, o.date, o.service, p.description, o.quantity
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.type='med' AND o.date BETWEEN '$p1' AND '$p2' AND o.deleted = 0
        ");

        while ($r = $resMed->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['service'].'_'.$r['description'];

            if (!isset($medSeen[$k])) {
                $medSeen[$k] = true;

                $base = $r['client_id'].'_'.$r['date'].'_'.$r['service'];
                $medicines[$base][] = 
                    $r['description']." <span style='color:red;'>(".$r['quantity'].")</span>";
            }
        }

        /* =========================
           4️⃣ Labs (DEDUP)
        ==========================*/
        $labs = [];
        $labSeen = [];

        $resLabs = $this->link->query("
            SELECT 
                o.client_id, 
                o.date, 
                a.act,
                lr.pos_neg_result,
                lr.comment
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' AND o.date = lr.date AND o.deleted = 0
        ");

        while ($r = $resLabs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['act'];

            if (!isset($labSeen[$k])) {
                $labSeen[$k] = true;

                if ($r['pos_neg_result'] == 1) {
                    $result = "<span style='color:green;'>Positive</span>";
                } elseif ($r['pos_neg_result'] == 3) {
                    $result = "<span style='color:red;'>Negative</span>";
                // } elseif (!empty($r['comment'])) {
                } elseif ($r['pos_neg_result'] == 2) {
                    $result = $r['comment'];
                } else {
                    $result = "<b style='color:black;'>No results</b>";
                }

                $base = $r['client_id'].'_'.$r['date'];
                $labs[$base][] = $r['act'].' ('.$result.')';
            }
        }

        /* =========================
           5️⃣ Acts (DEDUP)
        ==========================*/
        $acts = [];
        $actSeen = [];

        $resActs = $this->link->query("
            SELECT o.client_id, o.date, a.act, o.quantity
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='soins' AND o.date BETWEEN '$p1' AND '$p2' AND o.deleted = 0
        ");

        while ($r = $resActs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['act'];

            if (!isset($actSeen[$k])) {
                $actSeen[$k] = true;

                $base = $r['client_id'].'_'.$r['date'];
                $acts[$base][] = [
                    "act"=>$r['act'],
                    "quantity"=>$r['quantity']
                ];
            }
        }

        /* =========================
           6️⃣ Temperature (DEDUP)
        ==========================*/
        $temperatures = [];

        $resTemp = $this->link->query("
            SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS temperature
            FROM vital_sign vs
            JOIN vital v ON vs.vital_id = v.vital_id
            WHERE v.vital_name = 'Temperature'
            AND DATE(vs.date) BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resTemp->fetch_assoc()) {
            $k = $r['patient_id'].'_'.$r['date'];

            if (!isset($temperatures[$k])) {
                $temperatures[$k] = [];
            }

            if (!in_array($r['temperature'], $temperatures[$k])) {
                $temperatures[$k][] = $r['temperature'];
            }
        }

        /* =========================
           7️⃣ Outcomes (DEDUP)
        ==========================*/
        $outcomes = [];
        $outSeen = [];
        $map = [21=>'A',22=>'H',23=>'R',24=>'C',25=>'D'];

        $resOutcome = $this->link->query("
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (21,22,23,24,25)
            AND date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resOutcome->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['indicator_id'];

            if (!isset($outSeen[$k])) {
                $outSeen[$k] = true;

                $base = $r['client_id'].'_'.$r['date'];
                $outcomes[$base][] = $map[$r['indicator_id']] ?? '';
            }
        }

        /* =========================
           8️⃣ Fever (DEDUP)
        ==========================*/
        $fevers = [];
        $feverSeen = [];

        $resFever = $this->link->query("
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (35,36)
            AND date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resFever->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['indicator_id'];

            if (!isset($feverSeen[$k])) {
                $feverSeen[$k] = true;

                $base = $r['client_id'].'_'.$r['date'];
                if ($r['indicator_id'] == 35) $fevers[$base][] = 'YES';
                if ($r['indicator_id'] == 36) $fevers[$base][] = 'NO';
            }
        }

        /* =========================
           9️⃣ Case (DEDUP)
        ==========================*/
        $cases = [];
        $caseSeen = [];

        $resCase = $this->link->query("
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (2,3)
            AND date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resCase->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['indicator_id'];

            if (!isset($caseSeen[$k])) {
                $caseSeen[$k] = true;

                $base = $r['client_id'].'_'.$r['date'];
                if ($r['indicator_id'] == 2) $cases[$base][] = 'NC';
                if ($r['indicator_id'] == 3) $cases[$base][] = 'AC';
            }
        }

        /* =========================
           🔟 Consultant (already safe)
        ==========================*/
        $consultants = [];

        $resConsultant = $this->link->query("
            SELECT dc.client_id, DATE(dc.date) as date, u.fullname
            FROM diag_client dc
            LEFT JOIN users u ON dc.user = u.id
            WHERE dc.date BETWEEN '$p1' AND '$p2'
              AND COALESCE(dc.deleted, 0) = 0
        ");

        while ($r = $resConsultant->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $name = $r['fullname'] ?? 'Unknown';

            if (!isset($consultants[$k])) {
                $consultants[$k] = [];
            }

            if (!in_array($name, $consultants[$k])) {
                $consultants[$k][] = $name;
            }
        }

        /* =========================
           Complaints
        ==========================*/
        $complaints = [];
        $compSeen = [];
        $resComp = $this->link->query("SELECT patient_id, plainte, date
            FROM vital_sign vs
            JOIN plaintes p ON vs.value = p.id
            WHERE vital_id=9
              AND date BETWEEN '$p1' AND '$p2'");

        while ($r = $resComp->fetch_assoc()) {
            $t = $r['patient_id'].'_'.$r['date'].'_'.$r['plainte'];
            if (!isset($compSeen[$t])) {
                $compSeen[$t] = true;

                $b = $r['patient_id'].'_'.$r['date'];
                $complaints[$b][] = $r['plainte'];
            }
        }

        /* =========================
           BUILD DATA
        ==========================*/
        foreach ($clients as $key => $row) {

            $client = $row['client_id'];
            $datex = $row['date'];

            $data[] = [
                "client_id"=>$client,
                "beneficiary"=>$row['beneficiary'],
                "district"=>$row['district'],
                "sector"=>$row['sector'],
                "cell"=>$row['cell'],
                "village"=>$row['village'],
                "sex"=>$row['sex']==1?'M':'F',
                "dob"=>$row['age'],
                "zone"=>$row['department_aff'] ?? 'Z',
                "outcome"=>$outcomes[$key] ?? [],
                "insurance"=>$row['insurance'],
                "date"=>$datex,
                "service"=>$row['serviceName'] ?? $row['service'],
                "temperature"=>!empty($temperatures[$key]) 
                    ? implode(', ', $temperatures[$key]) 
                    : "<span style='color:black;'>NO Temperature</span>",
                "complaints"=>$complaints[$key] ?? "<span style='color:black;'>NO Complaint</span>",
                "diagnostics"=>$diagnostics[$key] ?? [],
                "medicines"=>$medicines[$client.'_'.$datex.'_'.$row['service']] ?? [],
                "exams"=>$labs[$key] ?? [],
                "acts"=>$acts[$key] ?? [],
                "fever"=>$fevers[$key] ?? [],
                "case"=>$cases[$key] ?? [],
                "consultant"=>$consultants[$key] ?? [],
                "records"=>"histor.php?client=".$client
            ];
        }

        /* =========================
           COUNT
        ==========================*/
        $stmt2 = $this->link->prepare("
            SELECT COUNT(*) as total 
            FROM orders 
            WHERE service=? AND date BETWEEN ? AND ?
        ");

        $stmt2->bind_param("sss",$service,$p1,$p2);
        $stmt2->execute();
        $countRes = $stmt2->get_result()->fetch_assoc();

        return [
            "draw" => intval($request['draw'] ?? 1),
            "recordsTotal" => $countRes['total'],
            "recordsFiltered" => $countRes['total'],
            "data"=>$data
        ];
    }
}