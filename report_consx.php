<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/jquery.dataTables.min.css">
    <link href="bootstrap/css/jquery.dataTables.min.css">


    <marquee behavior="slide" direction="left" scrollamount="3">
        <title>.::DIAGNOSTIC/EXAM REPORT::.</title>
    </marquee>
    <link href="dist/css/style.min.css" rel="stylesheet">
    <style>
        .button {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            background-color: #069;
            color: #FFFFFF;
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
        }

        input,
        select {
            border: 1px solid #069;
            height: 22px;
            padding-left: 30px;
            font-size: 16px;
        }
    </style>
    <?php
    include(__DIR__ . '/link.php');
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }
    ?>
</head>

<body style="overflow:auto;">
    <h3> Diagnostic par utilisateur</h3>
    <table width="0" bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
        cellpadding="0">
        <form action="report_consx.php" method="post">
            <tr>
                <td>
                    <?php
                    $products = "SELECT DISTINCT user,fullname  FROM orders,users WHERE orders.user=users.id  ORDER BY orders.user ASC  ";
                    echo '<select class="form-control" style="width:200px;" name="user">';
                    $retval = mysqli_query($link, $products);
                    if (!$retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        echo '<option  value="' . $row['user'] . '">' . $row['fullname'] . '</option>';
                    }
                    echo '</select>';
                    ?>
                </td>
                <td>&nbsp;Period:&nbsp;&nbsp; From&nbsp;</td>
                <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>"
                        name="p1">&nbsp;&nbsp;To&nbsp;<input type="date" size="10" value="<?php echo date('Y-m-d') ?>"
                        name="p2"></td>
                <td><button class="button"><span>OK</span></button></td>
            </tr>
        </form>
    </table>
    <hr />
    <center>
        <table width="99%" border="1" id="reportConsTable" class="display">
            <thead>
                <tr bgcolor="#AAD5FF">
                    <?php
                    error_reporting(E_ERROR | E_PARSE);
                    if (isset($_POST['p1']) && ($_POST['p2'])) {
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
                    if (!$retvalmed) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                        $i++;
                        $client = $rowmed['client_id'];
                        $ben = $rowmed['beneficiary'];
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

                            $medd = "SELECT DISTINCT plaintes.plainte FROM evaluations_old, plaintes WHERE evaluations_old.indicator_id=9 AND evaluations_old.value=plaintes.id AND evaluations_old.date='$datex' AND evaluations_old.client_id='$client' AND evaluations_old.date BETWEEN $p1 AND $p2 ORDER BY plaintes.plainte DESC'";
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
                        echo '<td width="75">';

                        $medd = "SELECT DISTINCT plaintes.plainte FROM evaluations_old, plaintes WHERE evaluations_old.indicator_id=9 AND evaluations_old.value=plaintes.id AND evaluations_old.date='$datex' AND evaluations_old.client_id='$client' AND evaluations_old.date BETWEEN '$p1' AND '$p2' ORDER BY plaintes.plainte DESC";
                        $retvalp = mysqli_query($link, $medd);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                echo ' - ' . $defrowpr['plainte'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO MUAC</span>';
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
                        echo '<td>';
                        if ($color == 'opd') {
                            $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date BETWEEN '$p1' AND '$p2'");

                            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                        } elseif ($color == 'opd_only') {
                            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                        } else {
                            $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
                        }
                        $retvalper = mysqli_query($link, $defper);
                        if (!$retvalper) {
                            die('Could not get data3: ' . mysqli_error($link));
                        }
                        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                        }
                        echo '</td>';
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
                        echo '<td>';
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

</html>