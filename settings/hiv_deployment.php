<?php
/**
 * settings/hiv_deployment.php - HIV Care (ARV) deployment.
 *
 * Moved into the Settings module (admin only) from hie/medisoft/settings.
 * The file checks, database summary and automatic migrations are unchanged;
 * only the shell (Settings sidebar + topbar) and the styling are new.
 * Every relative URL resolves against <base> = the Medisoft root.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
/* The schema card is a live safety check. Never let a browser/proxy reuse a
   previous page that reported missing columns or pending migrations. */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$hz_schema_modules = ['hivcare'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'hiv';
$hz_settings_crumb = 'HIV Care Deployment';
/* =============================================================================
   HIVCARE deployment - one-screen summary.
   Rewritten 2026-09-29 on the model of settings/ncd_deployment.php
   (Ubuntu / XAMPP-for-Linux ready, simplified for the end user).

   What the page does:
     1. PHP below reads FILES only (module folder, the HIV Care tile).
     2. The script asks hivcare/db/summary.php (read-only) what is in the database:
        HIV tables and views, migrations, patient counts.
     3. Automatic, once per page load:
          - no HIV tables at all        -> creates every table and view
                                          (hivcare/db/migrate.php?action=up)
          - a migration is pending     -> applies it
          - an HIV table / view is gone -> re-creates ONLY what is missing
                                          (hivcare/db/migrate.php?action=heal)
        A database that has HIV tables but no ledger is never "fixed" by itself:
        the page asks a person to Adopt.
   Same backend as hearts360; answers only on this machine.
   ============================================================================= */
$HIV     = realpath(__DIR__ . '/../hivcare');
/* The Settings shell sets <base> to the Medisoft root.  Keep this path root
   relative to that base; adding ../ would incorrectly resolve it outside the
   Medisoft application and makes summary.php return HTTP 404. */
$HIV_DB  = 'hivcare/db/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

/* The user Apache runs as (XAMPP for Linux: daemon; Ubuntu apache2: www-data). */
$WEB_USER = 'www-data';
if (!$IS_WIN && function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
    $pw = @posix_getpwuid(posix_geteuid());
    if (!empty($pw['name']) && $pw['name'] !== 'root') { $WEB_USER = $pw['name']; }
} elseif (!$IS_WIN && strpos(__DIR__, '/opt/lampp/') === 0) { $WEB_USER = 'daemon'; }

function hiv_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
$CHECKS = [];

/* ---------- module files ---------- */
if (!$HIV || !is_dir($HIV)) {
    $CHECKS[] = hiv_row('todo', 'Module files', 'The hivcare folder is not inside Medisoft.', 'Copy the hivcare folder into ' . dirname(__DIR__) . DIRECTORY_SEPARATOR . 'hivcare');
} else {
    /* 12 Dec 2026: no 'link.php' - the module reads Medisoft's own ../link.php (includes/db_link.php); hivcare/link.php never existed */
    $need = ['index.html', 'api', 'db/migrate.php', 'db/summary.php', 'includes/db_link.php', 'sso_bridge.php'];
    $missing = array_values(array_filter($need, fn($f) => !file_exists($HIV . '/' . $f)));
    $CHECKS[] = $missing
        ? hiv_row('todo', 'Module files', 'Missing: ' . implode(', ', $missing), 'Copy the missing file(s) from a working hivcare folder (git pull).')
        : hiv_row('done', 'Module files', 'All in place');
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '8.0.0', '>=')
    ? hiv_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : hiv_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The module needs PHP 8 or newer.');

/* ---------- HIV CARE tile on Clinical Services ---------- */
$appSrc = is_file(__DIR__ . '/../applications1x.php') ? (string) file_get_contents(__DIR__ . '/../applications1x.php') : '';
if ($appSrc === '') {
    $CHECKS[] = hiv_row('warn', 'HIV CARE button', 'applications1x.php not found');
} elseif (strpos($appSrc, 'hivcare/sso_bridge.php') !== false) {
    $CHECKS[] = hiv_row('done', 'HIV CARE button', 'Clinical Services &rarr; HIV CARE opens the module');
} else {
    $CHECKS[] = hiv_row('todo', 'HIV CARE button', 'Clinical Services does not open the HIV Care module yet', "In applications1x.php add: modern_service_card('HIV CARE', 'img/arv.jpg', 'hivcare/sso_bridge.php');");
}

/* 12 Dec 2026: today's changes - database update, lab speed indexes, Node.js / build of the HIV app */
require_once __DIR__ . '/sections/deploy_checks_2026_12.php';
if ($HIV && is_dir($HIV)) { foreach (dep1212_hiv_rows('hiv_row', $HIV) as $r) { $CHECKS[] = $r; } }

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));

