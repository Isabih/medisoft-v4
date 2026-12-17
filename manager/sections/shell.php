<?php
/* =============================================================================
   shell.php — Manager module chrome (template kit look)
   UI only: topbar, sidebar, content wrapper. No data access.

   Usage:
     require __DIR__ . '/sections/shell.php';
     ms_shell_open([
       'title'    => 'Weekly IDSR report',   // <title> + breadcrumb
       'active'   => 'weekly.php',           // sidebar item to highlight
       'facility' => 'Kinyinya Health Center',
       'css'      => ['assets/css/weekly.css'] // optional extra stylesheets
     ]);
     ... page markup ...
     ms_shell_close();   // closes <main>/.shell and loads icons.js
     <script>page script</script></body></html>
   ============================================================================= */

if (!defined('MS_ASSET_VER')) define('MS_ASSET_VER', '20261011a');

function ms_nav_items()
{
    return [
        ['section' => 'Main'],
        ['href' => 'dashboard_metrics.php',             'icon' => 'activity',  'label' => 'Dashboard Metrics'],
        ['href' => 'dashboard.php',                     'icon' => 'dashboard', 'label' => 'Usage Dashboard'],
        ['href' => 'weekly.php',                        'icon' => 'calendar',  'label' => 'Weekly IDSR report'],
        ['href' => 'hmis.php',                          'icon' => 'chart',     'label' => 'HMIS reports'],
        ['href' => 'hmis_indicators.php',               'icon' => 'list',      'label' => 'HMIS indicators, diagnosis'],
        ['href' => 'hmis_malaria.php',                  'icon' => 'activity',  'label' => 'HMIS Malaria'],
        ['section' => 'Clinical services'],
        ['href' => 'hmis_monthly_report.php',           'icon' => 'baby',      'label' => 'ANC & MAT reports'],
        ['href' => 'lab_report.php',                    'icon' => 'flask',     'label' => 'Lab reports'],
        ['href' => 'ncds_record.php',                   'icon' => 'heart',     'label' => 'NCDs records'],
        ['href' => 'pcime_record.php',                  'icon' => 'user',      'label' => 'PCIME records'],
        ['section' => 'Patient management'],
        ['href' => 'client_record.php',                 'icon' => 'users',     'label' => 'Client records'],
    ];
}

function ms_shell_open(array $o)
{
    $title    = $o['title'] ?? 'Manager';
    $active   = $o['active'] ?? basename($_SERVER['PHP_SELF'] ?? '');
    $facility = $o['facility'] ?? '';
    $css      = $o['css'] ?? [];
    $v        = MS_ASSET_VER;

    // Read the logged-in user for the top bar (some pages never start the session themselves)
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) session_start();
    $fullName = isset($_SESSION['name']) ? (string) $_SESSION['name'] : '';
    $userName = $fullName !== '' ? mb_substr($fullName, 0, 28, 'UTF-8') : 'Guest';
    $initials = '';
    foreach (preg_split('/\s+/u', trim($userName)) as $part) {
        if ($part !== '' && mb_strlen($initials, 'UTF-8') < 2) $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    $h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($title) ?> · Medisoft</title>
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="assets/css/variables.css?v=<?= $v ?>">
    <link rel="stylesheet" href="assets/css/base.css?v=<?= $v ?>">
    <link rel="stylesheet" href="assets/css/layout.css?v=<?= $v ?>">
    <link rel="stylesheet" href="assets/css/components.css?v=<?= $v ?>">
    <link rel="stylesheet" href="assets/css/pages.css?v=<?= $v ?>">
    <link rel="stylesheet" href="assets/css/print.css?v=<?= $v ?>" media="print">
    <link rel="stylesheet" href="assets/css/manager.css?v=<?= $v ?>">
<?php foreach ($css as $c): ?>
    <link rel="stylesheet" href="<?= $h($c) ?>?v=<?= $v ?>">
<?php endforeach; ?>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>

    <header class="topbar">
        <button class="icon-btn ghost" id="toggleSidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
        <a class="logo" href="../homex.php"><img alt="Medisoft" src="../img/medisoft.jpeg"></a>
        <div class="logo-divider hide-sm"></div>
        <div class="crumbs hide-sm">Manager<span class="sep">—</span><strong><?= $h($title) ?></strong></div>
        <div class="spacer"></div>
<?php if ($facility !== ''): ?>
        <span class="ctx-chip hide-sm"><span class="h-icon" data-icon="home"></span> <?= $h($facility) ?></span>
<?php endif; ?>
        <a class="btn small hide-sm" href="../kwivuza.php" target="_blank" rel="noopener"><span class="h-icon" data-icon="external"></span> Kwivuza</a>
        <a class="icon-btn round" href="../homex.php" title="Home" aria-label="Home"><span class="h-icon" data-icon="home"></span></a>
        <a class="icon-btn round" href="../applicationsx.php" title="Applications" aria-label="Applications"><span class="h-icon" data-icon="dashboard"></span></a>
        <div class="user-chip">
            <div class="avatar"><?= $h($initials ?: 'U') ?></div>
            <div class="hide-sm">
                <a class="name" href="userprofile.php?user=<?= urlencode($fullName) ?>" style="color:inherit"><?= $h($userName) ?></a>
                <div class="role">Manager</div>
            </div>
            <a class="btn small" href="../logout.php" style="margin-left:8px" title="Log out" aria-label="Log out"><span class="h-icon" data-icon="logout"></span></a>
        </div>
    </header>

    <div class="shell">
        <aside class="sidebar">
<?php foreach (ms_nav_items() as $it): ?>
<?php if (isset($it['section'])): ?>
            <div class="nav-section"><?= $h($it['section']) ?></div>
<?php else: ?>
            <a class="nav-item<?= $it['href'] === $active ? ' active' : '' ?>" href="<?= $h($it['href']) ?>"><span class="nav-icon" data-icon="<?= $h($it['icon']) ?>"></span><span><?= $h($it['label']) ?></span></a>
<?php endif; ?>
<?php endforeach; ?>
            <div class="sidebar-foot"><b>Medisoft</b> · Manager<br>Dynasoft Ltd.<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html(); /* 17 Dec 2026 */ ?></div>
        </aside>

        <main class="content">
<?php
}

function ms_shell_close()
{
    $v = MS_ASSET_VER;
?>
        </main>
    </div>

    <script src="assets/js/icons.js?v=<?= $v ?>"></script>
    <script>
    document.getElementById('toggleSidebar').addEventListener('click', function () {
        if (window.matchMedia('(max-width: 900px)').matches) document.body.classList.toggle('sidebar-open');
        else document.body.classList.toggle('sidebar-collapsed');
    });
    </script>
<?php
}
