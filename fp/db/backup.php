<?php
/* =============================================================================
   fp/db/backup.php - Phase 0 (T0.2) full backup of the database before any
   FP schema work. Writes to a "backups" folder next to the web root (outside it;
   C:\xampp\backups on XAMPP-Windows), or to MEDISOFT_BACKUP_DIR if that is set.

   Strategy: try native mysqldump builds that can talk to this server
   (XAMPP's MariaDB client cannot authenticate against MySQL 8 /
   caching_sha2_password); if none works, fall back to a pure-PHP dump over
   the same PDO connection the application itself uses.

   Guarded: local access only + explicit ?run=yes.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(1800);
ini_set('memory_limit', '512M');
header('Content-Type: text/html; charset=utf-8');
while (ob_get_level()) ob_end_flush();
ob_implicit_flush(true);

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';

echo "<h2>FP Phase 0 backup (T0.2)</h2><pre>";
printf("Database: %s\n", DB_NAME);

if (($_GET['run'] ?? '') !== 'yes') {
    $u = strtok($_SERVER['REQUEST_URI'], '?');
    echo "\nNothing has been done yet. To run the backup, open:\n\n  {$u}?run=yes\n</pre>";
    exit;
}

$docRoot = rtrim((string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
$dir = getenv('MEDISOFT_BACKUP_DIR') ?: ($docRoot !== '' ? dirname($docRoot) : sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'backups';
if (!is_dir($dir) && !mkdir($dir, 0777, true)) { exit("FAIL: could not create $dir</pre>"); }
$file = $dir . DIRECTORY_SEPARATOR . DB_NAME . '-' . date('Ymd-His') . '.sql';

/* ---- 1) try native dump tools that support caching_sha2_password ---- */
$candidates = [
    'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
    'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
    'C:\\Program Files\\MySQL\\MySQL Workbench 8.0\\mysqldump.exe',
];
foreach ($candidates as $dumper) {
    if (!file_exists($dumper)) continue;
    printf("Trying %s ...\n", $dumper);
    $cmd = '"' . $dumper . '" --host=' . escapeshellarg(DB_HOST)
         . ' --user=' . escapeshellarg(DB_USER)
         . (DB_PASS !== '' ? ' --password=' . escapeshellarg(DB_PASS) : '')
         . ' --single-transaction --routines --triggers'
         . ' --result-file=' . escapeshellarg($file) . ' '
         . escapeshellarg(DB_NAME) . ' 2>&1';
    exec($cmd, $out, $code);
    if ($code === 0 && file_exists($file) && filesize($file) > 100000) {
        printf("OK - native dump: %s (%s MB)\n</pre>", $file, number_format(filesize($file) / 1048576, 1));
        exit;
    }
    printf("  did not work (exit %d): %s\n", $code, htmlspecialchars(implode(' | ', array_slice($out, 0, 2))));
    $out = [];
}

/* ---- 2) pure-PHP dump over PDO (the connection that definitely works) ---- */
echo "\nFalling back to PHP-native dump over PDO...\n";
$start = microtime(true);
$fh = fopen($file, 'w');
if (!$fh) exit("FAIL: cannot open $file for writing</pre>");

$q = function (string $s) use ($dbh) { return $dbh->quote($s); };

fwrite($fh, "-- PHP-native dump of `" . DB_NAME . "` on " . date('c') . "\n");
fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

$tables = $dbh->query(
    "SELECT table_name FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE' ORDER BY table_name"
)->fetchAll(PDO::FETCH_COLUMN);
$views = $dbh->query(
    "SELECT table_name FROM information_schema.tables
     WHERE table_schema = DATABASE() AND table_type = 'VIEW' ORDER BY table_name"
)->fetchAll(PDO::FETCH_COLUMN);

$totalRows = 0;
foreach ($tables as $t) {
    $create = $dbh->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
    fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n$create;\n\n");

    /* stream rows unbuffered so 160k-row tables don't exhaust memory */
    $read = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
        [PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false]);
    $stmt = $read->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
    $batch = [];
    $n = 0;
    foreach ($stmt as $row) {
        $vals = array_map(fn ($v) => $v === null ? 'NULL' : $q((string)$v), $row);
        $batch[] = '(' . implode(',', $vals) . ')';
        $n++;
        if (count($batch) === 500) {
            fwrite($fh, "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n");
            $batch = [];
        }
    }
    if ($batch) fwrite($fh, "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n");
    fwrite($fh, "\n");
    $totalRows += $n;
    printf("  %-28s %s rows\n", $t, number_format($n));
    $read = null;
}

foreach ($views as $v) {
    $create = $dbh->query("SHOW CREATE VIEW `$v`")->fetch(PDO::FETCH_NUM)[1];
    fwrite($fh, "DROP VIEW IF EXISTS `$v`;\n$create;\n\n");
}

fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($fh);

printf("\nOK - dump complete in %ss\n  %s\n  %s MB, %s tables, %s views, %s rows\n",
    round(microtime(true) - $start, 1), $file,
    number_format(filesize($file) / 1048576, 1),
    count($tables), count($views), number_format($totalRows));
echo "\nKeep this file. Restore procedure (rollback runbook):\n";
echo "  mysql -u " . DB_USER . " -p " . DB_NAME . " < \"$file\"\n";
echo "</pre>";
