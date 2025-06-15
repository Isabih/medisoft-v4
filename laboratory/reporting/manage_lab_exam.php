<?php
session_start();
include(__DIR__ . '/../../link.php');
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
      <div class="row bg-info">
        <div class="card border-info m-2 rounded" style="max-width:100%;">
          <form action="" method="post">
            <div class="card-header">
              <div class="row">
                <div class="col-md-2">
                  <h4 class="text-center">Preview Results</h4>
                </div>
                <div class="col-md-3 d-flex">
                  <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>"
                    name="p1">
                  &nbsp;&nbsp;To&nbsp;&nbsp;
                  <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>"
                    name="p2">
                </div>
                <div class="col-md-2"><button class="btn btn-primary"><span>OK</span></button></div>
              </div>

            </div>
          </form>
        </div>
      </div>
      <div class="row">
        <div class="card-body ">
          <table width="100%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
            cellpadding="0">

            <tbody id="tableBody">
              <?php
              error_reporting(E_ERROR | E_PARSE);
              if (isset($_POST['p1']) && ($_POST['p2'])) {
                $p1 = $_POST['p1'];
                $p2 = $_POST['p2'];
                echo '<font size=+1 class="mx-4">Selected Date : (' . $p1 . ')&nbsp;To&nbsp;(' . $p2 . ')</font>';
              }
              ?>

              <?php
              error_reporting(E_ERROR | E_PARSE);
              if (isset($_POST['p1']) && ($_POST['p2'])) {
                $p1 = $_POST['p1'];
                $p2 = $_POST['p2'];
                echo '<th colspan="5">Du ' . $p1 . '&nbsp; Au &nbsp;' . $p2 . '</th>';
              }
              ?>
              </tr>
              <tr bgcolor="#CCCCCC">
                <th>No</th>
                <th>&nbsp;DESIGNATION</th>
                <th>&nbsp;INSURANCE</th>
                <th>&nbsp;CONSUMED QUANTITY</th>
                <th>&nbsp;AMOUNT(RWF)</th>
              </tr>
              <?php
              $i = 0;
              $tot = 0;
              $med = "SELECT DISTINCT (item),insurance,act  
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN acts a ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE p.patient_id=o.client_id 
        AND o.client_id = p.patient_id AND a.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' order by act";
              $retvalmed = mysqli_query($link, $med);
              if (! $retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $itm = $rowmed['act'];
                $med = $rowmed['item'];
                $insurance = $rowmed['insurance'];
                echo '<tr>
        <td>' . $i . '</td>';
                echo '<td>' . $itm . '</td>';
                echo '<td>' . $insurance . '</td>';
                $med1 = "SELECT SUM(quantity), unityp 
                FROM orders o,patients p
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.client_id = p.patient_id AND o.done=3 AND type='laboratoire' AND item='$med' AND o.date BETWEEN '$p1' AND '$p2' AND insurance='$insurance'";
                $retvalmed1 = mysqli_query($link, $med1);
                if (! $retvalmed1) {
                  die('Could not get data: ' . mysqli_error($link));
                }
                while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                  $medcost = $rowmed1['SUM(quantity)'] * $rowmed1['unityp'];
                  echo '<td><center>' . $rowmed1['SUM(quantity)'] . '</center></td>';
                  echo '<td><center>' . $medcost . '</center></td>';
                }
                $tot += $medcost;
                echo '</tr>';
              }
              ?>
              <tr bgcolor="#CCCCCC">
                <th colspan="4">TOTAL</th>
                <th><?php echo $tot ?></th>
              </tr>
          </table>
          </center>
          <br />
</body>
</div>
</div>
</div>
</div>
<script src="../js/mange_search.js"></script>
</body>

</html>