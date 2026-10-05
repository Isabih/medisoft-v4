<?php
/**
 * Reception sidebar — top-level areas only (Worklist, Billing), following
 * care/sections/sidebar.php's own section-label + nav-list pattern.
 *
 * Individual Reception actions (Add New Patient, Get New Service, NCDS,
 * ANC, Triage, Update UPID, Paid/Not Paid/Insurance) are NOT sidebar items -
 * they live inside the Worklist pane's own action toolbar and status row
 * (see reception/index.php). The sidebar only switches between the two
 * major areas, exactly like care's sidebar only switches between Worklist/
 * Reports/Links, not between every action within them.
 *
 * "Worklist" is a Bootstrap tab trigger (data-bs-toggle="tab") - its pane
 * renders in this same page, and Bootstrap's own tab.js (already loaded)
 * shows/hides it and toggles the .active class, which hearts.css's
 * .hz-sidebar .hz-nav .active rule also uses.
 *
 * "Billing" is a REAL navigation link to the separate medisoft/billing/
 * module (its own shell/sidebar, shared with care/reception.php - see
 * MEDISOFT_DESIGN_SYSTEM.md), not an in-page tab: selecting it takes the
 * user out of Reception entirely, the same way clicking between two
 * different care pages does.
 */
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="img/medisoft.jpeg" alt="Medisoft">
    <span>Reception</span>
  </div>

  <div class="hz-menu-label">Reception</div>
  <ul class="hz-nav" id="receptionSections" role="tablist">
    <li>
      <a class="active" id="worklist-tab" data-label="Worklist" data-bs-toggle="tab" href="#worklistPane" role="tab"
         aria-controls="worklistPane" aria-selected="true">
        <i class="fas fa-clipboard-list"></i> Worklist
      </a>
    </li>
    <li>
      <?php /* relative to the page's <base> (the Medisoft root) - "../billing/" pointed one level above the app */ ?>
      <a href="billing/">
        <i class="fas fa-money-bill-alt"></i> Billing
      </a>
    </li>
    <?php
    /* Settings: the existing settings/dashboard.php ("Medisoft Admin" on
       applicationsx.php). Printed server-side for Admin only - never in the
       markup for anyone else - and the page enforces the same check itself. */
    require_once __DIR__ . '/../../settings/admin_guard.php';
    if (medisoft_is_admin()): ?>
    <li>
      <a href="settings/dashboard.php">
        <i class="fas fa-cog"></i> Settings
      </a>
    </li>
    <?php endif; ?>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Reception</div>
</aside>
