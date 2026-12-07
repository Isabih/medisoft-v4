<?php
/**
 * settings/etransfer_deployment.php - E-transfer (RHIE) deployment.
 *
 * Moved into the Settings module (admin only) from hie/medisoft/settings.
 * The file checks, database summary and automatic migrations are unchanged;
 * only the shell (Settings sidebar + topbar) and the styling are new.
 * Every relative URL resolves against <base> = the Medisoft root.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['core'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['boot_action'])) {
    $bootRoot = dirname(__DIR__);
    $bootLocal = $bootRoot . '/rhie-local/config/boot-services.local.txt';
    $bootSystemd = $bootRoot . '/rhie-local/systemd';
    $bootName = isset($_POST['service_name']) ? trim((string) $_POST['service_name']) : '';
    $bootOk = (bool) preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $bootName);
    $bootError = '';
    if (!$bootOk) {
        $bootError = 'bad';
    } elseif ($_POST['boot_action'] === 'add') {
        if (!is_file($bootSystemd . '/' . $bootName . '.service')) {
            $bootError = 'missing';
        } else {
            $bootHave = false;
            foreach (['boot-services.txt', 'boot-services.local.txt'] as $bootFile) {
                $bootPath = $bootRoot . '/rhie-local/config/' . $bootFile;
                if (!is_file($bootPath)) {
                    continue;
                }
                foreach (file($bootPath, FILE_IGNORE_NEW_LINES) as $bootLine) {
                    $bootLine = preg_replace('/\s+/', '', preg_replace('/#.*$/', '', (string) $bootLine));
                    if ($bootLine === $bootName) {
                        $bootHave = true;
                    }
                }
            }
            if (!$bootHave && file_put_contents($bootLocal, $bootName . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
                $bootError = 'write';
            }
        }
    } elseif ($_POST['boot_action'] === 'remove' && is_file($bootLocal)) {
        $bootKeep = [];
        foreach (file($bootLocal, FILE_IGNORE_NEW_LINES) as $bootLine) {
            $bootTrim = preg_replace('/\s+/', '', preg_replace('/#.*$/', '', (string) $bootLine));
            if ($bootTrim !== $bootName) {
                $bootKeep[] = $bootLine;
            }
        }
        $bootBody = count($bootKeep) ? implode(PHP_EOL, $bootKeep) . PHP_EOL : '';
        if (file_put_contents($bootLocal, $bootBody, LOCK_EX) === false) {
            $bootError = 'write';
        }
    }
    $bootTo = 'settings/etransfer_deployment.php#boot';
    if ($bootError !== '') {
        $bootTo = 'settings/etransfer_deployment.php?boot_error=' . rawurlencode($bootError) . '#boot';
    }
    header('Location: ' . app_href($bootTo));
    exit;
}

$hz_settings_page  = 'etransfer';
$hz_settings_crumb = 'E-transfer Deployment';
/* =============================================================================
   E-transfer (RHIE transfer encounter) deployment - one-screen summary.
   Added 2026-09-25 on the model of ncd_deployment.php and dashboard.php (PF),
   from docs/RHIE_TRANSFER_WORKFLOW.md.

   What the page does:
     1. PHP below reads FILES only.
     2. The script asks transfert/deploy/summary.php (read-only) what is in the
        database: every column and table the five transfer migrations add,
        referrals, staff licences, FULL_E_TRANSFER upload counts.
     3. When a migration has not been applied, it applies them AUTOMATICALLY
        (transfert/deploy/migrate.php: backs up referral / referral_feedback /
        users first, then runs the five idempotent SQL files in order).
     4. It asks the existing Upload Manager API (read-only 'overview') for the
        HIE connection and the sync services.
   Nothing here uploads to HIE or starts a service: those stay in the Upload
   Manager and on the server's terminal.
   ============================================================================= */
$ROOT   = realpath(__DIR__ . '/..');
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$e      = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

/* XAMPP for Linux runs Apache as daemon and ships its own PHP. */
$WEB_USER = 'www-data';
if (!$IS_WIN && function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
    $pw = @posix_getpwuid(posix_geteuid());
    if (!empty($pw['name']) && $pw['name'] !== 'root') { $WEB_USER = $pw['name']; }
}
$PHP_CLI = (!$IS_WIN && is_executable('/opt/lampp/bin/php')) ? '/opt/lampp/bin/php' : 'php';
$DEPLOY  = $ROOT . '/rhie-local/deploy';
$SETUP_ALL_SH = 'sudo bash ' . $DEPLOY . '/setup-etransfer.sh';
$INSTALL = 'cd ' . $DEPLOY . ' && sudo RHIE_SERVICE_USER=' . $WEB_USER . ' RHIE_SERVICE_GROUP=' . $WEB_USER
         . ' RHIE_PHP_BINARY=' . $PHP_CLI . ' ./install-services.sh && sudo ./enable-services.sh';
$RESTART = 'sudo ' . $DEPLOY . '/restart-services.sh';
$BOOT    = $IS_WIN
    ? $DEPLOY . DIRECTORY_SEPARATOR . 'install-boot-task.bat'
    : 'sudo bash ' . $DEPLOY . '/enable-boot.sh';

