<?php
/* =============================================================================
   fp/db/install.php - FP schema installer for the Medisoft database.
   Modeled on the ANC module's installer:
     * a status page that changes nothing,
     * ?action=schema creates the fp_ tables from sql/fp_schema.sql,
     * it refuses to run if fp_ tables already exist, unless &force=1,
     * force drops ONLY the objects on the FP manifest below - a table
       without the fp_ prefix is never read, written or dropped.
   Guarded: local access only.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(300);
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* defines DB_* constants + $dbh (PDO) */

/* ---- The single list of what FP owns. Nothing else is ever touched. ---- */
$FP_TABLES = [
    'fp_methods', 'fp_enrollments', 'fp_consultations', 'fp_consultation_eligibility',
    'fp_consultation_rows', 'fp_appointments', 'fp_deliveries', 'fp_followups',
    'fp_followup_actions', 'fp_chw_assignments', 'fp_sms_queue',
    'fp_stock_items', 'fp_stock_movements',
    'fp_method_acts', 'fp_billed_acts',          /* billing bridge (sql/fp_billing.sql) */
];
$FP_VIEWS = ['fp_v_deliveries', 'fp_v_pp_uptake_monthly', 'fp_v_missed_monthly'];

/* ---- Host tables the FP API reads (never writes) ---- */
$HOST_DEPS = ['patients', 'clientts', 'services', 'vital_sign', 'upid_patients', 'users',
              'maternity', 'maternal_records', 'postpartum', 'newborn_details',
              'acts', 'orders', 'insurances'];   /* billing bridge reads acts/insurances, writes orders */

function tableExists(PDO $dbh, string $name): bool {
    $st = $dbh->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$name]);
    return (int)$st->fetchColumn() > 0;
}

echo "<h2>FP module installer</h2><pre>";
printf("Database: %s (via link.php)\n\n", $dbh->query('SELECT DATABASE()')->fetchColumn());

$action = $_GET['action'] ?? '';

/* ============================ STATUS PAGE ================================= */
if ($action === '') {
    echo "HOST DEPENDENCIES (read-only, must exist)\n";
    foreach ($HOST_DEPS as $t) {
        printf("  %-22s %s\n", $t, tableExists($dbh, $t) ? 'OK' : 'MISSING');
    }
    echo "\nFP OBJECTS (owned by this module)\n";
    $have = 0;
    foreach (array_merge($FP_TABLES, $FP_VIEWS) as $t) {
        $ex = tableExists($dbh, $t);
        if ($ex) $have++;
        printf("  %-28s %s\n", $t, $ex ? 'present' : 'not installed');
    }
    $total = count($FP_TABLES) + count($FP_VIEWS);
    printf("\n%d of %d FP objects installed.\n", $have, $total);
    echo "\nAny table without the fp_ prefix is never read, written or dropped\nby this installer.\n";
    echo "\nActions:\n";
    echo "  ?action=schema           create the FP tables (refuses if any exist)\n";
    echo "  ?action=schema&force=1   drop ONLY fp_ objects, then recreate\n";
    echo "</pre>";
    exit;
}

if ($action !== 'schema') { exit("Unknown action.</pre>"); }

/* ============================ SCHEMA INSTALL ============================== */
$existing = array_values(array_filter(array_merge($FP_TABLES, $FP_VIEWS),
    fn ($t) => tableExists($dbh, $t)));

if ($existing && ($_GET['force'] ?? '') !== '1') {
    echo "REFUSED. These FP objects already exist:\n  " . implode("\n  ", $existing);
    echo "\n\nNothing was changed. Add &force=1 to drop and recreate them\n(FP data in those tables will be lost - host tables stay untouched).</pre>";
    exit;
}

$schemaFile  = __DIR__ . '/../sql/fp_schema.sql';
$billingFile = __DIR__ . '/../sql/fp_billing.sql';
if (!file_exists($schemaFile))  exit("FAIL: sql/fp_schema.sql not found.</pre>");
if (!file_exists($billingFile)) exit("FAIL: sql/fp_billing.sql not found.</pre>");
$sql = file_get_contents($schemaFile) . "\n" . file_get_contents($billingFile);

/* strip -- comments, keep everything else */
$lines = array_filter(array_map('rtrim', explode("\n", $sql)),
    fn ($l) => !preg_match('/^\s*--/', $l));
$clean = implode("\n", $lines);
$statements = array_filter(array_map('trim', explode(";\n", $clean)));

$dbh->exec("SET FOREIGN_KEY_CHECKS = 0");

if ($existing) {
    echo "Dropping existing FP objects (force):\n";
    foreach ($FP_VIEWS as $v)  { $dbh->exec("DROP VIEW IF EXISTS `$v`");  printf("  view  %s\n", $v); }
    /* drop children before parents */
    foreach (array_reverse($FP_TABLES) as $t) { $dbh->exec("DROP TABLE IF EXISTS `$t`"); printf("  table %s\n", $t); }
    echo "\n";
}

$done = 0; $failed = [];
foreach ($statements as $stmt) {
    $s = trim($stmt);
    if ($s === '') continue;
    /* safety net: allow only statements that operate on fp_ objects */
    if (!preg_match('/^(CREATE TABLE (IF NOT EXISTS )?fp_|CREATE OR REPLACE VIEW fp_v_|INSERT INTO fp_)/i', $s)) {
        $failed[] = 'SKIPPED non-fp statement: ' . substr($s, 0, 80);
        continue;
    }
    try { $dbh->exec($s); $done++; }
    catch (PDOException $e) { $failed[] = substr($s, 0, 60) . ' ... => ' . $e->getMessage(); }
}
$dbh->exec("SET FOREIGN_KEY_CHECKS = 1");

printf("Executed %d statements.\n", $done);
if ($failed) { echo "\nPROBLEMS:\n  " . implode("\n  ", array_map('htmlspecialchars', $failed)) . "\n"; }

echo "\nVERIFY\n";
$missing = [];
foreach (array_merge($FP_TABLES, $FP_VIEWS) as $t) {
    $ex = tableExists($dbh, $t);
    if (!$ex) $missing[] = $t;
    printf("  %-28s %s\n", $t, $ex ? 'OK' : 'MISSING');
}
$methods = tableExists($dbh, 'fp_methods') ? $dbh->query("SELECT COUNT(*) FROM fp_methods")->fetchColumn() : 0;
$stock   = tableExists($dbh, 'fp_stock_items') ? $dbh->query("SELECT COUNT(*) FROM fp_stock_items")->fetchColumn() : 0;
$rules   = tableExists($dbh, 'fp_method_acts') ? $dbh->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn() : 0;
printf("\nSeed rows: fp_methods = %d (expect 7), fp_stock_items = %d (expect 12), fp_method_acts = %d (expect 16 when all mapped acts exist in `acts`)\n", $methods, $stock, $rules);

echo "\nRESULT: " . ($missing || $failed ? 'INCOMPLETE - review problems above' : 'FP schema installed successfully.');
echo "</pre>";
