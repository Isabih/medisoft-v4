<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'php/dashboard_ms.php';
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


    <div class="facility-grid">

      <?php foreach ($dashboard as $row): ?>

        <div class="facility-card">

          <div class="card-header">

            <div>

              <h3><?= htmlspecialchars($row['facility_name']) ?></h3>

              <span>
                <?= htmlspecialchars($row['database_name']) ?>
              </span>

            </div>

            <div class="status">
              ● Connected
            </div>

          </div>


          <?php if (isset($row['error'])): ?>

            <div class="error">

              <?= htmlspecialchars($row['error']) ?>

            </div>

          <?php else: ?>


            <div class="stats-grid">

              <div class="stat">
                <span>Today</span>
                <strong><?= number_format($row['today_visits']) ?></strong>
              </div>

              <div class="stat">
                <span>Yesterday</span>
                <strong><?= number_format($row['yesterday_visits']) ?></strong>
              </div>

              <div class="stat">
                <span>This Week</span>
                <strong><?= number_format($row['week_visits']) ?></strong>
              </div>

              <div class="stat">
                <span>This Month</span>
                <strong><?= number_format($row['month_visits']) ?></strong>
              </div>

              <div class="stat">
                <span>This Year</span>
                <strong><?= number_format($row['year_visits']) ?></strong>
              </div>

            </div>


            <div class="divider"></div>


            <div class="summary">

              <div class="summary-item">

                <span>Transferred Visits</span>

                <strong>
                  <?= number_format($row['total_visits']) ?>
                </strong>

              </div>

              <div class="summary-item">

                <span>Transferred Encounters</span>

                <strong>
                  <?= number_format($row['total_encounters']) ?>
                </strong>

              </div>

            </div>

          <?php endif; ?>

        </div>

      <?php endforeach; ?>

    </div>

  </div>

</body>

</html>