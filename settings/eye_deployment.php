<?php
/**
 * settings/eye_deployment.php - Eye-care deployment.
 *
 * Same pattern and shell as settings/hiv_deployment.php and settings/ncd_deployment.php (Settings sidebar +
 * topbar, admin only, every relative URL resolves against <base> = the Medisoft root).
 * Eye-care is a profile of the shared care modal (opd/opd-adult.php?service=3) plus three eye_ tables, so this
 * page checks the module files and the places that wire them in, reads the database state from
 * app/api/eye/summary.php (read-only) and installs / updates the tables through app/api/eye/migrate.php.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['eye'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'eye';
$hz_settings_crumb = 'Eye-care Deployment';
/* =============================================================================
   Eye-care deployment - one-screen summary.

   What the page does:
     1. PHP below reads FILES only (module files, the places that wire the module in, the EYE-CARE tile).
     2. The script asks app/api/eye/summary.php (read-only) what is in the database:
        eye_visit / eye_complaint / eye_assessment, the migration ledger, record counts.
     3. Automatic, once per page load:
          - no eye_ tables at all   -> creates them (migrate.php?action=up, backup first)
          - a migration is pending  -> applies it
        A database that has eye_ tables but no ledger is never "fixed" by itself: the page asks a
        person to Adopt. A table that is gone while the ledger says installed is reported, never
        re-created by itself (it would hide a restore that went wrong).
     4. When the tables are in place it runs the module selftest (app/api/eye/selftest.php).
   NOT ON THIS PAGE, ON PURPOSE: migrate.php?action=down (drops the eye_ tables; recovery only,
   see PLANS/03-eye-care/implementation-status.md).
   ============================================================================= */
$ROOT   = realpath(__DIR__ . '/..');
$EYE_API = 'app/api/eye/';
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

function eye_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
function eye_src(string $root, string $rel): string
{
    $p = $root . '/' . $rel;
    return is_file($p) ? (string) file_get_contents($p) : '';
}
$CHECKS = [];

/* ---------- module files ---------- */
$need = [
    'opd/sections/eye.php', 'care/js/eye-modal.js', 'care/css/eye.css', 'care/config/eye-catalogue.json',
    'care/api/eye_worklist_extra.php', 'care/api/eye_register.php',
    'app/api/eye/_api.php', 'app/api/eye/visit.php', 'app/api/eye/complaints.php', 'app/api/eye/assessment.php',
    'app/api/eye/migrate.php', 'app/api/eye/selftest.php', 'app/api/eye/summary.php',
    'app/controllers/eye/EyeController.php',
    'app/models/eye/EyeAccess.php', 'app/models/eye/EyeAssessmentModel.php', 'app/models/eye/EyeComplaintModel.php',
    'app/models/eye/EyeRules.php', 'app/models/eye/EyeSelftestModel.php', 'app/models/eye/EyeVisitModel.php',
    'db/migrations/eye/001_eye_core.php',
];
$missing = $ROOT ? array_values(array_filter($need, fn($f) => !is_file($ROOT . '/' . $f))) : $need;
$CHECKS[] = $missing
    ? eye_row('todo', 'Module files', 'Missing: ' . implode(', ', array_slice($missing, 0, 6)) . (count($missing) > 6 ? ' +' . (count($missing) - 6) . ' more' : ''), 'Copy the missing file(s) from a working Medisoft copy (git pull).')
    : eye_row('done', 'Module files', 'All ' . count($need) . ' in place');

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '8.0.0', '>=')
    ? eye_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : eye_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The module needs PHP 8 or newer.');

/* ---------- the places that wire the module in ---------- */
$wire = [
    ['opd/opd-adult.php',                       ['sections/eye.php', 'eye-modal.js'],      'the consultation page (service 3 gets the Eye-care steps)'],
    ['care/js/care-profiles.js',                ['PROFILES.eye'],                          'the care-modal profile'],
    ['care/api/hz_clinical.php',                ['hz_is_eye_service'],                     'the Eye-care service definition'],
    ['care/config/worklist-profiles.php',       ['eye_worklist_extra'],                    'the worklist chips'],
    ['care/reports.php',                        ["'eye'"],                                 'the Eye register tab'],
    ['care/js/reports.js',                      ['eye_register.php'],                      'the Eye register report'],
    ['app/models/care/ModuleMigrationModel.php', ["'eye'"],                                'the migration runner (module eye)'],
];
$unwired = [];
foreach ($wire as [$f, $needles, $what]) {
    $src = eye_src($ROOT, $f);
    $ok = $src !== '' && count(array_filter($needles, fn($n) => strpos($src, $n) !== false)) > 0;
    if (!$ok) $unwired[] = $f . ' (' . $what . ')';
}
$CHECKS[] = $unwired
    ? eye_row('todo', 'Wiring', 'Not wired in: ' . implode('; ', $unwired), 'Update these files from a working Medisoft copy (git pull).')
    : eye_row('done', 'Wiring', 'Consultation page, care-modal profile, worklist chips, Eye register and migration runner are all wired in');

