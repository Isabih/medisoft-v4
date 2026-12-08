<?php
/**
 * settings/server_speed.php - Server speed (8 Dec 2026). Admin only. Read only: it changes nothing.
 *
 * Live checks of what makes Medisoft slow on the server itself (PHP OPcache, compression, database memory, free disk
 * and memory), each with its fix, on Windows (XAMPP) and Ubuntu alike. On Ubuntu it also shows the automatic helper
 * (tools/ubuntu/medisoft-speed.sh --install-auto): installed or not, when a sign-in last asked it to run, and its
 * last report. The helper itself is started by systemd, never from this page (it needs root; Medisoft does not).
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../config/server_speed.php';

$hz_settings_page  = 'server-speed';
$hz_settings_crumb = 'Server speed';
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$win = PHP_OS_FAMILY === 'Windows';
$root = dirname(__DIR__);
$checks = [];   // [state ok|fix|warn|info, label, value, fix text]

/* PHP OPcache */
$op = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
$checks[] = ($op && !empty($op['opcache_enabled']))
    ? ['ok', 'PHP OPcache', 'on (' . round(($op['memory_usage']['used_memory'] ?? 0) / 1048576) . ' MB used)', '']
    : ['fix', 'PHP OPcache', 'off: every request reads and compiles the PHP code again',
       $win ? 'In ' . (php_ini_loaded_file() ?: 'php.ini') . ': remove the ; before zend_extension=opcache, then under [opcache] set opcache.enable=1, opcache.memory_consumption=192, opcache.max_accelerated_files=20000, opcache.revalidate_freq=2. Restart Apache (XAMPP Control Panel).'
            : 'sudo bash tools/ubuntu/medisoft-speed.sh --apply'];

/* compression */
$mods = function_exists('apache_get_modules') ? apache_get_modules() : null;
if ($mods !== null) {
    $checks[] = in_array('mod_deflate', $mods, true) && in_array('mod_filter', $mods, true)
        ? ['ok', 'Compression (mod_deflate)', 'on: pages and scripts leave the server compressed', '']
        : ['fix', 'Compression (mod_deflate)', 'off: pages travel 4-6 times bigger over the network',
           $win ? 'In C:\\xampp\\apache\\conf\\httpd.conf remove the # before LoadModule deflate_module and LoadModule filter_module, then restart Apache.'
                : 'sudo bash tools/ubuntu/medisoft-speed.sh --apply'];
} else {
    $checks[] = ['info', 'Compression (mod_deflate)', 'PHP runs outside Apache (PHP-FPM): checked by the Ubuntu helper', ''];
}

