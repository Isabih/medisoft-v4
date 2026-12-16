<?php
/**
 * db/auto_migrate.php — applies new database changes by itself, silently (11 Oct 2026).
 *
 * WHAT IT DOES
 *   Every top-level  db/migrations/*.sql  file is run ONCE, in file-name order, on the first request after
 *   it appears (a developer drops the file in and deploys; nobody has to open phpMyAdmin). The result of each
 *   file is kept in the table `_medisoft_sql_migrations`. Nothing is ever printed, echoed or thrown to the
 *   page or to the API's JSON: problems go to  db/migrations/migrate.log  only.
 *
 * HOW IT IS CALLED
 *   link.php (the shared database connection) calls medisoft_auto_migrate($dbh) right after connecting, so
 *   every page and API of every module is covered. From the command line:
 *       php db/auto_migrate.php            run what is pending and print a summary
 *       php db/auto_migrate.php --status   list every file and its state
 *       php db/auto_migrate.php --retry    forget failed / blocked states and try them again
 *       php db/auto_migrate.php --allow-destructive   also run files the safety net blocked
 *
 * COST WHEN NOTHING CHANGED
 *   One directory listing and one small file read (db/migrations/.state). No database query. (If neither the
 *   migrations folder nor the system temp folder is writable, one SELECT per request instead.)
 *
 * RULES FOR A MIGRATION FILE  (the existing 2026_09_* files already follow them)
 *   - Idempotent: CREATE TABLE IF NOT EXISTS, or an information_schema check + PREPARE for ALTER ... ADD COLUMN.
 *   - Never edit a file that has been delivered; add a new, later-named one (YYYY_MM_DD_what.sql).
 *   - Plain SQL; the DELIMITER command is understood (stored procedures / triggers).
 *   - Only the top-level folder is read for .sql files. db/migrations/maternity/*.php keeps its own runner, which this
 *     file now calls too (see MATERNITY below).
 *
 * MATERNITY (16 Dec 2026)
 *   The maternity module's versioned migrations (db/migrations/maternity/*.php) used to run only when an admin opened
 *   Settings > Maternity deployment; a database where nobody did that kept the old tables and every Labour Care Guide
 *   save failed ("Unknown column 'labour_stage'"). After the .sql files, medisoft_migrate_maternity() now runs the
 *   same repair that page runs (app/models/maternity/SchemaHealModel.php): missing tables / columns are added after a
 *   backup of the table in db/, the ledger is adopted, pending migrations are applied (each backs up its tables first).
 *   It runs only when the maternity folder or the database changed since the last good run (state file
 *   .state_maternity next to .state), or 15 minutes after a failed one. Errors go to migrate.log, never to the page.
 *
 * SAFETY
 *   - "Already exists" style errors (1050 table, 1060 column, 1061 key, 1068 primary key, 1091 drop of a missing
 *     column/key) count as already applied.
 *   - Any other error marks the file `failed`: logged, retried after 15 minutes, up to 5 attempts, immediately
 *     when the file is edited. Other files still run.
 *   - A file containing DROP DATABASE / DROP TABLE / TRUNCATE / DELETE without WHERE is marked `blocked` and not
 *     run (a safety net against a slip, not a sandbox: it reads the statement text only). Run it by hand with
 *     --allow-destructive after taking a backup.
 *   - A MySQL lock (GET_LOCK) makes concurrent requests wait (up to 25 s) instead of running a file twice; the
 *     session's sql_mode is restored afterwards because several files change it for themselves.
 *   - Not a transaction: MySQL commits DDL by itself, so a file that fails half way keeps its first half (this is
 *     why files must be idempotent).
 *
 * WINDOWS (XAMPP) AND UBUNTU (Apache + PHP-FPM or mod_php)
 *   - Same behaviour on both: files are listed with scandir() and sorted as plain strings, the extension .sql is
 *     matched ignoring case, paths are built with DIRECTORY_SEPARATOR, and a file's checksum is taken after
 *     CRLF -> LF so a git checkout with either line ending counts as the same file.
 *   - Ubuntu: the web user (www-data) must be able to write db/migrations/ (state + log); if it cannot, the state
 *     goes to the system temp folder and the log to PHP's error log, nothing breaks. Typical fix:
 *       sudo chgrp -R www-data db/migrations && sudo chmod -R g+w db/migrations
 *   - Ubuntu's MySQL treats table names as case-sensitive (lower_case_table_names=0), Windows' does not: write
 *     table names in migrations exactly as they are created, in lower case (the existing tables all are).
 *   - Needs PHP 7.1+ with PDO MySQL only (no ctype / mbstring / glob dependency). MySQL 5.7+, 8.x or MariaDB 10.x.
 *
 * Reads: db/migrations/*.sql, db/migrations/maternity/*.php. Writes: table _medisoft_sql_migrations, the maternity
 * tables and ledger (maternity_schema_migrations), db/migrations/.state(_maternity), db/migrations/migrate.log.
 */