/* ---------- EYE-CARE tile on Clinical Services ---------- */
$appSrc = eye_src($ROOT, 'applications1x.php');
if ($appSrc === '') {
    $CHECKS[] = eye_row('warn', 'EYE-CARE button', 'applications1x.php not found');
} elseif (preg_match("/hzl_service_card\\(\\s*'EYE-CARE'\\s*,\\s*'care\\/worklist\\.php\\?service=3'/", $appSrc)) {
    $CHECKS[] = eye_row('done', 'EYE-CARE button', 'Clinical Services &rarr; EYE-CARE opens the Eye-care worklist');
} elseif (strpos($appSrc, "'EYE-CARE'") !== false) {
    $CHECKS[] = eye_row('warn', 'EYE-CARE button', 'The EYE-CARE tile exists but does not open care/worklist.php?service=3', "In applications1x.php use: hzl_service_card('EYE-CARE', 'care/worklist.php?service=3', 'clinic');");
} else {
    $CHECKS[] = eye_row('todo', 'EYE-CARE button', 'Clinical Services has no EYE-CARE button yet', "In applications1x.php add: hzl_service_card('EYE-CARE', 'care/worklist.php?service=3', 'clinic');");
}

/* ---------- old stand-alone module (retired 24 Oct 2026) ---------- */
if ($ROOT && is_dir($ROOT . '/eye')) {
    $CHECKS[] = eye_row('warn', 'Old eye/ folder', 'The stand-alone eye/ module of 22 Oct 2026 is still in the Medisoft folder. Eye-care now runs inside the care modal.', 'Move the eye folder out of Medisoft (the retired copy is kept in _retired/).');
}

/* ---------- backup folder (ModuleMigrationModel backs the eye_ tables up into db/ before a migration) ---------- */
$CHECKS[] = ($ROOT && is_dir($ROOT . '/db') && is_writable($ROOT . '/db'))
    ? eye_row('done', 'Backup folder', 'db/ is writable: the eye_ tables are backed up there before a migration')
    : eye_row('warn', 'Backup folder', 'db/ is missing or not writable by the web server', 'Make the db folder writable by the web server so a backup can be written before a migration.');

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));

