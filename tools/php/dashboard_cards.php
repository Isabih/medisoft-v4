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