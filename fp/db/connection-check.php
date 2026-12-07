<?php
/* =============================================================================
   fp/db/connection-check.php - READ-ONLY. Why can this machine not reach MySQL?
   -----------------------------------------------------------------------------
   Written for the Ubuntu/XAMPP install that reports

       PDOException SQLSTATE[HY000] [2002] Connection refused
       ... link.php:7

   [2002] means nothing accepted a TCP connection on the configured host and
   port. link.php connects to 127.0.0.1, which FORCES TCP, and XAMPP for Linux
   normally runs MySQL on a Unix socket with networking switched off. So the
   two candidates are "MySQL is not running" and "MySQL is running but only on
   the socket", and they need opposite fixes. This page says which.

   Connects nowhere until it has checked; prints no password and no stack trace.
   Changes nothing.

   Usage: http://localhost/hie/medisoft/fp/db/connection-check.php
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: text/plain; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

/* Take the credentials from link.php WITHOUT running its connection code -
   including it would throw the very exception we are here to explain. */
$linkFile = __DIR__ . '/../../link.php';
echo "link.php: $linkFile\n";
if (!is_file($linkFile)) exit("  NOT FOUND - nothing else here can work.\n");
$src = file_get_contents($linkFile);
$conf = [];
foreach (['DB_HOST', 'DB_USER', 'DB_NAME'] as $k) {
    $conf[$k] = preg_match('/^\s*define\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']/mi', $src, $m) ? $m[1] : '';
}
$conf['DB_PASS'] = preg_match('/define\(\s*["\']DB_PASS["\']\s*,\s*["\']([^"\']*)["\']/i', $src, $m) ? $m[1] : '';

printf("  DB_HOST = %s\n  DB_USER = %s\n  DB_NAME = %s\n  DB_PASS = %s\n\n",
    $conf['DB_HOST'] ?: '(not found)', $conf['DB_USER'] ?: '(not found)',
    $conf['DB_NAME'] ?: '(not found)', $conf['DB_PASS'] === '' ? '(empty)' : '(set, ' . strlen($conf['DB_PASS']) . ' chars)');

echo "PHP: " . PHP_VERSION . " on " . PHP_OS . "\n";
echo "pdo_mysql: " . (extension_loaded('pdo_mysql') ? 'loaded' : 'MISSING') . "   ";
echo "mysqli: " . (extension_loaded('mysqli') ? 'loaded' : 'MISSING') . "\n";
echo "PDO default socket (pdo_mysql.default_socket): " . (ini_get('pdo_mysql.default_socket') ?: '(none)') . "\n\n";

/* ---- 1. is anything listening on TCP? ----------------------------------- */
echo "--- 1. TCP ---------------------------------------------------------\n";
$host = $conf['DB_HOST'] ?: '127.0.0.1';
$errno = 0; $errstr = '';
$t0 = microtime(true);
$fp = @fsockopen($host, 3306, $errno, $errstr, 3);
$ms = round((microtime(true) - $t0) * 1000);
if ($fp) {
    fclose($fp);
    echo "  $host:3306 is ACCEPTING connections ({$ms} ms)\n";
    $tcpOpen = true;
} else {
    echo "  $host:3306 refused: [$errno] $errstr ({$ms} ms)\n";
    $tcpOpen = false;
}

/* ---- 2. is there a Unix socket? ----------------------------------------- */
echo "\n--- 2. Unix socket -------------------------------------------------\n";
$candidates = array_filter([
    ini_get('pdo_mysql.default_socket') ?: null,
    '/opt/lampp/var/mysql/mysql.sock',
    '/var/run/mysqld/mysqld.sock',
    '/var/lib/mysql/mysql.sock',
    '/tmp/mysql.sock',
]);
$socket = null;
foreach (array_unique($candidates) as $s) {
    $exists = @file_exists($s);
    printf("  %-40s %s\n", $s, $exists ? 'EXISTS' : '-');
    if ($exists && $socket === null) $socket = $s;
}
if (PHP_OS_FAMILY === 'Windows') echo "  (Windows has no Unix socket - TCP is the only route here.)\n";

/* ---- 3. try connecting, TCP then socket --------------------------------- */
echo "\n--- 3. Connection attempts -----------------------------------------\n";
function tryPdo(string $dsn, array $c): string {
    try {
        $h = new PDO($dsn, $c['DB_USER'], $c['DB_PASS'], [PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"]);
        $v = $h->query('SELECT VERSION()')->fetchColumn();
        return 'OK - MySQL ' . $v;
    } catch (Throwable $e) {
        /* the message, never the trace: the trace prints the username */
        return 'FAILED - ' . $e->getMessage();
    }
}
$dsnTcp = 'mysql:host=' . $host . ';dbname=' . $conf['DB_NAME'];
printf("  TCP    %-34s %s\n", $host, tryPdo($dsnTcp, $conf));
if ($socket) {
    printf("  socket %-34s %s\n", $socket, tryPdo('mysql:unix_socket=' . $socket . ';dbname=' . $conf['DB_NAME'], $conf));
}

/* ---- 4. what to do ------------------------------------------------------ */
echo "\n--- 4. What to do --------------------------------------------------\n";
if ($tcpOpen) {
    echo "  TCP is open. If the connection above still failed, the cause is the\n";
    echo "  credentials or the database name, not the network.\n";
} elseif ($socket) {
    echo "  MySQL IS running - it just is not listening on TCP.\n\n";
    echo "  Fix (smaller): in link.php change\n";
    echo "      define(\"DB_HOST\", \"127.0.0.1\");\n";
    echo "  to\n";
    echo "      define(\"DB_HOST\", \"localhost\");\n";
    echo "  On Linux 'localhost' makes PHP use the socket; '127.0.0.1' forces TCP.\n";
    echo "  The portable link.php tries TCP and falls back to the socket on its own.\n\n";
    echo "  Fix (alternative): enable networking in /opt/lampp/etc/my.cnf -\n";
    echo "  comment out 'skip-networking' and any bind-address that is not\n";
    echo "  127.0.0.1, then: sudo /opt/lampp/lampp restart\n";
} else {
    echo "  Nothing on TCP and no socket file: MySQL is not running.\n\n";
    echo "      sudo /opt/lampp/lampp status\n";
    echo "      sudo /opt/lampp/lampp startmysql\n\n";
    echo "  If it refuses to start, the reason is in the error log:\n";
    echo "      sudo tail -40 /opt/lampp/var/mysql/*.err\n";
}
echo "\nRead-only. Nothing was changed.\n";
