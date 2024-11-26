<?php
session_start();
include ('../../link.php');
if (!$_SESSION['valid_user']) {
  header("Location: ../../login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Laboratory - Print Previews</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">

  <style>
        body {
            margin: 0;
            padding: 0;
            background-image: url('../../img/31.jpg');
            background-size: cover;
            background-attachment: fixed;
            font-family: 'Arial', sans-serif;
        }

        .form-heading {
            background-color: #007bff;
            color: #fff;
            padding: 10px;
            margin-bottom: 20px;
        }

        .form-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>
  <?php
  include "../sections/sidenav-reporting.html";
  // include "php/manage_edit.php";
  ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="container mt-5">
    <div class="card">
        <div class="card-header text-center">
            <h3 class="mb-0">EXAM'S RESULT REPORTS</h3>
        </div>
        <div class="card-body">
            <form action="manage_test_report.php" method="post">
                <div class="form-row align-items-center">
                    <div class="col-auto">
                        <label class="sr-only" for="fromDate">From</label>
                        <input type="date" class="form-control mb-2" id="fromDate" name="p1" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-auto">
                        <label class="sr-only" for="toDate">To</label>
                        <input type="date" class="form-control mb-2" id="toDate" name="p2" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary mb-2">OK</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="mt-4">
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <?php 
                            $totp = 0;
                            $totn = 0;
                            $toto = 0;
                            $gt = 0;

                            if (isset($_POST['p1']) && isset($_POST['p2'])) { 
                                $p1 = $_POST['p1'];
                                $p2 = $_POST['p2'];
                                echo '<th colspan="6" class="text-center">From <u>'.$p1.'</u> To <u>'.$p2.'</u></th>';
                            }
                            ?> 
                        </tr>
                        <tr>
                            <th>No</th>
                            <th>LAB EXAMS</th>
                            <th>POSITIVE</th>
                            <th>NEGATIVE</th>
                            <th>OTHERS</th>
                            <th>TOTAL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        

                        if (isset($p1) && isset($p2)) {
                            $med = "SELECT DISTINCT exam_id, act FROM lab_results, acts WHERE lab_results.exam_id = acts.act_id AND lab_results.date BETWEEN '$p1' AND '$p2' ORDER BY act";
                            $retvalmed = mysqli_query($link, $med);
                            
                            if (!$retvalmed) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            
                            $i = 0;
                            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                                $i++;
                                $itm = $rowmed['act'];
                                $med_id = $rowmed['exam_id'];        
                                
                                echo '<tr>';
                                echo '<td>'.$i.'</td>';
                                echo '<td>'.$itm.'</td>';
                                
                                $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result IN ('1','A+','A-','B+','B-','AB+','AB-','O+','O-') AND date BETWEEN '$p1' AND '$p2'";
                                $retvalme = mysqli_query($link, $me);
                                $resp = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
                                $totp += $resp;
                                echo '<td>'.$resp.'</td>';

                                $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result='3' AND date BETWEEN '$p1' AND '$p2'";
                                $retvalme = mysqli_query($link, $me);
                                $resn = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
                                $totn += $resn;
                                echo '<td>'.$resn.'</td>';

                                $me = "SELECT COUNT(pos_neg_result) AS cnt FROM lab_results WHERE exam_id = '$med_id' AND pos_neg_result='2' AND date BETWEEN '$p1' AND '$p2'";
                                $retvalme = mysqli_query($link, $me);
                                $reso = mysqli_fetch_array($retvalme, MYSQLI_ASSOC)['cnt'];
                                $toto += $reso;
                                echo '<td>'.$reso.'</td>';
                                
                                $total = $resp + $resn + $reso;
                                echo '<td>'.$total.'</td>';
                                echo '</tr>';
                                $gt += $total;
                            }
                        }
                        ?>
                        <tr class="table-secondary">
                            <th colspan="2">TOTAL</th>
                            <th><?php echo $totp; ?></th>
                            <th><?php echo $totn; ?></th>
                            <th><?php echo $toto; ?></th>
                            <th><?php echo $gt; ?></th>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
  <script src="../js/manage_search.js"></script>
</body>

</html>

