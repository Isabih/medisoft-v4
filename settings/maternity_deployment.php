<?php
/**
 * settings/maternity_deployment.php - Maternity Follow-up: health of the module (12 Nov 2026).
 *
 * Maternity Follow-up (care/maternity-followup.php, tabs "Expected deliveries" #expected and "Postnatal checks" #pnc)
 * lists the women whose delivery is expected and the postnatal checks that are due. It is READ ONLY: it reads the
 * ANC register and the ward's tables (maternity, newborn_details, maternity_cpon, postpartum, postnatal, referral)
 * through care/api/maternity_register.php and writes nothing.
 * 23 Nov 2026: this page also checks EVERY table and column the maternity module needs (the ward forms write them)
 * and, when even one is missing, runs the automatic migration on the spot (app/models/maternity/SchemaHealModel.php).
 *
 * Same shell as settings/internal_transfer_deployment.php and settings/eye_deployment.php: Settings sidebar + topbar,
 * admin only, every relative URL resolves against <base> = the Medisoft root. Opening the page changes the database
 * only when something is missing (create table / add column / pending migration, after a backup); otherwise nothing. The only request it makes is the read-only register API, as the signed-in admin.
 *   1. PHP below reads FILES only (module files, wiring, the Maternity tile, the PDF libraries) and the table list.
 *   2. The script asks care/api/maternity_register.php what it finds (women, expected deliveries, postnatal due).
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_settings_page  = 'maternity';
$hz_settings_crumb = 'Maternity Deployment';

$ROOT = realpath(__DIR__ . '/..');
$API  = 'care/api/maternity_register.php';
$e    = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

function mt_row(string $state, string $label, string $detail, string $fix = ''): array
{
    return ['state' => $state, 'label' => $label, 'detail' => $detail, 'fix' => $fix];
}
function mt_src(string $root, string $rel): string
{
    $p = $root . '/' . $rel;
    return is_file($p) ? (string) file_get_contents($p) : '';
}
$CHECKS = [];

/* ---------- module files ---------- */
$need = [
    'care/maternity-followup.php', 'care/maternity-dashboard.php', 'care/maternity-reports.php', 'care/maternity-register.php',
    'care/sections/maternity-page.php', 'care/sections/matdash-body.php', 'care/sections/worklist-tabs.php',
    'care/api/maternity_register.php', 'care/api/lib/anc_register.php', 'care/api/lib/bootstrap.php',
    'care/js/mat-api.js', 'care/js/mat-logic.js', 'care/js/mat-dash.js', 'care/css/mat-dash.css',
];
$missing = $ROOT ? array_values(array_filter($need, fn($f) => !is_file($ROOT . '/' . $f))) : $need;
$CHECKS[] = $missing
    ? mt_row('todo', 'Module files', 'Missing: ' . $e(implode(', ', array_slice($missing, 0, 6))) . (count($missing) > 6 ? ' +' . (count($missing) - 6) . ' more' : ''), 'Copy the missing file(s) from a working Medisoft copy (git pull).')
    : mt_row('done', 'Module files', 'All ' . count($need) . ' in place (pages, shared shell, register API, scripts, style)');

/* ---------- PDF libraries (the register / HMIS report downloads) ---------- */
$pdfNeed = ['care/vendor/jspdf.umd.min.js', 'care/vendor/jspdf.plugin.autotable.min.js'];
$pdfMissing = $ROOT ? array_values(array_filter($pdfNeed, fn($f) => !is_file($ROOT . '/' . $f))) : $pdfNeed;
$CHECKS[] = $pdfMissing
    ? mt_row('warn', 'PDF libraries', 'Missing: ' . $e(implode(', ', $pdfMissing)) . '. The follow-up list still works; only the PDF download does not.', 'Copy care/vendor/ from a working Medisoft copy.')
    : mt_row('done', 'PDF libraries', 'jsPDF and autoTable are in care/vendor/');

