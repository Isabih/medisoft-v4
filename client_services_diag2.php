<?php
ini_set('memory_limit', '5000M');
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
    <style>
        .button {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            background-color: #096;
            color: #FFFFFF;
            text-align: center;
            font-size: 16px;
            padding: 10px;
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
            content: '»';
            position: absolute;
            opacity: 0;
            top: 0;
            right: -20px;
            transition: 0.5s;
        }

        .button:hover span {
            padding-right: 25px;
        }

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

        tr:hover {
            border: 2px solid #BDF;
        }

        td {
            padding-left: 10px;
        }
    </style>
</head>

<body>
    <form action="client_services_diag2.php" method="POST">
        <center>
            <table>
                <tr>
                    <!-- <td>   
   <select style="width:300px;" name="service">
   <option  value="">Select Service...</option>
   <option  value="1">OPD ADULTS</option>
   <!-- <option  value="7">PCME</option> --
   <option  value="2">CPN</option>
   <option  value="3">IPD</option>
   <option  value="4">PF</option>
   <option  value="5">MATERNITY</option>
   <option  value="6">ARV</option>
   <option  value="8">SURGERY</option>
   <option  value="9">DENTISTRY</option>
   <option  value="10">NCDs</option>
   <option  value="11">MENTAL HEALTH</option>
   </select>   
</td> -->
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

    <hr />
    <center>
        <table width="99%" border="1" cellspacing="0" cellpadding="0">
            <tr bgcolor="#AAD5FF">
                <?php
                error_reporting(E_ERROR | E_PARSE);
                include(__DIR__ . '/link.php');
                if (isset($_POST['p1']) && ($_POST['p2'])) {
                    $service = $_POST['service'];
                    $p1 = $_POST['p1'];
                    $p2 = $_POST['p2'];
                    echo '<th colspan="11">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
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
                <th>&nbsp;Z/HZ/HD</th>
                <th>&nbsp;DATE</th>
                <th>&nbsp;DIAGNOSIS</th>
                <th>&nbsp;COMPLAINTS</th>
                <th>&nbsp;CONSULTANT</th>
            </tr>
            <?php
            $i = 0;
            $j = 0;
            $tot = 0;
            $medz = "SELECT DISTINCT orders.patient_id,beneficiary,age,sex,department_aff,orders.date FROM orders,patients WHERE patients.patient_id=orders.patient_id AND orders.date BETWEEN '$p1' AND '$p2' ORDER BY orders.date ASC";
            $retvalmedz = mysqli_query($link, $medz);
            if (!$retvalmedz) {
                die('Could not get data1: ' . mysqli_error($link));
            }
            while ($rowmed = mysqli_fetch_array($retvalmedz, MYSQLI_ASSOC)) {
                $i++;
                $client = $rowmed['patient_id'];
                $ben = $rowmed['beneficiary'];
                $dob = $rowmed['age'];
                $datex = $rowmed['date'];
                $agedate = $dob;
                $today = $datex;
                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                $sexe = $rowmed['sex'];
                $department = $rowmed['department_aff'];
                // $user=$rowmed['user'];
                // $diag=$rowmedz['diagnostic'];
                // $plaintes=$rowmeds['comment'];

                if ($i % 2 == 0) {
                    echo '<tr bgcolor="#D9FFD9">';
                } else {
                    echo '<tr>';
                }
                echo '<td>' . $i . '</td>';
                echo '<td width="30">' . $client . '</td>';
                echo '<td>' . $ben . '</td>';
                echo '<td>' . $sexe . '</td>';
                echo '<td width="75">' . $agedate . '</td>';
                if ($years != 0 && $months >= 12) {
                    echo '<td>' . $years . ' Years</td>';
                }
                if ($months != 0 && $months < 12) {
                    echo '<td>' . $months . ' Months</td>';
                }
                if ($days != 0 && $days <= 31 && $months == 0) {
                    echo '<td>' . $days . ' Days</td>';
                }
                echo '<td width="75">' . $department . '</td>';
                echo '<td width="75">' . $datex . '</td>';
                echo '<td width="75">';
                $defper = "SELECT french FROM diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.date='$datex' AND diag_client.client_id=$client ORDER BY diags.french DESC ";
                $retvalper = mysqli_query($link, $defper);
                if (!$retvalper) {
                    die('Could not get data4: ' . mysqli_error($link));
                }
                if (mysqli_num_rows($retvalper) > 0) {
                    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                        echo ' - ' . $defrowper['french'] . '<br>';
                    }
                } else {
                    echo '<span style="background-color:#f02;">NO DIAGNOSIS</span>';
                }
                echo '</td>';
                echo '<td width="75">';
                $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date='$datex'";
                $retvalp = mysqli_query($link, $med);
                if (!$retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                }
                if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                        echo ' - ' . $defrowpr['comment'] . '<br>';
                    }
                } else {
                    echo '<span style="background-color:#f80;">NO PLAINTES</span>';
                }
                echo '</td>';
                echo '<td>';
                $meds = "SELECT fullname FROM orders,users WHERE orders.user=users.id AND client_id = $client AND date='$datex' AND type='consultation'";
                $retvalap = mysqli_query($link, $meds);
                if (!$retvalap) {
                    die('Could not get data5: ' . mysqli_error($link));
                }
                // if(mysqli_num_rows($retvalap)>0){
                while ($defrowpre = mysqli_fetch_array($retvalap, MYSQLI_ASSOC)) {
                    echo ' - ' . $defrowpre['fullname'] . '<br>';
                }
                //   }else{
                //   echo'<span style="background-color:#f80;">NO PLAINTES</span>';      
                // }
                echo '</td>';
                // }
            }
            ?>
            <tr bgcolor="#CCCCCC">
                <th colspan="11">&nbsp;</th>
            </tr>
        </table>
    </center>
</body>

</html>