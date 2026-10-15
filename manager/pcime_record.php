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
      createHeaderDash('home', 'PCIME records', '');
      $hc = hc($link);
      ?>
            <!-- header section end -->

            <!-- form content -->
            <div class="row">
                <div class="col-md-7 p-3">
                    <fieldset>
                        <legend>Period</legend>
                        <form action="" method="post">
                            <div class="d-flex">
                                <div class="mx-2">
                                    <label for="start_date">Service</label>
                                    <select class="form-control" name="color">
                                        <option value="">Select Service...</option>
                                        <option value="white">PCIME | 2 Moths - 5 Years</option>
                                        <option value="red">PCIME | 7 Days - 2 Months</option>
                                        <option value="yellow">PCIME | 0 - 7 Days</option>
                                        <!-- <option  value="opd">OPD</option>   -->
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
                <div class="col-md-12">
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
                    echo '<th colspan="19">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
                  } else {
                    echo '<th style="text-align:center;" colspan="16">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
                  }
                }
                ?>
                            </tr>
                            <tr bgcolor="#CCCCCC">
                                <th>No</th>
                                <th>&nbsp;CID</th>
                                <th>&nbsp;BENEFICIARY</th>
                                <th>&nbsp;CELL</th>
                                <th>&nbsp;VILLAGE</th>
                                <th>&nbsp;SEX</th>
                                <th>&nbsp;D.O.B</th>
                                <th>&nbsp;AGE</th>
                                <th>&nbsp;Z/HZ/HD</th>
                                <th>&nbsp;INSURANCE</th>
                                <th>&nbsp;DATE</th>
                                <th>&nbsp;SERVICE</th>
                                <?php if ($color == 'white') { ?>
                                <th>&nbsp;MUAC</th>
                                <?php } ?>
                                <th>&nbsp;COMPLAINTS</th>
                                <th>&nbsp;DIAGNOSIS</th>
                                <th>&nbsp;MEDICINES</th>
                                <th>&nbsp;EXAMS</th>
                                <th>&nbsp;New/Old Case</th>
                                <th>&nbsp;CONSULTANT</th>
                            </tr>
                            <?php
              $i = 0;
              $j = 0;
              $tot = 0;
              if (isset($p1) && isset($p2)) {
                if ($color == 'white') {
                  $med = "
                        SELECT DISTINCT
                          o.client_id,
                          p.sector,
                          p.cellule,
                          p.village,
                          i.insurance AS insurance,
                          p.beneficiary,
                          p.age,
                          p.sex,
                          p.department_aff,
                          o.date,
                          o.service
                        FROM orders o
                        INNER JOIN patients p ON o.client_id = p.patient_id
                        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                        LEFT JOIN insurances i ON ip.insu_id = i.id
                        WHERE o.service = 7
                          AND o.date BETWEEN '$p1' AND '$p2'
                          AND DATEDIFF(o.date, p.age) > 60
                          AND DATEDIFF(o.date, p.age) <= 1825
                        ORDER BY o.date  ";
                }

                if ($color == 'red') {
                  $med = "SELECT DISTINCT o.client_id,p.sector,p.cellule,p.village, i.insurance AS insurance, p.beneficiary,p.age,p.sex, p.department_aff, o.date,o.service FROM orders o INNER JOIN patients p ON o.client_id = p.patient_id LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                          LEFT JOIN insurances i ON ip.insu_id = i.id WHERE o.service = 7
                            AND o.date BETWEEN '$p1' AND '$p2' AND DATEDIFF(o.date, p.age) > 7
                            AND DATEDIFF(o.date, p.age) <= 60 ORDER BY o.date
                        ";
                }

                if ($color == 'yellow') {
                  $med = "SELECT DISTINCT o.client_id,p.sector,p.cellule,p.village,i.insurance AS insurance,p.beneficiary,
                              p.age,p.sex,p.department_aff,o.date,o.service FROM orders o INNER JOIN patients p ON o.client_id = p.patient_id LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                            LEFT JOIN insurances i ON ip.insu_id = i.id  WHERE o.service = 7 AND o.date BETWEEN '$p1' AND '$p2'  AND DATEDIFF(o.date, p.age) <= 7 ORDER BY o.date";
                }

                if ($color == 'opd') {
                  $med = "SELECT DISTINCT o.client_id,p.sector,p.cellule, p.village,i.insurance, p.beneficiary,p.age,p.sex,p.department_aff,o.date,o.service
                  FROM orders o
                  INNER JOIN patients p 
                      ON o.client_id = p.patient_id
                  LEFT JOIN insurance_patients ip 
                      ON p.insurance_id = ip.id
                  LEFT JOIN insurances i 
                      ON ip.insu_id = i.id
                  WHERE o.service != 7 AND o.date BETWEEN '$p1' AND '$p2'
                    -- AND DATEDIFF(o.date, p.date_of_birth) > 1825AND p.age > 5
                    ORDER BY o.date";
                }
                if ($color == 'opd_only') {
                  $med = "SELECT DISTINCT o.client_id,p.sector,p.cellule,p.village,i.insurance,p.beneficiary,p.age, p.sex,
                          p.department_aff,o.cases, o.date, o.service FROM orders o INNER JOIN patients p ON o.client_id = p.patient_id LEFT JOIN insurance_patients ip  ON p.insurance_id = ip.id LEFT JOIN insurances i      ON ip.insu_id = i.id WHERE o.service = 1 AND o.date BETWEEN '$p1' AND '$p2'
                        AND DATEDIFF(o.date, p.age) > 1825 ORDER BY o.date    ";
                }

                $retvalmed = mysqli_query($link, $med);
                if (! $retvalmed) {
                  die('Could not get data1: ' . mysqli_error($link));
                }
                while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                  $i++;
                  $client = $rowmed['client_id'];
                  $ben = $rowmed['beneficiary'];
                  $dob = $rowmed['age'];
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
                  $village_id = $rowmed['village'];
                  // $cell_id=$rowmed['cellule'];
                  //echo '<tr>
                  if ($i % 2 == 0)
                    echo '<tr bgcolor="#D9FFD9">';
                  else
                    echo '<tr>';
                  echo '<td>' . $i . '</td>';
                  echo '<td width="30">' . $client . '</td>';
                  echo '<td>' . $ben . '</td>';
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
                  echo '<td>' . $insu . '</td>';
                  echo '<td width="75">' . $datex . '</td>';
                  echo '<td width="75">' . $service1 . '</td>';
                  if ($color == 'white') {
                    echo '<td>';
                    $medd = "SELECT value FROM evaluations WHERE evaluations.client_id = $client AND pcmid=75 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                    $retvalp = mysqli_query($link, $medd);
                    if (! $retvalp) {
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
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'opd_only') {
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND service=1 AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'white') {
                    $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=215 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                  }
                  if ($color == 'red') {
                    $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=222 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                  }
                  if ($color == 'yellow') {
                    $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=309 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                  }
                  $retvalp = mysqli_query($link, $med);
                  if (! $retvalp) {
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
                  if ($color == 'opd') {
                    $defper = "SELECT DISTINCT french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service!='$service' ORDER BY diags.french DESC ";
                  } elseif ($color == 'opd_only') {
                    $defper = "SELECT DISTINCT french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$serv' ORDER BY diags.french DESC ";
                  } else {
                    $defper = "SELECT DISTINCT french FROM orders,diag_client,diags WHERE diags.id=diag_client.diag_id AND diag_client.client_id=orders.client_id AND diag_client.date BETWEEN '$p1' AND '$p2' AND diag_client.date='$datex' AND orders.client_id=$client AND orders.service='$service' ORDER BY diags.french DESC ";
                  }
                  $retvalper = mysqli_query($link, $defper);
                  if (! $retvalper) {
                    die('Could not get data2: ' . mysqli_error($link));
                  }
                  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    echo ' - ' . $defrowper['french'] . '<br>';
                  }
                  echo '</td>';
                  echo '<td>';
                  if ($color == 'opd') {
                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                  } elseif ($color == 'opd_only') {
                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$serv' ORDER BY orders.item ASC ";
                  } else {
                    $defper = "SELECT * FROM orders,products WHERE orders.date BETWEEN '$p1' AND '$p2' AND orders.client_id=$client AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$datex' AND orders.service='$service' ORDER BY orders.item ASC ";
                  }
                  $retvalper = mysqli_query($link, $defper);
                  if (! $retvalper) {
                    die('Could not get data3: ' . mysqli_error($link));
                  }
                  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    echo ' - ' . $defrowper['description'] . ' --- (Qtty =' . $defrowper['quantity'] . ')<br>';
                  }
                  echo '</td>';
                  echo '<td>';
                  $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2' AND orders.date='$datex'";
                  $retval = mysqli_query($link, $products);
                  if (! $retval) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    $j++;
                    $itm = $row['item'];
                    echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                    $pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$client' AND date='$datex' ";
                    $retval1 = mysqli_query($link, $pos);
                    if (! $retval1) {
                      die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                      $azm = $rowp['pos_neg_result'];
                      $azc = $rowp['comment'];
                    }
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
                    // echo'<br>';			 				  
                  }

                  echo '</td>';
                  echo '<td width="75">';
                  if ($color == 'opd') {
                    $med = "SELECT indicator_id FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'opd_only') {
                    $med = "SELECT indicator_id FROM evaluations_old WHERE evaluations_old.client_id = $client AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND service=1 AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'white') {
                    $med = "SELECT pcmid FROM evaluations WHERE evaluations.client_id = $client AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                  }
                  if ($color == 'red') {
                    $med = "SELECT pcmid FROM evaluations_red WHERE evaluations_red.client_id = $client AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                  }
                  if ($color == 'yellow') {
                    $med = "SELECT pcmid FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
                  }
                  $retvalp = mysqli_query($link, $med);
                  if (! $retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                  }
                  if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                      if ($defrowpr['indicator_id'] == 2 || $defrowpr['pcmid'] == 214)
                        echo ' - NC <br>';
                      if ($defrowpr['indicator_id'] == 3 || $defrowpr['pcmid'] == 213)
                        echo ' - AC <br>';
                    }
                  } else {
                    echo '<span style="background-color:#f80;">NO PLAINTES</span>';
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
                  if (! $retvalper) {
                    die('Could not get data4: ' . mysqli_error($link));
                  }
                  while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    echo ' - ' . $defrowper['user'] . '<br>';
                  }
                  echo '</td>';
                }
              }
              ?>
                            <tr bgcolor="#CCCCCC">
                                <?php if ($color == 'white') { ?>
                                <th colspan="19">&nbsp;</th>
                                <?php } else {
                  echo '<th colspan="19">&nbsp;</th>';
                } ?>
                            </tr>
                        </table>
                    </center>
                </div>
            </div>
        </div>
    </div>
</body>

</html>