const MEDISOFT_MIGRATE_RETRY_SECONDS = 900;
const MEDISOFT_MIGRATE_MAX_ATTEMPTS  = 5;
const MEDISOFT_MIGRATE_LOCK_WAIT     = 25;
/** MySQL error numbers that mean "this change is already in place". */
const MEDISOFT_MIGRATE_BENIGN = [1050, 1060, 1061, 1068, 1091];

/** Entry point for link.php: never throws, never prints. */
function medisoft_auto_migrate(PDO $dbh, array $opt = []): array
{
    static $done = false;
    if ($done && empty($opt['force'])) return [];
    $done = true;
    try {
        $report = medisoft_migrate_run($dbh, $opt);
    } catch (Throwable $e) {
        medisoft_migrate_log('runner stopped: ' . $e->getMessage());
        /* do not hammer the database (or the log) on every request: look again in 15 minutes or when a file changes */
        try { medisoft_migrate_write_state(['sig' => medisoft_migrate_signature(medisoft_migrate_files()), 'at' => date('c'), 'retryAfter' => time() + MEDISOFT_MIGRATE_RETRY_SECONDS, 'error' => true]); } catch (Throwable $e2) {}
        $report = [];
    }
    /* 16 Dec 2026: then the maternity module's own migrations (see MATERNITY in the header) */
    try {
        foreach (medisoft_migrate_maternity($dbh, $opt) as $k => $v) $report[$k] = $v;
    } catch (Throwable $e) {
        medisoft_migrate_log('maternity: ' . $e->getMessage());
    }
    return $report;
}

/* ---------------------------------------------------------------- maternity */

/** db/migrations/maternity/*.php + the model files that define what the module needs, with the database name. */
function medisoft_migrate_maternity_signature(): ?string
{
    $dir = medisoft_migrate_dir() . DIRECTORY_SEPARATOR . 'maternity';
    if (!is_dir($dir)) return null;
    $s = defined('DB_NAME') ? DB_NAME : '';
    $names = (array) @scandir($dir);
    sort($names, SORT_STRING);
    foreach ($names as $n) {
        if (!is_string($n) || strtolower(substr($n, -4)) !== '.php') continue;
        $f = $dir . DIRECTORY_SEPARATOR . $n;
        $s .= '|' . $n . ':' . @filesize($f) . ':' . @filemtime($f);
    }
    $models = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'maternity' . DIRECTORY_SEPARATOR;
    foreach (['MaternitySchemaReference.php', 'MaternityRecordModel.php', 'SelftestModel.php', 'SchemaHealModel.php'] as $n) {
        $s .= '|' . $n . ':' . @filesize($models . $n) . ':' . @filemtime($models . $n);
    }
    return md5($s);
}

function medisoft_migrate_maternity_state_paths(): array
{
    return [
        medisoft_migrate_dir() . DIRECTORY_SEPARATOR . '.state_maternity',
        rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_migrate_maternity_' . md5(__DIR__) . '.state',
    ];
}

/**
 * Brings the maternity tables up to date, the way Settings > Maternity deployment does. Returns a small report
 * (empty when nothing had to be done). Cheap when nothing changed: one folder listing and one small file read.
 */