/* ---------- the places that wire the page in ---------- */
$wire = [
    ['care/sections/worklist-tabs.php', ['maternity-followup.php#expected', 'maternity-followup.php#pnc'], 'the Expected deliveries / Postnatal checks tabs'],
    ['care/sections/sidebar.php',       ['maternity-followup.php'],                                         'the Maternity menu (Worklist active on the follow-up page)'],
    ['care/sections/maternity-page.php', ["'followup'", "'expected'"],                                      'the follow-up view of the shared shell'],
    ['care/js/mat-dash.js',             ['expected', 'pnc'],                                                'the Expected / Postnatal sections'],
    ['care/worklist.php',               ['worklist-tabs.php'],                                              'the tab strip on the Maternity worklist'],
];
$unwired = [];
foreach ($wire as [$f, $needles, $what]) {
    $src = mt_src($ROOT, $f);
    $ok = $src !== '' && count(array_filter($needles, fn($n) => strpos($src, $n) !== false)) === count($needles);
    if (!$ok) $unwired[] = $f . ' (' . $what . ')';
}
$CHECKS[] = $unwired
    ? mt_row('todo', 'Wiring', 'Not wired in: ' . $e(implode('; ', $unwired)), 'Update these files from a working Medisoft copy (git pull).')
    : mt_row('done', 'Wiring', 'The two tabs, the Maternity menu, the shared shell and the worklist strip are in place');

/* ---------- MATERNITY tile on Clinical Services ---------- */
$appSrc = mt_src($ROOT, 'applications1x.php');
if ($appSrc === '') {
    $CHECKS[] = mt_row('warn', 'MATERNITY button', 'applications1x.php not found');
} elseif (preg_match("/^\\s*hzl_service_card\\(\\s*'MATERNITY'\\s*,\\s*'care\\/worklist\\.php\\?service=5'/m", $appSrc)) {
    $CHECKS[] = mt_row('done', 'MATERNITY button', 'Clinical Services &rarr; MATERNITY opens the worklist of service 5 (its tabs lead to Follow-up)');
} else {
    $CHECKS[] = mt_row('todo', 'MATERNITY button', 'Clinical Services has no MATERNITY button that opens service 5', "In applications1x.php add: hzl_service_card('MATERNITY', 'care/worklist.php?service=5', 'clinic');");
}

/* ---------- PHP ---------- */
$CHECKS[] = version_compare(PHP_VERSION, '7.4.0', '>=')
    ? mt_row('done', 'PHP', 'PHP ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ')')
    : mt_row('todo', 'PHP', 'PHP ' . PHP_VERSION . ' is too old', 'The register code needs PHP 7.4 or newer.');

