<?php
/**
 * reports_shell.php - one chrome for every Reports page (template kit look).
 *
 *   reports_shell_head([
 *     'title'    => 'Insurance billing',   // <title> and page H1
 *     'crumb'    => 'Dashboard',           // topbar breadcrumb (defaults to title)
 *     'subtitle' => 'One-line purpose...',
 *     'active'   => 'dashboard',           // sidebar key
 *     'actions'  => '<button class="btn">...</button>',  // page-header buttons (html)
 *     'head'     => '<script>...</script>',              // extra <head> html
 *   ]);
 *   ... page body ...
 *   reports_shell_foot(['scripts' => '<script src="..."></script>']);
 *
 * Presentation only - no queries here.
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!function_exists('rep_h')) {
    function rep_h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rep_initials')) {
    function rep_initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $out = '';
        foreach ($parts as $p) {
            if ($p !== '') $out .= mb_strtoupper(mb_substr($p, 0, 1));
            if (mb_strlen($out) >= 2) break;
        }
        return $out !== '' ? $out : '--';
    }
}

if (!function_exists('reports_shell_ver')) {
    function reports_shell_ver()
    {
        return '20261011a';
    }
}

if (!function_exists('reports_shell_nav')) {
    function reports_shell_nav($active)
    {
        $items = [
            ['section' => 'Reports'],
            ['key' => 'dashboard', 'href' => 'dashboard.php',        'icon' => 'dashboard', 'label' => 'Dashboard'],
            ['key' => 'invoices',  'href' => 'factures.php',         'icon' => 'file',      'label' => 'Monthly invoices'],
            ['key' => 'revenues',  'href' => 'revenues.php',         'icon' => 'chart',     'label' => 'Revenues by service'],
            ['section' => 'Medisoft'],
            ['key' => 'home',      'href' => '../homex.php',         'icon' => 'home',      'label' => 'Home'],
            ['key' => 'apps',      'href' => '../applicationsx.php', 'icon' => 'list',      'label' => 'Applications'],
            ['key' => 'kwivuza',   'href' => '../kwivuza.php',       'icon' => 'external',  'label' => 'RSSB Kwivuza', 'attr' => ' target="_blank" rel="noopener"'],
        ];
        foreach ($items as $it) {
            if (isset($it['section'])) {
                echo '<div class="nav-section">' . rep_h($it['section']) . '</div>';
                continue;
            }
            $cls = 'nav-item' . ($it['key'] === $active ? ' active' : '');
            echo '<a class="' . $cls . '" href="' . rep_h($it['href']) . '"' . ($it['attr'] ?? '') . '>'
               . '<span class="nav-icon" data-icon="' . $it['icon'] . '"></span>'
               . '<span class="nav-label">' . rep_h($it['label']) . '</span></a>';
        }
    }
}

if (!function_exists('reports_shell_head')) {
    function reports_shell_head(array $o)
    {
        $title    = (string) ($o['title'] ?? 'Reports');
        $crumb    = (string) ($o['crumb'] ?? $title);
        $subtitle = (string) ($o['subtitle'] ?? '');
        $active   = (string) ($o['active'] ?? '');
        $actions  = (string) ($o['actions'] ?? '');
        $ver      = reports_shell_ver();
        $userName = (string) ($_SESSION['name'] ?? '');
        $userRole = (string) ($_SESSION['post'] ?? '');
        $css = ['variables', 'base', 'layout', 'components', 'forms', 'modals', 'pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= rep_h($title) ?> - Reports - Medisoft</title>
<link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
<?php foreach ($css as $c): ?>
<link rel="stylesheet" href="assets/css/<?= $c ?>.css?v=<?= $ver ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="assets/css/print.css?v=<?= $ver ?>" media="print">
<link rel="stylesheet" href="assets/css/reports.css?v=<?= $ver ?>">
<?= $o['head'] ?? '' ?>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>
<body>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text" src="assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Reports</span><span class="sep">/</span><strong><?= rep_h($crumb) ?></strong></div>
  <a class="btn small" href="../homex.php">Medisoft</a>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="calendar"></span><span><?= date('D d M Y') ?></span></span>
  <div class="user-chip">
    <div class="avatar"><?= rep_h(rep_initials($userName)) ?></div>
    <div><div class="name"><?= $userName !== '' ? rep_h(mb_substr($userName, 0, 28)) : 'Please log in again' ?></div><div class="role"><?= rep_h($userRole) ?></div></div>
    <a href="../logout.php" class="btn btn-primary small" style="margin-left:10px">Logout</a>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <?php reports_shell_nav($active); ?>
    <div class="sidebar-foot"><b>Medisoft</b> · Reports<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html(); /* 17 Dec 2026 */ ?></div>
  </aside>

  <main class="content">
    <section class="page">
      <div class="page-header">
        <div class="page-title">
          <h1><?= rep_h($title) ?></h1>
          <?php if ($subtitle !== ''): ?><p><?= rep_h($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
      </div>
<?php
    }
}

if (!function_exists('reports_shell_foot')) {
    function reports_shell_foot(array $o = [])
    {
        $ver = reports_shell_ver();
?>
    </section>
  </main>
</div>

<script src="assets/js/icons.js?v=<?= $ver ?>"></script>
<script src="assets/js/ui.js?v=<?= $ver ?>"></script>
<script>
document.querySelectorAll('img[data-fallback="text"]').forEach(function (img) {
  img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
});
document.body.addEventListener('click', function (e) {
  var t = e.target.closest('[data-action="print"]'); if (t) window.print();
});
</script>
<?= $o['scripts'] ?? '' ?>
</body>
</html>
<?php
    }
}
