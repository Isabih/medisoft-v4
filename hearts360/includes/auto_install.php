<?php
/**
 * includes/auto_install.php - the module installs itself the first time NCDs is opened (2026-09-23).
 *
 * Called from sso_bridge.php (Clinical Services -> NCDs), on Windows and Linux alike.
 * When the module's tables are not there yet AND there is no old stand-alone
 * hearts360_v2 to import, it runs db/migrate.php?action=up itself, which:
 *   - creates Medisoft's NCD views that are missing (includes/host_views.php),
 *   - creates every ncd_ table and view (migration 001, fresh install),
 *   - copies the centre's NCD appointments (migration 002).
 * It adds the centre itself to ncd_facilities (a fresh install has none, and
 * enrolment needs one). After the first enrolment of patients it runs the
 * appointment copy once more:
 * on a fresh install 002 runs before any patient exists, so it copied nothing.
 *
 * It deliberately does NOT import a hearts360_v2 on its own: that moves another
 * database's tables and wants a backup first - the NCDs Deployment page (or
 * bin/ubuntu/hearts360-integrate.sh) does that, one click.
 *
 * Once installed, every open also checks and heals (see ncd_ai_views_heal and
 * the functions after it): broken Medisoft views, lost module tables, a nightly
 * job that never runs. Safe to call on every open: when nothing is wrong it costs a few
 * small queries. Only one
 * request installs at a time (MySQL named lock); a failed attempt is retried at
 * most every 10 minutes; everything is logged ([hearts360] auto-install ...) and
 * nothing is ever shown to the user.
 */
declare(strict_types=1);

