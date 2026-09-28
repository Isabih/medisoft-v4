<?php
/**
 * Billing topbar — replaces the decorative header row that used to live in
 * detail/sections/navbar.php (logo, user name, Kwivuza/Home/Applications/
 * Logout links) with the Medisoft design-system topbar (care/sections/navbar.php
 * convention). Every destination link below is the exact same destination
 * the old navbar.php pointed at; only the visual chrome changed. The
 * "Search Patient" / "Not Completed" triggers are NOT here - they're
 * Rapid-Entry-specific, so they stay in billing/details.php's own page
 * header rather than this shared topbar (Insurance Eligibility has no use
 * for them).
 */
$hz_b_name  = $_SESSION['name'] ?? '';
$hz_b_role  = $_SESSION['post'] ?? '';
$hz_b_parts = preg_split('/\s+/', trim((string) $hz_b_name));
$hz_b_init  = strtoupper(substr($hz_b_parts[0] ?? '', 0, 1) . substr($hz_b_parts[1] ?? '', 0, 1));
if ($hz_b_init === '') { $hz_b_init = '--'; }
?>
<header class="hz-topbar">
  <div class="hz-title">Billing <b id="hzBillingCrumb"><?= $hz_billing_page === 'insurance-eligibility' ? 'Insurance Eligibility' : 'Rapid Entry' ?></b></div>

  <div class="hz-spacer"></div>

  <a href="../homex.php" class="hz-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
  <a href="../kwivuza.php" target="_blank" class="hz-icon-btn" title="Kwivuza"><i class="fas fa-external-link-alt"></i></a>
  <a href="../applicationsx.php" class="hz-icon-btn" title="Applications"><i class="fas fa-qrcode"></i></a>

  <div class="hz-user">
    <div class="hz-avatar" title="<?= htmlspecialchars($hz_b_name) ?>"><?= htmlspecialchars($hz_b_init) ?></div>
    <div>
      <div style="font-weight:600;"><?= htmlspecialchars($hz_b_name !== '' ? $hz_b_name : 'User') ?></div>
      <div style="font-size:11px;color:var(--hz-muted);"><?= htmlspecialchars($hz_b_role) ?></div>
    </div>
  </div>

  <a href="../logout.php" class="hz-btn hz-btn-primary hz-btn-sm">Logout</a>
</header>
