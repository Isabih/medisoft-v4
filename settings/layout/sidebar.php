<?php
/**
 * Settings sidebar — drawn from settings/layout/registry.php (23 Nov 2026), the same list as the overview cards,
 * so the menu and the overview can never disagree. Real separate pages share this include (the
 * billing/sections/sidebar.php convention); clicking a link is a normal navigation.
 *
 * Lives in settings/layout/ rather than settings/sections/ because that
 * folder holds unrelated legacy files (sidenav.html, reports-header.php)
 * from an older, never-finished settings screen.
 *
 * Expects $hz_settings_page (set by the including page) to be 'overview',
 * 'insurance-billing', 'pf', 'ncd', 'etransfer', 'hiv', 'nutrition', 'asrh', 'eye', 'pharmacy', 'internal-transfer' or 'tables', used only to highlight
 * the current item.
 * Links are relative to the page's <base> (the Medisoft root).
 */
require_once __DIR__ . '/registry.php';
$hz_settings_page = $hz_settings_page ?? 'overview';
?>
<aside class="hz-sidebar">
  <div class="hz-brand">
    <img src="img/medisoft.jpeg" alt="Medisoft">
    <span>Settings</span>
  </div>

  <ul class="hz-nav">
    <li>
      <a class="<?= $hz_settings_page === 'overview' ? 'active' : '' ?>" href="settings/">
        <i class="fas fa-th-large"></i> Overview
      </a>
    </li>
  </ul>

  <?php foreach (HZ_SETTINGS_GROUPS as $hz_sb_key => $hz_sb_grp): ?>
    <div class="hz-menu-label"><?= htmlspecialchars($hz_sb_grp['label']) ?></div>
    <ul class="hz-nav">
      <?php foreach ($hz_sb_grp['items'] as $hz_sb_it): ?>
        <li>
          <a class="<?= $hz_settings_page === $hz_sb_it['id'] ? 'active' : '' ?>" href="<?= htmlspecialchars($hz_sb_it['href']) ?>"
             title="<?= htmlspecialchars($hz_sb_it['what']) ?>">
            <i class="fas <?= htmlspecialchars($hz_sb_it['icon']) ?>"></i> <?= htmlspecialchars($hz_sb_it['menu'] ?? $hz_sb_it['label']) ?>
            <?php if (!empty($hz_sb_it['danger'])): ?><i class="fas fa-exclamation-triangle" style="margin-left:auto;font-size:10px;opacity:.75" title="Can delete or rewrite data"></i><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endforeach; ?>

  <div class="hz-menu-label">Medisoft</div>
  <ul class="hz-nav">
    <li>
      <a href="homex.php">
        <i class="fas fa-clipboard-list"></i> Reception
      </a>
    </li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Settings<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html('yellow'); /* 17 Dec 2026 */ ?></div>
</aside>
