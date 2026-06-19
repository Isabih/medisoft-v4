<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'php/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="UTF-8">
  <title>HIE Dashboard</title>

  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="css/style.css">

</head>

<body>

  <div class="container">

    <header class="page-header">

      <div>
        <h1>HIE Transfer Dashboard</h1>
        <p>
          Monitor transferred visits and encounter synchronization for every health facility.
        </p>
      </div>

      <div class="header-date">
        <?= date('l, d F Y') ?>
      </div>

    </header>


    <div class="facility-grid" id="facility-grid">

      <?php include 'php/dashboard_cards.php'; ?>

    </div>

  </div>
  <script src="js/dashboard.js"></script>
</body>

</html>