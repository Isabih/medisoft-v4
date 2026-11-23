<?php
/**
 * settings/internal_transfer_deployment.php - Internal Transfer: table setup and health (6 Nov 2026).
 *
 * "Internal Orientation / Internal transfer" moves a patient from one service to another inside the facility
 * (the Internal transfer tab of the consultation pages; the receiving queue is service 20, INTER-TRANSFER).
 * It is NOT the RHIE e-transfer (referral) module, which has its own page (settings/etransfer_deployment.php).
 *
 * Same shell as settings/eye_deployment.php and settings/pharmacy_deployment.php: Settings sidebar + topbar,
 * admin only, every relative URL resolves against <base> = the Medisoft root.
 *   1. PHP below reads FILES only (module files, the places that wire the feature in, the INTER-TRANSFER tile).
 *   2. The script asks APIs/opd/internal_transfer_setup.php (read-only) what is in the database.
 *   3. Opening the page changes nothing. Two admin buttons, each with a confirmation:
 *        Create the table   -> internal_transfers (CREATE TABLE IF NOT EXISTS; never touches an existing table)
 *        Add service 20     -> the INTER-TRANSFER row (only when id 20 is free and the name is not used)
 *      Both are also done on their own by db/auto_migrate.php (db/migrations/2026_11_02_* and 2026_11_06_*).
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['core'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'internal-transfer';
$hz_settings_crumb = 'Internal Transfer';

$ROOT = realpath(__DIR__ . '/..');
$API  = 'APIs/opd/internal_transfer_setup.php';
$e    = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

function xf_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
function xf_src(string $root, string $rel): string
{
    $p = $root . '/' . $rel;
    return is_file($p) ? (string) file_get_contents($p) : '';
}
$CHECKS = [];

/* ---------- module files ---------- */
$need = [
    'APIs/opd/internal_transfer.php', 'APIs/opd/internal_transfer_lib.php', 'APIs/opd/internal_transfer_setup.php',
    'care/sections/orientation-modal.php', 'care/js/host-orientation.js', 'care/sections/transfer-banner.php',
    'hearts360/api/save-internal-transfer.php',
    'db/migrations/2026_11_02_internal_transfers.sql', 'db/migrations/2026_11_06_service_inter_transfer.sql',
];
$missing = $ROOT ? array_values(array_filter($need, fn($f) => !is_file($ROOT . '/' . $f))) : $need;
$CHECKS[] = $missing
    ? xf_row('todo', 'Module files', 'Missing: ' . implode(', ', array_slice($missing, 0, 6)) . (count($missing) > 6 ? ' +' . (count($missing) - 6) . ' more' : ''), 'Copy the missing file(s) from a working Medisoft copy (git pull).')
    : xf_row('done', 'Module files', 'All ' . count($need) . ' in place (dialog, API, banner, NCD endpoint, migrations)');

/* ---------- the places that wire the feature in ---------- */
$wire = [
    ['app/views/manage_consult.php',   ['nav-internal-tab'],                       'the Internal transfer tab'],
    ['care/js/care-modal.js',          ['nav-internal-tab'],                       'the tab inside the care popup'],
    ['care/api/hz_clinical.php',       ['HZ_INTER_TRANSFER_SERVICE'],              'service 20 as an adult-page queue'],
    ['app/views/complete_token.php',   ['$service == 20'],                         'the Complete redirect for service 20'],
    ['opd/opd-adult.php',              ['orientation-modal.php'],                  'the dialog on the OPD page'],
    ['ncds/ncds.php',                  ['orientation-modal.php'],                  'the dialog on the NCD page'],
    ['consultation/consultation.php',  ['internalOrientationModal'],               'the dialog on the consultation page'],
    ['pcmi/pcmi.php',                  ['internalOrientationModal'],               'the dialog on the PCIME page'],
    ['cpn/cpn-hearts.php',             ['internalOrientationModal'],               'the dialog on the CPN (hearts) page'],
];
$unwired = [];
foreach ($wire as [$f, $needles, $what]) {
    $src = xf_src($ROOT, $f);
    $ok = $src !== '' && count(array_filter($needles, fn($n) => strpos($src, $n) !== false)) === count($needles);
    if (!$ok) $unwired[] = $f . ' (' . $what . ')';
}
$CHECKS[] = $unwired
    ? xf_row('todo', 'Wiring', 'Not wired in: ' . implode('; ', $unwired), 'Update these files from a working Medisoft copy (git pull).')
    : xf_row('done', 'Wiring', 'The tab, the care popup, service 20 routing and the dialog on every consultation page are in place');

