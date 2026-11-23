<?php
/**
 * settings/kpop_deployment.php - KPOP Management (service 25) deployment.
 *
 * Modelled on nutrition_deployment.php but self-contained: the kpop module has
 * no deploy API of its own, so checks and fixes run right here against the
 * Medisoft database (link2.php).
 *
 * What it verifies / fixes:
 *   1. Module files            - kpop/index.html, kpop/api/index.php,
 *                                kpop/includes/db.php, kpop/assets/js/app.js
 *   2. Service row             - `services` id 25 'Key Population (KPOP) Services' (registers it
 *                                on demand; refuses when id 25 is taken by
 *                                another service)
 *   3. Module tables           - kpop_settings, lab_visit_status, kpop_clients,
 *                                kpop_records (CREATE IF NOT EXISTS, same DDL the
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
$hz_schema_modules = ['kpop'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'kpop';
$hz_settings_crumb = 'KPOP Deployment';

// ---------------------------------------------------------------------------
// Database handle
// ---------------------------------------------------------------------------
$kpop_err = null;
$kpop_pdo = null;
try {
    require_once __DIR__ . '/../link2.php';
    $kpop_pdo = (new Database())->connect();
    $kpop_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    $kpop_err = 'Cannot open the Medisoft database: ' . $e->getMessage();
}

// ---------------------------------------------------------------------------
// What the module needs
// ---------------------------------------------------------------------------
$KPOP_SERVICE_ID   = 25;
$KPOP_SERVICE_NAME = 'Key Population (KPOP) Services';

$kpop_files = [
    'kpop/index.html'        => 'Module UI',
    'kpop/api/index.php'     => 'Module API',
    'kpop/includes/db.php'   => 'DB binding',
    'kpop/assets/js/app.js'  => 'Module JS',
];

// Same DDL the module uses (kpop/api/index.php) or that hivcare deployed.
$kpop_tables = [
    'kpop_settings' => [
        'label' => 'Module settings (calendar, KPOP options)',
        'owner' => 'kpop',
        'ddl' => "CREATE TABLE IF NOT EXISTS kpop_settings (
            `key` VARCHAR(64) NOT NULL PRIMARY KEY,
            `value` TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'lab_visit_status' => [
        'label' => 'Lab visit status (pending/progress/completed/rejected)',
        'owner' => 'kpop',
        'ddl' => "CREATE TABLE IF NOT EXISTS lab_visit_status (
            id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL, date DATE NOT NULL, exam_id INT NULL,
            status ENUM('pending','progress','completed','rejected') NOT NULL,
            reason VARCHAR(40) NULL, note VARCHAR(250) NULL, user_id INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY lab_vs_idx_visit (client_id,date,id), KEY lab_vs_idx_exam (client_id,date,exam_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'kpop_clients' => [
        'label' => 'Key population registry (module-owned; Medisoft registration stays in patients/upid_patients)',
        'owner' => 'kpop',
        'ddl' => "CREATE TABLE IF NOT EXISTS kpop_clients (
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
            UNIQUE KEY uq_kpop_openmrs_tracnet_id (openmrs_tracnet_id),
            KEY idx_patient_fullname (full_name),
            KEY idx_patient_national_id (national_id),
            KEY idx_patient_medisoft_id (medisoft_patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'kpop_records' => [
        'label' => 'KPOP visit / audit records (module-owned)',
        'owner' => 'kpop',
        'ddl' => "CREATE TABLE IF NOT EXISTS kpop_records (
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

$kpop_integration_tables = ['patients', 'clientts', 'orders', 'acts', 'lab_results', 'services'];

// Deployment freshness: features break silently when an old copy of these files
// is left on the server, so we check the deployed file for the code it must carry.
$kpop_freshness = [
    'hearts360/api/locations.php' => [
        'why'     => 'District -> Province auto-fill in registration',
        'needles' => ['provinces pr', ' AS province'],
    ],
    'hearts360/api/citizen-lookup.php' => [
        'why'     => 'NIDA registry photo + dev-HIE self-signed certificate bypass',
        'needles' => ["'photo'", 'CURLOPT_SSL_VERIFYPEER'],
    ],
    'kpop/assets/js/app.js' => [
        'why'     => 'National algorithm engine + rapid tests modal + autosave',
        'needles' => ['kpAlgoUpdate', 'kpT1Result', 'kpRestoreRules', 'openRapidLabModal', 'scheduleAutoSave', 'saveBlockReason'],
    ],
    'kpop/api/index.php' => [
        'why'     => 'KPOP Management workflow + service + worklist statuses + rapid orders',
        'needles' => ["'kpop-management'", 'kpUic', "'In lab'", 'Rapid test answered at point of care'],
    ],
    'kpop/index.html' => [
        'why'     => 'KPOP Management branding + rapid tests modal markup',
        'needles' => ['Key Population', 'rapidLabModal', 'autosaveStatus'],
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
$kpop_flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$kpop_err) {
    $act = (string) ($_POST['act'] ?? '');
    try {
        if ($act === 'create_tables') {
            foreach ($kpop_tables as $t => $def) { $kpop_pdo->exec($def['ddl']); }
            $kpop_flash = ['ok', 'Module tables are in place (CREATE IF NOT EXISTS - existing data untouched).'];
        } elseif ($act === 'register_service') {
            $holds = $kpop_pdo->query("SELECT service FROM services WHERE id = " . (int) $KPOP_SERVICE_ID)->fetchColumn();
            $kpopId = $kpop_pdo->query("SELECT id FROM services WHERE service LIKE '%Key Population%' LIMIT 1")->fetchColumn();
            if ($kpopId) {
                $kpop_flash = ['ok', 'A KPOP Management service already exists (id ' . (int) $kpopId . ').'];
            } elseif ($holds) {
                $kpop_flash = ['err', 'Service id ' . $KPOP_SERVICE_ID . ' is already used by "' . $holds . '" - decide which id KPOP takes before registering.'];
            } else {
                $kpop_pdo->prepare('INSERT INTO services (id, service) VALUES (?, ?)')->execute([$KPOP_SERVICE_ID, $KPOP_SERVICE_NAME]);
                $kpop_flash = ['ok', 'Registered "' . $KPOP_SERVICE_NAME . '" in services (id ' . $KPOP_SERVICE_ID . ').'];
            }
        }
    } catch (Throwable $e) {
        $kpop_flash = ['err', 'Action failed: ' . $e->getMessage()];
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
if (!$kpop_err) {
    foreach ($kpop_files as $f => $lbl) { $state['files'][$f] = is_file(__DIR__ . '/../' . $f); }
    foreach ($kpop_freshness as $f => $def) {
        $abs = __DIR__ . '/../' . $f;
        if (!is_file($abs)) { $state['fresh'][$f] = ['missing file']; continue; }
        if (!empty($def['exists_only'])) { $state['fresh'][$f] = []; continue; }
        $src = (string) file_get_contents($abs);
        $state['fresh'][$f] = array_values(array_filter(
            $def['needles'], fn ($needle) => strpos($src, $needle) === false
        ));
    }
    $state['svc'] = $kpop_pdo->query("SELECT service FROM services WHERE id = " . (int) $KPOP_SERVICE_ID)->fetchColumn() ?: null;
    $state['svc_id'] = (int) ($kpop_pdo->query("SELECT id FROM services WHERE service LIKE '%Key Population%' LIMIT 1")->fetchColumn() ?: 0);
    foreach ($kpop_tables as $t => $def) {
        $state['tables'][$t] = (bool) $kpop_pdo->query("SHOW TABLES LIKE " . $kpop_pdo->quote($t))->fetchColumn();
        if ($state['tables'][$t]) { $state['counts'][$t] = (int) $kpop_pdo->query('SELECT COUNT(*) FROM ' . $t)->fetchColumn(); }
    }
    foreach ($kpop_integration_tables as $t) {
        $state['integration'][$t] = (bool) $kpop_pdo->query("SHOW TABLES LIKE " . $kpop_pdo->quote($t))->fetchColumn();
    }
    // Province auto-fill needs the provinces table AND districts_client.province_id populated.
    $state['prov']['table'] = (bool) $kpop_pdo->query("SHOW TABLES LIKE 'provinces'")->fetchColumn();
    if ($state['prov']['table'] && (bool) $kpop_pdo->query("SHOW TABLES LIKE 'districts_client'")->fetchColumn()) {
        $r = $kpop_pdo->query("SELECT COUNT(*) AS total, SUM(province_id IS NOT NULL AND province_id <> 0) AS linked FROM districts_client")->fetch(PDO::FETCH_ASSOC);
        $state['prov']['total']  = (int) ($r['total'] ?? 0);
        $state['prov']['linked'] = (int) ($r['linked'] ?? 0);
    }
}
$kpop_missing_tables = array_keys(array_filter($state['tables'], fn ($v) => !$v));
$kpop_missing_files  = array_keys(array_filter($state['files'], fn ($v) => !$v));
$kpop_missing_integ  = array_keys(array_filter($state['integration'], fn ($v) => !$v));
$kpop_stale_files    = array_keys(array_filter($state['fresh'], fn ($v) => !empty($v)));
$kpop_prov_ok        = $state['prov']['table'] && $state['prov']['total'] > 0 && $state['prov']['linked'] >= $state['prov']['total'];
$kpop_ready = !$kpop_err && !$kpop_missing_files && !$kpop_missing_tables && !$kpop_missing_integ
    && !$kpop_stale_files && $kpop_prov_ok
    && ($state['svc'] === $KPOP_SERVICE_NAME || $state['svc_id'] === $KPOP_SERVICE_ID);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>KPOP Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">KPOP Management deployment</h1>
            <p class="hz-set-sub">The kpop/ module files, its tables and the KPOP Management service (<?= $KPOP_SERVICE_ID ?>), checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
            <a class="hz-btn hz-btn-sm" href="kpop/deployment-guide.html" target="_blank" rel="noopener"><i class="fas fa-book"></i> Deployment guide</a>
            <a class="btn btn-sm btn-primary" href="kpop/index.html" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Open KPOP Management</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

          <!-- ============ status ============ -->
          <div class="card shadow mb-3">
            <div class="card-body">
              <div class="d-flex flex-wrap align-items-center justify-content-between">
                <h4 class="mb-2 mr-3"><i class="fas fa-pills text-primary"></i> KPOP programme</h4>
                <form method="post" class="mb-2">
                  <a class="btn btn-sm btn-outline-secondary" href="settings/kpop_deployment.php"><i class="fas fa-sync-alt"></i> Refresh</a>
                  <?php if ($kpop_missing_tables): ?>
                    <button type="submit" name="act" value="create_tables" class="btn btn-sm btn-primary"
                      onclick="return confirm('Create the missing KPOP tables? Existing data is untouched (CREATE IF NOT EXISTS).');"><i class="fas fa-database"></i> Create missing tables</button>
                  <?php endif; ?>
                  <?php if (!$state['svc_id']): ?>
                    <button type="submit" name="act" value="register_service" class="btn btn-sm btn-primary"
                      onclick="return confirm('Register &quot;<?= htmlspecialchars($KPOP_SERVICE_NAME) ?>&quot; in services (id <?= $KPOP_SERVICE_ID ?>)?');"><i class="fas fa-hospital"></i> Register service</button>
                  <?php endif; ?>
                </form>
              </div>

              <?php if ($kpop_flash): ?>
                <div class="alert alert-<?= $kpop_flash[0] === 'ok' ? 'success' : 'danger' ?> mb-3"><?= htmlspecialchars($kpop_flash[1]) ?></div>
              <?php endif; ?>

              <?php if ($kpop_err): ?>
                <div class="alert alert-danger mb-0"><i class="fas fa-times-circle"></i> <?= htmlspecialchars($kpop_err) ?></div>
              <?php else: ?>
                <div class="alert alert-<?= $kpop_ready ? 'success' : 'warning' ?> mb-3">
                  <?php if ($kpop_ready): ?>
                    <i class="fas fa-check-circle"></i> <strong>Ready for KPOP Management.</strong> Files, service <?= $KPOP_SERVICE_ID ?> and all required tables are in place.
                  <?php else: ?>
                    <i class="fas fa-exclamation-triangle"></i> <strong>KPOP Management needs attention</strong> - see the checks below.
                  <?php endif; ?>
                </div>

                <table class="table table-sm checks mb-0"><tbody>
                  <tr><td style="width:55%"><i class="fas <?= $kpop_missing_files ? 'fa-times-circle text-danger' : 'fa-check-circle text-success' ?>"></i> Module files (kpop/)</td>
                    <td><?= $kpop_missing_files ? 'missing: ' . htmlspecialchars(implode(', ', $kpop_missing_files)) : 'all ' . count($kpop_files) . ' in place' ?></td></tr>
                  <tr><td><i class="fas <?= $state['svc_id'] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> Service in <code>services</code></td>
                    <td><?= $state['svc_id'] ? '&quot;' . htmlspecialchars($state['svc'] ?? $KPOP_SERVICE_NAME) . '&quot; (id ' . $state['svc_id'] . ') - reception can post clients to the KPOP Management worklist' : 'not registered - use the Register service button above' ?></td></tr>
                  <?php foreach ($kpop_tables as $t => $def): ?>
                    <tr><td><i class="fas <?= $state['tables'][$t] ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> <code><?= $t ?></code> <small class="text-muted">- <?= htmlspecialchars($def['label']) ?></small></td>
                      <td><?= $state['tables'][$t] ? 'present &middot; ' . number_format($state['counts'][$t]) . ' row(s)' : 'missing' ?></td></tr>
                  <?php endforeach; ?>
                  <tr><td><i class="fas <?= $kpop_missing_integ ? 'fa-times-circle text-danger' : 'fa-check-circle text-success' ?>"></i> Medisoft integration tables</td>
                    <td><?= $kpop_missing_integ ? 'missing: ' . htmlspecialchars(implode(', ', $kpop_missing_integ)) . ' - install/restore the core Medisoft tables' : htmlspecialchars(implode(', ', $kpop_integration_tables)) ?></td></tr>
                  <tr><td><i class="fas <?= $kpop_prov_ok ? 'fa-check-circle text-success' : 'fa-times-circle text-danger' ?>"></i> Provinces (district auto-fill)</td>
                    <td><?php if (!$state['prov']['table']): ?>
                      <code>provinces</code> table missing - import the Rwanda administrative seed
                    <?php elseif ($state['prov']['total'] === 0): ?>
                      <code>districts_client</code> is empty - import the Rwanda administrative seed
                    <?php elseif ($state['prov']['linked'] < $state['prov']['total']): ?>
                      <?= $state['prov']['linked'] ?>/<?= $state['prov']['total'] ?> districts have a province_id - backfill <code>districts_client.province_id</code>
                    <?php else: ?>
                      <?= $state['prov']['total'] ?> districts linked to provinces
                    <?php endif; ?></td></tr>
                  <?php foreach ($kpop_freshness as $f => $def): $miss = $state['fresh'][$f] ?? ['not checked']; ?>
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
                <li><strong>Module files</strong> - copy <code>kpop/</code> into the Medisoft root (all files must show present above).</li>
                <li><strong>Service</strong> - register <em><?= htmlspecialchars($KPOP_SERVICE_NAME) ?></em> in <code>services</code> (id <?= $KPOP_SERVICE_ID ?>). This is what makes reception able to post a client to the KPOP Management worklist and what lab orders/worklist tickets are tagged with.</li>
                <li><strong>Tables</strong> - <em>Create missing tables</em> above. <code>kpop_settings</code>, <code>lab_visit_status</code>, <code>kpop_clients</code> and <code>kpop_records</code> belong to this module; Medisoft registration stays in the shared <code>patients</code> / <code>upid_patients</code> / <code>clientts</code> tables.</li>
                <li><strong>Working calendar</strong> - in the module: Admin &rarr; working days, holidays and off periods; these drive the suggested next-visit dates.</li>
                <li><strong>KPOP options</strong> - Admin &rarr; module options: add custom options there (min age, female-only, follow-up interval).</li>
                <li><strong>Laboratory</strong> - lab requests post into the shared <code>orders</code>/<code>lab_results</code> flow as service <?= $KPOP_SERVICE_ID ?>; results answered by the laboratory come back into the visit.</li>
                <li><strong>Pharmacy</strong> - prescribing uses the Medisoft pharmacy queue, restricted to the KPOP Management service.</li>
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
                  Module API: <code>kpop/api/index.php?route=…</code> &middot;
                  records carry <code>workflow_type = 'kpop-management'</code> in <code>kpop_records</code> &middot;
                  KPOP clients live in <code>kpop_clients</code> with <code>entry_point = 'KPOP'</code> and codes <code>MS-&lt;medisoft id&gt;</code> / <code>KPOP-…</code> &middot;
                  settings are JSON in <code>kpop_settings</code> (workDays, disabledHolidays, extraHolidays, offPeriods, options).
                </p>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="kpop/api/index.php?route=settings">Settings (JSON)</a>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="kpop/api/index.php?route=stats">Stats (JSON)</a>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="kpop/api/index.php?route=clients">Clients (JSON)</a>
              </details>
            </div>
          </div>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
