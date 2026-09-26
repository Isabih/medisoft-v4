<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>NCDs Deployment - Settings</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php $d=2; include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <?php
      require "../php/reports-header.php";
      createHeaderDash('home', 'NCDs Deployment', 'HEARTS360');
      ?>
<?php
/* =============================================================================
   HEARTS360 (NCD module) deployment - one-screen summary.
   Rewritten 2026-09-24 (Ubuntu / XAMPP-for-Linux ready, simplified for the end user).

   What the page does:
     1. PHP below reads FILES only (module folder, nightly job, tile, backups).
     2. The script at the bottom asks hearts360/db/summary.php (read-only) what is
        in the database: tables, views, migrations, old hearts360_v2.
     3. When there is NO old stand-alone hearts360_v2 to import, it creates the
        empty ncd_ tables and views AUTOMATICALLY (migrate.php?action=up&legacy=none).
        A newer migration is applied automatically (after a backup), and a missing
        or broken table/view is re-created automatically (migrate.php?action=heal).
     4. An old hearts360_v2 is never imported by itself: that moves another
        database's tables, so the page asks first and backs it up before.

   Same backend as before: every db/ page it calls is unchanged and still answers
   only from localhost or an admin / titulaire session.
   NOT ON THIS PAGE, ON PURPOSE: migrate.php?action=rollback_import (see RUNBOOK.md).
   ============================================================================= */
$H     = realpath(__DIR__ . '/../hearts360');
$H_URL = '../hearts360/';
$H_DB  = $H_URL . 'db/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';

/* The user Apache runs as - needed in the terminal commands shown on Ubuntu.
   XAMPP for Linux (/opt/lampp) runs Apache as "daemon", Ubuntu's apache2 as "www-data". */
$WEB_USER = 'www-data';
if (!$IS_WIN) {
    if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
        $pw = @posix_getpwuid(posix_geteuid());
        if (!empty($pw['name']) && $pw['name'] !== 'root') { $WEB_USER = $pw['name']; }
    } elseif ($H && strpos($H, '/opt/lampp/') === 0) {
        $WEB_USER = 'daemon';
    }
}

function ncd_path(string $s): string { return PHP_OS_FAMILY === 'Windows' ? str_replace('/', '\\', $s) : str_replace('\\', '/', $s); }
function ncd_ago(int $ts): string
{
    $s = time() - $ts;
    if ($s < 3600)  { return max(1, (int) round($s / 60)) . ' min ago'; }
    if ($s < 86400) { return (int) round($s / 3600) . ' h ago'; }
    return (int) round($s / 86400) . ' day(s) ago';
}
/* one line of the checklist: state = done | warn | todo | info ; fix = what to do (optional) */
function ncd_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

$CHECKS = [];

/* ---------- module files ---------- */
if (!$H || !is_dir($H)) {
    $CHECKS[] = ncd_row('todo', 'Module files', 'The hearts360 folder is not inside Medisoft.', 'Copy the hearts360 folder into ' . ncd_path(dirname(__DIR__) . '/hearts360') . ', then reload this page.');
} else {
    $need = ['db/migrate.php', 'db/summary.php', 'includes/db_link.php', 'link.php', 'index.html', 'api', 'bin', 'sso_bridge.php'];
    $missing = array_values(array_filter($need, fn($f) => !file_exists($H . '/' . $f)));
    $CHECKS[] = $missing
        ? ncd_row('todo', 'Module files', 'Missing: ' . implode(', ', $missing), 'Copy the missing file(s) from a working hearts360 folder.')
        : ncd_row('done', 'Module files', 'All in place');

    $stray = [];
    if (is_file($H . '/db/local-override.php')) { $stray[] = $H . '/db/local-override.php'; }
    if (is_file($H . '/.env'))                  { $stray[] = $H . '/.env'; }
    foreach (glob($H . '/db/_cleanup_*.php') ?: [] as $f) { $stray[] = $f; }
    if ($stray) {
        $CHECKS[] = ncd_row(is_file($H . '/db/local-override.php') ? 'todo' : 'warn', 'Leftover files',
            count($stray) . ' file(s) that must not be on a live server',
            ($IS_WIN ? 'Delete: ' . implode(', ', array_map('ncd_path', $stray)) : 'sudo rm ' . implode(' ', array_map('escapeshellarg', $stray))));
    }

    /* writable folders - on Ubuntu the files often belong to whoever copied them */
    $notW = [];
    foreach (['db/backups', 'db/logs', 'bin'] as $d) {
        $p = $H . '/' . $d;
        if (is_dir($p) ? !is_writable($p) : !is_writable(dirname($p))) { $notW[] = $p; }
    }
    if ($notW) {
        $CHECKS[] = ncd_row('warn', 'Folder permissions', 'Apache cannot write to: ' . implode(', ', array_map(fn($p) => basename(dirname($p)) . '/' . basename($p), $notW)),
            $IS_WIN ? 'Give the Apache account write access to those folders.'
                    : 'sudo mkdir -p ' . escapeshellarg($H . '/db/backups') . ' && sudo chown -R ' . $WEB_USER . ':' . $WEB_USER . ' ' . implode(' ', array_map('escapeshellarg', $notW)));
    }
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '8.0.0', '>=')
    ? ncd_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : ncd_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The module needs PHP 8 or newer.');

