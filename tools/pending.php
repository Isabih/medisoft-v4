<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/php/HieStatsService.php';

$pageTitle = 'Pending Sync';
$pageSlug = 'pending';
$pageSubtitle = 'Records waiting for batch upload or retry (rhie_status 0, 2, 3)';
$showRefresh = true;

$data = (new HieStatsService())->getDashboard();
$t = $data['totals'];
$batchCron = $data['batch']['recommended_cron_minutes'] ?? 15;

require __DIR__ . '/sections/layout_start.php';
?>

<div class="kpi-grid">
  <div class="kpi-card accent-amber">
    <div class="kpi-label">Visits pending</div>
    <div class="kpi-value"><?= number_format($t['visits_pending']) ?></div>
    <div class="kpi-sub">rhie_status = 2 · ready to upload</div>
  </div>
  <div class="kpi-card accent-amber">
    <div class="kpi-label">Observations pending</div>
    <div class="kpi-value"><?= number_format($t['obs_pending']) ?></div>
    <div class="kpi-sub">Labs, vitals, meds, diagnostics</div>
  </div>
  <div class="kpi-card accent-red">
    <div class="kpi-label">Upload errors</div>
    <div class="kpi-value"><?= number_format($t['visits_error'] + $t['obs_error']) ?></div>
    <div class="kpi-sub">rhie_status = 3</div>
  </div>
  <div class="kpi-card accent-red">
    <div class="kpi-label">Retry queue</div>
    <div class="kpi-value"><?= number_format($t['retry_queue']) ?></div>
    <div class="kpi-sub">Failed transfers awaiting retry</div>
  </div>
</div>

<div class="section-head">
  <div>
    <h2>Pipeline backlog</h2>
    <p>Central registry + local staging (master batch processes these every <?= (int) $data['batch']['recommended_cron_minutes'] ?> min)</p>
  </div>
  <span class="badge badge-warn">Tracking</span>
</div>

<div class="pipeline-track">
  <?php foreach ($data['pipeline'] as $step): ?>
    <div class="pipeline-step<?= $step['count'] > 0 ? ' has-backlog' : '' ?>">
      <div class="step-count<?= $step['count'] > 0 ? ' alert' : ' ok' ?>"><?= number_format($step['count']) ?></div>
      <div class="step-label"><?= htmlspecialchars($step['label']) ?></div>
      <div class="step-desc"><?= htmlspecialchars($step['description']) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="section-head" style="margin-top:8px">
  <div>
    <h2>Pending by facility</h2>
    <p>Invalid UPIDs block all uploads — fix via UPID Collection</p>
  </div>
</div>

<div class="facility-grid">
  <?php foreach ($data['facilities'] as $row): ?>
    <?php
      $pendingTotal = ($row['visits_pending'] ?? 0) + ($row['obs_pending'] ?? 0)
        + ($row['visits_error'] ?? 0) + ($row['obs_error'] ?? 0)
        + ($row['invalid_upids'] ?? 0) + ($row['retry_queue'] ?? 0);
    ?>
    <div class="facility-card<?= !empty($row['error']) ? ' error-card' : '' ?>">
      <div class="card-top">
        <div>
          <div class="facility-name">FOSA <?= htmlspecialchars($row['fosaid']) ?></div>
          <div class="facility-db"><?= htmlspecialchars($row['db_name']) ?></div>
        </div>
        <?php if (empty($row['error'])): ?>
          <span class="status-pill <?= $pendingTotal > 0 ? 'err' : 'ok' ?>">
            <?= $pendingTotal > 0 ? $pendingTotal . ' pending' : 'Clear' ?>
          </span>
        <?php endif; ?>
      </div>

      <?php if (!empty($row['error'])): ?>
        <div class="alert-box"><?= htmlspecialchars($row['error']) ?></div>
      <?php else: ?>
        <div class="stat-row">
          <div class="mini-stat"><label>Visits ⏳</label><strong class="amber"><?= number_format($row['visits_pending']) ?></strong></div>
          <div class="mini-stat"><label>Obs ⏳</label><strong class="amber"><?= number_format($row['obs_pending']) ?></strong></div>
          <div class="mini-stat"><label>Errors</label><strong class="red"><?= number_format($row['visits_error'] + $row['obs_error']) ?></strong></div>
        </div>
        <div class="stat-row">
          <div class="mini-stat"><label>Old data</label><strong><?= number_format($row['visits_old']) ?></strong></div>
          <div class="mini-stat"><label>Invalid UPIDs</label><strong class="<?= $row['invalid_upids'] > 0 ? 'red' : 'green' ?>"><?= number_format($row['invalid_upids']) ?></strong></div>
          <div class="mini-stat"><label>Retry</label><strong class="<?= $row['retry_queue'] > 0 ? 'amber' : 'green' ?>"><?= number_format($row['retry_queue']) ?></strong></div>
        </div>
        <?php $backlog = $row['backlog'] ?? []; ?>
        <?php if (!empty($backlog)): ?>
          <div class="card-divider"></div>
          <div class="card-footer-stats" style="flex-wrap:wrap;gap:8px">
            <div><span>Registry · </span><strong style="color:var(--warning)"><?= number_format($backlog['patients_pending'] ?? 0) ?></strong></div>
            <div><span>Staged visits · </span><strong><?= number_format($backlog['visits_pending'] ?? 0) ?></strong></div>
            <div><span>Referrals · </span><strong><?= number_format($backlog['referrals_pending'] ?? 0) ?></strong></div>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/sections/layout_end.php'; ?>