function medisoft_migrate_maternity(PDO $dbh, array $opt = []): array
{
    $sig = medisoft_migrate_maternity_signature();
    if ($sig === null) return [];
    $force = !empty($opt['force']) || !empty($opt['retry']);
    $paths = medisoft_migrate_maternity_state_paths();
    if (!$force) {
        foreach ($paths as $p) {
            $j = json_decode((string) @file_get_contents($p), true);
            if (is_array($j) && ($j['sig'] ?? '') === $sig && (empty($j['retryAfter']) || time() < (int) $j['retryAfter'])) return [];
        }
    }
    $heal = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'maternity' . DIRECTORY_SEPARATOR . 'SchemaHealModel.php';
    if (!is_file($heal)) return [];
    if (PHP_VERSION_ID < 80000) {   // the maternity models use PHP 8 (str_contains, typed properties)
        medisoft_migrate_log('maternity: needs PHP 8 or newer; open Settings > Maternity deployment after upgrading PHP');
        return [];
    }

    @ignore_user_abort(true);
    @set_time_limit(600);
    $oldMode = $dbh->getAttribute(PDO::ATTR_ERRMODE);
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $report = []; $retryAfter = 0;
    try {
        require_once $heal;
        $healer = new SchemaHealModel($dbh);
        $chk = $healer->check();
        if (!$chk['ok']) {
            $r = $healer->heal('auto_migrate');
            foreach ($r['log'] as $l) medisoft_migrate_log('maternity: ' . $l);
            foreach ($r['errors'] as $l) medisoft_migrate_log('maternity ERROR: ' . $l);
            $chk = $healer->check();
            $report['maternity'] = ($chk['ok'] ? 'up to date' : 'still incomplete') . ' - ' . count($r['log']) . ' change(s)' . ($r['errors'] ? ', ' . count($r['errors']) . ' error(s), see migrate.log' : '');
            if (!$chk['ok']) $retryAfter = time() + MEDISOFT_MIGRATE_RETRY_SECONDS;
        }
    } catch (Throwable $e) {
        medisoft_migrate_log('maternity: ' . $e->getMessage());
        $report['maternity'] = 'failed - ' . $e->getMessage();
        $retryAfter = time() + MEDISOFT_MIGRATE_RETRY_SECONDS;
    } finally {
        try { $dbh->setAttribute(PDO::ATTR_ERRMODE, $oldMode); } catch (Throwable $e) {}
    }
    $raw = json_encode(['sig' => $sig, 'at' => date('c'), 'retryAfter' => $retryAfter]);
    foreach ($paths as $p) { if (@file_put_contents($p, $raw, LOCK_EX) !== false) break; }
    return $report;
}

/* ------------------------------------------------------------------ helpers */

function medisoft_migrate_dir(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'migrations';
}

function medisoft_migrate_log(string $msg): void
{
    $file = medisoft_migrate_dir() . DIRECTORY_SEPARATOR . 'migrate.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . preg_replace('/\s+/', ' ', $msg) . "\n";
    if (@is_file($file) && @filesize($file) > 1048576) { @unlink($file . '.1'); @rename($file, $file . '.1'); }   // Windows cannot rename over an existing file
    if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) @error_log('medisoft-migrate: ' . trim($line));
}

/** The state-file path: next to the migrations when writable, else the system temp folder (keyed by this folder). */
function medisoft_migrate_state_paths(): array
{
    return [
        medisoft_migrate_dir() . DIRECTORY_SEPARATOR . '.state',
        rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_migrate_' . md5(__DIR__) . '.state',
    ];
}

/** The newest state file that describes THIS folder content (a stale copy left by another user is ignored). */
function medisoft_migrate_read_state(string $sig): ?array
{
    $best = null;
    foreach (medisoft_migrate_state_paths() as $p) {
        $raw = @file_get_contents($p);
        if ($raw === false || $raw === '') continue;
        $j = json_decode($raw, true);
        if (is_array($j) && ($j['sig'] ?? '') === $sig && (!$best || strcmp((string) ($j['at'] ?? ''), (string) ($best['at'] ?? '')) > 0)) $best = $j;
    }
    return $best;
}

function medisoft_migrate_write_state(array $s): void
{
    $raw = json_encode($s);
    foreach (medisoft_migrate_state_paths() as $p) {
        if (@file_put_contents($p, $raw, LOCK_EX) !== false) return;
    }
}

