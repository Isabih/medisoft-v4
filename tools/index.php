<?php

require_once __DIR__ . '/includes/bootstrap.php';

$pageTitle = 'Command Center';
$pageSlug = 'overview';
$pageSubtitle = 'Executive overview of RHIE uploads, batch pipeline, and facility health';
$showRefresh = true;

$batchCron = 15;

$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
$extraJs = ['js/hub-dashboard.js'];

require __DIR__ . '/sections/layout_start.php';
?>

<div id="dashboardRoot">
  <div class="loading-state">
    <div class="loading-spinner"></div>
    <p>Loading RHIE metrics across all facilities…</p>
  </div>
</div>

<?php require __DIR__ . '/sections/layout_end.php'; ?>
