<?php
/**
 * settings/pharmacy_deployment.php - Pharmacy deployment (Dispensing + Stock + RMS sending).
 *
 * Same pattern and shell as settings/eye_deployment.php, hiv_deployment.php and ncd_deployment.php (Settings sidebar +
 * topbar, admin only, every relative URL resolves against <base> = the Medisoft root).
 * Pharmacy is two screens that share one database: Dispensing (pharmacy/dispense/) and Stock (pharmacy/stock/),
 * plus the sending of data to RMS (the national medicines supply system): DAILY CONSUMPTION and STOCK LEVELS.
 * This page checks the module files and the places that wire them in, reads the database / RMS state from
 * pharmacy/settings_api.php (read-only) and lets an admin switch the automatic sending on or off, send now,
 * and create missing tables.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['pharmacy'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'pharmacy';
$hz_settings_crumb = 'Pharmacy Deployment';
/* =============================================================================
   Pharmacy deployment - one-screen summary.

   What the page does:
     1. PHP below reads FILES only (Dispensing and Stock files, the places that wire them in, the RMS sync job files,
        leftovers such as temporary diagnostic files).
     2. The script asks pharmacy/settings_api.php (read-only) for the database and RMS state: the pharmacy tables,
        the medicine -> NPC code mapping, what was sent to RMS, the automatic-sync switch, the scheduled job.
     3. NOTHING IS CHANGED BY ITSELF. Unlike the module pages, opening this page never creates tables and never sends
        anything to RMS: creating tables (it seeds an empty catalogue), switching the sending on/off and sending now
        are buttons, because they change data on this server or send data to RMS.
   NOT ON THIS PAGE, ON PURPOSE: the RMS login and server address (stock/api/_rms_config.php: shown only as
   "set / not set", never their values), product mapping (Stock > RMS), purchase orders.
   ============================================================================= */
$ROOT   = realpath(__DIR__ . '/..');
$PH_API = 'pharmacy/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

function ph_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
function ph_src(string $root, string $rel): string
{
    $p = $root . '/' . $rel;
    return is_file($p) ? (string) file_get_contents($p) : '';
}
$CHECKS = [];

/* ---------- module files ---------- */
$need = [
    /* Dispensing */
    'pharmacy/dispense/index.php', 'pharmacy/dispense/module.js', 'pharmacy/dispense/module.css',
    'pharmacy/dispense/api/_bootstrap.php', 'pharmacy/dispense/api/dispense.php', 'pharmacy/dispense/api/queue.php', 'pharmacy/dispense/api/rms_auto_tick.php',
    /* Stock */
    'pharmacy/stock/index.php', 'pharmacy/stock/module.js', 'pharmacy/stock/receive-rms.js',
    'pharmacy/stock/api/_bootstrap.php', 'pharmacy/stock/api/stock.php', 'pharmacy/stock/api/products.php',
    /* RMS sending */
    'pharmacy/stock/api/_rms_tables.php', 'pharmacy/stock/api/_rms_sync_lib.php', 'pharmacy/stock/api/_rms_config.php',
    'pharmacy/stock/api/rms_consumption.php', 'pharmacy/stock/api/rms_sync_run.php',
    'pharmacy/stock/api/install_rms_sync_task.php', 'pharmacy/stock/api/install_rms_sync_task.bat', 'pharmacy/stock/api/install_rms_sync_task.sh',
    /* shared */
    'pharmacy/setup_verification.php', 'pharmacy/setup_seed_data.json', 'pharmacy/settings_api.php',
];
$missing = $ROOT ? array_values(array_filter($need, fn($f) => !is_file($ROOT . '/' . $f))) : $need;
$CHECKS[] = $missing
    ? ph_row('todo', 'Module files', 'Missing: ' . implode(', ', array_slice($missing, 0, 6)) . (count($missing) > 6 ? ' +' . (count($missing) - 6) . ' more' : ''), 'Copy the missing file(s) from a working Medisoft copy (git pull).')
    : ph_row('done', 'Module files', 'All ' . count($need) . ' in place (Dispensing, Stock, RMS sending, schema installer)');

