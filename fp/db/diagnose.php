<?php
/* =============================================================================
   fp/db/diagnose.php - Phase 0 (T0.1) preflight for the FP module.
   Read-only. Verifies that the database link.php points at (expected: zaza_445)
   holds every host table the FP integration reads, and reports what fp_ tables
   already exist. Safe to run any number of times; it changes nothing.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=utf-8');

/* Only from this machine */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

echo "<h2>FP module preflight (Phase 0 / T0.1)</h2><pre>";

$linkFile = __DIR__ . '/../../link.php';
if (!file_exists($linkFile)) { exit("FAIL: ../../link.php not found - is fp/ inside hie/medisoft/ ?"); }

/* link.php echoes nothing and defines DB_* constants + $dbh (PDO) */
require_once $linkFile;

printf("PHP version        : %s\n", PHP_VERSION);
printf("PDO mysql driver   : %s\n", extension_loaded('pdo_mysql') ? 'OK' : 'MISSING');
printf("DB host            : %s\n", DB_HOST);
printf("DB name (link.php) : %s %s\n", DB_NAME, DB_NAME === 'zaza_445' ? '(as planned)' : '(NOTE: plan expects zaza_445)');

$current = $dbh->query('SELECT DATABASE()')->fetchColumn();
printf("Connected database : %s\n\n", $current);

/* ---- host tables the FP module reads ---- */
$hostTables = ['patients', 'clientts', 'services', 'vital_sign', 'upid_patients', 'upids',
               'users', 'maternity', 'maternal_records', 'postpartum', 'newborn_details', 'appointement'];
echo "HOST TABLES (read-only dependencies)\n";
$missing = [];
foreach ($hostTables as $t) {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$t]);
    if ((int)$st->fetchColumn() === 0) { printf("  %-18s MISSING\n", $t); $missing[] = $t; continue; }
    $n = $dbh->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    printf("  %-18s OK   rows: %s\n", $t, number_format((float)$n));
}

/* ---- the PF service row ---- */
echo "\nSERVICES\n";
foreach ($dbh->query("SELECT id, service FROM services ORDER BY id") as $r) {
    $mark = (stripos($r['service'], 'PF') !== false || stripos($r['service'], 'FAMILY') !== false) ? '   <-- FP service' : '';
    printf("  %2d  %s%s\n", $r['id'], $r['service'], $mark);
}

/* ---- today's PF queue sanity ---- */
$st = $dbh->query("SELECT COUNT(*) FROM clientts WHERE service_id = 4");
printf("\nVisits ever recorded with service_id=4 (PF): %s\n", number_format((float)$st->fetchColumn()));
$st = $dbh->query("SELECT COUNT(*) FROM clientts WHERE service_id = 4 AND date = CURDATE()");
printf("PF visits today: %s\n", $st->fetchColumn());

/* ---- vital_sign dictionary check ---- */
echo "\nVITAL_SIGN ids seen in data (expect 1,2,3,5,11,12,20,27,28,29,30):\n  ";
$ids = $dbh->query("SELECT DISTINCT vital_id FROM vital_sign ORDER BY vital_id")->fetchAll(PDO::FETCH_COLUMN);
echo implode(', ', $ids) ?: '(table empty)';

/* ---- existing fp_ tables ---- */
echo "\n\nEXISTING fp_ TABLES (expected: none before Phase 2)\n";
$fp = $dbh->query("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'")->fetchAll(PDO::FETCH_COLUMN);
echo $fp ? ('  ' . implode("\n  ", $fp)) : '  (none)';

echo "\n\nVERDICT: ";
echo $missing ? ('NOT READY - missing host tables: ' . implode(', ', $missing))
              : 'READY for Phase 1/2.';
echo "</pre>";
