

<?php
session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] == 1) {
//   die("<h3 style='color:red; text-align:center;'>Access Denied 000</h3>");
// }

$tables = [
  'clientts',
  'diag_client',
  'diag_client_s',
  'encounter_patients',
  'encounter_main',
  'evaluations',
  'evaluations_old',
  'evaluations_red',
  'evaluations_yellow',
  'hospitals',
  'lab_results',
  'ncds',
  'orders',
  'patients',
  'posologies',
  'receipts',
  'recyclebin',
  'upid_patients',
  'appointement',
  'users'
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/sidemenu.css">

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
  <?php include "../sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../sections/reports-header.php";
      createHeaderDash('home', 'Dashboard', 'Underconstraction');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">


      </div>

    </div>
  </div>
</body>

</html>