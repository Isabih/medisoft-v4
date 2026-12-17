<?php
/**
 * Billing sidebar — the module's two pages plus a way back to Reception,
 * following care/sections/sidebar.php (section label + .hz-nav list with
 * 20×20 line-SVG icons, then a "Links" section to the host pages;
 * docs/MEDISOFT_DESIGN_SYSTEM.md §3.3 / §3.23).
 *
 * Expects from the including page:
 *   $hz_billing_page  'rapid-entry' or 'insurance-eligibility' (highlight only)
 *   $hz_b_root        relative path from the page's <base href> to the app
 *                     root: '../' on billing/details.php (base = detail/),
 *                     '' on billing/insurance-eligibility.php (base = root).
 *                     The two pages use different <base> folders, so bare
 *                     links like "details.php" resolved to different (and
 *                     wrong) files on each - every link is built from this.
 *
 * id="hzRecpSidebar": the drawer reception/js/reception-nav.js opens from
 * the topbar menu button below 992px (the same script Reception uses).
 */
$hz_billing_page = $hz_billing_page ?? 'rapid-entry';
$hz_b_root = $hz_b_root ?? '../';

$hz_b_icons = [
    'bolt'     => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M11 2.8 4.8 11h4.6l-.6 6.2L15.2 9h-4.6z"/></svg>',
    'eligible' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2.8 4.5 5v4.6c0 3.4 2.3 6.1 5.5 7.6 3.2-1.5 5.5-4.2 5.5-7.6V5z"/><path d="m7.6 10 1.7 1.7 3.2-3.3"/></svg>',
    'person'   => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3.2a2.3 2.3 0 1 0 0 4.6 2.3 2.3 0 0 0 0-4.6M5.4 17v-2.6A4.6 4.6 0 0 1 10 9.8a4.6 4.6 0 0 1 4.6 4.6V17"/><path d="M14.5 6.5h3M16 5v3"/></svg>',
    'external' => '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="M11.2 4.2h4.6v4.6"/><path d="M15.8 4.2 9.6 10.4"/><path d="M13.6 11.8v3.4a1.5 1.5 0 0 1-1.5 1.5H5.3a1.5 1.5 0 0 1-1.5-1.5V8.4a1.5 1.5 0 0 1 1.5-1.5h3.4"/></svg>',
];
$hz_b_items = [
    ['key' => 'rapid-entry',           'href' => 'billing/details.php',               'icon' => 'bolt',     'text' => 'Rapid Entry'],
    ['key' => 'insurance-eligibility', 'href' => 'billing/insurance-eligibility.php', 'icon' => 'eligible', 'text' => 'Insurance Eligibility'],
];
?>
<aside class="hz-sidebar" id="hzRecpSidebar" aria-label="Billing navigation">
  <div class="hz-brand">
    <img src="<?= $hz_b_root ?>img/medisoft.jpeg" alt="Medisoft">
    <span>Billing</span>
  </div>

  <div class="hz-menu-label">Billing</div>
  <ul class="hz-nav">
<?php foreach ($hz_b_items as $hz_b_it): $hz_b_on = $hz_billing_page === $hz_b_it['key']; ?>
    <li>
      <a href="<?= $hz_b_root . $hz_b_it['href'] ?>" class="<?= $hz_b_on ? 'active' : '' ?>"<?= $hz_b_on ? ' aria-current="page"' : '' ?>>
        <?= $hz_b_icons[$hz_b_it['icon']] ?> <?= $hz_b_it['text'] . "\n" ?>
      </a>
    </li>
<?php endforeach; ?>
  </ul>

  <div class="hz-menu-label">Links</div>
  <ul class="hz-nav">
    <li><a href="<?= $hz_b_root ?>reception/index.php"><?= $hz_b_icons['person'] ?> Reception</a></li>
    <li><a href="<?= $hz_b_root ?>kwivuza.php" target="_blank"><?= $hz_b_icons['external'] ?> Kwivuza</a></li>
  </ul>

  <div class="hz-sidebar-foot">Medisoft &middot; Billing<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html('yellow'); /* 17 Dec 2026 */ ?></div>
</aside>
