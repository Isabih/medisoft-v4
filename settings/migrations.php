<?php
/**
 * settings/migrations.php — Settings → Database Migrations.
 * Administrators only (settings/admin_guard.php). Status is a read.
 * Apply and adopt are POST, with the settings CSRF token and an explicit confirmation.
 * The page calls MigrationAdmin, which calls the existing module runners.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../app/models/care/MigrationAdmin.php';

if (empty($_SESSION['hz_settings_csrf'])) {
    $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
}

$hz_mig_db = null;
try {
    $hz_mig_db = (new Database())->connect();
    $hz_mig_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    $hz_mig_db = null;
}

$hz_flash = $_SESSION['hz_mig_flash'] ?? null;
unset($_SESSION['hz_mig_flash']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $hz_token = (string) ($_POST['csrf'] ?? '');
    $hz_ok_token = is_string($_SESSION['hz_settings_csrf'] ?? null) && hash_equals($_SESSION['hz_settings_csrf'], $hz_token);
    $hz_action = (string) ($_POST['action'] ?? '');
    $hz_module = (string) ($_POST['module'] ?? '');
    $hz_versions = array_values(array_filter(explode(',', (string) ($_POST['versions'] ?? '')), fn($v) => preg_match('/^\d{3}$/', $v)));
    if (!$hz_ok_token) {
        $hz_flash = ['ok' => false, 'message' => 'The form was out of date. Nothing was changed. Refresh the page and try again.'];
    } elseif (!$hz_mig_db) {
        $hz_flash = ['ok' => false, 'message' => 'The database could not be reached. Nothing was changed.'];
    } else {
        try {
            $hz_admin = new MigrationAdmin($hz_mig_db);
            if ($hz_action === 'selftest') $hz_flash = $hz_admin->selftest($hz_module);
            elseif ($hz_action === 'adopt') $hz_flash = $hz_admin->adopt($hz_module, $hz_versions, ($_POST['confirm'] ?? '') === 'yes');
            elseif ($hz_action === 'up') $hz_flash = $hz_admin->apply($hz_module, $hz_versions, ($_POST['confirm'] ?? '') === 'yes');
            else $hz_flash = ['ok' => false, 'message' => 'Unknown action. Nothing was changed.'];
        } catch (Throwable $e) {
            $hz_flash = ['ok' => false, 'message' => MigrationAudit::redact($e->getMessage())];
        }
    }
    $_SESSION['hz_mig_flash'] = $hz_flash;
    header('Location: ' . app_href('settings/migrations.php'));
    exit;
}

$hz_report = ['database' => null, 'audit' => false, 'modules' => [], 'others' => []];
if ($hz_mig_db) {
    try {
        $hz_report = (new MigrationAdmin($hz_mig_db))->statusAll();
    } catch (Throwable $e) {
        $hz_report['error'] = MigrationAudit::redact($e->getMessage());
    }
} else {
    $hz_report['error'] = 'The database could not be reached. Status is unavailable.';
}

$hz_badge = [
    'current' => 'success', 'pending' => 'warning', 'failed' => 'danger',
    'unavailable' => 'danger', 'not_installed' => 'muted', 'adopt' => 'warning', 'review' => 'warning',
];

$hz_settings_page = 'migrations';
$hz_settings_crumb = 'Database Migrations';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Database Migrations &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>
    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>
      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Database Migrations</h1>
            <p class="hz-set-sub">Apply the pending migration for one module at a time. Checking status does not change the database.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
            <a class="hz-btn hz-btn-sm" href="settings/migrations.php"><i class="fas fa-sync-alt"></i> Check status</a>
          </div>
        </div>

        <?php if (!empty($hz_flash)): ?>
          <div class="hz-set-banner <?= !empty($hz_flash['ok']) ? 'is-ok' : 'is-err' ?>" role="status">
            <i class="fas <?= !empty($hz_flash['ok']) ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <div>
              <p><?= htmlspecialchars((string) ($hz_flash['message'] ?? '')) ?></p>
              <?php if (!empty($hz_flash['log'])): ?>
                <ul class="hz-mig-log"><?php foreach ($hz_flash['log'] as $hz_line): ?><li><?= htmlspecialchars((string) $hz_line) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <?php if (!empty($hz_flash['selftest']['lines'])): ?>
                <ul class="hz-mig-log"><?php foreach ($hz_flash['selftest']['lines'] as $hz_line): ?><li><?= htmlspecialchars(($hz_line[0] ?? '') . ' ' . ($hz_line[1] ?? '')) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="hz-set-notice">
          <i class="fas fa-database"></i>
          <p>
            <?php if (!empty($hz_report['database'])): ?>
              These actions use the database this Medisoft is configured to use: <b><?= htmlspecialchars($hz_report['database']) ?></b>.
              There is no field to choose another database.
            <?php else: ?>
              The database name is unavailable. Nothing is shown as up to date.
            <?php endif; ?>
            Care, Mental Health, and Inpatient are separate. Care creates <code>care_visit_history</code> and <code>care_physical_exam</code>. Mental Health creates its five <code>mh_</code> tables. Inpatient creates the <code>ipd_</code> tables. Neither creates the other's tables. Mental Health and Inpatient run only after Care has no pending migration.
          </p>
        </div>
        <?php if (!empty($hz_report['error'])): ?>
          <div class="hz-set-banner is-err"><i class="fas fa-exclamation-circle"></i><p><?= htmlspecialchars($hz_report['error']) ?></p></div>
        <?php endif; ?>

        <div class="hz-mig-list">
          <?php foreach ($hz_report['modules'] as $hz_m):
            $hz_state = (string) ($hz_m['state'] ?? 'unavailable');
            $hz_pending = array_values(array_filter($hz_m['migrations'] ?? [], fn($r) => ($r['state'] ?? '') === 'pending'));
            $hz_versions = implode(',', array_map(fn($r) => $r['version'], $hz_pending));
            $hz_tables = [];
            foreach ($hz_m['migrations'] ?? [] as $hz_row) foreach ($hz_row['tables'] ?? [] as $hz_t) $hz_tables[$hz_t] = true;
            $hz_last = null;
            foreach ($hz_m['migrations'] ?? [] as $hz_row) {
                if (!empty($hz_row['applied_at']) && ($hz_last === null || $hz_row['applied_at'] > $hz_last['applied_at'])) $hz_last = $hz_row;
            }
          ?>
          <section class="hz-set-card hz-mig-card" aria-labelledby="hzMig_<?= htmlspecialchars($hz_m['id']) ?>">
            <div class="hz-set-card-head">
              <h2 class="hz-set-card-title" id="hzMig_<?= htmlspecialchars($hz_m['id']) ?>"><?= htmlspecialchars($hz_m['label']) ?></h2>
              <span class="hz-badge hz-badge-<?= $hz_badge[$hz_state] ?? 'danger' ?>"><?= htmlspecialchars(MigrationAdmin::label($hz_state)) ?></span>
            </div>
            <?php if (!empty($hz_m['error'])): ?><p class="hz-set-card-desc"><?= htmlspecialchars($hz_m['error']) ?></p><?php endif; ?>
            <?php if (!empty($hz_m['block'])): ?><p class="hz-set-card-desc"><?= htmlspecialchars($hz_m['block']) ?></p><?php endif; ?>
            <dl class="hz-mig-meta">
              <div><dt>Module</dt><dd><?= htmlspecialchars($hz_m['id']) ?></dd></div>
              <div><dt>Ledger</dt><dd><?= !empty($hz_m['ledger']) ? 'Present' : 'Not installed' ?></dd></div>
              <div><dt>Pending</dt><dd><?= count($hz_pending) ?></dd></div>
              <?php if ($hz_last): ?><div><dt>Last applied</dt><dd><?= htmlspecialchars($hz_last['applied_at'] . (!empty($hz_last['applied_by']) ? ' · ' . $hz_last['applied_by'] : '')) ?></dd></div><?php endif; ?>
              <?php if ($hz_tables): ?><div><dt>Tables in these files</dt><dd><?= htmlspecialchars(implode(', ', array_keys($hz_tables))) ?></dd></div><?php endif; ?>
              <?php if (!empty($hz_m['requires'])): ?><div><dt>Runs after</dt><dd><?= htmlspecialchars(implode(', ', $hz_m['requires'])) ?></dd></div><?php endif; ?>
            </dl>

            <?php if ($hz_state === 'pending' || $hz_state === 'failed' || $hz_state === 'not_installed'): ?>
              <?php if (empty($hz_m['block']) && $hz_pending): ?>
              <form method="post" action="settings/migrations.php" class="hz-mig-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['hz_settings_csrf']) ?>">
                <input type="hidden" name="action" value="up">
                <input type="hidden" name="module" value="<?= htmlspecialchars($hz_m['id']) ?>">
                <input type="hidden" name="versions" value="<?= htmlspecialchars($hz_versions) ?>">
                <p class="hz-set-card-desc">This will apply only <b><?= htmlspecialchars($hz_m['label']) ?></b>:
                  <?php foreach ($hz_pending as $hz_i => $hz_row): ?><?= $hz_i ? '; ' : '' ?><b><?= htmlspecialchars($hz_row['version'] . ' ' . $hz_row['name']) ?></b><?php endforeach; ?>.
                  No other module is included.</p>
                <label class="hz-mig-confirm"><input type="checkbox" name="confirm" value="yes" required> I confirm this <?= htmlspecialchars($hz_m['label']) ?> migration.</label>
                <button type="submit" class="hz-btn hz-btn-primary hz-btn-sm">Apply pending migrations</button>
              </form>
              <?php endif; ?>
            <?php endif; ?>

            <?php if ($hz_state === 'adopt' && empty($hz_m['block'])): ?>
              <form method="post" action="settings/migrations.php" class="hz-mig-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['hz_settings_csrf']) ?>">
                <input type="hidden" name="action" value="adopt">
                <input type="hidden" name="module" value="<?= htmlspecialchars($hz_m['id']) ?>">
                <input type="hidden" name="versions" value="<?= htmlspecialchars($hz_versions) ?>">
                <p class="hz-set-card-desc">The tables are already present and the ledger has not been started. Adopt records them. It does not change the tables.</p>
                <label class="hz-mig-confirm"><input type="checkbox" name="confirm" value="yes" required> I confirm recording the existing <?= htmlspecialchars($hz_m['label']) ?> tables.</label>
                <button type="submit" class="hz-btn hz-btn-sm">Record existing tables</button>
              </form>
            <?php endif; ?>

            <?php if (!empty($hz_m['selftest'])): ?>
              <form method="post" action="settings/migrations.php" class="hz-mig-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['hz_settings_csrf']) ?>">
                <input type="hidden" name="action" value="selftest">
                <input type="hidden" name="module" value="<?= htmlspecialchars($hz_m['id']) ?>">
                <button type="submit" class="hz-btn hz-btn-sm">Run self-test</button>
              </form>
            <?php endif; ?>

            <details class="hz-mig-details">
              <summary>Migration details</summary>
              <?php if (empty($hz_m['migrations'])): ?>
                <p class="hz-set-card-desc">No migration detail is available. This is not shown as up to date.</p>
              <?php else: ?>
              <div class="hz-mig-scroll">
                <table class="hz-mig-table">
                  <thead><tr><th>Version</th><th>Name</th><th>File</th><th>State</th><th>In the database</th><th>Applied</th></tr></thead>
                  <tbody>
                    <?php foreach ($hz_m['migrations'] as $hz_row): ?>
                    <tr>
                      <td><?= htmlspecialchars($hz_row['version']) ?></td>
                      <td><?= htmlspecialchars($hz_row['name']) ?></td>
                      <td><?= htmlspecialchars($hz_row['file']) ?></td>
                      <td><?= htmlspecialchars($hz_row['state']) ?></td>
                      <td><?= !empty($hz_row['in_db']) ? 'Yes' : 'No' ?></td>
                      <td><?= htmlspecialchars(trim(($hz_row['applied_at'] ?? '') . ' ' . ($hz_row['applied_by'] ?? ''))) ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php endif; ?>
              <h3 class="hz-mig-h">Attempt history</h3>
              <?php if (!$hz_report['audit']): ?>
                <p class="hz-set-card-desc">Failure history has not been started. Checking status does not create it. Applied versions stay in the module ledger.</p>
              <?php elseif (empty($hz_m['history'])): ?>
                <p class="hz-set-card-desc">No attempts have been recorded for this module.</p>
              <?php else: ?>
              <div class="hz-mig-scroll">
                <table class="hz-mig-table">
                  <thead><tr><th>When</th><th>Action</th><th>Result</th><th>Who</th><th>Detail</th></tr></thead>
                  <tbody>
                    <?php foreach ($hz_m['history'] as $hz_h): ?>
                    <tr>
                      <td><?= htmlspecialchars($hz_h['finished_at'] ?? '') ?></td>
                      <td><?= htmlspecialchars($hz_h['action'] ?? '') ?></td>
                      <td><?= htmlspecialchars($hz_h['status'] ?? '') ?></td>
                      <td><?= htmlspecialchars($hz_h['applied_by'] ?? '') ?></td>
                      <td><?= htmlspecialchars($hz_h['detail'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <?php endif; ?>
            </details>
          </section>
          <?php endforeach; ?>
        </div>

        <?php if (!empty($hz_report['others'])): ?>
        <h2 class="hz-set-label">Other migration folders</h2>
        <p class="hz-set-card-desc">These folders are not in the shared registry. Their status is unavailable here, which is not the same as up to date. Use the deployment page that already owns each one.</p>
        <div class="hz-mig-list">
          <?php foreach ($hz_report['others'] as $hz_o): ?>
          <section class="hz-set-card">
            <div class="hz-set-card-head">
              <h2 class="hz-set-card-title"><?= htmlspecialchars($hz_o['label']) ?></h2>
              <span class="hz-badge hz-badge-danger">Status unavailable</span>
            </div>
            <p class="hz-set-card-desc"><?= (int) $hz_o['files'] ?> migration file<?= (int) $hz_o['files'] === 1 ? '' : 's' ?> on disk. This page does not apply them.</p>
            <?php if (!empty($hz_o['href'])): ?>
              <div class="hz-set-card-foot"><a class="hz-btn hz-btn-sm" href="<?= htmlspecialchars($hz_o['href']) ?>">Open its deployment page</a></div>
            <?php endif; ?>
          </section>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </main>
    </div>
  </div>
</body>
</html>
