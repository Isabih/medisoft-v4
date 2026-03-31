<?php
require_once __DIR__ . '/../../../link2.php';

class ClientservicesxModel
{
    private $link;

    public function __construct()
    {
        global $link;
        $this->link = $link;
        set_time_limit(300); // 5 minutes
    }

    public function getFullReport($service, $p1, $p2, $insu)
    {
        $data = [];

        // 1️⃣ Get all clients/orders in date range
        $sql = "SELECT DISTINCT o.client_id, i.insurance, sector,
                cellule, village, beneficiary, sex, age,
                department_aff, o.service, o.date
                FROM orders o
                JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.service='$service'
                AND o.date BETWEEN '$p1' AND '$p2'
                ORDER BY o.date";
        $res = mysqli_query($this->link, $sql);
        $clients = [];
        while ($row = mysqli_fetch_assoc($res)) {
            $key = $row['client_id'].'_'.$row['date'];
            $clients[$key] = $row;
        }

        // 2️⃣ Bulk fetch diagnostics
        $sqlDiag = "SELECT dc.client_id, dc.date, d.english 
                    FROM diag_client dc 
                    JOIN diags d ON dc.diag_id = d.id
                    WHERE dc.date BETWEEN '$p1' AND '$p2'";
        $resDiag = mysqli_query($this->link, $sqlDiag);
        $diagnostics = [];
        while ($r = mysqli_fetch_assoc($resDiag)) {
            $diagnostics[$r['client_id'].'_'.$r['date']][] = $r['english'];
        }

        // 3️⃣ Bulk fetch medicines
        $sqlMed = "SELECT o.client_id, o.date, o.service, p.description, o.quantity
                   FROM orders o
                   JOIN products p ON o.item = p.prod_id
                   WHERE o.type='med' AND o.date BETWEEN '$p1' AND '$p2'";
        $resMed = mysqli_query($this->link, $sqlMed);
        $medicines = [];
        while ($r = mysqli_fetch_assoc($resMed)) {
            $medicines[$r['client_id'].'_'.$r['date'].'_'.$r['service']][] = [
                'description' => $r['description'],
                'quantity' => $r['quantity']
            ];
        }

        // 4️⃣ Bulk fetch labs
        $sqlLabs = "SELECT o.client_id, o.date, a.act 
                    FROM orders o
                    JOIN acts a ON o.item = a.act_id
                    WHERE o.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2'";
        $resLabs = mysqli_query($this->link, $sqlLabs);
        $labs = [];
        while ($r = mysqli_fetch_assoc($resLabs)) {
            $labs[$r['client_id'].'_'.$r['date']][] = $r['act'];
        }

        // 5️⃣ Bulk fetch acts
        $sqlActs = "SELECT o.client_id, o.date, a.act, o.quantity
                    FROM orders o
                    JOIN acts a ON o.item = a.act_id
                    WHERE o.type='soins' AND o.date BETWEEN '$p1' AND '$p2'";
        $resActs = mysqli_query($this->link, $sqlActs);
        $acts = [];
        while ($r = mysqli_fetch_assoc($resActs)) {
            $acts[$r['client_id'].'_'.$r['date']][] = [
                'act' => $r['act'],
                'quantity' => $r['quantity']
            ];
        }

        // 6️⃣ Bulk fetch temperatures
        $sqlTemp = "SELECT client_id, date, value 
                    FROM evaluations_old 
                    WHERE indicator_id=37 AND date BETWEEN '$p1' AND '$p2'";
        $resTemp = mysqli_query($this->link, $sqlTemp);
        $temperatures = [];
        while ($r = mysqli_fetch_assoc($resTemp)) {
            $temperatures[$r['client_id'].'_'.$r['date']][] = $r['value'];
        }

        // 7️⃣ Bulk fetch outcomes
        $sqlOutcome = "SELECT client_id, date, indicator_id 
                       FROM evaluations_old 
                       WHERE indicator_id IN (21,22,23,24,25)
                       AND date BETWEEN '$p1' AND '$p2'";
        $resOutcome = mysqli_query($this->link, $sqlOutcome);
        $outcomes = [];
        $map = [21=>'A',22=>'H',23=>'R',24=>'C',25=>'D'];
        while ($r = mysqli_fetch_assoc($resOutcome)) {
            $outcomes[$r['client_id'].'_'.$r['date']][] = $map[$r['indicator_id']] ?? '';
        }

        // 8️⃣ Bulk fetch complaints (if needed)
        $sqlComp = "SELECT plainte FROM plaintes LIMIT 2";
        $resComp = mysqli_query($this->link, $sqlComp);
        $complaintsList = [];
        while ($r = mysqli_fetch_assoc($resComp)) {
            $complaintsList[] = $r['plainte'];
        }

        // ✅ Build final report
        foreach ($clients as $key => $row) {
            $client = $row['client_id'];
            $datex = $row['date'];
            $serviceName = $row['service'];

            // Location
            $loc = $this->getLocation($row['sector'], $row['village']);

            $data[] = [
                "client_id" => $client,
                "beneficiary" => $row['beneficiary'],
                "district" => $loc['district'],
                "sector" => $loc['sector'],
                "cell" => $loc['cell'],
                "village" => $loc['village'],
                "sex" => $row['sex'] == 1 ? 'M' : 'F',
                "dob" => $row['age'],
                "zone" => ($insu !== 'MUSA') ? 'Z' : $row['department_aff'],
                "outcome" => $outcomes[$client.'_'.$datex] ?? [],
                "insurance" => $row['insurance'],
                "date" => $datex,
                "service" => $serviceName,
                "temperature" => $temperatures[$client.'_'.$datex] ?? [],
                "complaints" => $complaintsList,
                "diagnostics" => $diagnostics[$client.'_'.$datex] ?? [],
                "medicines" => $medicines[$client.'_'.$datex.'_'.$serviceName] ?? [],
                "exams" => $labs[$client.'_'.$datex] ?? [],
                "acts" => $acts[$client.'_'.$datex] ?? [],
                "fever" => ["YES/NO"],
                "case" => ["NC/AC"],
                "consultant" => ["Doctor"],
                "records" => "histor.php?client=" . $client
            ];
        }

        return [
            "data" => $data,
            "totals" => $this->getTotals($service, $p1, $p2)
        ];
    }

    private function getLocation($sector, $village)
    {
        $sql1 = "SELECT sector, district FROM sectors_client sc 
                 JOIN districts_client dc ON sc.district_id = dc.district_id
                 WHERE sc.sector_id = '$sector'";
        $r1 = mysqli_fetch_assoc(mysqli_query($this->link, $sql1));

        $sql2 = "SELECT v.village, c.cell FROM villages v
                 JOIN cells_client c ON v.cell_id = c.cell_id
                 WHERE v.village_id = '$village'";
        $r2 = mysqli_fetch_assoc(mysqli_query($this->link, $sql2));

        return [
            "district" => $r1['district'] ?? '',
            "sector" => $r1['sector'] ?? '',
            "cell" => $r2['cell'] ?? '',
            "village" => $r2['village'] ?? ''
        ];
    }

    private function getTotals($service, $p1, $p2)
    {
        return [
            "M"=>0, "F"=>0, "nS"=>0,
            "Z"=>0, "HZ"=>0, "HD"=>0, "nZ"=>0
        ];
    }
}