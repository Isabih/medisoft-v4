<?php
require_once __DIR__ . '/../../config/user_privileges.php'; ms_require_page('laboratory');   // 9 Dec 2026: every laboratory page (Settings -> User privileges)
/**
 * lab_shell.php - one chrome for every Laboratory page (results + reporting).
 *
 *   lab_shell_head([
 *     'title'      => 'Pending results',        // <title> and page H1
 *     'crumb'      => 'Pending results',        // topbar breadcrumb (defaults to title)
 *     'subtitle'   => 'One-line purpose...',
 *     'active'     => 'pending',                // sidebar key
 *     'base'       => '../',                    // path from this page to laboratory/
 *     'actions'    => '<a class="btn">...</a>',   // page-header buttons (html)
 *     'queueCount' => 3,                        // optional Results badge
 *     'head'       => '<script>...</script>',     // extra <head> html
 *   ]);
 *   ... page body ...
 *   lab_shell_foot(['scripts' => '<script>...</script>']);
 *
 * Presentation only - no queries here.
 */
require_once __DIR__ . '/../php/lab_view_helpers.php';

if (!function_exists('lab_service_name')) {
    function lab_service_name($id)
    {
        static $services = [
            1 => 'OPD', 2 => 'CPN', 3 => 'OPHTALMOLOGY', 4 => 'PF', 5 => 'MATERNITY', 6 => 'ARV',
            7 => 'PCMIE', 8 => 'SURGERY', 9 => 'DENTISTRY', 10 => 'NCDs', 11 => 'MENTAL HEALTH',
            12 => 'BABYL', 13 => 'EMERGENCY', 14 => 'ECHOGRAPHY', 15 => 'PHYSIOTHERAPY', 19 => 'ASRH',
            '' => 'Reception', 0 => 'Reception',
        ];
        return $services[$id] ?? 'Unknown';
    }
}

if (!function_exists('lab_shell_nav')) {
    function lab_shell_nav($base, $active, $count)
    {
        $items = [
            ['section' => 'Laboratory'],
            ['key' => 'results',  'href' => 'laboratory.php',                       'icon' => 'flask',     'label' => 'Results', 'count' => $count],
            ['section' => 'Reports'],
            ['key' => 'dashboard','href' => 'reporting/dashboard.php',              'icon' => 'dashboard', 'label' => 'Dashboard'],
            ['key' => 'report',   'href' => 'reporting/report.php',                 'icon' => 'list',      'label' => 'Line listing'],
            ['key' => 'labexam',  'href' => 'reporting/manage_lab_exam.php',        'icon' => 'clipboard', 'label' => 'Lab exams'],
            ['key' => 'register', 'href' => 'reporting/manage_exam_report.php',     'icon' => 'file',      'label' => 'Register report'],
            ['key' => 'byexam',   'href' => 'reporting/manage_other_report.php',    'icon' => 'activity',  'label' => 'Report by exam'],
            ['key' => 'testreport','href' => 'reporting/manage_test_report.php',    'icon' => 'chart',     'label' => 'Results report'],
            ['key' => 'hmislab',  'href' => 'reporting/hmis_lab_report.php',       'icon' => 'file',      'label' => 'HMIS Laboratory'],
            ['section' => 'Medisoft'],
            ['key' => 'home',     'href' => '../homex.php',                         'icon' => 'home',      'label' => 'Home'],
            ['key' => 'apps',     'href' => '../applicationsx.php',                 'icon' => 'dashboard', 'label' => 'Applications'],
        ];
        foreach ($items as $it) {
            if (isset($it['section'])) {
                echo '<div class="nav-section">' . lab_h($it['section']) . '</div>';
                continue;
            }
            $href = $it['href'] === '#' ? '#' : $base . $it['href'];
            $cls  = 'nav-item' . ($it['key'] === $active ? ' active' : '');
            echo '<a class="' . $cls . '" href="' . lab_h($href) . '"' . ($it['attr'] ?? '') . '>'
               . '<span class="nav-icon" data-icon="' . $it['icon'] . '"></span>'
               . '<span class="nav-label">' . lab_h($it['label']) . '</span>';
            if (isset($it['count']) && $it['count'] !== null) {
                echo '<span class="nav-count' . ($it['count'] ? ' hot' : '') . '">' . (int) $it['count'] . '</span>';
            }
            echo '</a>';
        }
    }
}