/** Signature of the folder: names + sizes + mtimes (so an edited file is noticed) and the database name. */
function medisoft_migrate_files(): array
{
    $files = [];
    foreach ((array) @scandir(medisoft_migrate_dir()) as $n) {
        if (!is_string($n) || $n === '' || $n[0] === '.') continue;
        if (strtolower(substr($n, -4)) !== '.sql') continue;
        $f = medisoft_migrate_dir() . DIRECTORY_SEPARATOR . $n;
        if (is_file($f)) $files[$n] = $f;
    }
    ksort($files, SORT_STRING);
    return $files;
}

function medisoft_migrate_signature(array $files): string
{
    $s = defined('DB_NAME') ? DB_NAME : '';
    foreach ($files as $n => $f) $s .= '|' . $n . ':' . @filesize($f) . ':' . @filemtime($f);
    return md5($s);
}

/** Split SQL text into statements: quotes, backticks, -- # and block comments, and the DELIMITER command. */
function medisoft_migrate_split(string $sql): array
{
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $sql = str_replace("\r\n", "\n", $sql);
    $out = []; $buf = ''; $delim = ';';
    $n = strlen($sql); $i = 0; $atLineStart = true;
    while ($i < $n) {
        $c = $sql[$i];
        if ($atLineStart && preg_match('/\G[ \t]*DELIMITER[ \t]+(\S+)[ \t]*(?:\n|$)/Ai', $sql, $m, 0, $i)) {
            if (trim($buf) !== '') { $out[] = trim($buf); $buf = ''; }
            $delim = $m[1]; $i += strlen($m[0]); $atLineStart = true; continue;
        }
        $atLineStart = false;
        if ($c === "\n") { $buf .= $c; $i++; $atLineStart = true; continue; }
        if ($c === "'" || $c === '"' || $c === '`') {
            $q = $c; $buf .= $c; $i++;
            while ($i < $n) {
                $d = $sql[$i]; $buf .= $d; $i++;
                if ($d === '\\' && $q !== '`' && $i < $n) { $buf .= $sql[$i]; $i++; continue; }
                if ($d === $q) {
                    if ($i < $n && $sql[$i] === $q) { $buf .= $sql[$i]; $i++; continue; }   // doubled quote
                    break;
                }
            }
            continue;
        }
        if ($c === '#' || ($c === '-' && substr($sql, $i, 2) === '--' && ($i + 2 >= $n || preg_match('/\s/', $sql[$i + 2])))) {
            while ($i < $n && $sql[$i] !== "\n") $i++;
            continue;
        }
        if ($c === '/' && substr($sql, $i, 2) === '/*' && substr($sql, $i, 3) !== '/*!') {
            $e = strpos($sql, '*/', $i + 2);
            $i = $e === false ? $n : $e + 2;
            continue;
        }
        if (substr($sql, $i, strlen($delim)) === $delim) {
            if (trim($buf) !== '') $out[] = trim($buf);
            $buf = ''; $i += strlen($delim); continue;
        }
        $buf .= $c; $i++;
    }
    if (trim($buf) !== '') $out[] = trim($buf);
    return $out;
}

/** Why a statement must not run unattended, or null. */
function medisoft_migrate_destructive(string $stmt): ?string
{
    $s = strtoupper(preg_replace('/\s+/', ' ', ltrim($stmt)));
    if (preg_match('/^DROP (DATABASE|SCHEMA)\b/', $s)) return 'DROP DATABASE';
    if (preg_match('/^DROP TABLE\b/', $s)) return 'DROP TABLE';
    if (preg_match('/^TRUNCATE\b/', $s)) return 'TRUNCATE';
    if (preg_match('/^DELETE FROM [`\w.]+\s*$/', $s)) return 'DELETE without WHERE';
    return null;
}

/** Run one statement and drain any result so the connection stays usable. */
function medisoft_migrate_exec(PDO $dbh, string $stmt): void
{
    $q = $dbh->query($stmt);
    if ($q instanceof PDOStatement) {
        if ($q->columnCount() > 0) { $q->fetchAll(); }
        $q->closeCursor();
    }
}

/* --------------------------------------------------------------------- run */

/**
 * Does this file need a run now? $k = its row in _medisoft_sql_migrations (or null), $sum = its checksum.
 * Sets $retryAfter (PHP time) when a failed file is only waiting for its back-off to end.
 */
