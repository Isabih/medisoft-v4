<?php
/**
 * settings/insurance-coverage.php — Admin-only. Insurance / Coverage area.
 *
 * PLACEHOLDER: this establishes the page, its place in the Settings
 * navigation and its three future sections (Medical Acts, Products,
 * Consumables) only. Nothing here reads, stores or applies a percentage,
 * and no billing / PAYER / invoice / receipt calculation is affected. The
 * real configuration will be built on the existing tables that hold medical
 * acts, products and consumables once those are identified - no table or
 * column is assumed here.
 *
 * Same gate as settings/index.php, before any output.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_settings_page  = 'insurance-coverage';
$hz_settings_crumb = 'Insurance / Coverage';

$hz_coverage_areas = [
  ['icon' => 'fas fa-stethoscope', 'title' => 'Medical Acts', 'desc' => 'Insurance percentage applied to medical acts.'],
  ['icon' => 'fas fa-pills',       'title' => 'Products',     'desc' => 'Insurance percentage applied to products.'],
  ['icon' => 'fas fa-box-open',    'title' => 'Consumables',  'desc' => 'Insurance percentage applied to consumables.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Insurance / Coverage &middot; Medisoft Settings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Insurance / Coverage</h1>
            <p class="hz-set-sub">Insurance percentages for medical acts, products and consumables.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-set-notice" role="note">
          <i class="fas fa-info-circle"></i>
          <p><b>Not configured yet.</b> This area is being prepared. Nothing set here is stored or applied yet, and
            billing continues to work exactly as it does today.</p>
        </div>

        <div class="hz-set-grid">
          <?php foreach ($hz_coverage_areas as $hz_area): ?>
            <section class="hz-set-card">
              <div class="hz-set-card-head">
                <span class="hz-set-icon"><i class="<?= $hz_area['icon'] ?>"></i></span>
                <h3 class="hz-set-card-title"><?= htmlspecialchars($hz_area['title']) ?></h3>
                <span class="hz-badge hz-badge-muted">Not available yet</span>
              </div>
              <p class="hz-set-card-desc"><?= htmlspecialchars($hz_area['desc']) ?></p>
            </section>
          <?php endforeach; ?>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
