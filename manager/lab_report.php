<?php
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);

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
                <div class="col-md-9 p-3">
                    <fieldset>
                        <legend>Period</legend>
                        <form action="" method="post">
                            <div class="d-flex">
                                <div class="mx-2">
                                    <label for="start_date">Service</label>
                                    <?php
                  $products = "SELECT DISTINCT act,act_id FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND acts.type='laboratoire' ORDER BY act ASC  ";
                  echo '<select class="form-control" name="item_id">';
                  echo '<option  value=""></option>';
                  $retval = mysqli_query($link, $products);
                  if (! $retval) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                    echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
                  }
                  echo '</select>';
                  ?>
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
            </div>
            <div class="row" style="overflow: auto;">
                <div class="col-md-12">
                    <center>
                        <h2>
                            <?php
              if (isset($_POST['item_id'])) {
                $choice = $_POST['item_id'];
                $date1 = $_POST['p1'];
                $date2 = $_POST['p2'];
              } else {
                $choice = 1;
                $date1 = date('Y-m-d');
                $date2 = date('Y-m-d');
              }

              $prod = "SELECT act FROM acts WHERE act_id='$choice' AND type='laboratoire'";
              $retal = mysqli_query($link, $prod);
              if (!$retal) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                $ex = $rod['act'];
                echo strtoupper($ex);
              }
              ?>
                            REPORT OF THE <u><i><?php echo date('dS-m-Y', strtotime($date1)) ?></i></u> TO THE
                            <u><i><?php echo date('dS-m-Y', strtotime($date2)) ?></i></u>
                        </h2>
                        <table style="font-size:13px; border-collapse: collapse;" width="0" border="1"
                            bordercolor="#999999" cellspacing="0" cellpadding="0">
                            <tr bgcolor="#CCCCCC">
                                <td colspan=""><strong>
                                        <center>N<sup><u>o</u></sup></center>
                                    </strong></td>
                                <td><strong>
                                        <center>Names</center>
                                    </strong></td>
                                <td><strong>
                                        <center>Client ID</center>
                                    </strong></td>
                                <td><strong>D.O.B</strong></td>
                                <td><strong>Age</strong></td>
                                <td><strong>Sex</strong></td>
                                <td><strong>Order Time</strong></td>
                                <td colspan="">
                                    <center><strong>Results</strong></center>
                                </td>
                                <td><strong>Result Time</strong></td>
                                <td><strong>Lab Tech.</strong></td>
                                <td><strong>Clinician (consultant)</strong></td>
                            </tr>
                            <!-- <td><strong><center>Insurance</center></strong></td> -->
                            <!-- <td><strong><center>CAT</center></strong></td> -->
                            <!-- <td><strong><center>Cellule</center></strong></td> -->
                            <!-- <td><strong>District</strong></td> -->
                            <!-- <td ><strong>Sector</strong></td> -->
                            <!-- <td ><strong>Reg N<sup><u>o</u></sup></strong></td> -->
                            <!-- <tr bgcolor="#EFEFEF">
      <td><strong>Ann</strong></td>
      <td><strong>Mens</strong></td>
      <td><strong>Jr</strong></td>
      <td colspan="12"></td>
      <td>TDR</td>
      <td>LAME</td>      
      <td colspan="2"></td>   
    </tr>       -->

                            <?php
              $ja = 1;
              $fe = 1;
              $ma = 1;
              $ap = 1;
              $may = 1;
              $jun = 1;
              $jul = 1;
              $aug = 1;
              $sep = 1;
              $oct = 1;
              $nov = 1;
              $dec = 1;
              $ja1 = 1;
              $fe1 = 1;
              $ma1 = 1;
              $ap1 = 1;
              $may1 = 1;
              $jun1 = 1;
              $jul1 = 1;
              $aug1 = 1;
              $sep1 = 1;
              $oct1 = 1;
              $nov1 = 1;
              $dec1 = 1;
              $ja2 = 1;
              $fe2 = 1;
              $ma2 = 1;
              $ap2 = 1;
              $may2 = 1;
              $jun2 = 1;
              $jul2 = 1;
              $aug2 = 1;
              $sep2 = 1;
              $oct2 = 1;
              $nov2 = 1;
              $dec2 = 1;
              $ja3 = 1;
              $fe3 = 1;
              $ma3 = 1;
              $ap3 = 1;
              $may3 = 1;
              $jun3 = 1;
              $jul3 = 1;
              $aug3 = 1;
              $sep3 = 1;
              $oct3 = 1;
              $nov3 = 1;
              $dec3 = 1;

              $a = 1;
              $b = 1;
              $c = 1;
              $d = 1;
              $e = 1;
              $i = 0;
              $prod = "SELECT DISTINCT lab_results.date FROM lab_results,patients WHERE patients.patient_id=lab_results.client_id AND lab_results.exam_id=$choice AND lab_results.date BETWEEN '$date1' AND '$date2' ORDER BY lab_results.date ASC";
              $ret = mysqli_query($link, $prod);
              if (!$ret) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($ro = mysqli_fetch_array($ret, MYSQLI_ASSOC)) {
                echo '<tr><td colspan="15" style="text-align:center;"><b><i><font size="+1">' . $dat = $ro['date'] . '</font></i></b></td></tr>';
                // $i=0;	
                $products = "SELECT lr.exam_id,
                  lr.client_id,lr.date,lr.time,p.beneficiary,p.sex,p.age,lr.lab_tech,lr.test_id,i.insurance,
                  ip.categorie,p.cellule,p.village
              FROM lab_results lr
              INNER JOIN patients p ON lr.client_id = p.patient_id
              LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
              LEFT JOIN insurances i ON ip.insu_id = i.id
              WHERE lr.exam_id = $choice  AND lr.date = '$dat' ORDER BY lr.date ASC";
                $retval = mysqli_query($link, $products);
                if (!$retval) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                  $client_id = $row['client_id'];
                  $date = $row['date'];
                  $time = $row['time'];
                  $agedate = $row['age'];
                  $age = strtotime($agedate);
                  $today = date('Y-m-d');
                  $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                  $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                  $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                  $insu = $row['insurance'];
                  $cat = $row['categorie'];
                  $cell = $row['cellule'];
                  $village = $row['village'];
                  $benef = $row['beneficiary'];
                  $sex = $row['sex'];
                  $lab_tech = $row['lab_tech'];
                  $test_id = $row['test_id'];
                  $i++;
                  $period = date('F', strtotime($date));
                  $year = date('Y', strtotime($date));
                  $day = date('d', strtotime($date));

                  echo '<tr bgcolor="#FFF"> ';
                  echo '<td>' . $i . '</td>';
                  echo '<td>' . $benef . '</td>';
                  echo '<td>' . $client_id . '</td>';
                  echo '<!--<td>' . $insu . '</td>';
                  echo '<td>' . $cat . '</td>';
                  echo '<td>' . $cell . '</td>';
                  echo '<td>' . $village . '</td>-->';
                  echo '<td>' . $agedate . '</td>';
                  echo '<td>' . $years . '</td>';
                  // 1 is Male , 2 is Female
                  if ($sex == 1) {
                    echo '<td>Male</td>';
                  } else {
                    echo '<td>Female</td>';
                  }
                  echo '<td width="150px;" style="text-align:right;padding-right:5px;">&nbsp;';

                  $prod = "SELECT orders.time FROM orders,lab_results WHERE orders.client_id='$client_id' AND orders.item=lab_results.exam_id AND orders.client_id=lab_results.client_id AND orders.date='$dat' AND lab_results.test_id=$test_id";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $district = $rod['time'];
                  }

                  echo '</td>';
                  echo '<!--<td>';
                  $prod = "SELECT DISTINCT sector.district FROM patients,sector WHERE patients.patient_id='$client_id' AND patients.district=sector.distrcode";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $district = $rod['district'];
                  }
                  echo '</td>-->';

                  echo '<!--<td>';
                  $prod = "SELECT DISTINCT * FROM patients,sector WHERE patients.patient_id='$client_id' AND patients.sector=sector.sector_code";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $section = $rod['section'];
                  }
                  echo '</td>-->					';

                  echo '<td style="text-align:center;">';

                  $prod = "SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    $result = $rod['pos_neg_result'];
                    $comment = $rod['comment'];

                    if ($result == '3') {
                      echo '<font color="#00CC00">Negatif</font>';
                    } elseif ($result == '1') {
                      echo '<font color="#FF0000">Positif</font>';
                    } elseif ($result == '2') {
                      echo '<font color="#0033FF">' . $comment . '</font>';
                    } else {
                      echo '<font color="#3033FF">' . $result . '</font>';
                    }
                  }

                  echo '</td>';
                  echo '<td width="150px;" style="text-align:center;padding-right:5px;">';
                  $prod = "SELECT DISTINCT * FROM lab_results WHERE lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' ORDER BY lab_results.date ASC";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    $labtime = $rod['time'];
                    echo '<font color="">&nbsp;' . $labtime . '</font>';
                  }
                  echo '</td><td>';
                  $prod = "SELECT * FROM users WHERE id='$lab_tech'";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $lab_tec = $rod['fullname'];
                  }
                  echo '</td><td>';
                  $prod = "SELECT DISTINCT * FROM lab_results,orders WHERE lab_results.client_id=orders.client_id AND lab_results.client_id='$client_id' AND lab_results.test_id='$test_id' AND lab_results.exam_id=$choice AND lab_results.date = '$date' AND orders.type='laboratoire' ORDER BY lab_results.date ASC";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    $user = $rod['user'];
                  }
                  $prod = "SELECT * FROM users WHERE id='$user'";
                  $retal = mysqli_query($link, $prod);
                  if (!$retal) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rod = mysqli_fetch_array($retal, MYSQLI_ASSOC)) {
                    echo $use = $rod['fullname'];
                  }
                  echo '</td></tr>';
                }
              }
              ?>
                        </table>
                    </center>
                </div>
            </div>
        </div>
    </div>
</body>

</html>