/* ---------- PHP ---------- */
$ext = array_values(array_filter(['curl', 'pdo_mysql', 'mbstring', 'json'], fn($x) => !extension_loaded($x)));
$CHECKS[] = (version_compare(PHP_VERSION, '7.4.0', '>=') && !$ext)
    ? ph_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . '), with curl, pdo_mysql, mbstring and json')
    : ph_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ($ext ? ' - missing extension(s): ' . implode(', ', $ext) : ' is too old'),
        $ext ? 'Enable the extension(s) in php.ini (curl is what talks to RMS) and restart Apache.' : 'The pharmacy code needs PHP 7.4 or newer.');

/* ---------- the places that wire the module in ---------- */
$wire = [
    ['applicationsx.php',                   ['pharmacy/dispense/index.php'],              'the DISTRIBUTION / POINTAGE tile'],
    ['applicationsx.php',                   ['pharmacy/stock/index.php'],                 'the STOCK tile'],
    ['pharmacy/dispense/index.php',         ['setup_verification'],                       'the Dispensing schema check'],
    ['pharmacy/stock/index.php',            ['setup_verification'],                       'the Stock schema check'],
    ['pharmacy/stock/receive-rms.js',       ['autoTick'],                                 'the Stock page-load sync trigger'],
    ['pharmacy/dispense/module.js',         ['rms_auto_tick'],                            'the Dispensing page-load sync trigger'],
    ['pharmacy/stock/api/rms_consumption.php', ['auto_status', 'auto_toggle', 'auto_run'], 'the Stock > RMS sync actions'],
];
$unwired = [];
foreach ($wire as [$f, $needles, $what]) {
    $src = ph_src($ROOT, $f);
    $ok = $src !== '' && count(array_filter($needles, fn($n) => strpos($src, $n) !== false)) === count($needles);
    if (!$ok) $unwired[] = $f . ' (' . $what . ')';
}
$CHECKS[] = $unwired
    ? ph_row('todo', 'Wiring', 'Not wired in: ' . implode('; ', $unwired), 'Update these files from a working Medisoft copy (git pull).')
    : ph_row('done', 'Wiring', 'Launcher tiles, schema checks, the sync triggers on both screens and the Stock > RMS actions are all in place');

/* ---------- RMS sync job files / scheduled job ---------- */
$api = $ROOT ? $ROOT . '/pharmacy/stock/api' : '';
$installer = $IS_WIN ? 'install_rms_sync_task.bat' : 'install_rms_sync_task.sh';
$CHECKS[] = ($api && is_file($api . '/rms_sync_run.php') && is_file($api . '/' . $installer))
    ? ph_row('done', 'Daily job files', 'rms_sync_run.php and ' . $installer . ' are there (the job itself is checked in "Sending to RMS" above)')
    : ph_row('todo', 'Daily job files', 'rms_sync_run.php or ' . $installer . ' is missing', 'Copy them from a working Medisoft copy (pharmacy/stock/api/).');
$CHECKS[] = ($api && is_dir($api) && is_writable($api))
    ? ph_row('done', 'Job log', 'pharmacy/stock/api/ is writable: the scheduled job writes rms_sync.log there')
    : ph_row('warn', 'Job log', 'pharmacy/stock/api/ is not writable by the web server', 'The scheduled job logs to rms_sync.log in that folder; give the account that runs the job write access.');

/* ---------- leftovers that should not stay on a live server ---------- */
$stray = [];
if ($ROOT) {
    foreach (['pharmacy/stock/api', 'pharmacy/dispense/api'] as $d) {
        foreach ((array) glob($ROOT . '/' . $d . '/{_diag*_tmp.php,_verify_tmp.php,*.bak*}', GLOB_BRACE) as $f) $stray[] = $d . '/' . basename($f);
    }
}
$CHECKS[] = $stray
    ? ph_row('warn', 'Leftover files', count($stray) . ' temporary / backup file(s) in the API folders: ' . implode(', ', array_slice($stray, 0, 5)) . (count($stray) > 5 ? ' +' . (count($stray) - 5) . ' more' : ''),
        'Move them out of the Medisoft folder: a temporary diagnostic page or a backup copy of an API file should not be reachable on a live server.')
    : ph_row('done', 'Leftover files', 'No temporary diagnostic or backup files in the pharmacy API folders');

