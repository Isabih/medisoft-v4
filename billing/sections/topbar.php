<?php
/**
 * Billing topbar — replaces the decorative header row that used to live in
 * detail/sections/navbar.php (logo, user name, Kwivuza/Home/Applications/
 * Logout links) with the Medisoft design-system topbar (care/sections/navbar.php
 * convention). Every destination link below is the exact same destination
 * the old navbar.php pointed at; only the visual chrome changed. The
 * "Search Patient" / "Waiting List" triggers are NOT here - they're
 * Rapid-Entry-specific, so they stay in billing/details.php's own page
 * header rather than this shared topbar (Insurance Eligibility has no use
 * for them).
 *
 * Links are built from $hz_b_root (relative path from the page's <base> to
 * the app root - see sections/sidebar.php): the two Billing pages use
 * different <base> folders, so the old fixed "../homex.php" pointed above
 * the app root on Insurance Eligibility.
 */
$hz_b_name  = $_SESSION['name'] ?? '';
$hz_b_role  = $_SESSION['post'] ?? '';
$hz_b_parts = preg_split('/\s+/', trim((string) $hz_b_name));
$hz_b_init  = strtoupper(substr($hz_b_parts[0] ?? '', 0, 1) . substr($hz_b_parts[1] ?? '', 0, 1));
if ($hz_b_init === '') { $hz_b_init = '--'; }
$hz_b_root = $hz_b_root ?? '../';   // set by the page - see sections/sidebar.php
?>
<header class="hz-topbar">
  <?php /* Opens the sidebar as a drawer below 992px (reception/js/reception-nav.js,
     shared with Reception; hidden on wider screens by billing.css). */ ?>
  <button type="button" class="hz-icon-btn hz-recp-navbtn" id="hzRecpNavBtn"
          aria-controls="hzRecpSidebar" aria-expanded="false" aria-label="Menu" title="Menu">
    <i class="fas fa-bars"></i>
  </button>
  <div class="hz-title">Billing <b id="hzBillingCrumb"><?= $hz_billing_page === 'insurance-eligibility' ? 'Insurance Eligibility' : 'Rapid Entry' ?></b></div>

  <div class="hz-spacer"></div>

  <a href="<?= $hz_b_root ?>homex.php" class="hz-icon-btn" title="Reception" aria-label="Reception"><i class="fas fa-home"></i></a>
  <a href="<?= $hz_b_root ?>kwivuza.php" target="_blank" class="hz-icon-btn" title="Kwivuza" aria-label="Kwivuza"><i class="fas fa-external-link-alt"></i></a>
  <a href="<?= $hz_b_root ?>applicationsx.php" class="hz-icon-btn" title="Applications" aria-label="Applications"><i class="fas fa-qrcode"></i></a>

  <div class="hz-user">
    <div class="hz-avatar" title="<?= htmlspecialchars($hz_b_name) ?>"><?= htmlspecialchars($hz_b_init) ?></div>
    <div class="hz-user-text">
      <div class="hz-user-name"><?= htmlspecialchars($hz_b_name !== '' ? $hz_b_name : 'User') ?></div>
      <div class="hz-user-role"><?= htmlspecialchars($hz_b_role) ?></div>
    </div>
  </div>

  <a href="<?= $hz_b_root ?>logout.php" class="hz-btn hz-btn-primary hz-btn-sm">Logout</a>
</header>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
