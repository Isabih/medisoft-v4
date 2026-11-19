<?php
/**
 * bin/ubuntu/doctor.php - READ-ONLY environment + database check for HEARTS360.
 * Command line only. Written for Ubuntu, and gives Windows advice when run there:
 *   C:\\xampp\\php\\php.exe hearts360\\bin\\ubuntu\\doctor.php. Added 2026-09-23.
 *
 *   php bin/ubuntu/doctor.php            text: PASS / WARN / FAIL / INFO lines
 *   php bin/ubuntu/doctor.php --json     same, as JSON
 * Exit code 1 when any line is FAIL.
 *
 * It exists because the things that break an install on Ubuntu are not the
 * things that break it on Windows, and the web pages cannot report them - they
 * never get far enough:
 *   - MySQL's root account uses auth_socket on Ubuntu, so PHP (www-data) cannot
 *     sign in with the root/password that link.php was written with on Windows;
 *   - table names are case-sensitive on Linux (lower_case_table_names = 0), so a
 *     database restored from a dump with mixed-case names does not match the
 *     lower-case names the module queries;
 *   - PHP extensions come as separate packages (php8.x-mysql, -mbstring, ...);
 *   - "localhost" means the MySQL socket, whose path differs between Ubuntu's
 *     MySQL and XAMPP for Linux.
 * Connection settings are read out of Medisoft's link.php as TEXT first, so a
 * refused connection is reported with its fix instead of link.php die()-ing.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('doctor: command line only'); }

$asJson = in_array('--json', $argv, true);
$lines = []; $fails = 0;
function r(string $lvl, string $msg, string $fix = ''): void
{
    global $lines, $fails;
    $lines[] = ['level' => $lvl, 'msg' => $msg, 'fix' => $fix];
    if ($lvl === 'FAIL') { $fails++; }
}

$mod = realpath(__DIR__ . '/../..');
$ms  = realpath($mod . '/..');
r('INFO', 'module folder ' . $mod . ' - PHP ' . PHP_VERSION . ' (' . PHP_BINARY . ') on ' . php_uname('s') . ' ' . php_uname('r'));

/* ---------------------------------------------------------------- PHP */
if (version_compare(PHP_VERSION, '8.0.0', '<')) { r('FAIL', 'PHP ' . PHP_VERSION . ' - the module needs PHP 8', 'sudo apt install php8.1 php8.1-cli (or newer)'); }
$v = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
$ext = ['pdo_mysql' => 'mysql', 'mysqli' => 'mysql', 'mbstring' => 'mbstring', 'curl' => 'curl', 'zip' => 'zip', 'dom' => 'xml', 'json' => 'json'];
$missing = []; $pkgs = [];
foreach ($ext as $e => $pkg) { if (!extension_loaded($e)) { $missing[] = $e; $pkgs["php$v-$pkg"] = 1; } }
unset($pkgs["php$v-json"]);   // built in since PHP 8
$IS_WIN = PHP_OS_FAMILY === 'Windows';
$missing
    ? r('FAIL', 'PHP extension(s) missing for this PHP: ' . implode(', ', $missing), $IS_WIN
        ? 'in ' . (php_ini_loaded_file() ?: 'C:\\xampp\\php\\php.ini') . ' remove the ; in front of: ' . implode(', ', array_map(fn($e) => 'extension=' . $e, $missing)) . ' - then restart Apache in the XAMPP Control Panel'
        : 'sudo apt install ' . implode(' ', array_keys($pkgs)) . ' && sudo systemctl restart apache2')
    : r('PASS', 'PHP extensions pdo_mysql, mysqli, mbstring, curl, zip, dom present');
ini_get('allow_url_fopen')
    ? r('PASS', 'allow_url_fopen on (the self-test and sweep call the module over HTTP)')
    : r('WARN', 'allow_url_fopen is off - selftest.php / sweep.php cannot call the endpoints', 'set allow_url_fopen = On in /etc/php/' . $v . '/apache2/php.ini and /etc/php/' . $v . '/cli/php.ini');
