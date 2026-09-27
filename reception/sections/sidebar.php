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
 * These two links are Bootstrap tab triggers (data-bs-toggle="tab"): both
 * panes render in reception/index.php's single request, and Bootstrap's own
 * tab.js (already loaded) shows/hides them and toggles the .active class -
 * which hearts.css's .hz-sidebar .hz-nav .active rule also uses, so the
 * current area highlights with no extra JS.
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
      <a id="billing-tab" data-label="Billing" data-bs-toggle="tab" href="#billingPane" role="tab"
         aria-controls="billingPane" aria-selected="false">
        <i class="fas fa-money-bill-alt"></i> Billing
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Reception</div>
</aside>
