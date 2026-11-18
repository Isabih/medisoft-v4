<?php
/* =============================================================================
   transfert/deploy/migrate.php - apply the E-transfer migrations (2026-09-25)
   -----------------------------------------------------------------------------
   Runs, in file order, the migrations docs/RHIE_TRANSFER_WORKFLOW.md tells a
   site to run by hand with `mysql ... < file.sql`:
       db/migrations/2026_09_01_referral_rhie_transfer_fields.sql
       db/migrations/2026_09_02_referral_hie_transfer_v2.sql
       db/migrations/2026_09_02_referral_recorded_by.sql
       db/migrations/2026_09_02_users_rhie_profile.sql
       db/migrations/2026_09_06_rhie_transfer_sync_tracking.sql
       db/migrations/2026_10_30_referral_receiving_service.sql
   Every one of them is idempotent (information_schema checks, CREATE TABLE IF
   NOT EXISTS), so running all of them again is safe - that is what the guide
   says to do after a partial failure.

   Before running, it backs up the tables whose DATA the migrations update
   (referral, referral_feedback, referral_feedback_treatment, users) to a .sql
   file OUTSIDE the web root. encounter_main only gets new columns (no data
   change) and is too large to dump on every run, so it is not copied.

   Statements are run one by one on ONE connection (the files use session
   variables and PREPARE / EXECUTE). A statement of any other kind than the
   files use is refused, not run.

   ?run=yes   do it          (default: say what would be run, change nothing)
   Output: JSON {ok, backup, files:[{file, statements, ok, error?}]}
   Access: this machine, or a Medisoft session whose post is admin / titulaire.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(900);
ini_set('memory_limit', '512M');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('{"ok":false,"error":"Local access or an admin session is required."}'); }
$who = (string) ($_SESSION['valid_user'] ?? ($isLocal ? 'localhost' : 'unknown'));
session_write_close();

$ROOT = realpath(__DIR__ . '/../..');
$run  = ($_GET['run'] ?? '') === 'yes';
$out  = ['ok' => true, 'run' => $run, 'backup' => null, 'files' => []];

/** Split an SQL file into statements: ';' outside quotes and comments. */
function et_split_sql(string $sql): array
{
    $out = []; $buf = ''; $q = null; $n = strlen($sql);
    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        if ($q === null) {
            if ($c === '-' && ($sql[$i + 1] ?? '') === '-') { $e = strpos($sql, "\n", $i); $i = $e === false ? $n : $e; $buf .= "\n"; continue; }
            if ($c === '#') { $e = strpos($sql, "\n", $i); $i = $e === false ? $n : $e; $buf .= "\n"; continue; }
            if ($c === '/' && ($sql[$i + 1] ?? '') === '*') { $e = strpos($sql, '*/', $i + 2); $i = $e === false ? $n : $e + 1; continue; }
            if ($c === "'" || $c === '"' || $c === '`') { $q = $c; $buf .= $c; continue; }
            if ($c === ';') { if (trim($buf) !== '') { $out[] = trim($buf); } $buf = ''; continue; }
            $buf .= $c;
        } else {
            $buf .= $c;
            if ($c === '\\') { $buf .= $sql[++$i] ?? ''; continue; }
            if ($c === $q) {
                if (($sql[$i + 1] ?? '') === $q) { $buf .= $sql[++$i]; continue; }   /* '' inside a string */
                $q = null;
            }
        }
    }
    if (trim($buf) !== '') { $out[] = trim($buf); }
    return $out;
}

/** Only the statement kinds the five files use. */
function et_allowed(string $s): bool
{
    $s = ltrim($s);
    return (bool) preg_match('/^(SET\s|SELECT\s|PREPARE\s|EXECUTE\s|DEALLOCATE\s+PREPARE\s|CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s|UPDATE\s+referral(\s|_feedback\s))/i', $s);
}