/* ---------- INTER-TRANSFER tile on Clinical Services ---------- */
$appSrc = xf_src($ROOT, 'applications1x.php');
if ($appSrc === '') {
    $CHECKS[] = xf_row('warn', 'INTER-TRANSFER button', 'applications1x.php not found');
} elseif (preg_match("/^\\s*hzl_service_card\\(\\s*'INTER-TRANSFER'\\s*,\\s*'care\\/worklist\\.php\\?service=20'/m", $appSrc)) {
    $CHECKS[] = xf_row('done', 'INTER-TRANSFER button', 'Clinical Services &rarr; INTER-TRANSFER opens the worklist of service 20');
} else {
    $CHECKS[] = xf_row('todo', 'INTER-TRANSFER button', 'Clinical Services has no INTER-TRANSFER button that opens service 20', "In applications1x.php add: hzl_service_card('INTER-TRANSFER', 'care/worklist.php?service=20', 'other');");
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '7.4.0', '>=')
    ? xf_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : xf_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The transfer code needs PHP 7.4 or newer.');

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Internal Transfer &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Internal Transfer</h1>
            <p class="hz-set-sub">Table setup and health of the patient transfer inside the facility: the log table, the receiving service 20 (INTER-TRANSFER) and the places that use them.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

  <div id="xf" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-random text-primary"></i> Internal transfer</h4>
          <div class="mb-2">
            <button type="button" id="xf-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="care/worklist.php?service=20" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open INTER-TRANSFER worklist</a>
          </div>
        </div>
        <div id="xf-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['table', 'Log table', 'fa-table'], ['svc', 'Service 20', 'fa-hashtag'],
            ['mig', 'Migrations', 'fa-list-ol'], ['rows', 'Transfers logged', 'fa-random'], ['wait', 'Waiting in service 20', 'fa-user-clock'],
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

        <div id="xf-action" class="d-none"></div>
        <p class="small text-muted mb-0">Opening this page changes nothing. Both buttons ask for confirmation. The table and service 20 are also created by themselves on the first request after an update (database migrations).</p>
      </div>
    </div>

    <!-- ============ latest transfers ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-history"></i> Latest transfers</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0">
          <thead><tr><th>Date</th><th>Patient code</th><th>From</th><th>To</th></tr></thead>
          <tbody id="xf-latest"><tr><td colspan="4" class="text-muted">&hellip;</td></tr></tbody>
        </table>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="xf-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="xf-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="xf-checks">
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
          <tr><td>Transfer a patient</td><td id="xf-roles-no">&hellip;</td></tr>
          <tr><td>Cannot be chosen as destination</td><td id="xf-excluded">&hellip;</td></tr>
          <tr><td>This page and its buttons</td><td>Admin only</td></tr>
        </tbody></table>
      </div>
    </div>

    <!-- ============ how it works ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>How an internal transfer works</summary>
          <p class="small text-muted mt-2 mb-1">The <strong>Internal transfer</strong> tab (next to Referral in the care steps) opens a dialog: service to send the patient to, and a reason. On Submit the patient is put in the destination's queue for that visit date (same visit code), the sender's queue row is closed, and the transfer is logged in <code>internal_transfers</code>. Orders are not copied or moved: they stay on the patient and the date.</p>
          <p class="small text-muted mb-0">Service 20 (INTER-TRANSFER) is one of the destinations. Its worklist is opened from Clinical Services &rarr; INTER-TRANSFER. This is not the RHIE e-transfer (referral) module (Settings &rarr; E-transfer Deployment).</p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var API = '<?= $API ?>';
    var root = document.getElementById('xf');
    var banner = document.getElementById('xf-banner');
    var actionEl = document.getElementById('xf-action');
    var fixesEl = document.getElementById('xf-fixes');
    var busy = false;

    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function call(method, body) {
      var opt = { method: method, cache: 'no-store', credentials: 'same-origin', headers: {} };
      if (method === 'POST') { opt.headers['Content-Type'] = 'application/json'; opt.headers['X-Requested-With'] = 'medisoft-settings'; opt.body = JSON.stringify(body || {}); }
      return Promise.race([
        fetch(API + (method === 'GET' ? '?t=' + Date.now() : ''), opt).then(function (r) {
          return r.text().then(function (t) {
            var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
            if (r.status === 401) throw new Error('your session has expired: sign in again');
            if (r.status === 403) throw new Error('refused - sign in as admin');
            if (!d) throw new Error('HTTP ' + r.status);
            if (d.ok === false) throw new Error(d.error || ('HTTP ' + r.status));
            return d;
          });
        }),
        new Promise(function (_, reject) { setTimeout(function () { reject(new Error('timeout after 30 seconds')); }, 30000); })
      ]);
    }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls) {
      var li = document.createElement('li'); li.className = 'mb-2 xf-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>';
      fixesEl.appendChild(li);
      document.getElementById('xf-nofix').classList.add('d-none');
    }
    function clearJs() {
      root.querySelectorAll('.xf-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('xf-nofix').classList.remove('d-none');
    }

    function render(s) {
      var t = s.table, v = s.service, m = s.migrations, q = s.queue;
      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));

      var tableOk = t.exists && !t.missing_columns.length;
      tile('table', tableOk ? 'ok' : 'bad', t.exists ? (tableOk ? 'ready' : 'columns missing') : 'missing', t.exists ? 'internal_transfers' : 'not created yet');

      var vCls = v.state === 'ok' ? 'ok' : (v.state === 'missing' ? 'bad' : 'mid');
      var vTxt = { ok: 'INTER-TRANSFER', missing: 'missing', id_taken: 'id in use', other_id: 'other id', error: 'error' }[v.state] || v.state;
      tile('svc', vCls, '<span style="font-size:16px">' + esc(vTxt) + '</span>', v.state === 'ok' ? 'id 20' : (v.state === 'id_taken' ? 'id 20 = ' + esc(v.name) : (v.state === 'other_id' ? 'name is on id ' + esc(v.by_name) : 'id 20 not in services')));

      if (!m.ledger) tile('mig', 'mid', '&ndash;', 'no migration record yet');
      else {
        var names = Object.keys(m.files), bad = names.filter(function (n) { return !/^applied/.test(m.files[n]); });
        tile('mig', names.length === 2 && !bad.length ? 'ok' : 'mid', names.length + ' / 2', bad.length ? esc(bad[0] + ': ' + m.files[bad[0]]) : (names.length === 2 ? 'both applied' : 'waiting for the next request'));
      }
      if (tableOk) tile('rows', 'ok', String(t.rows), t.rows ? (t.today + ' today &middot; ' + t.last7 + ' in 7 days') : 'none yet');
      else tile('rows', 'wait', '&ndash;', 'after the table exists');
      if (q.error) tile('wait', 'mid', '&ndash;', esc(q.error));
      else tile('wait', 'ok', String(q.waiting), q.today + ' sent here today &middot; ' + q.all_time + ' in all');

      var body = document.getElementById('xf-latest');
      body.innerHTML = (s.latest && s.latest.length)
        ? s.latest.map(function (r) { return '<tr><td>' + esc(r.date) + '</td><td>' + esc(r.patient) + '</td><td>' + esc(r.from) + '</td><td>' + esc(r.to) + '</td></tr>'; }).join('')
        : '<tr><td colspan="4" class="text-muted">' + (tableOk ? 'No transfer has been made yet.' : 'The log table does not exist yet.') + '</td></tr>';

      document.getElementById('xf-roles-no').textContent = 'Every signed-in clinical role. Not allowed: ' + (s.access.blocked_roles || []).join(', ');
      document.getElementById('xf-excluded').textContent = 'Service ids ' + (s.access.excluded_services || []).join(', ');

      clearJs();
      if (!t.exists) addFix('<strong>Log table missing:</strong> the internal_transfers table does not exist. Without it a transfer cannot be logged (the API would create it on the first transfer).');
      else if (t.missing_columns.length) addFix('<strong>Log table incomplete:</strong> missing column(s) ' + esc(t.missing_columns.join(', ')) + '. The button below does not change an existing table; add the column(s) by hand or restore the table.');
      if (t.orphans) addFix('<strong>' + t.orphans + ' logged transfer(s) point to a service that no longer exists.</strong> Nothing is broken by it; the Latest transfers list shows them as "(unknown service)".', 'warn');
      if (v.state === 'missing') addFix('<strong>Service 20 is missing:</strong> patients cannot be sent to INTER-TRANSFER and its worklist is empty.');
      if (v.state === 'id_taken') addFix('<strong>Service id 20 is already used by &quot;' + esc(v.name) + '&quot;.</strong> The code routes Inter-transfer by id 20, so nothing was written. This centre needs a decision (which service keeps id 20).');
      if (v.state === 'other_id') addFix('<strong>INTER-TRANSFER exists as id ' + esc(v.by_name) + ', not 20.</strong> The tile and the routing use id 20, so nothing was written. This centre needs a decision.', 'warn');
      if (v.state === 'error') addFix('<strong>The services table could not be read.</strong>');
      if (m.ledger) {
        Object.keys(m.files).forEach(function (n) { if (!/^applied/.test(m.files[n])) addFix('<strong>Migration ' + esc(n) + ':</strong> ' + esc(m.files[n]) + '. See db/migrations/migrate.log.', 'warn'); });
      }
    }

    function decide(s) {
      var t = s.table, v = s.service, acts = [];
      if (!t.exists) acts.push('<button type="button" class="btn btn-primary mb-2 mr-2" data-run="create_table"><i class="fas fa-table"></i> Create the log table</button>');
      if (v.state === 'missing') acts.push('<button type="button" class="btn btn-primary mb-2 mr-2" data-run="add_service"><i class="fas fa-plus"></i> Add service 20 (INTER-TRANSFER)</button>');
      actionEl.innerHTML = acts.join('');
      actionEl.classList.toggle('d-none', !acts.length);

      var tableOk = t.exists && !t.missing_columns.length;
      if (tableOk && v.state === 'ok') setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Set up.</strong> The log table and service 20 (INTER-TRANSFER) are in <strong>' + esc(s.database) + '</strong>.');
      else if (acts.length) setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>Not fully set up.</strong> Use the button(s) below, or wait for the next update to create them by itself.');
      else setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Needs attention.</strong> See What to fix.');
    }

    function load() {
      if (busy) return Promise.resolve();
      return call('GET').then(function (s) { render(s); decide(s); }).catch(function (e) {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message));
      });
    }

    root.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-run]');
      if (!b || busy) return;
      var what = b.getAttribute('data-run');
      var ask = {
        create_table: 'Create the internal_transfers table? An existing table is never changed.',
        add_service: 'Add service 20 (INTER-TRANSFER) to the services list? Nothing is written if id 20 or the name is already used.'
      }[what];
      if (!ask || !confirm(ask)) return;
      busy = true; setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Working&hellip;');
      call('POST', { action: what }).then(function (d) {
        busy = false; render(d.summary); decide(d.summary);
        banner.insertAdjacentHTML('beforeend', '<div class="small mt-1">' + esc(d.message) + '</div>');
      }).catch(function (e) {
        busy = false;
        load().then(function () { banner.insertAdjacentHTML('beforeend', '<div class="small mt-1 todo">Not done: ' + esc(e.message) + '</div>'); });
      });
    });
    document.getElementById('xf-refresh').addEventListener('click', load);

    load();
  })();
  </script>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
