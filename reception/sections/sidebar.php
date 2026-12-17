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
 *
 * Icons are inline 20x20 line SVGs, the navigation icon style of
 * care/sections/sidebar.php (docs/MEDISOFT_DESIGN_SYSTEM.md §3.3, §3.23);
 * Worklist is care's own worklist icon. id="hzRecpSidebar" is the drawer
 * the topbar menu button opens below 992px (reception/js/reception-nav.js).
 */
?>
<aside class="hz-sidebar" id="hzRecpSidebar" aria-label="Reception navigation">
  <div class="hz-brand">
    <img src="img/medisoft.jpeg" alt="Medisoft">
    <span>Reception</span>
  </div>

  <div class="hz-menu-label">Reception</div>
  <ul class="hz-nav" id="receptionSections" role="tablist">
    <li>
      <a class="active" id="worklist-tab" data-label="Worklist" data-bs-toggle="tab" href="#worklistPane" role="tab"
         aria-controls="worklistPane" aria-selected="true">
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7.2 4.5H5.5A1.5 1.5 0 0 0 4 6v9.5A1.5 1.5 0 0 0 5.5 17h9a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5h-1.7"/><rect x="7.2" y="3" width="5.6" height="3" rx="1"/><path d="m6.9 10 1.2 1.2L10.6 8.7"/><path d="M12.4 10.6h1.2"/><path d="m6.9 13.8 1.2 1.2 2.5-2.5"/><path d="M12.4 14.4h1.2"/></svg> Worklist
      </a>
    </li>
    <li>
      <?php /* relative to the page's <base> (the Medisoft root) - "../billing/" pointed one level above the app */ ?>
      <a href="billing/">
        <svg viewBox="0 0 20 20" aria-hidden="true"><rect x="2.8" y="5.5" width="14.4" height="9" rx="1.5"/><circle cx="10" cy="10" r="2"/><path d="M5.6 8.2v3.6M14.4 8.2v3.6"/></svg> Billing
      </a>
    </li>
    <?php /* Settings link HIDDEN from the Reception sidebar (2026-10-11, requested).
       Admins still reach Settings from Applications > Medisoft Admin, or at settings/.
       To show the link again, remove the comment markers around this block
       (open: slash-star after the php tag; close: star-slash before the final php close tag)
       and put back a php open tag where the original code begins.
    ----- original code -----
       Settings: the Admin-only settings/ module (settings/index.php).
       Printed server-side for Admin only - never in the markup for anyone
       else - and every Settings page enforces the same check itself.
    require_once __DIR__ . '/../../settings/admin_guard.php';
    if (medisoft_is_admin()): ?>
    <li>
      <a href="settings/">
        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M3.5 6h8M15.5 6h1M3.5 14h2M9.5 14h7"/><circle cx="13.5" cy="6" r="1.8"/><circle cx="7.5" cy="14" r="1.8"/></svg> Settings
      </a>
    </li>
    <?php endif; ?>
    ----- end original code ----- */ ?>
  </ul>

  <?php /* 29 Nov 2026: online support chat (messages e-mailed to the Medisoft support team) */ include __DIR__ . '/support-chat.php'; ?>
  <?php /* 17 Dec 2026: the health centre under the module name (address.hc and the facility code, as in the top bar) */
  $hz_foot_hc  = isset($hz_hc) ? trim((string) $hz_hc) : '';
  $hz_foot_fac = isset($section['fosaid']) ? trim((string) $section['fosaid']) : ''; ?>
  <div class="hz-sidebar-foot">Medisoft &middot; Reception<?php if ($hz_foot_hc !== '' || $hz_foot_fac !== ''): ?><br><span class="hz-foot-hc"><?= htmlspecialchars($hz_foot_hc !== '' && $hz_foot_fac !== '' ? $hz_foot_hc . ' - ' . $hz_foot_fac : ($hz_foot_hc !== '' ? $hz_foot_hc : $hz_foot_fac)) ?></span><?php endif; ?></div>
</aside>
