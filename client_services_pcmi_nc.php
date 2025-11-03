<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
    }
}
$_SESSION['timeout'] = time();
/////////////////////
$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
?>
<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <link href="css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />

</head>

<body>
    <?php
    if (!empty($p1)) {
    } else { ?>
        <form action="client_services_pcmi_nc.php" method="POST">
            <center>
                <table>
                    <tr>
                        <td>
                            <select style="width:300px;" name="color">
                                <!-- <option  value="">Select Service...</option>   
   <option  value="white">PCIME | 2 Moths - 5 Years</option>
   <option  value="red">PCIME | 7 Days - 2 Months</option>
   <option  value="yellow">PCIME | 0 - 7 Days</option>   -->
                                <option value="opd">NCDS</option>
                            </select>
                        </td>
                        <input type="hidden" value="<?php echo $id; ?>" name="id" />
                        <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
                        <input type="hidden" value="<?php echo $date; ?>" name="date" />

                        <td>&nbsp;Periode:&nbsp;&nbsp;From</td>
                        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p1">
                            &nbsp;&nbsp;To
                            <input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="p2">
                        </td>
                        <td><button class="button"><span>OK</span></button></td>
                    </tr>
                </table>
            </center>
        </form>
    <?php } ?>
    <hr />
    <center>
        <table width="99%" border="1" cellspacing="0" cellpadding="0">
            <tr bgcolor="#AAD5FF">
                <?php
                error_reporting(E_ERROR | E_PARSE);
                include(__DIR__ . '/link.php');
                if (isset($_POST['p1']) && ($_POST['p2'])) {
                    $service = 7;
                    $color = $_POST['color'];
                    $p1 = $_POST['p1'];
                    $p2 = $_POST['p2'];
                    if ($color == 'white') {
                        echo '<th colspan="21">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
                    } else {
                        echo '<th style="text-align:center;" colspan="20">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
                    }
                }
                ?>
            </tr>
            <tr bgcolor="#CCCCCC">
                <th>No</th>
                <th>&nbsp;CID</th>
                <th>&nbsp;BENEFICIARY</th>
                <th>&nbsp;SEX</th>
                <th>&nbsp;D.O.B</th>
                <th>&nbsp;AGE</th>
                <th>&nbsp;TELEPHONE</th>
                <!--  -->
                <th>&nbsp;ID</th>
                <th>&nbsp;Z/HZ/HD</th>
                <th>&nbsp;INSURANCE</th>
                <th>&nbsp;ID</th>
                <th>&nbsp;DATE</th>
                <th>&nbsp;SERVICE</th>
                <?php if ($color == 'white') { ?>
                    <th>&nbsp;MUAC</th>
                <?php } ?>
                <th>&nbsp;POIDS</th>
                <th>&nbsp;TAILLE</th>
                <th>&nbsp;TENSION</th>
                <th>&nbsp;OXYGEN</th>
                <th>&nbsp;TEMPERATURE</th>
                <th>&nbsp;PLAINTES</th>
                <!-- <th>&nbsp;MEDICINES</th>   -->
                <!-- <th>&nbsp;EXAMS</th>   -->
                <th>&nbsp;CONSULTANT</th>
            </tr>
            <?php
            $i = 0;
            $j = 0;
            $tot = 0;
            if (isset($p1) && isset($p2)) {
                // if($color=='white'){
                //   $med = "SELECT DISTINCT orders.client_id,insurance,beneficiary,age,sex,department_aff,orders.date,service FROM orders,patients WHERE orders.client_id = patients.patient_id AND orders.service=7 AND orders.date BETWEEN '$p1' AND '$p2' AND (datediff(orders.date,age) > 60 AND datediff(orders.date,age) <= 1825) order by orders.date";
                // }
                // if($color=='red'){
                //   $med = "SELECT DISTINCT orders.client_id,insurance,beneficiary,age,sex,department_aff,orders.date,service FROM orders,patients WHERE orders.client_id = patients.patient_id AND orders.service=7 AND orders.date BETWEEN '$p1' AND '$p2' AND (datediff(orders.date,age) > 7 AND datediff(orders.date,age) <= 60) order by orders.date";
                // }					
                // if($color=='yellow'){
                //   $med = "SELECT DISTINCT orders.client_id,insurance,beneficiary,age,sex,department_aff,orders.date,service FROM orders,patients WHERE orders.client_id = patients.patient_id AND orders.service=7 AND orders.date BETWEEN '$p1' AND '$p2' AND (datediff(orders.date,age) <= 7) order by orders.date";
                // }
                if ($color == 'opd') {
                    $med = "SELECT DISTINCT o.client_id,i.insurance,beneficiary,age,sex,tel,insurance_code,village,cellule,section,department_aff, famille,o.date,service 
              FROM orders o,patients p
              LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
              WHERE o.client_id = p.patient_id AND o.date BETWEEN '$p1' AND '$p2' AND (datediff(o.date,age) >=12783.8) order by o.date";
                }
                if ($color == 'opd_only') {
                    $med = "SELECT DISTINCT o.client_id,insurance,beneficiary,age,sex,tel,insurance_code,village,cellule,section,department_aff,famille,o.date,service 
              FROM orders o,patients p
              LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
              WHERE o.client_id = p.patient_id AND o.date BETWEEN '$p1' AND '$p2' AND (datediff(o.date,age) >= 12783.8) order by o.date";
                }

                $retvalmed = mysqli_query($link, $med);
                if (!$retvalmed) {
                    die('Could not get data1: ' . mysqli_error($link));
                }
                while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                    $i++;
                    $client = $rowmed['client_id'];
                    $ben = $rowmed['beneficiary'];
                    $dob = $rowmed['age'];
                    $police = $rowmed['police'];
                    $tel = $rowmed['tel'];
                    $famille = $rowmed['famille'];
                    $id = $rowmed['insurance_code'];
                    $insu = $rowmed['insurance'];
                    $serv = $rowmed['service'];
                    switch ($serv) {
                        case "1":
                            $service1 = 'OPD ADULTS';
                            break;
                        case "2":
                            $service1 = 'CPN';
                            break;
                        case "3":
                            $service1 = 'IPD';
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
                        default:
                        //echo "No Insurance";
                    }
                    $agedate = $dob;
                    // $age=strtotime($agedate);
                    $today = date('Y-m-d');
                    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                    $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                    $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                    $sexe = $rowmed['sex'];
                    if ($insu !== 'MUSA') {
                        $department = 'Z';
                    } else {
                        $department = $rowmed['department_aff'];
                    }
                    $datex = $rowmed['date'];
                    //echo '<tr>
                    if ($i % 2 == 0)
                        echo '<tr bgcolor="#D9FFD9">';
                    else
                        echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td width="30">' . $client . '</td>';
                    echo '<td>' . $ben . '</td>';
                    echo '<td>' . $sexe . '</td>';
                    echo '<td width="75">' . $dob . '</td>';
                    if ($years != 0 && $months >= 420) {
                        echo '<td>' . $years . ' Years</td>';
                    } else {
                        echo '<td>' . '</td>';
                    }
                    if ($months != 0 && $months < 12) {
                        echo '<td>' . $months . ' Months</td>';
                    }
                    if ($days != 0 && $days <= 31 && $months == 0) {
                        echo '<td>' . $days . ' Days</td>';
                    }

                    // echo'<td>'.$police.'</td>';
                    echo '<td>' . $tel . '</td>';
                    echo '<td>' . $id . ' &nbsp; </td>';
                    echo '<td>' . $department . '</td>';
                    echo '<td>' . $insu . '</td>';
                    echo '<td>' . $famille . ' &nbsp; </td>';
                    echo '<td width="75">' . $datex . '</td>';
                    echo '<td width="75">' . $service1 . '</td>';
                    if ($color == 'white') {
                        echo '<td>';
                        $medd = "SELECT value FROM evaluations WHERE evaluations.client_id = $client AND pcmid=75 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                        $retvalp = mysqli_query($link, $medd);
                        if (!$retvalp) {
                            die('Could not get data5: ' . mysqli_error($link));
                        }
                        if (mysqli_num_rows($retvalp) > 0) {
                            while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                                echo ' - ' . $defrowpr['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO MUAC</span>';
                        }
                        echo '</td>';
                    }
                    echo '<td width="75">';

                    if ($color == 'opd') {
                        $med = "SELECT value FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 7 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'opd_only') {
                        $med = "SELECT comment FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 9 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'white') {
                        $med = "SELECT comment FROM evaluations 
            WHERE evaluations.client_id = $client 
            AND pcmid = 215 
            AND evaluations.date BETWEEN '$p1' AND '$p2' 
            AND evaluations.date = '$datex'";
                    }
                    if ($color == 'red') {
                        $med = "SELECT comment FROM evaluations_red 
            WHERE evaluations_red.client_id = $client 
            AND pcmid = 222 
            AND evaluations_red.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_red.date = '$datex'";
                    }
                    if ($color == 'yellow') {
                        $med = "SELECT comment FROM evaluations_yellow 
            WHERE evaluations_yellow.client_id = $client 
            AND pcmid = 309 
            AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_yellow.date = '$datex'";
                    }

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo ' * ' . $defrowpr['value'] . '<br>';
                        }
                    } else {
                        // If no POIDS found in evaluations, check vital signs
                        if ($serv == 10) {
                            $vital_sql = "SELECT value FROM ncds 
                      WHERE ncds.client_id = $client 
                      AND vitael_id = 3 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                        } else {
                            $vital_sql = "SELECT value FROM vital_sign 
                      WHERE vital_sign.patient_id = $client 
                      AND vital_id = 3 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                        }

                        $vital_res = mysqli_query($link, $vital_sql);
                        if (!$vital_res) {
                            die('Could not get vital data: ' . mysqli_error($link));
                        }

                        if (mysqli_num_rows($vital_res) > 0) {
                            while ($vital_row = mysqli_fetch_array($vital_res, MYSQLI_ASSOC)) {
                                echo ' * ' . $vital_row['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO POIDS</span>';
                        }
                    }

                    echo '</td>';

                    echo '<td width="75">';

                    if ($color == 'opd') {
                        $med = "SELECT value FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 8 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'opd_only') {
                        $med = "SELECT comment FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 9 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND service = 1 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'white') {
                        $med = "SELECT comment FROM evaluations 
            WHERE evaluations.client_id = $client 
            AND pcmid = 215 
            AND evaluations.date BETWEEN '$p1' AND '$p2' 
            AND evaluations.date = '$datex'";
                    }
                    if ($color == 'red') {
                        $med = "SELECT comment FROM evaluations_red 
            WHERE evaluations_red.client_id = $client 
            AND pcmid = 222 
            AND evaluations_red.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_red.date = '$datex'";
                    }
                    if ($color == 'yellow') {
                        $med = "SELECT comment FROM evaluations_yellow 
            WHERE evaluations_yellow.client_id = $client 
            AND pcmid = 309 
            AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_yellow.date = '$datex'";
                    }

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo ' * ' . $defrowpr['value'] . '<br>';
                        }
                    } else {
                        // If no TAILLE found in evaluations, check vital signs
                        if ($serv == 10) {
                            $vital_sql = "SELECT value FROM ncds 
                      WHERE ncds.client_id = $client 
                      AND vitael_id = 2 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                        } else {
                            $vital_sql = "SELECT value FROM vital_sign 
                      WHERE vital_sign.patient_id = $client 
                      AND vital_id = 2 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                        }

                        $vital_res = mysqli_query($link, $vital_sql);
                        if (!$vital_res) {
                            die('Could not get vital data: ' . mysqli_error($link));
                        }

                        if (mysqli_num_rows($vital_res) > 0) {
                            while ($vital_row = mysqli_fetch_array($vital_res, MYSQLI_ASSOC)) {
                                echo ' * ' . $vital_row['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO TAILLE</span>';
                        }
                    }

                    echo '</td>';

                    echo '<td width="75">';

                    if ($color == 'opd') {
                        $med = "SELECT comment FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 45 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'opd_only') {
                        $med = "SELECT comment FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 9 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'white') {
                        $med = "SELECT comment FROM evaluations 
            WHERE evaluations.client_id = $client 
            AND pcmid = 215 
            AND evaluations.date BETWEEN '$p1' AND '$p2' 
            AND evaluations.date = '$datex'";
                    }
                    if ($color == 'red') {
                        $med = "SELECT comment FROM evaluations_red 
            WHERE evaluations_red.client_id = $client 
            AND pcmid = 222 
            AND evaluations_red.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_red.date = '$datex'";
                    }
                    if ($color == 'yellow') {
                        $med = "SELECT comment FROM evaluations_yellow 
            WHERE evaluations_yellow.client_id = $client 
            AND pcmid = 309 
            AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_yellow.date = '$datex'";
                    }

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo ' * ' . $defrowpr['comment'] . '<br>';
                        }
                    } else {
                        // No tension data in evaluations, check vital tables for systolic/diastolic
                        if ($serv == 10) {
                            $vital_sys = "SELECT value FROM ncds 
                      WHERE ncds.client_id = $client 
                      AND vitael_id = 11 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                            $vital_dia = "SELECT value FROM ncds 
                      WHERE ncds.client_id = $client 
                      AND vitael_id = 12 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                        } else {
                            $vital_sys = "SELECT value FROM vital_sign 
                      WHERE vital_sign.patient_id = $client 
                      AND vital_id = 11 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                            $vital_dia = "SELECT value FROM vital_sign 
                      WHERE vital_sign.patient_id = $client 
                      AND vital_id = 12 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                        }

                        $res_sys = mysqli_query($link, $vital_sys);
                        $res_dia = mysqli_query($link, $vital_dia);

                        if (!$res_sys || !$res_dia) {
                            die('Could not get vital data: ' . mysqli_error($link));
                        }

                        $sys_val = '';
                        $dia_val = '';

                        if (mysqli_num_rows($res_sys) > 0) {
                            $row_sys = mysqli_fetch_array($res_sys, MYSQLI_ASSOC);
                            $sys_val = $row_sys['value'];
                        }

                        if (mysqli_num_rows($res_dia) > 0) {
                            $row_dia = mysqli_fetch_array($res_dia, MYSQLI_ASSOC);
                            $dia_val = $row_dia['value'];
                        }

                        if ($sys_val != '' || $dia_val != '') {
                            echo ' * ' . $sys_val . '/' . $dia_val . '<br>';
                        } else {
                            echo '<span style="background-color:#f80;">NO TENSION</span>';
                        }
                    }

                    echo '</td>';

                    echo '<td width="75">';

                    if ($color == 'opd') {
                        $med = "SELECT value FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 38 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'opd_only') {
                        $med = "SELECT comment FROM evaluations_old 
            WHERE evaluations_old.client_id = $client 
            AND indicator_id = 38 
            AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
            AND service = 1 
            AND evaluations_old.date = '$datex'";
                    }
                    if ($color == 'white') {
                        $med = "SELECT comment FROM evaluations 
            WHERE evaluations.client_id = $client 
            AND pcmid = 38 
            AND evaluations.date BETWEEN '$p1' AND '$p2' 
            AND evaluations.date = '$datex'";
                    }
                    if ($color == 'red') {
                        $med = "SELECT comment FROM evaluations_red 
            WHERE evaluations_red.client_id = $client 
            AND pcmid = 38 
            AND evaluations_red.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_red.date = '$datex'";
                    }
                    if ($color == 'yellow') {
                        $med = "SELECT comment FROM evaluations_yellow 
            WHERE evaluations_yellow.client_id = $client 
            AND pcmid = 38 
            AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' 
            AND evaluations_yellow.date = '$datex'";
                    }

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo ' * ' . $defrowpr['value'] . '<br>';
                        }
                    } else {
                        // If no Oxygen found in evaluations, check vital signs
                        if ($serv == 10) {
                            $vital_sql = "SELECT value FROM ncds 
                      WHERE ncds.client_id = $client 
                      AND vitael_id = 20 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                        } else {
                            $vital_sql = "SELECT value FROM vital_sign 
                      WHERE vital_sign.patient_id = $client 
                      AND vital_id = 20 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                        }

                        $vital_res = mysqli_query($link, $vital_sql);
                        if (!$vital_res) {
                            die('Could not get vital data: ' . mysqli_error($link));
                        }

                        if (mysqli_num_rows($vital_res) > 0) {
                            while ($vital_row = mysqli_fetch_array($vital_res, MYSQLI_ASSOC)) {
                                echo ' * ' . $vital_row['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO Oxygen</span>';
                        }
                    }

                    echo '</td>';

                    echo '<td width="75">';

                    // Check temperature in evaluations_old
                    $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client 
        AND indicator_id = 37 
        AND evaluations_old.date BETWEEN '$p1' AND '$p2' 
        AND evaluations_old.date = '$datex'";

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo ' * ' . $defrowpr['value'] . '<br>';
                        }
                    } else {
                        // If NO temperature found, check vital signs depending on service type
                        if ($serv == 10) {
                            $vital_sql = "SELECT value FROM ncds WHERE ncds.client_id = $client 
                      AND vitael_id = 29 
                      AND ncds.date BETWEEN '$p1' AND '$p2' 
                      AND ncds.date = '$datex'";
                        } else {
                            $vital_sql = "SELECT value FROM vital_sign WHERE vital_sign.patient_id = $client 
                      AND vital_id = 29 
                      AND vital_sign.date BETWEEN '$p1' AND '$p2' 
                      AND vital_sign.date = '$datex'";
                        }

                        $vital_res = mysqli_query($link, $vital_sql);
                        if (!$vital_res) {
                            die('Could not get vital data: ' . mysqli_error($link));
                        }

                        if (mysqli_num_rows($vital_res) > 0) {
                            while ($vital_row = mysqli_fetch_array($vital_res, MYSQLI_ASSOC)) {
                                echo ' * ' . $vital_row['value'] . '<br>';
                            }
                        } else {
                            echo '<span style="background-color:#f80;">NO TEMPERATURE</span>';
                        }
                    }

                    echo '</td>';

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
                    echo '</td>';
                    // echo'<td>';
                    // if($color=='opd'){
                    //   $defper = "SELECT DISTINCT diagnostic FROM orders,diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$service' ORDER BY diagnostic.diagnostic DESC ";
                    // }elseif($color=='opd_only'){
                    //   $defper = "SELECT DISTINCT diagnostic FROM orders,diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$serv' ORDER BY diagnostic.diagnostic DESC ";
                    // }else{
                    //   $defper = "SELECT DISTINCT diagnostic FROM orders,diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$service' ORDER BY diagnostic.diagnostic DESC ";      
                    // }
                    //                             $retvalper = mysqli_query($link,$defper);
                    //                             if(! $retvalper )
                    //                                {    die('Could not get data2: ' . mysqli_error($link));     }                         
                    //                                  while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                    //                                           {  echo ' - '.$defrowper['diagnostic'].'<br>';   }
                    // echo '</td>';
                    // echo'<td>';
                    // if($color=='opd'){
                    //   $defper="SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                    // }elseif($color=='opd_only'){
                    //   $defper="SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                    // }else{
                    //   $defper="SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
                    // }
                    //                             $retvalper = mysqli_query($link,$defper);
                    //                             if(! $retvalper ){   die('Could not get data3: ' . mysqli_error($link));     }                         
                    //                                   while($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC))
                    //                                           { echo ' - '.$defrowper['description'].' --- (Qtty ='.$defrowper['quantity'].')<br>'; }
                    // echo '</td>';	  
                    // echo '<td>';		       
                    //     $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2' AND orders.date='$datex'";
                    //           $retval = mysqli_query($link,$products);
                    //           if(! $retval )
                    //           { die('Could not get data: ' . mysqli_error($link));  }    
                    //           while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                    //           {
                    //           $j++;
                    // 	        $itm=$row['item'];         
                    // 	        echo'<div style=" border-bottom:1px solid #000;"><b>&nbsp;- '.$row['act'].'</b>';     
            
                    // 	        $pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$client' ";
                    //           $retval1 = mysqli_query($link,$pos);
                    //           if(! $retval1 )
                    //           {  die('Could not get data: ' . mysqli_error($link)); }    
                    //           while($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC))
                    //           {
                    //           $azm=$rowp['pos_neg_result'];			 
                    //           $azc=$rowp['comment'];			 
                    //           }
                    //             if($azm==1){
                    //               echo'<b>(<font color="red">Positive</font>)</b></div>';
                    //               '</b><br>';				 				  
                    //             }elseif($azm==3){
                    //               echo'<b>(<font color="green">Negative</font>)</b></div>';
                    //               '</b><br>';	
                    //             }else{
                    //               echo'<b>(<font color="blue">'.$azc.'</font>)</b></div>';
                    //               '</b><br>';	
                    //             }
                    //            // echo'<br>';			 				  
                    //           }             
            
                    // echo'</td>';                  
                    echo '<td>';
                    // if ($color == 'opd') {
                    //   $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$service' ORDER BY diags.english DESC ";
                    // } elseif ($color == 'opd_only') {
                    //   $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$serv' ORDER BY diagnostic.diagnostic DESC ";
                    // } else {
                    //   $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$service' ORDER BY diagnostic.diagnostic DESC ";
                    // }
                    // $retvalper = mysqli_query($link, $defper);
                    // if (!$retvalper) {
                    //   die('Could not get data4: ' . mysqli_error($link));
                    // }
                    // while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    //   echo ' - ' . $defrowper['user'] . '<br>';
                    // }
                    if ($color == 'opd') {
                        $defper = "SELECT DISTINCT users.username FROM orders, users, evaluations_old WHERE evaluations_old.user_id = users.id AND orders.client_id=$client AND orders.date = '$datex' AND evaluations_old.client_id = orders.client_id ";
                        $retvalper = mysqli_query($link, $defper);
                        if (!$retvalper) {
                            die('Could not get data4: ' . mysqli_error($link));
                        }
                        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            echo ' - ' . $defrowper['username'] . '<br>';
                        }
                    }
                    echo '</td>';
                    // echo'<td><a href="histor.php?client='.$client.'" target="_blank"><span class="button" style="height:10px;padding-top:1px;">RECORDS</span></a></td>';		       		
                    //echo'<td>'.$servic.'</td></tr>';
                }
            }
            ?>
            <tr bgcolor="#CCCCCC">
                <?php if ($color == 'white') { ?>
                    <th colspan="16">&nbsp;</th>
                <?php } else {
                    echo '<th colspan="19">&nbsp;</th>';
                } ?>
            </tr>
        </table>
    </center>
</body>

</html>