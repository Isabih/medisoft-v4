<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Pharmacy - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .kpi-card {
      background-color: #fff;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
      padding: 16px;
      height: 100%;
    }

    .kpi-card .kpi-label {
      font-size: 13px;
      color: #666;
      text-transform: uppercase;
      letter-spacing: .5px;
      margin-bottom: 6px;
    }

    .kpi-card .kpi-value {
      font-size: 24px;
      font-weight: bold;
      color: #069;
    }

    .kpi-card .kpi-sub {
      font-size: 12px;
      color: #999;
    }

    .panel-box {
      background-color: #fff;
      border-radius: 10px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
      padding: 16px;
      margin-bottom: 20px;
    }

    .panel-box h5 {
      margin-bottom: 12px;
      color: #069;
    }

    table.dash-table {
      font-size: 13px;
    }
  </style>
</head>

<body>
  <?php include "../section/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      require_once __DIR__ . '/../../link.php';
      createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <?php
      // ---------------------------------------------------------------
      // Dashboard data.
      //
      // Reuses the exact table/column names and query patterns already
      // used throughout pharmacy/reporting (products, orders type='med',
      // consommables, perte, req_code, req_code_consum_rec) instead of
      // guessing at schema. $link (mysqli) comes from ../../link.php,
      // required above - the same file manage_consommables.php and
      // manage_req.php in this same folder require for their queries.
      // ---------------------------------------------------------------

      $today        = date('Y-m-d');
      $firstOfMonth = date('Y-m-01');

      function dashScalar($link, $sql)
      {
        $result = mysqli_query($link, $sql);
        if (!$result) {
          return 0;
        }
        $row = mysqli_fetch_assoc($result);
        if (!$row) {
          return 0;
        }
        $value = reset($row);
        return $value === null ? 0 : $value;
      }

      // Medication stock (products table - same as inv_print.php)
      $medStockValue = dashScalar($link, "SELECT SUM(unit_price * qtty) AS val FROM products");
      $medStockCount = dashScalar($link, "SELECT COUNT(*) AS val FROM products");

      // Non-medication consumables stock (same filter as inv_print_cons_rec.php)
      $consStockValue = dashScalar($link, "SELECT SUM(unit_price * qtty) AS val FROM consommables WHERE type='non-med'");

      <!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
      </div>

    </div>
  </div>

  <script>
    <?php if (!empty($topDrugs)) : ?>
      new Chart(document.getElementById('topDrugsChart'), {
        type: 'bar',
        data: {
          labels: <?php echo json_encode($topDrugLabels); ?>,
          datasets: [{
            label: 'Quantity Dispensed',
            data: <?php echo json_encode($topDrugValues); ?>,
            backgroundColor: '#0069cc'
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          plugins: {
            legend: {
              display: false
            }
          },
          scales: {
            x: {
              beginAtZero: true
            }
          }
        }
      });
    <?php endif; ?>

    <?php if (!empty($dailyTrend)) : ?>
      new Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
          labels: <?php echo json_encode($trendLabels); ?>,
          datasets: [{
            label: 'Units Dispensed',
            data: <?php echo json_encode($trendValues); ?>,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40,167,69,0.15)',
            fill: true,
            tension: 0.3
          }]
        },
        options: {
          responsive: true,
          plugins: {
            legend: {
              display: false
            }
          },
          scales: {
            y: {
              beginAtZero: true
            }
          }
        }
      });
    <?php endif; ?>
  </script>
</body>

</html>
