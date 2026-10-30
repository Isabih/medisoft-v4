<<<<<<< HEAD
<?php
/**
 * settings/dashboard.php - Family Planning (PF) deployment.
 *
 * Moved into the Settings module (admin only) from hie/medisoft/settings.
 * The file checks, database summary and automatic migrations are unchanged;
 * only the shell (Settings sidebar + topbar) and the styling are new.
 * Every relative URL resolves against <base> = the Medisoft root.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_settings_page  = 'pf';
$hz_settings_crumb = 'PF Deployment';
/* =============================================================================
   Family Planning (PF) deployment - one-screen summary.
   Rewritten 2026-09-24 on the model of settings/ncd_deployment.php
   (Ubuntu / XAMPP-for-Linux ready, simplified for the end user).

   What the page does:
     1. PHP below reads FILES only (module folder, the FP tile, backup folder).
     2. The script asks fp/db/summary.php (read-only) what is in the database:
        FP tables and views, migrations, billing rules, health, maternity link.
     3. Automatic, once per page load:
          - no FP tables at all        -> creates every table and view
                                          (fp/db/migrate.php?action=up)
          - a migration is pending     -> backs up, then applies it
          - an FP table / view is gone -> re-creates ONLY what is missing
                                          (fp/db/heal.php - never touches an existing table)
          - the GBV insurance is missing -> adds it (app/api/insurance/gbv.php,
                                          db/migrations/2026_10_16_insurance_gbv.sql)
        A database that has FP tables but no ledger is never "fixed" by itself:
        the page asks a person to Adopt (that is what the runbook says).
   Same backend pages as before; they still answer only on this machine.
   NOT ON THIS PAGE, ON PURPOSE: fp/db/install.php?action=schema&force=1, which
   DROPS every fp_ table. It is a last resort in fp/db/RUNBOOK.md.
   ============================================================================= */
$FP     = realpath(__DIR__ . '/../fp');
$FP_DB  = 'fp/db/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

/* The user Apache runs as (XAMPP for Linux: daemon; Ubuntu apache2: www-data). */
$WEB_USER = 'www-data';
if (!$IS_WIN && function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
    $pw = @posix_getpwuid(posix_geteuid());
    if (!empty($pw['name']) && $pw['name'] !== 'root') { $WEB_USER = $pw['name']; }
} elseif (!$IS_WIN && strpos(__DIR__, '/opt/lampp/') === 0) { $WEB_USER = 'daemon'; }

function fp_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
$CHECKS = [];

/* ---------- module files ---------- */
if (!$FP || !is_dir($FP)) {
    $CHECKS[] = fp_row('todo', 'Module files', 'The fp folder is not inside Medisoft.', 'Copy the fp folder into ' . dirname(__DIR__) . DIRECTORY_SEPARATOR . 'fp');
} else {
    $need = ['index.html', 'api', 'db/migrate.php', 'db/summary.php', 'db/heal.php', 'db/pf-schema.sql', 'db/backup.php', 'api/site-constants.php'];
    $missing = array_values(array_filter($need, fn($f) => !file_exists($FP . '/' . $f)));
    $CHECKS[] = $missing
        ? fp_row('todo', 'Module files', 'Missing: ' . implode(', ', $missing), 'Copy the missing file(s) from a working fp folder (git pull).')
        : fp_row('done', 'Module files', 'All in place');
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '8.0.0', '>=')
    ? fp_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : fp_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The module needs PHP 8 or newer.');

/* ---------- FAMILY PLANNING tile on Clinical Services ---------- */
$appSrc = is_file(__DIR__ . '/../applications1x.php') ? (string) file_get_contents(__DIR__ . '/../applications1x.php') : '';
if ($appSrc === '') {
    $CHECKS[] = fp_row('warn', 'FAMILY PLANNING button', 'applications1x.php not found');
} elseif (strpos($appSrc, 'fp/index.html') !== false) {
    $CHECKS[] = fp_row('done', 'FAMILY PLANNING button', 'Clinical Services &rarr; FAMILY PLANNING opens the module');
} else {
    $CHECKS[] = fp_row('todo', 'FAMILY PLANNING button', 'Clinical Services does not open the FP module yet', "In applications1x.php add: modern_service_card('FAMILY PLANNING', 'img/fp.png', 'fp/index.html');");
}

/* ---------- backup folder (same candidates as fp/db/backup.php) ---------- */
$webroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$dirCandidates = $IS_WIN
    ? ['C:\\xampp\\backups', 'C:\\medisoft-backups']
    : ['/opt/lampp/backups', '/var/backups/medisoft', '/var/tmp/medisoft-backups', rtrim(sys_get_temp_dir(), '/') . '/medisoft-backups'];
$bkDir = null;
foreach ($dirCandidates as $c) {
    if ($webroot !== '' && stripos(str_replace('\\', '/', $c) . '/', str_replace('\\', '/', $webroot) . '/') === 0) { continue; }
    if (is_dir($c) ? is_writable($c) : is_writable(dirname($c))) { $bkDir = $c; break; }
}
if ($bkDir === null) {
    $CHECKS[] = fp_row('todo', 'Backup folder', 'No folder the web server can write backups to',
        $IS_WIN ? 'Create C:\\xampp\\backups' : 'sudo mkdir -p /opt/lampp/backups && sudo chown ' . $WEB_USER . ' /opt/lampp/backups && sudo chmod 750 /opt/lampp/backups');
} elseif (!$IS_WIN && (strpos($bkDir, '/var/tmp/') === 0 || strpos($bkDir, rtrim(sys_get_temp_dir(), '/') . '/') === 0)) {
    $CHECKS[] = fp_row('warn', 'Backup folder', 'Backups go to ' . $e($bkDir) . ' - a temporary folder the system may empty',
        'sudo mkdir -p /opt/lampp/backups && sudo chown ' . $WEB_USER . ' /opt/lampp/backups && sudo chmod 750 /opt/lampp/backups');
} else {
    $CHECKS[] = fp_row('done', 'Backup folder', $e($bkDir) . ' (outside the web root)');
}

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));