function ncd_ai_state_file(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    return (is_dir($dir) && is_writable($dir) ? $dir : sys_get_temp_dir()) . DIRECTORY_SEPARATOR . 'auto-install.json';
}
function ncd_ai_state(?array $set = null): array
{
    $f = ncd_ai_state_file();
    $cur = is_file($f) ? (array) json_decode((string) @file_get_contents($f), true) : [];
    if ($set !== null) { $cur = $set + $cur; @file_put_contents($f, json_encode($cur, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); }
    return $cur;
}

/** Every migration file recorded in the ledger? */
function ncd_ai_installed(PDO $pdo): bool
{
    $want = count(glob(dirname(__DIR__) . '/db/migrations/*.php') ?: []);
    try { return (int) $pdo->query('SELECT COUNT(*) FROM ncd_schema_migrations')->fetchColumn() >= $want; }
    catch (Throwable $e) { return false; }
}

function ncd_ai_legacy(PDO $pdo): array
{
    return $pdo->query("SELECT table_schema FROM information_schema.tables
                         WHERE table_schema NOT IN ('mysql','information_schema','performance_schema','sys') AND table_schema <> DATABASE()
                         GROUP BY table_schema
                        HAVING SUM(table_name IN ('patients','encounters','vitals','program_enrollments','schema_migrations')) = 5
                           AND SUM(table_name = 'clientts') = 0")->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * A fresh install has an empty ncd_facilities, and every enrolment then fails its
 * foreign key (ncd_fk_enroll_facility). Add this centre - its name and FOSA code
 * from Medisoft's own `address` table - when no facility of its own is there yet.
 */
function ncd_ai_seed_facility(PDO $pdo): ?string
{
    try {
        if ($pdo->query('SELECT 1 FROM ncd_facilities WHERE COALESCE(is_external,0) = 0 AND COALESCE(is_active,1) = 1 LIMIT 1')->fetchColumn()) { return null; }
        $name = ''; $code = null;
        try {
            $cols = array_map('strtolower', array_column($pdo->query('SHOW COLUMNS FROM `address`')->fetchAll(PDO::FETCH_ASSOC), 'Field'));
            $row = (array) $pdo->query('SELECT * FROM `address` LIMIT 1')->fetch(PDO::FETCH_ASSOC);
            $row = array_change_key_case($row, CASE_LOWER);
            foreach (['hc', 'health_center', 'hospital', 'facility', 'facility_name', 'name'] as $c) { if (in_array($c, $cols, true) && trim((string) ($row[$c] ?? '')) !== '') { $name = trim((string) $row[$c]); break; } }
            foreach (['fosaid', 'fosa_id', 'facility_code', 'code'] as $c) { if (in_array($c, $cols, true) && trim((string) ($row[$c] ?? '')) !== '') { $code = trim((string) $row[$c]); break; } }
        } catch (Throwable $e) { /* no address table: use the database name */ }
        if ($name === '') { $name = 'Health centre (' . (string) $pdo->query('SELECT DATABASE()')->fetchColumn() . ')'; }
        $pdo->prepare("INSERT INTO ncd_facilities (facility_code, name, facility_type, is_external, is_active, created_at, updated_at)
                       VALUES (?, ?, 'health_center', 0, 1, NOW(), NOW())")->execute([$code, $name]);
        error_log('[hearts360] auto-install: facility added for this centre: ' . $name . ($code ? ' (' . $code . ')' : ''));
        return $name;
    } catch (Throwable $e) {
        error_log('[hearts360] auto-install: could not add this centre to ncd_facilities: ' . $e->getMessage());
        return null;
    }
}

/** http(s)://127.0.0.1[:port]/<module>/<path> - this same Apache, from itself. */
function ncd_ai_loopback_url(string $path): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $port = (int) ($_SERVER['SERVER_PORT'] ?? ($https ? 443 : 80));
    $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/hie/medisoft/hearts360/sso_bridge.php'))), '/');
    if (preg_match('#/(api|db)$#', $base)) { $base = substr($base, 0, -strlen(basename($base)) - 1); }   // called from api/*.php
    return ($https ? 'https' : 'http') . '://127.0.0.1' . (in_array($port, [80, 443], true) ? '' : ':' . $port) . $base . '/' . ltrim($path, '/');
}

/** Call a localhost-only db/ page and wait for its JSON answer (migrate.php). */
function ncd_ai_call(string $path, int $timeout = 300): ?array
{
    if (PHP_SAPI === 'cli') { return null; }   // a command-line run has no web server to call (bin/ scripts, probe)
    $ctx = stream_context_create(['http' => ['timeout' => $timeout, 'ignore_errors' => true], 'ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }   // the page may start its own session
    $body = @file_get_contents(ncd_ai_loopback_url($path), false, $ctx);
    $rep = is_string($body) ? json_decode($body, true) : null;
    return is_array($rep) ? $rep : null;
}

/** Start a localhost-only db/ page in the background: send the request, read its first line, go. */
function ncd_ai_kick(string $path): string
{
    if (PHP_SAPI === 'cli') { return 'not from the command line'; }
    $u = parse_url(ncd_ai_loopback_url($path));
    $ssl = ($u['scheme'] ?? 'http') === 'https';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $fp = @stream_socket_client(($ssl ? 'ssl' : 'tcp') . '://127.0.0.1:' . ($u['port'] ?? ($ssl ? 443 : 80)), $errno, $err, 3, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) { return 'no connection: ' . $err; }
    stream_set_timeout($fp, 5);
    fwrite($fp, 'GET ' . $u['path'] . (isset($u['query']) ? '?' . $u['query'] : '') . " HTTP/1.0\r\nHost: 127.0.0.1\r\nConnection: close\r\n\r\n");
    $got = '';
    while (!feof($fp) && strlen($got) < 4096) {
        $line = fgets($fp);
        if ($line === false) { break; }
        $got .= $line;
        if (preg_match('/^(started|skipped[^\r\n]*)/m', $got, $m)) { fclose($fp); return $m[1]; }
    }
    fclose($fp);
    return 'no answer' . ($got !== '' ? ': ' . strtok($got, "\r\n") : '');
}

/**
 * Checks on every NCDs open once the module is installed (2026-09-23). Each one
 * is cheap when nothing is wrong, and each problem it finds is fixed on the spot:
 *   - a Medisoft NCD view that fails here (missing DEFINER, old database name) is
 *     repaired, a missing one is created - before the enrolment sync reads it;
 *   - a module table or view that disappeared is re-created (migrate.php?action=heal);
 *   - the nightly job has not run for over a day, or the vitals snapshot was never
 *     built: the module runs it itself, in the background (db/nightly.php).
 */
function ncd_ai_views_heal(PDO $pdo): array
{
    require_once __DIR__ . '/host_views.php';
    $rep = ncd_host_views_repair($pdo);
    $made = array_filter(ncd_host_views_create($pdo)['views'], fn($s) => $s['state'] === 'created');
    if ($rep || $made) { ncd_ai_state(['views_healed_at' => date('c'), 'views_repair' => $rep, 'views_created' => array_keys($made)]); }
    return $rep + $made;
}

function ncd_ai_module_objects(): array
{
    $st = ncd_ai_state();
    $f = dirname(__DIR__) . '/db/migrations/001_baseline_ncd_schema.php';
    $stamp = is_file($f) ? filemtime($f) . ':' . filesize($f) : '';
    if (!empty($st['owns']) && ($st['owns_of'] ?? '') === $stamp) { return (array) $st['owns']; }
    $mig = is_file($f) ? (static fn(string $f) => include $f)($f) : null;
    $owns = is_array($mig) ? array_values((array) ($mig['owns'] ?? [])) : [];
    if ($owns) { ncd_ai_state(['owns' => $owns, 'owns_of' => $stamp]); }
    return $owns;
}

function ncd_ai_tables_heal(PDO $pdo, bool $now = false): string
{
    $owns = ncd_ai_module_objects();
    if (!$owns) { return 'unknown'; }
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN (' . implode(',', array_fill(0, count($owns), '?')) . ')');
    $st->execute($owns);
    $have = (int) $st->fetchColumn();
    if ($have >= count($owns)) { return 'complete'; }
    $s = ncd_ai_state();
    if (!$now && !empty($s['heal_failed_at']) && time() - (int) $s['heal_failed_at'] < 600) { return 'waiting'; }
    if (!(int) $pdo->query("SELECT GET_LOCK('h360_auto_install', 0)")->fetchColumn()) { return 'busy'; }
    try {
        $rep = ncd_ai_call('db/migrate.php?action=heal&format=json', 120);
        if (!$rep || empty($rep['ok'])) {
            $why = $rep ? implode(' | ', array_map(fn($l) => $l[1], array_filter($rep['lines'] ?? [], fn($l) => $l[0] === 'FAIL'))) : 'no answer from migrate.php';
            error_log('[hearts360] auto-heal FAILED (' . (count($owns) - $have) . ' module object(s) missing): ' . $why);
            ncd_ai_state(['heal_failed_at' => time(), 'heal_error' => $why]);
            return 'failed';
        }
        ncd_ai_state(['healed_at' => date('c'), 'heal_failed_at' => 0, 'heal_error' => '', 'healed' => count($owns) - $have]);
        return 'healed';
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('h360_auto_install')");
    }
}

function ncd_ai_nightly_kick(PDO $pdo): ?string
{
    $s = ncd_ai_state();
    if (time() - (int) ($s['nightly_kicked_at'] ?? 0) < 1800) { return null; }   // at most every 30 min
    $bin = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'recompute_status.log';
    $alt = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'recompute_status.log';
    $age = PHP_INT_MAX;
    foreach ([$bin, $alt] as $f) { if (is_file($f)) { $age = min($age, time() - (int) filemtime($f)); } }
    $force = false;
    if ($age <= 26 * 3600) {
        // the job ran - but did it ever build the vitals snapshot? (at most one extra run a day)
        try {
            $built = $pdo->query("SELECT v FROM ncd_ms_vitals_state WHERE k = 'last_full_at'")->fetchColumn();
            $pts = (int) $pdo->query('SELECT COUNT(*) FROM ncd_patients WHERE medisoft_patient_id IS NOT NULL')->fetchColumn();
        } catch (Throwable $e) { return null; }
        if ($built || $pts === 0 || time() - (int) ($s['snapshot_forced_at'] ?? 0) < 86400) { return null; }
        $force = true;
    }
    $r = ncd_ai_kick('db/nightly.php' . ($force ? '?force=1' : ''));
    ncd_ai_state(['nightly_kicked_at' => time(), 'nightly_kick' => $r] + ($force ? ['snapshot_forced_at' => time()] : []));
    error_log('[hearts360] ' . ($force ? 'vitals snapshot never built' : 'no nightly run for ' . ($age === PHP_INT_MAX ? 'ever' : round($age / 3600) . ' h')) . ' - the module runs the nightly job itself: ' . $r);
    return $r;
}

/**
 * Foreign keys that still point at the OLD module's users (2026-10-13).
 * A centre imported from a stand-alone hearts360_v2 keeps that app's users
 * table as ncd_legacy_users, and any foreign key the import did not know by
 * name followed it there - e.g. ncd_fk_screening_sessions_screened_by. The
 * module now records MEDISOFT user ids (users.id), which are not in that table,
 * so every save failed with 1452 ("Could not save screenings"). 001 already
 * drops the FKs it knows to the old users table; this drops the rest. Only the
 * constraint goes - no column, no row is changed. Cheap: one information_schema
 * query when there is nothing to do.
 * @return string[] the constraints dropped
 */
function ncd_ai_drop_legacy_user_fks(PDO $pdo): array
{
    $rows = $pdo->query("SELECT DISTINCT table_name, constraint_name FROM information_schema.referential_constraints
                          WHERE constraint_schema = DATABASE() AND referenced_table_name = 'ncd_legacy_users'
                            AND table_name LIKE 'ncd\\_%'")->fetchAll(PDO::FETCH_ASSOC);
    $done = [];
    foreach ($rows as $r) {
        $t = (string) ($r['table_name'] ?? $r['TABLE_NAME'] ?? '');
        $c = (string) ($r['constraint_name'] ?? $r['CONSTRAINT_NAME'] ?? '');
        if (!preg_match('/^ncd_\w+$/', $t) || !preg_match('/^\w+$/', $c)) { continue; }
        try {
            $pdo->exec('ALTER TABLE `' . $t . '` DROP FOREIGN KEY `' . $c . '`');
            $done[] = $t . '.' . $c;
        } catch (Throwable $e) { error_log('[hearts360] could not drop ' . $t . '.' . $c . ': ' . $e->getMessage()); }
    }
    if ($done) { error_log('[hearts360] dropped foreign key(s) to the old module users (ncd_legacy_users): ' . implode(', ', $done)); }
    return $done;
}

/**
 * Medisoft orders.status defaults to 'finished' (2026-09-28, asked by the
 * facility): a line saved without a status - by any module, any insurance -
 * gets 'finished' instead of NULL. Only the column DEFAULT changes; no stored
 * row is touched. Checked once a day, applied only when it differs.
 */
function ncd_ai_orders_status_default(PDO $pdo): ?string
{
    $s = ncd_ai_state();
    if (time() - (int) ($s['orders_default_checked_at'] ?? 0) < 86400) { return null; }
    $col = $pdo->query("SELECT column_type, column_default, is_nullable FROM information_schema.columns
                         WHERE table_schema = DATABASE() AND table_name = 'orders' AND column_name = 'status'")->fetch(PDO::FETCH_ASSOC);
    ncd_ai_state(['orders_default_checked_at' => time()]);
    if (!$col) { return 'no orders.status'; }
    $def = trim((string) ($col['column_default'] ?? $col['COLUMN_DEFAULT'] ?? ''), "'");
    if ($def === 'finished') { return 'ok'; }
    $type = (string) ($col['column_type'] ?? $col['COLUMN_TYPE'] ?? 'varchar(20)');
    if (!preg_match('/^(var)?char\(\d+\)$/i', $type)) { error_log('[hearts360] orders.status is ' . $type . ' - default not changed'); return 'type ' . $type; }
    $null = strtoupper((string) ($col['is_nullable'] ?? $col['IS_NULLABLE'] ?? 'YES')) === 'NO' ? 'NOT NULL' : 'NULL';
    $pdo->exec('ALTER TABLE orders MODIFY status ' . $type . ' ' . $null . " DEFAULT 'finished'");
    error_log("[hearts360] orders.status default set to 'finished' (was " . ($def === '' ? 'NULL' : $def) . ')');
    return 'set';
}

/** Install when there is nothing to import; once installed, check and heal. Returns what happened (for the log / tests). */
function ncd_auto_install(): array
{
    try {
        $pdo = ncd_pdo();
        if (ncd_ai_installed($pdo)) {
            $out = ['state' => 'installed'];
            foreach (['facility' => fn() => ncd_ai_seed_facility($pdo),
                      'views'    => fn() => ncd_ai_views_heal($pdo),
                      'tables'   => fn() => ncd_ai_tables_heal($pdo),
                      'nightly'  => fn() => ncd_ai_nightly_kick($pdo),
                      'orders_status_default' => fn() => ncd_ai_orders_status_default($pdo),
                      'legacy_user_fks' => fn() => ncd_ai_drop_legacy_user_fks($pdo)] as $k => $fn) {
                try { $out[$k] = $fn(); }   // each check on its own: one failing never stops the others, nor the page
                catch (Throwable $e) { error_log('[hearts360] auto-check ' . $k . ': ' . $e->getMessage()); }
            }
            return $out;
        }

        $st = ncd_ai_state();
        if (!empty($st['failed_at']) && time() - (int) $st['failed_at'] < 600) { return ['state' => 'waiting', 'last_error' => $st['error'] ?? '']; }

        /* 001 applied = the module is installed and only a newer migration is
           pending: apply it whatever else is on the server. Only a first install
           waits for a person when there is a hearts360_v2 to import. */
        $has001 = false;
        try { $has001 = (bool) $pdo->query("SELECT 1 FROM ncd_schema_migrations WHERE version = '001'")->fetchColumn(); } catch (Throwable $e) {}
        $legacy = $has001 ? [] : ncd_ai_legacy($pdo);
        if ($legacy) {
            error_log('[hearts360] auto-install skipped: ' . implode(', ', $legacy) . ' is on this server - import it from the NCDs Deployment page (it is backed up first)');
            return ['state' => 'legacy-present', 'legacy' => $legacy];
        }

        if (!(int) $pdo->query("SELECT GET_LOCK('h360_auto_install', 0)")->fetchColumn()) { return ['state' => 'busy']; }
        try {
            if (ncd_ai_installed($pdo)) { return ['state' => 'installed']; }   // someone finished meanwhile
            $rep = ncd_ai_call('db/migrate.php?action=up&legacy=none&format=json', 300);
            if (!$rep || empty($rep['ok'])) {
                $why = $rep ? implode(' | ', array_map(fn($l) => $l[1], array_filter($rep['lines'] ?? [], fn($l) => $l[0] === 'FAIL'))) : 'no answer from ' . ncd_ai_loopback_url('db/migrate.php');
                error_log('[hearts360] auto-install FAILED: ' . $why);
                ncd_ai_state(['failed_at' => time(), 'error' => $why]);
                return ['state' => 'failed', 'error' => $why];
            }
            $done = array_values(array_map(fn($l) => $l[1], array_filter($rep['lines'], fn($l) => $l[0] === 'DONE')));
            if (($fac = ncd_ai_seed_facility($pdo)) !== null) { $done[] = 'facility ' . $fac . ' added'; }
            error_log('[hearts360] auto-install done: ' . implode(' | ', $done));
            ncd_ai_state(['installed_at' => date('c'), 'failed_at' => 0, 'error' => '', 'done' => $done]
                         + ($has001 ? [] : ['fresh' => true, 'appointments_recopied' => false]));
            return ['state' => 'done', 'done' => $done];
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('h360_auto_install')");
        }
    } catch (Throwable $e) {
        error_log('[hearts360] auto-install error: ' . $e->getMessage());
        ncd_ai_state(['failed_at' => time(), 'error' => $e->getMessage()]);
        return ['state' => 'failed', 'error' => $e->getMessage()];
    }
}

/**
 * Once, after the first patients are enrolled on a fresh install: copy the
 * centre's existing NCD appointments (migration 002's work - it is idempotent),
 * because when 002 ran there was nobody to attach them to.
 */
function ncd_auto_install_after_enrol(): void
{
    try {
        $st = ncd_ai_state();
        if (empty($st['fresh']) || !empty($st['appointments_recopied'])) { return; }
        $pdo = ncd_pdo();
        if ((int) $pdo->query('SELECT COUNT(*) FROM ncd_patients')->fetchColumn() === 0) { return; }   // not enrolled yet
        if (!function_exists('guard_statement')) {
            /* migration 002 checks its one statement with migrate.php's guard; this is
               the same rule for that statement: it may only write ncd_appointments. */
            function guard_statement(string $sql, array $reserved, ?string $legacySchema = null): ?string
            {
                return preg_match('/^\s*INSERT\s+INTO\s+ncd_appointments\s*\(/i', $sql) ? null : 'only INSERT INTO ncd_appointments is allowed here';
            }
        }
        $mig = (static fn(string $f) => include $f)(dirname(__DIR__) . '/db/migrations/002_import_medisoft_ncd_appointments.php');
        $note = is_array($mig) && isset($mig['up']) ? (string) $mig['up'](['pdo' => $pdo, 'reserved' => ['ncds', 'ncd_diagnoses']]) : 'migration 002 not found';
        error_log('[hearts360] auto-install, appointments after first enrolment: ' . $note);
        ncd_ai_state(['appointments_recopied' => true, 'appointments_note' => $note]);
    } catch (Throwable $e) {
        error_log('[hearts360] auto-install appointment copy failed: ' . $e->getMessage());
    }
}
