<?php
/**
 * Reception topbar — replaces the markup createHeaderHome() used to render
 * (php/header.php) with the Medisoft design-system topbar (care/sections/navbar.php
 * convention). Every destination link below is the exact same destination
 * createHeaderHome() pointed at; only the visual chrome changed.
 *
 * Expects (already set by reception/index.php before this include):
 *   $section  - array, may contain 'fosaid' (facility code)
 * Reads $_SESSION directly, exactly as createHeaderHome() did.
 */
$hz_name  = $_SESSION['name'] ?? '';
$hz_role  = $_SESSION['post'] ?? '';
$hz_parts = preg_split('/\s+/', trim((string) $hz_name));
$hz_init  = strtoupper(substr($hz_parts[0] ?? '', 0, 1) . substr($hz_parts[1] ?? '', 0, 1));
if ($hz_init === '') { $hz_init = '--'; }
$hz_facility = $section['fosaid'] ?? '';
?>
<header class="hz-topbar">
  <div class="hz-title">Reception <b id="hzReceptionCrumb">Add New Patient</b></div>

  <?php if ($hz_facility !== ''): ?>
    <span class="hz-chip"><i class="fas fa-hospital"></i> <?= htmlspecialchars($hz_facility) ?></span>
  <?php endif; ?>

  <div class="hz-spacer"></div>

  <a href="cbhi/cbhi_dash.php" class="hz-icon-btn" title="CBHI Claims"><i class="fas fa-chart-line"></i></a>
  <a href="kwivuza.php" target="_blank" class="hz-icon-btn" title="Kwivuza"><i class="fas fa-arrow-up-right-from-square"></i></a>
  <a href="applicationsx.php" class="hz-icon-btn" title="Applications"><i class="fas fa-qrcode"></i></a>

  <div class="hz-user">
    <a href="userprofile.php?user=<?= urlencode($hz_name) ?>" class="hz-avatar" title="My profile"><?= htmlspecialchars($hz_init) ?></a>
    <div>
      <div style="font-weight:600;"><?= htmlspecialchars($hz_name !== '' ? $hz_name : 'User') ?></div>
      <div style="font-size:11px;color:var(--hz-muted);"><?= htmlspecialchars($hz_role) ?></div>
    </div>
  </div>

  <a href="logout.php" class="hz-btn hz-btn-primary hz-btn-sm">Logout</a>
</header>

<?php /* ===== preserved as-is: the pre-existing "Kwivuza" quick-login widget =====
   Same id="username"/id="pswd"/id="login_btn", same action="" and onsubmit
   handler homex.php always had. Only wrapped/reskinned so it sits quietly
   under the topbar instead of taking a full header row. */ ?>
<form class="hz-kwivuza-strip" method="POST" action="" onsubmit="senddata(event);alert('You are logged in..!')">
  <label for="username">Kwivuza</label>
  <input type="text" class="hz-kwivuza-strip-input" placeholder="Tel" name="username" id="username" value="">
  <input type="password" class="hz-kwivuza-strip-input" placeholder="Enter password" name="pswd" id="pswd" value="">
  <button type="submit" id="login_btn" class="hz-btn hz-btn-sm">Login</button>
</form>
