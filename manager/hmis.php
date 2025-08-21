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
      include "../link2.php";
      require "../php/reports-header.php";
      require "sections/manage_weekly.php";
      createHeaderDash('home', 'IDSR', 'Weekly Reporting Form');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <div class="col-md-9">
          <form action="" method="post">
            <div class="row ">
              <div class="col-md-1 bg-light text-dark p-2 mx-3">
                Period:
              </div>
              <div class="col-md-2">
                <select class="form-control mx-2" style="width:230px;" name="periode">
                  <?php
                  $per = "SELECT DISTINCT period  FROM orders ORDER BY time DESC";
                  $retvalper = mysqli_query($link, $per);
                  if (!$retvalper) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    echo '<option value="' . $rowper['period'] . '">' . $rowper['period'] . '</option>';
                  }
                  ?>
                </select>
              </div>
              <div class="col-md-2 mx-3">
                <button class="btn btn-primary" type="submit" name="submit" value="submit">OK</button>
              </div>
            </div>
          </form>
          <?php
          $defper = "SELECT DISTINCT period  FROM orders ORDER BY time DESC LIMIT 1";
          $defretvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($defrowper = mysqli_fetch_array($defretvalper, MYSQLI_ASSOC)) {
            $defperiod = $defrowper['period'];
          }

          if (isset($_POST['periode'])) {
            $defperiod = $_POST['periode'];
          }
          ?>
        </div>
        <div class="col-md-12">
          <?php include(__DIR__ . '/../hmis/hmis.php'); ?>
        </div>
      </div>

    </div>
  </div>
</body>

</html>