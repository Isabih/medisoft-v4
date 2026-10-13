<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Pharmacy - Dashboard</title>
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

      // Medications dispensed today / this month (orders.type='med', same as functions.php / manage_consommables.php)
      $dispensedToday = dashScalar($link, "SELECT SUM(quantity) AS val FROM orders WHERE type='med' AND date='$today'");
      $dispensedMonth = dashScalar($link, "SELECT SUM(quantity) AS val FROM orders WHERE type='med' AND date BETWEEN '$firstOfMonth' AND '$today'");

      // Requisitions this month (req_code / req_code_consum_rec, same tables as req.php / cons-req-rec.php)
      $reqTotal        = dashScalar($link, "SELECT COUNT(*) AS val FROM req_code WHERE date BETWEEN '$firstOfMonth' AND '$today'");
      $reqConfirmed    = dashScalar($link, "SELECT COUNT(*) AS val FROM req_code WHERE confirmed=1 AND date BETWEEN '$firstOfMonth' AND '$today'");
      $reqPending      = $reqTotal - $reqConfirmed;
      $reqConsTotal    = dashScalar($link, "SELECT COUNT(*) AS val FROM req_code_consum_rec WHERE date BETWEEN '$firstOfMonth' AND '$today'");

      // Losses this month (perte joined to products, same join as perte1.php)
      $lossValue = dashScalar($link, "SELECT SUM(products.unit_price * perte.qtty) AS val FROM perte JOIN products ON perte.prod_id = products.prod_id WHERE perte.date BETWEEN '$firstOfMonth' AND '$today'");
      $lossQty   = dashScalar($link, "SELECT SUM(perte.qtty) AS val FROM perte WHERE perte.date BETWEEN '$firstOfMonth' AND '$today'");

      // Top 10 dispensed medications this month
      $topDrugs = array();
      $topResult = mysqli_query($link, "
        SELECT products.description AS description, SUM(orders.quantity) AS qty
        FROM orders JOIN products ON orders.item = products.prod_id
        WHERE orders.type='med' AND orders.date BETWEEN '$firstOfMonth' AND '$today'
        GROUP BY products.prod_id, products.description
        ORDER BY qty DESC LIMIT 10
      ");
      if ($topResult) {
        while ($row = mysqli_fetch_assoc($topResult)) {
          $topDrugs[] = $row;
        }
      }

      // Daily dispensing trend this month
      $dailyTrend = array();
      $trendResult = mysqli_query($link, "
        SELECT orders.date AS d, SUM(orders.quantity) AS qty
        FROM orders
        WHERE orders.type='med' AND orders.date BETWEEN '$firstOfMonth' AND '$today'
        GROUP BY orders.date ORDER BY orders.date ASC
      ");
      if ($trendResult) {
        while ($row = mysqli_fetch_assoc($trendResult)) {
          $dailyTrend[] = $row;
        }
      }

      // Most recent losses (same query as perte1.php, limited to 5 rows)
      $recentLosses = array();
      $lossResult = mysqli_query($link, "
        SELECT products.description, products.unit_price, perte.date, perte.comment, perte.qtty
        FROM perte JOIN products ON perte.prod_id = products.prod_id
        ORDER BY perte.time DESC LIMIT 5
      ");
      if ($lossResult) {
        while ($row = mysqli_fetch_assoc($lossResult)) {
          $recentLosses[] = $row;
        }
      }

      // Lowest stock items (informational only - no reorder threshold exists in the schema, so this
      // is a sorted list rather than a pass/fail alert)
      $lowStock = array();
      $lowStockResult = mysqli_query($link, "SELECT description, qtty, unit_price FROM products ORDER BY qtty ASC LIMIT 5");
      if ($lowStockResult) {
        while ($row = mysqli_fetch_assoc($lowStockResult)) {
          $lowStock[] = $row;
        }
      }

      $topDrugLabels = array();
      $topDrugValues = array();
      foreach ($topDrugs as $row) {
        $topDrugLabels[] = $row['description'];
        $topDrugValues[] = (float) $row['qty'];
      }

      $trendLabels = array();
      $trendValues = array();
      foreach ($dailyTrend as $row) {
        $trendLabels[] = $row['d'];
        $trendValues[] = (float) $row['qty'];
      }
      ?>

      <!-- KPI cards -->
      <div class="row g-3 mt-1">
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Medication Stock Value</div>
            <div class="kpi-value"><?php echo number_format($medStockValue, 0, ',', '.'); ?> RWF</div>
            <div class="kpi-sub"><?php echo number_format($medStockCount, 0, ',', '.'); ?> products</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Consumables Stock Value</div>
            <div class="kpi-value"><?php echo number_format($consStockValue, 0, ',', '.'); ?> RWF</div>
            <div class="kpi-sub">non-medical items</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Dispensed Today</div>
            <div class="kpi-value"><?php echo number_format($dispensedToday, 0, ',', '.'); ?></div>
            <div class="kpi-sub">units, <?php echo htmlspecialchars($today); ?></div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Dispensed This Month</div>
            <div class="kpi-value"><?php echo number_format($dispensedMonth, 0, ',', '.'); ?></div>
            <div class="kpi-sub">units since <?php echo htmlspecialchars($firstOfMonth); ?></div>
          </div>
        </div>
      </div>

      <div class="row g-3 mt-3">
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Requisitions (Meds)</div>
            <div class="kpi-value"><?php echo number_format($reqTotal, 0, ',', '.'); ?></div>
            <div class="kpi-sub"><?php echo number_format($reqConfirmed, 0, ',', '.'); ?> confirmed, <?php echo number_format($reqPending, 0, ',', '.'); ?> pending</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Requisitions (Consumables)</div>
            <div class="kpi-value"><?php echo number_format($reqConsTotal, 0, ',', '.'); ?></div>
            <div class="kpi-sub">this month</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Losses This Month</div>
            <div class="kpi-value"><?php echo number_format($lossValue, 0, ',', '.'); ?> RWF</div>
            <div class="kpi-sub"><?php echo number_format($lossQty, 0, ',', '.'); ?> units lost</div>
          </div>
        </div>
        <div class="col-md-3 col-sm-6">
          <div class="kpi-card">
            <div class="kpi-label">Reporting Period</div>
            <div class="kpi-value"><?php echo date('F Y'); ?></div>
            <div class="kpi-sub">current month</div>
          </div>
        </div>
      </div>

      <!-- Charts -->
      <div class="row g-3 mt-1">
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Top 10 Dispensed Medications (This Month)</h5>
            <?php if (empty($topDrugs)) : ?>
              <p class="text-muted mb-0">No dispensing recorded this month yet.</p>
            <?php else : ?>
              <canvas id="topDrugsChart" height="200"></canvas>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Daily Dispensing Trend (This Month)</h5>
            <?php if (empty($dailyTrend)) : ?>
              <p class="text-muted mb-0">No dispensing recorded this month yet.</p>
            <?php else : ?>
              <canvas id="trendChart" height="180"></canvas>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Tables -->
      <div class="row g-3 mt-1 mb-4">
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Most Recent Losses</h5>
            <?php if (empty($recentLosses)) : ?>
              <p class="text-muted mb-0">No losses recorded.</p>
            <?php else : ?>
              <table class="table table-sm table-bordered dash-table">
                <thead class="table-light">
                  <tr>
                    <th>Product</th>
                    <th>Date</th>
                    <th>Qty</th>
                    <th>Value (RWF)</th>
                    <th>Comment</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentLosses as $loss) : ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string) $loss['description']); ?></td>
                      <td><?php echo htmlspecialchars((string) $loss['date']); ?></td>
                      <td><?php echo htmlspecialchars((string) $loss['qtty']); ?></td>
                      <td><?php echo number_format($loss['unit_price'] * $loss['qtty'], 0, ',', '.'); ?></td>
                      <td><?php echo htmlspecialchars((string) ($loss['comment'] ?? '')); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-md-6">
          <div class="panel-box">
            <h5>Lowest Stock Items</h5>
            <?php if (empty($lowStock)) : ?>
              <p class="text-muted mb-0">No products found.</p>
            <?php else : ?>
              <table class="table table-sm table-bordered dash-table">
                <thead class="table-light">
                  <tr>
                    <th>Product</th>
                    <th>Stock Qty</th>
                    <th>Unit Price (RWF)</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($lowStock as $item) : ?>
                    <tr>
                      <td><?php echo htmlspecialchars((string) $item['description']); ?></td>
                      <td><?php echo htmlspecialchars((string) $item['qtty']); ?></td>
                      <td><?php echo number_format($item['unit_price'], 0, ',', '.'); ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>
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