if (!function_exists('lab_shell_head')) {
    function lab_shell_head(array $o)
    {
        $base     = $o['base'] ?? '';
        $title    = (string) ($o['title'] ?? 'Laboratory');
        $crumb    = (string) ($o['crumb'] ?? $title);
        $subtitle = (string) ($o['subtitle'] ?? '');
        $active   = (string) ($o['active'] ?? '');
        $actions  = (string) ($o['actions'] ?? '');
        $count    = array_key_exists('queueCount', $o) ? $o['queueCount'] : null;
        $ver  = '20261117a';
        $userName = (string) ($_SESSION['name'] ?? '');
        $userRole = (string) ($_SESSION['post'] ?? '');
        $css = ['variables', 'base', 'layout', 'components', 'forms', 'modals', 'pages'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= lab_h($title) ?> - Laboratory - Medisoft</title>
<link rel="shortcut icon" href="<?= $base ?>../img/favicon.ico" type="image/x-icon">
<?php foreach ($css as $c): ?>
<link rel="stylesheet" href="<?= $base ?>assets/css/<?= $c ?>.css?v=<?= $ver ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= $base ?>assets/css/print.css?v=<?= $ver ?>" media="print">
<link rel="stylesheet" href="<?= $base ?>assets/css/lab.css?v=<?= $ver ?>">
<?= $o['head'] ?? '' ?>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>
<body>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text" src="<?= $base ?>assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Laboratory</span><span class="sep">/</span><strong><?= lab_h($crumb) ?></strong></div>
  <a class="btn small" href="<?= $base ?>../homex.php">Medisoft</a>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="calendar"></span><span><?= date('D d M Y') ?></span></span>
  <div class="user-chip">
    <div class="avatar"><?= lab_h(lab_initials($userName)) ?></div>
    <div><div class="name"><?= lab_h($userName) ?></div><div class="role"><?= lab_h($userRole) ?></div></div>
    <a href="<?= $base ?>../logout.php" class="btn btn-primary small" style="margin-left:10px">Logout</a>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <?php lab_shell_nav($base, $active, $count); ?>
    <div class="sidebar-foot"><b>Medisoft</b> · Laboratory<?php require_once __DIR__ . '/../../config/facility_name.php'; echo medisoft_facility_foot_html(); /* 17 Dec 2026 */ ?></div>
  </aside>

  <main class="content">
    <section class="page">
      <div class="page-header">
        <div class="page-title">
          <h1><?= lab_h($title) ?></h1>
          <?php if ($subtitle !== ''): ?><p><?= lab_h($subtitle) ?></p><?php endif; ?>
        </div>
        <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
      </div>
<?php
    }
}

if (!function_exists('lab_shell_foot')) {
    function lab_shell_foot(array $o = [])
    {
        $base = $o['base'] ?? '';
        $ver  = '20261117a';
?>
    </section>
  </main>
</div>

<!-- Find patient (insurance, code, name...) -->
<div class="modal-overlay" id="findModal" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="ava-lg" style="background:var(--primary-light);color:var(--primary-dark)"><span class="h-icon" data-icon="search" style="width:24px;height:24px"></span></div>
      <div class="hd-body"><h2>Find patient</h2><div class="pat-sub">Search by insurance, code or name. Any patient, any day.</div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><iframe class="lab-find-frame" data-src="<?= $base ?>../php/find.php?service=22" title="Find patient"></iframe></div>
  </div>
</div>

<script src="<?= $base ?>assets/js/icons.js?v=<?= $ver ?>"></script>
<script src="<?= $base ?>assets/js/ui.js?v=<?= $ver ?>"></script>
<script src="<?= $base ?>assets/js/lab.js?v=<?= @filemtime(__DIR__ . '/../assets/js/lab.js') ?: $ver ?>"></script><!-- 17 Dec 2026: the file date, so an update reaches the browser at once -->
<?= $o['scripts'] ?? '' ?>
</body>
</html>
<?php
    }
}
