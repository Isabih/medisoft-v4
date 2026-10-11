<?php
/**
 * bin/ubuntu/probe.php - run ONE module endpoint (or all of them) from the command
 * line, signed in as a Medisoft admin, and show the real error when it crashes.
 * Command line only, GET only (reads, never writes). Added 2026-09-23.
 *
 *   sudo -u www-data php bin/ubuntu/probe.php medication-stock
 *   sudo -u www-data php bin/ubuntu/probe.php medication-stock "medication_id=3"
 *   sudo -u www-data php bin/ubuntu/probe.php all
 *
 * Why: when an endpoint answers "HTTP 500 / Data: null" the browser only knows it
 * crashed. The reason is in Apache's error log, which on Ubuntu is root-only
 * (/var/log/apache2/error.log, mode 640 root:adm), so db/errorlog.php cannot read
 * it either. This runs the same file in a fresh PHP process and prints the fatal
 * error with its file and line.
 * Note: this uses the command-line PHP. If Apache runs a different PHP version
 * (hearts360-integrate.sh step 1 says so), a crash that only happens there shows
 * up in: sudo tail -n 50 /var/log/apache2/error.log
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('probe: command line only'); }

$api = realpath(__DIR__ . '/../../api');
$arg = $argv[1] ?? '';
if ($arg === '') { fwrite(STDERR, "usage: php probe.php <endpoint|all> [query]\n"); exit(2); }

if ($arg === 'all') {
    $eps = ['me', 'health', 'users', 'patients', 'worklist', 'worklist-summary', 'dashboard', 'facility-dashboard', 'followup',
            'appointment-report', 'daily-activity-report', 'reports-hmis', 'settings', 'medication-stock', 'medication-availability',
            'catalogs', 'screenings', 'screenings-unified', 'transfers', 'ms-vitals', 'facilities', 'visit-checkins',
            'medisoft-products', 'medisoft-acts', 'acts', 'locations', 'medisoft-services', 'medisoft-waiting-list', 'consumables'];
    /* the screens of one patient's file, for the most recently enrolled patient */
    $pid = 0;
    try {
        ob_start(); require_once __DIR__ . '/../../includes/db_link.php'; ob_end_clean();
        $pid = (int) ncd_pdo()->query('SELECT id FROM ncd_patients ORDER BY id DESC LIMIT 1')->fetchColumn();
    } catch (Throwable $e) { while (ob_get_level() > 0) { ob_end_clean(); } }
    $withPid = [];
    if ($pid > 0) {
        foreach (['patient-overview', 'vitals-trends', 'vitals', 'encounters', 'medications', 'lab-tests', 'lab-results', 'appointments',
                  'complaints', 'diagnoses', 'ncd-diagnoses', 'rapid-tests', 'hie-records', 'patient-file', 'get-patient-insurance', 'consumables'] as $e2) {
            $withPid[] = [$e2, 'patient_id=' . $pid];
        }
    }
    $bad = 0;
    foreach (array_merge(array_map(fn($e) => [$e, ''], $eps), $withPid) as [$ep, $q]) {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($ep) . ($q !== '' ? ' ' . escapeshellarg($q) : '') . ' --short 2>&1';
        $out = trim((string) shell_exec($cmd));
        if (strpos($out, 'OK ') !== 0) { $bad++; }
        echo $out, "\n";
    }
    echo $bad ? "\n$bad endpoint(s) need attention - run: php probe.php <name> for the full error\n" : "\nevery endpoint answered\n";
    exit($bad ? 1 : 0);
}

$ep = preg_replace('/[^a-z0-9_-]/i', '', preg_replace('/\.php$/', '', $arg));
$file = $api . '/' . $ep . '.php';
if (!is_file($file)) { fwrite(STDERR, "no endpoint api/$ep.php\n"); exit(2); }
$short = in_array('--short', $argv, true);
$query = '';
foreach (array_slice($argv, 2) as $a) { if ($a !== '--short') { $query = $a; } }

if (getenv('PROBE_CHILD') === '1') {
    /* ---- child: a signed-in Medisoft admin, the way authentificating.php leaves the session ---- */
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', 'php://stderr');           // PDO errors the endpoint logs land on stderr
    ob_start();
    session_save_path(sys_get_temp_dir());
    @session_start();
    $_SESSION = ['user_id' => 1, 'valid_user' => 'probe', 'name' => 'Probe (command line)', 'post' => 'admin'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['SCRIPT_NAME'] = '/hie/medisoft/hearts360/api/' . $ep . '.php';
    $_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'] . ($query !== '' ? '?' . $query : '');
    parse_str($query, $_GET);
    $_REQUEST = $_GET;
    register_shutdown_function(static function (): void {
        $e = error_get_last();
        if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            fwrite(STDERR, "\n@@PROBE_FATAL@@" . $e['message'] . '  (' . $e['file'] . ':' . $e['line'] . ")\n");
        }
        while (ob_get_level() > 0) { ob_end_flush(); }
    });
    chdir(dirname($file));
    require $file;
    exit;
}

