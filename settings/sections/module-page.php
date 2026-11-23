<?php
/**
 * settings/sections/module-page.php — the deployment page of a module that runs on ModuleMigrationModel
 * (23 Nov 2026). Used by dental_deployment.php, mental_deployment.php, ipd_deployment.php, surgery_deployment.php and
 * care_deployment.php: each sets $hz_mod and requires this file right after medisoft_require_admin().
 *
 *   $hz_mod = [
 *     'id'      => 'dental',                       ModuleMigrationModel::MODULES key and registry id
 *     'service' => 9 | null,                       services.id the module is routed by (checked, never changed)
 *     'open'    => 'care/worklist.php?service=9',  where the clinical module opens (or null)
 *     'files'   => ['care/api/dn_register.php', ...],  files that must be present
 *     'notes'   => ['...'],                         extra plain-language lines for "How it works"
 *   ];
 *
 * On every load: every table and column of the module is checked and anything missing is migrated automatically
 * (sections/schema-autoheal-run.php: pending migrations through the module's own runner, then missing tables and
 * columns, after a backup; CREATE and ADD only). The self-test is a button (it only reads). Nothing is deleted here.
 */
require_once __DIR__ . '/../layout/registry.php';
require_once __DIR__ . '/../../app/models/care/MigrationAdmin.php';

$hz_mp_id   = $hz_mod['id'];
$hz_mp_item = null;
foreach (hz_settings_items() as $hz_it) if ($hz_it['id'] === $hz_mp_id) { $hz_mp_item = $hz_it; break; }
$hz_mp_meta  = ModuleMigrationModel::MODULES[$hz_mp_id] ?? ['label' => $hz_mp_id, 'prefix' => '', 'requires' => [], 'selftest' => false];
$hz_mp_label = $hz_mp_item['label'] ?? $hz_mp_meta['label'];

$hz_settings_page  = $hz_mp_id;
$hz_settings_crumb = $hz_mp_label;

/* ---------- 1. tables and columns: checked and auto-migrated (before anything reads the database) ---------- */
$hz_schema_modules = [$hz_mp_id];
require __DIR__ . '/schema-autoheal-run.php';

