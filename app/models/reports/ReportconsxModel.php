<?php

class ReportconsxModel
{
    private $conn;

    public function __construct()
    {
        require_once __DIR__ . '/../../../link2.php';
        $this->conn = $link;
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

    // ✅ FULL REPORT
    public function fetchReport($user, $p1, $p2)
    {
        $data = [];

        // =========================
        // 1️⃣ MAIN QUERY
        // =========================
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
        $clientDates = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $key = $row['client_id'] . '_' . $row['date'];
            $clients[$key] = $row;
            $clientDates[] = "('" . $row['client_id'] . "','" . $row['date'] . "')";
        }

        if (empty($clientDates)) return [];

        $clientDateStr = implode(',', $clientDates);

        // =========================
        // 2️⃣ EVALUATIONS
        // =========================
        $evalsSql = "SELECT client_id, date, indicator_id, value 
                     FROM evaluations_old 
                     WHERE (client_id, date) IN ($clientDateStr)";
        $evalRes = mysqli_query($this->conn, $evalsSql);

        $evalsMap = [];
        while ($r = mysqli_fetch_assoc($evalRes)) {
            $k = $r['client_id'].'_'.$r['date'];
            $evalsMap[$k][$r['indicator_id']][] = $r['value'];
        }

        // =========================
        // 2️⃣ CASES
        // =========================

        $cases = [];
        $resCase = $this->conn->query("
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (2,3)
            AND date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resCase->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['indicator_id'];
            
                $base = $r['client_id'].'_'.$r['date'];
                if ($r['indicator_id'] == 2) $cases[$base][] = 'NC';
                if ($r['indicator_id'] == 3) $cases[$base][] = 'AC';
        }


        // =========================
        // 2️⃣ DIAGNOSTICS (FIXED MISSING MAP)
        // =========================
        $diagnostics = [];
        $diagMap = []; // ✅ FIX ADDED

        $resDiag = $this->conn->query("
            SELECT dc.client_id, dc.date, d.english 
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id AND dc.deleted = 0
            WHERE dc.date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resDiag->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $diagMap[$k][] = $r['english'];
        }

        // =========================
        // 4️⃣ MEDICINES (QUERY KEPT)
        // =========================
        // $medSql = "SELECT o.client_id, o.date, p.description, o.quantity 
        //            FROM orders o
        //            JOIN products p ON o.item=p.prod_id
        //            WHERE o.type='med'
        //            AND (o.client_id, o.date) IN ($clientDateStr)";

        // $medRes = mysqli_query($this->conn, $medSql);
        // $medMap = [];

        // while ($r = mysqli_fetch_assoc($medRes)) {
        //     $key = $r['client_id'].'_'.$r['date'];
        //     $medMap[$key][] = $r['description']." (Qtty=".$r['quantity'].")";
        // }

        // =========================
        // 5️⃣ LABS
        // =========================
        $labMap = [];
        $labSeen = [];

        $resLabs = $this->conn->query("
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
            WHERE o.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' AND o.deleted = 0
        ");

        while ($r = $resLabs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['act'];

                if ($r['pos_neg_result'] == 1) {
                    $result = "<span style='color:green;'>Positive</span>";
                } elseif ($r['pos_neg_result'] == 3) {
                    $result = "<span style='color:red;'>Negative</span>";
                } elseif (!empty($r['comment'])) {
                    $result = $r['comment'];
                } else {
                    $result = "<b style='color:black;'>No results</b>";
                }

                $base = $r['client_id'].'_'.$r['date'];
                $labMap[$base][] = $r['act'].' ('.$result.')';
        }

        // =========================
        // 6️⃣ ACTS
        // =========================
        $actsSql = "SELECT o.client_id, o.date, a.act, o.quantity
                    FROM orders o
                    JOIN acts a ON o.item=a.act_id
                    WHERE o.type='soins' AND o.deleted = 0
                    AND (o.client_id, o.date) IN ($clientDateStr)";

        $actsRes = mysqli_query($this->conn, $actsSql);
        $actsMap = [];

        while ($r = mysqli_fetch_assoc($actsRes)) {
            $key = $r['client_id'].'_'.$r['date'];
            $actsMap[$key][] = $r['act']." (Qtty=".$r['quantity'].")";
        }

        // =========================
        // 7️⃣ LOCATIONS
        // =========================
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

        // =========================
        // 6️⃣ TEMPERATURE (QUERY KEPT)
        // =========================
        $temperatures = [];

        $resTemp = $this->conn->query("
            SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS temperature
            FROM vital_sign vs
            JOIN vital v ON vs.vital_id = v.vital_id
            WHERE v.vital_name = 'Temperature'
            AND DATE(vs.date) BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resTemp->fetch_assoc()) {
            $k = $r['patient_id'].'_'.$r['date'];
            $temperatures[$k] = $r['temperature'];
        }

        // =========================
        // 8️⃣ LABS WITH RESULTS (UNCHANGED QUERY)
        // =========================
        $labs = [];

        $resLabs = $this->conn->query("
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
            WHERE o.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' AND o.deleted = 0
        ");

        while ($r = $resLabs->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            $labs[$k][] = $r;
        }

        // =========================
        // 8️⃣ FEVER (FIXED VARIABLE)
        // =========================
        $fever = [];

        $resFever = $this->conn->query("
            SELECT client_id, date, indicator_id
            FROM evaluations_old
            WHERE indicator_id IN (35,36)
            AND date BETWEEN '$p1' AND '$p2'
        ");

        while ($r = $resFever->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'];
            if ($r['indicator_id'] == 35) $fever[$k][] = 'YES';
            if ($r['indicator_id'] == 36) $fever[$k][] = 'NO';
        }

        // =========================
        // 3️⃣ MEDICINES (RED QUANTITY) (UNCHANGED QUERY)
        // =========================
        $medicines = [];

        $resMed = $this->conn->query("
            SELECT o.client_id, o.date, o.service, p.description, o.quantity
            FROM orders o
            JOIN products p ON o.item = p.prod_id
            WHERE o.type='med' AND o.date BETWEEN '$p1' AND '$p2' AND o.deleted = 0
        ");

        while ($r = $resMed->fetch_assoc()) {
            $k = $r['client_id'].'_'.$r['date'].'_'.$r['service'];
            $medicines[$k][] = 
                $r['description'] . " <span style='color:red;'>(".$r['quantity'].")</span>";
        }

        // =========================
        // 9️⃣ COMPLAINTS
        // =========================
        $complaints = [];
        $resComp = $this->conn->query("SELECT patient_id, plainte, date
            FROM vital_sign vs
            JOIN plaintes p ON vs.value = p.id
            WHERE vital_id=9
              AND date BETWEEN '$p1' AND '$p2'");

        while ($r = $resComp->fetch_assoc()) {
                $b = $r['patient_id'].'_'.$r['date'];
                $complaints[$b][] = $r['plainte'];
        }

        // =========================
        // 🔟 FINAL BUILD
        // =========================
        $services = [
            1=>'OPD ADULTS',2=>'CPN',3=>'OPTHALMOLOGY',4=>'PF',
            5=>'Maternity',6=>'ARV',7=>'OPD KIDS',8=>'SURGERY',
            9=>'DENTISTRY',10=>'NCDs',11=>'MENTAL HEALTH',
            12=>'BABYL',13=>'EMERGENCY',14=>'ECHOGRAPHY',15=>'PHYSIOTHERAPY',19=>'ASRH'
        ];

        foreach ($clients as $key => $row) {

            $evals = $evalsMap[$row['client_id'].'_'.$row['date']] ?? "<span style='color:black;'>NO Evaluations</span>";
            $diag = $diagMap[$key] ?? [];
            // $meds = $medMap[$key] ?? [];
            $labsRow = $labMap[$row['client_id'].'_'.$row['date']] ?? "<span style='color:black;'>NO Labs</span>";
            $acts = $actsMap[$row['client_id'].'_'.$row['date'] ] ?? "<span style='color:black;'>NO Acts</span>";
            $loc = $locMap[$row['village']] ?? [];

            $temp = $temperatures[$row['client_id'].'_'.$row['date']] ?? null;
            $feverRow = $fever[$row['client_id'].'_'.$row['date']] ?? [];

            $sex = ($row['sex']==1)?'M':'F';
            $years = floor((time() - strtotime($row['age'])) / (365*24*60*60));
            $age = $years." Years";

            $service = $services[$row['service']] ?? 'Unknown';
            $department = ($row['insurance']=='MUSA') ? $row['department_aff'] : 'Z';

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
                "complaints"=>$complaints[$key] ?? "<span style='color:black;'>NO Complaint</span>",
                "diagnosis"=>$diag,
                "medicines"=>$medicines[$row['client_id'].'_'.$row['date'].'_'.$row['service']] ?? "<span style='color:black;'>NO Medicines</span>",
                "labs"=>$labsRow,
                "acts"=>$acts,
                "fever_history"=>$feverRow,
                "case_type"=>$cases[$row['client_id'].'_'.$row['date']] ?? ''
            ];
        }

        return $data;
    }
}