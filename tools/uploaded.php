<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/php/HieStatsService.php';

$pageTitle = 'HIE Uploaded';
$pageSlug = 'uploaded';
$pageSubtitle = 'Visit encounters and observations successfully synced to HIE (rhie_status = 1)';
$showRefresh = true;

$data = (new HieStatsService())->getDashboard();
$batchCron = $data['batch']['recommended_cron_minutes'] ?? 15;

require __DIR__ . '/sections/layout_start.php';
?>

<div class="kpi-grid">
  <div class="kpi-card accent-green">
    <div class="kpi-label">Visits uploaded</div>
    <div class="kpi-value"><?= number_format($data['totals']['visits_uploaded']) ?></div>
    <div class="kpi-sub">VISIT_ENCOUNTER · status 1</div>
  </div>
  <div class="kpi-card accent-green">
    <div class="kpi-label">Observations uploaded</div>
    <div class="kpi-value"><?= number_format($data['totals']['obs_uploaded']) ?></div>
    <div class="kpi-sub">encounter_patients · status 1</div>
  </div>
  <div class="kpi-card accent-indigo">
    <div class="kpi-label">Uploaded today</div>
    <div class="kpi-value"><?= number_format($data['totals']['visits_today']) ?></div>
    <div class="kpi-sub">Visits synced today</div>
  </div>
  <div class="kpi-card accent-indigo">
    <div class="kpi-label">Transfers uploaded</div>
    <div class="kpi-value"><?= number_format($data['totals']['transfers_uploaded']) ?></div>
    <div class="kpi-sub">E_TRANSFER / TRANSFER_ENCOUNTER</div>
  </div>
</div>

<div class="section-head">
  <div>
    <h2>Uploaded by facility</h2>
    <p>Time breakdown for visits already on HIE</p>
  </div>
  <span class="badge badge-live">Synced</span>
</div>

<div class="facility-grid">
  <?php foreach ($data['facilities'] as $row): ?>
    <div class="facility-card<?= !empty($row['error']) ? ' error-card' : '' ?>">
      <div class="card-top">
        <div>
          <div class="facility-name">FOSA <?= htmlspecialchars($row['fosaid']) ?></div>
          <div class="facility-db"><?= htmlspecialchars($row['db_name']) ?></div>
        </div>
        <?php if (empty($row['error'])): ?>
          <span class="status-pill ok">● Synced data</span>
        <?php else: ?>
          <span class="status-pill err">● Error</span>
        <?php endif; ?>
      </div>

      <?php if (!empty($row['error'])): ?>
        <div class="alert-box"><?= htmlspecialchars($row['error']) ?></div>
      <?php else: ?>
        <div class="stat-row">
          <div class="mini-stat"><label>Today</label><strong class="green"><?= number_format($row['visits_today']) ?></strong></div>
          <div class="mini-stat"><label>Yesterday</label><strong><?= number_format($row['visits_yesterday']) ?></strong></div>
          <div class="mini-stat"><label>This week</label><strong><?= number_format($row['visits_week']) ?></strong></div>
        </div>
        <div class="stat-row">
          <div class="mini-stat"><label>This month</label><strong><?= number_format($row['visits_month']) ?></strong></div>
          <div class="mini-stat"><label>Total visits</label><strong class="green"><?= number_format($row['visits_uploaded']) ?></strong></div>
          <div class="mini-stat"><label>Observations</label><strong class="green"><?= number_format($row['obs_uploaded']) ?></strong></div>
        </div>
        <div class="card-divider"></div>
        <div class="card-footer-stats">
          <div><span>Transfers uploaded · </span><strong><?= number_format($row['transfers_uploaded']) ?></strong></div>
          <div><span>Sync rate · </span><strong><?= (int) $row['sync_rate'] ?>%</strong></div>
        </div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>


<?php require __DIR__ . '/sections/layout_end.php'; ?>