/* Advanced tools - the same pages as before, grouped, for technicians. */
$FP_CHECKS = [
  ['check-pf-schema.php', 'Schema in step'], ['dump-fp-schema.php', 'Dump schema'], ['migrate-selftest.php', 'Test the runner'],
  ['diagnose.php', 'Diagnose'], ['comment-audit.php', 'Comment audit'], ['check-lab-results.php', 'Lab results'],
  ['check-lab-request.php', 'Lab requests'], ['check-method-decision.php', 'Method decision'], ['check-enrollment-fields.php', 'Enrollment fields'],
  ['check-consumables.php', 'Consumables'], ['check-followups.php', 'Follow-up visits'], ['check-unfinished.php', 'Unfinished consultations'],
];
$FP_CHANGE = [
  ['migrate.php?action=up', 'Apply migrations', 'Apply all pending migrations to the database?'],
  ['install-billing.php?action=install', 'Seed billing rules', 'Re-seed the FP billing rules from this centre\'s tarification?'],
  ['maternity-link.php?run=yes', 'Link maternity deliveries', 'Rebuild fp_v_deliveries over this centre\'s maternity records?'],
  ['maternity-link.php?rollback=yes', 'Unlink maternity', 'Put fp_v_deliveries back to manual-only?'],
  ['migrate.php?action=adopt', 'Adopt existing tables', 'Record the migrations this database already satisfies?'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>PF Deployment &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/css/deployments.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Family Planning (PF) deployment</h1>
            <p class="hz-set-sub">Database, files and migrations for the Family Planning module, checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">

  <div id="fp" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-notes-medical text-primary"></i> Family Planning module (PF)</h4>
          <div class="mb-2">
            <button type="button" id="fp-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <button type="button" id="fp-backup" class="btn btn-sm btn-outline-primary"><i class="fas fa-database"></i> Back up now</button>
            <a href="fp/index.html" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open FP module</a>
          </div>
        </div>
        <div id="fp-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'Tables', 'fa-table'], ['views', 'Views', 'fa-eye'],
            ['migr', 'Migrations', 'fa-list-ol'], ['clients', 'FP clients', 'fa-user'], ['test', 'Health check', 'fa-stethoscope'],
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

        <div id="fp-action" class="d-none"></div>
        <pre id="fp-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="fp-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= strpos($r['fix'], 'sudo ') === 0
                    ? '<code class="cmd">' . $e($r['fix']) . '</code> <button type="button" class="btn btn-sm btn-link p-0 fp-copy">copy</button>'
                    : $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="fp-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="fp-checks">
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
          <p class="small text-muted mt-2 mb-2">Each opens in a new tab and answers only on this machine. Read-only:</p>
          <?php foreach ($FP_CHECKS as [$u, $l]): ?>
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB . $u ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB ?>migrate.php">Migration status</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB ?>selftest.php">Health check (full 36)</a>
          <p class="small text-muted mt-2 mb-2">These <span class="text-danger">change the database</span> and ask first:</p>
          <?php foreach ($FP_CHANGE as [$u, $l, $c]): ?>
            <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $FP_DB . $u ?>" data-confirm="<?= $e($c) ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small text-muted mt-2 mb-0">
            Rebuilding the FP tables from scratch is deliberately not a button: it drops every <code>fp_</code> table.
            Guides: <code>fp/db/MIGRATION-QUICKSTART.md</code> &middot; <code>fp/db/RUNBOOK.md</code>.
          </p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var DB = '<?= $FP_DB ?>';
    var root = document.getElementById('fp');
    var banner = document.getElementById('fp-banner');
    var actionEl = document.getElementById('fp-action');
    var logEl = document.getElementById('fp-log');
    var fixesEl = document.getElementById('fp-fixes');
    var checksEl = document.getElementById('fp-checks');
    var autoDone = {}, busy = false, LOCAL = true;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function getJSON(url) {
      return fetch(DB + url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
        if (r.status === 403) throw new Error('refused - open this page on the server itself, or sign in as admin / titulaire');
        return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]); } });
      });
    }
    /* migrate.php / backup.php / selftest.php answer in a <pre> - read it as text */
    function getText(url) {
      return fetch(DB + url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
        if (r.status === 403) throw new Error('these pages only answer on the server itself - open this page there');
        if (!r.ok) throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]);
        return r.text();
      }).then(function (h) { var d = document.createElement('div'); d.innerHTML = h; return d.textContent || ''; });
    }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; logEl.scrollTop = logEl.scrollHeight; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls, btn) {
      var li = document.createElement('li'); li.className = 'mb-2 fp-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>' + (btn || '');
      fixesEl.appendChild(li);
      document.getElementById('fp-nofix').classList.add('d-none');
    }
    function addCheck(state, label, detail) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary' }[state];
      var tr = document.createElement('tr'); tr.className = 'fp-js';
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td>' + detail + '</td>';
      checksEl.appendChild(tr);
    }
    function clearJs() {
      root.querySelectorAll('.fp-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('fp-nofix').classList.remove('d-none');
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }
    function btn(run, label, cls) { return ' <button type="button" class="btn btn-sm ' + (cls || 'btn-outline-danger') + ' ml-1 py-0" data-run="' + run + '">' + label + '</button>'; }

    /* ---------- show ---------- */
    function render(s) {
      LOCAL = !!s.local;
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, v = s.views, m = s.migrations;
      tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      var vBad = v.missing.length + v.broken.length;
      tile('views', vBad ? (v.present ? 'mid' : 'bad') : 'ok', v.present + ' / ' + v.expected, vBad ? vBad + ' missing or broken' : 'all working');
      tile('migr', m.pending.length ? 'mid' : 'ok', m.applied + ' / ' + m.total, m.pending.length ? m.pending.length + ' waiting' : 'up to date');
      if (s.counts && s.counts.clients != null) tile('clients', 'ok', String(s.counts.clients), (s.counts.consultations || 0) + ' consultations &middot; ' + (s.counts.appointments || 0) + ' appointments');
      else tile('clients', 'wait', '&ndash;', 'after install');

      clearJs();
      if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)));
      if (vBad) addFix('<strong>Views missing or broken:</strong> ' + esc(list(v.missing.concat(v.broken))));

      /* billing */
      var b = s.billing || {};
      if (b.rules === null || b.rules === undefined) { if (s.state === 'ready') addCheck('warn', 'Billing rules', 'unknown'); }
      else if (b.rules === 0) { addCheck('todo', 'Billing rules', 'none - FP would bill nothing'); addFix('<strong>Billing rules:</strong> none yet - FP would bill nothing.', 'todo', btn('billing', 'Seed billing rules')); }
      else if (b.orphans) { addCheck('warn', 'Billing rules', b.rules + ' rules, ' + b.orphans + ' point at an act this centre does not have'); addFix('<strong>Billing rules:</strong> ' + b.orphans + ' rule(s) point at an act missing from Tarification. Add the act, then re-seed.', 'warn', btn('billing', 'Seed billing rules', 'btn-outline-warning')); }
      else addCheck('done', 'Billing rules', b.rules + ' rules, all resolving to acts in this tarification');

      /* go/no-go */
      if (s.state === 'ready' || s.state === 'heal') {
        if (s.health && s.health.length) { addCheck('warn', 'Go / no-go checks', esc(s.health.join(' · '))); s.health.forEach(function (h) { addFix('<strong>Health:</strong> ' + esc(h), 'warn'); }); }
        else addCheck('done', 'Go / no-go checks', 'PF service and insurance price columns are right');
      }

      /* maternity */
      var mt = s.maternity || {};
      if (mt.state === 'linked') addCheck('done', 'Maternity link', 'postpartum figures read ' + esc(mt.linked.join(' + ')));
      else if (mt.state === 'not-linked') { addCheck('warn', 'Maternity link', 'fp_v_deliveries does not read ' + esc(mt.sources.filter(function (x) { return mt.linked.indexOf(x) < 0; }).join(', '))); addFix('<strong>Maternity link:</strong> postpartum (PPFP) figures will read zero.', 'warn', btn('maternity', 'Link maternity deliveries', 'btn-outline-warning')); }
      else if (mt.state === 'n/a' && s.state === 'ready') addCheck('info', 'Maternity link', 'no maternity table on this database');

      /* backup */
      var bk = s.backup;
      if (bk) addCheck(bk.age_h <= 24 ? 'done' : 'info', 'Last backup', esc(bk.file) + ' &middot; ' + bk.mb + ' MB &middot; ' + (bk.age_h < 1 ? 'less than 1 h' : Math.round(bk.age_h) + ' h') + ' ago &middot; in ' + esc(bk.folder));
      else addCheck('info', 'Last backup', 'none yet - press <em>Back up now</em> before any update');
    }

    /* ---------- decide ---------- */
    function decide(s) {
      actionEl.classList.add('d-none'); actionEl.innerHTML = '';
      switch (s.state) {
        case 'ready':
          setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed and up to date.</strong> All FP tables and views are in <strong>' + esc(s.database) + '</strong>.');
          runHealth(); return;
        case 'install':
          return auto('install', 'No FP tables in this database yet - creating every table and view (first install)&hellip;',
            [['creating tables and views', 'migrate.php?action=up', 'migrate']]);
        case 'update':
          return auto('update', 'A newer version of the FP database is waiting - backing up, then updating&hellip;',
            [['backing up the database', 'backup.php?run=yes', 'backup'], ['applying ' + s.migrations.pending.join(', '), 'migrate.php?action=up', 'migrate']]);
        case 'heal':
          return auto('heal', 'Some FP tables or views are missing - re-creating only those (existing data is never touched)&hellip;',
            [['re-creating what is missing', 'heal.php?run=yes', 'heal']]);
        case 'adopt':
          setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>This database has FP tables that were installed before the migration runner.</strong> Adopt them once, so updates can run.');
          actionEl.innerHTML = '<button type="button" class="btn btn-warning mb-2" data-run="adopt"><i class="fas fa-check"></i> Adopt existing tables</button>';
          actionEl.classList.remove('d-none'); return;
      }
    }

    function auto(key, text, steps) {
      if (!LOCAL && key !== 'heal') {
        setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> ' + text.replace(/&hellip;$/, '.') + ' <strong>Open this page on the server itself</strong> (http://localhost/...) so it can run.');
        return;
      }
      if (autoDone[key]) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The automatic step did not finish.</strong> See the log below.'); return; }
      autoDone[key] = true;
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> ' + text);
      return runSteps(steps);
    }

    /* each step: [label, url, kind] ; kind = migrate | backup | heal | adopt | billing | maternity */
    function runSteps(steps) {
      busy = true; logEl.innerHTML = '';
      var chain = Promise.resolve();
      steps.forEach(function (st) {
        chain = chain.then(function () {
          log(st[0] + '\u2026');
          if (st[2] === 'heal') {
            return getJSON(st[1]).then(function (r) {
              if (!r.ok) throw new Error(r.error || 'heal failed');
              (r.created || []).forEach(function (x) { log('  created ' + x, 'done'); });
              (r.seeded || []).forEach(function (x) { log('  reference rows restored in ' + x, 'done'); });
              if (!(r.created || []).length) log('  nothing to re-create', 'done');
              if (r.maternity_relink) return getText('maternity-link.php?run=yes').then(function () { log('  fp_v_deliveries linked to maternity again', 'done'); });
            });
          }
          return getText(st[1]).then(function (txt) {
            var lines = txt.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
            var bad = /(^|\s)(FAILED|STOPPED|REFUSED|FAIL:)/.test(txt);
            lines.filter(function (l) { return /^(---|OK|FAILED|STOPPED|REFUSED|FAIL|\d+ migration|\d+ statement|Writing to|state present|STATE MISSING|Rules|rule)/i.test(l); })
                 .slice(0, 40).forEach(function (l) { log('  ' + l, /FAIL|STOPPED|REFUSED|MISSING/.test(l) ? 'todo' : 'done'); });
            if (bad) throw new Error('stopped - see the red line above');
          });
        });
      });
      return chain.then(function () { log('Done.', 'done'); })
        .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    }

    function runHealth() {
      if (!LOCAL) { tile('test', 'wait', '&ndash;', 'open on the server to run'); return; }
      tile('test', 'wait', '<i class="fas fa-spinner fa-spin" style="font-size:18px"></i>', 'running&hellip;');
      getText('selftest.php').then(function (txt) {
        var m = txt.match(/SUMMARY:\s*(\d+) pass,\s*(\d+) warn,\s*(\d+) fail/);
        if (!m) throw new Error('no summary');
        var p = +m[1], w = +m[2], f = +m[3];
        tile('test', f ? 'bad' : (w ? 'mid' : 'ok'), f ? f + ' problem' + (f > 1 ? 's' : '') : 'OK', p + ' checks passed' + (w ? ' &middot; ' + w + ' warning(s)' : ''));
        txt.split('\n').forEach(function (l) {
          var x = l.match(/^(FAIL|WARN)\s+(.+?)\s{2,}(.*)$/);
          if (x) addFix('<strong>Health check:</strong> ' + esc(x[2]) + (x[3] ? ' &mdash; ' + esc(x[3]) : ''), x[1] === 'FAIL' ? 'todo' : 'warn');
        });
        if (f) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Installed, but the health check found ' + f + ' problem(s)</strong> - see <em>What to fix</em> below.');
      }).catch(function (e) { tile('test', 'mid', '?', esc(e.message)); });
    }

    /* ---------- GBV insurance (host insurances / insurance_patients rows) ----------
       Not an fp_ migration, so not in fp/db/migrate.php (which may only touch fp_ objects):
       app/api/insurance/gbv.php applies db/migrations/2026_10_16_insurance_gbv.sql, guarded
       by NOT EXISTS, automatically once per page load when GBV is missing - like a pending
       migration. Its rows carry .gbv-js, so render()'s clearJs() leaves them alone. */
    var GBV = 'app/api/insurance/gbv.php';
    function gbvRow(fn, args) {
      fn.apply(null, args);
      var n = (fn === addCheck ? checksEl : fixesEl).lastElementChild;
      n.classList.remove('fp-js'); n.classList.add('gbv-js');
    }
    function gbvShow(g) {
      root.querySelectorAll('.gbv-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('fp-nofix').classList.remove('d-none');
      if (g.registered) {
        gbvRow(addCheck, ['done', 'GBV insurance', 'insurance ' + g.insurance_id + ', patient share 0% on insured items (insurance_patients ' + g.patient_share_id + ')']);
      } else {
        gbvRow(addCheck, ['todo', 'GBV insurance', 'not in this database (' + esc(g.migration) + ')']);
      }
      if (g.other_shares && g.other_shares.length) {
        gbvRow(addFix, ['<strong>GBV insurance:</strong> extra insurance_patients row(s) with patient share ' + esc(g.other_shares.join(', ')) + '% - patients saved with them pay part of insured items.', 'warn']);
      }
    }
    function gbvLoad() {
      fetch(GBV, { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (g) {
          if (!g.ok) throw new Error(g.error || 'GBV status failed');
          gbvShow(g);
          if (g.registered || autoDone.gbv) return;
          autoDone.gbv = true;
          log('adding the GBV insurance (' + g.migration + ')…');
          return fetch(GBV + '?action=up&confirm=yes', { method: 'POST', cache: 'no-store', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' })
            .then(function (r) { return r.json(); })
            .then(function (u) {
              if (!u.ok || !u.registered) throw new Error(u.error || 'GBV was not added');
              log('  GBV insurance ' + u.insurance_id + ' with patient share 0% (insurance_patients ' + u.patient_share_id + ')', 'done');
              gbvShow(u);
            });
        })
        .catch(function (e) {
          root.querySelectorAll('.gbv-js').forEach(function (n) { n.remove(); });
          gbvRow(addCheck, ['todo', 'GBV insurance', esc(e.message)]);
          gbvRow(addFix, ['<strong>GBV insurance:</strong> ' + esc(e.message) + '. Press Refresh to try again.', 'todo']);
        });
    }

    function load() {
      if (busy) return;
      gbvLoad();
      getJSON('summary.php').then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        render(s); decide(s);
      }).catch(function (e) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message)); });
    }

    /* ---------- buttons ---------- */
    root.addEventListener('click', function (ev) {
      var a = ev.target.closest('a[data-confirm]');
      if (a && !confirm(a.getAttribute('data-confirm'))) { ev.preventDefault(); return; }
      var c = ev.target.closest('.fp-copy');
      if (c) {
        var txt = c.previousElementSibling.textContent;
        (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject())
          .then(function () { c.textContent = 'copied'; }).catch(function () { window.prompt('Copy this command:', txt); });
        return;
      }
      var b = ev.target.closest('[data-run]');
      if (!b || busy) return;
      var what = b.getAttribute('data-run');
      var jobs = {
        adopt:     ['Record the FP tables this database already has, so updates can run?', [['adopting existing tables', 'migrate.php?action=adopt', 'adopt']]],
        billing:   ['Seed the FP billing rules from this centre\'s tarification?', [['seeding billing rules', 'install-billing.php?action=install', 'billing']]],
        maternity: ['Point the postpartum figures at this centre\'s maternity records?', [['linking maternity deliveries', 'maternity-link.php?run=yes', 'maternity']]]
      }[what];
      if (!jobs || !confirm(jobs[0])) return;
      if (!LOCAL) { alert('This only works when the page is opened on the server itself (http://localhost/...).'); return; }
      actionEl.classList.add('d-none');
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip;');
      runSteps(jobs[1]);
    });
    document.getElementById('fp-refresh').addEventListener('click', function () { autoDone = {}; logEl.classList.add('d-none'); load(); });
    document.getElementById('fp-backup').addEventListener('click', function () {
      if (busy) return;
      if (!LOCAL) { alert('Backups only run when the page is opened on the server itself.'); return; }
      if (!confirm('Take a full database backup now? It can take a minute.')) return;
      runSteps([['backing up the database', 'backup.php?run=yes', 'backup']]);
    });

    load();
  })();
  </script>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
