<?php
/**
 * Settings sidebar - the module's configuration areas, following
 * billing/sections/sidebar.php: real separate pages sharing this include,
 * a short list of top-level destinations, .active from the page identity.
 *
 * Expects $hz_settings_page (set by the including page) to be 'overview'
 * or 'insurance-coverage' (Insurance Billing), used only to highlight the current item.
 */
$hz_settings_page = $hz_settings_page ?? 'overview';
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="../img/medisoft.jpeg" alt="Medisoft">
    <span>Settings</span>
  </div>

  <div class="hz-menu-label">Settings</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'overview' ? 'active' : '' ?>" href="index.php">
        <i class="fas fa-cog"></i> Overview
      </a>
    </li>
  </ul>

  <div class="hz-menu-label">System Configuration</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'insurance-coverage' ? 'active' : '' ?>" href="insurance-coverage.php">
        <i class="fas fa-shield-alt"></i> Insurance Billing
      </a>
    </li>
  </ul>

  <div class="hz-menu-label">Medisoft</div>
  <ul class="hz-nav">
    <li>
      <a href="../homex.php">
        <i class="fas fa-arrow-left"></i> Back to Reception
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Settings</div>
</aside>
