<?php
/* =============================================================================
   transfert/deploy/summary.php - READ-ONLY one-screen summary for
   settings/etransfer_deployment.php (E-transfer Deployment), added 2026-09-25.
   Same idea as hearts360/db/summary.php and fp/db/summary.php.
   -----------------------------------------------------------------------------
   Follows docs/RHIE_TRANSFER_WORKFLOW.md:
     - the migrations under db/migrations/ (2026_09_01 ... 2026_09_06 sync tracking, plus 2026_10_30 receiving service):
       every column / table each one adds is read FROM THE SQL FILE ITSELF and
       checked in this database, so a changed migration needs no change here;
     - db_checkup: an explicit list of every Medisoft + transfer table/column the
       upload path reads (referral, encounter_main, patients, clinical tables, …);
     - the code files the guide lists for a site deploy;
     - data readiness: referrals without a transfer_id, clinical staff without
       an RHIE licence, FULL_E_TRANSFER encounters uploaded / pending / error;
     - the systemd units and /etc/rhie/rhie.env on Linux.
   ONE state for the page:
     ready    every migration is in place
     migrate  something a migration adds is missing -> migrate.php (automatic)
     blocked  a base table (referral, users, encounter_main) is missing
   Changes nothing.
   Access: this machine, or a Medisoft session whose post is admin / titulaire.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('{"ok":false,"error":"Local access or an admin session is required."}'); }
session_write_close();

$ROOT = realpath(__DIR__ . '/../..');

/** Every column / table a migration file adds, read from its SQL. */
function et_migration_objects(string $file): array
{
    $sql = (string) file_get_contents($file);
    $cols = []; $tables = [];
    if (preg_match_all("/table_name\s*=\s*'(\w+)'\s+AND\s+column_name\s*=\s*'(\w+)'/i", $sql, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) { $cols[$x[1] . '.' . $x[2]] = [$x[1], $x[2]]; }
    }
    if (preg_match_all('/CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?(\w+)`?/i', $sql, $m)) {
        foreach ($m[1] as $t) { $tables[$t] = true; }
    }
    return ['columns' => array_values($cols), 'tables' => array_keys($tables)];
}

