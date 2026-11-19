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
        <form action="client_services_pcmi_nc.php" method="POST" target="_blank">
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
                        echo '<th colspan="23">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
                    } else {
                        echo '<th style="text-align:center;" colspan="22">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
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
                <th>&nbsp;HOF ID</th>
                <th>&nbsp;Z/HZ/HD</th>
                <th>&nbsp;INSURANCE</th>
                <th>&nbsp;BENEFICIARY ID</th>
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
                <th>&nbsp;MUAC</th>
                <th>&nbsp;SYSTOLIC</th>
                <th>&nbsp;DIASTOLIC</th>
                <!-- <th>&nbsp;DIAGNOSIS</th> -->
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
              WHERE o.client_id = p.patient_id AND o.date BETWEEN '$p1' AND '$p2' AND (datediff(o.date,age) >=2160) order by o.date";
                }
                if ($color == 'opd_only') {
                    $med = "SELECT DISTINCT o.client_id,insurance,beneficiary,age,sex,tel,insurance_code,village,cellule,section,department_aff,famille,o.date,service 
              FROM orders o,patients p
              LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
              WHERE o.client_id = p.patient_id AND o.date BETWEEN '$p1' AND '$p2' AND (datediff(o.date,age) >= 2160) order by o.date";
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
                    if ($sexe == 1) {
                        echo '<td>MALE</td>';
                    } else {
                        echo '<td>FEMALE</td>';
                    }
                    // echo '<td>' . $sexe . '</td>';
                    echo '<td width="75">' . $dob . '</td>';
                    if ($years != 0 && $months >= 72) {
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
                    //     $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=7 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'opd_only') {
                    //     $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'white') {
                    //     $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=215 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                    // }
                    // if ($color == 'red') {
                    //     $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=222 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                    // }
                    // if ($color == 'yellow') {
                    //     $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=309 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS poids
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'poids'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";
                    }
                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['poids'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO POIDS</span>';
                    }
                    echo '</td>';
                    echo '<td width="75">';
                    if ($color == 'opd') {
                    //     $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=8 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'opd_only') {
                    //     $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND service=1 AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'white') {
                    //     $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=215 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                    // }
                    // if ($color == 'red') {
                    //     $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=222 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                    // }
                    // if ($color == 'yellow') {
                    //     $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=309 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS height
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'height'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";
                    }
                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['height'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO TAILLE</span>';
                    }
                    echo '</td>';
                    echo '<td width="75">';
                    if ($color == 'opd') {
                    //     $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=45 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'opd_only') {
                    //     $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'white') {
                    //     $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=215 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                    // }
                    // if ($color == 'red') {
                    //     $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=222 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                    // }
                    // if ($color == 'yellow') {
                    //     $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=309 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS tension
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'Heart Rate'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";
                    }
                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['tension'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO TENSION</span>';
                    }
                    echo '</td>';
                    echo '<td width="75">';
                    if ($color == 'opd') {
                    //     $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=38 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'opd_only') {
                    //     $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=38 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND service=1 AND evaluations_old.date='$datex'";
                    // }
                    // if ($color == 'white') {
                    //     $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=38 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                    // }
                    // if ($color == 'red') {
                    //     $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=38 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                    // }
                    // if ($color == 'yellow') {
                    //     $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=38 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS oxygene
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'oxygene'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";
                    }
                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['oxygene'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO Oxygen</span>';
                    }
                    echo '<td width="75">';
                    // $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS temperature
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'Temperature'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['temperature'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO TEMPERATURE</span>';
                    }

                    '</td>';
                    echo '</td>';
                    echo '<td width="75">';
                    // $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS muac
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'muac'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['muac'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO MUAC</span>';
                    }

                    '</td>';
                    echo '</td>';
                    echo '<td width="75">';
                    // $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS systolic
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'systolic'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['systolic'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO SYSTOLIC</span>';
                    }

                    '</td>';
                    echo '</td>';
                    echo '<td width="75">';
                    // $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=37 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                    $med = "SELECT vs.patient_id, DATE(vs.date) AS date, vs.value AS diastolic
                    FROM vital_sign vs
                    JOIN vital v ON vs.vital_id = v.vital_id
                    WHERE v.vital_name = 'Diastolic'
                    AND vs.date BETWEEN '$p1' AND '$p2'
                    AND vs.patient_id = $client
                    AND vs.date = '$datex'";

                    $retvalp = mysqli_query($link, $med);
                    if (!$retvalp) {
                        die('Could not get data5: ' . mysqli_error($link));
                    }
                    if (mysqli_num_rows($retvalp) > 0) {
                        while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                            echo $defrowpr['diastolic'] . '<br>';
                        }
                    } else {
                        echo '<span style="background-color:#f80;">NO DIASTOLIC</span>';
                    }

                    '</td>';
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
                        // $defper = "SELECT DISTINCT users.username FROM orders, users, evaluations_old WHERE evaluations_old.user_id = users.id AND orders.client_id=$client AND orders.date = '$datex' AND evaluations_old.client_id = orders.client_id ";
                        $defper = "SELECT DISTINCT diag_client.user,users.fullname FROM diag_client,users WHERE diag_client.date='$datex' AND diag_client.client_id=$client AND users.id=diag_client.user";
                        $retvalper = mysqli_query($link, $defper);
                        if (!$retvalper) { die('Could not get data4: ' . mysqli_error($link)); }
                        while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                            echo ' - ' . $defrowper['fullname'] . '<br>';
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
                    echo '<th colspan="22">&nbsp;</th>';
                } ?>
            </tr>
        </table>
    </center>
</body>

</html>