=======
<?php
/**
 * settings/dashboard.php - Family Planning (PF) deployment.
 *
 * Moved into the Settings module (admin only) from hie/medisoft/settings.
 * The file checks, database summary and automatic migrations are unchanged;
 * only the shell (Settings sidebar + topbar) and the styling are new.
 * Every relative URL resolves against <base> = the Medisoft root.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_settings_page  = 'pf';
$hz_settings_crumb = 'PF Deployment';
/* =============================================================================
   Family Planning (PF) deployment - one-screen summary.
   Rewritten 2026-09-24 on the model of settings/ncd_deployment.php
   (Ubuntu / XAMPP-for-Linux ready, simplified for the end user).

   What the page does:
     1. PHP below reads FILES only (module folder, the FP tile, backup folder).
     2. The script asks fp/db/summary.php (read-only) what is in the database:
        FP tables and views, migrations, billing rules, health, maternity link.
     3. Automatic, once per page load:
          - no FP tables at all        -> creates every table and view
                                          (fp/db/migrate.php?action=up)
          - a migration is pending     -> backs up, then applies it
          - an FP table / view is gone -> re-creates ONLY what is missing
                                          (fp/db/heal.php - never touches an existing table)
          - the GBV insurance is missing -> adds it (app/api/insurance/gbv.php,
                                          db/migrations/2026_10_16_insurance_gbv.sql)
        A database that has FP tables but no ledger is never "fixed" by itself:
        the page asks a person to Adopt (that is what the runbook says).
   Same backend pages as before; they still answer only on this machine.
   NOT ON THIS PAGE, ON PURPOSE: fp/db/install.php?action=schema&force=1, which
   DROPS every fp_ table. It is a last resort in fp/db/RUNBOOK.md.
   ============================================================================= */
