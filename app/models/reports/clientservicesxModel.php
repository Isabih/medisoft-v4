<?php
require_once __DIR__ . '/../../../link2.php';

class ClientservicesxModel
{
    private $link;

    public function __construct()
    {
        global $link;
        $this->link = $link;
        set_time_limit(300); // 5 min
    }

    public function getFullReport($service, $p1, $p2, $request)
    {
        $start = (int)($request['start'] ?? 0);
        $length = (int)($request['length'] ?? 25);

        $data = [];

        // 1️⃣ Clients + orders + insurance + location (JOIN everything once)
        $sqlClients = "
            SELECT DISTINCT o.client_id, p.beneficiary, p.sex, p.age, o.date, o.service,
                i.insurance, p.department_aff,
                sc.sector, dc.district,
                c.cell, v.village
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
            LEFT JOIN districts_client dc ON sc.district_id = dc.district_id
            LEFT JOIN villages v ON p.village = v.village_id
            LEFT JOIN cells_client c ON v.cell_id = c.cell_id
            WHERE o.service=? AND o.date BETWEEN ? AND ?
            ORDER BY o.date DESC
            LIMIT ?, ?
        ";
        $stmt = $this->link->prepare($sqlClients);
        $stmt->bind_param("sssii", $service, $p1, $p2, $start, $length);
        $stmt->execute();
        $res = $stmt->get_result();

        $clients = [];
        $keys = []; // store client/date keys for joins
        while ($row = $res->fetch_assoc()) {
            $key = $row['client_id'].'_'.$row['date'];
            $clients[$key] = $row;
            $keys[] = "'$key'";
        }

        if (empty($keys)) {
            return ["draw"=>$request['draw'],"recordsTotal"=>0,"recordsFiltered"=>0,"data"=>[]];
        }

        $keyStr = implode(",", $keys);

        // 2️⃣ Diagnostics
        $diagnostics = [];
        $sqlDiag = "
            SELECT dc.client_id, dc.date, d.english 
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE CONCAT(dc.client_id,'_',dc.date) IN ($keyStr)
        ";
        $resDiag = $this->link->query($sqlDiag);
        while ($r = $resDiag->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $diagnostics[$k][] = $r['english'];
        }

        // 3️⃣ Medicines
        $medicines = [];
        $sqlMed = "
            SELECT o.client_id, o.date, o.service, p.description, o.quantity
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.type='med' AND CONCAT(o.client_id,'_',o.date,'_',o.service) IN ($keyStr)
        ";
        $resMed = $this->link->query($sqlMed);
        while ($r = $resMed->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['service'];
            $medicines[$k][] = ["description"=>$r['description'], "quantity"=>$r['quantity']];
        }

        // 4️⃣ Labs
        $labs = [];
        $sqlLabs = "
            SELECT o.client_id, o.date, a.act
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='laboratoire' AND CONCAT(o.client_id,'_',o.date) IN ($keyStr)
        ";
        $resLabs = $this->link->query($sqlLabs);
        while ($r = $resLabs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $labs[$k][] = $r['act'];
        }

        // 5️⃣ Acts
        $acts = [];
        $sqlActs = "
            SELECT o.client_id, o.date, a.act, o.quantity
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            WHERE o.type='soins' AND CONCAT(o.client_id,'_',o.date) IN ($keyStr)
        ";
        $resActs = $this->link->query($sqlActs);
        while ($r = $resActs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $acts[$k][] = ["act"=>$r['act'], "quantity"=>$r['quantity']];
        }

        // 6️⃣ Temperatures
        $temperatures = [];
        $sqlTemp = "
            SELECT client_id, date, value
            FROM evaluations_old
            WHERE indicator_id=37 AND CONCAT(client_id,'_',date) IN ($keyStr)
        ";
        $resTemp = $this->link->query($sqlTemp);
        while ($r = $resTemp->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $temperatures[$k][] = $r['value'];
        }

        // 7️⃣ Outcomes
        $outcomes = [];
        $map = [21=>'A',22=>'H',23=>'R',24=>'C',25=>'D'];
        $sqlOutcome = "
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (21,22,23,24,25) AND CONCAT(client_id,'_',date) IN ($keyStr)
        ";
        $resOutcome = $this->link->query($sqlOutcome);
        while ($r = $resOutcome->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $outcomes[$k][] = $map[$r['indicator_id']] ?? '';
        }

        // 8️⃣ Complaints
        $complaints = [];
        $sqlComp = "SELECT plainte FROM plaintes LIMIT 2";
        $resComp = $this->link->query($sqlComp);
        while ($r = $resComp->fetch_assoc()) {
            $complaints[] = $r['plainte'];
        }

        // ✅ Build final data
        foreach ($clients as $key => $row) {
            $client = $row['client_id'];
            $datex = $row['date'];
            $serviceName = $row['service'];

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
                "service"=>$serviceName,
                "temperature"=>$temperatures[$key] ?? [],
                "complaints"=>$complaints,
                "diagnostics"=>$diagnostics[$key] ?? [],
                "medicines"=>$medicines[$client.'_'.$datex.'_'.$serviceName] ?? [],
                "exams"=>$labs[$key] ?? [],
                "acts"=>$acts[$key] ?? [],
                "fever"=>["YES/NO"],
                "case"=>["NC/AC"],
                "consultant"=>["Doctor"],
                "records"=>"histor.php?client=".$client
            ];
        }

        // Total count
        $countSql = "SELECT COUNT(*) as total FROM orders WHERE service=? AND date BETWEEN ? AND ?";
        $stmt2 = $this->link->prepare($countSql);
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