/* ---- parent: run the endpoint in a fresh PHP and read what it answered ---- */
$t0 = microtime(true);
$proc = proc_open([PHP_BINARY, __FILE__, $ep, $query], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, ['PROBE_CHILD' => '1'] + getenv());
$body = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
fclose($pipes[1]); fclose($pipes[2]); proc_close($proc);
$ms = (int) round((microtime(true) - $t0) * 1000);
$fatal = preg_match('/@@PROBE_FATAL@@(.+)/', $err, $fm) ? trim($fm[1]) : null;
$pdoLog = preg_match_all('/PDO error: (.+)/', $err, $pm) ? array_unique($pm[1]) : [];
$j = json_decode(trim($body), true);
if ($fatal !== null || !is_array($j)) {
    $why = $fatal ?? ('not JSON: ' . substr(trim(strip_tags($body . ' ' . $err)), 0, 400));
    echo $short ? sprintf("CRASH    %-22s %s\n", $ep, $why)
                : "CRASH  api/$ep.php - this is what the browser shows as HTTP 500 / Data: null\n\n  $why\n\n" . hint($why) . "\n";
    exit(1);
}
if (($j['source'] ?? '') === 'empty-backend-placeholder') {
    $why = $pdoLog ? implode(' | ', $pdoLog) : 'a query failed';
    echo $short ? sprintf("DEGRADED %-22s %s\n", $ep, substr($why, 0, 220))
                : "DEGRADED  api/$ep.php answered, but empty: a query failed against this database\n\n  $why\n\n" . hint($why) . "\n";
    exit(1);
}
if (($j['ok'] ?? true) === false) {
    printf("ERROR    %-22s %s\n", $ep, substr((string) ($j['error'] ?? json_encode($j)), 0, 220));
    exit(1);
}
$d = $j['data'] ?? $j;
printf("OK       %-22s %5d ms  %s\n", $ep . ($query !== '' ? '*' : ''), $ms, is_array($d) && array_is_list($d) ? count($d) . ' row(s)' : 'keys: ' . implode(',', array_slice(array_keys((array) $d), 0, 6)));
if (!$short) { echo "\n", substr(json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 1500), "\n"; }
exit(0);

function hint(string $m): string
{
    $h = [
        'undefined function mysqli'  => 'The PHP running this lacks the MySQL extension:  sudo apt install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-mysql',
        'undefined function mb_'     => 'mbstring is missing:  sudo apt install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-mbstring',
        'undefined function curl_'   => 'curl is missing:  sudo apt install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-curl',
        'Failed opening required'    => 'A file is missing or has another case on disk - Linux file names are case-sensitive (Link.php is not link.php).',
        'failed to open stream'      => 'A file is missing, has another case on disk, or is not readable by www-data.',
        'Permission denied'          => 'www-data cannot read or write a file here:  sudo chown -R www-data /path/to/hearts360',
        'Unknown column'             => 'This Medisoft database has another column name than the module expects - compare the table on Windows and here (SHOW COLUMNS FROM <table>).',
        "doesn't exist"              => 'A table/view is missing here, or has another case (on Linux `Products` is not `products`).',
        'Allowed memory size'        => 'Raise memory_limit in /etc/php/*/apache2/php.ini (256M or more) and restart Apache.',
        'Maximum execution time'     => 'The query is too slow here - usually a missing index on a big Medisoft table (products, orders, vital_sign).',
        'Cannot redeclare'           => 'Two copies of a file are loaded - usually a duplicate include with a different path case.',
        'must be of type'            => 'A value of an unexpected type came back from the database (NULL where a number was expected) - PHP 8 is stricter than the Windows PHP.',
        'Unsupported operand'        => 'Arithmetic on a NULL/string column - PHP 8 refuses what older PHP allowed.',
    ];
    foreach ($h as $needle => $fix) { if (stripos($m, $needle) !== false) { return '  likely fix: ' . $fix; } }
    return '  Send this line to the developer - it names the file and line that crashed.';
}

