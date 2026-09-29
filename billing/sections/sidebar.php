<?php
/**
 * Billing sidebar — the module's two areas, following care/reception's own
 * sidebar convention (a short list of top-level destinations, not every
 * action within them). Unlike Reception's Worklist/Billing switch (two
 * Bootstrap tab-panes in one page), these are real separate pages sharing
 * this include, exactly like care/worklist.php and care/reports.php share
 * care/sections/sidebar.php - clicking a link here is a normal navigation.
 *
 * Expects $hz_billing_page (set by the including page) to be 'rapid-entry'
 * or 'insurance-eligibility', used only to highlight the current item.
 */
$hz_billing_page = $hz_billing_page ?? 'rapid-entry';
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="../img/medisoft.jpeg" alt="Medisoft">
    <span>Billing</span>
  </div>

  <div class="hz-menu-label">Billing</div>
  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_billing_page === 'rapid-entry' ? 'active' : '' ?>" href="details.php">
        <i class="fas fa-bolt"></i> Rapid Entry
      </a>
    </li>
    <li>
      <a class="<?= $hz_billing_page === 'insurance-eligibility' ? 'active' : '' ?>" href="insurance-eligibility.php">
        <i class="fas fa-notes-medical"></i> Insurance Eligibility
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Billing</div>
</aside>
