<?php
/* =============================================================================
   eye/db/migrate.php - Eye-care database migration runner
   -----------------------------------------------------------------------------
   Same idea and same pages as fp/db/migrate.php. The module's files reach a centre by `git pull`;
   the database cannot travel that way, so this page brings the centre's schema up to what the
   pulled code expects. A new centre applies every migration; an existing one only the new ones.

   Each migration is a PHP file in db/migrations/ named NNN_slug.php returning:

       return [
         'name'   => 'human readable',
         'up'     => function (PDO $dbh, callable $say) { ... },   // makes the change; repeatable
         'verify' => function (PDO $dbh): bool { ... },            // "is this centre already in the state up() produces?"
       ];

   Applied migrations are recorded in eye_schema_migrations with a checksum of the file, so an edited
   migration is reported rather than silently re-run. A migration applied at any centre must never be
   edited: fix forward with a new number.

   SAFETY
   ------
   * localhost only, like every other page in db/ (and like fp/db/migrate.php).
   * Migrations make their changes through eye_mig_exec(), which refuses any statement that is not
     CREATE / ALTER / DROP / INSERT / UPDATE / DELETE on an eye_ object: a migration that tried to touch a
     host table is refused, not executed.
   * MySQL commits DDL implicitly, so a migration cannot be rolled back as a transaction. The run STOPS at
     the first failure and records nothing for that migration; every migration is written to be repeatable.
   * Nothing runs until you open ?action=up: the default page only reports.

   PAGES
   -----
     (default)       status - what is applied, what is pending. Changes nothing.
     ?action=up      apply every pending migration, in order.
     ?action=adopt   for a centre whose eye_ tables were created before this runner (for example by the
                     earlier care-modal build): verify each migration's end state is already present and
                     record it as applied WITHOUT running it. Refuses a migration whose state is not there.
   ============================================================================= */

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(600);
$cli = PHP_SAPI === 'cli';
if (!$cli) header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!$cli && !in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
if ($cli && isset($argv[1])) parse_str(implode('&', array_slice($argv, 1)), $_GET);   // php migrate.php action=up

if (!$cli && session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
require_once __DIR__ . '/../../link.php';   /* DB_* constants + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* =============================================================================
   Helpers available to every migration file
   ============================================================================= */

function eye_mig_table_exists(PDO $dbh, string $name): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$name]);
    return (int)$st->fetchColumn() > 0;
}

function eye_mig_column_exists(PDO $dbh, string $table, string $column): bool {
    $st = $dbh->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
    $st->execute([$table, $column]);
    return (int)$st->fetchColumn() > 0;
}

/** The boundary guard: eye_ objects only. */
function eye_mig_statement_allowed(string $s): bool {
    return (bool)preg_match(
        '/^\s*(CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`?eye_'
        . '|ALTER\s+TABLE\s+`?eye_'
        . '|INSERT\s+(IGNORE\s+)?INTO\s+`?eye_'
        . '|REPLACE\s+INTO\s+`?eye_'
        . '|UPDATE\s+`?eye_'
        . '|DELETE\s+FROM\s+`?eye_'
        . '|DROP\s+(TABLE|VIEW)\s+(IF\s+EXISTS\s+)?`?eye_'
        . '|CREATE\s+(UNIQUE\s+)?INDEX\s+`?eye_)/i', $s);
}

/** Runs one statement if it stays inside the eye_ prefix; throws otherwise (the migration then stops, unrecorded). */
function eye_mig_exec(PDO $dbh, string $sql): void {
    if (!eye_mig_statement_allowed($sql)) {
        throw new RuntimeException('Refused by the eye_ boundary guard: ' . substr(trim(preg_replace('/\s+/', ' ', $sql)), 0, 90));
    }
    $dbh->exec($sql);
}

/* =============================================================================
   The ledger
   ============================================================================= */