/* ---------- database: the tables the follow-up reads (read only; nothing is created) ---------- */
$TABLES = [
    'maternity', 'newborn_details', 'maternity_cpon', 'postpartum', 'postnatal', 'referral', 'reference_hospital', 'reference_reasons',
    'anc_patient_details', 'anc_current_pregnancy', 'anc_consultation', 'anc_followup', 'anc_discharge', 'patients', 'upid_patients', 'orders', 'clientts',
];
$dbName = ''; $mysql = ''; $tableMiss = []; $counts = []; $svcRow = null; $dbErr = '';
try {
    require_once __DIR__ . '/../link2.php';
    $pdo = (new Database())->connect();
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $mysql  = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $have = array_map('strtolower', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($TABLES as $t) if (!in_array($t, $have, true)) $tableMiss[] = $t;
    foreach (['maternity', 'anc_current_pregnancy'] as $t) {
        if (in_array($t, $have, true)) $counts[$t] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    }
    $st = $pdo->prepare('SELECT service FROM services WHERE id = 5'); $st->execute(); $svcRow = $st->fetchColumn();
} catch (Throwable $ex) {
    $dbErr = $ex->getMessage();
}
if ($dbErr !== '') {
    $CHECKS[] = mt_row('warn', 'Database', 'Could not read the database: ' . $e($dbErr));
} else {
    $CHECKS[] = $tableMiss
        ? mt_row('todo', 'Tables', 'Missing: ' . $e(implode(', ', $tableMiss)) . '. The follow-up reads them; without them the register answer fails or the lists stay empty.', 'These tables belong to the ANC and Maternity ward modules. Restore them from a working Medisoft database (this page creates nothing).')
        : mt_row('done', 'Tables', 'All ' . count($TABLES) . ' tables the follow-up reads exist in ' . $e($dbName) . ' (MySQL ' . $e(explode('-', $mysql)[0]) . ')');
    $CHECKS[] = ($svcRow !== false && strtoupper(trim((string) $svcRow)) === 'MATERNITY')
        ? mt_row('done', 'Service 5', 'services id 5 = MATERNITY')
        : mt_row('warn', 'Service 5', 'services id 5 is ' . ($svcRow === false ? 'missing' : '&quot;' . $e($svcRow) . '&quot;') . '. The pages route Maternity by id 5.', 'The catalogue sync (db/migrations/2026_11_07_services_catalogue_sync.sql) sets id 5 = MATERNITY on its own.');
}

/* ---------- 23 Nov 2026: every table AND column of the module, with automatic migration ----------
   app/models/maternity/SchemaHealModel.php compares the live database with what the module needs: the base layout of
   the 20 tables it writes or reads (MaternitySchemaReference), the versioned migrations of db/migrations/maternity/,
   and every field the code saves (MaternityRecordModel + the child-table models). When even one table or column is
   missing it repairs it right away on this page load: creates the table / adds the column (after a backup of that
   table in db/), adopts the ledger if needed, applies pending migrations and re-applies any whose changes are gone.
   It only CREATEs and ADDs - nothing is modified, renamed or dropped and no row is touched. Then it checks again. */
$SCHEMA = null; $HEAL = null; $schemaErr = '';
if ($dbErr === '') {
    try {
        require_once __DIR__ . '/../app/models/maternity/SchemaHealModel.php';
        $healer = new SchemaHealModel($pdo);
        $SCHEMA = $healer->check();
        if (!$SCHEMA['ok']) {
            $HEAL = $healer->heal((string) ($_SESSION['name'] ?? $_SESSION['valid_user'] ?? 'maternity_deployment'));
            $SCHEMA = $healer->check();
            /* the table list above was read before the repair: refresh it */
            $have = array_map('strtolower', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
            $tableMiss = array_values(array_filter($TABLES, fn($t) => !in_array($t, $have, true)));
            foreach ($CHECKS as $i => $r) {
                if ($r['label'] === 'Tables') {
                    $CHECKS[$i] = $tableMiss
                        ? mt_row('todo', 'Tables', 'Still missing after the automatic repair: ' . $e(implode(', ', $tableMiss)))
                        : mt_row('done', 'Tables', 'All ' . count($TABLES) . ' tables the follow-up reads exist in ' . $e($dbName) . ' (MySQL ' . $e(explode('-', $mysql)[0]) . ')');
                }
            }
        }
    } catch (Throwable $ex) {
        $schemaErr = $ex->getMessage();
    }
}
if ($schemaErr !== '') {
    $CHECKS[] = mt_row('todo', 'Columns', 'The column check could not run: ' . $e($schemaErr), 'Check that app/models/maternity/ is complete (git pull).');
} elseif ($SCHEMA) {
    $colMiss = []; $nTables = 0; $nCols = 0;
    foreach ($SCHEMA['tables'] as $t => $r) {
        $nTables++; $nCols += $r['expected'];
        if (!$r['exists']) $colMiss[] = "$t (table)";
        else foreach ($r['missing'] as $c) $colMiss[] = "$t.$c";
    }
    $healed = $HEAL ? count($HEAL['log']) : 0;
    $CHECKS[] = $colMiss
        ? mt_row('todo', 'Columns', 'Still missing after the automatic repair: ' . $e(implode(', ', array_slice($colMiss, 0, 12))) . (count($colMiss) > 12 ? ' +' . (count($colMiss) - 12) . ' more' : ''), 'See the Database schema card below for the repair log.')
        : mt_row('done', 'Columns', "All $nCols columns of the $nTables module tables are in place" . ($healed ? " ($healed change(s) made automatically on this load)" : ''));
    $mg = $SCHEMA['migrations'];
    if ($mg['error']) $CHECKS[] = mt_row('todo', 'Migrations', 'Could not read the migration status: ' . $e($mg['error']));
    else $CHECKS[] = (!$mg['ledger'] || $mg['pending'] || $mg['broken'])
        ? mt_row('todo', 'Migrations', ($mg['ledger'] ? '' : 'no ledger; ') . ($mg['pending'] ? 'pending: ' . $e(implode(', ', $mg['pending'])) . '; ' : '') . ($mg['broken'] ? 'not in place: ' . $e(implode(', ', $mg['broken'])) : ''), 'See the Database schema card below for the repair log.')
        : mt_row('done', 'Migrations', 'All ' . (int) ($mg['total'] ?? 0) . ' maternity migrations applied and in place');
    $coreMiss = array_keys(array_filter($SCHEMA['core'], fn($x) => !$x));
    if ($coreMiss) $CHECKS[] = mt_row('todo', 'Core tables', 'Missing: ' . $e(implode(', ', $coreMiss)), 'These are core Medisoft tables; restore them from a working Medisoft database (never created automatically).');
    if ($HEAL && $HEAL['errors']) $CHECKS[] = mt_row('todo', 'Automatic repair', $e(implode(' · ', $HEAL['errors'])), 'The backup of each table is in db/ (backup_*_heal_* / *_before_*). Fix the cause and reload this page.');
}

$ICON  = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger', 'info' => 'fa-info-circle text-secondary'];
$FIXES = array_values(array_filter($CHECKS, fn($r) => $r['state'] === 'todo' || $r['state'] === 'warn'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Maternity Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Maternity Deployment</h1>
            <p class="hz-set-sub">Health of Maternity Follow-up: expected deliveries and postnatal checks due. This page checks the files, the wiring, every table and column of the module, and the register answer. A missing table or column is migrated automatically.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">

  <div id="mt" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-baby text-primary"></i> Maternity Follow-up</h4>
          <div class="mb-2">
            <button type="button" id="mt-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="care/maternity-followup.php#pnc" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-external-link-alt"></i> Postnatal checks</a>
            <a href="care/maternity-followup.php#expected" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt"></i> Open Follow-up (expected deliveries)</a>
          </div>
        </div>
        <div id="mt-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Asking the register&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['files', 'Files &amp; wiring', 'fa-file-code'], ['tables', 'Tables', 'fa-table'], ['api', 'Register answer', 'fa-plug'],
            ['women', 'Women in the register', 'fa-female'], ['exp', 'Expected deliveries', 'fa-calendar-check'], ['dlv', 'Delivered', 'fa-baby'],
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

        <p class="small text-muted mb-0">Opening this page changes the database only when a table or column is missing: it is then created automatically (after a backup in db/). Nothing is ever modified, renamed or dropped.</p>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="mt-fixes" class="mb-0 pl-3">
          <?php foreach ($FIXES as $r): ?>
            <li class="mb-2">
              <span class="<?= $r['state'] ?>"><strong><?= $r['label'] ?>:</strong></span> <?= $r['detail'] ?>
              <?php if ($r['fix'] !== ''): ?>
                <div class="fix"><?= $e($r['fix']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
        <p id="mt-nofix" class="text-success mb-0 <?= $FIXES ? 'd-none' : '' ?>"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="mt-checks">
          <?php foreach ($CHECKS as $r): ?>
            <tr><td><i class="fas <?= $ICON[$r['state']] ?>"></i> <?= $r['label'] ?></td><td><?= $r['detail'] ?></td></tr>
          <?php endforeach; ?>
          <?php if ($counts): ?>
            <tr><td><i class="fas <?= $ICON['info'] ?>"></i> Rows</td><td><?= $e(implode(' · ', array_map(fn($t, $n) => $t . ': ' . $n, array_keys($counts), $counts))) ?></td></tr>
          <?php endif; ?>
        </tbody></table>
      </div>
    </div>

    <!-- ============ database schema (23 Nov 2026) ============ -->
    <?php if ($SCHEMA): ?>
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-database"></i> Database schema &mdash; every table and column</h5></div>
      <div class="card-body">
        <?php if ($HEAL): ?>
          <div class="alert <?= $HEAL['errors'] ? 'alert-warning' : 'alert-success' ?> py-2 small mb-3">
            <strong><i class="fas fa-magic"></i> Automatic migration ran on this load.</strong>
            <?php if ($HEAL['log']): ?>
              <ul class="mb-0 mt-1 pl-3"><?php foreach ($HEAL['log'] as $l): ?><li><?= $e($l) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
            <?php if ($HEAL['errors']): ?>
              <ul class="mb-0 mt-1 pl-3 text-danger"><?php foreach ($HEAL['errors'] as $l): ?><li><?= $e($l) ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <p class="small text-success mb-3"><i class="fas fa-check-circle"></i> Nothing was missing: no migration was needed on this load.</p>
        <?php endif; ?>
        <table class="table table-sm checks mb-0">
          <thead><tr><th>Table</th><th>Owner</th><th>Columns</th><th>Missing</th></tr></thead>
          <tbody>
            <?php foreach ($SCHEMA['tables'] as $t => $r): ?>
              <tr>
                <td><i class="fas <?= (!$r['exists'] || $r['missing']) ? $ICON['todo'] : $ICON['done'] ?>"></i> <code><?= $e($t) ?></code></td>
                <td class="small text-muted"><?= $r['owner'] === 'shared' ? 'read (ANC / transfers)' : 'maternity' ?></td>
                <td><?= $r['exists'] ? (int) $r['present'] . ' / ' . (int) $r['expected'] : 'table missing' ?></td>
                <td class="small"><?= $r['missing'] && $r['exists'] ? $e(implode(', ', $r['missing'])) : '&mdash;' ?></td>
              </tr>
            <?php endforeach; ?>
            <?php foreach ($SCHEMA['core'] as $t => $ok): ?>
              <tr><td><i class="fas <?= $ok ? $ICON['done'] : $ICON['todo'] ?>"></i> <code><?= $e($t) ?></code></td><td class="small text-muted">core Medisoft</td><td><?= $ok ? 'present' : 'table missing' ?></td><td>&mdash;</td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="small text-muted mt-2 mb-0">Checked on every load against the base layout, the maternity migrations (<code>db/migrations/maternity/</code>) and every field the forms save. Anything missing is created or added at once, after a backup of the table in <code>db/</code>; nothing is ever modified, renamed or dropped.</p>
      </div>
    </div>
    <?php endif; ?>

    <!-- ============ who may do what ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-user-lock"></i> Who may do what</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody>
          <tr><td>See the Follow-up pages</td><td>Every signed-in user (the page needs a login and ends the session after 15 minutes without activity)</td></tr>
          <tr><td>Change data from the Follow-up pages</td><td>Nobody: the pages are read only</td></tr>
          <tr><td>This page</td><td>Admin only</td></tr>
        </tbody></table>
      </div>
    </div>

    <!-- ============ how it works ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>How Maternity Follow-up works</summary>
          <p class="small text-muted mt-2 mb-1"><strong>Expected deliveries</strong> lists the women of the ANC register whose due date (EDD) is coming and who have no delivery recorded yet. <strong>Postnatal checks</strong> lists the women who delivered and whose postnatal contacts (mother and baby, inside 56 days) are due or missed. Both are tabs of the Maternity worklist (Today's queue &middot; Expected deliveries &middot; Postnatal checks); the tab is chosen by the page address (<code>#expected</code>, <code>#pnc</code>).</p>
          <p class="small text-muted mb-0">The lists come from <code>care/api/maternity_register.php</code>, which reads the ANC register and the ward's <code>maternity</code>, <code>newborn_details</code>, <code>maternity_cpon</code>, <code>postpartum</code>, <code>postnatal</code> and <code>referral</code> tables and writes nothing. The same answer feeds the Maternity Dashboard and the Register &amp; reports page.</p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var API = '<?= $API ?>';
    var FILE_OK = <?= json_encode(!$missing && !$unwired) ?>, TABLE_OK = <?= json_encode($dbErr === '' && !$tableMiss && $schemaErr === '' && (!$SCHEMA || $SCHEMA['ok'])) ?>;
    var root = document.getElementById('mt');
    var banner = document.getElementById('mt-banner');
    var fixesEl = document.getElementById('mt-fixes');

    function esc(t) { return String(t == null ? '' : t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function addFix(html, cls) {
      var li = document.createElement('li'); li.className = 'mb-2 mt-js';
      li.innerHTML = '<span class="' + (cls || 'todo') + '">' + html + '</span>';
      fixesEl.appendChild(li);
      document.getElementById('mt-nofix').classList.add('d-none');
    }
    function clearJs() {
      root.querySelectorAll('.mt-js').forEach(function (n) { n.remove(); });
      if (!fixesEl.children.length) document.getElementById('mt-nofix').classList.remove('d-none');
    }
    function today() { var d = new Date(); return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }

    tile('files', FILE_OK ? 'ok' : 'bad', FILE_OK ? 'in place' : 'incomplete', FILE_OK ? 'files and wiring' : 'see What to fix');
    tile('tables', TABLE_OK ? 'ok' : 'bad', TABLE_OK ? 'all there' : 'missing', TABLE_OK ? 'every table and column' : 'see What to fix');

    function load() {
      setBanner('secondary', '<i class="fas fa-spinner fa-spin"></i> Asking the register&hellip;');
      var t0 = Date.now();
      return Promise.race([
        fetch(API + '?t=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' }).then(function (r) {
          return r.text().then(function (t) {
            var d = null; try { d = JSON.parse(t); } catch (e) { /* not JSON */ }
            if (r.status === 401) throw new Error('your session has expired: sign in again');
            if (!d) throw new Error('HTTP ' + r.status + ' (not JSON)');
            if (d.ok === false || d.status === 'error') throw new Error(d.error || d.message || ('HTTP ' + r.status));
            return d.data || d;
          });
        }),
        new Promise(function (_, reject) { setTimeout(function () { reject(new Error('timeout after 60 seconds')); }, 60000); })
      ]).then(function (d) {
        var ms = Date.now() - t0, women = d.patients || [], now = today();
        var expected = 0, delivered = 0;
        women.forEach(function (w) {
          var del = w.maternity && w.maternity.delivery, edd = w.pregnancy && w.pregnancy.edd;
          if (del) { delivered++; }
          else if (edd && edd >= now) expected++;
        });
        tile('api', 'ok', 'answers', ms + ' ms' + (d.facility ? ' &middot; ' + esc(d.facility) : ''));
        var n = (d.counts && d.counts.women != null) ? d.counts.women : women.length;
        tile('women', n ? 'ok' : 'mid', String(n), n ? 'in the ANC + ward register' : 'none yet');
        tile('exp', 'ok', String(expected), 'due date today or later, not delivered');
        tile('dlv', 'ok', String((d.counts && d.counts.delivered != null) ? d.counts.delivered : delivered), (d.window && d.window.pncCohortDays ? 'postnatal window ' + d.window.pncCohortDays + ' days' : '&nbsp;'));
        clearJs();
        if (FILE_OK && TABLE_OK) setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Set up.</strong> Maternity Follow-up is ready: the register answers with <strong>' + n + '</strong> women, <strong>' + expected + '</strong> with a delivery expected.');
        else setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>The register answers, but something is missing.</strong> See What to fix.');
      }).catch(function (e) {
        tile('api', 'bad', 'failed', esc(e.message)); tile('women', 'wait', '&ndash;', 'after the register answers'); tile('exp', 'wait', '&ndash;', ''); tile('dlv', 'wait', '&ndash;', '');
        clearJs();
        addFix('<strong>The register did not answer:</strong> ' + esc(e.message) + '. The Follow-up page would show no women. Check the missing files / tables above, then care/api/maternity_register.php and the PHP error log.');
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Needs attention.</strong> The register did not answer: ' + esc(e.message));
      });
    }
    document.getElementById('mt-refresh').addEventListener('click', load);
    load();
  })();
  </script>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
