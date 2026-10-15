<?php
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Dashboard - Home</title>
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <script src="../bootstrap/js/jquery.min.js"></script>
    <script src="../bootstrap/js/bootstrap.min.js"></script>
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../css/sidenav-home.css">
    <link rel="stylesheet" href="../css/sidemenu.css">
    <link rel="stylesheet" href="../css/reporting.css">

    <style>
    body {
        margin: 0;
        padding: 0;
        background-image: url('../img/31.jpg');
        background-size: cover;
        background-attachment: fixed;
        font-family: 'Arial', sans-serif;
    }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>

<body>
    <?php include "sections/sidenav.html"; ?>
    <div class="container-fluid">
        <div class="container">
            <!-- header section -->
            <?php
      require "../link.php";
      require "../php/reports-header.php";
      require "php/manage_weekly.php";
      require "sections/manage_weekly.php";
      createHeaderDash('home', 'Client\'s records', '');
      $hc = hc($link);
      ?>
            <!-- header section end -->

            <!-- form content -->
            <div class="row">
                <div class="col-md-6 p-3">
                    <fieldset>
                        <legend>Period</legend>
                        <form action="" method="post">
                            <div class="d-flex">
                                <div class="mx-2">
                                    <label for="start_date">Service</label>
                                    <select class="form-control" style="width:150px;" name="service" required>
                                        <option value="">Select Service...</option>
                                        <option value="1">OPD ADULTS</option>
                                        <option value="2">CPN</option>
                                        <option value="3">IPD</option>
                                        <option value="4">PF</option>
                                        <option value="5">MATERNITY</option>
                                        <option value="6">ARV</option>
                                        <option value="8">SURGERY</option>
                                        <option value="9">DENTISTRY</option>
                                        <option value="10">NCDs</option>
                                        <option value="11">MENTAL HEALTH</option>
                                        <option value="12">BABYL</option>
                                        <option value="13">OPHTALMOLOGY</option>
                                        <option value="14">ULTRA-SOUND</option>
                                        <option value="15">PHYSIOTHERAPY</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="from">From</label>
                                    <input class="form-control" type="date" id="from" name="p1"
                                        value="<?= date('Y-m-d') ?>">
                                </div>
                                <div>
                                    <label for="to">To</label>
                                    <input class="form-control mx-2" type="date" id="to" name="p2"
                                        value="<?= date('Y-m-d') ?>">
                                </div>
                                <div>
                                    <label for="btn">&nbsp;</label>
                                    <button id="btn" class="form-control mx-4 btn btn-info">OK</button>
                                </div>
                            </div>
                        </form>
                    </fieldset>
                </div>
                <div class="col-md-5 p-3">
                    <fieldset>
                        <legend>File Download</legend>
                        <!-- <form action="" method="post"> -->
                        <div class="d-flex">
                            <div class="mx-4">
                                <label for="btn">&nbsp;</label>
                                <button id="btn" class="form-control mx-4 btn btn-info">Download PDF</button>
                            </div>
                            <div class="mx-4">
                                <label for="btn">&nbsp;</label>
                                <button id="btn" class="form-control mx-4 btn btn-info">Download Excel</button>
                            </div>
                        </div>
                        <!-- </form> -->
                    </fieldset>
                </div>
            </div>
            <div class="row" style="overflow: auto;">
                <div class="col-md-12 m-1">
                    <center>
                        <?php
            error_reporting(E_ERROR | E_PARSE);
            include(__DIR__ . '/link.php');
            if (isset($_POST['p1']) && ($_POST['p2'])) {
              $service = $_POST['service'];
              $p1 = $_POST['p1'];
              $p2 = $_POST['p2'];
            }
            ?>
                        <table class="m-1" width="99%" border="1" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#AAD5FF">
                                <th colspan="22">
                                    <center>From <i><u><?= $p1 ?></u></i>&nbsp; Au &nbsp;<i><u><?= $p2 ?></u></i>
                                </th>
                            </tr>
                            <tr bgcolor="#CCCCCC">
                                <th>No</th>
                                <th>&nbsp;CLIENT ID</th>
                                <th>&nbsp;BENEFICIARY</th>
                                <th>&nbsp;CELL</th>
                                <th>&nbsp;VILLAGE</th>
                                <th>&nbsp;SEX&nbsp;&nbsp;&nbsp;</th>
                                <th>&nbsp;D.O.B</th>
                                <th>&nbsp;AGE</th>
                                <th>&nbsp;Z/HZ/HD</th>
                                <th>&nbsp;INSURANCE</th>
                                <th>&nbsp;OUTCOME <br> [A,H,R,C,D]</th>
                                <th>&nbsp;DATE</th>
                                <th>&nbsp;SERVICE</th>
                                <th>&nbsp;COMPLAINTS</th>
                                <th style="text-align:center;">&nbsp;DIAGNOSTICS</th>
                                <th style="text-align:center;">&nbsp;SECOND DIAGNOSTICS</th>
                                <th style="text-align:center;">&nbsp;MEDICAL ACTS</th>
                                <th>&nbsp;MEDICINES</th>
                                <th>&nbsp;EXAMS</th>
                                <th>&nbsp;New/Old Case</th>
                                <th>&nbsp;CONSULTANT</th>
                                <th>&nbsp;RECORDS</th>
                            </tr>
                            <?php
              $i = 0;
              $j = 0;
              $tot = 0;
              $med = "SELECT DISTINCT 
    o.client_id,
    i.insurance,
    p.cellule,
    p.village,
    p.beneficiary,
    p.sex,
    p.age,
    p.department_aff,
    o.service,
    o.date