/* Advanced tools - for technicians */
$EYE_CHECKS = [
    ['migrate.php?module=eye', 'Migration status'],
    ['selftest.php', 'Selftest (text)'],
    ['summary.php', 'Database summary (JSON)'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Eye-care Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Eye-care deployment</h1>
            <p class="hz-set-sub">Database, files and migrations for the Eye-care module (service 3), checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

  <div id="eye" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-eye text-primary"></i> Eye-care module</h4>
          <div class="mb-2">
            <button type="button" id="eye-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="care/worklist.php?service=3" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open Eye-care worklist</a>
          </div>
        </div>
        <div id="eye-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'Tables', 'fa-table'], ['migr', 'Migrations', 'fa-list-ol'],
            ['visits', 'Eye-care visits', 'fa-user'], ['cat', 'Question banks', 'fa-clipboard-list'],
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

        <div id="eye-action" class="d-none"></div>
        <pre id="eye-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ selftest ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Selftest</h5>
        <button type="button" id="eye-selftest-run" class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-play"></i> Run selftest</button>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="eye-selftest">
          <tr><td colspan="2" class="text-muted">Runs once the tables are in place. Read-only: it checks the schema, the question banks and every stored eye-care record.</td></tr>
        </tbody></table>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="eye-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="eye-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="eye-checks">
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
        <table class="table table-sm checks mb-0"><tbody id="eye-access">
          <tr><td>Record eye-care data</td><td id="eye-roles-write">&hellip;</td></tr>
          <tr><td>Run migrations</td><td id="eye-roles-migrate">&hellip;</td></tr>
          <tr><td>Read eye-care data</td><td>Any signed-in user</td></tr>
        </tbody></table>
      </div>
    </div>

    <!-- ============ advanced ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>Advanced tools (for technicians)</summary>
          <p class="small text-muted mt-2 mb-2">Each opens in a new tab and answers only to this machine or an admin session. Read-only:</p>
          <?php foreach ($EYE_CHECKS as [$u, $l]): ?>
            <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= $EYE_API . $u ?>"><?= $l ?></a>
          <?php endforeach; ?>
          <p class="small text-muted mt-2 mb-0">
            Guide: <code>PLANS/03-eye-care/implementation-status.md</code>. Tests: <code>tests/eye/README.md</code>.
          </p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var API = '<?= $EYE_API ?>';
    var root = document.getElementById('eye');
    var banner = document.getElementById('eye-banner');
    var actionEl = document.getElementById('eye-action');
    var logEl = document.getElementById('eye-log');
    var fixesEl = document.getElementById('eye-fixes');
    var checksEl = document.getElementById('eye-checks');
    var stEl = document.getElementById('eye-selftest');
    var stBtn = document.getElementById('eye-selftest-run');
    var autoDone = {}, busy = false, ready = false;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function getJSON(url) {
      return Promise.race([
        fetch(API + url + (url.indexOf('?') < 0 ? '?' : '&') + 't=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
          return r.text().then(function (t) {
            var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
            if (r.status === 401) throw new Error('your session has expired: sign in again');
            if (r.status === 403) throw new Error('refused - sign in as admin / titulaire, or open this page on the server itself');
            if (!d) throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]);
            return d;
          });
        }),
        new Promise(function (_, reject) { setTimeout(function () { reject(new Error('timeout after 30 seconds')); }, 30000); })
      ]);
    }
    function postJSON(url) {
      return fetch(API + url, { method: 'POST', cache: 'no-store', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' }).then(function (r) {
        return r.text().then(function (t) {
          var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
          if (r.status === 403) throw new Error('refused - sign in as admin / titulaire');
          if (!d) throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0]);
          if (d.ok === false) throw new Error(d.error || d.message || ('HTTP ' + r.status));
          return d;
        });
      });
    }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; logEl.scrollTop = logEl.scrollHeight; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls) {
      var li = document.createElement('li'); li.className = 'mb-2 eye-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>';
      fixesEl.appendChild(li);
      document.getElementById('eye-nofix').classList.add('d-none');
    }
    function clearJs() {
      root.querySelectorAll('.eye-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('eye-nofix').classList.remove('d-none');
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }

    /* ---------- show ---------- */
    function render(s) {
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, m = s.migrations;
      tile('tables', t.missing.length ? (t.present ? 'mid' : 'bad') : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      tile('migr', m.pending.length ? 'mid' : 'ok', m.applied + ' / ' + m.total, m.pending.length ? m.pending.length + ' waiting' : 'up to date');
      if (s.counts) tile('visits', 'ok', String(s.counts.visits), s.counts.patients + ' patient(s)' + (s.counts.last_visit ? ' &middot; last ' + esc(s.counts.last_visit) : ''));
      else tile('visits', 'wait', '&ndash;', 'after install');
      var c = s.catalogue || {};
      if (c.error) tile('cat', 'bad', 'error', esc(c.error));
      else tile('cat', c.signed_off ? 'ok' : 'mid', c.symptoms + ' + ' + c.items, c.signed_off ? 'clinically signed off' : 'not yet signed off');

      document.getElementById('eye-roles-write').textContent = (s.access.write_roles || []).join(', ');
      document.getElementById('eye-roles-migrate').textContent = (s.access.migrate_roles || []).join(', ') + ' (or this machine)';

      clearJs();
      if (t.missing.length) addFix('<strong>Tables missing:</strong> ' + esc(list(t.missing)));
      if (m.edited.length) addFix('<strong>Migration file edited after it was applied:</strong> ' + esc(list(m.edited)) + '. Do not edit an applied migration; add a new one.', 'warn');
      if (!s.service.ok) addFix('<strong>Service 3 is named &quot;' + esc(s.service.name || 'missing') + '&quot;</strong> in the services table; the module expects the host value OPHTALMOLOGY (the screens say Eye-care).', 'warn');
      if (c.error) addFix('<strong>Question banks:</strong> ' + esc(c.error));
      else if (!c.signed_off) addFix('<strong>Question banks not signed off:</strong> the eye nurse / Festus must confirm the wording, then set clinical_signoff.confirmed to true in care/config/eye-catalogue.json.', 'warn');
    }

    /* ---------- decide ---------- */
    function decide(s) {
      actionEl.classList.add('d-none'); actionEl.innerHTML = '';
      ready = false; stBtn.disabled = true;
      switch (s.state) {
        case 'ready':
          ready = true; stBtn.disabled = false;
          setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Installed and up to date.</strong> The Eye-care tables are in <strong>' + esc(s.database) + '</strong>.');
          if (!autoDone.selftest) { autoDone.selftest = true; selftest(); }
          return;
        case 'install':
          return auto('install', 'No Eye-care tables in this database yet - creating them (first install)&hellip;', [['creating the eye_ tables', 'migrate.php?module=eye&action=up&confirm=yes']]);
        case 'update':
          return auto('update', 'A newer version of the Eye-care database is waiting - updating&hellip;', [['applying ' + s.migrations.pending.join(', '), 'migrate.php?module=eye&action=up&confirm=yes']]);
        case 'adopt':
          setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>This database has Eye-care tables but no migration record.</strong> Adopt them once, so updates can run.');
          actionEl.innerHTML = '<button type="button" class="btn btn-warning mb-2" data-run="adopt"><i class="fas fa-check"></i> Adopt existing tables</button>';
          actionEl.classList.remove('d-none'); return;
        case 'broken':
          setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The migration record says Eye-care is installed, but a table is missing.</strong> Nothing was changed. Restore the table from a backup (db/ folder) or ask a technician; see What to fix.');
          return;
      }
    }

    function auto(key, text, steps) {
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
          log(st[0] + '…');
          return postJSON(st[1]).then(function (d) {
            (d.log || []).forEach(function (l) { log('  ' + l, /WARNING|FAIL/i.test(l) ? 'todo' : 'done'); });
            if (d.adopted) log('  adopted: ' + (d.adopted.join(', ') || 'nothing to adopt'), 'done');
          });
        });
      });
      return chain.then(function () { log('Done.', 'done'); })
        .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    }

    function load() {
      if (busy) return;
      getJSON('summary.php').then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        render(s); decide(s);
      }).catch(function (e) {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message));
      });
    }

    /* ---------- selftest ---------- */
    function selftest() {
      stBtn.disabled = true;
      stEl.innerHTML = '<tr><td colspan="2"><i class="fas fa-spinner fa-spin"></i> Running&hellip;</td></tr>';
      getJSON('selftest.php?format=json').then(function (r) {
        var ic = { PASS: 'fa-check-circle text-success', WARN: 'fa-exclamation-triangle text-warning', FAIL: 'fa-times-circle text-danger' };
        stEl.innerHTML = (r.lines || []).map(function (l) {
          return '<tr><td><i class="fas ' + (ic[l[0]] || 'fa-info-circle text-secondary') + '"></i> ' + esc(l[0]) + '</td><td>' + esc(l[1]) + '</td></tr>';
        }).join('') + '<tr><td colspan="2" class="text-muted">' + esc(r.database || '') + ' &middot; ' + ['PASS', 'WARN', 'FAIL'].map(function (k) { return ((r.summary || {})[k] || 0) + ' ' + k; }).join(' &middot; ') + '</td></tr>';
        var f = (r.summary || {}).FAIL || 0;
        if (f && ready) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Installed, but the selftest reports ' + f + ' failure(s).</strong> See the Selftest table.');
      }).catch(function (e) {
        stEl.innerHTML = '<tr><td colspan="2" class="todo">Selftest could not run: ' + esc(e.message) + '</td></tr>';
      }).then(function () { stBtn.disabled = !ready; });
    }

    /* ---------- buttons ---------- */
    root.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-run]');
      if (!b || busy) return;
      var what = b.getAttribute('data-run');
      var jobs = {
        adopt: ['Record the Eye-care tables this database already has, so updates can run?', [['adopting existing tables', 'migrate.php?module=eye&action=adopt&confirm=yes']]]
      }[what];
      if (!jobs || !confirm(jobs[0])) return;
      actionEl.classList.add('d-none');
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip;');
      runSteps(jobs[1]);
    });
    document.getElementById('eye-refresh').addEventListener('click', function () { autoDone = {}; logEl.classList.add('d-none'); load(); });
    stBtn.addEventListener('click', selftest);

    load();
  })();
  </script>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
