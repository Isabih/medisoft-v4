<?php
session_start();
include(__DIR__ . '/link.php');

if (!isset($_SESSION['valid_user'])) {
    header("Location: login.php");
    exit;
}
error_reporting(E_ERROR | E_PARSE);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Diagnostic/Exam Report</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Styles -->
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <link href="bootstrap/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="dist/css/style.min.css" rel="stylesheet">

    <style>
        .button {
            border: none;
            display: inline-block;
            border-radius: 4px;
            background-color: #069;
            color: #fff;
            text-align: center;
            font-size: 16px;
            padding: 7px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 2px;
        }

        .button span {
            cursor: pointer;
            display: inline-block;
            position: relative;
            transition: 0.5s;
        }

        .button span:after {
            content: 'OK';
            position: absolute;
            opacity: 0;
            top: 0;
            right: 20px;
            transition: 0.5s;
        }

        /* .button:hover span { padding-right: 25px;} */
        .button:hover span:after {
            opacity: 1;
            right: 0;

            right: 0;
            border: 1px solid #069;
            height: 22px;
            border: 1px solid #069;
            font-size: 16px;
        }

        .button:hover {
            background-color: #0056b3;
            color: white;
        }
    </style>

    <!-- Scripts -->
</head>

<body style="overflow:auto;">
    </head>

    <body style="overflow:auto;">

        <h3>Diagnostic par utilisateur</h3>

        <!-- FORM -->
        <form method="post">
            <table bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;">
                <tr>
                    <td>
                        <?php
                        $products = "SELECT DISTINCT user, fullname FROM orders, users WHERE orders.user=users.id ORDER BY orders.user ASC";
                        $retval = mysqli_query($link, $products);
                        echo '<select class="form-control" style="width:200px;" name="user">';
                        while ($row = mysqli_fetch_assoc($retval)) {
                            echo '<option value="' . $row['user'] . '">' . $row['fullname'] . '</option>';
                        }
                        echo '</select>';
                        ?>
                    </td>
                    <td>Period: From</td>
                    <td>
                        <input type="date" name="p1" value="<?= date('Y-m-d') ?>">&nbsp;To&nbsp;
                        <input type="date" name="p2" value="<?= date('Y-m-d') ?>">
                    </td>
                    <td>
                        <button class="button"><span>OK</span></button>
            </table>
            </tr>
            </table>
        </form>

        <hr />

        <!-- REPORT TABLE -->
        <table id="reportConsTable" class="display" width="100%" border="1">
            <thead>
                <tr bgcolor="#AAD5FF">
                    <?php
                    if (isset($_POST['p1'], $_POST['p2'])) {
                        $user = $_POST['user'];
                        $p1 = $_POST['p1'];
                        $p2 = $_POST['p2'];
                        echo '<th colspan="23"><center>From <i><u>' . $p1 . '</u></i>&nbsp; To &nbsp;<i><u>' . $p2 . '</u></i></center></th>';
                    }
                    ?>
                </tr>
                <tr bgcolor="#CCC">
                    <th>No</th>
                    <th>&nbsp;CLIENT ID</th>
                    <th>&nbsp;BENEFICIARY</th>
                    <th>&nbsp;DISTRICT</th>
                    <th>&nbsp;SECTOR</th>
                    <th>&nbsp;CELL</th>
                    <th>&nbsp;VILLAGE</th>
                    <th>&nbsp;SEX</th>
                    <th>&nbsp;D.O.B</th>
                    <th>&nbsp;AGE</th>
                    <th>&nbsp;Z/HZ/HD</th>
                    <th>&nbsp;Résultats <br> outcome <br> [A,H,R,C,D]</th>
                    <th>&nbsp;INSURANCE</th>
                    <th>&nbsp;DATE</th>
                    <th>&nbsp;SERVICE</th>
                    <th>&nbsp;TEMPERATURE</th>
                    <th>&nbsp;COMPLAINT</th>
                    <th>&nbsp;DIAGNOSIS</th>
                    <th>&nbsp;MEDECINE</th>
                    <th>&nbsp;EXAMS/ RESULTS</th>
                    <th>&nbsp;ACTS</th>
                    <th>&nbsp;HISTORY <br> OF <br> FEVER</th>
                    <th>&nbsp;New/Old Case</th>
                    <th>COMPLETENESS</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 0;
                $j = 0;
                $tot = 0;

                               if (isset($_POST['p1']) && ($_POST['p2'])) {

                    $med = "SELECT DISTINCT 
                        o.client_id AS client_id,
                        p.beneficiary,
                        i.insurance,
                        p.sector,
                        p.cellule,
                        p.village,
                        p.sex,
                        p.age,
                        p.department_aff,
                        o.date,
                        o.service AS service
                    FROM 
                        orders o
                    JOIN 
                        patients p ON o.client_id = p.patient_id
                    LEFT JOIN 
                        insurance_patients ip ON p.insurance_id = ip.id
                    LEFT JOIN 
                        insurances i ON ip.insu_id = i.id
                    WHERE 
                        o.user = '$user'
                        AND o.date BETWEEN '$p1' AND '$p2'
                    ORDER BY 
                        o.date;
                    ";
                    $retvalmed = mysqli_query($link, $med);

                    while ($rowmed = mysqli_fetch_assoc($retvalmed)) {
                        $i++;
                        $client = $rowmed['client_id'];
                        $ben = $rowmed['beneficiary'];
                        $sector = $rowmed['sector'];
                        $dob = $rowmed['age'];
                        $insur = $rowmed['insurance'];
                        $servic = $rowmed['service'];
                        $datex = $rowmed['date'];
                        $sector = $rowmed['sector'];
                        $village_id = $rowmed['village'];
                        $cellule = $rowmed['cellule'];
                        $cell_id = $rowmed['cellule'];
                        $dob = $rowmed['age'];
                        $insur = $rowmed['insurance'];
                        $servic = $rowmed['service'];
                        $datex = $rowmed['date'];
                        $agedate = $dob;
                        // $age=strtotime($agedate);
                        $today = date('Y-m-d');
                        $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                        $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                        $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                        $sexe = $rowmed['sex'];
                        switch ($servic) {
                            case "1":
                                $service1 = 'OPD ADULTS';
                                break;
                            case "2":
                                $service1 = 'CPN';
                                break;
                            case "3":
                                $service1 = 'OPTHALMOLOGY';
                                break;
                            case "4":
                                $service1 = 'PF';
                                break;
                            case "5":
                                $service1 = 'Maternity';
                                break;
                            case "6":
                                $service1 = 'ARV';
                                break;
                            case "7":
                                $service1 = 'OPD KIDS';
                                break;
                            case "8":
                                $service1 = 'SURGERY';
                                break;
                            case "9":
                                $service1 = 'DENTISTRY';
                                break;
                            case "10":
                                $service1 = 'NCDs';
                                break;
                            case "11":
                                $service1 = 'MENTAL HEALTH';
                                break;
                            case "12":
                                $service1 = 'BABYL';
                                break;
                            case "13":
                                $service1 = 'EMERGENCY';
                                break;
                            case "14":
                                $service1 = 'ECHOGRAPHY';
                                break;
                            case "15":
                                $service1 = 'PHYSIOTHERAPY';
                                break;
                            // case "16":
                            //   $service1 = 'OPTHALMOLOGY';
                            //   break;
                            default:
                            //echo "No Insurance";
                        }
                        if ($sexe == 1) {
                            $sexe = 'M';
                        } elseif ($sexe == 2) {
                            $sexe = 'F';
                        }

                        if ($insu !== 'MUSA') {
                            $department = 'Z';
                        } else {
                            $department = $rowmed['department_aff'];
                        }
                        //echo '<tr>
                        if ($i % 2 == 0)
                            echo '<tr bgcolor="#D9FFD9">';
                        else
                            echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . $client . '</td>';
                        echo '<td>' . $ben . '</td>';


                        echo '<td>';
                        echo '<b>';
                        $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

                        if (!$retval_las) {
                            die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                            echo $rowlas['district'];
                        }

                        echo '</td>';
                        // Sector
                        echo ' <td>';

                        echo '<b>';
                        $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = $sector");

                        if (!$retval_las) {
                            die('Could not get data: ' . mysqli_error($link));
                        }

                        while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                            echo $rowlas['sector'];
                        }

                        echo '</td>';
                        // end sector
                        $chkStmt = $dbh->prepare("SELECT * FROM villages WHERE village_id = :vill");
                        $chkStmt->bindParam(":vill", $village_id, PDO::PARAM_INT);
                        if ($chkStmt->execute()) {
                            $result = $chkStmt->fetch(PDO::FETCH_ASSOC);
                            $vil = $result['village'];
                            $cell_id = $result['cell_id'];
                            $ckStt = $dbh->prepare("SELECT * FROM cells_client WHERE cell_id = :cell");
                            $ckStt->bindParam(":cell", $cell_id, PDO::PARAM_INT);
                            if ($ckStt->execute()) {
                                $resultt = $ckStt->fetch(PDO::FETCH_ASSOC);
                                $cel = $resultt['cell'];
                            }
                        } else {
                            $error = $chkStmt->errorInfo();
                            echo "Error: " . $error[2];
                        }
                        ///
                        echo '<td>' . $cel . '</td>';
                        echo '<td>' . $vil . '</td>';
                        echo '<td>' . $sexe . '</td>';
                        echo '<td width="75">' . $dob . '</td>';
                        if ($years != 0 && $months >= 12) {
                            echo '<td>' . $years . ' Years</td>';
                        }
                        if ($months != 0 && $months < 12) {
                            echo '<td>' . $months . ' Months</td>';
                        }
                        if ($days != 0 && $days <= 31 && $months == 0) {
                            echo '<td>' . $days . ' Days</td>';
                        }
                        echo '<td>' . $department . '</td>';
                        echo '<td>';
                        $query = "SELECT indicator_id FROM evaluations_old WHERE indicator_id IN (21, 22, 23, 24, 25) AND evaluations_old.client_id=$client AND  evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                        $result = mysqli_query($link, $query);

                        if ($result) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                switch ($row['indicator_id']) {
                                    case 21:
                                        echo "A<br>";
                                        break;
                                    case 22:
                                        echo "H<br>";
                                        break;
                                    case 23:
                                        echo "R<br>";
                                        break;
                                    case 24:
                                        echo "C<br>";
                                        break;
                                    case 25:
                                        echo "D<br>";
                                        break;
                                    default:
                                        echo "No OutCome<br>";
                                        break;
                                }
                            }
                        }
                        '</td>';
                        echo '<td>' . $insur . '</td>';
                        echo '<td width="75">' . $datex . '</td>';
                        echo '<td width="75">' . $service1 . '</td>';
                        echo '<td width="75">';
                        $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";

                        $retvalp = mysqli_query($link, $med);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                echo ' * ' . $defrowpr['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO TEMPERATURE</span>';
                        }

                        '</td>';
                        if ($color == 'white') {
                            echo '<td>';

                            $medd = "SELECT DISTINCT plaintes.plainte FROM evaluations_old, plaintes WHERE evaluations_old.indicator_id=9 AND evaluations_old.value=plaintes.id AND evaluations_old.date='$datex' AND evaluations_old.client_id='$client' AND evaluations_old.date BETWEEN $p1 AND $p2 evaluations_old ='$servic' ORDER BY plaintes.plainte DESC'";
                            $retvalp = mysqli_query($link, $medd);
                            if (!$retvalp) {
                                die('Could not get data5: ' . mysqli_error($link));
                            }
                            if (mysqli_num_rows($retvalp) > 0) {
                                while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                    echo ' - ' . $defrowpr['plainte'] . '<br>';
                                }
                            } else {
                                echo '<span style="background-color:#f80;">NO PLAINT</span>';
                            }
                            echo '</td>';
                        }
                        echo '<td>';

                        // Step 1: Check evaluations_old
                        $query = "
            SELECT DISTINCT p.plainte
            FROM evaluations_old e
            INNER JOIN plaintes p ON e.value = p.id
            WHERE e.indicator_id = 9
              AND e.client_id = '$client'
              AND e.date BETWEEN '$p1' AND '$p2'
              AND e.service = '$serv'
            ORDER BY p.plainte DESC
        ";
                        $result = mysqli_query($link, $query);
                        if (!$result)
                            die('Could not get data from evaluations_old: ' . mysqli_error($link));

                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo ' - ' . $row['plainte'] . '<br>';
                            }
                        } else {
                            // Step 2: Fallback
                            if ($serv == 10) {
                                // Check ncds for service 10
                                $fallback_query = "
            SELECT DISTINCT p.plainte
            FROM ncds n
            INNER JOIN plaintes p ON n.value = p.id
            WHERE n.vitael_id = 18
              AND n.client_id = '$client'
              AND n.date = '$datex'
              AND n.date BETWEEN '$p1' AND '$p2'
            ORDER BY p.plainte DESC
        ";
                            } else {
                                // Check vital_sign for other services
                                $fallback_query = "
            SELECT DISTINCT p.plainte
            FROM vital_sign v
            INNER JOIN plaintes p ON v.value = p.id
            WHERE v.vital_id = 9
              AND v.date = '$datex'
              AND v.patient_id = '$client'
              AND v.date BETWEEN '$p1' AND '$p2'
              AND v.service = '$serv'
            ORDER BY p.plainte DESC
        ";
                            }

                            $fallback_result = mysqli_query($link, $fallback_query);
                            if (!$fallback_result)
                                die('Could not get fallback data: ' . mysqli_error($link));

                            if (mysqli_num_rows($fallback_result) > 0) {
                                while ($row = mysqli_fetch_assoc($fallback_result)) {
                                    echo ' - ' . $row['plainte'] . '<br>';
                                }
                            } else {
                                echo '<span style="background-color:#f80;">NO PLAINT</span>';
                            }
                        }

                        echo '</td>';
                        echo '<td>';
                        $med1 = "SELECT diagnostic FROM diag_client,diagnostic WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diagnostic.id AND diag_client.date BETWEEN '$p1' AND '$p2' ";
                        $retvalmed1 = mysqli_query($link, $med1);
                        if (!$retvalmed1) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                            echo '- ' . $rowmed1['diagnostic'] . '<br>';
                        }
                        echo '</td>';
                        echo '<td>';

                        $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$servic' ORDER BY orders.item ASC ";

                        $retvalper = mysqli_query($link, $defper);
                        if (!$retvalper) {
                            die('Could not get data3: ' . mysqli_error($link));
                        }
                        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                        }
                        echo '</td>';
                        // echo '<td>';
                        // if ($color == 'opd') {
                        //     $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");
                
                        //     $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                        // } elseif ($color == 'opd_only') {
                        //     $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                        // } else {
                        //     $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
                        // }
                        // $retvalper = mysqli_query($link, $defper);
                        // if (!$retvalper) {
                        //     die('Could not get data3: ' . mysqli_error($link));
                        // }
                        // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                        //     echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                        // }
                        // echo '</td>';
                        echo '<td>';
                        $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2' AND orders.date='$datex'";
                        $retval = mysqli_query($link, $products);
                        if (!$retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                            $j++;
                            $itm = $row['item'];
                            $clts = $row['client_id'];

                            echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                            $pos = "SELECT pos_neg_result, comment, client_id, date FROM lab_results WHERE exam_id='$itm' AND client_id=$clts";
                            $retval1 = mysqli_query($link, $pos);

                            if (!$retval1) {
                                die('Could not get data: ' . mysqli_error($link));
                            }

                            $found = false; // Add this flag
                
                            while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                $azm = $rowp['pos_neg_result'];
                                $azc = $rowp['comment'];
                                $clt = $rowp['client_id'];
                                $found = true;

                                if ($azm == 1 && $clt == $clts) {
                                    echo '<b>(<font color="red">Positive</font>)</b></div><br>';
                                } elseif ($azm == 3 && $clt == $clts) {
                                    echo '<b>(<font color="green">Negative</font>)</b></div><br>';
                                } elseif ($azc != '' && $clt == $clts) {
                                    echo '<b>(<font color="blue">' . $azc . '</font>)</b></div><br>';
                                }
                            }

                            if (!$found) {
                                // No rows were returned
                                echo '<b>(<font color="red">No results</font>)</b>';
                            }


                            // echo'<br>';			 				  
                        }
                        echo '</td>';
                        echo '<td width="75">';
                        $defper = "SELECT * FROM orders,acts WHERE orders.date='$datex' AND orders.client_id=$client AND orders.date BETWEEN '$p1' AND '$p2'AND orders.item=acts.act_id AND orders.type='soins' ORDER BY item ASC";
                        $retvalper = mysqli_query($link, $defper);
                        if (!$retvalper) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                        }
                        echo '</td>';
                        echo '<td width="75">';
                        $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                        $retvalp = mysqli_query($link, $med);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                if ($defrowpr['indicator_id'] == 35)
                                    echo ' - YES <br>';
                                if ($defrowpr['indicator_id'] == 36)
                                    echo ' - NO <br>';
                            }
                        }
                        echo '</td>';
                        echo '<td width="75">';
                        $med = "SELECT * FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                        $retvalp = mysqli_query($link, $med);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                if ($defrowpr['indicator_id'] == 2)
                                    echo ' - NC <br>';
                                if ($defrowpr['indicator_id'] == 3)
                                    echo ' - AC <br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO CASE</span>';
                        }
                        echo '</td>';

                                                /* ------------------ COMPLETENESS CHECK (INSERTED) ------------------ */
                        // Evaluate required fields for completeness (ALL fields required per your request)
                        $complete = true;

                        // Basic required variables (from this loop)
                        // Note: keep same variable names to avoid changing other logic
                        $required_check_values = [
                            $client,
                            $ben,
                            isset($dist) ? $dist : null,   // district retrieved earlier in original code (not directly set to variable in original)
                            isset($sec) ? $sec : null,     // sector name (if any)
                            $cel,
                            $vil,
                            $sexe,
                            $dob,
                            $department,
                            // outcome check: ensure at least one outcome indicator found for this client/date
                        ];

                        // Check if outcome exists (21-25)
                        $outcome_exists = false;
                        $q_out = "SELECT indicator_id FROM evaluations_old WHERE indicator_id IN (21,22,23,24,25) AND client_id=$client AND date='$datex' LIMIT 1";
                        $r_out = mysqli_query($link, $q_out);
                        if ($r_out && mysqli_num_rows($r_out) > 0) $outcome_exists = true;
                        if (!$outcome_exists) $complete = false;

                        // Temperature check
                        $temp_exists = false;
                        $q_temp = "SELECT value FROM evaluations_old WHERE client_id=$client AND indicator_id=37 AND date='$datex' LIMIT 1";
                        $r_temp = mysqli_query($link, $q_temp);
                        if ($r_temp && mysqli_num_rows($r_temp) > 0) $temp_exists = true;
                        if (!$temp_exists) $complete = false;

                        // Complaint check
                        $compl_exists = false;
                        $q_compl = "SELECT 1 FROM evaluations_old WHERE client_id=$client AND indicator_id=9 AND date='$datex' LIMIT 1";
                        $r_compl = mysqli_query($link, $q_compl);
                        if ($r_compl && mysqli_num_rows($r_compl) > 0) $compl_exists = true;
                        // fallback to vital_sign if needed
                        if (!$compl_exists) {
                            $q_fb = "SELECT 1 FROM vital_sign WHERE patient_id=$client AND vital_id=9 AND date='$datex' LIMIT 1";
                            $r_fb = mysqli_query($link, $q_fb);
                            if ($r_fb && mysqli_num_rows($r_fb) > 0) $compl_exists = true;
                        }
                        if (!$compl_exists) $complete = false;

                        // Diagnosis check
                        $diag_exists = false;
                        $q_diag = "SELECT 1 FROM diag_client WHERE client_id=$client AND date='$datex' LIMIT 1";
                        $r_diag = mysqli_query($link, $q_diag);
                        if ($r_diag && mysqli_num_rows($r_diag) > 0) $diag_exists = true;
                        if (!$diag_exists) $complete = false;

                        // Medicine check
                        $med_exists = false;
                        $q_med = "SELECT 1 FROM orders WHERE client_id=$client AND date='$datex' AND type='med' LIMIT 1";
                        $r_med = mysqli_query($link, $q_med);
                        if ($r_med && mysqli_num_rows($r_med) > 0) $med_exists = true;
                        if (!$med_exists) $complete = false;

                        // Exams check
                        $exam_exists = false;
                        $q_exam = "SELECT 1 FROM orders WHERE client_id=$client AND date='$datex' AND type='laboratoire' LIMIT 1";
                        $r_exam = mysqli_query($link, $q_exam);
                        if ($r_exam && mysqli_num_rows($r_exam) > 0) $exam_exists = true;
                        if (!$exam_exists) $complete = false;

                        // Acts check
                        $acts_exists = false;
                        $q_acts = "SELECT 1 FROM orders WHERE client_id=$client AND date='$datex' AND type='soins' LIMIT 1";
                        $r_acts = mysqli_query($link, $q_acts);
                        if ($r_acts && mysqli_num_rows($r_acts) > 0) $acts_exists = true;
                        if (!$acts_exists) $complete = false;

                        // Fever history check (indicator 35 or 36)
                        $hf_exists = false;
                        $q_hf = "SELECT indicator_id FROM evaluations_old WHERE client_id=$client AND date='$datex' AND indicator_id IN (35,36) LIMIT 1";
                        $r_hf = mysqli_query($link, $q_hf);
                        if ($r_hf && mysqli_num_rows($r_hf) > 0) $hf_exists = true;
                        if (!$hf_exists) $complete = false;

                        // New/Old check (indicator 2 or 3)
                        $no_exists = false;
                        $q_no = "SELECT indicator_id FROM evaluations_old WHERE client_id=$client AND date='$datex' AND indicator_id IN (2,3) LIMIT 1";
                        $r_no = mysqli_query($link, $q_no);
                        if ($r_no && mysqli_num_rows($r_no) > 0) $no_exists = true;
                        if (!$no_exists) $complete = false;

                        // Basic required fields (client, beneficiary, etc.)
                        foreach ($required_check_values as $val) {
                            if ($val === "" || $val === null) {
                                $complete = false;
                                break;
                            }
                        }

                        // Output completeness cell
                        if ($complete) {
                            echo "<td><span style='color:green;font-weight:bold;'>COMPLETE</span></td>";
                        } else {
                            echo "<td><span style='color:red;font-weight:bold;'>INCOMPLETE</span></td>";
                        }
                        /* ------------------ END COMPLETENESS CHECK ------------------ */

                        echo '</tr>';
                    }
                }
                ?>
            </tbody>
        </table>
        </center>
        <br />
        <script src="js/jquery.dataTables.min.js"></script>
        <script src="js/jquery-3.6.0.min.js"></script>
        <script>
            $(document).ready(function () {
                $('#reportConsTable').DataTable();
            });
        </script>
    </body>

    <script>
        $(document).ready(function () {
            $('#reportConsTable').DataTable({
                "pageLength": 25
            });
        });