$bootNames = [];
foreach (['boot-services.txt' => 'shared', 'boot-services.local.txt' => 'local'] as $bootFile => $bootKind) {
    $bootPath = $ROOT . '/rhie-local/config/' . $bootFile;
    if (!is_file($bootPath)) {
        continue;
    }
    foreach (file($bootPath, FILE_IGNORE_NEW_LINES) as $bootLine) {
        $bootLine = preg_replace('/\s+/', '', preg_replace('/#.*$/', '', (string) $bootLine));
        if ($bootLine === '' || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $bootLine)) {
            continue;
        }
        if (!isset($bootNames[$bootLine])) {
            $bootNames[$bootLine] = $bootKind;
        }
    }
}
$bootError = isset($_GET['boot_error']) ? (string) $_GET['boot_error'] : '';
$bootErrorText = [
    'bad' => 'Use a service name made of letters, numbers, dots, and dashes.',
    'missing' => 'That service file is not in rhie-local/systemd yet. Add name.service there first, then add the name here.',
    'write' => 'This page could not write rhie-local/config/boot-services.local.txt. Create that file on the server and make it writable by Apache.',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>E-transfer Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">E-transfer (RHIE) deployment</h1>
            <p class="hz-set-sub">Transfer tables, HIE upload service and staff licences for e-transfers, checked from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>
  <style>
    #et .way-card { border: 1px solid var(--hz-border, #e5e7eb); border-radius: 12px; padding: 1rem 1.1rem; height: 100%; background: #fff; }
    #et .way-card.primary { border-color: #2563eb; background: #f8fbff; }
    #et .way-card h5 { margin-bottom: .35rem; }
    #et .step-item { display: flex; gap: .75rem; padding: .75rem 0; border-bottom: 1px solid #f3f4f6; }
    #et .step-item:last-child { border-bottom: 0; }
    #et .step-badge { flex: 0 0 2rem; height: 2rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; background: #e5e7eb; color: #374151; }
    #et .step-badge.ok { background: #dcfce7; color: #166534; }
    #et .step-badge.todo { background: #fee2e2; color: #991b1b; }
    #et .step-badge.warn { background: #fef3c7; color: #92400e; }
    #et .step-body { flex: 1; min-width: 0; }
    #et .step-body .st-title { font-weight: 600; font-size: 15px; }
    #et .step-body .st-detail { font-size: 13px; color: #4b5563; margin-top: 2px; }
    #et code.cmd { display: inline-block; background: #f3f4f6; color: #111827; padding: 2px 6px; border-radius: 4px; user-select: all; word-break: break-all; }
  </style>

  <div id="et" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-ambulance text-danger"></i> E-transfer (RHIE transfers)</h4>
          <div class="mb-2">
            <button type="button" id="et-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="transfert/transfers_dashboard.php" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-exchange-alt"></i> Transfers dashboard</a>
            <a href="rhie-local/upload-manager.php" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-cloud-upload-alt"></i> HIE Upload Manager</a>
          </div>
        </div>
        <div id="et-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['checkup', 'DB checkup', 'fa-database'],
            ['schema', 'New columns', 'fa-columns'], ['tables', 'New tables', 'fa-table'],
            ['migr', 'Migrations', 'fa-list-ol'], ['transfers', 'Transfers', 'fa-ambulance'], ['hie', 'Sent to HIE', 'fa-cloud-upload-alt'],
            ['policy', 'Upload mode', 'fa-route'],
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

        <pre id="et-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-magic"></i> Two easy ways to set up</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-6 mb-3 mb-md-0">
            <div class="way-card primary">
              <h5><span class="badge badge-primary">Way 1</span> Setup all (safe)</h5>
              <p class="small mb-2">
                One click from this page. Applies database migrations (with backup),
                writes independent-transfer flags to the project <code>.env</code>,
                and creates log folders. <strong>No sudo.</strong>
              </p>
              <button type="button" id="et-setup-all" class="btn btn-primary btn-block">
                <i class="fas fa-play-circle"></i> Setup all (safe)
              </button>
              <p class="small text-muted mb-0 mt-2">After this, finish Way 2 if sync services are not installed yet.</p>
            </div>
          </div>
          <div class="col-md-6">
            <div class="way-card">
              <h5><span class="badge badge-dark">Way 2</span> One terminal command</h5>
              <?php if ($IS_WIN): ?>
                <p class="small mb-2">Windows: use Upload Manager to run batches (no systemd).</p>
                <a class="btn btn-outline-dark btn-block" href="rhie-local/upload-manager.php" target="_blank" rel="noopener">Open Upload Manager</a>
              <?php else: ?>
                <p class="small mb-2">
                  On the server, run once as root. Installs systemd units, starts
                  <code>rhie-sync</code>, sets transfer flags, and creates logs.
                </p>
                <div class="mb-2">
                  <code class="cmd"><?= $e($SETUP_ALL_SH) ?></code>
                  <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button>
                </div>
                <p class="small text-muted mb-0">Run Way 1 first so migrations have a database backup, then this command for services. The boot command below also starts XAMPP and the sync services when the computer turns on.</p>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow mb-3" id="boot">
      <div class="card-header bg-white">
        <h5 class="mb-0"><i class="fas fa-power-off"></i> Start again when the computer turns on</h5>
      </div>
      <div class="card-body">
        <p class="mb-2">
          Turning the computer off stops Apache, MySQL, and the sync services.
          Run this command once. After that they start by themselves at the next power-on.
        </p>
        <?php if ($bootError !== '' && isset($bootErrorText[$bootError])): ?>
          <div class="alert alert-warning"><?= $e($bootErrorText[$bootError]) ?></div>
        <?php endif; ?>
        <div class="mb-3">
          <code class="cmd"><?= $e($BOOT) ?></code>
          <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button>
        </div>
        <?php if ($IS_WIN): ?>
          <p class="small text-muted mb-0">Right-click that file and choose Run as administrator.</p>
        <?php else: ?>
          <p class="mb-2"><strong>Services on this list</strong></p>
          <ul class="mb-3 pl-3">
            <?php foreach ($bootNames as $bootName => $bootKind): ?>
              <li class="mb-1">
                <code><?= $e($bootName) ?></code>
                <?php if ($bootKind === 'local'): ?>
                  <span class="small text-muted">added on this server</span>
                  <form method="post" action="settings/etransfer_deployment.php#boot" class="d-inline">
                    <input type="hidden" name="boot_action" value="remove">
                    <input type="hidden" name="service_name" value="<?= $e($bootName) ?>">
                    <button type="submit" class="btn btn-sm btn-link p-0">Remove</button>
                  </form>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
          <form method="post" action="settings/etransfer_deployment.php#boot" class="form-inline">
            <label class="mr-2 mb-2" for="boot-service-name">Add a service</label>
            <input id="boot-service-name" name="service_name" class="form-control form-control-sm mr-2 mb-2" required maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9._-]{0,63}" placeholder="service name">
            <input type="hidden" name="boot_action" value="add">
            <button type="submit" class="btn btn-sm btn-outline-primary mb-2">Add</button>
          </form>
          <p class="small text-muted mb-0">
            The name must match a file <code>rhie-local/systemd/name.service</code>.
            Run the command above again after adding a name.
          </p>
        <?php endif; ?>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-list-ol"></i> Guided steps</h5>
        <span id="et-step-progress" class="small text-muted">—</span>
      </div>
      <div class="card-body" id="et-wizard">
        <p class="text-muted mb-0"><i class="fas fa-spinner fa-spin"></i> Loading steps&hellip;</p>
      </div>
    </div>

    <!-- ============ database checkup ============ -->
    <div class="card shadow mb-3" id="et-db-checkup-card">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-database"></i> Database checkup</h5>
        <span id="et-db-checkup-summary" class="small text-muted">—</span>
      </div>
      <div class="card-body p-0">
        <div class="px-3 pt-3 pb-1">
          <p class="small text-muted mb-2">
            Every table and column e-transfer needs. Missing transfer columns can be added with Setup all.
            Missing core Medisoft tables must be restored from a database backup.
          </p>
        </div>
        <div class="table-responsive">
          <table class="table table-sm checks mb-0" id="et-db-checkup">
            <thead>
              <tr>
                <th>Object</th>
                <th>Status</th>
                <th>Note</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="et-db-checkup-body">
              <tr><td colspan="4" class="text-muted">Checking&hellip;</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="et-fixes" class="mb-0 pl-3"></ul>
        <p id="et-nofix" class="text-success mb-0 d-none"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="et-checks"></tbody></table>
      </div>
    </div>

    <!-- ============ advanced ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>Advanced tools (for technicians)</summary>
          <p class="small text-muted mt-2 mb-2">Each opens in a new tab.</p>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="rhie-local/upload-manager.php">Upload Manager (preview / upload / resync)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="rhie-local/ops-dashboard.php">Ops dashboard</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="rhie-local/hie-lookup.php">HIE lookup</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="transfert/transfers_dashboard.php">Transfers dashboard (collect IDs)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="usercontrolx.php">User Control (staff licences)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="rhie-local/scripts/test_transfer_details_payload.php">Payload test (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="rhie-local/scripts/verify_transfer_independence.php">Independence check</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="transfert/deploy/summary.php">Summary (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="transfert/deploy/setup.php?action=status">Setup status JSON</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="transfert/deploy/migrate.php">Migrations - what would run</a>
          <?php if (!$IS_WIN): ?>
            <p class="small mb-1 mt-2">Sync services on this server (XAMPP for Linux: runs as <code><?= $e($WEB_USER) ?></code> with <code><?= $e($PHP_CLI) ?></code>):</p>
            <div class="mb-1"><code class="cmd"><?= $e($INSTALL) ?></code> <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button> &mdash; install + start</div>
            <div class="mb-1"><code class="cmd"><?= $e($RESTART) ?></code> <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button> &mdash; restart after a code update</div>
            <div class="mb-1"><code class="cmd"><?= $e('sudo bash ' . $DEPLOY . '/status-services.sh') ?></code> <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button> &mdash; status</div>
          <?php endif; ?>
          <p class="small text-muted mt-2 mb-0">Full guide: <code>docs/RHIE_TRANSFER_WORKFLOW.md</code> &middot; staff profiles: <code>docs/USER_RHIE_MANAGEMENT.md</code>.
            Rollback of the columns is deliberately not a button (see the guide).</p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var SUMMARY = 'transfert/deploy/summary.php';
    var MIGRATE = 'transfert/deploy/migrate.php';
    var SETUP = 'transfert/deploy/setup.php';
    var UPLOAD_API = 'rhie-local/api/upload_manager_api.php';
    var PAYLOAD_TEST = 'rhie-local/scripts/test_transfer_details_payload.php';
    var IS_WIN = <?= $IS_WIN ? 'true' : 'false' ?>;
    var CMD = { setupAll: <?= json_encode($SETUP_ALL_SH) ?>, install: <?= json_encode($INSTALL) ?>, restart: <?= json_encode($RESTART) ?>,
                boot: <?= json_encode($BOOT) ?>,
                medisoftEnv: <?= json_encode(
                    '(grep -q "^RHIE_TRANSFER_REQUIRE_VISIT=" ' . $ROOT . '/.env 2>/dev/null && sed -i.bak "s/^RHIE_TRANSFER_REQUIRE_VISIT=.*/RHIE_TRANSFER_REQUIRE_VISIT=0/" ' . $ROOT . '/.env) || echo "RHIE_TRANSFER_REQUIRE_VISIT=0" >> ' . $ROOT . '/.env; '
                    . '(grep -q "^RHIE_TRANSFER_INCLUDE_PARTOF=" ' . $ROOT . '/.env 2>/dev/null && sed -i.bak "s/^RHIE_TRANSFER_INCLUDE_PARTOF=.*/RHIE_TRANSFER_INCLUDE_PARTOF=1/" ' . $ROOT . '/.env) || echo "RHIE_TRANSFER_INCLUDE_PARTOF=1" >> ' . $ROOT . '/.env'
                ) ?>,
                env: <?= json_encode('sudo mkdir -p /etc/rhie && sudo cp ' . $ROOT . '/rhie-local/systemd/rhie.env.example /etc/rhie/rhie.env') ?>,
                locks: <?= json_encode('sudo mkdir -p ' . $ROOT . '/rhie-local/logs/locks && sudo chown -R ' . $WEB_USER . ':' . $WEB_USER . ' ' . $ROOT . '/rhie-local/logs'
                                      . ' && (grep -q "^RHIE_LOCK_DIR=" /etc/rhie/rhie.env || echo "RHIE_LOCK_DIR=' . $ROOT . '/rhie-local/logs/locks" | sudo tee -a /etc/rhie/rhie.env)'
                                      . ' && sudo rm -f /tmp/rhie_*.lock && sudo ' . $DEPLOY . '/restart-services.sh') ?> };
    var root = document.getElementById('et');
    var banner = document.getElementById('et-banner');
    var logEl = document.getElementById('et-log');
    var fixesEl = document.getElementById('et-fixes');
    var checksEl = document.getElementById('et-checks');
    var wizardEl = document.getElementById('et-wizard');
    var autoDone = false, busy = false;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function getJSON(url) {
      return fetch(url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
        if (r.status === 403) throw new Error('refused - open this page on the server itself, or sign in as admin / titulaire');
        return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0].split('/').pop()); } });
      });
    }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function cmd(c) { return '<div class="fix"><code class="cmd">' + esc(c) + '</code> <button type="button" class="btn btn-sm btn-link p-0 et-copy">copy</button></div>'; }
    function link(href, label) { return ' <a href="' + href + '" target="_blank" rel="noopener">' + label + '</a>'; }
    function fix(cls, html, extra) {
      var li = document.createElement('li'); li.className = 'mb-2';
      li.innerHTML = '<span class="' + cls + '">' + html + '</span>' + (extra || '');
      fixesEl.appendChild(li); document.getElementById('et-nofix').classList.add('d-none');
    }
    function fixCell(state, fix) {
      if (!fix || state === 'done' || state === 'wait' || state === 'info') return '';
      var html = '<button type="button" class="btn btn-sm btn-outline-primary et-fix" data-fix="' + esc(fix.action) + '"';
      if (fix.href) html += ' data-href="' + esc(fix.href) + '"';
      if (fix.cmd) html += ' data-cmd="' + esc(fix.cmd) + '"';
      if (fix.text) html += ' data-text="' + esc(fix.text) + '"';
      return html + '>Fix</button>';
    }
    function check(state, label, detail, fix) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary', wait: 'fa-spinner fa-spin text-secondary' }[state];
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td class="et-detail">' + detail + '</td><td class="et-fix-cell">' + fixCell(state, fix) + '</td>';
      checksEl.appendChild(tr); return tr;
    }
    function list(a) { return a.slice(0, 6).join(', ') + (a.length > 6 ? ' +' + (a.length - 6) + ' more' : ''); }
    function n(v) { return Number(v || 0).toLocaleString(); }

    function renderDbCheckup(s) {
      var body = document.getElementById('et-db-checkup-body');
      var sumEl = document.getElementById('et-db-checkup-summary');
      var cup = s.db_checkup || null;
      if (!body) return;
      if (!cup) {
        body.innerHTML = '<tr><td colspan="3" class="text-danger">Database checkup was not returned by summary.php</td></tr>';
        if (sumEl) sumEl.textContent = 'unavailable';
        return;
      }
      var rows = [];
      (cup.tables.items || []).forEach(function (t) {
        rows.push({
          label: 'table ' + t.table,
          ok: !!t.present,
          note: t.present ? esc(t.why || '') : (t.fixable ? 'missing — Setup all / migrate can create it' : 'missing — restore Medisoft base tables'),
          fixable: !!t.fixable && !t.present,
        });
      });
      var presentCols = cup.columns.present || 0;
      var expectedCols = cup.columns.expected || 0;
      var colItems = cup.columns.items || [];
      var missingColItems = colItems.filter(function (c) { return !c.present; });
      if (missingColItems.length === 0) {
        rows.push({
          label: 'required columns',
          ok: true,
          note: presentCols + ' / ' + expectedCols + ' present',
          fixable: false,
        });
      } else {
        missingColItems.forEach(function (c) {
          rows.push({
            label: c.key,
            ok: false,
            note: c.fixable ? 'column missing — Setup all can add it' : 'column missing — restore from a Medisoft backup',
            fixable: !!c.fixable,
          });
        });
      }
      body.innerHTML = rows.map(function (r) {
        var ic = r.ok ? 'fa-check-circle text-success' : 'fa-times-circle text-danger';
        var st = r.ok ? 'present' : 'missing';
        var fix = (!r.ok && r.fixable) ? fixCell('todo', { action: 'migrate' }) : '';
        return '<tr><td><i class="fas ' + ic + '"></i> ' + esc(r.label) + '</td><td>' + st + '</td><td class="et-detail">' + r.note + '</td><td class="et-fix-cell">' + fix + '</td></tr>';
      }).join('');
      if (sumEl) {
        sumEl.textContent = cup.ok
          ? (cup.tables.present + ' tables · ' + cup.columns.present + ' columns')
          : ((cup.tables.missing.length || 0) + ' table(s), ' + (cup.columns.missing.length || 0) + ' column(s) missing');
        sumEl.className = 'small ' + (cup.ok ? 'text-success' : 'text-danger');
      }
      tile('checkup', cup.ok ? 'ok' : 'bad',
        cup.tables.present + '/' + cup.tables.expected,
        cup.ok ? 'all columns OK' : ((cup.columns.missing.length || 0) + ' col missing'));
    }

    function renderWizard(setupStatus, summary) {
      var steps = (setupStatus && setupStatus.steps) || [];
      if (!steps.length) {
        wizardEl.innerHTML = '<p class="text-muted mb-0">Could not load setup steps.</p>';
        return;
      }
      if (summary) {
        steps.forEach(function (st) {
          if (st.id === 'migrations') {
            st.done = summary.state === 'ready';
            st.detail = st.done ? 'All transfer migrations applied' : 'Click Setup all (safe) to apply with backup';
          }
        });
      }
      var doneN = 0, total = steps.length, html = '';
      steps.forEach(function (st, i) {
        var badge = 'todo', icon = String(i + 1);
        if (st.done === true) { badge = 'ok'; icon = '<i class="fas fa-check"></i>'; doneN++; }
        else if (st.done === null && st.id === 'verify') { badge = 'warn'; }
        else if (st.done === null) { badge = ''; }
        var actionHtml = '';
        if (st.done === false && st.auto) {
          actionHtml = '<button type="button" class="btn btn-sm btn-outline-primary mt-1 et-run-safe">Fix with Setup all</button>';
        }
        if (st.done === false && st.needs_sudo && !IS_WIN) {
          actionHtml = cmd(CMD.setupAll);
        }
        if (st.id === 'hie_config' && st.done === false) {
          actionHtml = '<span class="small">Edit <code>config/hie.php</code> on the server.</span>';
        }
        if (st.id === 'verify') {
          actionHtml = link('rhie-local/upload-manager.php', 'Upload Manager') + ' · ' + link('transfert/transfers_dashboard.php', 'Transfers');
        }
        html += '<div class="step-item" data-step="' + esc(st.id) + '">'
          + '<div class="step-badge ' + badge + '">' + icon + '</div>'
          + '<div class="step-body"><div class="st-title">' + esc(st.title) + '</div>'
          + '<div class="st-detail">' + esc(st.detail || '') + '</div>' + actionHtml + '</div></div>';
      });
      wizardEl.innerHTML = html;
      document.getElementById('et-step-progress').textContent = doneN + ' / ' + total + ' complete';
    }

    function loadSetupStatus(summary) {
      return getJSON(SETUP + '?action=status').then(function (st) {
        renderWizard(st, summary);
        return st;
      }).catch(function (e) {
        wizardEl.innerHTML = '<p class="text-danger mb-0">Setup status failed: ' + esc(e.message) + '</p>';
      });
    }

    /* ---------- database summary ---------- */
    function render(s) {
      fixesEl.innerHTML = ''; checksEl.innerHTML = '';
      document.getElementById('et-nofix').classList.remove('d-none');

      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      renderDbCheckup(s);
      var c = s.columns, t = s.tables, done = s.migrations.filter(function (m) { return m.done; }).length;
      tile('schema', c.missing.length ? 'mid' : 'ok', c.present + ' / ' + c.expected, c.missing.length ? c.missing.length + ' missing' : 'all added');
      tile('tables', t.missing.length ? 'mid' : 'ok', t.present + ' / ' + t.expected, t.missing.length ? esc(t.missing.join(', ')) : 'all created');
      tile('migr', done < s.migrations.length ? 'mid' : 'ok', done + ' / ' + s.migrations.length, done < s.migrations.length ? (s.migrations.length - done) + ' to apply' : 'applied');

      var d = s.data || {};
      if (d.referrals != null) tile('transfers', d.no_transfer_id ? 'mid' : 'ok', n(d.referrals), (d.no_transfer_id ? n(d.no_transfer_id) + ' without transfer ID' : 'all have a transfer ID') + (d.feedback ? ' &middot; ' + n(d.feedback) + ' feedback' : ''));
      else tile('transfers', 'bad', '&ndash;', 'no referral table');
      var h = d.hie || { uploaded: 0, pending: 0, error: 0 };
      tile('hie', h.error ? 'bad' : (h.pending || h.needs_resync ? 'mid' : 'ok'), n(h.uploaded), n(h.pending) + ' pending &middot; ' + n(h.error) + ' error' + (h.needs_resync ? ' &middot; ' + n(h.needs_resync) + ' resync' : ''));

      var tp = s.transfer_policy || {};
      if (tp.independent) tile('policy', 'ok', 'Independent', 'patient → transfer' + (tp.include_partof ? ' · partOf on' : ' · no partOf'));
      else if (tp.mode) tile('policy', 'mid', 'Visit-first', 'patient → visit → transfer');
      else tile('policy', 'wait', '&hellip;', 'checking');

      /* checks + fixes from the database */
      var cup = s.db_checkup || null;
      if (cup) {
        var cupFixable = (cup.tables.items || []).some(function (t) { return !t.present && t.fixable; })
          || (cup.columns.items || []).some(function (c) { return !c.present && c.fixable; });
        check(cup.ok ? 'done' : 'todo', 'Database checkup',
          cup.tables.present + '/' + cup.tables.expected + ' tables · ' + cup.columns.present + '/' + cup.columns.expected + ' columns'
          + (cup.ok ? '' : ' · missing: ' + esc(list([].concat(cup.tables.missing || [], cup.columns.missing || [])))),
          cup.ok ? null : (cupFixable ? { action: 'migrate' } : { action: 'note', text: 'A required Medisoft table or column is missing. Restore it from a database backup, then Refresh.' }));
        if (!cup.ok) {
          if ((cup.tables.missing || []).length) {
            fix('todo', '<strong>Required tables missing:</strong> ' + esc(list(cup.tables.missing)) + '. Setup all can create transfer feedback / sync-log tables; restore the others from a Medisoft backup.');
          }
          if ((cup.columns.missing || []).length) {
            var colFix = cupFixable ? ' Click Setup all (safe) to apply the transfer migrations.' : ' Restore from a Medisoft backup.';
            fix('todo', '<strong>Required columns missing:</strong> ' + esc(list(cup.columns.missing)) + '.', colFix);
          }
        }
      }
      s.migrations.forEach(function (m) {
        check(m.done ? 'done' : 'todo', m.file.replace(/\.sql$/, ''), m.done ? 'applied' : 'missing: ' + esc(list(m.missing)), m.done ? null : { action: 'migrate' });
      });
      if (s.missing_base.length) fix('todo', '<strong>Medisoft tables missing:</strong> ' + esc(s.missing_base.join(', ')) + ' - the transfer migrations alter these; restore them first.');
      if (s.files.missing.length) { check('todo', 'Code files', s.files.missing.length + ' of ' + s.files.expected + ' missing', { action: 'note', text: 'Code files are missing: ' + list(s.files.missing) + '. Copy them onto this server, then Refresh.' }); fix('todo', '<strong>Code files missing:</strong> ' + esc(list(s.files.missing)) + ' - git pull or copy them (guide, step 3).'); }
      else check('done', 'Code files', 'all ' + s.files.expected + ' files of the guide are in place');
      check(s.tile.hie_uploads ? 'done' : 'warn', 'HIE UPLOADS button', s.tile.hie_uploads ? 'Applications &rarr; HIE UPLOADS opens the Upload Manager' : 'not on Applications (applications1x.php)', s.tile.hie_uploads ? null : { action: 'open', href: 'rhie-local/upload-manager.php' });

      if (d.clinicians_no_licence) {
        check('warn', 'Staff RHIE profile', n(d.clinicians_no_licence) + ' of ' + n(d.clinicians) + ' doctors / nurses / midwives have no licence number', { action: 'open', href: 'usercontrolx.php' });
        fix('warn', '<strong>Staff licences:</strong> ' + n(d.clinicians_no_licence) + ' clinician(s) have no licence number - the transfer\'s doctor-details will be empty.', link('usercontrolx.php', 'Open User Control'));
      } else if (d.clinicians != null) check('done', 'Staff RHIE profile', 'every clinician has a licence number');
      if (d.no_transfer_id) fix('warn', '<strong>Transfer IDs:</strong> ' + n(d.no_transfer_id) + ' referral(s) have no transfer ID.', link('transfert/transfers_dashboard.php', 'Transfers dashboard &rarr; Collect all missing IDs'));
      if (h.error) fix('todo', '<strong>HIE uploads:</strong> ' + n(h.error) + ' transfer(s) failed to upload.', link('rhie-local/upload-manager.php', 'Open the Upload Manager (Preview, then Upload)'));
      if (h.needs_resync) fix('warn', '<strong>HIE uploads:</strong> ' + n(h.needs_resync) + ' transfer(s) changed since they were sent and need a resync.', link('rhie-local/upload-manager.php', 'Upload Manager &rarr; Upload pending now'));

      if (tp.mode) {
        check(tp.independent ? 'done' : 'warn', 'Transfer upload mode', esc(tp.mode), tp.independent ? null : { action: 'env' });
        check(tp.include_partof ? 'done' : 'warn', 'MoH payload partOf', tp.include_partof ? 'included' : 'omitted', tp.include_partof ? null : { action: 'env' });
        check(tp.project_env ? 'done' : 'warn', 'Project .env', tp.project_env ? (tp.env_has_require_visit ? 'RHIE_TRANSFER_* set' : 'present · using config defaults') : 'missing', (tp.project_env && tp.env_has_require_visit) ? null : { action: 'env' });
        if (!tp.independent) fix('todo', '<strong>Still visit-first.</strong> Click Setup all (safe), or set:', cmd(CMD.medisoftEnv));
        else if (!tp.env_has_require_visit && tp.project_env) fix('warn', '<strong>Pin independent mode in .env</strong> so it survives restarts:', cmd(CMD.medisoftEnv));
      }

      var cfg = s.config || {};
      check(cfg.hie_credentials ? 'done' : 'todo', 'HIE credentials', cfg.hie_credentials ? 'config/hie.php has URL, username, and password' : 'config/hie.php is missing a URL, username, or password', cfg.hie_credentials ? null : { action: 'note', text: 'Set the HIE URL, username, and password in config/hie.php, then Refresh. This page does not write the password.' });
      check(cfg.env_require_visit_off ? 'done' : 'todo', 'RHIE_TRANSFER_REQUIRE_VISIT', cfg.env_require_visit_off ? '0 — independent transfer' : 'not set to 0', cfg.env_require_visit_off ? null : { action: 'env' });
      check(cfg.env_partof_on ? 'done' : 'todo', 'RHIE_TRANSFER_INCLUDE_PARTOF', cfg.env_partof_on ? 'on' : 'not set to 1', cfg.env_partof_on ? null : { action: 'env' });
      check(cfg.full_transfer_independent && cfg.full_transfer_partof ? 'done' : 'warn', 'full_transfer.php', (cfg.full_transfer_independent ? 'visit not required' : 'visit still required') + ' · partOf ' + (cfg.full_transfer_partof ? 'on' : 'off'), (cfg.full_transfer_independent && cfg.full_transfer_partof) ? null : { action: 'policy' });
      check(cfg.receiving_services_file ? 'done' : 'todo', 'Receiving service list', cfg.receiving_services_file ? 'transfert/config/receiving_services.php' : 'list file missing', cfg.receiving_services_file ? null : { action: 'note', text: 'transfert/config/receiving_services.php is missing. Copy that file onto this server, then Refresh.' });
      check(cfg.receiving_service_column ? 'done' : 'todo', 'referral.receiving_service', cfg.receiving_service_column ? 'column is in the database' : 'column missing — Setup all applies the migration', cfg.receiving_service_column ? null : { action: 'migrate' });
      check(cfg.hearts360_form ? 'done' : 'todo', 'Hearts360 referral form', cfg.hearts360_form ? 'care setting and receiving service are on the form' : 'the Hearts360 form is missing care setting or receiving service', cfg.hearts360_form ? null : { action: 'note', text: 'hearts360/index.html is missing the care setting or receiving service. Copy the updated form onto this server, then Refresh.' });
      check(cfg.referral_form ? 'done' : 'todo', 'Transfer referral form', cfg.referral_form ? 'receiving service select is on the form' : 'transfert/referral.php is missing the receiving service select', cfg.referral_form ? null : { action: 'note', text: 'transfert/referral.php is missing the receiving service select. Copy the updated form onto this server, then Refresh.' });
      if (!cfg.hie_credentials) fix('todo', '<strong>HIE credentials are not set</strong> in <code>config/hie.php</code>.');
      if (!cfg.env_require_visit_off || !cfg.env_partof_on) fix('todo', '<strong>Transfer flags are not set in .env.</strong> Click Setup all (safe).', cmd(CMD.medisoftEnv));
      if (!cfg.receiving_service_column) fix('todo', '<strong>The receiving service column is missing.</strong> Click Setup all (safe) so the migration runs.');
      if (!cfg.receiving_services_file || !cfg.hearts360_form || !cfg.referral_form) fix('todo', '<strong>A transfer form or the receiving-service list is missing</strong> from this copy of the system.');

      if (!IS_WIN && s.server) {
        var units = s.server.units || {}, missing = Object.keys(units).filter(function (u) { return !units[u]; });
        check(missing.length ? 'todo' : 'done', 'Sync services installed', missing.length ? 'not installed: ' + esc(missing.join(', ')) : 'rhie-sync, rhie-health, rhie-monitor, rhie-dashboard', missing.length ? { action: 'copy', cmd: CMD.install } : null);
        check(s.server.env ? 'done' : 'todo', '/etc/rhie/rhie.env', s.server.env ? 'present' : 'missing', s.server.env ? null : { action: 'copy', cmd: CMD.env });
        check(s.server.logs_dir ? (s.server.logs_writable ? 'done' : 'warn') : 'todo', 'rhie-local/logs folder',
              s.server.logs_dir ? (s.server.logs_writable ? 'present and writable' : 'present but the web server cannot write to it') : 'missing - the services cannot start without it',
              (s.server.logs_dir && s.server.logs_writable) ? null : { action: 'logs' });
        var bootOk = !!s.server.boot_enabled && (!s.server.lampp_present || !!s.server.lampp_boot);
        check(bootOk ? 'done' : 'todo', 'Starts after power on', bootOk
          ? 'XAMPP and the sync services start when the computer turns on'
          : 'Not yet — run the boot command on this page', bootOk ? null : { action: 'copy', cmd: CMD.boot });
        if (!bootOk) fix('todo', '<strong>Services do not start when the computer turns on.</strong>', cmd(CMD.boot));
        if (missing.length) fix('todo', '<strong>Sync services are not installed</strong> - transfers are never sent to HIE by themselves. Run once on the server:', cmd(CMD.install));
        else if (!s.server.logs_dir) fix('todo', '<strong>The sync services cannot start:</strong> the rhie-local/logs folder is missing (a fresh git clone does not carry it). Re-run the installer - it creates the folder and points the services at XAMPP\'s PHP and user:', cmd(CMD.install));
        else if (!s.server.env) fix('todo', '<strong>/etc/rhie/rhie.env is missing</strong> - create it, then edit it:', cmd(CMD.env));
      }
      return s;
    }

    /* ---------- HIE + services (existing Upload Manager API, read-only) ---------- */
    function loadLive(s) {
      var rowHie = check('wait', 'HIE connection', 'checking&hellip;');
      var rowSvc = check('wait', 'Sync service', 'checking&hellip;');
      var rowPay = check('wait', 'Transfer payload test', 'running&hellip;');
      function set(tr, state, detail, fix) {
        var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger' }[state];
        tr.cells[0].querySelector('i').className = 'fas ' + ic;
        tr.cells[1].innerHTML = detail;
        tr.cells[2].innerHTML = fixCell(state, fix);
      }
      getJSON(UPLOAD_API + '?action=overview').then(function (o) {
        var d = o.data || {}, hie = d.hie || {};
        if (hie.reachable && hie.authenticated) set(rowHie, hie.connection_status === 'slow' ? 'warn' : 'done', 'reachable and signed in' + (hie.connection_status === 'slow' ? ' - slow (' + Math.round((hie.latency_ms || 0) / 1000) + ' s)' : '') + ' &middot; ' + esc(hie.endpoint || ''), hie.connection_status === 'slow' ? { action: 'note', text: 'HIE answered, but slowly. Check the link to HIE. There is nothing on this page to change.' } : null);
        else { set(rowHie, 'todo', 'not reachable' + (hie.curl_error ? ': ' + esc(hie.curl_error) : '') + (hie.http_status ? ' (HTTP ' + hie.http_status + ')' : ''), { action: 'note', text: 'HIE is not reachable from this server. Check the internet link and the URL, username, and password in config/hie.php.' }); fix('todo', '<strong>HIE is not reachable</strong> from this server - check the internet link and the HIE credentials (config/hie.php).'); }
        var sync = (d.services || []).filter(function (x) { return x.service === 'rhie-sync'; })[0] || {};
        var running = sync.process_alive || sync.state === 'running';
        if (d.hie_paused) { set(rowSvc, 'warn', 'uploads are PAUSED' + (d.pause_reason ? ': ' + esc(d.pause_reason) : ''), { action: 'resume' }); fix('warn', '<strong>HIE uploads are paused.</strong>', link('rhie-local/upload-manager.php', 'Resume them in the Upload Manager')); }
        else if (running) {
          var ss = (s.server && s.server.sync) || {};
          if (ss.failed_steps && ss.failed_steps.length) {
            set(rowSvc, 'todo', 'rhie-sync is running but ' + ss.failed_steps.length + ' step(s) of its last cycle failed' + (ss.last_error ? ': ' + esc(String(ss.last_error).split('\n')[0]) : ''), ss.lock_problem && !IS_WIN ? { action: 'copy', cmd: CMD.locks } : { action: 'open', href: 'rhie-local/ops-dashboard.php' });
            if (ss.lock_problem && !IS_WIN) fix('todo', '<strong>The sync service cannot open its lock files</strong> - nothing is sent to HIE. Give it its own lock folder, then restart it:', cmd(CMD.locks));
            else fix('todo', '<strong>The sync service runs but its steps fail.</strong>' + (ss.last_error ? ' Last error: ' + esc(String(ss.last_error).split('\n')[0]) : ''), link('rhie-local/ops-dashboard.php', 'Ops dashboard'));
          } else set(rowSvc, 'done', 'rhie-sync is running' + (sync.last_execution ? ' &middot; last run ' + esc(sync.last_execution) : ''));
        }
        else {
          var installed = s.server && s.server.units && s.server.units['rhie-sync'];
          set(rowSvc, 'todo', 'rhie-sync is stopped - nothing is sent to HIE automatically', (!IS_WIN && installed) ? { action: 'sync' } : (IS_WIN ? { action: 'open', href: 'rhie-local/upload-manager.php' } : { action: 'copy', cmd: CMD.install }));
          if (!IS_WIN && installed) fix('todo', '<strong>The sync service is stopped.</strong> Start it on the server:', cmd(CMD.restart));
          else if (IS_WIN) fix('todo', '<strong>The sync service is stopped.</strong>', link('rhie-local/upload-manager.php', 'Start it from the Upload Manager'));
        }
      }).catch(function (e) { set(rowHie, 'warn', 'could not ask the Upload Manager: ' + esc(e.message), { action: 'note', text: 'The Upload Manager did not answer: ' + e.message }); set(rowSvc, 'warn', 'unknown', { action: 'sync' }); });

      getJSON(PAYLOAD_TEST).then(function (p) {
        var bad = Object.keys(p.checks || {}).filter(function (k) { return !p.checks[k]; });
        if (p.ok) set(rowPay, 'done', 'transfer-details built correctly (' + Object.keys(p.checks).length + ' checks, incl. counter-referral and valueCoding)');
        else { set(rowPay, 'todo', 'failing: ' + esc(bad.join(', ')), { action: 'note', text: 'The transfer payload test failed (' + bad.join(', ') + '). Redeploy rhie-local/lib/RhieTransferCodeMaps.php and the payload builder, then Refresh.' }); fix('todo', '<strong>Transfer payload test fails</strong> (' + esc(bad.join(', ')) + ') - redeploy rhie-local/lib/RhieTransferCodeMaps.php and the payload builder.'); }
      }).catch(function (e) { set(rowPay, 'warn', 'could not run: ' + esc(e.message), { action: 'note', text: 'The payload test could not run: ' + e.message }); });
    }

    /* ---------- decide ---------- */
    function decide(s) {
      if (s.state === 'ready') {
        var tp = s.transfer_policy || {};
        var modeNote = tp.independent
          ? ' Mode: <strong>independent</strong> (patient → transfer).'
          : ' Mode: <strong>visit-first</strong> — click <em>Setup all (safe)</em>.';
        setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Database ready for E-transfer.</strong> All transfer migrations are applied in <strong>' + esc(s.database) + '</strong>.' + modeNote);
        loadLive(s);
        loadSetupStatus(s);
        return;
      }
      if (s.state === 'blocked') {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Medisoft tables are missing</strong> (' + esc(s.missing_base.join(', ')) + '). Nothing was changed.');
        loadSetupStatus(s);
        return;
      }
      /* migrate - automatic, once per page load */
      if (autoDone) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The migrations did not finish.</strong> See the log below.'); loadLive(s); loadSetupStatus(s); return; }
      autoDone = true; busy = true;
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> ' + (s.migrations.length - s.migrations.filter(function (m) { return m.done; }).length) + ' transfer migration(s) not applied - backing up, then applying them&hellip;');
      logEl.innerHTML = ''; log('backing up referral, referral_feedback, users and applying the migrations…');
      getJSON(MIGRATE + '?run=yes').then(function (r) {
        if (r.backup) log('  backup: ' + r.backup.file + ' (' + r.backup.tables + ' tables, ' + r.backup.rows + ' rows)', 'done');
        (r.files || []).forEach(function (f) { log('  ' + f.file + ' - ' + (f.ok ? f.statements + ' statements OK' : 'FAILED: ' + f.error), f.ok ? 'done' : 'todo'); });
        if (!r.ok) throw new Error(r.error || 'stopped - see the red line above');
        log('Done.', 'done');
      }).catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; load(); });
    }

    function runSetupAll() {
      if (busy) return;
      busy = true;
      var btn = document.getElementById('et-setup-all');
      if (btn) btn.disabled = true;
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> <strong>Setup all (safe)</strong> running&hellip;');
      logEl.classList.remove('d-none'); logEl.innerHTML = '';
      log('1/2 Migrations…');
      getJSON(MIGRATE + '?run=yes').then(function (r) {
        if (r.backup) log('  backup: ' + (r.backup.file || 'ok'), 'done');
        (r.files || []).forEach(function (f) { log('  ' + f.file + ' - ' + (f.ok ? 'OK' : 'FAIL'), f.ok ? 'done' : 'todo'); });
        if (!r.ok) throw new Error(r.error || 'migrate failed');
        log('2/2 .env flags + log folders…');
        return getJSON(SETUP + '?action=run_safe&confirm=yes');
      }).then(function (r) {
        if (!r.ok) throw new Error(r.error || 'setup failed');
        if (r.results && r.results.env) log('  .env: ' + ((r.results.env.changed || []).join(', ') || 'unchanged'), 'done');
        if (r.results && r.results.logs) log('  logs: ' + (r.results.logs.created && r.results.logs.created.length ? 'created' : 'already present'), 'done');
        log('Policy: ' + (r.policy || ''), 'done');
        log('Done. If sync services are missing, run Way 2 (terminal).', 'done');
        setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Safe setup finished.</strong> ' + esc(r.next || 'Refresh and complete Way 2 if needed.'));
      }).catch(function (e) {
        log('FAILED: ' + e.message, 'todo');
        setBanner('danger', '<i class="fas fa-times-circle"></i> Setup failed: ' + esc(e.message));
      }).then(function () {
        busy = false; if (btn) btn.disabled = false; autoDone = false; load();
      });
    }

    function load() {
      if (busy) return;
      getJSON(SUMMARY).then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        decide(render(s));
      }).catch(function (e) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message)); });
    }

    function copyText(txt) {
      return (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject())
        .catch(function () { window.prompt('Copy this command:', txt); });
    }
    function runFix(btn) {
      var action = btn.getAttribute('data-fix');
      var cmdText = btn.getAttribute('data-cmd') || '';
      var href = btn.getAttribute('data-href') || '';
      var note = btn.getAttribute('data-text') || '';
      if (action === 'open' && href) { window.open(href, '_blank', 'noopener'); return; }
      if (action === 'note') { setBanner('warning', '<i class="fas fa-tools"></i> ' + esc(note)); return; }
      if (action === 'copy') {
        logEl.classList.remove('d-none');
        log('Run this on the server, then click Refresh:\n' + cmdText);
        copyText(cmdText).then(function () { btn.textContent = 'Copied'; });
        setBanner('warning', '<i class="fas fa-terminal"></i> The command is copied. Run it on the server, then click Refresh.');
        return;
      }
      if (busy) return;
      busy = true;
      btn.disabled = true;
      btn.textContent = 'Fixing…';
      var finish = function () { busy = false; autoDone = false; load(); };
      var fail = function (e) {
        busy = false;
        btn.disabled = false;
        btn.textContent = 'Fix';
        log('Fix failed: ' + e.message, 'todo');
        setBanner('danger', '<i class="fas fa-times-circle"></i> Fix failed: ' + esc(e.message));
      };
      if (action === 'migrate') {
        logEl.classList.remove('d-none');
        log('Applying transfer migrations…');
        getJSON(MIGRATE + '?run=yes').then(function (r) {
          if (!r.ok) throw new Error(r.error || 'migration failed');
          log('Migrations applied.', 'done');
        }).then(finish).catch(fail);
        return;
      }
      if (action === 'env' || action === 'policy' || action === 'logs') {
        var setupAction = action === 'env' ? 'apply_env' : (action === 'policy' ? 'apply_policy' : 'ensure_logs');
        logEl.classList.remove('d-none');
        log('Applying ' + setupAction + '…');
        getJSON(SETUP + '?action=' + setupAction + '&confirm=yes').then(function (r) {
          if (!r.ok) throw new Error(r.error || 'setup failed');
          log(setupAction + ' done.', 'done');
        }).then(finish).catch(fail);
        return;
      }
      if (action === 'sync' || action === 'resume') {
        logEl.classList.remove('d-none');
        log(action === 'resume' ? 'Resuming HIE uploads…' : 'Starting the sync service…');
        fetch(UPLOAD_API + '?action=service', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ service_action: action === 'resume' ? 'resume' : 'start_sync' })
        }).then(function (r) { return r.json(); }).then(function (r) {
          if (!r.ok) throw new Error(r.error || 'the service did not start');
          log((r.data && r.data.message) || 'Service action finished.', 'done');
        }).then(finish).catch(fail);
      }
    }
    root.addEventListener('click', function (ev) {
      var fixBtn = ev.target.closest('.et-fix');
      if (fixBtn) { runFix(fixBtn); return; }
      var c = ev.target.closest('.et-copy');
      if (c) {
        var txt = c.previousElementSibling.textContent;
        copyText(txt).then(function () { c.textContent = 'copied'; });
        return;
      }
      if (ev.target.closest('.et-run-safe')) runSetupAll();
    });
    document.getElementById('et-setup-all').addEventListener('click', runSetupAll);
    document.getElementById('et-refresh').addEventListener('click', function () { autoDone = false; logEl.classList.add('d-none'); load(); });
    load();
  })();
  </script>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