try {
    require_once $ROOT . '/link.php';
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $dbh->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);   /* text protocol: PREPARE / EXECUTE / SET @x run as written */

    $files = array_merge(
        glob($ROOT . '/db/migrations/2026_09_*.sql') ?: [],
        glob($ROOT . '/db/migrations/2026_10_30_referral_receiving_service.sql') ?: []
    );
    sort($files);   /* September set, then 2026_10_30 receiving service */
    if (!$files) { throw new RuntimeException('no migration files in db/migrations/'); }

    /* ---- backup of the tables whose data changes ---- */
    if ($run) {
        $dirs = PHP_OS_FAMILY === 'Windows'
            ? ['C:\\xampp\\backups', 'C:\\medisoft-backups']
            : ['/opt/lampp/backups', '/var/backups/medisoft', '/var/tmp/medisoft-backups', rtrim(sys_get_temp_dir(), '/') . '/medisoft-backups'];
        $dir = null;
        foreach ($dirs as $d) {
            if (is_dir($d) ? is_writable($d) : @mkdir($d, 0770, true)) { $dir = $d; break; }
        }
        if ($dir === null) { throw new RuntimeException('no writable backup folder - create /opt/lampp/backups owned by the web server user'); }
        $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . DB_NAME . '-etransfer-' . date('Ymd-His') . '.sql';
        $fh = fopen($file, 'wb');
        fwrite($fh, "-- E-transfer pre-migration backup of " . DB_NAME . ' ' . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $here = array_flip($dbh->query('SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
        $rows = 0; $tables = 0;
        foreach (['referral', 'referral_feedback', 'referral_feedback_treatment', 'users'] as $t) {
            if (!isset($here[$t])) { continue; }
            $ddl = $dbh->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
            fwrite($fh, "DROP TABLE IF EXISTS `$t`;\n$ddl;\n");
            $tables++;
            $st = $dbh->query("SELECT * FROM `$t`");
            $batch = []; $cols = null;
            while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
                if ($cols === null) { $cols = '(`' . implode('`,`', array_keys($r)) . '`)'; }
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $dbh->quote((string) $v), $r)) . ')';
                $rows++;
                if (count($batch) >= 200) { fwrite($fh, "INSERT INTO `$t` $cols VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
            }
            if ($batch) { fwrite($fh, "INSERT INTO `$t` $cols VALUES\n" . implode(",\n", $batch) . ";\n"); }
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
        $out['backup'] = ['file' => $file, 'tables' => $tables, 'rows' => $rows, 'mb' => round(filesize($file) / 1048576, 2)];
    }

    /* ---- the migrations, in order; stop at the first failure ---- */
    foreach ($files as $f) {
        $stmts = et_split_sql((string) file_get_contents($f));
        $res = ['file' => basename($f), 'statements' => count($stmts), 'ok' => true];
        $bad = array_values(array_filter($stmts, fn($s) => !et_allowed($s)));
        if ($bad) {
            $res['ok'] = false;
            $res['error'] = 'refused (statement kind not expected in this migration): ' . substr(preg_replace('/\s+/', ' ', $bad[0]), 0, 120);
            $out['files'][] = $res; $out['ok'] = false; break;
        }
        if ($run) {
            try {
                foreach ($stmts as $s) {
                    $st = $dbh->query($s);          /* query(), not exec(): SELECT 1 results are read and closed */
                    if ($st instanceof PDOStatement) { $st->fetchAll(); $st->closeCursor(); }
                }
            } catch (Throwable $e) {
                $res['ok'] = false; $res['error'] = $e->getMessage();
                $out['files'][] = $res; $out['ok'] = false;
                error_log('[etransfer] migration ' . basename($f) . ' FAILED: ' . $e->getMessage());
                break;
            }
        }
        $out['files'][] = $res;
    }
    if ($run && $out['ok']) { error_log('[etransfer] migrations applied by ' . $who . '; backup ' . ($out['backup']['file'] ?? '-')); }
} catch (Throwable $e) {
    $out['ok'] = false;
    $out['error'] = $e->getMessage();
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