/* Advanced tools - for technicians */
$HIV_CHECKS = [
  ['migrate.php', 'Migration status'],
];
$HIV_CHANGE = [
  ['migrate.php?action=up', 'Apply migrations', 'Apply all pending migrations to the database?'],
  ['migrate.php?action=adopt', 'Adopt existing tables', 'Record the migrations this database already satisfies?'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>HIV Care Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">HIV Care (ARV) deployment</h1>
            <p class="hz-set-sub">Database, files, migrations and OpenMRS imports for the HIV Care module, checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

  <div id="hiv" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-notes-medical text-primary"></i> HIV Care module (HIVCARE)</h4>
          <div class="mb-2">
            <button type="button" id="hiv-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="hivcare/index.html" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open HIV Care module</a>
          </div>
        </div>
        <div id="hiv-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'Tables', 'fa-table'], ['views', 'Views', 'fa-eye'],
            ['migr', 'Migrations', 'fa-list-ol'], ['patients', 'HIV patients', 'fa-user'],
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

        <div id="hiv-action" class="d-none"></div>
        <pre id="hiv-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ OpenMRS Import ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-cloud-download-alt"></i> Import from OpenMRS</h5></div>
      <div class="card-body">
        <p class="small text-muted mb-3">Import patients and clinical data from OpenMRS. Two methods available: direct MySQL connection or SQL backup file.</p>
        
        <!-- Method Selection -->
        <ul class="nav nav-tabs mb-3" id="importMethodTabs">
          <li class="nav-item">
            <a class="nav-link active" id="tab-mysql" data-toggle="tab" href="#mysql-import">MySQL Connection</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="tab-sql" data-toggle="tab" href="#sql-import">SQL Backup File</a>
          </li>
        </ul>
        
        <div class="tab-content">
          <!-- MySQL Connection Method -->
          <div class="tab-pane fade show active" id="mysql-import">
            <h6 class="mb-2">Step 1: Import Patients</h6>
            <form id="openmrs-import-form" class="mb-3">
              <div class="row">
                <div class="col-md-3 mb-2">
                  <label for="openmrs_host" class="form-label">MySQL Host</label>
                  <input type="text" class="form-control" id="openmrs_host" placeholder="192.168.1.15" required>
                  <small class="text-muted">IP address or hostname</small>
                </div>
                <div class="col-md-3 mb-2">
                  <label for="openmrs_dbname" class="form-label">Database Name</label>
                  <input type="text" class="form-control" id="openmrs_dbname" placeholder="openmrs" required>
                </div>
                <div class="col-md-2 mb-2">
                  <label for="openmrs_dbuser" class="form-label">MySQL Username</label>
                  <input type="text" class="form-control" id="openmrs_dbuser" placeholder="medisoft" required>
                </div>
                <div class="col-md-2 mb-2">
                  <label for="openmrs_dbpass" class="form-label">MySQL Password</label>
                  <input type="password" class="form-control" id="openmrs_dbpass" placeholder="password" required>
                </div>
                <div class="col-md-2 mb-2 d-flex align-items-end">
                  <button type="submit" class="btn btn-primary w-100" id="import-btn">
                    <i class="fas fa-download"></i> Import Patients
                  </button>
                </div>
              </div>
            </form>
            
            <h6 class="mb-2">Step 2: Import Clinical Data (Last 2 Years)</h6>
            <button type="button" class="btn btn-secondary" id="import-clinical-btn">
              <i class="fas fa-flask"></i> Import Clinical Data
            </button>
            <small class="text-muted">Import viral loads, CD4, and visit history from the last 2 years</small>
          </div>
          
          <!-- SQL Backup Method -->
          <div class="tab-pane fade" id="sql-import">
            <h6 class="mb-2">Import from SQL Backup File</h6>
            <form id="openmrs-sql-import-form" class="mb-3" enctype="multipart/form-data">
              <div class="row">
                <div class="col-md-6 mb-2">
                  <label for="sql_file" class="form-label">OpenMRS SQL Backup File</label>
                  <input type="file" class="form-control" id="sql_file" name="sql_file" accept=".sql" required>
                  <small class="text-muted">Upload openmrs.sql backup file (max 1000MB)</small>
                </div>
                <div class="col-md-6 mb-2 d-flex align-items-end">
                  <button type="submit" class="btn btn-success w-100" id="import-sql-btn">
                    <i class="fas fa-file-import"></i> Import from SQL
                  </button>
                </div>
              </div>
            </form>
            <p class="small text-muted mb-0">This will extract and import patient names, addresses, observations (viral loads, CD4, vitals), and encounters from the SQL backup file.</p>
          </div>
        </div>
        
        <div id="import-progress-container" class="d-none mt-3">
          <div class="progress mb-2" style="height: 25px;">
            <div id="import-progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%">0%</div>
          </div>
          <div class="d-flex justify-content-between small text-muted">
            <span id="import-message">Initializing...</span>
            <span id="import-time">Elapsed: 0s | ETA: --</span>
          </div>
        </div>
        <div id="import-status" class="d-none mt-2"></div>
        <pre id="import-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="hiv-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= strpos($r['fix'], 'sudo ') === 0
                    ? '<code class="cmd">' . $e($r['fix']) . '</code> <button type="button" class="btn btn-sm btn-link p-0 hiv-copy">copy</button>'
                    : $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="hiv-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="hiv-checks">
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
          <?php foreach ($HIV_CHECKS as [$u, $l]): ?>
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $HIV_DB . $u ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small text-muted mt-2 mb-2">These <span class="text-danger">change the database</span> and ask first:</p>
          <?php foreach ($HIV_CHANGE as [$u, $l, $c]): ?>
            <a class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener" href="<?= $HIV_DB . $u ?>" data-confirm="<?= $e($c) ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small text-muted mt-2 mb-0">
            Guide: <code>hivcare/README.md</code>.
          </p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var DB = '<?= $HIV_DB ?>';
    var root = document.getElementById('hiv');
    var banner = document.getElementById('hiv-banner');
    var actionEl = document.getElementById('hiv-action');
    var logEl = document.getElementById('hiv-log');
    var fixesEl = document.getElementById('hiv-fixes');
    var checksEl = document.getElementById('hiv-checks');
    var autoDone = {}, busy = false, LOCAL = true;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function getJSON(url) {
      var cacheBuster = '?t=' + Date.now();
      return Promise.race([
        fetch(DB + url + cacheBuster, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
          if (r.status === 403) throw new Error('refused - open this page on the server itself, or sign in as admin / titulaire');
          return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]); } });
        }),
        new Promise(function(_, reject) { setTimeout(function() { reject(new Error('Request timeout after 30 seconds')); }, 30000); })
      ]);
    }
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
      var li = document.createElement('li'); li.className = 'mb-2 hiv-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>' + (btn || '');
      fixesEl.appendChild(li);
      document.getElementById('hiv-nofix').classList.add('d-none');
    }
    function addCheck(state, label, detail) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary' }[state];
      var tr = document.createElement('tr'); tr.className = 'hiv-js';
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td>' + detail + '</td>';
      checksEl.appendChild(tr);
    }
    function clearJs() {
      root.querySelectorAll('.hiv-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('hiv-nofix').classList.remove('d-none');
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }
    function btn(run, label, cls) { return ' <button type="button" class="btn btn-sm ' + (cls || 'btn-outline-danger') + ' ml-1 py-0" data-run="' + run + '">' + label + '</button>'; }

    /* ---------- show ---------- */
    function render(s) {
      LOCAL = !!s.local;
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, v = s.views, m = s.migrations, e = s.extra_tables || {present: 0, expected: 0, missing: []};
      tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      var vBad = v.missing.length + v.broken.length;
      tile('views', vBad ? (v.present ? 'mid' : 'bad') : 'ok', v.present + ' / ' + v.expected, vBad ? vBad + ' missing or broken' : 'all working');
      tile('migr', m.pending.length ? 'mid' : 'ok', m.applied + ' / ' + m.total, m.pending.length ? m.pending.length + ' waiting' : 'up to date');
      if (s.counts && s.counts.patients != null) tile('patients', 'ok', String(s.counts.patients), (s.counts.appointments || 0) + ' appointments &middot; ' + (s.counts.events || 0) + ' events');
      else tile('patients', 'wait', '&ndash;', 'after install');

      clearJs();
      if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)));
      if (vBad) addFix('<strong>Views missing or broken:</strong> ' + esc(list(v.missing.concat(v.broken))));
      if (e.missing.length) addFix('<strong>Extra tables missing:</strong> ' + esc(list(e.missing)));
    }

    /* ---------- decide ---------- */
    function decide(s) {
      actionEl.classList.add('d-none'); actionEl.innerHTML = '';
      switch (s.state) {
        case 'ready':
          setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed and up to date.</strong> All HIV tables and views are in <strong>' + esc(s.database) + '</strong>.');
          return;
        case 'install':
          return auto('install', 'No HIV tables in this database yet - creating every table and view (first install)&hellip;',
            [['creating tables and views', 'migrate.php?action=up', 'migrate']]);
        case 'update':
          return auto('update', 'A newer version of the HIV database is waiting - updating&hellip;',
            [['applying ' + s.migrations.pending.join(', '), 'migrate.php?action=up', 'migrate']]);
        case 'heal':
          return auto('heal', 'Some HIV tables or views are missing - re-creating only those (existing data is never touched)&hellip;',
            [['re-creating what is missing', 'migrate.php?action=heal', 'heal']]);
        case 'adopt':
          setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>This database has HIV tables that were installed before the migration runner.</strong> Adopt them once, so updates can run.');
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

    function runSteps(steps) {
      busy = true; logEl.innerHTML = '';
      var chain = Promise.resolve();
      steps.forEach(function (st) {
        chain = chain.then(function () {
          log(st[0] + '\u2026');
          return getText(st[1]).then(function (txt) {
            var lines = txt.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
            var bad = /(^|\s)(FAILED|STOPPED|REFUSED|FAIL:)/.test(txt);
            lines.filter(function (l) { return /^(---|OK|FAILED|STOPPED|REFUSED|FAIL|\d+ migration|\d+ statement|Writing to|state present|STATE MISSING)/i.test(l); })
                 .slice(0, 40).forEach(function (l) { log('  ' + l, /FAIL|STOPPED|REFUSED|MISSING/.test(l) ? 'todo' : 'done'); });
            if (bad) throw new Error('stopped - see the red line above');
          });
        });
      });
      return chain.then(function () { log('Done.', 'done'); })
        .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    }

    function load() {
      if (busy) return;
      console.log('Loading database state...');
      getJSON('summary.php').then(function (s) {
        console.log('Summary loaded:', s);
        if (!s.ok) throw new Error(s.error || 'summary failed');
        render(s); decide(s);
      }).catch(function (e) {
        console.error('Load error:', e);
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message));
      });
    }

    /* ---------- buttons ---------- */
    root.addEventListener('click', function (ev) {
      var a = ev.target.closest('a[data-confirm]');
      if (a && !confirm(a.getAttribute('data-confirm'))) { ev.preventDefault(); return; }
      var c = ev.target.closest('.hiv-copy');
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
        adopt:     ['Record the HIV tables this database already has, so updates can run?', [['adopting existing tables', 'migrate.php?action=adopt', 'adopt']]],
      }[what];
      if (!jobs || !confirm(jobs[0])) return;
      if (!LOCAL) { alert('This only works when the page is opened on the server itself (http://localhost/...).'); return; }
      actionEl.classList.add('d-none');
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip;');
      runSteps(jobs[1]);
    });
    document.getElementById('hiv-refresh').addEventListener('click', function () { autoDone = {}; logEl.classList.add('d-none'); load(); });

    // OpenMRS import with progress
    document.getElementById('openmrs-import-form').addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (busy) return;
      if (!LOCAL) { alert('Import only works when the page is opened on the server itself (http://localhost/...).'); return; }

      var host = document.getElementById('openmrs_host').value.trim();
      var dbname = document.getElementById('openmrs_dbname').value.trim();
      var dbuser = document.getElementById('openmrs_dbuser').value.trim();
      var dbpass = document.getElementById('openmrs_dbpass').value.trim();

      if (!host || !dbname || !dbuser || !dbpass) {
        alert('Please fill in all MySQL connection details');
        return;
      }

      if (!confirm('Import patients from OpenMRS MySQL database ' + host + '/' + dbname + '? This will add new patients to the HIV Care module.')) {
        return;
      }

      busy = true;
      var progressContainer = document.getElementById('import-progress-container');
      var progressBar = document.getElementById('import-progress-bar');
      var progressMessage = document.getElementById('import-message');
      var progressTime = document.getElementById('import-time');
      var importStatus = document.getElementById('import-status');
      var importLog = document.getElementById('import-log');
      var importBtn = document.getElementById('import-btn');

      progressContainer.classList.remove('d-none');
      importStatus.classList.remove('d-none');
      importLog.classList.remove('d-none');
      importLog.innerHTML = '';
      importBtn.disabled = true;
      progressBar.style.width = '0%';
      progressBar.textContent = '0%';
      progressMessage.textContent = 'Connecting to OpenMRS...';
      progressTime.textContent = 'Elapsed: 0s | ETA: estimating...';

      var startTime = Date.now();
      var progressInterval = setInterval(function() {
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        var percent = Math.min(95, Math.floor(elapsed / 6)); // Assume ~6 min max, update every second
        progressBar.style.width = percent + '%';
        progressBar.textContent = percent + '%';
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: estimating...';
      }, 1000);

      fetch(DB + 'import_openmrs.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ host: host, dbname: dbname, dbuser: dbuser, dbpass: dbpass })
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        progressBar.style.width = '100%';
        progressBar.textContent = '100%';
        progressBar.classList.remove('progress-bar-animated');
        progressMessage.textContent = data.message;
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: completed';
        importStatus.innerHTML = '';
        if (data.ok) {
          importStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + data.message + '</div>';
          log('Import completed: ' + data.imported + ' patients imported, ' + (data.skipped || 0) + ' skipped (Total: ' + data.total_fetched + ')', 'done');
          log('Total time: ' + elapsed + ' seconds', 'done');
        } else {
          importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + data.error + '</div>';
          log('Import failed: ' + data.error, 'todo');
          if (data.trace) log('Trace: ' + data.trace, 'todo');
        }
        busy = false;
        importBtn.disabled = false;
        load(); // Refresh the dashboard
      })
      .catch(function(e) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + e.message + '</div>';
        log('Import failed: ' + e.message, 'todo');
        progressBar.classList.remove('progress-bar-animated');
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: failed';
        busy = false;
        importBtn.disabled = false;
      });
    });

    // Clinical data import
    document.getElementById('import-clinical-btn').addEventListener('click', function (ev) {
      ev.preventDefault();
      if (busy) return;
      if (!LOCAL) { alert('Import only works when the page is opened on the server itself (http://localhost/...).'); return; }

      var host = document.getElementById('openmrs_host').value.trim();
      var dbname = document.getElementById('openmrs_dbname').value.trim();
      var dbuser = document.getElementById('openmrs_dbuser').value.trim();
      var dbpass = document.getElementById('openmrs_dbpass').value.trim();

      if (!host || !dbname || !dbuser || !dbpass) {
        alert('Please fill in all MySQL connection details above first');
        return;
      }

      if (!confirm('Import clinical data (viral loads, CD4, visits) from the last 2 years from OpenMRS? This may take several minutes.')) {
        return;
      }

      busy = true;
      var progressContainer = document.getElementById('import-progress-container');
      var progressBar = document.getElementById('import-progress-bar');
      var progressMessage = document.getElementById('import-message');
      var progressTime = document.getElementById('import-time');
      var importStatus = document.getElementById('import-status');
      var importLog = document.getElementById('import-log');
      var clinicalBtn = document.getElementById('import-clinical-btn');

      progressContainer.classList.remove('d-none');
      importStatus.classList.remove('d-none');
      importLog.classList.remove('d-none');
      importLog.innerHTML = '';
      clinicalBtn.disabled = true;
      progressBar.style.width = '0%';
      progressBar.textContent = '0%';
      progressMessage.textContent = 'Importing clinical data...';
      progressTime.textContent = 'Elapsed: 0s | ETA: estimating...';

      var startTime = Date.now();
      var progressInterval = setInterval(function() {
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        var percent = Math.min(95, Math.floor(elapsed / 6));
        progressBar.style.width = percent + '%';
        progressBar.textContent = percent + '%';
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: estimating...';
      }, 1000);

      fetch(DB + 'import_openmrs_clinical.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ host: host, dbname: dbname, dbuser: dbuser, dbpass: dbpass })
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        progressBar.style.width = '100%';
        progressBar.textContent = '100%';
        progressBar.classList.remove('progress-bar-animated');
        progressMessage.textContent = data.message;
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: completed';
        importStatus.innerHTML = '';
        if (data.ok) {
          importStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + data.message + '</div>';
          log('Clinical data imported: ' + data.imported.viral_loads + ' viral loads, ' + data.imported.cd4 + ' CD4 tests, ' + data.imported.encounters + ' encounters', 'done');
          log('Total time: ' + elapsed + ' seconds', 'done');
        } else {
          importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + data.error + '</div>';
          log('Import failed: ' + data.error, 'todo');
        }
        busy = false;
        clinicalBtn.disabled = false;
        load();
      })
      .catch(function(e) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + e.message + '</div>';
        log('Import failed: ' + e.message, 'todo');
        progressBar.classList.remove('progress-bar-animated');
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: failed';
        busy = false;
        clinicalBtn.disabled = false;
      });
    });

    // SQL backup import
    document.getElementById('openmrs-sql-import-form').addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (busy) return;
      if (!LOCAL) { alert('Import only works when the page is opened on the server itself (http://localhost/...).'); return; }

      var fileInput = document.getElementById('sql_file');
      var file = fileInput.files[0];
      console.log('File selected:', file); // Debug

      if (!file) {
        alert('Please select an SQL backup file');
        return;
      }

      if (!confirm('Import patient and clinical data from OpenMRS SQL backup file "' + file.name + '"? This may take several minutes.')) {
        return;
      }

      console.log('Creating FormData...'); // Debug

      busy = true;
      var progressContainer = document.getElementById('import-progress-container');
      var progressBar = document.getElementById('import-progress-bar');
      var progressMessage = document.getElementById('import-message');
      var progressTime = document.getElementById('import-time');
      var importStatus = document.getElementById('import-status');
      var importLog = document.getElementById('import-log');
      var sqlBtn = document.getElementById('import-sql-btn');

      progressContainer.classList.remove('d-none');
      importStatus.classList.remove('d-none');
      importLog.classList.remove('d-none');
      importLog.innerHTML = '';
      sqlBtn.disabled = true;
      progressBar.style.width = '0%';
      progressBar.textContent = '0%';
      progressMessage.textContent = 'Parsing SQL file...';
      progressTime.textContent = 'Elapsed: 0s | ETA: estimating...';

      var formData = new FormData();
      formData.append('sql_file', file);
      console.log('FormData created, keys:', formData.keys()); // Debug

      var startTime = Date.now();
      var progressInterval = setInterval(function() {
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        var percent = Math.min(95, Math.floor(elapsed / 10));
        progressBar.style.width = percent + '%';
        progressBar.textContent = percent + '%';
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: estimating...';
      }, 1000);

      fetch(DB + 'import_openmrs_sql.php', {
        method: 'POST',
        body: formData
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        progressBar.style.width = '100%';
        progressBar.textContent = '100%';
        progressBar.classList.remove('progress-bar-animated');
        progressMessage.textContent = data.message;
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: completed';
        importStatus.innerHTML = '';
        if (data.ok) {
          importStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> ' + data.message + '</div>';
          log('SQL import completed: ' + data.imported.patients + ' patients updated, ' + data.imported.observations + ' observations, ' + data.imported.encounters + ' encounters', 'done');
          log('Total time: ' + elapsed + ' seconds', 'done');
        } else {
          importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + data.error + '</div>';
          log('Import failed: ' + data.error, 'todo');
        }
        busy = false;
        sqlBtn.disabled = false;
        load();
      })
      .catch(function(e) {
        clearInterval(progressInterval);
        var elapsed = Math.floor((Date.now() - startTime) / 1000);
        importStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Import failed: ' + e.message + '</div>';
        log('Import failed: ' + e.message, 'todo');
        progressBar.classList.remove('progress-bar-animated');
        progressTime.textContent = 'Elapsed: ' + elapsed + 's | ETA: failed';
        busy = false;
        sqlBtn.disabled = false;
      });
    });

    console.log('SQL import form listener attached'); // Debug

    // Simple tab switcher fallback
    document.querySelectorAll('#importMethodTabs a').forEach(function(tab) {
      tab.addEventListener('click', function(e) {
        e.preventDefault();
        var target = this.getAttribute('href');
        document.querySelectorAll('#importMethodTabs a').forEach(function(t) { t.classList.remove('active'); });
        document.querySelectorAll('.tab-pane').forEach(function(p) { p.classList.remove('active', 'show'); });
        this.classList.add('active');
        document.querySelector(target).classList.add('active', 'show');
      });
    });

    load();
  })();
  </script>
        </div>
      </main>

<script>
/* Import-method tabs (the old page used Bootstrap's jQuery tab plugin; this keeps the same markup without it). */
(function () {
  document.querySelectorAll('.hz-dep [data-toggle="tab"]').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      ev.preventDefault();
      var nav = a.closest('.nav'), pane = document.querySelector(a.getAttribute('href'));
      if (!pane) return;
      nav.querySelectorAll('.nav-link').forEach(function (l) { l.classList.remove('active'); });
      a.classList.add('active');
      pane.parentNode.querySelectorAll(':scope > .tab-pane').forEach(function (p) { p.classList.remove('active', 'show'); });
      pane.classList.add('active', 'show');
    });
  });
})();
</script>

    </div>
  </div>
</body>
</html>
