<?php
/**
 * HEARTS360 schema migration runner.
 *
 *   db/migrate.php                 status - changes nothing
 *   db/migrate.php?action=up       apply every pending migration, in order
 *   db/migrate.php?action=adopt    a database that already has the ncd_ tables but
 *                                  no ledger: record every migration whose verify()
 *                                  passes, without running it
 *   db/migrate.php?action=heal     installed database that lost module tables or views
 *                                  (dropped by hand, a partial restore): re-create the
 *                                  missing ones from 001 (CREATE IF NOT EXISTS - an
 *                                  existing table is never touched) and repair
 *                                  Medisoft's NCD views. Run automatically when the
 *                                  module notices a missing table (2026-09-23)
 *   db/migrate.php?action=rollback_import&legacy=<schema>
 *                                  undo 001's import: move the tables back out
 *   &legacy=<schema>               (001 only) import an old stand-alone hearts360
 *                                  database by moving its tables in - needed when
 *                                  more than one candidate schema is on the server
 *   &format=json                   machine-readable
 *
 * Rules (see the Medisoft module convention):
 *  - the module owns ONLY objects whose name starts with ncd_ ; every statement is
 *    regex-checked before it runs and anything else aborts the run (boundary guard)
 *  - host tables that happen to start with ncd_ (ncds, ncd_diagnoses ...) are
 *    recorded as RESERVED on the first run and the guard refuses them forever
 *  - a released migration is never edited: its sha1 is recorded and a mismatch is
 *    reported as a FAIL (fix forward with a new migration)
 *  - DDL is not transactional in MySQL: migrations are repeatable and stop on the
 *    first failure
 *  - the database is whatever Medisoft's link.php names. Nothing here is
 *    schema-qualified except the one-off import RENAME.
 *
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); error_reporting(E_ALL); set_time_limit(600); ini_set('memory_limit', '512M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('migrate: localhost or an admin session is required'); }

require_once __DIR__ . '/../includes/db_link.php';   // DB_* + ncd_pdo(), NCD_PREFIX
require_once __DIR__ . '/../includes/host_views.php'; // Medisoft's NCD views, created when missing (2026-09-23)

const NCD_LEDGER = 'ncd_schema_migrations';
const NCD_META   = 'ncd_schema_meta';

$action = strtolower((string) ($_GET['action'] ?? 'status'));
$format = strtolower((string) ($_GET['format'] ?? 'html'));
$legacy = trim((string) ($_GET['legacy'] ?? ''));
$report = ['db' => DB_NAME, 'prefix' => NCD_PREFIX, 'action' => $action, 'lines' => [], 'ok' => true];
$pdo = ncd_pdo();

function say(array &$r, string $level, string $msg): void { $r['lines'][] = [$level, $msg]; if ($level === 'FAIL') { $r['ok'] = false; } }

/* ---------------------------------------------------------------- ledger */
function ledger_exists(PDO $pdo): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $st->execute([NCD_LEDGER]);
    return (bool) $st->fetchColumn();
}
function ledger_create(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS `' . NCD_LEDGER . '` (
        version     varchar(16)  NOT NULL,
        name        varchar(120) NOT NULL,
        checksum    char(40)     NOT NULL,
        applied_at  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        applied_by  varchar(80)  DEFAULT NULL,
        adopted     tinyint(1)   NOT NULL DEFAULT 0,
        duration_ms int          DEFAULT NULL,
        notes       text,
        PRIMARY KEY (version)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $pdo->exec('CREATE TABLE IF NOT EXISTS `' . NCD_META . '` (
        k varchar(64) NOT NULL, v text, updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (k)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
}
function meta_get(PDO $pdo, string $k): ?string
{
    try { $st = $pdo->prepare('SELECT v FROM `' . NCD_META . '` WHERE k = ?'); $st->execute([$k]); $v = $st->fetchColumn(); return $v === false ? null : (string) $v; }
    catch (Throwable $e) { return null; }
}
function meta_set(PDO $pdo, string $k, string $v): void
{
    $pdo->prepare('INSERT INTO `' . NCD_META . '` (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')->execute([$k, $v]);
}

/* ------------------------------------------------------- schema helpers */
function tables_like(PDO $pdo, string $schema, string $prefix): array
{
    $st = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_name LIKE ? ORDER BY table_name');
    $st->execute([$schema, str_replace('_', '\\_', $prefix) . '%']);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}
function schema_tables(PDO $pdo, string $schema): array
{
    $st = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ? ORDER BY table_name');
    $st->execute([$schema]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}
/** Host tables starting with the prefix that the module does NOT own. Frozen on first run. */
function reserved_names(PDO $pdo): array
{
    $stored = meta_get($pdo, 'reserved');
    if ($stored !== null) { return json_decode($stored, true) ?: []; }
    return [];
}
function freeze_reserved(PDO $pdo, array $moduleNames): array
{
    $stored = meta_get($pdo, 'reserved');
    if ($stored !== null) { return json_decode($stored, true) ?: []; }
    $own = array_flip($moduleNames);
    $reserved = ['ncds', 'ncd_diagnoses'];                       // known Medisoft tables
    foreach (tables_like($pdo, DB_NAME, NCD_PREFIX) as $t) {      // plus anything else host-owned
        if (!isset($own[$t]) && $t !== NCD_LEDGER && $t !== NCD_META) { $reserved[] = $t; }
    }
    $reserved = array_values(array_unique($reserved));
    meta_set($pdo, 'reserved', json_encode($reserved));
    return $reserved;
}

/* ------------------------------------------------------- boundary guard */
/**
 * Every object a statement creates, alters, drops, renames or writes must start
 * with the prefix and must not be reserved. Reads (SELECT) are not guarded.
 * Returns null when the statement is allowed, else the reason.
 */
function guard_statement(string $sql, array $reserved, ?string $legacySchema = null): ?string
{
    $s = preg_replace('/\s+/', ' ', trim($sql));
    if ($s === '' || preg_match('/^(SET |SELECT )/i', $s)) { return null; }
    $names = [];
    // CREATE TABLE [IF NOT EXISTS] `x` | CREATE [OR REPLACE] [...] VIEW `x` | ALTER TABLE `x` | DROP TABLE|VIEW [IF EXISTS] `x` | TRUNCATE `x`
    if (preg_match('/^(?:CREATE(?: OR REPLACE)?(?: ALGORITHM=\w+)?(?: DEFINER=\S+)?(?: SQL SECURITY \w+)?|ALTER|DROP|TRUNCATE)\s+(?:TABLE|VIEW|TEMPORARY TABLE)?\s*(?:IF (?:NOT )?EXISTS\s+)?`?(?:(\w+)`?\.)?`?(\w+)`?/i', $s, $m)) {
        if (!empty($m[1]) && strcasecmp($m[1], DB_NAME) !== 0) { return 'schema-qualified object outside the module database: ' . $m[1]; }
        $names[] = $m[2];
    } elseif (preg_match('/^RENAME TABLE (.+)$/i', $s, $m)) {
        foreach (explode(',', $m[1]) as $pair) {
            if (!preg_match('/`?(?:(\w+)`?\.)?`?(\w+)`?\s+TO\s+`?(?:(\w+)`?\.)?`?(\w+)`?/i', trim($pair), $p)) { return 'unparseable RENAME'; }
            $fromSchema = $p[1] ?: DB_NAME; $toSchema = $p[3] ?: DB_NAME;
            if (strcasecmp($toSchema, DB_NAME) !== 0) { return 'RENAME target outside the module database'; }
            if (strcasecmp($fromSchema, DB_NAME) !== 0 && ($legacySchema === null || strcasecmp($fromSchema, $legacySchema) !== 0)) { return 'RENAME source ' . $fromSchema . ' is not the declared legacy schema'; }
            if (strcasecmp($fromSchema, DB_NAME) === 0) { $names[] = $p[2]; }
            $names[] = $p[4];
        }
    } elseif (preg_match('/^(?:INSERT(?: IGNORE)?(?: INTO)?|REPLACE(?: INTO)?|UPDATE|DELETE FROM)\s+`?(\w+)`?/i', $s, $m)) {
        $names[] = $m[1];
    } else {
        return 'statement type not allowed by the guard: ' . substr($s, 0, 40);
    }
    foreach ($names as $n) {
        if (stripos($n, NCD_PREFIX) !== 0) { return 'object outside the ncd_ boundary: ' . $n; }
        foreach ($reserved as $r) { if (strcasecmp($r, $n) === 0) { return 'reserved host table: ' . $n; } }
    }
    return null;
}

/* ---------------------------------------------------------- migrations */
function load_migrations(): array
{
    $out = [];
    foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $file) {
        if (!preg_match('/^(\d{3,})_([a-z0-9_]+)\.php$/i', basename($file), $m)) { continue; }
        $def = require $file;
        if (!is_array($def) || empty($def['name'])) { throw new RuntimeException('bad migration file ' . basename($file)); }
        $out[$m[1]] = ['version' => $m[1], 'file' => $file, 'checksum' => sha1_file($file)] + $def;
    }
    ksort($out, SORT_STRING);
    return $out;
}
function applied_versions(PDO $pdo): array
{
    if (!ledger_exists($pdo)) { return []; }
    $rows = $pdo->query('SELECT version, checksum, adopted FROM `' . NCD_LEDGER . '`')->fetchAll(PDO::FETCH_ASSOC);
    $out = []; foreach ($rows as $r) { $out[$r['version']] = $r; }
    return $out;
}
/** Run a list of statements under the guard; stops at the first failure. Returns statements executed. */
function run_statements(PDO $pdo, array $statements, array $reserved, ?string $legacySchema, array &$report): int
{
    $n = 0;
    foreach ($statements as $sql) {
        $why = guard_statement($sql, $reserved, $legacySchema);
        if ($why !== null) { throw new RuntimeException('GUARD refused: ' . $why . ' | ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 120)); }
        $pdo->exec($sql); $n++;
    }
    return $n;
}
/** Stand-alone hearts360 schemas on this server (legacy import candidates). */
function legacy_candidates(PDO $pdo): array
{
    // Counted per schema rather than GROUP_CONCAT'd: a 60-table schema overflows
    // group_concat_max_len (1024) and silently drops names - which hid hearts360_v2.
    $st = $pdo->query("SELECT table_schema AS s,
                              SUM(table_name IN ('patients','encounters','vitals','program_enrollments','schema_migrations')) AS hits,
                              SUM(table_name = 'clientts') AS host
                         FROM information_schema.tables
                        WHERE table_schema NOT IN ('mysql','information_schema','performance_schema','sys') AND table_schema <> DATABASE()
                        GROUP BY table_schema HAVING hits = 5 AND host = 0
                        ORDER BY table_schema");
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/* ------------------------------------------------------------- actions */
$migrations = load_migrations();
$moduleNames = [];
foreach ($migrations as $mig) { foreach ((array) ($mig['owns'] ?? []) as $n) { $moduleNames[] = $n; } }
$applied = applied_versions($pdo);
$hasLedger = ledger_exists($pdo);
$present = tables_like($pdo, DB_NAME, NCD_PREFIX);
$reserved = $hasLedger ? reserved_names($pdo) : ['ncds', 'ncd_diagnoses'];
$candidates = legacy_candidates($pdo);
$who = (string) ($_SESSION['valid_user'] ?? ($isLocal ? 'localhost' : 'unknown'));

say($report, 'INFO', 'database ' . DB_NAME . ' on ' . DB_HOST . ' - prefix ' . NCD_PREFIX);
say($report, 'INFO', 'ledger ' . ($hasLedger ? 'present (' . count($applied) . ' recorded)' : 'absent') . ' - ' . count($present) . ' ' . NCD_PREFIX . '* tables present');
if ($reserved) { say($report, 'INFO', 'reserved host tables: ' . implode(', ', $reserved)); }
if ($candidates) { say($report, 'INFO', 'legacy stand-alone schema(s) on this server: ' . implode(', ', $candidates)); }
elseif (!$hasLedger) { say($report, 'INFO', 'no stand-alone hearts360_v2 on this server - up creates every module table and view (fresh install); opening NCDs does it automatically'); }
try {
    $hv = ncd_host_views_status($pdo);
    foreach ($hv['views'] as $hvName => $hvState) {
        if ($hvState['state'] !== 'present') { say($report, 'INFO', "Medisoft view $hvName missing - " . ($hvState['note'] ?? '')); }
        elseif (($hvWhy = ncd_host_view_broken($pdo, $hvName)) !== null) { say($report, 'INFO', "Medisoft view $hvName exists but fails here ($hvWhy) - up repairs it"); }
    }
} catch (Throwable $e) { say($report, 'INFO', 'could not check Medisoft NCD views: ' . $e->getMessage()); }

$ownPresent = array_values(array_intersect($present, $moduleNames));
foreach ($migrations as $v => $mig) {
    if (isset($applied[$v])) {
        $ok = $applied[$v]['checksum'] === $mig['checksum'];
        say($report, $ok ? 'PASS' : 'FAIL', "$v {$mig['name']} - applied" . ($applied[$v]['adopted'] ? ' (adopted)' : '') . ($ok ? '' : ' - CHECKSUM MISMATCH: the migration file was edited after release'));
    } else {
        say($report, 'PEND', "$v {$mig['name']} - pending");
    }
}

try {
    if ($action === 'up') {
        /* Medisoft's own NCD views (view_ncd_clients, ...) that the module reads:
           created from the bundled definitions when missing, never replaced.
           Outside the ncd_ guard on purpose - they are host objects - and limited
           to exactly these five names by includes/host_views.php. */
        foreach (ncd_host_views_repair($pdo) as $hvName => $hvState) {
            say($report, $hvState['state'] === 'repaired' ? 'DONE' : 'NOTE', "Medisoft view $hvName " . $hvState['state'] . ': ' . ($hvState['note'] ?? ''));
        }
        foreach (ncd_host_views_create($pdo)['views'] as $hvName => $hvState) {
            if ($hvState['state'] === 'created') { say($report, 'DONE', "Medisoft view $hvName created (it was missing)"); }
            elseif ($hvState['state'] === 'failed' || $hvState['state'] === 'cannot') { say($report, 'NOTE', "Medisoft view $hvName not created: " . ($hvState['note'] ?? '')); }
        }
        /* Before 2026-09-22 includes/ms_vitals.php created its three snapshot tables
           on first use, even on a database where the module was not installed yet.
           Left empty, they are the only thing that stops a fresh install or an import
           here - and they hold nothing (the snapshot is rebuilt from Medisoft), so
           drop them. Any row in any of them and they are left alone. */
        $selfMade = ['ncd_ms_vitals', 'ncd_ms_vitals_patients', 'ncd_ms_vitals_state'];
        if (!$hasLedger && $ownPresent && !array_diff($ownPresent, $selfMade)) {
            $rows = 0;
            foreach ($ownPresent as $t) { $rows += (int) $pdo->query('SELECT COUNT(*) FROM `' . $t . '`')->fetchColumn(); }
            if ($rows === 0) {
                foreach ($ownPresent as $t) { $pdo->exec('DROP TABLE `' . $t . '`'); }
                say($report, 'DONE', 'dropped ' . count($ownPresent) . ' empty self-provisioned snapshot table(s): ' . implode(', ', $ownPresent));
                $present = tables_like($pdo, DB_NAME, NCD_PREFIX);
                $ownPresent = [];
            }
        }
        if (!$hasLedger && $ownPresent) {
            throw new RuntimeException(count($ownPresent) . ' module tables exist but there is no ledger. Run ?action=adopt first.');
        }
        if (!$hasLedger) { ledger_create($pdo); say($report, 'DONE', 'ledger created'); }
        $reserved = freeze_reserved($pdo, $moduleNames);
        $applied = applied_versions($pdo);
        $ranAny = false;
        foreach ($migrations as $v => $mig) {
            if (isset($applied[$v])) { continue; }
            $ctx = ['pdo' => $pdo, 'reserved' => $reserved, 'legacy' => null, 'candidates' => $candidates, 'report' => &$report, 'who' => $who];
            if (!empty($mig['imports_legacy'])) {
                if ($legacy !== '' && strtolower($legacy) !== 'none') {   // 'none' = fresh install; it is not a schema name (fixed 2026-09-23)
                    if (!in_array($legacy, $candidates, true)) { throw new RuntimeException("legacy schema '$legacy' is not a stand-alone hearts360 database on this server"); }
                    $ctx['legacy'] = $legacy;
                } elseif (count($candidates) === 1) {
                    $ctx['legacy'] = $candidates[0];
                } elseif (count($candidates) > 1) {
                    throw new RuntimeException('several legacy schemas found (' . implode(', ', $candidates) . '). Re-run with &legacy=<schema> to import one, or &legacy=none for a fresh install.');
                }
                if ($legacy === 'none') { $ctx['legacy'] = null; }
            }
            $t0 = microtime(true);
            $notes = null;
            if (isset($mig['up']) && is_callable($mig['up'])) {
                $notes = $mig['up']($ctx);
            } elseif (!empty($mig['sql'])) {
                run_statements($pdo, (array) $mig['sql'], $reserved, null, $report);
            }
            if (isset($mig['verify']) && is_callable($mig['verify'])) {
                $vr = $mig['verify']($pdo);
                if ($vr !== true) { throw new RuntimeException("$v verify failed after up: " . (is_string($vr) ? $vr : 'unknown')); }
            }
            $pdo->prepare('INSERT INTO `' . NCD_LEDGER . '` (version, name, checksum, applied_by, adopted, duration_ms, notes) VALUES (?,?,?,?,0,?,?)')
                ->execute([$v, $mig['name'], $mig['checksum'], $who, (int) round((microtime(true) - $t0) * 1000), is_string($notes) ? $notes : null]);
            say($report, 'DONE', "$v {$mig['name']} applied in " . round(microtime(true) - $t0, 2) . 's' . ($notes ? ' - ' . $notes : ''));
            if (isset($mig['after']) && is_callable($mig['after'])) { foreach ((array) $mig['after']($pdo) as $line) { say($report, 'NOTE', (string) $line); } }
            $ranAny = true;
        }
        if (!$ranAny) { say($report, 'PASS', 'nothing pending - database is at the code\'s schema version'); }
        /* A fresh install has no facility of its own, and enrolment needs one
           (2026-09-23) - add this centre from Medisoft's address table. */
        require_once __DIR__ . '/../includes/auto_install.php';
        if (($fac = ncd_ai_seed_facility($pdo)) !== null) { say($report, 'DONE', 'facility ' . $fac . ' added to ncd_facilities (a fresh install has none)'); }
    } elseif ($action === 'heal') {
        foreach (ncd_host_views_repair($pdo) as $hvName => $hvState) { say($report, $hvState['state'] === 'repaired' ? 'DONE' : 'NOTE', "Medisoft view $hvName " . $hvState['state'] . ': ' . ($hvState['note'] ?? '')); }
        foreach (ncd_host_views_create($pdo)['views'] as $hvName => $hvState) { if ($hvState['state'] === 'created') { say($report, 'DONE', "Medisoft view $hvName created (it was missing)"); } }
        $mig = $migrations['001'] ?? null;
        if (!$mig || !isset($applied['001'])) { throw new RuntimeException('001 is not applied here - use ?action=up'); }
        $before = is_callable($mig['verify'] ?? null) ? $mig['verify']($pdo) : 'no verify()';
        if ($before === true) {
            say($report, 'PASS', 'every module table and view is there - nothing to heal');
        } else {
            say($report, 'INFO', 'before: ' . (is_string($before) ? $before : 'verify failed'));
            $reserved = freeze_reserved($pdo, $moduleNames);
            $n0 = count(tables_like($pdo, DB_NAME, NCD_PREFIX));
            // the fresh-install path of 001: CREATE TABLE IF NOT EXISTS + CREATE OR REPLACE VIEW
            $mig['up'](['pdo' => $pdo, 'reserved' => $reserved, 'legacy' => null, 'candidates' => [], 'report' => &$report, 'who' => $who]);
            $n1 = count(tables_like($pdo, DB_NAME, NCD_PREFIX));
            $after = $mig['verify']($pdo);
            if ($after !== true) { throw new RuntimeException('heal: still ' . (is_string($after) ? $after : 'failing')); }
            say($report, 'DONE', 'healed: ' . ($n1 - $n0) . ' missing module table(s)/view(s) re-created (existing ones untouched)');
            error_log('[hearts360] schema healed: ' . ($n1 - $n0) . ' object(s) re-created; before: ' . (is_string($before) ? $before : ''));
        }
        require_once __DIR__ . '/../includes/auto_install.php';
        ncd_ai_seed_facility($pdo);
    } elseif ($action === 'adopt') {
        if (!$hasLedger) { ledger_create($pdo); say($report, 'DONE', 'ledger created'); }
        $reserved = freeze_reserved($pdo, $moduleNames);
        $applied = applied_versions($pdo);
        foreach ($migrations as $v => $mig) {
            if (isset($applied[$v])) { continue; }
            $vr = isset($mig['verify']) && is_callable($mig['verify']) ? $mig['verify']($pdo) : 'no verify()';
            if ($vr === true) {
                $pdo->prepare('INSERT INTO `' . NCD_LEDGER . '` (version, name, checksum, applied_by, adopted) VALUES (?,?,?,?,1)')->execute([$v, $mig['name'], $mig['checksum'], $who]);
                say($report, 'DONE', "$v {$mig['name']} adopted (already in place)");
            } else {
                say($report, 'PEND', "$v {$mig['name']} not adopted - " . (is_string($vr) ? $vr : 'verify failed') . ' - run ?action=up');
                break;
            }
        }
    } elseif ($action === 'rollback_import') {
        // Undo migration 001's import: move the tables back to the legacy schema so the
        // old stand-alone code works again. FK names stay ncd_fk_* and the blanked
        // legacy user ids are gone (they never matched anyone) - both harmless to the
        // old code. Requires &legacy=<schema> and that schema must still exist.
        if ($legacy === '' || !preg_match('/^[A-Za-z0-9_]+$/', $legacy)) { throw new RuntimeException('rollback_import needs &legacy=<schema>'); }
        $st = $pdo->prepare('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?'); $st->execute([$legacy]);
        if (!$st->fetchColumn()) { throw new RuntimeException("schema $legacy does not exist - create it first (CREATE DATABASE $legacy)"); }
        $mig = $migrations['001'] ?? null;
        if (!$mig || empty($mig['renames'])) { throw new RuntimeException('001 has no rename map'); }
        $here = array_flip($present); $moved = 0;
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach (['ncd_v_followup_queue', 'ncd_v_latest_vitals'] as $v) { if (isset($here[$v])) { $pdo->exec("DROP VIEW IF EXISTS `$v`"); } }
            foreach ($mig['renames'] as [$from, $to]) {
                if (!isset($here[$to])) { continue; }
                $pdo->exec('RENAME TABLE `' . $to . '` TO `' . $legacy . '`.`' . $from . '`'); $moved++;
            }
            if (isset($here['ncd_legacy_users'])) { $pdo->exec('RENAME TABLE `ncd_legacy_users` TO `' . $legacy . '`.`users`'); $moved++; }
        } finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
        if ($hasLedger) { $pdo->exec('DELETE FROM `' . NCD_LEDGER . '` WHERE version = \'001\''); }
        say($report, 'DONE', "$moved table(s) moved back to $legacy; ledger entry 001 removed. Views v_* in $legacy need re-creating from the legacy schema file if the old code is to run.");
    } elseif ($action !== 'status') {
        say($report, 'FAIL', 'unknown action ' . $action);
    }
} catch (Throwable $e) {
    say($report, 'FAIL', 'STOPPED: ' . $e->getMessage());
}

/* ------------------------------------------------------------- output */
if ($format === 'json') { header('Content-Type: application/json'); echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); exit; }
header('Content-Type: text/html; charset=utf-8');
$colors = ['PASS' => '#047857', 'DONE' => '#1D4ED8', 'FAIL' => '#B91C1C', 'PEND' => '#B45309', 'INFO' => '#475569', 'NOTE' => '#6D28D9'];
echo '<!doctype html><meta charset="utf-8"><title>HEARTS360 migrations</title><body style="font:14px/1.5 system-ui,sans-serif;max-width:960px;margin:32px auto;padding:0 16px">';
echo '<h1 style="font-size:20px">HEARTS360 schema migrations <small style="color:#64748b;font-weight:400">' . htmlspecialchars(DB_NAME) . ' - action: ' . htmlspecialchars($action) . '</small></h1>';
echo '<p><a href="?">status</a> - <a href="?action=up">up</a> - <a href="?action=adopt">adopt</a> - <a href="?format=json">json</a> - <a href="selftest.php">selftest</a></p><pre style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px;white-space:pre-wrap">';
foreach ($report['lines'] as [$lvl, $msg]) { echo '<b style="color:' . ($colors[$lvl] ?? '#000') . '">' . str_pad($lvl, 4) . '</b>  ' . htmlspecialchars($msg) . "\n"; }
echo '</pre><p style="color:' . ($report['ok'] ? '#047857' : '#B91C1C') . ';font-weight:600">' . ($report['ok'] ? 'OK' : 'FAILED - see above') . '</p></body>';
