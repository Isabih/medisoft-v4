<?php
/**
 * settings/insurance-coverage.php - Insurance / Coverage configuration area.
 *
 * Placeholder only: establishes the page, its navigation and its three
 * sections (Medical Acts, Products, Consumables). Nothing here reads or
 * writes the database and nothing here affects billing - the configuration
 * itself will be built on the existing tables and billing logic once they
 * have been reviewed.
 *
 * Admin-only, enforced server-side by sections/session.php.
 */
require __DIR__ . '/sections/session.php';

$hz_settings_page  = 'insurance-coverage';
$hz_settings_crumb = 'Insurance / Coverage';

$hz_coverage_areas = [
  ['icon' => 'fa-stethoscope', 'title' => 'Medical Acts', 'text' => 'Insurance percentage applied to medical acts.'],
  ['icon' => 'fa-pills',       'title' => 'Products',     'text' => 'Insurance percentage applied to products.'],
  ['icon' => 'fa-syringe',     'title' => 'Consumables',  'text' => 'Insurance percentage applied to consumables.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/sections/head.php'; ?>
</head>
<body class="hz-body">
  <div class="hz-app">
    <?php include __DIR__ . '/sections/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/sections/topbar.php'; ?>

      <div class="hz-content">
        <div class="hz-rp-head">
          <h1 class="hz-rp-h1">Insurance / Coverage</h1>
          <div class="hz-rp-head-a">
            <a href="index.php" class="hz-btn hz-btn-sm"><i class="fas fa-arrow-left"></i> Settings</a>
          </div>
        </div>
        <p class="hz-st-sub">Configure insurance percentages for medical acts, products and consumables.</p>

        <div class="hz-st-notice">
          <i class="fas fa-info-circle"></i>This area is not available yet. Billing continues to use its current insurance rules.
        </div>

        <div class="hz-st-grid">
          <?php foreach ($hz_coverage_areas as $hz_area): ?>
            <section class="hz-st-card">
              <div class="hz-st-card-head">
                <span class="hz-st-card-icon"><i class="fas <?= $hz_area['icon'] ?>"></i></span>
                <h3 class="hz-st-card-title"><?= htmlspecialchars($hz_area['title']) ?></h3>
              </div>
              <p class="hz-st-card-text"><?= htmlspecialchars($hz_area['text']) ?></p>
              <div class="hz-rp-state is-idle">
                <i class="fas fa-sliders-h"></i>
                <b>Not configured yet</b>
              </div>
            </section>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
