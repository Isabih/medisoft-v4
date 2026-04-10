<?php

class ReportconsxModel
{
    private $conn;

    public function __construct()
    {
        require_once __DIR__ . '/../../../link2.php';
        $this->conn = $link; // your DB connection
    }

    // ✅ GET USERS
    public function fetchUsers()
    {
        $sql = "SELECT DISTINCT user, fullname 
                FROM orders 
                JOIN users ON orders.user = users.id
                ORDER BY fullname ASC";

        $result = mysqli_query($this->conn, $sql);
        if (!$result) return ["error" => mysqli_error($this->conn)];

        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        return $data;
    }

    // ✅ FULL REPORT (ALL DETAILS, OPTIMIZED)
    public function fetchReport($user, $p1, $p2)
    {
        $data = [];

        // --- Step 1: fetch all main order rows in one query
        $sql = "SELECT DISTINCT 
                    o.client_id,
                    p.beneficiary,
                    p.sector,
                    p.cellule,
                    p.village,
                    p.sex,
                    p.age,
                    p.department_aff,
                    i.insurance,
                    o.date,
                    o.service
                FROM orders o
                JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.user = '$user'
                AND o.date BETWEEN '$p1' AND '$p2'
                ORDER BY o.date";

        $result = mysqli_query($this->conn, $sql);
        if (!$result) return ["error" => mysqli_error($this->conn)];

        $clients = [];
        $clientDates = []; // store client+date combos
        while ($row = mysqli_fetch_assoc($result)) {
            $key = $row['client_id'] . '_' . $row['date'];
            $clients[$key] = $row;
            $clientDates[] = "('".$row['client_id']."','".$row['date']."')";
        }

        if (empty($clientDates)) return []; // no data

        $clientDateStr = implode(',', $clientDates);

        // --- Step 2: fetch all evaluations_old for these clients at once
        $evalsSql = "SELECT client_id, date, indicator_id, value 
                     FROM evaluations_old 
                     WHERE (client_id, date) IN ($clientDateStr)";
        $evalRes = mysqli_query($this->conn, $evalsSql);
        $evalsMap = []; // client+date => indicator_id => values
        while ($r = mysqli_fetch_assoc($evalRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $evalsMap[$key][$r['indicator_id']][] = $r['value'];
        }

        // --- Step 3: fetch diagnostics
        $diagSql = "SELECT dc.client_id, dc.date, d.diagnostic 
                    FROM diag_client dc
                    JOIN diagnostic d ON dc.diag_id=d.id
                    WHERE (dc.client_id, dc.date) IN ($clientDateStr)";
        $diagRes = mysqli_query($this->conn, $diagSql);
        $diagMap = [];
        while ($r = mysqli_fetch_assoc($diagRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $diagMap[$key][] = $r['diagnostic'];
        }

        // --- Step 4: fetch medicines
        $medSql = "SELECT o.client_id, o.date, p.description, o.quantity 
                   FROM orders o
                   JOIN products p ON o.item=p.prod_id
                   WHERE o.type='med'
                   AND (o.client_id, o.date) IN ($clientDateStr)";
        $medRes = mysqli_query($this->conn, $medSql);
        $medMap = [];
        while ($r = mysqli_fetch_assoc($medRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $medMap[$key][] = $r['description']." (Qtty=".$r['quantity'].")";
        }

        // --- Step 5: fetch labs
        $labSql = "SELECT o.client_id, o.date, a.act 
                   FROM orders o
                   JOIN acts a ON o.item=a.act_id
                   WHERE o.type='laboratoire'
                   AND (o.client_id, o.date) IN ($clientDateStr)";
        $labRes = mysqli_query($this->conn, $labSql);
        $labMap = [];
        while ($r = mysqli_fetch_assoc($labRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $labMap[$key][] = $r['act'];
        }

        // --- Step 6: fetch acts (soins)
        $actsSql = "SELECT o.client_id, o.date, a.act, o.quantity
                    FROM orders o
                    JOIN acts a ON o.item=a.act_id
                    WHERE o.type='soins'
                    AND (o.client_id, o.date) IN ($clientDateStr)";
        $actsRes = mysqli_query($this->conn, $actsSql);
        $actsMap = [];
        while ($r = mysqli_fetch_assoc($actsRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $actsMap[$key][] = $r['act']." (Qtty=".$r['quantity'].")";
        }

        // --- Step 7: fetch locations (district, sector, cell, village)
        $locSql = "SELECT v.village_id, v.village, c.cell_id, c.cell, sc.sector_id, sc.sector, dc.district
                   FROM villages v
                   JOIN cells_client c ON v.cell_id=c.cell_id
                   JOIN sectors_client sc ON c.sector_id=sc.sector_id
                   JOIN districts_client dc ON sc.district_id=dc.district_id";
        $locRes = mysqli_query($this->conn, $locSql);
        $locMap = [];
        while ($r = mysqli_fetch_assoc($locRes)) {
            $locMap[$r['village_id']] = $r;
        }

        // --- Step 8: build final array
        $services = [
            1=>'OPD ADULTS',2=>'CPN',3=>'OPTHALMOLOGY',4=>'PF',
            5=>'Maternity',6=>'ARV',7=>'OPD KIDS',8=>'SURGERY',
            9=>'DENTISTRY',10=>'NCDs',11=>'MENTAL HEALTH',
            12=>'BABYL',13=>'EMERGENCY',14=>'ECHOGRAPHY',15=>'PHYSIOTHERAPY'
        ];

        foreach ($clients as $key => $row) {
            $evals = $evalsMap[$key] ?? [];
            $diag = $diagMap[$key] ?? [];
            $meds = $medMap[$key] ?? [];
            $labs = $labMap[$key] ?? [];
            $acts = $actsMap[$key] ?? [];
            $loc = $locMap[$row['village']] ?? [];

            // sex
            $sex = ($row['sex']==1)?'M':'F';

            // age
            $years = floor((time() - strtotime($row['age'])) / (365*24*60*60));
            $age = $years." Years";

            // service
            $service = $services[$row['service']] ?? 'Unknown';

            // department
            $department = ($row['insurance']=='MUSA') ? $row['department_aff'] : 'Z';

            // outcome
            $outcome = [];
            foreach ($evals as $ind=>$vals) {
                foreach($vals as $val){
                    if($ind==21)$outcome[]='A';
                    if($ind==22)$outcome[]='H';
                    if($ind==23)$outcome[]='R';
                    if($ind==24)$outcome[]='C';
                    if($ind==25)$outcome[]='D';
                }
            }

            // temperature
            $temp = $evals[37] ?? [];

            // fever history
            $fever=[];
            foreach($evals as $ind=>$vals){
                if($ind==35)$fever[]='YES';
                if($ind==36)$fever[]='NO';
            }

            // case type
            $case=[];
            foreach($evals as $ind=>$vals){
                if($ind==2)$case[]='NC';
                if($ind==3)$case[]='AC';
            }

            $data[] = [
                "client_id"=>$row['client_id'],
                "beneficiary"=>$row['beneficiary'],
                "district"=>$loc['district'] ?? '',
                "sector"=>$loc['sector'] ?? '',
                "cell"=>$loc['cell'] ?? '',
                "village"=>$loc['village'] ?? '',
                "sex"=>$sex,
                "dob"=>$row['age'],
                "age"=>$age,
                "department"=>$department,
                "outcome"=>$outcome,
                "insurance"=>$row['insurance'],
                "date"=>$row['date'],
                "service"=>$service,
                "temperature"=>$temp,
                "complaints"=>$evals[9] ?? [],
                "diagnosis"=>$diag,
                "medicines"=>$meds,
                "labs"=>$labs,
                "acts"=>$acts,
                "fever_history"=>$fever,
                "case_type"=>$case
            ];
        }

        return $data;
    }
}