/* ---------- the older sender (replaced by the automatic sync) ---------- */
$legacy = $ROOT ? array_values(array_filter(['pharmacy/send_pharmacy_levels.php', 'pharmacy/api_send_pharmacy_levels.php', 'pharmacy/api_send_pharmacy_levels_proxy.php', 'pharmacy/trigger_pharmacy_export.php'], fn($f) => is_file($ROOT . '/' . $f))) : [];
$CHECKS[] = $legacy
    ? ph_row('info', 'Older stock-level sender', count($legacy) . ' file(s) of the older sender are still in pharmacy/. The automatic sync on this page does not use them.', 'If nobody uses them, move them out of the Medisoft folder: they hold their own server address and key.')
    : ph_row('done', 'Older stock-level sender', 'Not present - stock levels go to RMS only through the automatic sync');

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));

$installCmd = $IS_WIN
    ? 'Open Command Prompt as Administrator and run: ' . ($ROOT ? str_replace('/', '\\', $ROOT) : 'C:\\xampp\\htdocs\\rhie-medisoft-v-2026') . '\\pharmacy\\stock\\api\\install_rms_sync_task.bat'
    : 'In a terminal: sudo php ' . ($ROOT ?: '/path/to/medisoft') . '/pharmacy/stock/api/install_rms_sync_task.php';

