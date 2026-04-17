<?php
session_start();
include(__DIR__ . '/../../link.php');
ini_set('memory_limit', '500M');
// ini_set('max_execution_time', 0);
// error_reporting(E_ERROR | E_PARSE);
error_reporting(E_ALL); // Report all types of errors
ini_set('display_errors', 1);
// chosen period
if (isset($_POST['periode'])) {
  $period = $_POST['periode'];
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Laboratory - Home</title>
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
  include "php/manage_exam.php";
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
                <div class="col-md-4">
                  <?php
                  $products = mysqli_query($link, "SELECT DISTINCT act,act_id FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND acts.type='laboratoire' ORDER BY act ASC  ");
                  echo '<select class="form-control" name="item_id">';
                  echo '<option  value="" selected> Select the exam</option>';
                  if (!$products) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($row = mysqli_fetch_array($products, MYSQLI_ASSOC)) {
                    echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
                  }
                  echo '</select>';
                  ?>
                </div>
                <div class="col-md-3 d-flex">
                  <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>"
                    name="date1">
                  &nbsp;&nbsp;To&nbsp;&nbsp;
                  <input type="date" class="form-control" value="<?php echo date('Y-m-d') ?>"
                    name="date2">
                </div>
                <div class="col-md-2"><button class="btn btn-primary"><span>OK</span></button></div>
              </div>

            </div>
        </div>
        </form>
      </div>
      <div class="row align-items-center mb-3 px-3">
        <div class="col-md-4 mb-2">
          <input type="text" class="form-control border border-warning" placeholder="Search" id="searchInput">
        </div>
        <?php if (isset($_POST['item_id'])): ?>
          <div class="col-md-3 mb-2">
            <form method="POST" action="php/export_excel.php" class="d-inline">
              <input type="hidden" name="item_id" value="<?= $_POST['item_id'] ?>">
              <input type="hidden" name="date1" value="<?= $_POST['date1'] ?>">
              <input type="hidden" name="date2" value="<?= $_POST['date2'] ?>">
              <button type="submit" class="btn btn-success w-100">Export to Excel</button>
            </form>
          </div>
        <?php endif; ?>
      <!-- </div> -->

  


        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
          <table class="table table-sm table-light border border-dark">
            <?php
            if (isset($_POST['item_id'])) {
              $choice = $_POST['item_id'];
              $date1 = $_POST['date1'];
              $date2 = $_POST['date2'];
              echo '<tr class="table-primary"><th colspan="16">';
              if (empty($choice))
                echo '<font color=salmon size=+1>Select exam first...</font>';
              else
                heading($link, $choice, $date1, $date2);
              echo '</th></tr>';
            }
            title();

            echo '<tbody id="tableBody">';
            if (isset($_POST['item_id'])) {
              exrep3($link, $choice, $date1, $date2);
            }
            ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  </div>
  <script src="../js/mange_search.js"></script>

</body>

</html>