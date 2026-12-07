<?php
/* =============================================================================
   fp/db/backup.php - Phase 0 (T0.2) full backup of the database before any
   FP schema work. Writes OUTSIDE the web root, so a dump of every patient
   record is never downloadable over HTTP.

   Strategy: try native mysqldump builds that can talk to this server
   (XAMPP's MariaDB client cannot authenticate against MySQL 8 /
   caching_sha2_password); if none works, fall back to a pure-PHP dump over
   the same PDO connection the application itself uses.

   PORTABLE since 2026-09-13. It used to hardcode C:\xampp\backups and the
   Windows mysqldump.exe paths, so on the Ubuntu machine it failed with

       Warning: mkdir(): Permission denied ... line 36
       FAIL: could not create C:\xampp\backups

   Three things are now chosen at run time instead of assumed:
     * the backup directory - first candidate that is writable, per platform,
       and never inside the web root;
     * the mysqldump binary - Windows and Linux locations;
     * the connection the streaming reader uses - it follows link.php rather
       than rebuilding a TCP DSN of its own, which would fail on a machine
       that reaches MySQL over a Unix socket.

   The password is passed in MYSQL_PWD, not on the command line, so it does
   not appear in `ps` output on a shared machine.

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

/* ---------------------------------------------------------------------------
   Where to write. First candidate that is a writable directory, or that can be
   created as one. A dump holds every patient record, so anything inside the web
   root is rejected outright even if it is writable - it would be downloadable.
   -------------------------------------------------------------------------- */
$webroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
function bk_inside_webroot(string $path, string $webroot): bool {
    if ($webroot === '') return false;
    $p = str_replace('\\', '/', rtrim($path, '/\\')) . '/';
    $w = str_replace('\\', '/', rtrim($webroot, '/\\')) . '/';
    return stripos($p, $w) === 0;
}
$dirCandidates = PHP_OS_FAMILY === 'Windows'
    ? ['C:\\xampp\\backups', 'C:\\medisoft-backups']
    : ['/opt/lampp/backups', '/var/backups/medisoft', '/var/tmp/medisoft-backups',
       rtrim(sys_get_temp_dir(), '/') . '/medisoft-backups'];

$dir = null; $tried = [];
foreach ($dirCandidates as $c) {
    if (bk_inside_webroot($c, $webroot)) { $tried[] = "$c - inside the web root, refused"; continue; }
    if (is_dir($c)) {
        if (is_writable($c)) { $dir = $c; break; }
        $tried[] = "$c - exists but is not writable by " . bk_webuser();
        continue;
    }
    if (@mkdir($c, 0770, true)) { $dir = $c; break; }
    $tried[] = "$c - could not be created";
}

/** The account Apache/PHP runs as - the one that needs to own the folder. */
function bk_webuser(): string {
    if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
        $u = @posix_getpwuid(posix_geteuid());
        if ($u && !empty($u['name'])) return $u['name'];
    }
    return get_current_user() ?: 'the web server user';
}

/* ---- the dump tool, per platform ---- */
$candidates = PHP_OS_FAMILY === 'Windows'
    ? ['C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
       'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
       'C:\\Program Files\\MySQL\\MySQL Workbench 8.0\\mysqldump.exe']
    : ['/opt/lampp/bin/mysqldump', '/usr/bin/mysqldump', '/usr/local/mysql/bin/mysqldump',
       '/usr/local/bin/mysqldump'];

if (($_GET['run'] ?? '') !== 'yes') {
    $u = strtok($_SERVER['REQUEST_URI'], '?');
    printf("Platform: %s   web server user: %s\n", PHP_OS_FAMILY, bk_webuser());
    echo "Backup folder: " . ($dir ?: 'NONE WRITABLE') . "\n";
    foreach ($tried as $t) echo "  rejected: " . htmlspecialchars($t) . "\n";
    $found = array_values(array_filter($candidates, 'file_exists'));
    echo "mysqldump: " . ($found ? $found[0] : 'none found - the PHP fallback will be used') . "\n";
    if (!$dir) bk_no_dir($dirCandidates, $tried);
    echo "\nNothing has been done yet. To run the backup, open:\n\n  {$u}?run=yes\n</pre>";
    exit;
}

/** No writable directory: say exactly what to run, with the real user name. */
function bk_no_dir(array $cands, array $tried): void {
    $first = $cands[0];
    echo "\nFAIL: no writable backup folder.\n\n";
    foreach ($tried as $t) echo "  " . htmlspecialchars($t) . "\n";
    if (PHP_OS_FAMILY !== 'Windows') {
        echo "\nCreate one and hand it to the web server user:\n\n";
        printf("  sudo mkdir -p %s\n  sudo chown %s %s\n  sudo chmod 750 %s\n",
            $first, bk_webuser(), $first, $first);
        echo "\nThen open this page again. Keep it OUTSIDE htdocs - the dump holds\n";
        echo "every patient record and would otherwise be downloadable.\n";
    }
    exit("</pre>");
}

if (!$dir) bk_no_dir($dirCandidates, $tried);
$file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . DB_NAME . '-' . date('Ymd-His') . '.sql';
printf("Writing to: %s\n\n", $file);
foreach ($candidates as $dumper) {
    if (!file_exists($dumper)) continue;
    printf("Trying %s ...\n", $dumper);
    /* MYSQL_PWD, not --password: command lines are visible to every user in
       `ps`, environments are not. It also silences mysqldump's own warning. */
    putenv('MYSQL_PWD=' . DB_PASS);
    $cmd = escapeshellarg($dumper) . ' --host=' . escapeshellarg(DB_HOST)
         . ' --user=' . escapeshellarg(DB_USER)
         . ' --single-transaction --routines --triggers'
         . ' --result-file=' . escapeshellarg($file) . ' '
         . escapeshellarg(DB_NAME) . ' 2>&1';
    exec($cmd, $out, $code);
    putenv('MYSQL_PWD');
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

/** The same route link.php used. MEDISOFT_DSN_BASE is set by the portable
    link.php; without it fall back to the host constant, as before. */
function bk_dsn(): string {
    if (defined('MEDISOFT_DSN_BASE')) return MEDISOFT_DSN_BASE . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
}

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

    /* Stream rows unbuffered so 160k-row tables don't exhaust memory.
       The DSN follows link.php: on a machine that reaches MySQL over a Unix
       socket, rebuilding "host=127.0.0.1" here would fail with [2002] even
       though $dbh above is connected perfectly well. */
    $read = new PDO(bk_dsn(), DB_USER, DB_PASS,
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
