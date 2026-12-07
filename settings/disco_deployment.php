<?php
/**
 * settings/disco_deployment.php - Discordant Couples Management (service 24) deployment.
 *
 * Modelled on nutrition_deployment.php but self-contained: the disco module has
 * no deploy API of its own, so checks and fixes run right here against the
 * Medisoft database (link2.php).
 *
 * What it verifies / fixes:
 *   1. Module files            - disco/index.html, disco/api/index.php,
 *                                disco/includes/db.php, disco/assets/js/app.js
 *   2. Service row             - `services` id 24 'Discordant Couples Management' (registers it
 *                                on demand; refuses when id 24 is taken by
 *                                another service)
 *   3. Module tables           - disco_settings, lab_visit_status, disco_clients,
 *                                disco_records (CREATE IF NOT EXISTS, same DDL the
 *                                module API uses; module-owned, separate from
 *                                the shared hiv_ HIV Care tables)
 *   5. Integration tables      - patients, clientts, orders, acts, lab_results,
 *                                services (read-only check - they belong to the
 *                                core install)
 *
 * Nothing here deletes data. Table creation is one click, never automatic.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['disco'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'disco';
$hz_settings_crumb = 'DISCO Deployment';

// ---------------------------------------------------------------------------
// Database handle
// ---------------------------------------------------------------------------
$disco_err = null;
$disco_pdo = null;
try {
    require_once __DIR__ . '/../link2.php';
    $disco_pdo = (new Database())->connect();
    $disco_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    $disco_err = 'Cannot open the Medisoft database: ' . $e->getMessage();
}

// ---------------------------------------------------------------------------
// What the module needs
// ---------------------------------------------------------------------------
$DISCO_SERVICE_ID   = 24;
$DISCO_SERVICE_NAME = 'Discordant Couples Management';

$disco_files = [
    'disco/index.html'        => 'Module UI',
    'disco/api/index.php'     => 'Module API',
    'disco/includes/db.php'   => 'DB binding',
    'disco/assets/js/app.js'  => 'Module JS',
];

// Same DDL the module uses (disco/api/index.php) or that hivcare deployed.
$disco_tables = [
    'disco_settings' => [
        'label' => 'Module settings (calendar, discordant options)',
        'owner' => 'disco',
        'ddl' => "CREATE TABLE IF NOT EXISTS disco_settings (
            `key` VARCHAR(64) NOT NULL PRIMARY KEY,
            `value` TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'lab_visit_status' => [
        'label' => 'Lab visit status (pending/progress/completed/rejected)',
        'owner' => 'disco',
        'ddl' => "CREATE TABLE IF NOT EXISTS lab_visit_status (
            id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL, date DATE NOT NULL, exam_id INT NULL,
            status ENUM('pending','progress','completed','rejected') NOT NULL,
            reason VARCHAR(40) NULL, note VARCHAR(250) NULL, user_id INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY lab_vs_idx_visit (client_id,date,id), KEY lab_vs_idx_exam (client_id,date,exam_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'disco_clients' => [
        'label' => 'Discordant couples registry (module-owned; Medisoft registration stays in patients/upid_patients)',
        'owner' => 'disco',
        'ddl' => "CREATE TABLE IF NOT EXISTS disco_clients (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_code VARCHAR(50) NOT NULL,
            national_id VARCHAR(20) NULL,
            medisoft_patient_id BIGINT UNSIGNED NULL,
            openmrs_tracnet_id VARCHAR(100) NULL,
            full_name VARCHAR(255) NOT NULL,
            sex VARCHAR(10) NOT NULL,
            date_of_birth DATE NOT NULL,
            phone VARCHAR(20) NULL,
            secondary_phone VARCHAR(20) NULL,
            relative_name VARCHAR(255) NULL,
            relative_phone VARCHAR(30) NULL,
            district VARCHAR(100) NULL,
            facility VARCHAR(100) NULL,
            address VARCHAR(255) NULL,
            entry_point VARCHAR(100) NULL,
            diagnosis_date DATE NULL,
            hiv_positive_test_date DATE NULL,
            enrollment_date DATE NULL,
            art_start_date DATE NULL,
            who_stage VARCHAR(50) NULL,
            tb_status VARCHAR(100) NULL,
            pregnancy_status VARCHAR(50) NULL,
            dsdm_group VARCHAR(100) NULL,
            regimen_line VARCHAR(50) NULL,
            regimen VARCHAR(100) NULL,
            adherence VARCHAR(50) NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'active',
            next_appointment_date DATE NULL,
            last_visit_date DATE NULL,
            last_refill_date DATE NULL,
            last_viral_load INT NULL,
            last_viral_load_date DATE NULL,
            next_viral_load_date DATE NULL,
            chw VARCHAR(150) NULL,
            treatment_supporter VARCHAR(150) NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_patient_code (patient_code),
            UNIQUE KEY uq_disco_openmrs_tracnet_id (openmrs_tracnet_id),
            KEY idx_patient_fullname (full_name),
            KEY idx_patient_national_id (national_id),
            KEY idx_patient_medisoft_id (medisoft_patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'disco_records' => [
        'label' => 'Couple visit / audit records (module-owned)',
        'owner' => 'disco',
        'ddl' => "CREATE TABLE IF NOT EXISTS disco_records (
            id VARCHAR(50) NOT NULL,
            client_id BIGINT UNSIGNED NULL,
            workflow_type VARCHAR(80) NOT NULL,
            record_date DATE NOT NULL,
            status VARCHAR(30) NOT NULL,
            patient_name VARCHAR(150) NOT NULL DEFAULT '',
            summary VARCHAR(255) NOT NULL DEFAULT '',
            data_json LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_workflow_type_date (workflow_type, record_date),
            KEY idx_workflow_client (client_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
];

$disco_integration_tables = ['patients', 'clientts', 'orders', 'acts', 'lab_results', 'services'];

// Deployment freshness: features break silently when an old copy of these files
// is left on the server, so we check the deployed file for the code it must carry.
$disco_freshness = [
    'hearts360/api/locations.php' => [
        'why'     => 'District -> Province auto-fill in registration',
        'needles' => ['provinces pr', ' AS province'],
    ],
    'hearts360/api/citizen-lookup.php' => [
        'why'     => 'NIDA registry photo + dev-HIE self-signed certificate bypass',
        'needles' => ["'photo'", 'CURLOPT_SSL_VERIFYPEER'],
    ],
    'disco/assets/js/app.js' => [
        'why'     => 'National algorithm engine + rapid tests modal + autosave',
        'needles' => ['dscAlgoUpdate', 'dscT1Result', 'dscRestoreRules', 'openRapidLabModal', 'scheduleAutoSave', 'saveBlockReason'],
    ],
    'disco/api/index.php' => [
        'why'     => 'Discordant Couples Management workflow + service + worklist statuses + rapid orders',
        'needles' => ["'discordant-management'", 'dscUic', "'In lab'", 'Rapid test answered at point of care'],
    ],
    'disco/index.html' => [
        'why'     => 'Discordant Couples Management branding + rapid tests modal markup',
        'needles' => ['Discordant Couples Management', 'rapidLabModal', 'autosaveStatus'],
    ],
    'config/hie.php' => [
        'why'     => 'HIE/NIDA registry connection (UPID + citizen photo lookups)',
        'needles' => [],
        'exists_only' => true,
    ],
];

// ---------------------------------------------------------------------------
// Actions (one click, POST to self)
// ---------------------------------------------------------------------------
$disco_flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$disco_err) {
    $act = (string) ($_POST['act'] ?? '');
    try {
        if ($act === 'create_tables') {
            foreach ($disco_tables as $t => $def) { $disco_pdo->exec($def['ddl']); }
            $disco_flash = ['ok', 'Module tables are in place (CREATE IF NOT EXISTS - existing data untouched).'];
        } elseif ($act === 'register_service') {
            $holds = $disco_pdo->query("SELECT service FROM services WHERE id = " . (int) $DISCO_SERVICE_ID)->fetchColumn();
            $discoId = $disco_pdo->query("SELECT id FROM services WHERE service LIKE '%Discordant%' LIMIT 1")->fetchColumn();
            if ($discoId) {
                $disco_flash = ['ok', 'A Discordant Couples Management service already exists (id ' . (int) $discoId . ').'];
            } elseif ($holds) {
                $disco_flash = ['err', 'Service id ' . $DISCO_SERVICE_ID . ' is already used by "' . $holds . '" - decide which id DISCO takes before registering.'];
            } else {
                $disco_pdo->prepare('INSERT INTO services (id, service) VALUES (?, ?)')->execute([$DISCO_SERVICE_ID, $DISCO_SERVICE_NAME]);
                $disco_flash = ['ok', 'Registered "' . $DISCO_SERVICE_NAME . '" in services (id ' . $DISCO_SERVICE_ID . ').'];
            }
        }
    } catch (Throwable $e) {
        $disco_flash = ['err', 'Action failed: ' . $e->getMessage()];
    }
}

// ---------------------------------------------------------------------------
// Current state
// ---------------------------------------------------------------------------
$state = [
    'files' => [], 'svc' => null, 'svc_id' => null,
    'tables' => [], 'integration' => [], 'counts' => [],
    'fresh' => [], 'prov' => ['table' => false, 'linked' => 0, 'total' => 0],
];
if (!$disco_err) {
    foreach ($disco_files as $f => $lbl) { $state['files'][$f] = is_file(__DIR__ . '/../' . $f); }
    foreach ($disco_freshness as $f => $def) {
        $abs = __DIR__ . '/../' . $f;
        if (!is_file($abs)) { $state['fresh'][$f] = ['missing file']; continue; }
        if (!empty($def['exists_only'])) { $state['fresh'][$f] = []; continue; }
        $src = (string) file_get_contents($abs);
        $state['fresh'][$f] = array_values(array_filter(
            $def['needles'], fn ($needle) => strpos($src, $needle) === false
        ));
    }
    $state['svc'] = $disco_pdo->query("SELECT service FROM services WHERE id = " . (int) $DISCO_SERVICE_ID)->fetchColumn() ?: null;
    $state['svc_id'] = (int) ($disco_pdo->query("SELECT id FROM services WHERE service LIKE '%Discordant%' LIMIT 1")->fetchColumn() ?: 0);
    foreach ($disco_tables as $t => $def) {
        $state['tables'][$t] = (bool) $disco_pdo->query("SHOW TABLES LIKE " . $disco_pdo->quote($t))->fetchColumn();
        if ($state['tables'][$t]) { $state['counts'][$t] = (int) $disco_pdo->query('SELECT COUNT(*) FROM ' . $t)->fetchColumn(); }
    }
    foreach ($disco_integration_tables as $t) {
        $state['integration'][$t] = (bool) $disco_pdo->query("SHOW TABLES LIKE " . $disco_pdo->quote($t))->fetchColumn();
    }
    // Province auto-fill needs the provinces table AND districts_client.province_id populated.
    $state['prov']['table'] = (bool) $disco_pdo->query("SHOW TABLES LIKE 'provinces'")->fetchColumn();
    if ($state['prov']['table'] && (bool) $disco_pdo->query("SHOW TABLES LIKE 'districts_client'")->fetchColumn()) {
        $r = $disco_pdo->query("SELECT COUNT(*) AS total, SUM(province_id IS NOT NULL AND province_id <> 0) AS linked FROM districts_client")->fetch(PDO::FETCH_ASSOC);
        $state['prov']['total']  = (int) ($r['total'] ?? 0);
        $state['prov']['linked'] = (int) ($r['linked'] ?? 0);
    }
}
$disco_missing_tables = array_keys(array_filter($state['tables'], fn ($v) => !$v));
$disco_missing_files  = array_keys(array_filter($state['files'], fn ($v) => !$v));
$disco_missing_integ  = array_keys(array_filter($state['integration'], fn ($v) => !$v));
$disco_stale_files    = array_keys(array_filter($state['fresh'], fn ($v) => !empty($v)));
$disco_prov_ok        = $state['prov']['table'] && $state['prov']['total'] > 0 && $state['prov']['linked'] >= $state['prov']['total'];
$disco_ready = !$disco_err && !$disco_missing_files && !$disco_missing_tables && !$disco_missing_integ
    && !$disco_stale_files && $disco_prov_ok
    && ($state['svc'] === $DISCO_SERVICE_NAME || $state['svc_id'] === $DISCO_SERVICE_ID);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>DISCO Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Discordant Couples Management deployment</h1>
            <p class="hz-set-sub">The disco/ module files, its tables and the Discordant Couples Management service (<?= $DISCO_SERVICE_ID ?>), checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
            <a class="hz-btn hz-btn-sm" href="disco/deployment-guide.html" target="_blank" rel="noopener"><i class="fas fa-book"></i> Deployment guide</a>
            <a class="btn btn-sm btn-primary" href="disco/index.html" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Open Discordant Couples Management</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

          <!-- ============ status ============ -->
          <div class="card shadow mb-3">
            <div class="card-body">
              <div class="d-flex flex-wrap align-items-center justify-content-between">
                <h4 class="mb-2 mr-3"><i class="fas fa-pills text-primary"></i> DISCO programme</h4>
                <form method="post" class="mb-2">
                  <a class="btn btn-sm btn-outline-secondary" href="settings/disco_deployment.php"><i class="fas fa-sync-alt"></i> Refresh</a>
                  <?php if ($disco_missing_tables): ?>
                    <button type="submit" name="act" value="create_tables" class="btn btn-sm btn-primary"
                      onclick="return confirm('Create the missing DISCO tables? Existing data is untouched (CREATE IF NOT EXISTS).');"><i class="fas fa-database"></i> Create missing tables</button>
                  <?php endif; ?>
                  <?php if (!$state['svc_id']): ?>
                    <button type="submit" name="act" value="register_service" class="btn btn-sm btn-primary"
                      onclick="return confirm('Register &quot;<?= htmlspecialchars($DISCO_SERVICE_NAME) ?>&quot; in services (id <?= $DISCO_SERVICE_ID ?>)?');"><i class="fas fa-hospital"></i> Register service</button>
                  <?php endif; ?>
                </form>
              </div>

              <?php if ($disco_flash): ?>
                <div class="alert alert-<?= $disco_flash[0] === 'ok' ? 'success' : 'danger' ?> mb-3"><?= htmlspecialchars($disco_flash[1]) ?></div>
              <?php endif; ?>

              <?php if ($disco_err): ?>
                <div class="alert alert-danger mb-0"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($disco_err) ?></div>
              <?php else: ?>
                <div class="alert alert-<?= $disco_ready ? 'success' : 'warning' ?> mb-3">
                  <?php if ($disco_ready): ?>
                    <i class="fas fa-check-circle"></i> <strong>Ready for Discordant Couples Management.</strong> Files, service <?= $DISCO_SERVICE_ID ?> and all required tables are in place.
                  <?php else: ?>
                    <i class="fas fa-exclamation-triangle"></i> <strong>Discordant Couples Management needs attention</strong> - see the checks below.
                  <?php endif; ?>
                </div>

                <table class="table table-sm checks mb-0"><tbody>
                  <tr><td style="width:55%"><i class="fas <?= $disco_missing_files ? 'fa-times-circle text-danger' : 'fa-check-circle text-success' ?>"></i> Module files (disco/)</td>
                    <td><?= $disco_missing_files ? 'missing: ' . htmlspecialchars(implode(', ', $disco_missing_files)) : 'all ' . count($disco_files) . ' in place' ?></td></tr>
                  <tr><td><i class="fas <?= $state['svc_id'] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> Service in <code>services</code></td>
                    <td><?= $state['svc_id'] ? '&quot;' . htmlspecialchars($state['svc'] ?? $DISCO_SERVICE_NAME) . '&quot; (id ' . $state['svc_id'] . ') - reception can post clients to the Discordant Couples Management worklist' : 'not registered - use the Register service button above' ?></td></tr>
                  <?php foreach ($disco_tables as $t => $def): ?>
                    <tr><td><i class="fas <?= $state['tables'][$t] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> <code><?= $t ?></code> <small class="text-muted">- <?= htmlspecialchars($def['label']) ?></small></td>
                      <td><?= $state['tables'][$t] ? 'present &middot; ' . number_format($state['counts'][$t]) . ' row(s)' : 'missing' ?></td></tr>
                  <?php endforeach; ?>
                  <tr><td><i class="fas <?= $disco_missing_integ ? 'fa-times-circle text-danger' : 'fa-check-circle text-success' ?>"></i> Medisoft integration tables</td>
                    <td><?= $disco_missing_integ ? 'missing: ' . htmlspecialchars(implode(', ', $disco_missing_integ)) . ' - install/restore the core Medisoft tables' : htmlspecialchars(implode(', ', $disco_integration_tables)) ?></td></tr>
                  <tr><td><i class="fas <?= $disco_prov_ok ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> Provinces (district auto-fill)</td>
                    <td><?php if (!$state['prov']['table']): ?>
                      <code>provinces</code> table missing - import the Rwanda administrative seed
                    <?php elseif ($state['prov']['total'] === 0): ?>
                      <code>districts_client</code> is empty - import the Rwanda administrative seed
                    <?php elseif ($state['prov']['linked'] < $state['prov']['total']): ?>
                      <?= $state['prov']['linked'] ?>/<?= $state['prov']['total'] ?> districts have a province_id - backfill <code>districts_client.province_id</code>
                    <?php else: ?>
                      <?= $state['prov']['total'] ?> districts linked to provinces
                    <?php endif; ?></td></tr>
                  <?php foreach ($disco_freshness as $f => $def): $miss = $state['fresh'][$f] ?? ['not checked']; ?>
                    <tr><td><i class="fas <?= empty($miss) ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-warning' ?>"></i> <code><?= $f ?></code> <small class="text-muted">- <?= htmlspecialchars($def['why']) ?></small></td>
                      <td><?= empty($miss) ? 'deployed file is current' : ('stale: missing ' . htmlspecialchars(implode(', ', $miss))) ?></td></tr>
                  <?php endforeach; ?>
                </tbody></table>
              <?php endif; ?>
            </div>
          </div>

          <!-- ============ how to configure ============ -->
          <div class="card shadow mb-3">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-list-ol"></i> Configuration instructions</h5></div>
            <div class="card-body">
              <ol class="mb-0 pl-3" style="font-size:13px;line-height:1.9;">
                <li><strong>Module files</strong> - copy <code>disco/</code> into the Medisoft root (all files must show present above).</li>
                <li><strong>Service</strong> - register <em><?= htmlspecialchars($DISCO_SERVICE_NAME) ?></em> in <code>services</code> (id <?= $DISCO_SERVICE_ID ?>). This is what makes reception able to post a client to the Discordant Couples Management worklist and what lab orders/worklist tickets are tagged with.</li>
                <li><strong>Tables</strong> - <em>Create missing tables</em> above. <code>disco_settings</code>, <code>lab_visit_status</code>, <code>disco_clients</code> and <code>disco_records</code> belong to this module; Medisoft registration stays in the shared <code>patients</code> / <code>upid_patients</code> / <code>clientts</code> tables.</li>
                <li><strong>Working calendar</strong> - in the module: Admin &rarr; working days, holidays and off periods; these drive the suggested next-visit dates.</li>
                <li><strong>DISCO options</strong> - Admin &rarr; module options: add custom options there (min age, female-only, follow-up interval).</li>
                <li><strong>Laboratory</strong> - lab requests post into the shared <code>orders</code>/<code>lab_results</code> flow as service <?= $DISCO_SERVICE_ID ?>; results answered by the laboratory come back into the visit.</li>
                <li><strong>Pharmacy</strong> - prescribing uses the Medisoft pharmacy queue, restricted to the Discordant Couples Management service.</li>
                <li><strong>HIV-positive referrals</strong> - seroconversion exits post the client to the HIV Care (ARV) enrollment queue.</li>
              </ol>
            </div>
          </div>

          <!-- ============ advanced ============ -->
          <div class="card shadow mb-3">
            <div class="card-body adv">
              <details>
                <summary>Advanced (for technicians)</summary>
                <p class="small text-muted mt-2 mb-2">
                  Module API: <code>disco/api/index.php?route=…</code> &middot;
                  records carry <code>workflow_type = 'discordant-management'</code> in <code>disco_records</code> &middot;
                  DISCO clients live in <code>disco_clients</code> with <code>entry_point = 'Discordant'</code> and codes <code>MS-&lt;medisoft id&gt;</code> / <code>Discordant-…</code> &middot;
                  settings are JSON in <code>disco_settings</code> (workDays, disabledHolidays, extraHolidays, offPeriods, options).
                </p>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="disco/api/index.php?route=settings">Settings (JSON)</a>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="disco/api/index.php?route=stats">Stats (JSON)</a>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="disco/api/index.php?route=clients">Clients (JSON)</a>
              </details>
            </div>
          </div>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