/* ---------- NCDs tile on Clinical Services ---------- */
$appFile = __DIR__ . '/../applications1x.php';
$appSrc  = is_file($appFile) ? (string) file_get_contents($appFile) : '';
if ($appSrc === '') {
    $CHECKS[] = ncd_row('warn', 'NCDs button', 'applications1x.php not found');
} elseif (strpos($appSrc, 'hearts360/sso_bridge.php') !== false) {
    $CHECKS[] = ncd_row('done', 'NCDs button', 'Clinical Services &rarr; NCDs opens the module (no second login)');
} else {
    $CHECKS[] = ncd_row('todo', 'NCDs button', 'Clinical Services &rarr; NCDs does not open the module yet',
        'In applications1x.php point the NCDs tile at hearts360/sso_bridge.php.');
}

/* ---------- nightly job ---------- */
$installCmd = $IS_WIN
    ? 'Right-click ' . ncd_path(($H ?: '') . '/bin/install_daily_task.bat') . ' > Run as administrator'
    : 'sudo bash ' . ($H ?: '/opt/lampp/htdocs/hie/medisoft/hearts360') . '/bin/install_daily_task.sh';
$jobOk = false;
if ($IS_WIN) {
    $bat = ($H ?: '') . '/bin/run_recompute.bat';
    $phpExe = '';
    if (is_file($bat) && preg_match('/set\s+"?PHP_EXE=([^"\r\n]+)"?/i', (string) file_get_contents($bat), $m)) { $phpExe = trim($m[1]); }
    if ($phpExe !== '' && !is_file($phpExe)) {
        $CHECKS[] = ncd_row('todo', 'Nightly job', 'run_recompute.bat points at a PHP that does not exist: ' . $phpExe, 'Edit the PHP_EXE line in bin\\run_recompute.bat.');
    }
} else {
    $cron = '/etc/cron.d/hearts360';
    $jobOk = is_file($cron) && strpos((string) @file_get_contents($cron), (string) $H) !== false;
    $sh = ($H ?: '') . '/bin/run_recompute.sh';
    if (!is_file($sh)) {
        $CHECKS[] = ncd_row('todo', 'Nightly job', 'bin/run_recompute.sh is missing', 'Copy it from a working hearts360 folder.');
    }
}
$lastRun = null; $bySelf = false;
foreach ([($H ?: '') . '/bin/recompute_status.log', ($H ?: '') . '/db/logs/recompute_status.log'] as $lf) {
    if (!is_file($lf)) { continue; }
    $fh = fopen($lf, 'rb'); $size = filesize($lf);
    fseek($fh, max(0, $size - 16384)); $tail = (string) fread($fh, 16384); fclose($fh);
    if (preg_match_all('/^\[(\d{4}-\d{2}-\d{2})T[\d:]+[^\]]*\] recompute_status/m', $tail, $mm) && ($lastRun === null || end($mm[1]) > $lastRun)) {
        $lastRun = end($mm[1]);
        $hp = strrpos($tail, '---- ');
        $bySelf = $hp !== false && strpos(substr($tail, $hp, 200), 'run by the module') !== false;
    }
}
$age = $lastRun === null ? null : (int) floor((strtotime(date('Y-m-d')) - strtotime($lastRun)) / 86400);
$jobName = $IS_WIN ? 'Task Scheduler job' : 'daily job (cron, 01:00)';
if (!$IS_WIN && !$jobOk) {
    $CHECKS[] = ncd_row('todo', 'Nightly job', 'The ' . $jobName . ' is not installed' . ($lastRun ? ' (last run ' . $lastRun . ($bySelf ? ', started by the module itself' : '') . ')' : ''),
        'Run once in a terminal: ' . $installCmd);
} elseif ($lastRun === null) {
    $CHECKS[] = ncd_row('warn', 'Nightly job', ($IS_WIN ? 'No run recorded yet' : 'Installed, has not run yet'),
        $IS_WIN ? $installCmd . ', then double-click bin\\run_recompute.bat to test.' : 'To test now: sudo -u ' . $WEB_USER . ' bash ' . $H . '/bin/run_recompute.sh');
} elseif ($age > 1) {
    $CHECKS[] = ncd_row('warn', 'Nightly job', 'Last run ' . $lastRun . ' (' . $age . ' days ago)', 'Check that the ' . $jobName . ' still exists: ' . $installCmd);
} else {
    $CHECKS[] = ncd_row('done', 'Nightly job', 'Last run ' . $lastRun . ($age === 0 ? ' (today)' : ' (yesterday)'));
}