$FP     = realpath(__DIR__ . '/../fp');
$FP_DB  = 'fp/db/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

/* The user Apache runs as (XAMPP for Linux: daemon; Ubuntu apache2: www-data). */
$WEB_USER = 'www-data';
if (!$IS_WIN && function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
    $pw = @posix_getpwuid(posix_geteuid());
    if (!empty($pw['name']) && $pw['name'] !== 'root') { $WEB_USER = $pw['name']; }
} elseif (!$IS_WIN && strpos(__DIR__, '/opt/lampp/') === 0) { $WEB_USER = 'daemon'; }

function fp_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
$CHECKS = [];

/* ---------- module files ---------- */
if (!$FP || !is_dir($FP)) {
    $CHECKS[] = fp_row('todo', 'Module files', 'The fp folder is not inside Medisoft.', 'Copy the fp folder into ' . dirname(__DIR__) . DIRECTORY_SEPARATOR . 'fp');
} else {
    $need = ['index.html', 'api', 'db/migrate.php', 'db/summary.php', 'db/heal.php', 'db/pf-schema.sql', 'db/backup.php', 'api/site-constants.php'];
    $missing = array_values(array_filter($need, fn($f) => !file_exists($FP . '/' . $f)));
    $CHECKS[] = $missing
        ? fp_row('todo', 'Module files', 'Missing: ' . implode(', ', $missing), 'Copy the missing file(s) from a working fp folder (git pull).')
        : fp_row('done', 'Module files', 'All in place');
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '8.0.0', '>=')
    ? fp_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : fp_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The module needs PHP 8 or newer.');

