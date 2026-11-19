<?php
/**
 * Settings topbar — same Medisoft design-system topbar as
 * billing/sections/topbar.php and reception/sections/topbar.php (title,
 * Reception/Applications shortcuts, user identity, Logout).
 *
 * Expects $hz_settings_crumb (set by the including page): the current page
 * name shown after "Settings". Reads $_SESSION directly.
 */
$hz_s_name  = $_SESSION['name'] ?? '';
$hz_s_role  = $_SESSION['post'] ?? '';
$hz_s_parts = preg_split('/\s+/', trim((string) $hz_s_name));
$hz_s_init  = strtoupper(substr($hz_s_parts[0] ?? '', 0, 1) . substr($hz_s_parts[1] ?? '', 0, 1));
if ($hz_s_init === '') { $hz_s_init = '--'; }
?>
<header class="hz-topbar">
  <div class="hz-title">Settings <b><?= htmlspecialchars($hz_settings_crumb ?? 'Overview') ?></b></div>

  <div class="hz-spacer"></div>

  <a href="homex.php" class="hz-icon-btn" title="Reception" aria-label="Reception"><i class="fas fa-home"></i></a>
  <a href="applicationsx.php" class="hz-icon-btn" title="Applications" aria-label="Applications"><i class="fas fa-qrcode"></i></a>

  <div class="hz-user">
    <div class="hz-avatar" title="<?= htmlspecialchars($hz_s_name) ?>"><?= htmlspecialchars($hz_s_init) ?></div>
    <div class="hz-set-user-text">
      <div class="hz-user-name"><?= htmlspecialchars($hz_s_name !== '' ? $hz_s_name : 'User') ?></div>
      <div class="hz-user-role"><?= htmlspecialchars($hz_s_role) ?></div>
    </div>
  </div>

  <a href="logout.php" class="hz-btn hz-btn-primary hz-btn-sm">Logout</a>
</header>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
