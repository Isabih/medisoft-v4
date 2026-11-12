<?php
/**
 * Settings sidebar — the settings/ module's own areas, following the
 * billing/sections/sidebar.php convention (real separate pages sharing this
 * include; clicking a link is a normal navigation).
 *
 * Lives in settings/layout/ rather than settings/sections/ because that
 * folder holds unrelated legacy files (sidenav.html, reports-header.php)
 * from an older, never-finished settings screen.
 *
 * Expects $hz_settings_page (set by the including page) to be 'overview',
 * 'insurance-billing', 'pf', 'ncd', 'etransfer', 'hiv', 'nutrition', 'asrh', 'eye', 'pharmacy', 'internal-transfer', 'maternity' or 'tables', used only to highlight
 * the current item.
 * Links are relative to the page's <base> (the Medisoft root).
 */
$hz_settings_page = $hz_settings_page ?? 'overview';
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="img/medisoft.jpeg" alt="Medisoft">
    <span>Settings</span>
  </div>

  <div class="hz-menu-label">System Configuration</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'overview' ? 'active' : '' ?>" href="settings/">
        <i class="fas fa-cog"></i> Overview
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'insurance-billing' ? 'active' : '' ?>" href="settings/insurance-billing.php">
        <i class="fas fa-shield-alt"></i> Insurance Billing
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'irembo' ? 'active' : '' ?>" href="settings/irembo.php">
        <i class="fas fa-credit-card"></i> Irembo
      </a>
      <a class="<?= $hz_settings_page === 'irembo-payment' ? 'active' : '' ?>" href="settings/irembo-payment.php">
        <i class="fas fa-credit-card"></i> IremboPay
      </a>
    </li>
  </ul>

  <div class="hz-menu-label">Deployments</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'pf' ? 'active' : '' ?>" href="settings/dashboard.php">
        <i class="fas fa-notes-medical"></i> PF Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'ncd' ? 'active' : '' ?>" href="settings/ncd_deployment.php">
        <i class="fas fa-heartbeat"></i> NCDs Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'etransfer' ? 'active' : '' ?>" href="settings/etransfer_deployment.php">
        <i class="fas fa-exchange-alt"></i> E-transfer Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'hiv' ? 'active' : '' ?>" href="settings/hiv_deployment.php">
        <i class="fas fa-ribbon"></i> HIV Care Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'nutrition' ? 'active' : '' ?>" href="settings/nutrition_deployment.php">
        <i class="fas fa-apple-alt"></i> Nutrition Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'asrh' ? 'active' : '' ?>" href="settings/asrh_deployment.php">
        <i class="fas fa-user-friends"></i> ASRH Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'eye' ? 'active' : '' ?>" href="settings/eye_deployment.php">
        <i class="fas fa-eye"></i> Eye-care Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'pharmacy' ? 'active' : '' ?>" href="settings/pharmacy_deployment.php">
        <i class="fas fa-pills"></i> Pharmacy Deployment
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'internal-transfer' ? 'active' : '' ?>" href="settings/internal_transfer_deployment.php">
        <i class="fas fa-random"></i> Internal Transfer
      </a>
    </li>
    <li>
      <a class="<?= $hz_settings_page === 'maternity' ? 'active' : '' ?>" href="settings/maternity_deployment.php">
        <i class="fas fa-baby"></i> Maternity Deployment
      </a>
    </li>
  </ul>

  <div class="hz-menu-label">Database tools</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'tables' ? 'active' : '' ?>" href="settings/tables.php">
        <i class="fas fa-database"></i> Table Resets
      </a>
    </li>
  </ul>

  <div class="hz-menu-label">Medisoft</div>
  <ul class="hz-nav">
    <li>
      <a href="homex.php">
        <i class="fas fa-clipboard-list"></i> Reception
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Settings</div>
</aside>