/* ---------- FAMILY PLANNING tile on Clinical Services ---------- */
$appSrc = is_file(__DIR__ . '/../applications1x.php') ? (string) file_get_contents(__DIR__ . '/../applications1x.php') : '';
if ($appSrc === '') {
    $CHECKS[] = fp_row('warn', 'FAMILY PLANNING button', 'applications1x.php not found');
} elseif (strpos($appSrc, 'fp/index.html') !== false) {
    $CHECKS[] = fp_row('done', 'FAMILY PLANNING button', 'Clinical Services &rarr; FAMILY PLANNING opens the module');
} else {
    $CHECKS[] = fp_row('todo', 'FAMILY PLANNING button', 'Clinical Services does not open the FP module yet', "In applications1x.php add: modern_service_card('FAMILY PLANNING', 'img/fp.png', 'fp/index.html');");
}

/* ---------- backup folder (same candidates as fp/db/backup.php) ---------- */
$webroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$dirCandidates = $IS_WIN
    ? ['C:\\xampp\\backups', 'C:\\medisoft-backups']
    : ['/opt/lampp/backups', '/var/backups/medisoft', '/var/tmp/medisoft-backups', rtrim(sys_get_temp_dir(), '/') . '/medisoft-backups'];
$bkDir = null;
foreach ($dirCandidates as $c) {
    if ($webroot !== '' && stripos(str_replace('\\', '/', $c) . '/', str_replace('\\', '/', $webroot) . '/') === 0) { continue; }
    if (is_dir($c) ? is_writable($c) : is_writable(dirname($c))) { $bkDir = $c; break; }
}
if ($bkDir === null) {
    $CHECKS[] = fp_row('todo', 'Backup folder', 'No folder the web server can write backups to',
        $IS_WIN ? 'Create C:\\xampp\\backups' : 'sudo mkdir -p /opt/lampp/backups && sudo chown ' . $WEB_USER . ' /opt/lampp/backups && sudo chmod 750 /opt/lampp/backups');
} elseif (!$IS_WIN && (strpos($bkDir, '/var/tmp/') === 0 || strpos($bkDir, rtrim(sys_get_temp_dir(), '/') . '/') === 0)) {
    $CHECKS[] = fp_row('warn', 'Backup folder', 'Backups go to ' . $e($bkDir) . ' - a temporary folder the system may empty',
        'sudo mkdir -p /opt/lampp/backups && sudo chown ' . $WEB_USER . ' /opt/lampp/backups && sudo chmod 750 /opt/lampp/backups');
} else {
    $CHECKS[] = fp_row('done', 'Backup folder', $e($bkDir) . ' (outside the web root)');
}

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));