$tz = ini_get('date.timezone');
r('INFO', 'date.timezone = ' . ($tz ?: '(not set - Medisoft\'s link.php sets Africa/Kigali)'));

/* ------------------------------------------------------ Medisoft link.php */
$link = $ms . '/link.php';
if (!is_file($link)) {
    r('FAIL', 'Medisoft link.php not found at ' . $link, 'the module must sit at <medisoft>/hearts360 - check the folder');
    out();
}
$txt = (string) file_get_contents($link);
$get = static function (string $k) use ($txt): ?string {
    return preg_match('/define\s*\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']/', $txt, $m) ? $m[1] : null;
};
$host = $get('DB_HOST') ?? 'localhost'; $user = $get('DB_USER') ?? 'root'; $pass = $get('DB_PASS') ?? ''; $name = $get('DB_NAME') ?? '';
if (is_file($mod . '/db/local-override.php')) {
    r('FAIL', 'db/local-override.php is present - it points the module at ANOTHER database', 'rm ' . $mod . '/db/local-override.php');
}
if ($name === '') { r('FAIL', 'could not read DB_NAME from link.php (written in a way this check cannot parse)', 'open ' . $link . ' and check the define("DB_NAME", ...) line'); out(); }
r('INFO', 'link.php: database ' . $name . ' on ' . $host . ' as ' . $user);
if (!preg_match('/^[a-z0-9_]+$/', $name)) {
    r('WARN', 'database name "' . $name . '" has capitals or symbols - on Linux the name is case-sensitive, it must match exactly');
}

/* --------------------------------------------------------------- connect */
try {
    $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name), $user, $pass,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]);
    r('PASS', 'connected to ' . $name . ' (MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn() . ')');
} catch (Throwable $e) {
    $m = $e->getMessage();
    if (stripos($m, 'Access denied') !== false && PHP_OS_FAMILY === 'Windows') {
        r('FAIL', 'MySQL refused the account in link.php: ' . $m, 'Check DB_USER / DB_PASS in link.php against the MySQL account (MySQL Workbench or phpMyAdmin > User accounts).');
    } elseif (stripos($m, 'Access denied') !== false) {
        r('FAIL', 'MySQL refused the account in link.php: ' . $m,
          "On Ubuntu MySQL's root signs in through auth_socket, not a password, so PHP cannot use it. Create an account for Medisoft and put it in link.php:\n"
          . "  sudo mysql -e \"CREATE USER 'medisoft'@'localhost' IDENTIFIED BY 'CHOOSE-A-PASSWORD'; GRANT ALL PRIVILEGES ON *.* TO 'medisoft'@'localhost'; FLUSH PRIVILEGES;\"\n"
          . "  then in link.php: define(\"DB_USER\", \"medisoft\"); define(\"DB_PASS\", \"CHOOSE-A-PASSWORD\");\n"
          . "  (*.* rather than one database: importing hearts360_v2 moves tables out of that schema)");
    } elseif (stripos($m, 'No such file') !== false || stripos($m, "Can't connect") !== false || stripos($m, 'Connection refused') !== false) {
        r('FAIL', 'cannot reach MySQL at "' . $host . '": ' . $m,
          (PHP_OS_FAMILY === 'Windows' ? "Is MySQL running? (Services > MySQL80, or the XAMPP Control Panel)\n" : "Is MySQL running?  sudo systemctl status mysql\n")
          . "\"localhost\" means the socket; this PHP looks for it at " . (ini_get('pdo_mysql.default_socket') ?: '(default)') . ".\n"
          . "  XAMPP for Linux: run this with /opt/lampp/bin/php, or set DB_HOST to 127.0.0.1 in link.php.");
    } elseif (stripos($m, 'Unknown database') !== false) {
        r('FAIL', 'database ' . $name . ' does not exist on this server', "Import the centre's Medisoft dump first (MySQL 8's own client): mysql -u medisoft -p " . $name . ' < dump.sql');
    } else {
        r('FAIL', 'MySQL connection failed: ' . $m);
    }
    out();
}

