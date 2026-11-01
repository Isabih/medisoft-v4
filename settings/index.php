<?php
/**
 * settings/index.php - Settings overview, the module's entry point.
 *
 * Admin-only. sections/session.php refuses anyone else server-side before
 * any output (the Reception sidebar also only prints the Settings link for
 * Admin, but that is a convenience, not the protection).
 *
 * Each system configuration area is one card here and one sidebar item in
 * sections/sidebar.php. Add new areas to both.
 */
require __DIR__ . '/sections/session.php';

$hz_settings_page  = 'overview';
$hz_settings_crumb = 'Overview';

/* Current insurance billing method, for the card's badge (read-only). */
require_once __DIR__ . '/../link2.php';
$hz_address = (new Database())->connect()->query("SELECT * FROM address WHERE address_id = 1")->fetch();
if (!$hz_address) {
  $hz_method_label = 'Not set';
} elseif ((int) $hz_address['percentage'] === 1) {
  $hz_method_label = 'Percentage' . (isset($hz_address['musa_patient_percentage']) ? ' · patient ' . (int) $hz_address['musa_patient_percentage'] . '%' : '');
} else {
  $hz_method_label = 'Ticket Modérateur';
}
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
        <div class="hz-rp-head"><h1 class="hz-rp-h1">Settings</h1></div>
        <p class="hz-st-sub">System-wide configuration for this facility. Only administrators can see this page.</p>

        <h2 class="hz-st-group">System Configuration</h2>
        <div class="hz-st-grid">
          <section class="hz-st-card">
            <div class="hz-st-card-head">
              <span class="hz-st-card-icon"><i class="fas fa-shield-alt"></i></span>
              <h3 class="hz-st-card-title">Insurance Billing</h3>
            </div>
            <p class="hz-st-card-text">Choose how insured MUSA orders are billed: a patient percentage or the Ticket Mod&eacute;rateur.</p>
            <div class="hz-st-card-foot">
              <span class="hz-badge hz-badge-info"><?= htmlspecialchars($hz_method_label) ?></span>
              <a href="insurance-coverage.php" class="hz-btn hz-btn-primary hz-btn-sm">Open <i class="fas fa-arrow-right"></i></a>
            </div>
          </section>
          <section class="hz-st-card">
            <div class="hz-st-card-head">
              <span class="hz-st-card-icon">
                <i class="fas fa-credit-card"></i>
              </span>
              <h3 class="hz-st-card-title">IremboPay</h3>
            </div>
            <p class="hz-st-card-text">
              Manage automatic and local backup payment configuration.
            </p>
            <div class="hz-st-card-foot">
              <span class="hz-badge hz-badge-info">Payment Settings</span>
              <a href="irembo-payment.php"
                 class="hz-btn hz-btn-primary hz-btn-sm">Open</a>
            </div>
          </section>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
