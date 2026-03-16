<?php
session_start();
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();

include(__DIR__ . '/link.php');

/*
|--------------------------------------------------------------------------
| Safe defaults
|--------------------------------------------------------------------------
*/
$id    = $_GET['client_id'] ?? $_POST['id'] ?? '';
$insu  = $_GET['insu'] ?? $_POST['insu'] ?? '';
$date  = $_GET['date'] ?? $_POST['date'] ?? date('Y-m-d');

$service = $_POST['service'] ?? '';
$p1      = $_POST['p1'] ?? date('Y-m-d');
$p2      = $_POST['p2'] ?? date('Y-m-d');
$color   = $_POST['color'] ?? 'opd_only';

/*
|--------------------------------------------------------------------------
| Optional: validate dates
|--------------------------------------------------------------------------
*/
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $p1)) {
    $p1 = date('Y-m-d');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $p2)) {
    $p2 = date('Y-m-d');
}
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="bootstrap/css/jquery.dataTables.min.css">

  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Client Services</title>
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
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
      content: 'OK';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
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
      border: 1px thin #BDF;
    }
  </style>
</head>

<body>
  <form action="client_servicesx.php" method="POST" target="_blank">
    <table bgcolor="#CCC">
      <tr>
        <td>
          <select class="form-control" style="width:150px;" name="service" required>
            <option value="">Select Service...</option>
            <option value="1" <?= $service == '1' ? 'selected' : '' ?>>OPD ADULTS</option>
            <option value="2" <?= $service == '2' ? 'selected' : '' ?>>CPN</option>
            <option value="3" <?= $service == '3' ? 'selected' : '' ?>>OPTHALMOLOGY</option>
            <option value="4" <?= $service == '4' ? 'selected' : '' ?>>PF</option>
            <option value="5" <?= $service == '5' ? 'selected' : '' ?>>MATERNITY</option>
            <option value="6" <?= $service == '6' ? 'selected' : '' ?>>ARV</option>
            <option value="8" <?= $service == '8' ? 'selected' : '' ?>>SURGERY</option>
            <option value="9" <?= $service == '9' ? 'selected' : '' ?>>DENTISTRY</option>
            <option value="10" <?= $service == '10' ? 'selected' : '' ?>>NCDs</option>
            <option value="11" <?= $service == '11' ? 'selected' : '' ?>>MENTAL HEALTH</option>
            <option value="12" <?= $service == '12' ? 'selected' : '' ?>>BABYL</option>
            <option value="13" <?= $service == '13' ? 'selected' : '' ?>>EMERGENCY</option>
            <option value="14" <?= $service == '14' ? 'selected' : '' ?>>ECHOGRAPHY</option>
            <option value="15" <?= $service == '15' ? 'selected' : '' ?>>PHYSIOTHERAPY</option>
          </select>
        </td>

        <input type="hidden" value="<?= htmlspecialchars($id) ?>" name="id" />
        <input type="hidden" value="<?= htmlspecialchars($insu) ?>" name="insu" />
        <input type="hidden" value="<?= htmlspecialchars($date) ?>" name="date" />
        <input type="hidden" value="opd_only" name="color" />

        <td>&nbsp;Period:&nbsp;&nbsp;From</td>
        <td>
          <input type="date" size="7" value="<?= htmlspecialchars($p1) ?>" name="p1">
          &nbsp;&nbsp;To
          <input type="date" size="7" value="<?= htmlspecialchars($p2) ?>" name="p2">
        </td>
        <td><button type="submit" class="button"><span>OK</span></button></td>
      </tr>
    </table>
  </form>

  <hr />

  <div class="p-2" style="overflow-y: scroll;">
    <?php if (!empty($service) && !empty($p1) && !empty($p2)) { ?>
    <table width="99%" border="1" id="serviceTable" class="display" cellspacing="0" cellpadding="0">
      <thead>
        <tr bgcolor="#AAD5FF">
          <th colspan="25">
            <center>From <i><u><?= htmlspecialchars($p1) ?></u></i>&nbsp; Au &nbsp;<i><u><?= htmlspecialchars($p2) ?></u></i></center>
          </th>
        </tr>
        <tr bgcolor="#CCCCCC">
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
          <th>&nbsp;COMPLAINTS</th>
          <th style="text-align:center;">&nbsp;DIAGNOSTICS</th>
          <th>&nbsp;MEDICINES</th>
          <th>&nbsp;EXAMS</th>
          <th>&nbsp;ACTS</th>
          <th>&nbsp;HISTORY <br> OF <br> FEVER</th>
          <th>&nbsp;New/Old Case</th>
          <th>&nbsp;CONSULTANT</th>
          <th>&nbsp;RECORDS</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $i = 0;
        $j = 0;
        $tot = 0;

        $med = "SELECT DISTINCT 
                  o.client_id,
                  i.insurance,
                  p.sector,
                  p.cellule,
                  p.village,
                  p.beneficiary,
                  p.sex,
                  p.age,
                  p.department_aff,
                  o.service,
                  o.date
                FROM orders o
                INNER JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.service='$service'
                  AND o.date BETWEEN '$p1' AND '$p2'
                ORDER BY o.date";

        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
            die('Could not get data: ' . mysqli_error($link));
        }

        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
            $i++;
            $client = $rowmed['client_id'];
            $ben = $rowmed['beneficiary'];
            $serv = $rowmed['service'];
            $sector = $rowmed['sector'];

            switch ($serv) {
                case "1": $service1 = 'OPD ADULTS'; break;
                case "2": $service1 = 'CPN'; break;
                case "3": $service1 = 'OPTHALMOLOGY'; break;
                case "4": $service1 = 'PF'; break;
                case "5": $service1 = 'Maternity'; break;
                case "6": $service1 = 'ARV'; break;
                case "7": $service1 = 'OPD KIDS'; break;
                case "8": $service1 = 'SURGERY'; break;
                case "9": $service1 = 'DENTISTRY'; break;
                case "10": $service1 = 'NCDs'; break;
                case "11": $service1 = 'MENTAL HEALTH'; break;
                case "12": $service1 = 'BABYL'; break;
                case "13": $service1 = 'EMERGENCY'; break;
                case "14": $service1 = 'ECHOGRAPHY'; break;
                case "15": $service1 = 'PHYSIOTHERAPY'; break;
                default: $service1 = '';
            }

            $dob = $rowmed['age'];
            $insur = $rowmed['insurance'] ?? '';
            $datex = $rowmed['date'];
            $agedate = $dob;
            $today = date('Y-m-d');
            $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
            $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
            $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

            $sexe = $rowmed['sex'];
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

            $village_id = $rowmed['village'];
            $cel = '';
            $vil = '';

            if ($i % 2 == 0) {
                echo '<tr bgcolor="#D9FFD9">';
            } else {
                echo '<tr>';
            }

            echo '<td style="padding-left:10px;">' . $i . '</td>';
            echo '<td style="padding-left:10px;">' . $client . '</td>';
            echo '<td style="padding-left:10px;">' . $ben . '</td>';

            echo '<td><b>';
            $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client 
                WHERE sectors_client.district_id = districts_client.district_id 
                AND sectors_client.sector_id = $sector");

            if (!$retval_las) {
                die('Could not get data: ' . mysqli_error($link));
            }

            while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                echo $rowlas['district'];
            }
            echo '</b></td>';

            echo '<td><b>';
            $retval_las = mysqli_query($link, "SELECT sector, district FROM sectors_client, districts_client 
                WHERE sectors_client.district_id = districts_client.district_id 
                AND sectors_client.sector_id = $sector");

            if (!$retval_las) {
                die('Could not get data: ' . mysqli_error($link));
            }

            while ($rowlas = mysqli_fetch_array($retval_las, MYSQLI_ASSOC)) {
                echo $rowlas['sector'];
            }
            echo '</b></td>';

            if (isset($dbh) && !empty($village_id)) {
                $chkStmt = $dbh->prepare("SELECT * FROM villages WHERE village_id = :vill");
                $chkStmt->bindParam(":vill", $village_id, PDO::PARAM_INT);
                if ($chkStmt->execute()) {
                    $result = $chkStmt->fetch(PDO::FETCH_ASSOC);
                    if ($result) {
                        $vil = $result['village'] ?? '';
                        $cell_id = $result['cell_id'] ?? '';
                        if (!empty($cell_id)) {
                            $ckStt = $dbh->prepare("SELECT * FROM cells_client WHERE cell_id = :cell");
                            $ckStt->bindParam(":cell", $cell_id, PDO::PARAM_INT);
                            if ($ckStt->execute()) {
                                $resultt = $ckStt->fetch(PDO::FETCH_ASSOC);
                                if ($resultt) {
                                    $cel = $resultt['cell'] ?? '';
                                }
                            }
                        }
                    }
                }
            }

            echo '<td>' . $cel . '</td>';
            echo '<td>' . $vil . '</td>';
            echo '<td>' . $sexe . '</td>';
            echo '<td width="75">' . $dob . '</td>';

            if ($years != 0 && $months >= 12) {
                echo '<td>' . $years . ' Years</td>';
            } elseif ($months != 0 && $months < 12) {
                echo '<td>' . $months . ' Months</td>';
            } elseif ($days != 0 && $days <= 31 && $months == 0) {
                echo '<td>' . $days . ' Days</td>';
            } else {
                echo '<td>-</td>';
            }

            echo '<td>' . $department . '</td>';

            echo '<td>';
            $query = "SELECT indicator_id 
                      FROM evaluations_old 
                      WHERE indicator_id IN (21, 22, 23, 24, 25) 
                        AND client_id = $client
                        AND date BETWEEN '$p1' AND '$p2'
                        AND date = '$datex'";
            $result = mysqli_query($link, $query);

            if ($result) {
                while ($row = mysqli_fetch_assoc($result)) {
                    switch ($row['indicator_id']) {
                        case 21: echo "A<br>"; break;
                        case 22: echo "H<br>"; break;
                        case 23: echo "R<br>"; break;
                        case 24: echo "C<br>"; break;
                        case 25: echo "D<br>"; break;
                        default: echo "No OutCome<br>"; break;
                    }
                }
            }
            echo '</td>';

            echo '<td>' . $insur . '</td>';
            echo '<td width="75">' . $datex . '</td>';
            echo '<td width="75">' . $service1 . '</td>';

            echo '<td width="75">';
            $med = "SELECT value 
                    FROM vital_sign
                    WHERE patient_id = $client 
                      AND vital_id = 29
                      AND date BETWEEN '$p1' AND '$p2'
                      AND date = '$datex'";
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
            echo '</td>';

            echo '<td width="75">';
            $medd = "SELECT DISTINCT
                        COALESCE(p1.plainte, p2.plainte, p3.plainte) AS plainte
                    FROM clientts ct
                    LEFT JOIN evaluations_old eo
                        ON ct.client_id = eo.client_id
                        AND eo.indicator_id = 9
                        AND eo.date = '$datex'
                    LEFT JOIN plaintes p1 ON eo.value = p1.id
                    LEFT JOIN cpns_2 cpn
                        ON cpn.client_id = ct.client_id
                        AND cpn.vitael_id = 9
                    LEFT JOIN plaintes p2 ON cpn.value = p2.id
                    LEFT JOIN vital_sign vs
                        ON vs.patient_id = ct.client_id
                        AND vs.vital_id = 9
                    LEFT JOIN plaintes p3 ON vs.value = p3.id
                    WHERE ct.client_id = '$client'
                      AND ct.date BETWEEN '$p1' AND '$p2'
                    ORDER BY plainte DESC";

            $retvalp = mysqli_query($link, $medd);
            if (!$retvalp) {
                die('Could not get data: ' . mysqli_error($link));
            }

            if (mysqli_num_rows($retvalp) > 0) {
                while ($row = mysqli_fetch_assoc($retvalp)) {
                    if (!empty($row['plainte'])) {
                        echo ' - ' . $row['plainte'] . '<br>';
                    }
                }
            } else {
                echo '<span style="background-color:#f80;">NO PLAINT</span>';
            }
            echo '</td>';

            echo '<td width="75">';
            $retvalmed1 = mysqli_query($link, "SELECT english,date 
                FROM diag_client,diags 
                WHERE diag_client.client_id ='$client' 
                  AND diag_client.diag_id=diags.id 
                  AND diag_client.date BETWEEN '$p1' AND '$p2'");
            if (!$retvalmed1) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                echo '- ' . $rowmed1['english'] . '<br>';
            }
            echo '</td>';

            echo '<td>';
            $defper = "SELECT * 
                       FROM orders,products 
                       WHERE orders.date BETWEEN '$p1' AND '$p2' 
                         AND orders.client_id=$client 
                         AND orders.item=products.prod_id 
                         AND orders.type='med' 
                         AND orders.date='$datex' 
                         AND orders.service='$serv' 
                       ORDER BY orders.item ASC";
            $retvalper = mysqli_query($link, $defper);
            if (!$retvalper) {
                die('Could not get data3: ' . mysqli_error($link));
            }
            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
            }
            echo '</td>';

            echo '<td>';
            $products = "SELECT * 
                         FROM orders,acts 
                         WHERE orders.item=acts.act_id 
                           AND client_id=$client 
                           AND orders.type='laboratoire' 
                           AND orders.date BETWEEN '$p1' AND '$p2' 
                           AND orders.date='$datex'";
            $retval = mysqli_query($link, $products);
            if (!$retval) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                $j++;
                $itm = $row['item'];
                $clts = $row['client_id'];

                echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                $pos = "SELECT pos_neg_result, comment, client_id, date 
                        FROM lab_results 
                        WHERE exam_id='$itm' AND client_id=$clts";
                $retval1 = mysqli_query($link, $pos);

                if (!$retval1) {
                    die('Could not get data: ' . mysqli_error($link));
                }

                $found = false;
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
                    echo '<b>(<font color="red">No results</font>)</b>';
                }
            }
            echo '</td>';

            echo '<td width="75">';
            $defper = "SELECT * 
                       FROM orders,acts 
                       WHERE orders.date='$datex' 
                         AND orders.client_id=$client 
                         AND orders.date BETWEEN '$p1' AND '$p2'
                         AND orders.item=acts.act_id 
                         AND orders.type='soins' 
                       ORDER BY item ASC";
            $retvalper = mysqli_query($link, $defper);
            if (!$retvalper) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
            }
            echo '</td>';

            echo '<td width="75">';
            $med = "SELECT * 
                    FROM evaluations_old 
                    WHERE client_id = $client 
                      AND date BETWEEN '$p1' AND '$p2' 
                      AND date='$datex'";
            $retvalp = mysqli_query($link, $med);
            if (!$retvalp) {
                die('Could not get data5: ' . mysqli_error($link));
            }
            if (mysqli_num_rows($retvalp) > 0) {
                while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                    if ($defrowpr['indicator_id'] == 35) echo ' - YES <br>';
                    if ($defrowpr['indicator_id'] == 36) echo ' - NO <br>';
                }
            }
            echo '</td>';

            echo '<td width="75">';
            $med = "SELECT * 
                    FROM evaluations_old 
                    WHERE client_id = $client 
                      AND date BETWEEN '$p1' AND '$p2' 
                      AND date='$datex'";
            $retvalp = mysqli_query($link, $med);
            if (!$retvalp) {
                die('Could not get data5: ' . mysqli_error($link));
            }
            if (mysqli_num_rows($retvalp) > 0) {
                while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                    if ($defrowpr['indicator_id'] == 2) echo ' - NC <br>';
                    if ($defrowpr['indicator_id'] == 3) echo ' - AC <br>';
                }
            } else {
                echo '<span style="background-color:#f80;">NO CASE</span>';
            }
            echo '</td>';

            echo '<td>';
            $defper = "SELECT DISTINCT diag_client.user, diags.french 
                       FROM orders,diag_client,diags 
                       WHERE diags.id=diag_client.diag_id 
                         AND diag_client.client_id=orders.client_id 
                         AND diag_client.date BETWEEN '$p1' AND '$p2' 
                         AND diag_client.date='$datex' 
                         AND orders.client_id=$client 
                         AND orders.service!='$serv' 
                       ORDER BY diags.french DESC";
            $retvalper = mysqli_query($link, $defper);
            if (!$retvalper) {
                die('Could not get data4: ' . mysqli_error($link));
            }
            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                echo ' - ' . $defrowper['user'] . '<br>';
            }
            echo '</td>';

            echo '<td><a href="histor.php?client=' . $client . '" target="_blank"><span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span></a></td>';
            echo '</tr>';
        }
        ?>
      </tbody>

      <tr bgcolor="#CCCCCC">
        <th colspan="7">&nbsp;</th>
        <th colspan="1">
          <?php
          $m = counting_sex($link, 'client_id', '1', $service, $p1, $p2);
          $f = counting_sex($link, 'client_id', '2', $service, $p1, $p2);
          $nsex = counting_sex($link, 'client_id', '', $service, $p1, $p2);
          $z = counting_zone($link, 'client_id', 'Z', $service, $p1, $p2);
          $oz = counting_zone($link, 'client_id', '', $service, $p1, $p2);
          $hz = counting_zone($link, 'client_id', 'HZ', $service, $p1, $p2);
          $hd = counting_zone($link, 'client_id', 'HD', $service, $p1, $p2);
          ?>
          M:<?= $m ?><br>
          F:<?= $f ?><br>
          n-S:<?= $nsex ?>
        </th>
        <th colspan="2">&nbsp;</th>
        <th colspan="1">
          Z:<?= $z ?><br>
          HZ:<?= $hz ?><br>
          HD:<?= $hd ?><br>
          n-Z:<?= $oz ?>
        </th>
        <th colspan="16">&nbsp;</th>
      </tr>
    </table>
    <?php } else { ?>
      <div class="alert alert-info">Please select a service and date range, then click OK.</div>
    <?php } ?>
  </div>

  <?php
  function counting_sex($link, $column, $sex, $service, $p1, $p2)
  {
      $compte = mysqli_query($link, "SELECT DISTINCT orders.$column, orders.date 
                                     FROM orders, patients 
                                     WHERE orders.client_id = patients.patient_id 
                                       AND orders.service='$service' 
                                       AND orders.date BETWEEN '$p1' AND '$p2' 
                                       AND sex = '$sex'");
      return mysqli_num_rows($compte);
  }

  function counting_zone($link, $column, $zoneValue, $service, $p1, $p2)
  {
      $result = mysqli_query($link, "SELECT DISTINCT orders.$column, orders.date 
                                     FROM orders, patients 
                                     WHERE orders.client_id = patients.patient_id 
                                       AND orders.service='$service' 
                                       AND orders.date BETWEEN '$p1' AND '$p2' 
                                       AND department_aff = '$zoneValue'");
      return mysqli_num_rows($result);
  }
  ?>

  <script src="js/jquery-3.6.0.min.js"></script>
  <script src="bootstrap/js/jquery.dataTables.min.js"></script>
  <script>
    $(document).ready(function() {
      $('#serviceTable').DataTable();
    });
  </script>
</body>
</html>