/* ---------- facility name ---------- */
$facFile = ($H ?: '') . '/api/facility-config.php';
if (is_file($facFile)) {
    $cfg = @include $facFile;
    if (is_array($cfg) && isset($cfg['schema'])) {
        $CHECKS[] = ncd_row('todo', 'Facility settings', "'schema' is set in api/facility-config.php", "Remove the 'schema' line - the Medisoft database is the facility now.");
    } else {
        $CHECKS[] = ncd_row('done', 'Facility settings', (is_array($cfg) && isset($cfg['facility'])) ? $e($cfg['facility']) : 'Automatic (from Medisoft)');
    }
}

/* ---------- backups on disk ---------- */
$backups = [];
foreach (glob(($H ?: '/nonexistent') . '/db/backups/*.sql') ?: [] as $f) {
    $backups[] = ['name' => basename($f), 'mtime' => filemtime($f), 'bytes' => filesize($f)];
}
usort($backups, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
$CHECKS[] = $backups
    ? ncd_row('done', 'Last backup', $e($backups[0]['name']) . ' &middot; ' . round($backups[0]['bytes'] / 1048576, 1) . ' MB &middot; ' . ncd_ago($backups[0]['mtime']))
    : ncd_row('info', 'Last backup', 'None yet - press <em>Back up now</em> before any update');

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));
?>
      <style>
        #ncd .card { height: auto; background-color: #fff; border-radius: .35rem; }
        #ncd .tile { border: 1px solid #e5e7eb; border-radius: .35rem; padding: .75rem .9rem; background: #fff; height: 100%; }
        #ncd .tile .lbl { font-size: 12px; color: #6b7280; text-transform: uppercase; letter-spacing: .03em; }
        #ncd .tile .val { font-size: 24px; font-weight: 700; line-height: 1.2; margin-top: 2px; }
        #ncd .tile .sub { font-size: 12px; color: #6b7280; }
        #ncd .tile.ok  { border-left: 4px solid #16a34a; }
        #ncd .tile.bad { border-left: 4px solid #dc2626; }
        #ncd .tile.mid { border-left: 4px solid #d97706; }
        #ncd .tile.wait { border-left: 4px solid #9ca3af; }
        #ncd .checks td { vertical-align: top; padding: .45rem .6rem; font-size: 14px; }
        #ncd .checks td:first-child { white-space: nowrap; width: 1%; font-weight: 600; }
        #ncd .fix { font-size: 13px; margin-top: 3px; }
        #ncd code.cmd { display: inline-block; background: #f3f4f6; color: #111827; padding: 2px 6px; border-radius: 4px; user-select: all; word-break: break-all; }
        #ncd #ncd-banner { font-size: 16px; }
        #ncd #ncd-log { white-space: pre-wrap; max-height: 320px; overflow: auto; font-size: 12px; }
        #ncd .adv .btn { margin: 0 .35rem .4rem 0; }
        #ncd summary { cursor: pointer; font-weight: 600; }
        #ncd .done { color: #15803d; } #ncd .warn { color: #b45309; } #ncd .todo { color: #b91c1c; }
      </style>

      <div id="ncd" class="pb-4">

        <!-- ============ status ============ -->
        <div class="card shadow mb-3">
          <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between">
              <h4 class="mb-2 mr-3"><i class="fas fa-heartbeat text-danger"></i> NCD module (HEARTS360)</h4>
              <div class="mb-2">
                <button type="button" id="ncd-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
                <button type="button" id="ncd-backup" class="btn btn-sm btn-outline-primary"><i class="fas fa-database"></i> Back up now</button>
                <a href="<?= $H_URL ?>sso_bridge.php" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open NCD module</a>
              </div>
            </div>
            <div id="ncd-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

            <div class="row">
              <?php foreach ([
                ['db',      'Database',     'fa-server'],
                ['tables',  'Tables',       'fa-table'],
                ['views',   'Views',        'fa-eye'],
                ['migr',    'Migrations',   'fa-list-ol'],
                ['patients','NCD patients', 'fa-user-injured'],
                ['test',    'Self-test',    'fa-stethoscope'],
              ] as [$k, $label, $icon]): ?>
                <div class="col-6 col-md-4 col-lg-2 mb-3">
                  <div class="tile wait" data-tile="<?= $k ?>">
                    <div class="lbl"><i class="fas <?= $icon ?>"></i> <?= $label ?></div>
                    <div class="val">&hellip;</div>
                    <div class="sub">&nbsp;</div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <div id="ncd-action" class="d-none"></div>
            <pre id="ncd-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
          </div>
        </div>

        <!-- ============ what to fix ============ -->
        <div class="card shadow mb-3">
          <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
          <div class="card-body">
            <ul id="ncd-fixes" class="mb-0 pl-3">
              <?php foreach ($FIXES as $r): ?>
                <li class="mb-2">
                  <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
                  <?php if ($r['fix'] !== ''): ?>
                    <div class="fix"><?= preg_match('/^(sudo |Run once in a terminal: sudo |To test now: sudo )/', $r['fix'])
                        ? preg_replace('/(sudo .+)$/', '<code class="cmd">$1</code> <button type="button" class="btn btn-sm btn-link p-0 ncd-copy">copy</button>', $e($r['fix']))
                        : $e($r['fix']) ?></div>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
            <p id="ncd-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
          </div>
        </div>

        <!-- ============ checklist ============ -->
        <div class="card shadow mb-3">
          <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
          <div class="card-body p-0">
            <table class="table table-sm checks mb-0"><tbody>
              <?php foreach ($CHECKS as $r): ?>
                <tr><td><i class="fas <?= $ICON[$r['state']] ?>"></i> <?= $r['label'] ?></td><td><?= $r['detail'] ?></td></tr>
              <?php endforeach; ?>
            </tbody></table>
          </div>
        </div>

        <!-- ============ advanced ============ -->
        <div class="card shadow mb-3">
          <div class="card-body adv">
            <details>
              <summary>Advanced tools (for technicians)</summary>
              <p class="small text-muted mt-2 mb-2">Each opens in a new tab. Read-only unless marked <span class="text-danger">red</span>.</p>
              <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $H_DB ?>migrate.php">Migration status</a>
              <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $H_DB ?>preflight.php">Preflight</a>
              <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $H_DB ?>selftest.php">Self-test (full)</a>
              <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $H_DB ?>sweep.php">Endpoint sweep</a>
              <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $H_DB ?>errorlog.php">Error log</a>
              <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $H_DB ?>migrate.php?action=up"
                 data-confirm="Apply all pending migrations to the database?">Apply migrations</a>
              <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $H_DB ?>writetest.php"
                 data-confirm="Run the write test? It creates a test patient and a full consultation, then deletes them.">Write test</a>
              <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $H_DB ?>migrate.php?action=adopt"
                 data-confirm="Record the migrations this database already satisfies? Only for &quot;module tables exist but there is no ledger&quot;.">Adopt existing tables</a>
              <?php if (!$IS_WIN): ?>
                <p class="small mb-1 mt-2">Everything on this page from a terminal (backup, migrations, self-test, nightly job):</p>
                <code class="cmd">sudo bash <?= $e(($H ?: '') . '/bin/ubuntu/hearts360-integrate.sh') ?></code>
                <button type="button" class="btn btn-sm btn-link p-0 ncd-copy">copy</button>
              <?php endif; ?>
              <p class="small text-muted mt-2 mb-0">Full guide: <code><?= ncd_path('hearts360/db/DEPLOYMENT.md') ?></code><?= $IS_WIN ? '' : ' &middot; Ubuntu: <code>hearts360/bin/ubuntu/README-UBUNTU.md</code>' ?></p>
            </details>
          </div>
        </div>

      </div>

      <script>
      (function () {
        var DB = '<?= $H_DB ?>';
        var root = document.getElementById('ncd');
        var banner = document.getElementById('ncd-banner');
        var actionEl = document.getElementById('ncd-action');
        var logEl = document.getElementById('ncd-log');
        var fixesEl = document.getElementById('ncd-fixes');
        var autoDone = {};                 /* each automatic step runs at most once per page load */
        var busy = false;

        function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
        function getJSON(url) {
          return fetch(DB + url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
            if (r.status === 403) throw new Error('access refused - sign in as admin or titulaire');
            return r.text().then(function (t) {
              try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' - unexpected answer from ' + url.split('?')[0]); }
            });
          });
        }
        function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; logEl.scrollTop = logEl.scrollHeight; }
        function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
        function tile(k, cls, val, sub) {
          var t = root.querySelector('[data-tile="' + k + '"]');
          t.className = 'tile ' + cls;
          t.querySelector('.val').innerHTML = val;
          t.querySelector('.sub').innerHTML = sub || '&nbsp;';
        }
        function addFix(html, cls) {
          var li = document.createElement('li'); li.className = 'mb-2 ncd-js';
          li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>';
          fixesEl.appendChild(li);
          document.getElementById('ncd-nofix').classList.add('d-none');
        }
        function clearJsFixes() {
          fixesEl.querySelectorAll('.ncd-js').forEach(function (n) { n.remove(); });
          if (!fixesEl.children.length) document.getElementById('ncd-nofix').classList.remove('d-none');
        }
        function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }

        /* ---------- show the summary ---------- */
        function render(s) {
          tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));

          var t = s.tables;
          tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');

          var v = s.views, h = s.host_views;
          var vHave = v.present + h.present, vAll = v.expected + h.expected;
          var vBad = v.missing.length + v.broken.length + h.missing.length + h.broken.length + h.cannot.length;
          tile('views', vBad ? (vHave ? 'mid' : 'bad') : 'ok', vHave + ' / ' + vAll, 'module ' + v.present + '/' + v.expected + ' &middot; Medisoft ' + h.present + '/' + h.expected);

          var m = s.migrations;
          tile('migr', m.pending.length ? 'mid' : 'ok', m.applied.length + ' / ' + m.total, m.pending.length ? m.pending.length + ' waiting' : 'up to date');

          if (s.counts && s.counts.patients != null) {
            tile('patients', 'ok', String(s.counts.patients), (s.counts.encounters || 0) + ' visits &middot; ' + (s.counts.appointments || 0) + ' appointments');
          } else {
            tile('patients', 'wait', '&ndash;', 'after install');
          }

          clearJsFixes();
          if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)), 'todo');
          if (v.missing.length || v.broken.length) addFix('<strong>Module views missing or broken:</strong> ' + esc(list(v.missing.concat(v.broken))), 'todo');
          if (h.missing.length || h.broken.length) addFix('<strong>Medisoft NCD views missing or broken:</strong> ' + esc(list(h.missing.concat(h.broken))), 'todo');
          if (h.cannot.length) addFix('<strong>Medisoft NCD views that cannot be created here:</strong> ' + esc(h.cannot.join('; ')), 'todo');
        }

        /* ---------- decide what to do ---------- */
        function decide(s) {
          actionEl.classList.add('d-none'); actionEl.innerHTML = '';
          var legacyNote = s.legacy.length ? ' Old stand-alone database on this server: <strong>' + esc(s.legacy.join(', ')) + '</strong>' + (s.imported ? ' (already imported).' : '.') : '';

          switch (s.state) {
            case 'ready':
              setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed and up to date.</strong> All tables and views are in <strong>' + esc(s.database) + '</strong>.' + legacyNote);
              runSelftest();
              return;

            case 'install':
              return auto('install', 'No old hearts360_v2 on this server - creating the empty NCD tables and views (first install)&hellip;',
                          [['creating tables and views', 'migrate.php?action=up&legacy=none&format=json']]);

            case 'update':
              return auto('update', 'A newer version of the NCD database is waiting - backing up, then updating&hellip;',
                          [['backing up the ncd_ tables', 'backup.php', true], ['applying ' + s.migrations.pending.join(', '), 'migrate.php?action=up&format=json']]);

            case 'heal':
              return auto('heal', 'Some NCD tables or views are missing or broken - re-creating them (existing data is never touched)&hellip;',
                          [['re-creating what is missing', 'migrate.php?action=heal&format=json']]);

            case 'import':
              var l = s.legacy[0];
              setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>An old stand-alone NCD database (' + esc(l) + ') is on this server.</strong> Its patients and visits can be moved into ' + esc(s.database) + '. It is backed up first.');
              actionEl.innerHTML = '<button type="button" class="btn btn-danger mr-2 mb-2" data-run="import" data-legacy="' + esc(l) + '"><i class="fas fa-file-import"></i> Back up and import ' + esc(l) + '</button>' +
                                   '<button type="button" class="btn btn-outline-secondary mb-2" data-run="fresh"><i class="fas fa-plus"></i> Ignore it, install empty tables</button>';
              actionEl.classList.remove('d-none');
              return;

            case 'choose':
              setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Several old stand-alone NCD databases are on this server.</strong> Choose the one to import (it is backed up first), or install empty tables.');
              actionEl.innerHTML = s.legacy.map(function (x) {
                return '<button type="button" class="btn btn-danger mr-2 mb-2" data-run="import" data-legacy="' + esc(x) + '">Import ' + esc(x) + '</button>';
              }).join('') + '<button type="button" class="btn btn-outline-secondary mb-2" data-run="fresh">Install empty tables</button>';
              actionEl.classList.remove('d-none');
              return;

            case 'blocked':
              setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>NCD tables from an unfinished earlier attempt are in the database</strong> (' + esc(list(s.orphans)) + '). Nothing was changed. Open <a href="' + DB + 'preflight.php" target="_blank" rel="noopener">Preflight</a> and report what it says.');
              return;
          }
        }

        /* run a list of steps automatically, once per page load */
        function auto(key, text, steps) {
          if (autoDone[key]) {
            setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The automatic step did not finish.</strong> See the log below, then open <a href="' + DB + 'errorlog.php" target="_blank" rel="noopener">Error log</a>.');
            return;
          }
          autoDone[key] = true;
          setBanner('info', '<i class="fas fa-spinner fa-spin"></i> ' + text);
          return runSteps(steps);
        }

        function runSteps(steps) {
          busy = true; logEl.innerHTML = '';
          var chain = Promise.resolve();
          steps.forEach(function (st) {
            chain = chain.then(function () {
              log(st[0] + '…');
              return getJSON(st[1]).then(function (r) {
                if (st[2]) {                                             /* backup.php */
                  if (!r.ok && !/no tables found/.test(r.error || '')) throw new Error('backup failed: ' + (r.error || 'unknown'));
                  log(r.ok ? '  saved ' + r.file + ' (' + r.tables + ' tables, ' + r.rows + ' rows)' : '  nothing to back up yet', 'done');
                  return;
                }
                (r.lines || []).forEach(function (l) {
                  if (l[0] === 'INFO' || l[0] === 'PEND') return;
                  log('  ' + l[1], l[0] === 'FAIL' ? 'todo' : 'done');
                });
                if (!r.ok) throw new Error('stopped - see the red line above');
              });
            });
          });
          return chain.then(function () { log('Done.', 'done'); })
            .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
            .then(function () { busy = false; load(); });
        }

        /* self-test, shown as one tile */
        function runSelftest() {
          tile('test', 'wait', '<i class="fas fa-spinner fa-spin" style="font-size:18px"></i>', 'running&hellip;');
          getJSON('selftest.php?format=json').then(function (t) {
            var c = t.counts || {};
            tile('test', c.FAIL ? 'bad' : (c.WARN ? 'mid' : 'ok'), c.FAIL ? c.FAIL + ' problem' + (c.FAIL > 1 ? 's' : '') : 'OK',
                 (c.PASS || 0) + ' checks passed' + (c.WARN ? ' &middot; ' + c.WARN + ' warning(s)' : ''));
            (t.lines || []).forEach(function (l) {
              if (l[0] === 'FAIL') addFix('<strong>Self-test:</strong> ' + esc(l[1]), 'todo');
              else if (l[0] === 'WARN') addFix('<strong>Self-test:</strong> ' + esc(l[1]), 'warn');
            });
            if (c.FAIL) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Installed, but the self-test found ' + c.FAIL + ' problem(s)</strong> - see <em>What to fix</em> below.');
          }).catch(function (e) { tile('test', 'mid', '?', esc(e.message)); });
        }

        function load() {
          if (busy) return;
          getJSON('summary.php').then(function (s) {
            if (!s.ok) throw new Error(s.error || 'summary failed');
            render(s);
            decide(s);
          }).catch(function (e) {
            setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message));
          });
        }

        /* ---------- buttons ---------- */
        root.addEventListener('click', function (ev) {
          var a = ev.target.closest('a[data-confirm]');
          if (a && !confirm(a.getAttribute('data-confirm'))) { ev.preventDefault(); return; }

          var c = ev.target.closest('.ncd-copy');
          if (c) {
            var txt = c.previousElementSibling.textContent;
            (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject())
              .then(function () { c.textContent = 'copied'; })
              .catch(function () { window.prompt('Copy this command:', txt); });
            return;
          }

          var b = ev.target.closest('[data-run]');
          if (b && !busy) {
            var what = b.getAttribute('data-run'), l = b.getAttribute('data-legacy');
            actionEl.classList.add('d-none');
            if (what === 'import') {
              if (!confirm('Back up ' + l + ', then move its tables into this Medisoft database?')) { actionEl.classList.remove('d-none'); return; }
              setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Importing ' + esc(l) + '&hellip;');
              runSteps([['backing up ' + l, 'backup.php?schema=' + encodeURIComponent(l), true],
                        ['importing ' + l, 'migrate.php?action=up&legacy=' + encodeURIComponent(l) + '&format=json']]);
            } else if (what === 'fresh') {
              if (!confirm('Install empty NCD tables and ignore the old database?')) { actionEl.classList.remove('d-none'); return; }
              setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Creating the empty NCD tables and views&hellip;');
              runSteps([['creating tables and views', 'migrate.php?action=up&legacy=none&format=json']]);
            }
          }
        });
        document.getElementById('ncd-refresh').addEventListener('click', function () { autoDone = {}; logEl.classList.add('d-none'); load(); });
        document.getElementById('ncd-backup').addEventListener('click', function () {
          if (busy) return;
          var btn = this; btn.disabled = true;
          getJSON('backup.php').then(function (r) {
            alertBox(r.ok ? 'success' : 'warning', r.ok ? 'Backup saved: ' + r.file + ' (' + r.tables + ' tables, ' + r.rows + ' rows). Reload to see it in the list.' : 'Backup: ' + (r.error || 'failed'));
          }).catch(function (e) { alertBox('danger', 'Backup failed: ' + e.message); })
            .then(function () { btn.disabled = false; });
        });
        function alertBox(kind, text) {
          logEl.classList.remove('d-none');
          log(text, kind === 'success' ? 'done' : 'todo');
        }

        load();
      })();
      </script>

    </div>
  </div>
</body>

</html>