/* database memory */
try {
    $pdo = (new Database())->connect();
    $pool = (int) $pdo->query('SELECT @@innodb_buffer_pool_size')->fetchColumn();
    $dbsize = (int) $pdo->query("SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchColumn();
    $mb = fn($b) => number_format($b / 1048576) . ' MB';
    $checks[] = $pool >= min($dbsize, 512 * 1048576)
        ? ['ok', 'Database memory (innodb_buffer_pool_size)', $mb($pool) . ' for a database of ' . $mb($dbsize), '']
        : ['fix', 'Database memory (innodb_buffer_pool_size)', $mb($pool) . ' for a database of ' . $mb($dbsize) . ': most reads go to the disk',
           $win ? 'In C:\\ProgramData\\MySQL\\MySQL Server 8.0\\my.ini (section [mysqld]) set innodb_buffer_pool_size=512M (1G if the computer has 16 GB), then restart the MySQL80 service (services.msc) outside clinic hours.'
                : 'sudo bash tools/ubuntu/medisoft-speed.sh --apply (an automatic run schedules the restart for 02:30)'];
} catch (Throwable $e) {
    $checks[] = ['warn', 'Database memory', 'could not be read: ' . $e->getMessage(), ''];
}

/* disk */
$free = @disk_free_space($root); $total = @disk_total_space($root);
if ($free && $total) {
    $pct = round($free * 100 / $total);
    $checks[] = ($free < 5 * 1073741824 || $pct < 10)
        ? ['warn', 'Free disk', round($free / 1073741824, 1) . ' GB free of ' . round($total / 1073741824) . ' GB (' . $pct . '%)',
           'Free space (keep at least 15 GB): a nearly full disk freezes the whole computer when memory runs short. Medisoft itself is not what fills it.']
        : ['ok', 'Free disk', round($free / 1073741824, 1) . ' GB free (' . $pct . '%)', ''];
}

/* memory */
$freeMb = null; $totalMb = null;
if ($win && function_exists('shell_exec')) {
    $o = (string) @shell_exec('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /value 2>NUL');
    if (preg_match('/FreePhysicalMemory=(\d+)/', $o, $a) && preg_match('/TotalVisibleMemorySize=(\d+)/', $o, $b)) { $freeMb = (int) ($a[1] / 1024); $totalMb = (int) ($b[1] / 1024); }
} elseif (is_readable('/proc/meminfo')) {
    $m = (string) @file_get_contents('/proc/meminfo');
    if (preg_match('/MemAvailable:\s+(\d+)/', $m, $a) && preg_match('/MemTotal:\s+(\d+)/', $m, $b)) { $freeMb = (int) ($a[1] / 1024); $totalMb = (int) ($b[1] / 1024); }
}
if ($freeMb !== null) {
    $checks[] = $freeMb < 1024
        ? ['warn', 'Free memory', number_format($freeMb) . ' MB free of ' . number_format($totalMb) . ' MB',
           'Close what is not needed on the server (extra browsers, remote-desktop tools, editors): when memory runs out the computer stalls and pages stop loading.']
        : ['ok', 'Free memory', number_format($freeMb) . ' MB free of ' . number_format($totalMb) . ' MB', ''];
}

$st = medisoft_server_speed_status();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= $h(app_href()) ?>">
  <title>Server speed &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/css/deployments.css') ?: '1' ?>">
  <style>
    .ss-t td { vertical-align: top; padding: 10px 12px; }
    .ss-fix { font-size: 13px; color: #6b4b00; background: #fff8e6; border: 1px solid #f3d38a; border-radius: 6px; padding: 6px 9px; margin-top: 6px; }
    .ss-cmd { font-family: Consolas, monospace; background: #0f2442; color: #e6f0ff; border-radius: 6px; padding: 10px 12px; user-select: all; }
    .ss-rep { max-height: 420px; overflow: auto; font-size: 12px; background: #f6f8fb; border: 1px solid #dfe5ee; border-radius: 6px; padding: 10px; }
  </style>
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>
    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>
      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Server speed</h1>
            <p class="hz-set-sub">What makes Medisoft slow on the server computer itself, checked now (<?= $h(PHP_OS_FAMILY) ?>, PHP <?= $h(PHP_VERSION) ?>). This page only reads; it changes nothing.</p>
          </div>
          <div class="hz-rp-head-a"><a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a></div>
        </div>
        <div class="hz-dep">

          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tachometer-alt"></i> Checks</h5></div>
            <div class="card-body p-0">
              <table class="table table-sm ss-t mb-0"><tbody>
              <?php foreach ($checks as [$state, $label, $value, $fix]):
                $ic = ['ok' => 'fa-check-circle text-success', 'fix' => 'fa-times-circle text-danger', 'warn' => 'fa-exclamation-triangle text-warning', 'info' => 'fa-info-circle text-secondary'][$state]; ?>
                <tr><td style="width:34%"><i class="fas <?= $ic ?>"></i> <strong><?= $h($label) ?></strong></td>
                    <td><?= $h($value) ?><?php if ($fix !== ''): ?><div class="ss-fix"><strong>Fix:</strong> <?= $h($fix) ?></div><?php endif; ?></td></tr>
              <?php endforeach; ?>
              </tbody></table>
            </div>
          </div>

          <?php if ($st['os'] === 'Linux'): ?>
          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fab fa-linux"></i> Automatic speed setup (Ubuntu)</h5></div>
            <div class="card-body">
              <?php if (!$st['installed']): ?>
                <p class="mb-2"><i class="fas fa-times-circle text-danger"></i> <strong>Not installed on this server.</strong>
                  Once installed, the speed setup runs by itself when someone signs in (at most every 12 hours) and after each reboot,
                  and fixes Apache, PHP-FPM, OPcache and the database memory. Run this once in a terminal on the server:</p>
                <div class="ss-cmd">sudo bash <?= $h($root) ?>/tools/ubuntu/medisoft-speed.sh --install-auto</div>
                <p class="small text-muted mt-2 mb-0">It needs root once because those settings belong to the system; Medisoft only asks it to run (it cannot change what runs).</p>
              <?php else: ?>
                <p class="mb-1"><i class="fas fa-check-circle text-success"></i> <strong>Installed</strong>: runs at each sign-in (at most every 12 hours) and after each reboot.</p>
                <p class="small text-muted mb-2">Last asked by a sign-in: <?= $st['requested'] ? $h(date('Y-m-d H:i', $st['requested'])) : '&ndash;' ?> &middot;
                  last run: <?= $st['last_run'] ? $h(date('Y-m-d H:i', $st['last_run'])) : 'not yet' ?></p>
                <?php if ($st['outdated']): ?>
                  <div class="ss-fix mb-2"><strong>A newer version came with the last update.</strong> Install it (once): <span class="ss-cmd d-inline-block mt-1">sudo bash <?= $h($root) ?>/tools/ubuntu/medisoft-speed.sh --install-auto</span></div>
                <?php endif; ?>
                <?php if ($st['report'] !== ''): ?><pre class="ss-rep mb-0"><?= $h($st['report']) ?></pre><?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
          <?php else: ?>
          <div class="card shadow mb-3">
            <div class="card-body small text-muted">
              <i class="fab fa-windows"></i> On Windows (XAMPP) the fixes above are made once by hand (php.ini, httpd.conf, my.ini) and stay.
              Ubuntu servers have an automatic setup that runs when someone signs in: <code>tools/ubuntu/README.md</code>.
            </div>
          </div>
          <?php endif; ?>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