function medisoft_migrate_due(?array $k, string $sum, bool $force, bool $allowDestructive, int &$retryAfter): bool
{
    if (!$k) return true;
    if ($k['status'] === 'applied') return false;                              // done once, never again
    if ($k['checksum'] !== $sum || $force) return true;                        // edited, or asked for
    if ($k['status'] === 'blocked') return $allowDestructive;
    if ($k['status'] === 'failed') {
        if ((int) $k['attempts'] >= MEDISOFT_MIGRATE_MAX_ATTEMPTS) return false;
        /* the server's own clock on both sides: PHP and MySQL may run in different time zones */
        $wait = (int) $k['ts'] + MEDISOFT_MIGRATE_RETRY_SECONDS - (int) $k['dbnow'];
        if ($wait > 0) { $due = time() + $wait; $retryAfter = $retryAfter ? min($retryAfter, $due) : $due; return false; }
    }
    return true;
}

function medisoft_migrate_run(PDO $dbh, array $opt): array
{
    $files = medisoft_migrate_files();
    if (!$files) return [];
    $sig = medisoft_migrate_signature($files);
    $force = !empty($opt['force']) || !empty($opt['retry']);
    $allowDestructive = !empty($opt['allow_destructive']);

    /* fast path: same folder as the last complete run (and no failure is due for a retry) */
    $st = medisoft_migrate_read_state($sig);
    if (!$force && $st && (empty($st['retryAfter']) || time() < (int) $st['retryAfter'])) return [];

    $oldMode = $dbh->getAttribute(PDO::ATTR_ERRMODE);
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $lockOk = false; $oldSqlMode = null; $report = [];
    $sel = "SELECT filename, checksum, status, attempts, UNIX_TIMESTAMP(updated_at) AS ts, UNIX_TIMESTAMP() AS dbnow FROM `_medisoft_sql_migrations`";
    try {
        /* a long ALTER must not die with the page (30 s default) or with the browser tab */
        @ignore_user_abort(true);
        @set_time_limit(600);

        /* is anything pending at all?  One SELECT, no lock: the cheap answer when the state file cannot be kept */
        $sums = [];
        foreach ($files as $name => $path) {
            $t = @file_get_contents($path);
            if ($t !== false) $sums[$name] = md5(str_replace("\r\n", "\n", $t));
        }
        if (!$force) {
            try {
                $known = [];
                foreach ($dbh->query($sel)->fetchAll(PDO::FETCH_ASSOC) as $r) $known[$r['filename']] = $r;
                $ra = 0; $pending = false;
                foreach ($sums as $name => $sum) if (medisoft_migrate_due($known[$name] ?? null, $sum, false, $allowDestructive, $ra)) { $pending = true; break; }
                if (!$pending) { medisoft_migrate_write_state(['sig' => $sig, 'at' => date('c'), 'retryAfter' => $ra]); return []; }
            } catch (PDOException $e) { /* the tracking table does not exist yet: first run */ }
        }

        /* one runner at a time; the others wait, then find nothing left to do */
        $lockOk = (int) $dbh->query("SELECT GET_LOCK('medisoft_auto_migrate', " . MEDISOFT_MIGRATE_LOCK_WAIT . ")")->fetchColumn() === 1;
        if (!$lockOk) { medisoft_migrate_log('could not get the migration lock; skipped this request'); return []; }

        $dbh->exec("CREATE TABLE IF NOT EXISTS `_medisoft_sql_migrations` (
            `filename`   VARCHAR(190) NOT NULL,
            `checksum`   CHAR(32)     NOT NULL,
            `status`     VARCHAR(12)  NOT NULL,
            `attempts`   INT          NOT NULL DEFAULT 0,
            `message`    VARCHAR(500) DEFAULT NULL,
            `applied_at` DATETIME     DEFAULT NULL,
            `updated_at` DATETIME     NOT NULL,
            PRIMARY KEY (`filename`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $known = [];
        foreach ($dbh->query($sel)->fetchAll(PDO::FETCH_ASSOC) as $r) $known[$r['filename']] = $r;

        $oldSqlMode = (string) $dbh->query("SELECT @@SESSION.sql_mode")->fetchColumn();
        $retryAfter = 0;

        foreach ($files as $name => $path) {
            if (!isset($sums[$name])) continue;
            $sum = $sums[$name];
            $k = $known[$name] ?? null;
            if (!medisoft_migrate_due($k, $sum, $force, $allowDestructive, $retryAfter)) continue;
            $text = @file_get_contents($path);
            if ($text === false) continue;
            $attempts = ($k && $k['checksum'] === $sum ? (int) $k['attempts'] : 0) + 1;   // edited: start again

            $stmts = medisoft_migrate_split($text);
            $status = 'applied'; $msg = null;

            if (!$allowDestructive) {
                foreach ($stmts as $s) {
                    $why = medisoft_migrate_destructive($s);
                    if ($why) { $status = 'blocked'; $msg = $why . ' needs a person: run  php db/auto_migrate.php --allow-destructive  after a backup'; break; }
                }
            }
            if ($status === 'applied') {
                foreach ($stmts as $s) {
                    try {
                        medisoft_migrate_exec($dbh, $s);
                    } catch (PDOException $e) {
                        $no = (int) ($e->errorInfo[1] ?? 0);
                        if (in_array($no, MEDISOFT_MIGRATE_BENIGN, true)) continue;
                        $status = 'failed';
                        $msg = 'error ' . $no . ': ' . $e->getMessage();
                        break;
                    }
                }
            }
            /* a file may have changed sql_mode for itself */
            try { $dbh->exec("SET SESSION sql_mode = " . $dbh->quote($oldSqlMode)); } catch (Throwable $e) {}

            if ($status === 'failed' && $attempts < MEDISOFT_MIGRATE_MAX_ATTEMPTS) {
                $due = time() + MEDISOFT_MIGRATE_RETRY_SECONDS;
                $retryAfter = $retryAfter ? min($retryAfter, $due) : $due;
            }
            if ($status !== 'applied') medisoft_migrate_log($name . ' ' . $status . ' (attempt ' . $attempts . '): ' . $msg);

            $q = $dbh->prepare("REPLACE INTO `_medisoft_sql_migrations` (filename, checksum, status, attempts, message, applied_at, updated_at)
                                VALUES (?, ?, ?, ?, ?, ?, NOW())");
            $q->execute([$name, $sum, $status, $attempts, $msg !== null ? substr($msg, 0, 500) : null, $status === 'applied' ? date('Y-m-d H:i:s') : null]);
            $report[$name] = $status . ($msg ? ' — ' . $msg : '');
        }

        medisoft_migrate_write_state(['sig' => $sig, 'at' => date('c'), 'retryAfter' => $retryAfter]);
    } finally {
        try { if ($oldSqlMode !== null) $dbh->exec("SET SESSION sql_mode = " . $dbh->quote($oldSqlMode)); } catch (Throwable $e) {}
        try { if ($lockOk) $dbh->query("SELECT RELEASE_LOCK('medisoft_auto_migrate')")->fetchAll(); } catch (Throwable $e) {}
        try { $dbh->setAttribute(PDO::ATTR_ERRMODE, $oldMode); } catch (Throwable $e) {}
    }
    return $report;
}

/* -------------------------------------------------------------- command line */

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    define('MEDISOFT_NO_AUTO_MIGRATE', true);   // link.php must not run the migrations before the command asks for them
    require __DIR__ . '/../link.php';
    $args = array_slice($argv, 1);
    if (in_array('--status', $args, true)) {
        $rows = [];
        try { $rows = $dbh->query("SELECT filename, status, attempts, updated_at, message FROM `_medisoft_sql_migrations` ORDER BY filename")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
        $seen = [];
        foreach ($rows as $r) { $seen[$r['filename']] = 1; echo str_pad($r['status'], 8) . ' ' . $r['filename'] . ($r['message'] ? '  — ' . $r['message'] : '') . "\n"; }
        foreach (medisoft_migrate_files() as $n => $_) if (!isset($seen[$n])) echo "pending  $n\n";
        exit(0);
    }
    if (in_array('--retry', $args, true)) {
        try { $dbh->exec("DELETE FROM `_medisoft_sql_migrations` WHERE status IN ('failed','blocked')"); } catch (Throwable $e) {}
    }
    $r = medisoft_auto_migrate($dbh, ['force' => true, 'allow_destructive' => in_array('--allow-destructive', $args, true)]);
    foreach ($r as $n => $s) echo "$n: $s\n";
    echo $r ? '' : "Nothing to do.\n";
}