/* ---------- 2. self-test (button, read only) ---------- */
if (empty($_SESSION['hz_settings_csrf'])) $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
$hz_mp_self = null;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'selftest') {
    if (!hash_equals((string) $_SESSION['hz_settings_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $hz_mp_self = ['ok' => false, 'message' => 'The form was out of date. Reload the page and try again.'];
    } else {
        try {
            if (empty($hz_sh_pdo)) throw new RuntimeException('The database could not be reached.');
            $hz_mp_self = (new MigrationAdmin($hz_sh_pdo))->selftest($hz_mp_id);
        }
        catch (Throwable $e) { $hz_mp_self = ['ok' => false, 'message' => MigrationAudit::redact($e->getMessage())]; }
    }
}

/* ---------- 3. files, service, migrations ---------- */
$ROOT = realpath(__DIR__ . '/../..');
$hz_mp_checks = [];
$hz_mp_missing = array_values(array_filter($hz_mod['files'] ?? [], fn($f) => !is_file($ROOT . '/' . $f)));
$hz_mp_checks[] = $hz_mp_missing
    ? ['todo', 'Module files', 'Missing: ' . implode(', ', $hz_mp_missing), 'Copy them from a working Medisoft copy (git pull).']
    : ['done', 'Module files', 'All ' . count($hz_mod['files'] ?? []) . ' in place', ''];
if (!empty($hz_mod['service']) && !empty($hz_sh_pdo)) {
    try {
        $st = $hz_sh_pdo->prepare('SELECT service FROM services WHERE id = ?'); $st->execute([(int) $hz_mod['service']]);
        $svc = $st->fetchColumn();
        $hz_mp_checks[] = $svc !== false
            ? ['done', 'Service ' . (int) $hz_mod['service'], 'services id ' . (int) $hz_mod['service'] . ' = ' . $svc . ' (the worklist and the Clinical Services tile use this id)', '']
            : ['warn', 'Service ' . (int) $hz_mod['service'], 'services id ' . (int) $hz_mod['service'] . ' is missing, so the worklist has no queue.', 'The catalogue sync (db/migrations/2026_11_07_services_catalogue_sync.sql) creates it on its own; reload after the next page request.'];
    } catch (Throwable $e) {
        $hz_mp_checks[] = ['warn', 'Service', 'Could not read the services table: ' . $e->getMessage(), ''];
    }
}
foreach ($hz_mp_meta['requires'] ?? [] as $hz_req) {
    $ok = !empty($hz_sh_results[$hz_req]['after']['ok']);
    $hz_mp_checks[] = [$ok ? 'done' : 'todo', 'Needs ' . ModuleSchemaHealer::label($hz_req), $ok ? 'In place' : 'Not complete yet: ' . $hz_mp_label . ' waits for it (see the schema card).', $ok ? '' : 'Open settings/care_deployment.php.'];
}
$hz_mp_migs = [];
try { if (!empty($hz_sh_pdo)) $hz_mp_migs = (new ModuleMigrationModel($hz_sh_pdo, $hz_mp_id))->status()['migrations'] ?? []; } catch (Throwable $e) { $hz_mp_migs = []; }
$hz_mp_ok = !empty($hz_sh_results[$hz_mp_id]['after']['ok']) && !$hz_mp_missing;
$ICON = ['done' => 'fa-check-circle text-success', 'warn' => 'fa-exclamation-triangle text-warning', 'todo' => 'fa-times-circle text-danger'];
$hz_e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= $hz_e(app_href()) ?>">
  <title><?= $hz_e($hz_mp_label) ?> Deployment &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/../css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/../css/deployments.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/../layout/sidebar.php'; ?>
    <div class="hz-main">
      <?php include __DIR__ . '/../layout/topbar.php'; ?>
      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1"><?= $hz_e($hz_mp_label) ?> Deployment</h1>
            <p class="hz-set-sub"><?= $hz_e($hz_mp_item['what'] ?? '') ?></p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
            <?php if (!empty($hz_mod['open'])): ?><a class="hz-btn hz-btn-sm hz-btn-primary" href="<?= $hz_e($hz_mod['open']) ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Open <?= $hz_e($hz_mp_label) ?></a><?php endif; ?>
          </div>
        </div>

        <div class="hz-dep">
          <div class="alert <?= $hz_mp_ok ? 'alert-success' : 'alert-warning' ?> mb-3">
            <i class="fas <?= $hz_mp_ok ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
            <?php if ($hz_mp_ok): ?>
              <strong>Set up.</strong> <?= $hz_e($hz_mp_label) ?> has its files and every table and column it needs.
            <?php else: ?>
              <strong>Something still needs attention.</strong> Everything that could be repaired automatically was repaired on this load; what is left is listed below.
            <?php endif; ?>
          </div>

          <?php require __DIR__ . '/schema-autoheal-card.php'; ?>

          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Server checks</h5></div>
            <div class="card-body p-0">
              <table class="table table-sm checks mb-0"><tbody>
                <?php foreach ($hz_mp_checks as [$s, $l, $d, $fix]): ?>
                  <tr><td><i class="fas <?= $ICON[$s] ?>"></i> <?= $hz_e($l) ?></td><td><?= $hz_e($d) ?><?php if ($fix): ?><div class="small text-muted"><?= $hz_e($fix) ?></div><?php endif; ?></td></tr>
                <?php endforeach; ?>
              </tbody></table>
            </div>
          </div>

          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-layer-group"></i> Migrations</h5></div>
            <div class="card-body p-0">
              <?php if (!$hz_mp_migs): ?>
                <p class="small text-muted m-3">No migration detail is available.</p>
              <?php else: ?>
              <table class="table table-sm checks mb-0">
                <thead><tr><th>Version</th><th>What it does</th><th>State</th><th>Applied</th></tr></thead>
                <tbody>
                  <?php foreach ($hz_mp_migs as $r): ?>
                    <tr>
                      <td><?= $hz_e($r['version']) ?></td>
                      <td><?= $hz_e($r['name']) ?></td>
                      <td><i class="fas <?= $r['state'] === 'pending' ? $ICON['todo'] : (strpos($r['state'], 'edited') !== false ? $ICON['warn'] : $ICON['done']) ?>"></i> <?= $hz_e($r['state']) ?></td>
                      <td class="small"><?= $hz_e(trim(($r['applied_at'] ?? '') . ' ' . ($r['applied_by'] ?? ''))) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
              <?php endif; ?>
            </div>
          </div>

          <?php if (!empty($hz_mp_meta['selftest'])): ?>
          <div class="card shadow mb-3">
            <div class="card-header bg-white d-flex align-items-center justify-content-between">
              <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Self-test</h5>
              <form method="post" action="<?= $hz_e($hz_mp_item['href'] ?? '') ?>" class="m-0">
                <input type="hidden" name="csrf" value="<?= $hz_e($_SESSION['hz_settings_csrf']) ?>">
                <input type="hidden" name="action" value="selftest">
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-play"></i> Run the self-test</button>
              </form>
            </div>
            <div class="card-body">
              <?php if ($hz_mp_self === null): ?>
                <p class="small text-muted mb-0">Reads the module's tables and checks that they agree with the code (only reads; changes nothing).</p>
              <?php else: ?>
                <p class="small mb-2 <?= !empty($hz_mp_self['ok']) ? 'text-success' : 'text-danger' ?>"><strong><?= $hz_e($hz_mp_self['message'] ?? '') ?></strong></p>
                <?php if (!empty($hz_mp_self['selftest']['lines'])): ?>
                  <ul class="small mb-0 pl-3">
                    <?php foreach ($hz_mp_self['selftest']['lines'] as $ln): $lv = strtoupper((string) ($ln[0] ?? '')); ?>
                      <li class="<?= $lv === 'FAIL' ? 'text-danger' : ($lv === 'WARN' ? 'text-warning' : '') ?>"><strong><?= $hz_e($ln[0] ?? '') ?></strong> <?= $hz_e($ln[1] ?? '') ?></li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="card shadow mb-3">
            <div class="card-body adv">
              <details>
                <summary>How <?= $hz_e($hz_mp_label) ?> works</summary>
                <p class="small text-muted mt-2 mb-1"><strong>When to open this page:</strong> <?= $hz_e($hz_mp_item['when'] ?? '') ?></p>
                <p class="small text-muted mb-1">Its tables all start with <code><?= $hz_e($hz_mp_meta['prefix'] ?? '') ?></code>. They are created and updated only by the migration files in <code>db/migrations/<?= $hz_e($hz_mp_meta['dir'] ?? $hz_mp_id) ?>/</code>, and the runner refuses any statement that would touch another table.</p>
                <?php foreach ($hz_mod['notes'] ?? [] as $n): ?><p class="small text-muted mb-1"><?= $hz_e($n) ?></p><?php endforeach; ?>
                <p class="small text-muted mb-0">Every automatic change is recorded in <a href="settings/migrations.php">Settings &rarr; Database Migrations</a> (attempt history) with a backup of each table it touched.</p>
              </details>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