/* ------------------------------------------------------- server settings */
$ver = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
if (version_compare(preg_replace('/[^0-9.].*$/', '', $ver), '8.0.0', '<')) {
    r(stripos($ver, 'mariadb') !== false ? 'WARN' : 'FAIL', 'server is ' . $ver . ' - the module is built and tested on MySQL 8', 'sudo apt install mysql-server-8.0');
}
$lctn = (int) $pdo->query('SELECT @@lower_case_table_names')->fetchColumn();
r('INFO', 'lower_case_table_names = ' . $lctn . ($lctn === 0 ? ' (Linux default: table names are case-sensitive)' : ''));
$mode = (string) $pdo->query('SELECT @@sql_mode')->fetchColumn();
r('INFO', 'sql_mode = ' . ($mode ?: '(empty)'));

/* -------------------------------------------- host objects, and their case */
$all = $pdo->query('SELECT table_name AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN);
$exact = array_flip($all);
$lower = []; foreach ($all as $t) { $lower[strtolower($t)][] = $t; }
$need = ['view_ncd_clients', 'view_ncd_vital_signs', 'view_ncd_lab_orders', 'view_ncd_medications', 'ncds', 'vitael_sign', 'vital_sign',
         'clientts', 'appointement', 'orders', 'posologies', 'products', 'acts', 'diags', 'users', 'patients', 'services'];
$gone = []; $wrongCase = [];
foreach ($need as $n) {
    if (isset($exact[$n])) { continue; }
    if (isset($lower[$n])) { $wrongCase[] = $lower[$n][0] . ' (module expects ' . $n . ')'; }
    else { $gone[] = $n; }
}
if ($wrongCase) {
    r('FAIL', 'table names differ only in case: ' . implode(', ', $wrongCase),
      "On Linux `Clientts` and `clientts` are different tables. Rename each to the lower-case name, e.g.\n"
      . "  RENAME TABLE `Clientts` TO `clientts`;\n"
      . "(views: re-create them under the lower-case name). This usually means the dump came from a server with lower_case_table_names=0.");
}
$gone
    ? r('FAIL', 'Medisoft objects the module reads are missing: ' . implode(', ', $gone), "They belong to Medisoft's own NCD setup - run Medisoft's view scripts or contact Dynasoft.")
    : ($wrongCase ? null : r('PASS', 'all ' . count($need) . ' Medisoft tables/views the module reads are present, with the right case'));
$mixed = array_values(array_filter($all, fn($t) => $t !== strtolower($t)));
if ($mixed && !$wrongCase) { r('INFO', count($mixed) . ' other table(s) have capitals (' . implode(', ', array_slice($mixed, 0, 6)) . (count($mixed) > 6 ? ' ...' : '') . ') - fine for the module, but Medisoft pages written on Windows may use another case'); }

/* views whose definer does not exist here break with "definer does not exist" */
try {
    $bad = $pdo->query("SELECT v.table_name, v.definer FROM information_schema.views v
                         WHERE v.table_schema = DATABASE()
                           AND NOT EXISTS (SELECT 1 FROM mysql.user u WHERE CONCAT(u.user, '@', u.host) = v.definer)")->fetchAll();
    if ($bad) {
        r('FAIL', count($bad) . ' view(s) name a DEFINER that does not exist on this server: '
            . implode(', ', array_map(fn($b) => $b['table_name'] . ' (' . $b['definer'] . ')', array_slice($bad, 0, 5))),
          "Views restored from the Windows dump still point at the Windows account. Re-create them, or create that account:\n"
          . "  sudo mysql -e \"CREATE USER IF NOT EXISTS 'root'@'%' IDENTIFIED BY '...'; GRANT ALL ON *.* TO 'root'@'%';\"  (or edit DEFINER= in the dump and re-import the views)");
    }
} catch (Throwable $e) { r('INFO', 'could not check view definers (' . $e->getMessage() . ') - needs SELECT on mysql.user'); }

/* ------------------------------------------------------------- privileges */
$grants = implode("\n", $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN));
$needPriv = ['CREATE', 'ALTER', 'DROP', 'CREATE VIEW', 'REFERENCES', 'INSERT', 'UPDATE', 'DELETE', 'SELECT'];
$global = preg_match('/GRANT ALL PRIVILEGES ON \*\.\*/i', $grants) === 1;
$lack = [];
if (!$global) {
    foreach ($needPriv as $p) {
        if (!preg_match('/GRANT[^\n]*\b' . preg_quote($p, '/') . '\b[^\n]* ON (\*\.\*|`' . preg_quote($name, '/') . '`\.\*)/i', $grants)
            && !preg_match('/GRANT ALL PRIVILEGES ON `' . preg_quote($name, '/') . '`\.\*/i', $grants)) { $lack[] = $p; }
    }
}
$lack
    ? r('FAIL', 'the account lacks ' . implode(', ', $lack) . ' on ' . $name . ' - migration 001 needs them',
        "sudo mysql -e \"GRANT ALL PRIVILEGES ON *.* TO '" . $user . "'@'localhost'; FLUSH PRIVILEGES;\"")
    : r('PASS', 'the account may create, alter, drop, create views and references' . ($global ? ' (all privileges)' : ' on ' . $name));

/* ---------------------------------------------------------- module state */
$ncd = array_values(array_filter($all, fn($t) => strpos($t, 'ncd_') === 0));
$ledger = in_array('ncd_schema_migrations', $ncd, true);
$applied = $ledger ? $pdo->query('SELECT version FROM ncd_schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN) : [];
r('INFO', count($ncd) . ' ncd_* object(s) here; ledger ' . ($ledger ? 'present, applied: ' . (implode(', ', $applied) ?: 'none') : 'absent (module not installed yet)'));
$cands = $pdo->query("SELECT table_schema AS s,
                             SUM(table_name IN ('patients','encounters','vitals','program_enrollments','schema_migrations')) AS hits,
                             SUM(table_name = 'clientts') AS host
                        FROM information_schema.tables
                       WHERE table_schema NOT IN ('mysql','information_schema','performance_schema','sys') AND table_schema <> DATABASE()
                       GROUP BY table_schema HAVING hits = 5 AND host = 0")->fetchAll(PDO::FETCH_COLUMN);
r('INFO', $cands ? 'old stand-alone HEARTS360 schema(s) on this server: ' . implode(', ', $cands) : 'no old stand-alone HEARTS360 schema on this server (fresh install)');

/* ---------------------------------------------------- writable folders */
$who = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? '?') : '?';
foreach (['db/backups' => 'backups', 'db/logs' => 'the module error log', 'bin/recompute_status.log' => 'the nightly log', 'api/sync.log' => 'the sync log'] as $d => $what) {
    $p = $mod . '/' . $d;
    $test = file_exists($p) ? $p : dirname($p);
    if (!is_writable($test)) {
        r('WARN', $d . ' is not writable by ' . $who . ' (' . $what . ')', PHP_OS_FAMILY === 'Windows'
            ? 'give the account Apache runs as write access to ' . $p . ' (Properties > Security)'
            : 'sudo chown ' . (is_dir($p) ? '-R ' : '') . 'www-data ' . $p . '   (hearts360-integrate.sh does this)');
    }
}

out();

function out(): void
{
    global $lines, $fails, $asJson;
    if ($asJson) {
        echo json_encode(['ok' => $fails === 0, 'fails' => $fails, 'lines' => $lines], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    } else {
        $c = ['PASS' => "\033[32m", 'WARN' => "\033[33m", 'FAIL' => "\033[31m", 'INFO' => "\033[36m"];
        $tty = function_exists('posix_isatty') && posix_isatty(STDOUT);
        foreach ($lines as $l) {
            echo ($tty ? $c[$l['level']] : '') . str_pad($l['level'], 4) . ($tty ? "\033[0m" : '') . '  ' . $l['msg'] . "\n";
            if ($l['fix'] !== '') { echo '      fix: ' . str_replace("\n", "\n           ", $l['fix']) . "\n"; }
        }
    }
    exit($fails ? 1 : 0);
}
