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
      createHeaderDash('home', 'NCDs records', '');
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
                                    <select class="form-control" style="width:150px;" name="color" required>
                                        <option value="">Select Service...</option>
                                        <option value="opd">NCDS</option>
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
                    echo '<th style="text-align:center;" colspan="19">From ' . $p1 . '&nbsp; To &nbsp;' . $p2 . '</th>';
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

                if ($color == 'opd') {
                  $med = "SELECT DISTINCT o.client_id,i.insurance,p.beneficiary,p.age,p.sex,p.tel,p.insurance_code,p.village,p.cellule,p.section,p.department_aff,p.famille,o.date,service
                  FROM orders o
                  LEFT JOIN patients p ON o.client_id = p.patient_id
                  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                  LEFT JOIN insurances i ON ip.insu_id = i.id
                  WHERE o.date BETWEEN '$p1' AND '$p2'
                  AND (DATEDIFF(o.date, age) >= 12783.8)
                  ORDER BY o.date";
                }
                if ($color == 'opd_only') {
                  $med = "SELECT DISTINCT o.client_id,i.insurance,p.beneficiary,p.age,p.sex,p.tel,p.insurance_code,p.village,p.cellule,p.section,p.department_aff,p.famille,o.date,service
                  FROM orders o
                  LEFT JOIN patients p ON o.client_id = p.patient_id
                  LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                  LEFT JOIN insurances i ON ip.insu_id = i.id
                  WHERE o.date BETWEEN '$p1' AND '$p2'
                  AND (DATEDIFF(o.date, age) >= 12783.8)
                  ORDER BY o.date";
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
                  echo '<td>' . $famille . ' &nbsp; </td>';
                  echo '<td>' . $department . '</td>';
                  echo '<td>' . $insu . '</td>';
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
                    $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=7 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'opd_only') {
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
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
                  if (!$retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                  }
                  if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                      echo ' * ' . $defrowpr['value'] . '<br>';
                    }
                  } else {
                    echo '<span style="background-color:#f80;">NO POIDS</span>';
                  }
                  echo '</td>';
                  echo '<td width="75">';
                  if ($color == 'opd') {
                    $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=8 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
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
                  if (!$retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                  }
                  if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                      echo ' * ' . $defrowpr['value'] . '<br>';
                    }
                  } else {
                    echo '<span style="background-color:#f80;">NO TAILLE</span>';
                  }
                  echo '</td>';
                  echo '<td width="75">';
                  if ($color == 'opd') {
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=45 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'opd_only') {
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=9 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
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
                  if (!$retvalp) {
                    die('Could not get data5: ' . mysqli_error($link));
                  }
                  if (mysqli_num_rows($retvalp) > 0) {
                    while ($defrowpr = mysqli_fetch_array($retvalp, MYSQLI_ASSOC)) {
                      echo ' * ' . $defrowpr['comment'] . '<br>';
                    }
                  } else {
                    echo '<span style="background-color:#f80;">NO TENSION</span>';
                  }
                  echo '</td>';
                  echo '<td width="75">';
                  if ($color == 'opd') {
                    $med = "SELECT value FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=38 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'opd_only') {
                    $med = "SELECT comment FROM evaluations_old WHERE evaluations_old.client_id = $client AND indicator_id=38 AND evaluations_old.date BETWEEN '$p1' AND '$p2' AND service=1 AND evaluations_old.date='$datex'";
                  }
                  if ($color == 'white') {
                    $med = "SELECT comment FROM evaluations WHERE evaluations.client_id = $client AND pcmid=38 AND evaluations.date BETWEEN '$p1' AND '$p2' AND evaluations.date='$datex'";
                  }
                  if ($color == 'red') {
                    $med = "SELECT comment FROM evaluations_red WHERE evaluations_red.client_id = $client AND pcmid=38 AND evaluations_red.date BETWEEN '$p1' AND '$p2' AND evaluations_red.date='$datex'";
                  }
                  if ($color == 'yellow') {
                    $med = "SELECT comment FROM evaluations_yellow WHERE evaluations_yellow.client_id = $client AND pcmid=38 AND evaluations_yellow.date BETWEEN '$p1' AND '$p2' AND evaluations_yellow.date='$datex'";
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
                    echo '<span style="background-color:#f80;">NO Oxygen</span>';
                  }
                  echo '</td>';
                  echo '<td>';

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
                </div>
            </div>
        </div>
    </div>
</body>

</html>