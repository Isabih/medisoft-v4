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
  <title>Laboratory - Lab Tests</title>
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
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "../sections/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <form action="" method="POST">
          <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8" style="padding: 10px">
              <div class="dashboard-stats">
                <div class="row">
                  <div class="col-md-2">&nbsp;Period:&nbsp;&nbsp;From</div>
                  <div class="col-md-8 d-flex">
                    <input type="date" class="form-control" size="7" value="<?php echo date('Y-m-d') ?>" name="p1">
                    &nbsp;&nbsp;To&nbsp;&nbsp;
                    <input type="date" class="form-control" size="7" value="<?php echo date('Y-m-d') ?>" name="p2">
                  </div>
                  <div class="col-md-2"><button class="btn btn-primary"><span>OK</span></button></div>
                </div>
              </div>
            </div>
          </div>
        </form>
        <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8">
          <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8" style="padding: 10px">
            <input type="text" class="form-control mx-4 border border-warning" size="7" placeholder="Searching" id="searchInput">
          </div>
        </div>
      </div>
      <div class="row">
        <div class="row col col-xs-8 col-sm-8 col-md-8 col-lg-8 m-2">
          <table class="table table-sm table-light border border-dark">
            <tr class="table-primary">
              <th colspan="6">
                <?php
                error_reporting(E_ERROR | E_PARSE);
                if (isset($_POST['p1']) && ($_POST['p2'])) {
                  $service = $_POST['service'];
                  $p1 = $_POST['p1'];
                  $p2 = $_POST['p2'];
                  echo '<center>From <i><u>' . $p1 . '</u></i>&nbsp; Au &nbsp;<i><u>' . $p2 . '</u></i>';
                }
                ?>
              </th>
            </tr>
            <tr class="table-secondary">
              <th>No</th>
              <th>&nbsp;DESIGNATION</th>
              <th>&nbsp;INSURANCE</th>
              <th class="text-center">&nbsp;CONSUMED QUANTITY</th>
            </tr>
            <tbody id="tableBody">
              <?php
              $i = 0;
              $tot = 0;
              $med = "SELECT DISTINCT (item_id),insurance,act  
              FROM orders o
              LEFT JOIN acts a ON o.client_id = a.patient_id
              LEFT JOIN patients p ON o.client_id = p.patient_id
              LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
              LEFT JOIN insurances i ON ip.insu_id = i.id
              WHERE p.patient_id=o.client_id 
              AND o.client_id = p.patient_id AND a.type='laboratoire' AND o.date BETWEEN '$p1' AND '$p2' order by act";
              $retvalmed = mysqli_query($link, $med);
              if (!$retvalmed) {
                die('Could not get data:1 ' . mysqli_error($link));
              }
              while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $itm = $rowmed['act'];
                $med = $rowmed['item_id'];
                $insurance = $rowmed['insurance'];
                if ($i % 2 == 0)
                  echo '<tr class="table-success">';
                else
                  echo '<tr class="table-light">';
                echo '<td>' . $i . '</td>';
                echo '<td>' . $itm . '</td>';
                echo '<td>' . $insurance . '</td>';
                $med1 = "SELECT SUM(quantity) FROM orders,patients WHERE orders.client_id = patients.patient_id  AND item_id='$med' AND orders.date BETWEEN '$p1' AND '$p2' AND insurance='$insurance'";
                $retvalmed1 = mysqli_query($link, $med1);
                if (!$retvalmed1) {
                  die('Could not get data:2 ' . mysqli_error($link));
                }
                while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                  echo '<td><center>' . $rowmed1['SUM(quantity)'] . '</center></td>';
                }
                $tot += $medcost;
                echo '</tr>';
              }
              ?>
            </tbody>
            <tfoot>
              <tr class="table-secondary">
                <th colspan="4"><br></th>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </div>
  <script src="../js/mange_search.js"></script>
</body>

</html>