<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: ../login.php");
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
      createHeaderDash('home', 'IDSR', 'Weekly Reporting Form');
      $hc = hc($link);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-5 p-3">
          <fieldset>
            <legend>Reporting Period</legend>
            <form action="" method="post">
              <div class="d-flex">
                <div>
                  <label for="from">From</label>
                  <input class="form-control" type="date" id="from" name="from" value="<?= date('Y-m-d') ?>">
                </div>
                <div>
                  <label for="to">To</label>
                  <input class="form-control mx-2" type="date" id="to" name="to" value="<?= date('Y-m-d') ?>">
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
        <?php
        if (isset($_POST['from'])) {
          $from = $_POST['from'];
          $to = $_POST['to'];
          $year = date("Y", strtotime($from));
          $month = date("m", strtotime($from));
          $day = date("d", strtotime($from));
          $date1 = new DateTime($year . '-' . $month . '-' . $day);
          $date2 = new DateTime($to);
          $interval = $date1->diff($date2);
          $totalDays = $interval->days;
          $weeks = floor($totalDays / 7) + 1;
          $periods= date("F-Y", strtotime($from));
        } else {
          // $from = date('Y-m-d', strtotime('-1 week'));
          $from = date('Y-m-d');
          $to = date('Y-m-d');
          $year = date("Y", strtotime($from));
          $weeks = '';
          $periods= date("F-Y", strtotime($from));

        }
        ?>
        <div class="col-md-12 p-3">
          <h3 class="text-center">IDSR Weekly Reporting Form (Date From: <?= $from?> To:<?= $to?>)</h3>
          <table class="m-2" style="width: 100%;" border="1">
            <?php
            td_three(1, 'Facility Name', $hc);
            td_three(2, 'Year of Reporting', $year);
            td_three(3, 'Epidemiological week', $weeks);
            ?>
          </table>
          <table class="m-2" style="width: 100%;" border="1">
            <?php
            th_four('', 'Diseases', 'Cases', 'Deaths');
            td_four(1, 'Flu syndrome',$from,$to,'',9990);
            td_four(2, 'Non bloody Diarrhoea under 5yrs',$from,$to,'',1);
            td_four(3, 'Simple Malaria',$from,$to,'',50);
            td_four(4, 'Severe pneumonia under 5yrs',$from,$to,'',394);
            td_four(5, 'Brucellosis',$from,$to,'',9990);
            td_four(6, 'COVID-19',$from,$to,'',9990);
            td_four(7, 'Rabies exposure (Dog/mammals bite)',$from,$to,'',9990);
            td_four(8, 'Trypanosomiasis',$from,$to,'',9990);
            ?>
          </table>
          <table class="m-2" style="width: 100%;" border="1">
            <?php
            th_head('Summary of Immediate Reportable Diseases Cases and Deaths (Reported the same week of reporting)');
            th_four('', 'Disease', 'Cases', 'Deaths');
            td_four(1, 'Acute hemorrhagic fever syndrome Ebola',$from,$to,'',9990);
            td_four('', 'Acute hemorrhagic fever syndrome Marburg',$from,$to,'',9990);
            td_four('', 'Acute hemorrhagic fever syndrome Crimean Congo',$from,$to,'',9990);
            td_four('', 'Acute hemorrhagic fever syndrome Lassa Fever',$from,$to,'',9990);
            td_four(2, 'Anthrax',$from,$to,'',9990);
            td_four(3, 'Bacterial Meningitis',$from,$to,'',9990);
            td_four(4, 'Chikungunya',$from,$to,'',9990);
            td_four(5, 'Cholera',$from,$to,'',9990);
            td_four(6, 'Dengue',$from,$to,'',9990);
            td_four(7, 'Diarrhea with bloody (Shigellosis)',$from,$to,'',84);
            td_four(8, 'Dracunculiasis (Guinea Worm disease)',$from,$to,'',9990);
            td_four(9, 'Epidemic Typhus',$from,$to,'',9990);
            td_four(10, 'Foodborne illnesses',$from,$to,'',9990);
            td_four(11, 'Human influenza due to a new subtype',$from,$to,'',9990);
            td_four(12, 'Human Rabies',$from,$to,'',9990);
            td_four(13, 'Measles',$from,$to,'',199);
            td_four(14, 'Neonatal tetanus',$from,$to,'',9990);
            td_four(15, 'Plague',$from,$to,'',9990);
            td_four(16, 'Public health event of international or national concern',$from,$to,'',9990);
            td_four(17, 'Rift valley fever',$from,$to,'',9990);
            td_four(18, 'Rubella',$from,$to,'',201);
            td_four(19, 'SARI',$from,$to,'',9990);
            td_four(20, 'SARS',$from,$to,'',9990);
            td_four(21, 'Severe Malaria',$from,$to,'',53);
            td_four(22, 'Smallpox',$from,$to,'',9990);
            td_four(23, 'Snake bite',$from,$to,'',348);
            td_four(24, 'Typhoid fever',$from,$to,'',9990);
            td_four(25, 'Unknown disease/event/condition',$from,$to,'',9990);
            td_four(26, 'Yaws or endemic syphilis or bejel',$from,$to,'',129);
            td_four(27, 'Yellow fever',$from,$to,'',9990);
            td_four(28, 'Zika virus disease',$from,$to,'',9990);
            td_four(29, 'Maternal death',$from,$to,'',9990);
            td_four(30, 'Perinatal death',$from,$to,'',9990);
            td_four(31, 'Under 5 death',$from,$to,'',9990);

            ?>
          </table>
          <table class="m-2" style="width: 100%;" border="1">
            <?php
            td_last_four('Prepared by', '', 'Date', '');
            td_last_four('Verified by', '', 'Date', '');
            td_last_four('Name of head of health facility (with stamp)', '', 'Date', '');
            ?>
          </table>
        </div>
      </div>

    </div>
  </div>
</body>

</html>