<?php
/* =============================================================================
   fp/db/summary.php - READ-ONLY one-screen summary for settings/dashboard.php
   (PF Deployment), added 2026-09-24. Same idea as hearts360/db/summary.php.
   -----------------------------------------------------------------------------
   One small JSON that says what the end user needs to see:
     - database, MySQL version
     - FP tables and views: expected / present / missing / broken
       (expected = every fp_ object the migrations create - read from the
        migration files themselves, so a new migration needs no change here)
     - migrations applied / pending, ledger present or not
     - billing rules, the two go/no-go health checks, the maternity link
     - the newest backup (same folders backup.php writes to, Windows and Linux)
     - ONE state that tells the page what to do next:
         ready    everything is in place
         install  no FP tables at all          -> migrate.php?action=up (automatic)
         update   a migration is pending       -> backup, then ?action=up (automatic)
         heal     all applied, an object lost  -> heal.php (automatic, creates only what is missing)
         adopt    FP tables but no ledger      -> ?action=adopt (a person clicks)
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

try {
    require_once __DIR__ . '/../../link.php';
    require_once __DIR__ . '/../api/site-constants.php';
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    /* ---- expected objects, from the migration files ---- */
    $rx = '/CREATE\s+(?:OR\s+REPLACE\s+)?(?:ALGORITHM\s*=\s*\w+\s+)?(?:DEFINER\s*=\s*\S+\s+)?(?:SQL\s+SECURITY\s+\w+\s+)?(TABLE|VIEW)\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(fp_\w+)`?/i';
    $expT = ['fp_schema_migrations' => true]; $expV = [];
    $files = [];
    foreach (glob(__DIR__ . '/migrations/*') ?: [] as $f) {
        if (preg_match('/^(\d+)_.*\.php$/', basename($f), $m)) { $files[] = $m[1]; }
        if (preg_match_all($rx, (string) file_get_contents($f), $mm, PREG_SET_ORDER)) {
            foreach ($mm as $x) { if (strtoupper($x[1]) === 'VIEW') { $expV[$x[2]] = true; } else { $expT[$x[2]] = true; } }
        }
    }
    sort($files);
    $expT = array_keys($expT); sort($expT);
    $expV = array_keys($expV); sort($expV);

    /* ---- what is there ---- */
    $present = [];
    foreach ($dbh->query("SELECT table_name n, table_type t FROM information_schema.tables
                           WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'")->fetchAll(PDO::FETCH_NUM) as [$n, $t]) {
        $present[$n] = $t === 'VIEW' ? 'view' : 'table';
    }
    $missT = array_values(array_filter($expT, fn($n) => !isset($present[$n])));
    $missV = array_values(array_filter($expV, fn($n) => !isset($present[$n])));
    $broken = [];
    foreach ($expV as $v) {
        if (!isset($present[$v])) { continue; }
        try { $dbh->query("SELECT 1 FROM `$v` WHERE 0 = 1")->fetchAll(); } catch (Throwable $e) { $broken[] = $v; }
    }

    /* ---- migrations ---- */
    $hasLedger = isset($present['fp_schema_migrations']);
    $applied = [];
    if ($hasLedger) { $applied = $dbh->query('SELECT version FROM fp_schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN); }
    $pending = array_values(array_diff($files, $applied));
    $fpTables = count(array_filter($present, fn($t) => $t === 'table'));
    $preExisting = !$hasLedger && isset($present['fp_consultations']);

    /* ---- billing rules ---- */
    $billing = ['rules' => null, 'orphans' => null];
    if (isset($present['fp_method_acts'])) {
        try {
            $billing['rules'] = (int) $dbh->query('SELECT COUNT(*) FROM fp_method_acts WHERE active = 1')->fetchColumn();
            $billing['orphans'] = (int) $dbh->query('SELECT COUNT(*) FROM fp_method_acts ma LEFT JOIN acts a ON a.act_id = ma.act_id
                                                     WHERE ma.active = 1 AND a.act_id IS NULL')->fetchColumn();
        } catch (Throwable $e) { /* reported as unknown */ }
    }

    /* ---- the two go/no-go checks (same as status.php) ---- */
    $health = [];
    try {
        $st = $dbh->prepare('SELECT service FROM services WHERE id = ?');
        $st->execute([FP_SERVICE_ID]);
        $svc = strtoupper(trim((string) $st->fetchColumn()));
        if (!in_array($svc, FP_SERVICE_NAMES, true)) { $health[] = 'services id ' . FP_SERVICE_ID . ' is not the PF service'; }
    } catch (Throwable $e) { $health[] = 'services table unreadable'; }
    try {
        $un = [];
        foreach ($dbh->query('SELECT ip.insu_id, i.insurance FROM patients p
                               JOIN insurance_patients ip ON ip.id = p.insurance_id
                               LEFT JOIN insurances i ON i.id = ip.insu_id
                              GROUP BY ip.insu_id, i.insurance') as $r) {
            $id = (int) $r['insu_id'];
            if ($id > 0 && !array_key_exists($id, FP_PRICE_COLUMN_MAP)) { $un[] = ((string) $r['insurance'] ?: '?'); }
        }
        if ($un) { $health[] = count($un) . ' insurance(s) with no FP price column: ' . implode(', ', $un); }
    } catch (Throwable $e) { /* not a go/no-go failure */ }

    /* ---- maternity link (postpartum figures read zero without it) ---- */
    $maternity = ['sources' => [], 'linked' => [], 'state' => 'n/a'];
    if (isset($present['fp_v_deliveries'])) {
        try {
            $def = (string) (($dbh->query('SHOW CREATE VIEW fp_v_deliveries')->fetch())['Create View'] ?? '');
            foreach (['maternity' => 'date_time_delivery', 'maternal_records' => 'delivery_datetime'] as $t => $col) {
                $q = $dbh->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
                $q->execute([$t, $col]);
                if ((int) $q->fetchColumn() > 0) {
                    $maternity['sources'][] = $t;
                    if (stripos($def, $t) !== false) { $maternity['linked'][] = $t; }
                }
            }
            $maternity['state'] = !$maternity['sources'] ? 'n/a' : (count($maternity['linked']) === count($maternity['sources']) ? 'linked' : 'not-linked');
        } catch (Throwable $e) { $maternity['state'] = 'unknown'; }
    }

    /* ---- newest backup: the same folders backup.php writes to ---- */
    $dirs = PHP_OS_FAMILY === 'Windows'
        ? ['C:\\xampp\\backups', 'C:\\medisoft-backups']
        : ['/opt/lampp/backups', '/var/backups/medisoft', '/var/tmp/medisoft-backups', rtrim(sys_get_temp_dir(), '/') . '/medisoft-backups'];
    $backup = null; $kept = 0;
    foreach ($dirs as $d) {
        foreach (glob(rtrim($d, '/\\') . DIRECTORY_SEPARATOR . DB_NAME . '-*.sql') ?: [] as $f) {
            $kept++;
            if ($backup === null || filemtime($f) > $backup['mtime']) {
                $backup = ['file' => basename($f), 'folder' => $d, 'mtime' => filemtime($f), 'bytes' => filesize($f)];
            }
        }
    }

    /* ---- a few numbers for the end user ---- */
    $counts = [];
    foreach (['clients' => 'fp_enrollments', 'consultations' => 'fp_consultations', 'appointments' => 'fp_appointments'] as $k => $t) {
        if (!isset($present[$t])) { continue; }
        try { $counts[$k] = (int) $dbh->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); } catch (Throwable $e) { $counts[$k] = null; }
    }

    /* ---- one state ---- */
    if ($preExisting)                         { $state = 'adopt'; }
    elseif (!$hasLedger && $fpTables === 0)   { $state = 'install'; }
    elseif ($pending)                         { $state = 'update'; }
    elseif ($missT || $missV || $broken)      { $state = 'heal'; }
    else                                      { $state = 'ready'; }

    echo json_encode([
        'ok'         => true,
        'database'   => DB_NAME,
        'mysql'      => (string) $dbh->query('SELECT VERSION()')->fetchColumn(),
        'os'         => PHP_OS_FAMILY,
        'local'      => $isLocal,
        'state'      => $state,
        'tables'     => ['expected' => count($expT), 'present' => count($expT) - count($missT), 'missing' => $missT],
        'views'      => ['expected' => count($expV), 'present' => count($expV) - count($missV) - count($broken), 'missing' => $missV, 'broken' => $broken],
        'migrations' => ['total' => count($files), 'applied' => count($applied), 'pending' => $pending, 'ledger' => $hasLedger],
        'billing'    => $billing,
        'health'     => $health,
        'maternity'  => $maternity,
        'backup'     => $backup ? ['file' => $backup['file'], 'folder' => $backup['folder'], 'age_h' => round((time() - $backup['mtime']) / 3600, 1),
                                   'mb' => round($backup['bytes'] / 1048576, 1), 'kept' => $kept] : null,
        'counts'     => $counts,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