try {
    require_once $ROOT . '/link.php';          /* DB_NAME + $dbh (PDO) */
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    /* what is in the database */
    $tablesHere = array_flip($dbh->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));

    /* Explicit checklist of every table / column e-transfer needs to run. */
    $requiredTables = [
        'referral' => 'Outbound transfer form',
        'referral_feedback' => 'Receiving-facility feedback',
        'referral_feedback_treatment' => 'Feedback treatment lines',
        'rhie_upload_sync_log' => 'Upload Manager sync audit log',
        'encounter_main' => 'VISIT + FULL_E_TRANSFER staging',
        'upid_patients' => 'Client registry / UPID',
        'patients' => 'Patient demographics',
        'users' => 'Staff RHIE licence / doctor-details',
        'clientts' => 'Same-day visit / care setting',
        'address' => 'Sending facility (address_id=1)',
        'reference_hospital' => 'Receiving hospital list',
        'reference_reasons' => 'Referral reason list',
        'services' => 'Care setting / service names',
        'diag_client' => 'Same-day diagnosis',
        'diags' => 'Diagnosis catalogue',
        'vital_sign' => 'Same-day vitals / complaints',
    ];
    $requiredColumns = [
        'referral' => [
            'id', 'client_id', 'referral_date', 'deleted', 'reference_hospital_id', 'referral_reason_id',
            'caregiver_id', 'service_type', 'receiving_service', 'rhie_transfer_type', 'transfer_id', 'qr_code',
            'transport_type', 'ambulance_source', 'provider_facility_id', 'private_provider_name', 'provider_phone',
            'parent_referral_id', 'transport_required', 'ambulance_id', 'vehicle_registration', 'transport_comments',
            'recorded_by',
        ],
        'referral_feedback' => [
            'id', 'referral_id', 'final_diagnosis', 'treatment_given', 'outcome', 'recommendation',
            'comments', 'follow_up_date', 'referred_back_facility_id', 'deleted',
        ],
        'referral_feedback_treatment' => ['id', 'referral_feedback_id', 'treatment_type', 'description', 'sort_order'],
        'rhie_upload_sync_log' => [
            'id', 'encount_id', 'resource_type', 'sync_action', 'http_status', 'success',
            'content_hash', 'error_message', 'client_id', 'transfer_id', 'created_at',
        ],
        'encounter_main' => [
            'encount_id', 'type', 'client_id', 'date', 'time', 'upid',
            'rhie_status', 'rhie_uploaded_at', 'rhie_content_hash', 'rhie_needs_resync',
            'rhie_last_error', 'rhie_last_http_status', 'rhie_last_sync_action', 'rhie_last_attempt_at',
        ],
        'upid_patients' => ['patient_id', 'upid', 'status'],
        'patients' => ['patient_id', 'beneficiary', 'district', 'sector', 'cellule', 'village', 'insurance_id'],
        'users' => ['id', 'contact', 'license_number', 'qualification_code', 'specialty_code', 'email', 'gender', 'post'],
        'clientts' => ['client_id', 'date', 'service_id'],
        'address' => ['address_id'],
        'reference_hospital' => ['id'],
        'reference_reasons' => ['id'],
        'services' => ['id'],
        'diag_client' => ['id', 'client_id', 'diag_id', 'date'],
        'diags' => ['id'],
        'vital_sign' => ['vital_sign_id', 'patient_id', 'date', 'vital_id', 'value'],
    ];
    $checkupTableNames = array_keys($requiredTables);
    $inList = "'" . implode("','", array_map('addslashes', $checkupTableNames)) . "'";
    $colsHere = [];
    foreach ($dbh->query("SELECT table_name t, column_name c FROM information_schema.columns
                           WHERE table_schema = DATABASE() AND table_name IN ($inList)")->fetchAll(PDO::FETCH_NUM) as [$t, $c]) {
        $colsHere[$t . '.' . $c] = true;
    }

    $dbCheckupTables = [];
    $dbCheckupMissingTables = [];
    foreach ($requiredTables as $table => $why) {
        $ok = isset($tablesHere[$table]);
        if (!$ok) {
            $dbCheckupMissingTables[] = $table;
        }
        $dbCheckupTables[] = [
            'table' => $table,
            'present' => $ok,
            'why' => $why,
            'fixable' => in_array($table, ['referral_feedback', 'referral_feedback_treatment', 'rhie_upload_sync_log'], true),
        ];
    }

    /* Columns the transfer migrations know how to add (used for Fix buttons). */
    $migratableColKeys = [];
    foreach (array_merge(
        glob($ROOT . '/db/migrations/2026_09_*.sql') ?: [],
        glob($ROOT . '/db/migrations/2026_10_30_referral_receiving_service.sql') ?: []
    ) as $f) {
        foreach (et_migration_objects($f)['columns'] as $x) {
            $migratableColKeys[$x[0] . '.' . $x[1]] = true;
        }
    }

    $dbCheckupColumns = [];
    $dbCheckupMissingColumns = [];
    foreach ($requiredColumns as $table => $cols) {
        foreach ($cols as $col) {
            $key = $table . '.' . $col;
            $ok = isset($colsHere[$key]);
            if (!$ok) {
                $dbCheckupMissingColumns[] = $key;
            }
            $dbCheckupColumns[] = [
                'table' => $table,
                'column' => $col,
                'key' => $key,
                'present' => $ok,
                'table_present' => isset($tablesHere[$table]),
                'fixable' => isset($migratableColKeys[$key]),
            ];
        }
    }
    $dbCheckup = [
        'tables' => [
            'expected' => count($requiredTables),
            'present' => count($requiredTables) - count($dbCheckupMissingTables),
            'missing' => $dbCheckupMissingTables,
            'items' => $dbCheckupTables,
        ],
        'columns' => [
            'expected' => count($dbCheckupColumns),
            'present' => count($dbCheckupColumns) - count($dbCheckupMissingColumns),
            'missing' => $dbCheckupMissingColumns,
            'items' => $dbCheckupColumns,
        ],
        'ok' => !$dbCheckupMissingTables && !$dbCheckupMissingColumns,
    ];

    /* the migrations, in file order */
    $migs = []; $missCols = []; $missTables = []; $expTables = [];
    foreach (array_merge(
        glob($ROOT . '/db/migrations/2026_09_*.sql') ?: [],
        glob($ROOT . '/db/migrations/2026_10_30_referral_receiving_service.sql') ?: []
    ) as $f) {
        $o = et_migration_objects($f);
        $mc = array_values(array_filter($o['columns'], fn($x) => !isset($colsHere[$x[0] . '.' . $x[1]])));
        $mt = array_values(array_filter($o['tables'], fn($t) => !isset($tablesHere[$t])));
        $migs[] = ['file' => basename($f), 'columns' => count($o['columns']), 'tables' => $o['tables'],
                   'missing' => array_merge(array_map(fn($x) => $x[0] . '.' . $x[1], $mc), $mt), 'done' => !$mc && !$mt];
        foreach ($mc as $x) { $missCols[$x[0] . '.' . $x[1]] = true; }
        foreach ($mt as $t) { $missTables[$t] = true; }
        foreach ($o['tables'] as $t) { $expTables[$t] = true; }
    }

    /* base tables the migrations alter / e-transfer reads (not created by transfer SQL) */
    $base = ['referral', 'users', 'encounter_main', 'upid_patients', 'patients', 'clientts', 'address', 'reference_hospital', 'reference_reasons', 'services'];
    $missingBase = array_values(array_filter($base, fn($t) => !isset($tablesHere[$t])));

    /* code files the guide lists for a site deploy */
    $files = [
        'transfert/referral.php', 'transfert/js/referral.js', 'transfert/controllers/ReferralController.php',
        'transfert/models/ReferralModel.php', 'transfert/models/ReferralFeedbackModel.php', 'transfert/transfers_dashboard.php',
        'transfert/api/save_referral_feedback.php', 'transfert/api/get_referral_for_feedback.php',
        'transfert/api/collect_transfer_id.php', 'transfert/api/collect_all_transfer_ids.php',
        'rhie-local/config/full_transfer.php', 'rhie-local/config/services.php',
        'rhie-local/lib/RhieTransferCodeMaps.php', 'rhie-local/lib/RhieTransferIdHelper.php',
        'rhie-local/lib/RhieTransferUploadPolicy.php', 'rhie-local/lib/RhieExternalTransferFormView.php',
        'rhie-local/lib/RhieFullTransferPayloadBuilder.php', 'rhie-local/lib/RhieFullTransferFormatter.php', 'rhie-local/lib/RhieFullTransferValidator.php', 'rhie-local/lib/RhieHieClient.php',
        'rhie-local/models/GetFullTransferEncounterModel.php', 'rhie-local/models/FullTransferEncounterUploadModel.php', 'rhie-local/models/UploadManagerModel.php',
        'rhie-local/controllers/UploadFullTransferEncounterController.php', 'rhie-local/controllers/UploadManagerController.php',
        'rhie-local/services/RealtimeTransferService.php',
        'rhie-local/batches/master_batch.php', 'rhie-local/batches/upload_full_transfer_encounters_batch.php',
        'rhie-local/upload-manager.php', 'rhie-local/api/upload_manager_api.php',
        'rhie-local/assets/css/upload-manager.css', 'rhie-local/assets/js/upload-manager.js',
        'rhie-local/scripts/test_transfer_details_payload.php', 'rhie-local/scripts/audit_full_transfer_business_values.php',
        'rhie-local/scripts/verify_transfer_independence.php',
        'transfert/js/transfers-dashboard.js', 'app/views/forms/fetch_citizen.php', 'app/views/js/registration.js',
        'transfert/deploy/setup.php', 'rhie-local/deploy/setup-etransfer.sh',
        'transfert/config/receiving_services.php',
        'db/migrations/2026_10_30_referral_receiving_service.sql',
        'config/hie.php',
        'rhie-local/deploy/enable-boot.sh', 'rhie-local/deploy/boot-units.sh',
        'rhie-local/config/boot-services.txt', 'rhie-local/systemd/medisoft-lampp.service',
        'hearts360/index.html',
        '.env.example',
        'usercontrolx.php', 'applications1x.php',
    ];
    $missingFiles = array_values(array_filter($files, fn($f) => !is_file($ROOT . '/' . $f)));
    $appSrc = is_file($ROOT . '/applications1x.php') ? (string) file_get_contents($ROOT . '/applications1x.php') : '';

    /* data readiness */
    $data = [];
    $q = function (string $sql) use ($dbh) { try { return (int) $dbh->query($sql)->fetchColumn(); } catch (Throwable $e) { return null; } };
    if (isset($tablesHere['referral'])) {
        $del = isset($colsHere['referral.deleted']) ? ' WHERE deleted = 0' : '';
        $data['referrals'] = $q("SELECT COUNT(*) FROM referral$del");
        if (isset($colsHere['referral.transfer_id'])) {
            $data['no_transfer_id'] = $q("SELECT COUNT(*) FROM referral WHERE (transfer_id IS NULL OR transfer_id = '')" . ($del ? ' AND deleted = 0' : ''));
        }
        if (isset($colsHere['referral.rhie_transfer_type'])) {
            $data['counter_referrals'] = $q("SELECT COUNT(*) FROM referral WHERE rhie_transfer_type = 3" . ($del ? ' AND deleted = 0' : ''));
        }
    }
    if (isset($tablesHere['referral_feedback'])) { $data['feedback'] = $q('SELECT COUNT(*) FROM referral_feedback'); }
    if (isset($colsHere['users.license_number'])) {
        $data['clinicians'] = $q("SELECT COUNT(*) FROM users WHERE LOWER(post) IN ('doctor','nurse','midwife','dentist')");
        $data['clinicians_no_licence'] = $q("SELECT COUNT(*) FROM users WHERE LOWER(post) IN ('doctor','nurse','midwife','dentist')
                                              AND (license_number IS NULL OR TRIM(license_number) = '')");
    }
    if (isset($tablesHere['encounter_main'])) {
        foreach ($dbh->query("SELECT rhie_status s, COUNT(*) n FROM encounter_main WHERE type = 'FULL_E_TRANSFER' GROUP BY rhie_status")->fetchAll() as $r) {
            $k = ['1' => 'uploaded', '2' => 'pending', '3' => 'error'][(string) $r['s']] ?? 'other';
            $data['hie'][$k] = ($data['hie'][$k] ?? 0) + (int) $r['n'];
        }
        $data['hie'] = ($data['hie'] ?? []) + ['uploaded' => 0, 'pending' => 0, 'error' => 0];
        if (isset($colsHere['encounter_main.rhie_needs_resync'])) {
            $data['hie']['needs_resync'] = $q("SELECT COUNT(*) FROM encounter_main WHERE type = 'FULL_E_TRANSFER' AND rhie_needs_resync = 1");
        }
    }

    /* Transfer upload policy — project .env + full_transfer.php */
    require_once $ROOT . '/rhie-local/lib/RhieTransferUploadPolicy.php';
    $ftCfg = require $ROOT . '/rhie-local/config/full_transfer.php';
    $envPath = $ROOT . '/.env';
    $envText = is_readable($envPath) ? (string) file_get_contents($envPath) : '';
    $envHasRequireVisit = (bool) preg_match('/^\s*RHIE_TRANSFER_REQUIRE_VISIT\s*=/m', $envText);
    $envRequireVisitZero = (bool) preg_match('/^\s*RHIE_TRANSFER_REQUIRE_VISIT\s*=\s*0\b/m', $envText);
    $envHasPartOf = (bool) preg_match('/^\s*RHIE_TRANSFER_INCLUDE_PARTOF\s*=/m', $envText);
    $transferPolicy = [
        'mode' => RhieTransferUploadPolicy::modeLabel(),
        'require_visit' => RhieTransferUploadPolicy::requireVisitForUpload(),
        'include_partof' => RhieTransferUploadPolicy::includePartOfInPayload(),
        'independent' => !RhieTransferUploadPolicy::requireVisitForUpload(),
        'config_require_visit' => (bool) ($ftCfg['require_visit_for_upload'] ?? true),
        'config_include_partof' => (bool) ($ftCfg['include_partof_in_payload'] ?? true),
        'project_env' => is_file($envPath),
        'env_has_require_visit' => $envHasRequireVisit,
        'env_independent' => $envRequireVisitZero || (!$envHasRequireVisit && empty($ftCfg['require_visit_for_upload'])),
        'env_has_partof' => $envHasPartOf,
    ];

    $hieSrc = is_file($ROOT . '/config/hie.php') ? (string) file_get_contents($ROOT . '/config/hie.php') : '';
    $heartsSrc = is_file($ROOT . '/hearts360/index.html') ? (string) file_get_contents($ROOT . '/hearts360/index.html') : '';
    $referralSrc = is_file($ROOT . '/transfert/referral.php') ? (string) file_get_contents($ROOT . '/transfert/referral.php') : '';
    $config = [
        'hie_credentials' => (bool) preg_match('/\$hie_url\s*=\s*[\'"]https?:\/\//', $hieSrc)
            && (bool) preg_match('/\$hie_username\s*=\s*[\'"][^\'"]+/', $hieSrc)
            && (bool) preg_match('/\$hie_password\s*=\s*[\'"][^\'"]+/', $hieSrc),
        'env_require_visit_off' => $envRequireVisitZero,
        'env_partof_on' => (bool) preg_match('/^\s*RHIE_TRANSFER_INCLUDE_PARTOF\s*=\s*(1|true)\b/mi', $envText),
        'full_transfer_independent' => empty($ftCfg['require_visit_for_upload']),
        'full_transfer_partof' => !empty($ftCfg['include_partof_in_payload']),
        'receiving_services_file' => is_file($ROOT . '/transfert/config/receiving_services.php'),
        'receiving_service_column' => isset($colsHere['referral.receiving_service']),
        'hearts360_form' => strpos($heartsSrc, 'name="receiving_service"') !== false
            && strpos($heartsSrc, 'value="1"') !== false
            && strpos($heartsSrc, 'value="2"') !== false
            && strpos($heartsSrc, 'value="3"') !== false,
        'referral_form' => strpos($referralSrc, 'name="receiving_service"') !== false
            && strpos($referralSrc, 'RhieReceivingServices') !== false,
    ];

    /* Linux service install */
    $server = ['os' => PHP_OS_FAMILY];
    if (PHP_OS_FAMILY !== 'Windows') {
        $unitNames = ['rhie-sync', 'rhie-health', 'rhie-monitor', 'rhie-dashboard'];
        if (is_executable('/opt/lampp/lampp')) {
            array_unshift($unitNames, 'medisoft-lampp');
        }
        foreach ($unitNames as $u) {
            $server['units'][$u] = is_file("/etc/systemd/system/$u.service") || is_file("/lib/systemd/system/$u.service");
        }
        $server['env'] = is_file('/etc/rhie/rhie.env');
        $wants = '/etc/systemd/system/multi-user.target.wants';
        $server['boot_enabled'] = is_file($wants . '/rhie-sync.service');
        $server['lampp_present'] = is_executable('/opt/lampp/lampp');
        $server['lampp_boot'] = is_file($wants . '/medisoft-lampp.service');
        /* the units write to rhie-local/logs/*.log (StandardOutput=append:...): when that
           folder is missing - a fresh git clone does not carry it - systemd cannot start them */
        $server['logs_dir'] = is_dir($ROOT . '/rhie-local/logs');
        $server['logs_writable'] = $server['logs_dir'] && is_writable($ROOT . '/rhie-local/logs');
        /* what the sync daemon said about its last cycle (rhie-local/logs/service_state/rhie-sync.json) */
        $st = @json_decode((string) @file_get_contents($ROOT . '/rhie-local/logs/service_state/rhie-sync.json'), true);
        if (is_array($st)) {
            $failed = array_keys(array_filter((array) ($st['last_cycle_results'] ?? []), fn($r) => is_array($r) && empty($r['ok']) && empty($r['skipped']) && empty($r['no_work'])));
            $server['sync'] = ['state' => $st['state'] ?? null, 'message' => $st['message'] ?? null, 'last_execution' => $st['last_execution'] ?? null,
                               'failed_steps' => $failed, 'last_error' => $st['last_batch_error'] ?? null,
                               'lock_problem' => stripos((string) ($st['last_batch_error'] ?? ''), 'lock file') !== false];
        }
    }

    $allCols = [];
    foreach (array_merge(
        glob($ROOT . '/db/migrations/2026_09_*.sql') ?: [],
        glob($ROOT . '/db/migrations/2026_10_30_referral_receiving_service.sql') ?: []
    ) as $f) {
        foreach (et_migration_objects($f)['columns'] as $x) {
            $allCols[$x[0] . '.' . $x[1]] = true;
        }
    }
    $fixableTables = ['referral_feedback', 'referral_feedback_treatment', 'rhie_upload_sync_log'];
    $unfixableTables = array_values(array_diff($dbCheckupMissingTables, $fixableTables));
    $migratableCheckupCols = array_values(array_filter($dbCheckupMissingColumns, fn($k) => isset($allCols[$k])));
    $coreMissingCols = array_values(array_diff($dbCheckupMissingColumns, $migratableCheckupCols));

    if ($missingBase || $unfixableTables || $coreMissingCols) {
        $state = 'blocked';
    } elseif ($missCols || $missTables || $dbCheckupMissingTables || $migratableCheckupCols) {
        $state = 'migrate';
    } else {
        $state = 'ready';
    }

    echo json_encode([
        'ok'         => true,
        'database'   => DB_NAME,
        'mysql'      => (string) $dbh->query('SELECT VERSION()')->fetchColumn(),
        'local'      => $isLocal,
        'state'      => $state,
        'columns'    => ['expected' => count($allCols), 'present' => count($allCols) - count($missCols), 'missing' => array_keys($missCols)],
        'tables'     => ['expected' => count($expTables), 'present' => count($expTables) - count($missTables), 'missing' => array_keys($missTables)],
        'db_checkup' => $dbCheckup,
        'migrations' => $migs,
        'missing_base' => $missingBase,
        'files'      => ['expected' => count($files), 'missing' => $missingFiles],
        'tile'       => ['hie_uploads' => strpos($appSrc, 'rhie-local/upload-manager.php') !== false,
                         'transfers'   => strpos($appSrc, 'transfert/transfers_dashboard.php') !== false],
        'data'       => $data,
        'transfer_policy' => $transferPolicy,
        'config'     => $config,
        'server'     => $server,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
