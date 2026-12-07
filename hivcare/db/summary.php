<?php
/**
 * HIVCARE db/summary.php - read-only summary of the database state.
 *
 * Returns JSON with: database, tables, views, migrations, counts, state.
 * Only answers from localhost or an admin/titulaire session.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(30); // 30 second timeout
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('summary: localhost or an admin session is required'); }

require_once __DIR__ . '/../includes/db_link.php';

$pdo = hiv_pdo();
$dbName = DB_NAME;

function tables_like(PDO $pdo, string $prefix): array
{
    /* TABLE_TYPE = BASE TABLE: views are listed in information_schema.tables
       too and would inflate the present count (hiv_worklist is a view). */
    $st = $pdo->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' AND table_name LIKE ? ORDER BY table_name");
    $st->execute([str_replace('_', '\\_', $prefix) . '%']);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

function views_like(PDO $pdo, string $prefix): array
{
    $st = $pdo->prepare('SELECT table_name FROM information_schema.views WHERE table_schema = DATABASE() AND table_name LIKE ? ORDER BY table_name');
    $st->execute([str_replace('_', '\\_', $prefix) . '%']);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

$prefix = 'hiv_';
$presentTables = tables_like($pdo, $prefix);
/* prep, hts, disco, pep, kpop and vmmc are sibling modules that own their own
   hiv_* tables - excluding them keeps present/expected about the core module
   schema only (this was the "Tables 19 / 17" discrepancy). */
$presentTables = array_values(array_filter($presentTables, static function (string $t): bool {
    return !preg_match('/^hiv_(prep|hts|disco|pep|kpop|vmmc)(_|$)/i', $t);
}));
$presentViews = views_like($pdo, $prefix);

// Expected tables from migrations
$expectedTables = [
    'hiv_patients', 'hiv_patient_medications', 'hiv_program_enrollments', 'hiv_appointments',
    'hiv_events', 'hiv_labs', 'hiv_viral_loads', 'hiv_viral_load_settings', 'hiv_drug_refills',
    'hiv_arv_stock_receipts', 'hiv_arv_refill_actions', 'hiv_consultations', 'hiv_exits',
    'hiv_saved_reports', 'hiv_facilities', 'hiv_app_settings', 'hiv_schema_migrations'
];

// Also check for hivcare_clients_extra separately (no hiv_ prefix)
$extraTables = ['hivcare_clients_extra'];
$extraPresent = [];
foreach ($extraTables as $table) {
    try {
        $extraPresent[$table] = (bool) $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '$table'")->fetchColumn();
    } catch (Throwable $e) {
        $extraPresent[$table] = false;
    }
}

$expectedViews = ['hiv_worklist'];

$missingTables = array_values(array_diff($expectedTables, $presentTables));
$missingViews = array_values(array_diff($expectedViews, $presentViews));

// Check for extra tables separately
$missingExtra = [];
foreach ($extraTables as $table) {
    if (!$extraPresent[$table]) {
        $missingExtra[] = $table;
    }
}

// Check migrations
$hasLedger = false;
$appliedMigrations = [];
try {
    $hasLedger = (bool) $pdo->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'hiv_schema_migrations'")->fetchColumn();
    if ($hasLedger) {
        $rows = $pdo->query("SELECT version FROM hiv_schema_migrations ORDER BY version")->fetchAll(PDO::FETCH_COLUMN);
        $appliedMigrations = $rows;
    }
} catch (Throwable $e) {}

$pendingMigrations = [];
$migrationFiles = glob(__DIR__ . '/migrations/*.php') ?: [];
foreach ($migrationFiles as $file) {
    if (preg_match('/^(\d{3,})_/', basename($file), $m)) {
        if (!in_array($m[1], $appliedMigrations)) {
            $pendingMigrations[] = $m[1];
        }
    }
}

// Get counts
$counts = [];
try {
    if (in_array('hiv_patients', $presentTables)) {
        $counts['patients'] = (int) $pdo->query("SELECT COUNT(*) FROM hiv_patients WHERE is_active = 1")->fetchColumn();

        /* Active = enrolled patients whose status is not exited/dead/lost */
        $counts['active'] = (int) $pdo->query("
            SELECT COUNT(*) FROM hiv_patients
            WHERE is_active = 1
              AND LOWER(status) NOT IN ('exited', 'dead', 'lost')
        ")->fetchColumn();

        /* Imported = came from any OpenMRS import path */
        $counts['imported'] = (int) $pdo->query("
            SELECT COUNT(*) FROM hiv_patients
            WHERE is_active = 1
              AND entry_point IS NOT NULL
              AND (LOWER(entry_point) LIKE '%openmrs%' OR LOWER(entry_point) LIKE '%migration%')
        ")->fetchColumn();
    }
    if (in_array('hiv_appointments', $presentTables)) {
        $counts['appointments'] = (int) $pdo->query("SELECT COUNT(*) FROM hiv_appointments")->fetchColumn();
    }
    if (in_array('hiv_events', $presentTables)) {
        $counts['events'] = (int) $pdo->query("SELECT COUNT(*) FROM hiv_events")->fetchColumn();
    }
    if (in_array('hiv_viral_loads', $presentTables)) {
        $counts['viral_loads'] = (int) $pdo->query("SELECT COUNT(*) FROM hiv_viral_loads")->fetchColumn();
    }
    /* Last import timestamp from audit trail (newest entry in hiv_events or hiv_schema_migrations) */
    if (in_array('hiv_patients', $presentTables)) {
        $lastImport = $pdo->query("
            SELECT MAX(created_at) FROM hiv_patients
            WHERE entry_point IS NOT NULL
              AND (LOWER(entry_point) LIKE '%openmrs%' OR LOWER(entry_point) LIKE '%migration%')
        ")->fetchColumn();
        if ($lastImport) {
            $counts['last_import'] = $lastImport;
        }
    }
} catch (Throwable $e) {
    // If counts fail, still return the summary without counts
    error_log('HIV summary counts error: ' . $e->getMessage());
}

// Determine state
$state = 'install';
if ($hasLedger && count($missingTables) === 0 && count($missingViews) === 0 && count($pendingMigrations) === 0) {
    $state = 'ready';
} elseif ($hasLedger && count($pendingMigrations) > 0) {
    $state = 'update';
} elseif ($hasLedger && (count($missingTables) > 0 || count($missingViews) > 0)) {
    $state = 'heal';
} elseif (!$hasLedger && count($presentTables) > 0) {
    $state = 'adopt';
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'database' => $dbName,
    'mysql' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
    'state' => $state,
    'tables' => [
        'present' => count($presentTables),
        'expected' => count($expectedTables),
        'missing' => $missingTables
    ],
    'views' => [
        'present' => count($presentViews),
        'expected' => count($expectedViews),
        'missing' => $missingViews,
        'broken' => []
    ],
    'migrations' => [
        'applied' => count($appliedMigrations),
        'total' => count($migrationFiles),
        'pending' => $pendingMigrations
    ],
    'extra_tables' => [
        'present' => count(array_filter($extraPresent, fn($v) => $v)),
        'expected' => count($extraTables),
        'missing' => $missingExtra
    ],
    'counts' => $counts,
    'local' => $isLocal
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
