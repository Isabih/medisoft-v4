<?php
session_start();
include __DIR__ . '/functions.php'; // Include functions file
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Pharmacy - Inventory</title>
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
  <?php include "../section/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 100%; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderPharmacy('home', $_SESSION['name'], 'Inventory Medicament');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <?php
        echo generateForm();
        $products = getProducts($link);
        displayProductTable($products);
        ?>
        <!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
      </div>

    </div>
  </div>
</body>

</html>