function eye_mig_ensure_ledger(PDO $dbh): void {
    $dbh->exec(
        "CREATE TABLE IF NOT EXISTS eye_schema_migrations (
           version     VARCHAR(10)  NOT NULL PRIMARY KEY,
           name        VARCHAR(160) NOT NULL,
           checksum    CHAR(40)     NOT NULL,
           applied_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
           applied_by  VARCHAR(80)  NULL,
           adopted     TINYINT(1)   NOT NULL DEFAULT 0,
           duration_ms INT UNSIGNED NULL
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function eye_mig_applied(PDO $dbh): array {
    if (!eye_mig_table_exists($dbh, 'eye_schema_migrations')) return [];
    $out = [];
    foreach ($dbh->query("SELECT * FROM eye_schema_migrations ORDER BY version") as $r) $out[$r['version']] = $r;
    return $out;
}

/* =============================================================================
   Discovery
   ============================================================================= */

function eye_mig_discover(): array {
    $files = glob(__DIR__ . '/migrations/*.php') ?: [];
    sort($files, SORT_STRING);
    $out = [];
    foreach ($files as $f) {
        $base = basename($f, '.php');
        if (!preg_match('/^(\d{3})_(.+)$/', $base, $m)) continue;
        $desc = require $f;
        if (!is_array($desc)) continue;
        $out[] = [
            'version' => $m[1], 'slug' => $m[2], 'file' => $f,
            'name'    => (string)($desc['name'] ?? $m[2]),
            'up'      => $desc['up'] ?? null,
            'verify'  => $desc['verify'] ?? null,
            'checksum'=> sha1((string)@file_get_contents($f)),
        ];
    }
    return $out;
}

/* =============================================================================
   Page
   ============================================================================= */

$action = $_GET['action'] ?? '';
$dbName = (string)$dbh->query('SELECT DATABASE()')->fetchColumn();
$all    = eye_mig_discover();
$esc    = fn($s) => $cli ? (string)$s : htmlspecialchars((string)$s);
$pre    = $cli ? '' : '<pre>';
$endpre = $cli ? "\n" : '</pre>';

echo $cli ? '' : '<h2>Eye-care database migrations</h2>';
echo $pre;
printf("Database: %s\nPHP %s - MySQL %s\n%s\n\n", $esc($dbName), PHP_VERSION, $dbh->query('SELECT VERSION()')->fetchColumn(), date('Y-m-d H:i'));

if (!$all) { exit("No migration files found in db/migrations/." . $endpre); }

$hasLedger = eye_mig_table_exists($dbh, 'eye_schema_migrations');
$applied   = eye_mig_applied($dbh);
$pending   = array_values(array_filter($all, fn($m) => !isset($applied[$m['version']])));

/* eye_ tables but no ledger: created before this runner existed. */
$preExisting = !$hasLedger && eye_mig_table_exists($dbh, 'eye_visit');

/* ---------------------------------------------------------------- STATUS -- */
if ($action === '') {
    echo "MIGRATIONS\n";
    foreach ($all as $m) {
        $a = $applied[$m['version']] ?? null;
        $state = $a ? ($a['adopted'] ? 'adopted ' : 'applied ') . substr((string)$a['applied_at'], 0, 16) : 'PENDING';
        printf("  %-4s %-58s %s\n", $m['version'], substr($m['name'], 0, 58), $state);
        if ($a && $a['checksum'] !== $m['checksum']) {
            echo "       ^ NOTE: this file differs from the one recorded when it was applied here.\n"
               . "         A migration must never be edited after release - fix forward with a new number.\n"
               . "         (Expected once if this centre ran the earlier care-modal build's runner.)\n";
        }
    }
    printf("\n%d applied, %d pending.\n", count($applied), count($pending));

    if ($preExisting) {
        echo "\nThis database has eye_ tables but no migration ledger - they were created before this runner.\n"
           . "Use ?action=adopt: it checks that each migration's end state is ALREADY present and records it as\n"
           . "applied without running anything. It refuses a migration whose state is missing.\n";
        echo "\nActions:\n  ?action=adopt   record the state this database is already in\n";
    } elseif ($pending) {
        echo "\nPending:\n";
        foreach ($pending as $m) printf("  %-4s %s\n", $m['version'], $m['name']);
        echo "\nActions:\n  ?action=up      apply the pending migrations, in order\n";
        echo "\nTake a backup first (the same way as for FP: fp/db/backup.php?run=yes).\n";
    } else {
        echo "\nUp to date - nothing to apply.\nHealth check: db/selftest.php\n";
    }
    exit($endpre);
}

$user = (string)($_SESSION['name'] ?? 'installer');

/* ----------------------------------------------------------------- ADOPT -- */
if ($action === 'adopt') {
    if ($hasLedger && $applied) exit("Already tracked - nothing to adopt." . $endpre);
    eye_mig_ensure_ledger($dbh);
    $ins = $dbh->prepare("INSERT INTO eye_schema_migrations (version, name, checksum, applied_by, adopted) VALUES (?,?,?,?,1)");
    $adopted = 0; $stopped = null;
    foreach ($all as $m) {
        if (isset($applied[$m['version']])) continue;
        $ok = $m['verify'] ? (bool)($m['verify'])($dbh) : false;
        printf("  %-4s %-58s %s\n", $m['version'], substr($m['name'], 0, 58), $ok ? 'state present - recorded' : 'STATE MISSING');
        if (!$ok) { $stopped = $m; break; }
        $ins->execute([$m['version'], $m['name'], $m['checksum'], $user]);
        $adopted++;
    }
    printf("\n%d migration(s) adopted.\n", $adopted);
    if ($stopped) {
        printf("\nSTOPPED at %s - this database is not actually in that state.\n"
             . "Adoption records history; it does not create anything. Run ?action=up to apply the rest for real.\n", $stopped['version']);
    } else {
        echo "This database is now tracked. Future changes: git pull, then ?action=up.\n";
    }
    exit($endpre);
}

/* -------------------------------------------------------------------- UP -- */
if ($action !== 'up') exit("Unknown action." . $endpre);

if ($preExisting) {
    exit("REFUSED. This database has eye_ tables but no migration ledger.\n"
       . "Run ?action=adopt first so the runner knows what is already installed." . $endpre);
}
if (!$pending) exit("Nothing pending - the database is up to date." . $endpre);

eye_mig_ensure_ledger($dbh);
$ins = $dbh->prepare("INSERT INTO eye_schema_migrations (version, name, checksum, applied_by, adopted, duration_ms) VALUES (?,?,?,?,0,?)");

$done = 0;
foreach ($pending as $m) {
    printf("\n--- %s  %s ---\n", $m['version'], $m['name']);
    $say = function (string $line) use ($esc) { echo '    ' . $esc($line) . "\n"; };
    $t0 = microtime(true);
    try {
        if (!$m['up']) throw new RuntimeException('This migration has no up() step.');
        ($m['up'])($dbh, $say);
        if ($m['verify'] && !($m['verify'])($dbh)) throw new RuntimeException('The migration ran but its end state is not there (verify failed).');
        $ms = (int)round((microtime(true) - $t0) * 1000);
        $ins->execute([$m['version'], $m['name'], $m['checksum'], $user, $ms]);
        $done++;
        $say(sprintf('OK (%d ms)', $ms));
    } catch (Throwable $e) {
        echo "    FAILED: " . $esc($e->getMessage()) . "\n";
        echo "\nSTOPPED at migration {$m['version']}. It was NOT recorded as applied.\n"
           . "MySQL commits DDL as it goes, so part of this migration may have taken effect. Every migration here\n"
           . "is written to be safely repeatable: fix the cause and run ?action=up again.\n";
        exit($endpre);
    }
}

printf("\n%d migration(s) applied. Database is up to date.\n", $done);
echo "\nNext: db/selftest.php to confirm the module is healthy.\n";
echo $endpre;
