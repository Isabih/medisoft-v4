<?php
/* =============================================================================
   fp/db/migrate.php - FP database migration runner
   -----------------------------------------------------------------------------
   The module's files reach each health centre by `git pull`. The database
   cannot travel that way, so this page is what brings a centre's schema up to
   whatever the pulled code expects. One page covers both cases:

     * a NEW centre  - no fp_ objects yet; every migration runs in order.
     * an EXISTING centre - already on an older version; only the migrations
       that arrived since run.

   It replaces the hand-run sequence (install.php -> install-billing.php ->
   maternity-link.php) that had to be remembered in the right order, and it is
   what makes a schema change safe to ship: add a numbered file, pull, run this.

   HOW IT WORKS
   ------------
   Each migration is a PHP file in db/migrations/ named NNN_slug.php that
   returns a descriptor:

       return [
         'name'   => 'human readable',
         'sql'    => __DIR__ . '/NNN_slug.sql',   // optional: statements to run
         'up'     => function (PDO $dbh, callable $say) { ... },  // optional
         'after'  => function (PDO $dbh, callable $say) { ... },  // optional
         'verify' => function (PDO $dbh): bool { ... },           // optional
       ];

   'sql' runs first, then 'up', then 'after'. 'verify' answers "is this centre
   already in the state this migration produces?" - used only when adopting a
   database that predates the runner.

   Applied migrations are recorded in fp_schema_migrations with a checksum of
   the file, so an edited migration is reported rather than silently re-run.
   A migration that has been applied at any centre must never be edited: fix
   forward with a new number.

   SAFETY
   ------
   * localhost only, like every other page in db/.
   * Statements are checked before execution: only objects carrying the fp_
     prefix may be created or altered. A migration that tried to touch a host
     table would be refused, not executed.
   * MySQL commits DDL implicitly, so a migration cannot be rolled back as a
     transaction. The run therefore STOPS at the first failure and records
     nothing for that migration - re-run after fixing, since every migration
     here is written to be safely repeatable.
   * Nothing runs until you click through: the default page only reports.

   PAGES
   -----
     (default)          status - what is applied, what is pending. Changes nothing.
     ?action=up         apply every pending migration, in order.
     ?action=adopt      for a centre that installed FP before this runner
                        existed: verify each migration's end state is already
                        present and record it as applied WITHOUT running it.
                        Refuses any migration whose state is not actually there.
   ============================================================================= */

error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(600);
header('Content-Type: text/html; charset=utf-8');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }

require_once __DIR__ . '/../../link.php';   /* DB_* constants + $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/* =============================================================================
   Helpers available to every migration file
   ============================================================================= */

function fp_mig_table_exists(PDO $dbh, string $name): bool {
    $st = $dbh->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?");
    $st->execute([$name]);
    return (int)$st->fetchColumn() > 0;
}

function fp_mig_all_exist(PDO $dbh, array $names): bool {
    foreach ($names as $n) if (!fp_mig_table_exists($dbh, $n)) return false;
    return true;
}