FROM orders o
LEFT JOIN patients p 
    ON o.client_id = p.patient_id
LEFT JOIN insurance_patients ip 
    ON p.insurance_id = ip.id
LEFT JOIN insurances i 
    ON ip.insu_id = i.id
WHERE o.service = '$service'
  AND o.date BETWEEN '$p1' AND '$p2'
ORDER BY o.date;
";
              $retvalmed = mysqli_query($link, $med);
              if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $client = $rowmed['client_id'];
                $ben = $rowmed['beneficiary'];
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
                  case "13":
                    $service1 = 'OPHTALMOLOGY';
                    break;
                  case "14":
                    $service1 = 'ULTRA-SOUND';
                    break;
                  case "15":
                    $service1 = 'PHYSIOTHERAPY';
                    break;
                  default:
                    //echo "No Insurance";
                }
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
                if ($insur !== 'MUSA') {
                  $department = '';
                } else {
                  $department = $rowmed['department_aff'];
                }
                $datex = $rowmed['date'];
                $village_id = $rowmed['village'];
                //echo '<tr>
                if ($i % 2 == 0)
                  echo '<tr bgcolor="#D9FFD9">';
                else
                  echo '<tr>';
                echo '<td style="padding-left:10px;">' . $i . '</td>';
                echo '<td style="padding-left:10px;">' . $client . '</td>';
                echo '<td style="padding-left:10px;">' . $ben . '</td>';
                ///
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
                echo '<td>' . $insur . '</td>';
                echo '<td>';

                $pos = "SELECT indicator_id, CASE WHEN indicator_id = 21 THEN 'A' WHEN indicator_id = 22 THEN 'H' WHEN indicator_id = 23 THEN 'R'WHEN indicator_id = 24 THEN 'C'  WHEN indicator_id = 25 THEN 'D' END AS letter_grade FROM evaluations_old WHERE evaluations_old.client_id=$client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                $result = mysqli_query($link, $pos);

                if (mysqli_num_rows($result) > 0) {

                  while ($row = mysqli_fetch_assoc($result)) {

                    echo $row["letter_grade"];
                  }
                }

                echo '</td>';
                echo '<td width="75">' . $datex . '</td>';
                echo '<td width="75">' . $service1 . '</td>';
                if ($color == 'white') {
                  echo '<td>';
                  $medd = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = '$client' AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  $retvalp = mysqli_query($link, $medd);
                  if (!$retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                  }
                  if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                      echo ' - ' . $defrowpr['comment'] . '<br>';
                    }
                  } else {
                    echo '<span style="background-color:#f80;">NO MUAC</span>';
                  }
                  echo '</td>';
                }
                echo '<td width="75">';
                $medd = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = '$client' AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                $retvalp = mysqli_query($link, $medd);
                if (!$retvalp) {
                  die('Could not get data5: ' . mysqli_error($link));
                }
                if (mysqli_num_rows($retvalp) > 0) {
                  while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                    echo ' - ' . $defrowpr['comment'] . '<br>';
                  }
                } else {
                  echo '<span style="background-color:#f80;">NO MUAC</span>';
                }
                echo '</td>';

                echo '<td width="75">';
                $retvalmed1 = mysqli_query($link, "SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diags.id AND diag_client.date='$datex'");
                if (!$retvalmed1) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                  echo '- ' . $rowmed1['english'] . '<br>';
                }
                echo '</td>';

                echo '<td width="75">';
                $retvalmed1 = mysqli_query($link, "SELECT diagnostic,date FROM diag_client_s,diagnostic WHERE diag_client_s.client_id ='$client' AND diag_client_s.diag_id=diagnostic.id AND diag_client_s.date='$datex'");
                if (!$retvalmed1) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                  echo '- ' . $rowmed1['diagnostic'] . '<br>';
                }
                echo '</td>';
                echo '<td>';
                $defper = "SELECT * FROM orders,acts WHERE orders.date='$datex' AND orders.client_id=$client AND orders.item=acts.act_id  AND orders.type='soins' ORDER BY item ASC";
                $retvalper = mysqli_query($link, $defper);
                if (!$retvalper) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                  echo ' - ' . $defrowper['act'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                }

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

                  $pos = "SELECT pos_neg_result,comment, client_id, date FROM lab_results WHERE exam_id='$itm' AND client_id=$clts AND date='$datex'";
                  $retval1 = mysqli_query($link, $pos);
                  if (!$retval1) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                    $azm = $rowp['pos_neg_result'];
                    $azc = $rowp['comment'];
                    $clt = $rowp['client_id'];

                    if ($azm == 1) {
                      echo '<b>(<font color="red">Positive</font>)</b>';
                      '</b><br>';
                    } elseif ($azm == 3) {
                      echo '<b>(<font color="green">Negative</font>)</b>';
                      '</b><br>';
                    } elseif ($azm == 4) {
                      echo '<b>(<font color="red">Not Done</font>)</b>';
                      '</b><br>';
                    } else {
                      if ($azm == 2) {
                        echo '<b>(<font color="blue">' . $azc . '</font>)</b>';
                        '</b><br>';
                      } else {
                        echo '<b>(<font color="red">' . $azm . '</font>)</b>';
                        '</b><br>';
                      }
                    }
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
                if ($color == 'opd') {
                  $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$service' ORDER BY diags.french DESC ";
                } elseif ($color == 'opd_only') {
                  $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$serv' ORDER BY diags.french DESC ";
                } else {
                  $defper = "SELECT DISTINCT diag_client.user FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$service' ORDER BY diags.french DESC ";
                }
                $retvalper = mysqli_query($link, $defper);
                if (!$retvalper) {
                  die('Could not get data4: ' . mysqli_error($link));
                }
                while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                  echo ' - ' . $defrowper['user'] . '<br>';
                }
                echo '</td>';
                echo '<td><a href="histor.php?client=' . $client . '"  target="_blank"><span class="badge badge-success p-2 m-2">RECORDS</span></a></td>';
              }
              ?>
                            <tr bgcolor="#CCCCCC">
                                <th colspan="5">&nbsp;</th>
                                <th colspan="0">
                                    <?php
                  $m = counting_sex($link, 'client_id', 'M', $service, $p1, $p2);
                  $f = counting_sex($link, 'client_id', 'F', $service, $p1, $p2);
                  $nsex = counting_sex($link, 'client_id', '', $service, $p1, $p2);
                  $z = counting_zone($link, 'client_id', 'Z', $service, $p1, $p2);
                  $oz = counting_zone($link, 'client_id', '', $service, $p1, $p2);
                  $hz = counting_zone($link, 'client_id', 'HZ', $service, $p1, $p2);
                  $hd = counting_zone($link, 'client_id', 'HD', $service, $p1, $p2);
                  ?>
                                    <!-- <div style="display:flex">| -->
                                    M:<?= $m ?> <br> F:<?= $f ?> <br> n-S:<?= $nsex ?>
                                    <!-- </div> -->
                                </th>
                                <th colspan="2">&nbsp;</th>
                                <th colspan="">
                                    Z:<?= $z ?> <br> HZ:<?= $hz ?> <br> HD:<?= $hd ?> <br> n-Z:<?= $oz ?>
                                </th>

                                <th colspan="13">&nbsp;</th>
                            </tr>
                        </table>
                        <?php //} 
            ?>
                    </center>
                    <?php
          function counting_sex($link, $column, $sex, $service, $p1, $p2)
          {
            $compte = mysqli_query($link, "SELECT DISTINCT orders.$column,orders.date FROM orders,patients WHERE  orders.client_id = patients.patient_id AND orders.service='$service' AND orders.date BETWEEN '$p1' AND '$p2' AND sex = '$sex'");
            $counted = mysqli_num_rows($compte);
            return $counted;
          }
          function counting_zone($link, $column, $zone, $service, $p1, $p2)
          {
            $zone = mysqli_query($link, "SELECT DISTINCT orders.$column,orders.date FROM orders,patients WHERE  orders.client_id = patients.patient_id AND orders.service='$service' AND orders.date BETWEEN '$p1' AND '$p2' AND department_aff = '$zone'");
            $counted_zone = mysqli_num_rows($zone);
            return $counted_zone;
          }
          ?>
                </div>
            </div>
        </div>
    </div>
</body>

</html>