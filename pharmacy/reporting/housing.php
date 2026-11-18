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

    .kpi-card.alert-card {
      background-color: #FFF6F6;
      border-left: 4px solid #DC3545;
    }

    .kpi-card .kpi-unit {
      font-size: 13px;
      font-weight: normal;
    }
  </style>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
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
      $lowStockThreshold = 10;
      $trendDays = 13; // plus today = 14 days total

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

      function dashRows($link, $sql)
      {
        $rows = [];
        $result = mysqli_query($link, $sql);
        if ($result) {
          while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
          }
        }
        return $rows;
      }

      // Medication stock (products table - same as inv_print.php)
      $medStockValue = dashScalar($link, "SELECT SUM(unit_price * qtty) AS val FROM products");
      $medStockCount = dashScalar($link, "SELECT COUNT(*) AS val FROM products");

      // Non-medication consumables stock (same filter as inv_print_cons_rec.php)
      $consStockValue = dashScalar($link, "SELECT SUM(unit_price * qtty) AS val FROM consommables WHERE type='non-med'");

      // Today's dispensing (orders type='med' - same filter used throughout this folder)
      $todayDispensedCount = dashScalar($link, "SELECT COUNT(*) AS val FROM orders WHERE type='med' AND date='$today'");

      // This month's dispensed value (quantity * unit price, same pattern as manage_consommables.php)
      $monthDispensedValue = dashScalar($link, "SELECT SUM(quantity * unityp) AS val FROM orders WHERE type='med' AND date BETWEEN '$firstOfMonth' AND '$today'");

      // Requisitions awaiting distribution (req_code.confirm_dist set to 1 by req.php on confirm)
      $pendingReq = dashScalar($link, "SELECT COUNT(*) AS val FROM req_code WHERE confirm_dist = 0 OR confirm_dist IS NULL");

      // Losses this month, valued at current unit price (perte - same tables as perte1.php)
      $lossesValue = dashScalar($link, "SELECT SUM(perte.qtty * products.unit_price) AS val FROM perte JOIN products ON perte.prod_id = products.prod_id WHERE perte.date BETWEEN '$firstOfMonth' AND '$today'");

      // Top dispensed drugs this month (same orders/products join used by manage_consommables.php)
      $topDrugs = dashRows($link, "SELECT products.description AS description, SUM(orders.quantity) AS total_qty
        FROM orders JOIN products ON orders.item = products.prod_id
        WHERE orders.type='med' AND orders.date BETWEEN '$firstOfMonth' AND '$today'
        GROUP BY products.prod_id, products.description
        ORDER BY total_qty DESC LIMIT 8");
      $topDrugLabels = array_column($topDrugs, 'description');
      $topDrugValues = array_map('intval', array_column($topDrugs, 'total_qty'));

      // Daily dispensing trend, last 14 days (zero-fills missing days, same day-loop pattern as manage_daily.php)
      $dailyRows = dashRows($link, "SELECT date, SUM(quantity) AS qty FROM orders
        WHERE type='med' AND date BETWEEN DATE_SUB('$today', INTERVAL $trendDays DAY) AND '$today'
        GROUP BY date");
      $dailyByDate = [];
      foreach ($dailyRows as $row) {
        $dailyByDate[$row['date']] = (int) $row['qty'];
      }
      $trendLabels = [];
      $trendValues = [];
      for ($d = $trendDays; $d >= 0; $d--) {
        $day = date('Y-m-d', strtotime("-$d day"));
        $trendLabels[] = date('d/m', strtotime($day));
        $trendValues[] = $dailyByDate[$day] ?? 0;
      }
      $dailyTrend = array_filter($trendValues);

      // Low stock products (same products table, qtty at or below threshold)
      $lowStock = dashRows($link, "SELECT description, qtty, unit_price FROM products WHERE qtty <= $lowStockThreshold ORDER BY qtty ASC LIMIT 8");
      ?>

      <div class="row mt-3">
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Medication Stock Value</div>
            <div class="kpi-value"><?php echo number_format($medStockValue, 0, ',', '.'); ?> <span class="kpi-unit">RWF</span></div>
            <div class="kpi-sub"><?php echo number_format($medStockCount); ?> products</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Consumables Stock Value</div>
            <div class="kpi-value"><?php echo number_format($consStockValue, 0, ',', '.'); ?> <span class="kpi-unit">RWF</span></div>
            <div class="kpi-sub">Non-medication items</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Dispensed Today</div>
            <div class="kpi-value"><?php echo number_format($todayDispensedCount); ?></div>
            <div class="kpi-sub"><?php echo date('d M Y'); ?></div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Dispensed This Month</div>
            <div class="kpi-value"><?php echo number_format($monthDispensedValue, 0, ',', '.'); ?> <span class="kpi-unit">RWF</span></div>
            <div class="kpi-sub">Since <?php echo date('d M', strtotime($firstOfMonth)); ?></div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Pending Requisitions</div>
            <div class="kpi-value"><?php echo number_format($pendingReq); ?></div>
            <div class="kpi-sub">Awaiting distribution</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6 mb-3">
          <div class="kpi-card">
            <div class="kpi-label">Losses This Month</div>
            <div class="kpi-value" style="color:#DC3545;"><?php echo number_format($lossesValue, 0, ',', '.'); ?> <span class="kpi-unit">RWF</span></div>
            <div class="kpi-sub">Perte / wastage</div>
          </div>
        </div>
        <div class="col-md-6 col-sm-12 mb-3">
          <div class="kpi-card alert-card">
            <div class="kpi-label">Low Stock Alert (&le; <?php echo $lowStockThreshold; ?> units)</div>
            <div class="kpi-value"><?php echo count($lowStock); ?> <span class="kpi-unit">product<?php echo count($lowStock) == 1 ? '' : 's'; ?></span></div>
            <div class="kpi-sub">See table below for details</div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Top Dispensed Drugs (This Month)</h5>
            <?php if (!empty($topDrugs)) : ?>
              <canvas id="topDrugsChart" height="220"></canvas>
            <?php else : ?>
              <p class="text-muted mb-0">No dispensing recorded this month yet.</p>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Daily Dispensing Trend (Last <?php echo $trendDays + 1; ?> Days)</h5>
            <?php if (!empty($dailyTrend)) : ?>
              <canvas id="trendChart" height="220"></canvas>
            <?php else : ?>
              <p class="text-muted mb-0">No dispensing recorded in this period.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-md-12">
          <div class="panel-box">
            <h5>Low Stock Products</h5>
            <?php if (!empty($lowStock)) : ?>
              <table class="table table-sm table-bordered dash-table mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Designation</th>
                    <th style="text-align:right;">Stock Qty</th>
                    <th style="text-align:right;">Unit Price</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lowStock as $item) : ?>
                    <tr>
                      <td><?php echo htmlspecialchars($item['description']); ?></td>
                      <td style="text-align:right;color:#DC3545;"><strong><?php echo number_format($item['qtty']); ?></strong></td>
                      <td style="text-align:right;"><?php echo number_format($item['unit_price'], 0, ',', '.'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php else : ?>
              <p class="text-muted mb-0">All products are above the low-stock threshold.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>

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