/** True when an ENUM column already allows $value. */
function fp_mig_enum_has(PDO $dbh, string $table, string $column, string $value): bool {
    try {
        $st = $dbh->prepare(
            "SELECT column_type FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        $type = (string)$st->fetchColumn();
    } catch (Throwable $e) { return false; }
    return $type !== '' && stripos($type, "'" . $value . "'") !== false;
}

/* =============================================================================
   The ledger
   ============================================================================= */

function fp_mig_ensure_ledger(PDO $dbh): void {
    $dbh->exec(
        "CREATE TABLE IF NOT EXISTS fp_schema_migrations (
           version     VARCHAR(10)  NOT NULL PRIMARY KEY,
           name        VARCHAR(160) NOT NULL,
           checksum    CHAR(40)     NOT NULL,
           applied_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
           applied_by  VARCHAR(80)  NULL,
           adopted     TINYINT(1)   NOT NULL DEFAULT 0,
           duration_ms INT UNSIGNED NULL
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function fp_mig_applied(PDO $dbh): array {
    if (!fp_mig_table_exists($dbh, 'fp_schema_migrations')) return [];
    $out = [];
    foreach ($dbh->query("SELECT * FROM fp_schema_migrations ORDER BY version") as $r) {
        $out[$r['version']] = $r;
    }
    return $out;
}

/* =============================================================================
   Discovery
   ============================================================================= */

/** Every migration on disk, ordered by version. */
function fp_mig_discover(): array {
    $files = glob(__DIR__ . '/migrations/*.php') ?: [];
    sort($files, SORT_STRING);
    $out = [];
    foreach ($files as $f) {
        $base = basename($f, '.php');
        if (!preg_match('/^(\d{3})_(.+)$/', $base, $m)) continue;   /* helpers/libs ignored */
        $desc = require $f;
        if (!is_array($desc)) continue;
        $out[] = [
            'version'  => $m[1],
            'slug'     => $m[2],
            'file'     => $f,
            'name'     => (string)($desc['name'] ?? $m[2]),
            'sql'      => $desc['sql']    ?? null,
            'up'       => $desc['up']     ?? null,
            'after'    => $desc['after']  ?? null,
            'verify'   => $desc['verify'] ?? null,
            'checksum' => fp_mig_checksum($f, $desc['sql'] ?? null),
        ];
    }
    return $out;
}

/** Fingerprint of the migration: its PHP file plus any SQL it runs. */
function fp_mig_checksum(string $phpFile, ?string $sqlFile): string {
    $blob = (string)@file_get_contents($phpFile);
    if ($sqlFile && is_file($sqlFile)) $blob .= (string)@file_get_contents($sqlFile);
    return sha1($blob);
}

/* =============================================================================
   SQL execution - fp_-only, statement by statement
   ============================================================================= */

/**
 * Split a .sql file the way install.php always has: drop -- comment lines,
 * split on ";\n". Keeps multi-line CREATE TABLE bodies intact.
 */
function fp_mig_split_sql(string $sql): array {
    $lines = array_filter(array_map('rtrim', explode("\n", $sql)),
        fn($l) => !preg_match('/^\s*--/', $l));
    return array_values(array_filter(array_map('trim', explode(";\n", implode("\n", $lines)))));
}

/**
 * The boundary guard. FP owns the fp_ prefix and nothing else, so a migration
 * may only create or alter fp_ objects. Everything else is refused - including
 * a DROP of a host table, which is the mistake that would cost a centre its
 * patient register.
 *
 * SELECT-shaped statements are allowed (seed rules read the host `acts` table
 * to resolve act ids) but they cannot modify anything.
 */
function fp_mig_statement_allowed(string $s): bool {
    $s = ltrim($s);
    return (bool)preg_match(
        '/^(CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`?fp_'
        . '|CREATE\s+(OR\s+REPLACE\s+)?VIEW\s+`?fp_'
        . '|ALTER\s+TABLE\s+`?fp_'
        . '|INSERT\s+(IGNORE\s+)?INTO\s+`?fp_'
        . '|REPLACE\s+INTO\s+`?fp_'
        . '|UPDATE\s+`?fp_'
        . '|DELETE\s+FROM\s+`?fp_'
        . '|DROP\s+(TABLE|VIEW)\s+(IF\s+EXISTS\s+)?`?fp_'
        . '|CREATE\s+(UNIQUE\s+)?INDEX\s+`?fp_'
        . ')/i', $s);
}

/* =============================================================================
   Page
   ============================================================================= */

$action  = $_GET['action'] ?? '';
$dbName  = (string)$dbh->query('SELECT DATABASE()')->fetchColumn();
$all     = fp_mig_discover();

echo "<h2>FP database migrations</h2><pre>";
printf("Database: %s\nPHP %s · MySQL %s\n%s\n\n",
    htmlspecialchars($dbName), PHP_VERSION,
    $dbh->query('SELECT VERSION()')->fetchColumn(), date('Y-m-d H:i'));

if (!$all) { exit("No migration files found in db/migrations/.</pre>"); }

$hasLedger = fp_mig_table_exists($dbh, 'fp_schema_migrations');
$applied   = fp_mig_applied($dbh);
$pending   = array_values(array_filter($all, fn($m) => !isset($applied[$m['version']])));

/* A database with FP objects but no ledger predates this runner. */
$preExisting = !$hasLedger && fp_mig_table_exists($dbh, 'fp_consultations');

/* ---------------------------------------------------------------- STATUS -- */
if ($action === '') {
    echo "MIGRATIONS\n";
    foreach ($all as $m) {
        $a = $applied[$m['version']] ?? null;
        $state = $a ? ($a['adopted'] ? 'adopted ' : 'applied ') . substr((string)$a['applied_at'], 0, 16) : 'PENDING';
        printf("  %-4s %-52s %s\n", $m['version'], substr($m['name'], 0, 52), $state);
        if ($a && $a['checksum'] !== $m['checksum']) {
            echo "       ^ WARNING: the file changed since it was applied here.\n"
               . "         A migration must never be edited after release - fix forward\n"
               . "         with a new numbered migration instead.\n";
        }
    }
    printf("\n%d applied, %d pending.\n", count($applied), count($pending));

    if ($preExisting) {
        echo "\nThis database has FP tables but no migration ledger - it was installed\n"
           . "before this runner existed. Use ?action=adopt: it checks that each\n"
           . "migration's end state is ALREADY present and records it as applied\n"
           . "without running anything. It refuses any migration whose state is\n"
           . "missing, so a genuinely incomplete install is not papered over.\n";
        echo "\nActions:\n  ?action=adopt   record the state this database is already in\n";
    } elseif ($pending) {
        echo "\nPending:\n";
        foreach ($pending as $m) printf("  %-4s %s\n", $m['version'], $m['name']);
        echo "\nActions:\n  ?action=up      apply the pending migrations, in order\n";
        echo "\nTake a backup first: db/backup.php?run=yes\n";
    } else {
        echo "\nUp to date - nothing to apply.\n";
        echo "Health check: db/selftest.php\n";
    }
    exit("</pre>");
}

/* ----------------------------------------------------------------- ADOPT -- */
if ($action === 'adopt') {
    if ($hasLedger && $applied) exit("Already tracked - nothing to adopt.</pre>");
    fp_mig_ensure_ledger($dbh);

    $user = (string)($_SESSION['name'] ?? 'installer');
    $ins = $dbh->prepare(
        "INSERT INTO fp_schema_migrations (version, name, checksum, applied_by, adopted)
         VALUES (?,?,?,?,1)");

    $adopted = 0; $stopped = null;
    foreach ($all as $m) {
        if (isset($applied[$m['version']])) continue;
        $ok = $m['verify'] ? (bool)($m['verify'])($dbh) : false;
        printf("  %-4s %-52s %s\n", $m['version'], substr($m['name'], 0, 52),
            $ok ? 'state present - recorded' : 'STATE MISSING');
        if (!$ok) { $stopped = $m; break; }
        $ins->execute([$m['version'], $m['name'], $m['checksum'], $user]);
        $adopted++;
    }

    printf("\n%d migration(s) adopted.\n", $adopted);
    if ($stopped) {
        printf("\nSTOPPED at %s - this database is not actually in that state.\n", $stopped['version']);
        echo "Adoption records history; it does not create anything. Run ?action=up\n"
           . "to apply the remaining migrations for real.\n";
    } else {
        echo "This database is now tracked. Future changes: git pull, then ?action=up.\n";
    }
    exit("</pre>");
}

/* -------------------------------------------------------------------- UP -- */
if ($action !== 'up') exit("Unknown action.</pre>");

if ($preExisting) {
    exit("REFUSED. This database has FP tables but no migration ledger.\n"
       . "Run ?action=adopt first so the runner knows what is already installed;\n"
       . "otherwise migration 001 would try to recreate tables that hold live data.</pre>");
}
if (!$pending) exit("Nothing pending - the database is up to date.</pre>");

fp_mig_ensure_ledger($dbh);
$user = (string)($_SESSION['name'] ?? 'installer');
$ins  = $dbh->prepare(
    "INSERT INTO fp_schema_migrations (version, name, checksum, applied_by, adopted, duration_ms)
     VALUES (?,?,?,?,0,?)");

$done = 0;
foreach ($pending as $m) {
    printf("\n--- %s  %s ---\n", $m['version'], $m['name']);
    $say = function (string $line) { echo '    ' . htmlspecialchars($line) . "\n"; };
    $t0 = microtime(true);

    try {
        /* 1. SQL file */
        if ($m['sql']) {
            if (!is_file($m['sql'])) throw new RuntimeException('SQL file missing: ' . basename($m['sql']));
            $statements = fp_mig_split_sql((string)file_get_contents($m['sql']));
            $ran = 0; $refused = [];
            foreach ($statements as $s) {
                if ($s === '') continue;
                if (!fp_mig_statement_allowed($s)) { $refused[] = substr($s, 0, 90); continue; }
                $dbh->exec($s);
                $ran++;
            }
            $say(sprintf('%d statement(s) executed.', $ran));
            if ($refused) {
                /* Never silently skip: a refused statement means the migration
                   tried to touch something outside the fp_ prefix. */
                throw new RuntimeException(
                    count($refused) . " statement(s) refused by the fp_ boundary guard:\n      "
                    . implode("\n      ", $refused));
            }
        }

        /* 2. PHP step */
        if ($m['up'])    ($m['up'])($dbh, $say);
        /* 3. reporting step */
        if ($m['after']) ($m['after'])($dbh, $say);

        $ms = (int)round((microtime(true) - $t0) * 1000);
        $ins->execute([$m['version'], $m['name'], $m['checksum'], $user, $ms]);
        $done++;
        $say(sprintf('OK (%d ms)', $ms));

    } catch (Throwable $e) {
        echo "    FAILED: " . htmlspecialchars($e->getMessage()) . "\n";
        echo "\nSTOPPED at migration {$m['version']}. It was NOT recorded as applied.\n"
           . "MySQL commits DDL as it goes, so part of this migration may have taken\n"
           . "effect. Every migration here is written to be safely repeatable: fix the\n"
           . "cause and run ?action=up again. If the database is in a state you cannot\n"
           . "reason about, restore the backup (db/RUNBOOK.md, 'Full database restore').\n";
        exit("</pre>");
    }
}

printf("\n%d migration(s) applied. Database is up to date.\n", $done);
echo "\nNext: db/selftest.php to confirm the module is healthy.\n";
echo "</pre>";