/* Advanced tools - for technicians */
$PH_CHECKS = [
    ['settings_api.php', 'Pharmacy / RMS state (JSON)', 'Read-only.'],
    ['setup_verification.php?json=1', 'Schema installer report', 'Creates any missing pharmacy table, like the button above.'],
    ['stock/api/rms_consumption.php?action=auto_status', 'Automatic sync status (JSON)', 'Read-only.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Pharmacy Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Pharmacy deployment</h1>
            <p class="hz-set-sub">Dispensing and Stock on one database, and the sending of daily consumption and stock levels to RMS.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

  <div id="ph" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-pills text-primary"></i> Pharmacy module</h4>
          <div class="mb-2">
            <button type="button" id="ph-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="pharmacy/dispense/index.php" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="fas fa-external-link-alt"></i> Dispensing</a>
            <a href="pharmacy/stock/index.php" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Stock</a>
          </div>
        </div>
        <div id="ph-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'Tables', 'fa-table'], ['map', 'Medicines mapped', 'fa-link'],
            ['cons', 'Consumption sent', 'fa-calendar-check'], ['stock', 'Stock levels sent', 'fa-boxes'], ['job', 'Daily job', 'fa-clock'],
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

        <div id="ph-action" class="d-none"></div>
        <pre id="ph-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ sending to RMS ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fas fa-paper-plane"></i> Sending to RMS</h5>
        <span id="ph-auto-badge" class="badge badge-secondary">&hellip;</span>
      </div>
      <div class="card-body">
        <p class="small text-muted mb-2">
          <strong>Daily consumption:</strong> one submission for each day that had movement on a mapped medicine, from the day after &ldquo;sent through&rdquo; up to yesterday (at most 31 days per run). A day that fails stops the run and is tried again next time.<br>
          <strong>Stock levels:</strong> a snapshot of the mapped medicines that have stock, sent when the stock changed since the last snapshot, or when 24 hours have passed.<br>
          <strong>When it runs:</strong> when someone opens Stock or Dispensing (at most once an hour) and, if the daily job is installed, every night at 00:00.
        </p>
        <div class="mb-3">
          <button type="button" id="ph-toggle" class="btn btn-sm btn-outline-secondary" data-run="toggle" disabled><i class="fas fa-power-off"></i> &hellip;</button>
          <button type="button" class="btn btn-sm btn-primary" data-run="sync" disabled><i class="fas fa-sync"></i> Sync now</button>
          <button type="button" class="btn btn-sm btn-outline-secondary" data-run="stock" disabled><i class="fas fa-boxes"></i> Send stock levels now</button>
        </div>
        <table class="table table-sm checks mb-0"><tbody id="ph-send-rows">
          <tr><td colspan="2" class="text-muted">Loading&hellip;</td></tr>
        </tbody></table>
        <p class="small text-muted mt-2 mb-0">The RMS login and server address are kept in <code>pharmacy/stock/api/_rms_config.php</code> and are not shown or changed here.</p>
      </div>
    </div>

    <!-- ============ last run + submissions ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-history"></i> Recent runs</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0">
          <thead><tr><th>Started</th><th>By</th><th>Result</th></tr></thead>
          <tbody id="ph-runs"><tr><td colspan="3" class="text-muted">Loading&hellip;</td></tr></tbody>
        </table>
        <div id="ph-last-actions" class="px-3 py-2 small"></div>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-file-upload"></i> Latest submissions to RMS</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0">
          <thead><tr><th>Sent</th><th>What</th><th>Result</th></tr></thead>
          <tbody id="ph-subs"><tr><td colspan="3" class="text-muted">Loading&hellip;</td></tr></tbody>
        </table>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="ph-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="ph-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="ph-checks">
          <?php foreach ($CHECKS as $r): ?>
            <tr><td><i class="fas <?= $ICON[$r['state']] ?>"></i> <?= $r['label'] ?></td><td><?= $r['detail'] ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      </div>
    </div>

    <!-- ============ who may do what ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-user-lock"></i> Who may do what</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody>
          <tr><td>Dispense medicines</td><td>pharmacist, nurse, accountant, titulaire, admin, Verification, manager (everyone else signed in can look)</td></tr>
          <tr><td>Manage stock, map medicines, change the RMS switch in Stock</td><td>Stock access level 3</td></tr>
          <tr><td>Switch the RMS sending on/off, send now, create tables (this page)</td><td>admin only</td></tr>
        </tbody></table>
      </div>
    </div>

    <!-- ============ advanced ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>Advanced tools (for technicians)</summary>
          <p class="small text-muted mt-2 mb-2">Each opens in a new tab and answers to an admin session:</p>
          <?php foreach ($PH_CHECKS as [$u, $l, $n]): ?>
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $PH_API . $u ?>" title="<?= $e($n) ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small mt-2 mb-1">Install or repair the daily job (00:00):</p>
          <pre class="bg-light border rounded p-2 small mb-1"><?= $e($installCmd) ?></pre>
          <p class="small text-muted mb-0">
            Run the sync by hand: <code>php pharmacy/stock/api/rms_sync_run.php</code>. Guides: <code>PLANS/</code> pharmacy notes in the project (RMS auto-sync, schema installer).
          </p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var API = '<?= $PH_API ?>';
    var IS_WIN = <?= $IS_WIN ? 'true' : 'false' ?>;
    var INSTALL = <?= json_encode($installCmd) ?>;
    var root = document.getElementById('ph');
    var banner = document.getElementById('ph-banner');
    var actionEl = document.getElementById('ph-action');
    var logEl = document.getElementById('ph-log');
    var fixesEl = document.getElementById('ph-fixes');
    var autoOn = null, busy = false, cur = null;

    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function http(url, opt) {
      return Promise.race([
        fetch(API + url, opt).then(function (r) {
          return r.text().then(function (t) {
            var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
            if (r.status === 401) throw new Error('your session has expired: sign in again');
            if (r.status === 403 && !(d && d.error)) throw new Error('refused - sign in as admin');
            if (!d) throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]);
            if (d.ok === false) throw new Error(d.error || d.message || ('HTTP ' + r.status));
            return d;
          });
        }),
        new Promise(function (_, reject) { setTimeout(function () { reject(new Error('timeout after 6 minutes')); }, 360000); })
      ]);
    }
    function getJSON(url) { return http(url + (url.indexOf('?') < 0 ? '?' : '&') + 't=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' }); }
    function postJSON(url, body) { return http(url, { method: 'POST', cache: 'no-store', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) }); }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; logEl.scrollTop = logEl.scrollHeight; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls) {
      var li = document.createElement('li'); li.className = 'mb-2 ph-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>';
      fixesEl.appendChild(li);
      document.getElementById('ph-nofix').classList.add('d-none');
    }
    function clearJs() {
      root.querySelectorAll('.ph-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('ph-nofix').classList.remove('d-none');
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }
    function day(s) { return s ? String(s).substr(0, 10) : ''; }
    function ago(h) {   /* h = whole hours, worked out by the database */
      if (h == null) return '';
      return h < 1 ? 'less than an hour ago' : h < 48 ? h + ' hour(s) ago' : Math.round(h / 24) + ' days ago';
    }
    function result(s) {
      var m = { ACCEPTED: 'text-success', PARTIALLY_ACCEPTED: 'text-warning', DUPLICATE: 'text-secondary' };
      return '<span class="' + (m[s] || 'text-danger') + '">' + esc(String(s || '').replace(/_/g, ' ').toLowerCase()) + '</span>';
    }
    function setButtons(on) {
      root.querySelectorAll('[data-run]').forEach(function (b) { b.disabled = !on; });
    }

    /* ---------- show ---------- */
    function render(s) {
      cur = s;
      var t = s.tables, c = s.catalogue, a = s.auto, j = s.scheduler, g = s.config;
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      if (c) tile('map', c.unmapped_with_stock ? 'mid' : (c.mapped ? 'ok' : 'mid'), c.mapped + ' / ' + c.meds, c.unmapped_with_stock ? c.unmapped_with_stock + ' with stock not mapped' : 'all medicines with stock');
      else tile('map', 'wait', '&ndash;', 'after tables');
      if (a) {
        tile('cons', a.days_pending ? 'mid' : (a.cons_through ? 'ok' : 'wait'), a.cons_through ? '<span style="font-size:17px">' + esc(day(a.cons_through)) + '</span>' : 'not started', a.days_pending ? a.days_pending + ' day(s) waiting' : (a.cons_through ? 'up to date' : 'first run sets the start'));
        tile('stock', a.stock_last_at ? (a.stock_changed ? 'mid' : 'ok') : 'wait', a.stock_last_at ? '<span style="font-size:17px">' + esc(day(a.stock_last_at)) + '</span>' : 'never', a.stock_last_at ? (a.stock_changed ? 'stock changed since' : 'unchanged since') : 'not sent yet');
        var sch = j.last_run ? ago(j.last_run_hours) : (j.page_runs ? 'only by page load' : 'no run yet');
        var fresh = j.last_run && j.last_run_hours < 36;
        tile('job', fresh ? 'ok' : 'mid', fresh ? 'Running' : (j.cron_installed === true ? 'Installed' : 'Not seen'), esc(sch));
      } else {
        tile('cons', 'wait', '&ndash;', 'after tables'); tile('stock', 'wait', '&ndash;', 'after tables'); tile('job', 'wait', '&ndash;', 'after tables');
      }

      /* the sending card */
      var badge = document.getElementById('ph-auto-badge');
      var tg = document.getElementById('ph-toggle');
      if (a) {
        autoOn = a.enabled;
        badge.className = 'badge badge-' + (a.enabled ? 'success' : 'warning'); badge.textContent = a.enabled ? 'Automatic sending ON' : 'Automatic sending OFF';
        tg.innerHTML = '<i class="fas fa-power-off"></i> ' + (a.enabled ? 'Switch off' : 'Switch on');
        tg.className = 'btn btn-sm ' + (a.enabled ? 'btn-outline-secondary' : 'btn-success');
      } else { badge.className = 'badge badge-secondary'; badge.textContent = 'Not available'; }
      var rows = [];
      function row(l, v) { rows.push('<tr><td>' + l + '</td><td>' + v + '</td></tr>'); }
      row('RMS environment', g.exists ? esc(g.environment || 'not named') + ' &middot; ' + esc(g.host || 'no server') : '<span class="todo">_rms_config.php not found</span>');
      row('Source system / unit', g.exists ? esc(g.source_system) + ' / ' + esc(g.unit) + ' &middot; timeout ' + esc(g.timeout) + ' s' : '&ndash;');
      row('RMS login', g.complete ? '<span class="done">Set</span>' : '<span class="todo">Not complete</span>');
      if (s.facility) row('Facility (FOSAID)', s.facility.fosaid ? esc(s.facility.fosaid) + ' &middot; ' + esc(s.facility.name) : '<span class="todo">Not set in the address table</span>');
      if (a) {
        row('Consumption sent through', a.cons_through ? esc(day(a.cons_through)) + (a.days_pending ? ' &middot; <span class="warn">' + a.days_pending + ' day(s) waiting</span>' : ' &middot; up to date') : 'Not started: the first run starts from the last accepted submission, or 2 days back');
        row('Stock levels last sent', a.stock_last_at ? esc(a.stock_last_at) + (a.stock_changed ? ' &middot; <span class="warn">stock has changed since</span>' : ' &middot; unchanged') : 'Never');
        row('Last accepted by RMS', 'consumption: ' + esc(s.last_ok.consumption || 'never') + ' &middot; stock: ' + esc(s.last_ok.stock || 'never'));
        row('Last run', a.last_run ? esc(a.last_run.started_at) + ' (' + esc(String(a.last_run.trigger_by).replace(/^manual:.*/, 'by hand')) + ') &middot; ' + esc(a.last_run.summary || 'running') : 'No run yet');
        row('Running now', a.running ? 'Yes' : 'No');
        row('Daily job (00:00)', j.last_run ? '<span class="done">Last run by the job: ' + esc(j.last_run) + '</span> (' + j.runs + ' run(s) in all)' :
          (j.cron_installed === true ? 'Installed (cron), has not run yet' : '<span class="warn">No run by the job recorded yet</span>'));
        row('Run by page load', j.page_runs ? esc(j.page_runs) + ' run(s), last ' + esc(j.last_page_run) : 'None yet');
      }
      row('Server clock', esc(s.php_tz) + ' &middot; PHP ' + esc(s.php_now) + ' &middot; database ' + esc(s.db_now));
      document.getElementById('ph-send-rows').innerHTML = rows.join('');

      /* runs */
      document.getElementById('ph-runs').innerHTML = (a && a.runs.length) ? a.runs.map(function (r) {
        var by = String(r.trigger_by || '').replace(/^manual:.*/, 'by hand');
        return '<tr><td>' + esc(r.started_at) + '</td><td>' + esc(by) + '</td><td class="' + (+r.errors ? 'todo' : '') + '">' + esc(r.summary || 'running') + '</td></tr>';
      }).join('') : '<tr><td colspan="3" class="text-muted">No run recorded yet.</td></tr>';
      var la = a && a.last_run && a.last_run.actions ? a.last_run.actions : [];
      document.getElementById('ph-last-actions').innerHTML = la.length ? '<strong>Last run, step by step</strong><ul class="mb-0 pl-3">' + la.map(function (x) {
        var cls = x.result === 'sent' ? 'done' : (x.result === 'skipped' ? '' : 'todo');
        return '<li><span class="' + cls + '">' + esc(x.kind) + (x.day ? ' ' + esc(x.day) : '') + ' &ndash; ' + esc(x.result) + '</span>' + (x.status ? ' ' + esc(x.status) : '') + (x.reference ? ' (ref ' + esc(x.reference) + ')' : '') + (x.message ? ': ' + esc(x.message) : '') + '</li>';
      }).join('') + '</ul>' : '';

      /* submissions */
      document.getElementById('ph-subs').innerHTML = s.submissions.length ? s.submissions.map(function (r) {
        var what = (r.kind === 'stock' ? 'Stock levels ' + esc(day(r.period_end)) : 'Consumption ' + esc(day(r.period_start)) + (r.period_end !== r.period_start ? ' to ' + esc(day(r.period_end)) : ''));
        return '<tr><td>' + esc(r.sent_at) + '</td><td>' + what + '</td><td>' + result(r.status) + ' &middot; ' + esc(r.accepted_lines) + '/' + esc(r.total_lines) + ' lines' + (+r.rejected_lines ? ', <span class="todo">' + esc(r.rejected_lines) + ' rejected</span>' : '') + (r.message ? ' &middot; ' + esc(r.message) : '') + '</td></tr>';
      }).join('') : '<tr><td colspan="3" class="text-muted">Nothing sent to RMS from this database yet.</td></tr>';

      /* fixes */
      clearJs();
      if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)) + '. Use &ldquo;Create missing tables&rdquo; above.');
      if (!g.exists) addFix('<strong>RMS configuration:</strong> pharmacy/stock/api/_rms_config.php is missing.');
      else if (!g.complete) addFix('<strong>RMS configuration:</strong> the login or the server address in pharmacy/stock/api/_rms_config.php is not complete. Nothing can be sent until it is.');
      if (s.facility && !s.facility.fosaid) addFix('<strong>Facility code (FOSAID) is not set</strong> in the address table: RMS refuses a submission without it.');
      if (c && c.unmapped_with_stock) addFix('<strong>' + c.unmapped_with_stock + ' medicine(s) with stock are not mapped to an RMS NPC code</strong>, so they are left out of both the stock levels and the consumption sent. Map them in Stock &rarr; RMS.', 'warn');
      if (c && !c.mapped) addFix('<strong>No medicine is mapped to an RMS NPC code yet:</strong> nothing can be sent. Sync the RMS catalogue and map the medicines in Stock &rarr; RMS.');
      if (a && !a.enabled) addFix('<strong>Automatic sending is switched off.</strong> Nothing goes to RMS by itself until you switch it on.', 'warn');
      if (a && a.days_pending > 1) addFix('<strong>' + a.days_pending + ' days of consumption are waiting to be sent.</strong> Use Sync now, and check the last run for the reason.', 'warn');
      if (a && a.last_run && +a.last_run.errors) addFix('<strong>The last run had ' + a.last_run.errors + ' error(s):</strong> ' + esc((a.last_run.actions || []).filter(function (x) { return x.result === 'error' || x.result === 'failed'; }).map(function (x) { return x.message || x.status; }).slice(0, 2).join('; ')), 'warn');
      if (a && !j.last_run && !j.cron_installed) addFix('<strong>The daily job (00:00) has not been seen running.</strong> Sending still happens when someone opens Stock or Dispensing, but not on a quiet day. ' + esc(INSTALL), 'warn');
      else if (a && j.last_run && j.last_run_hours >= 36) addFix('<strong>The daily job last ran ' + esc(ago(j.last_run_hours)) + '.</strong> Check that it still exists. ' + esc(INSTALL), 'warn');
      if (s.clock_skew_min > 5) addFix('<strong>The database clock and the PHP clock differ by ' + s.clock_skew_min + ' minutes</strong> (database ' + esc(s.db_now) + ', PHP ' + esc(s.php_now) + '). RMS submission numbers and the daily cut-off use both: set the same time zone on MySQL and in php.ini.', 'warn');
      if (s.php_tz !== 'Africa/Kigali') addFix('<strong>The server clock zone is ' + esc(s.php_tz) + ', not Africa/Kigali.</strong> &ldquo;Yesterday&rdquo; and the 00:00 job follow this zone. Set date.timezone = Africa/Kigali in php.ini.', 'warn');
    }

    /* ---------- decide ---------- */
    function decide(s) {
      actionEl.classList.add('d-none'); actionEl.innerHTML = '';
      setButtons(false);
      if (s.state === 'schema') {
        setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>' + s.tables.missing.length + ' pharmacy table(s) are missing in this database.</strong> Opening Stock or Dispensing creates them too; you can do it from here.');
        if (s.is_admin) {
          actionEl.innerHTML = '<button type="button" class="btn btn-warning mb-2" data-run="schema"><i class="fas fa-database"></i> Create missing tables</button> <span class="small text-muted">Safe to repeat: it only adds what is missing and fills an empty medicine list from the built-in starter list.</span>';
          actionEl.classList.remove('d-none');
        }
        return;
      }
      setButtons(s.is_admin && s.config.complete);
      var a = s.auto, g = s.config;
      if (!g.complete) setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The RMS connection is not set up.</strong> The tables are in place, but the login or server address is missing in _rms_config.php.');
      else if (!a.enabled) setBanner('warning', '<i class="fas fa-pause-circle"></i> <strong>Automatic sending to RMS is switched off.</strong> Consumption and stock levels are not sent until you switch it on.');
      else if (a.last_run && +a.last_run.errors) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Sending is on, but the last run had ' + a.last_run.errors + ' error(s).</strong> See Recent runs.');
      else if (a.days_pending > 1) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Sending is on, but ' + a.days_pending + ' days of consumption are still waiting.</strong>');
      else setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed, and sending to RMS is on.</strong> Tables are in <strong>' + esc(s.database) + '</strong>' + (a.cons_through ? '; consumption is sent through ' + esc(day(a.cons_through)) + '.' : '.'));
      if (!s.is_admin) setBanner('info', banner.innerHTML + ' (read-only: this session is not an admin)');
    }

    function load() {
      if (busy) return;
      getJSON('settings_api.php').then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        render(s); decide(s);
      }).catch(function (e) {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the pharmacy state:</strong> ' + esc(e.message));
      });
    }

    /* ---------- buttons ---------- */
    root.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-run]');
      if (!b || busy || b.disabled) return;
      var what = b.getAttribute('data-run');
      var jobs = {
        schema: ['Create the missing pharmacy tables now?', 'creating the missing tables', 'settings_api.php?action=schema', {}],
        toggle: [autoOn ? 'Switch automatic sending to RMS OFF? Nothing will be sent by itself until it is switched on again.' : 'Switch automatic sending to RMS ON? Consumption and stock levels will then be sent to RMS.',
                 autoOn ? 'switching automatic sending off' : 'switching automatic sending on', 'settings_api.php?action=toggle', { enabled: autoOn ? 0 : 1 }],
        sync: ['Run the RMS sync now? It sends the consumption that is waiting (and the stock levels if they changed) to RMS. This can take a minute or more.', 'running the sync', 'settings_api.php?action=run', {}],
        stock: ['Send the current stock levels to RMS now?', 'sending the stock levels', 'settings_api.php?action=send_stock', {}]
      }[what];
      if (!jobs || !confirm(jobs[0])) return;
      busy = true; setButtons(false); logEl.innerHTML = '';
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip; ' + esc(jobs[1]));
      log(jobs[1] + '…');
      postJSON(jobs[2], jobs[3]).then(function (d) {
        if (d.message) log('  ' + d.message, 'done');
        if (d.report) Object.keys(d.report).forEach(function (k) { log('  ' + k + ': ' + d.report[k], /^error/.test(d.report[k]) ? 'todo' : ''); });
        (d.actions || []).forEach(function (x) { log('  ' + x.kind + ' ' + (x.day || '') + ': ' + x.result + (x.message ? ' - ' + x.message : ''), x.result === 'sent' ? 'done' : (x.result === 'skipped' ? '' : 'todo')); });
        log('Done.', 'done');
      }).catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    });
    document.getElementById('ph-refresh').addEventListener('click', function () { logEl.classList.add('d-none'); load(); });

    load();
  })();
  </script>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