/* Advanced tools - the same pages as before, grouped, for technicians. */
$FP_CHECKS = [
  ['check-pf-schema.php', 'Schema in step'], ['dump-fp-schema.php', 'Dump schema'], ['migrate-selftest.php', 'Test the runner'],
  ['diagnose.php', 'Diagnose'], ['comment-audit.php', 'Comment audit'], ['check-lab-results.php', 'Lab results'],
  ['check-lab-request.php', 'Lab requests'], ['check-method-decision.php', 'Method decision'], ['check-enrollment-fields.php', 'Enrollment fields'],
  ['check-consumables.php', 'Consumables'], ['check-followups.php', 'Follow-up visits'], ['check-unfinished.php', 'Unfinished consultations'],
];
$FP_CHANGE = [
  ['migrate.php?action=up', 'Apply migrations', 'Apply all pending migrations to the database?'],
  ['install-billing.php?action=install', 'Seed billing rules', 'Re-seed the FP billing rules from this centre\'s tarification?'],
  ['maternity-link.php?run=yes', 'Link maternity deliveries', 'Rebuild fp_v_deliveries over this centre\'s maternity records?'],
  ['maternity-link.php?rollback=yes', 'Unlink maternity', 'Put fp_v_deliveries back to manual-only?'],
  ['migrate.php?action=adopt', 'Adopt existing tables', 'Record the migrations this database already satisfies?'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>PF Deployment &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/css/deployments.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Family Planning (PF) deployment</h1>
            <p class="hz-set-sub">Database, files and migrations for the Family Planning module, checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">

  <div id="fp" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-notes-medical text-primary"></i> Family Planning module (PF)</h4>
          <div class="mb-2">
            <button type="button" id="fp-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <button type="button" id="fp-backup" class="btn btn-sm btn-outline-primary"><i class="fas fa-database"></i> Back up now</button>
            <a href="fp/index.html" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open FP module</a>
          </div>
        </div>
        <div id="fp-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'Tables', 'fa-table'], ['views', 'Views', 'fa-eye'],
            ['migr', 'Migrations', 'fa-list-ol'], ['clients', 'FP clients', 'fa-user'], ['test', 'Health check', 'fa-stethoscope'],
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

        <div id="fp-action" class="d-none"></div>
        <pre id="fp-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="fp-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= strpos($r['fix'], 'sudo ') === 0
                    ? '<code class="cmd">' . $e($r['fix']) . '</code> <button type="button" class="btn btn-sm btn-link p-0 fp-copy">copy</button>'
                    : $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="fp-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="fp-checks">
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
          <p class="small text-muted mt-2 mb-2">Each opens in a new tab and answers only on this machine. Read-only:</p>
          <?php foreach ($FP_CHECKS as [$u, $l]): ?>
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB . $u ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB ?>migrate.php">Migration status</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $FP_DB ?>selftest.php">Health check (full 36)</a>
          <p class="small text-muted mt-2 mb-2">These <span class="text-danger">change the database</span> and ask first:</p>
          <?php foreach ($FP_CHANGE as [$u, $l, $c]): ?>
            <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $FP_DB . $u ?>" data-confirm="<?= $e($c) ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small text-muted mt-2 mb-0">
            Rebuilding the FP tables from scratch is deliberately not a button: it drops every <code>fp_</code> table.
            Guides: <code>fp/db/MIGRATION-QUICKSTART.md</code> &middot; <code>fp/db/RUNBOOK.md</code>.
          </p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var DB = '<?= $FP_DB ?>';
    var root = document.getElementById('fp');
    var banner = document.getElementById('fp-banner');
    var actionEl = document.getElementById('fp-action');
    var logEl = document.getElementById('fp-log');
    var fixesEl = document.getElementById('fp-fixes');
    var checksEl = document.getElementById('fp-checks');
    var autoDone = {}, busy = false, LOCAL = true;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function getJSON(url) {
      return fetch(DB + url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
        if (r.status === 403) throw new Error('refused - open this page on the server itself, or sign in as admin / titulaire');
        return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]); } });
      });
    }
    /* migrate.php / backup.php / selftest.php answer in a <pre> - read it as text */
    function getText(url) {
      return fetch(DB + url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
        if (r.status === 403) throw new Error('these pages only answer on the server itself - open this page there');
        if (!r.ok) throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]);
        return r.text();
      }).then(function (h) { var d = document.createElement('div'); d.innerHTML = h; return d.textContent || ''; });
    }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; logEl.scrollTop = logEl.scrollHeight; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls, btn) {
      var li = document.createElement('li'); li.className = 'mb-2 fp-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>' + (btn || '');
      fixesEl.appendChild(li);
      document.getElementById('fp-nofix').classList.add('d-none');
    }
    function addCheck(state, label, detail) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary' }[state];
      var tr = document.createElement('tr'); tr.className = 'fp-js';
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td>' + detail + '</td>';
      checksEl.appendChild(tr);
    }
    function clearJs() {
      root.querySelectorAll('.fp-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('fp-nofix').classList.remove('d-none');
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }
    function btn(run, label, cls) { return ' <button type="button" class="btn btn-sm ' + (cls || 'btn-outline-danger') + ' ml-1 py-0" data-run="' + run + '">' + label + '</button>'; }

    /* ---------- show ---------- */
    function render(s) {
      LOCAL = !!s.local;
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, v = s.views, m = s.migrations;
      tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      var vBad = v.missing.length + v.broken.length;
      tile('views', vBad ? (v.present ? 'mid' : 'bad') : 'ok', v.present + ' / ' + v.expected, vBad ? vBad + ' missing or broken' : 'all working');
      tile('migr', m.pending.length ? 'mid' : 'ok', m.applied + ' / ' + m.total, m.pending.length ? m.pending.length + ' waiting' : 'up to date');
      if (s.counts && s.counts.clients != null) tile('clients', 'ok', String(s.counts.clients), (s.counts.consultations || 0) + ' consultations &middot; ' + (s.counts.appointments || 0) + ' appointments');
      else tile('clients', 'wait', '&ndash;', 'after install');

      clearJs();
      if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)));
      if (vBad) addFix('<strong>Views missing or broken:</strong> ' + esc(list(v.missing.concat(v.broken))));

      /* billing */
      var b = s.billing || {};
      if (b.rules === null || b.rules === undefined) { if (s.state === 'ready') addCheck('warn', 'Billing rules', 'unknown'); }
      else if (b.rules === 0) { addCheck('todo', 'Billing rules', 'none - FP would bill nothing'); addFix('<strong>Billing rules:</strong> none yet - FP would bill nothing.', 'todo', btn('billing', 'Seed billing rules')); }
      else if (b.orphans) { addCheck('warn', 'Billing rules', b.rules + ' rules, ' + b.orphans + ' point at an act this centre does not have'); addFix('<strong>Billing rules:</strong> ' + b.orphans + ' rule(s) point at an act missing from Tarification. Add the act, then re-seed.', 'warn', btn('billing', 'Seed billing rules', 'btn-outline-warning')); }
      else addCheck('done', 'Billing rules', b.rules + ' rules, all resolving to acts in this tarification');

      /* go/no-go */
      if (s.state === 'ready' || s.state === 'heal') {
        if (s.health && s.health.length) { addCheck('warn', 'Go / no-go checks', esc(s.health.join(' · '))); s.health.forEach(function (h) { addFix('<strong>Health:</strong> ' + esc(h), 'warn'); }); }
        else addCheck('done', 'Go / no-go checks', 'PF service and insurance price columns are right');
      }

      /* maternity */
      var mt = s.maternity || {};
      if (mt.state === 'linked') addCheck('done', 'Maternity link', 'postpartum figures read ' + esc(mt.linked.join(' + ')));
      else if (mt.state === 'not-linked') { addCheck('warn', 'Maternity link', 'fp_v_deliveries does not read ' + esc(mt.sources.filter(function (x) { return mt.linked.indexOf(x) < 0; }).join(', '))); addFix('<strong>Maternity link:</strong> postpartum (PPFP) figures will read zero.', 'warn', btn('maternity', 'Link maternity deliveries', 'btn-outline-warning')); }
      else if (mt.state === 'n/a' && s.state === 'ready') addCheck('info', 'Maternity link', 'no maternity table on this database');

      /* backup */
      var bk = s.backup;
      if (bk) addCheck(bk.age_h <= 24 ? 'done' : 'info', 'Last backup', esc(bk.file) + ' &middot; ' + bk.mb + ' MB &middot; ' + (bk.age_h < 1 ? 'less than 1 h' : Math.round(bk.age_h) + ' h') + ' ago &middot; in ' + esc(bk.folder));
      else addCheck('info', 'Last backup', 'none yet - press <em>Back up now</em> before any update');
    }

    /* ---------- decide ---------- */
    function decide(s) {
      actionEl.classList.add('d-none'); actionEl.innerHTML = '';
      switch (s.state) {
        case 'ready':
          setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed and up to date.</strong> All FP tables and views are in <strong>' + esc(s.database) + '</strong>.');
          runHealth(); return;
        case 'install':
          return auto('install', 'No FP tables in this database yet - creating every table and view (first install)&hellip;',
            [['creating tables and views', 'migrate.php?action=up', 'migrate']]);
        case 'update':
          return auto('update', 'A newer version of the FP database is waiting - backing up, then updating&hellip;',
            [['backing up the database', 'backup.php?run=yes', 'backup'], ['applying ' + s.migrations.pending.join(', '), 'migrate.php?action=up', 'migrate']]);
        case 'heal':
          return auto('heal', 'Some FP tables or views are missing - re-creating only those (existing data is never touched)&hellip;',
            [['re-creating what is missing', 'heal.php?run=yes', 'heal']]);
        case 'adopt':
          setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>This database has FP tables that were installed before the migration runner.</strong> Adopt them once, so updates can run.');
          actionEl.innerHTML = '<button type="button" class="btn btn-warning mb-2" data-run="adopt"><i class="fas fa-check"></i> Adopt existing tables</button>';
          actionEl.classList.remove('d-none'); return;
      }
    }

    function auto(key, text, steps) {
      if (!LOCAL && key !== 'heal') {
        setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> ' + text.replace(/&hellip;$/, '.') + ' <strong>Open this page on the server itself</strong> (http://localhost/...) so it can run.');
        return;
      }
      if (autoDone[key]) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The automatic step did not finish.</strong> See the log below.'); return; }
      autoDone[key] = true;
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> ' + text);
      return runSteps(steps);
    }

    /* each step: [label, url, kind] ; kind = migrate | backup | heal | adopt | billing | maternity */
    function runSteps(steps) {
      busy = true; logEl.innerHTML = '';
      var chain = Promise.resolve();
      steps.forEach(function (st) {
        chain = chain.then(function () {
          log(st[0] + '\u2026');
          if (st[2] === 'heal') {
            return getJSON(st[1]).then(function (r) {
              if (!r.ok) throw new Error(r.error || 'heal failed');
              (r.created || []).forEach(function (x) { log('  created ' + x, 'done'); });
              (r.seeded || []).forEach(function (x) { log('  reference rows restored in ' + x, 'done'); });
              if (!(r.created || []).length) log('  nothing to re-create', 'done');
              if (r.maternity_relink) return getText('maternity-link.php?run=yes').then(function () { log('  fp_v_deliveries linked to maternity again', 'done'); });
            });
          }
          return getText(st[1]).then(function (txt) {
            var lines = txt.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
            var bad = /(^|\s)(FAILED|STOPPED|REFUSED|FAIL:)/.test(txt);
            lines.filter(function (l) { return /^(---|OK|FAILED|STOPPED|REFUSED|FAIL|\d+ migration|\d+ statement|Writing to|state present|STATE MISSING|Rules|rule)/i.test(l); })
                 .slice(0, 40).forEach(function (l) { log('  ' + l, /FAIL|STOPPED|REFUSED|MISSING/.test(l) ? 'todo' : 'done'); });
            if (bad) throw new Error('stopped - see the red line above');
          });
        });
      });
      return chain.then(function () { log('Done.', 'done'); })
        .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    }

    function runHealth() {
      if (!LOCAL) { tile('test', 'wait', '&ndash;', 'open on the server to run'); return; }
      tile('test', 'wait', '<i class="fas fa-spinner fa-spin" style="font-size:18px"></i>', 'running&hellip;');
      getText('selftest.php').then(function (txt) {
        var m = txt.match(/SUMMARY:\s*(\d+) pass,\s*(\d+) warn,\s*(\d+) fail/);
        if (!m) throw new Error('no summary');
        var p = +m[1], w = +m[2], f = +m[3];
        tile('test', f ? 'bad' : (w ? 'mid' : 'ok'), f ? f + ' problem' + (f > 1 ? 's' : '') : 'OK', p + ' checks passed' + (w ? ' &middot; ' + w + ' warning(s)' : ''));
        txt.split('\n').forEach(function (l) {
          var x = l.match(/^(FAIL|WARN)\s+(.+?)\s{2,}(.*)$/);
          if (x) addFix('<strong>Health check:</strong> ' + esc(x[2]) + (x[3] ? ' &mdash; ' + esc(x[3]) : ''), x[1] === 'FAIL' ? 'todo' : 'warn');
        });
        if (f) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Installed, but the health check found ' + f + ' problem(s)</strong> - see <em>What to fix</em> below.');
      }).catch(function (e) { tile('test', 'mid', '?', esc(e.message)); });
    }

    /* ---------- GBV insurance (host insurances / insurance_patients rows) ----------
       Not an fp_ migration, so not in fp/db/migrate.php (which may only touch fp_ objects):
       app/api/insurance/gbv.php applies db/migrations/2026_10_16_insurance_gbv.sql, guarded
       by NOT EXISTS, automatically once per page load when GBV is missing - like a pending
       migration. Its rows carry .gbv-js, so render()'s clearJs() leaves them alone. */
    var GBV = 'app/api/insurance/gbv.php';
    function gbvRow(fn, args) {
      fn.apply(null, args);
      var n = (fn === addCheck ? checksEl : fixesEl).lastElementChild;
      n.classList.remove('fp-js'); n.classList.add('gbv-js');
    }
    function gbvShow(g) {
      root.querySelectorAll('.gbv-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('fp-nofix').classList.remove('d-none');
      if (g.registered) {
        gbvRow(addCheck, ['done', 'GBV insurance', 'insurance ' + g.insurance_id + ', patient share 0% on insured items (insurance_patients ' + g.patient_share_id + ')']);
      } else {
        gbvRow(addCheck, ['todo', 'GBV insurance', 'not in this database (' + esc(g.migration) + ')']);
      }
      if (g.other_shares && g.other_shares.length) {
        gbvRow(addFix, ['<strong>GBV insurance:</strong> extra insurance_patients row(s) with patient share ' + esc(g.other_shares.join(', ')) + '% - patients saved with them pay part of insured items.', 'warn']);
      }
    }
    function gbvLoad() {
      fetch(GBV, { cache: 'no-store', credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (g) {
          if (!g.ok) throw new Error(g.error || 'GBV status failed');
          gbvShow(g);
          if (g.registered || autoDone.gbv) return;
          autoDone.gbv = true;
          log('adding the GBV insurance (' + g.migration + ')…');
          return fetch(GBV + '?action=up&confirm=yes', { method: 'POST', cache: 'no-store', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' })
            .then(function (r) { return r.json(); })
            .then(function (u) {
              if (!u.ok || !u.registered) throw new Error(u.error || 'GBV was not added');
              log('  GBV insurance ' + u.insurance_id + ' with patient share 0% (insurance_patients ' + u.patient_share_id + ')', 'done');
              gbvShow(u);
            });
        })
        .catch(function (e) {
          root.querySelectorAll('.gbv-js').forEach(function (n) { n.remove(); });
          gbvRow(addCheck, ['todo', 'GBV insurance', esc(e.message)]);
          gbvRow(addFix, ['<strong>GBV insurance:</strong> ' + esc(e.message) + '. Press Refresh to try again.', 'todo']);
        });
    }

    function load() {
      if (busy) return;
      gbvLoad();
      getJSON('summary.php').then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        render(s); decide(s);
      }).catch(function (e) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message)); });
    }

    /* ---------- buttons ---------- */
    root.addEventListener('click', function (ev) {
      var a = ev.target.closest('a[data-confirm]');
      if (a && !confirm(a.getAttribute('data-confirm'))) { ev.preventDefault(); return; }
      var c = ev.target.closest('.fp-copy');
      if (c) {
        var txt = c.previousElementSibling.textContent;
        (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject())
          .then(function () { c.textContent = 'copied'; }).catch(function () { window.prompt('Copy this command:', txt); });
        return;
      }
      var b = ev.target.closest('[data-run]');
      if (!b || busy) return;
      var what = b.getAttribute('data-run');
      var jobs = {
        adopt:     ['Record the FP tables this database already has, so updates can run?', [['adopting existing tables', 'migrate.php?action=adopt', 'adopt']]],
        billing:   ['Seed the FP billing rules from this centre\'s tarification?', [['seeding billing rules', 'install-billing.php?action=install', 'billing']]],
        maternity: ['Point the postpartum figures at this centre\'s maternity records?', [['linking maternity deliveries', 'maternity-link.php?run=yes', 'maternity']]]
      }[what];
      if (!jobs || !confirm(jobs[0])) return;
      if (!LOCAL) { alert('This only works when the page is opened on the server itself (http://localhost/...).'); return; }
      actionEl.classList.add('d-none');
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip;');
      runSteps(jobs[1]);
    });
    document.getElementById('fp-refresh').addEventListener('click', function () { autoDone = {}; logEl.classList.add('d-none'); load(); });
    document.getElementById('fp-backup').addEventListener('click', function () {
      if (busy) return;
      if (!LOCAL) { alert('Backups only run when the page is opened on the server itself.'); return; }
      if (!confirm('Take a full database backup now? It can take a minute.')) return;
      runSteps([['backing up the database', 'backup.php?run=yes', 'backup']]);
    });

    load();
  })();
  </script>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
>>>>>>> 88d3f6f6214edafbe665001aa17c728128769b82
