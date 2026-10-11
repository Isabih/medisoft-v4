<?php
/**
 * db/summary.php - READ-ONLY one-screen summary for settings/ncd_deployment.php (2026-09-24).
 *
 * Answers, in one small JSON, what the deployment page shows to the end user:
 *   - which database the module lives in,
 *   - the module's tables and views: expected / present / missing (names),
 *   - Medisoft's five NCD views: present / missing / broken,
 *   - migrations applied / pending,
 *   - whether an old stand-alone hearts360_v2 (or similar) is on the server,
 *   - ONE state that tells the page what to do next:
 *       ready          everything is in place
 *       install        no module tables and nothing to import -> fresh install (automatic)
 *       update         installed, a newer migration is waiting   -> migrate up (automatic)
 *       heal           installed, a table/view is missing/broken -> migrate heal (automatic)
 *       import         no module tables, an old schema is here   -> backup + import (asks a person)
 *       choose         several old schemas                       -> a person chooses
 *       blocked        module tables without a ledger            -> a person must look
 * Nothing here writes. The page calls migrate.php for the automatic states.
 *
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); header('Content-Type: application/json'); exit(json_encode(['ok' => false, 'error' => 'localhost or an admin session is required'])); }
session_write_close();
header('Content-Type: application/json');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/../includes/db_link.php';
    require_once __DIR__ . '/../includes/host_views.php';
    $pdo = ncd_pdo();

    /* what the migrations own (included inside a function: the files define top-level vars) */
    function summary_load(string $f) { return @include $f; }
    $owns = []; $files = [];
    foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $f) {
        if (!preg_match('/^(\d{3,})_/', basename($f), $m)) { continue; }
        $files[$m[1]] = basename($f, '.php');
        $def = summary_load($f);
        if (is_array($def)) { foreach ((array) ($def['owns'] ?? []) as $n) { $owns[$n] = true; } }
    }
    ksort($files);
    $owns = array_keys($owns);
    $expViews  = array_values(array_filter($owns, fn($n) => strpos($n, 'ncd_v_') === 0));
    $expTables = array_values(array_diff($owns, $expViews));

    /* what is in the database */
    $present = [];
    foreach ($pdo->query("SELECT table_name n, table_type t FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE 'ncd\\_%'")->fetchAll(PDO::FETCH_NUM) as [$n, $t]) {
        $present[$n] = $t === 'VIEW' ? 'view' : 'table';
    }
    $missTables = array_values(array_filter($expTables, fn($n) => !isset($present[$n])));
    $missViews  = array_values(array_filter($expViews, fn($n) => !isset($present[$n])));
    $brokenViews = [];
    foreach ($expViews as $v) {
        if (!isset($present[$v])) { continue; }
        try { $pdo->query('SELECT 1 FROM `' . $v . '` WHERE 0 = 1')->fetchAll(); } catch (Throwable $e) { $brokenViews[] = $v; }
    }

    /* Medisoft's NCD views */
    $hv = ncd_host_views_status($pdo);
    $host = ['expected' => count($hv['views']), 'present' => 0, 'missing' => [], 'broken' => [], 'cannot' => []];
    foreach ($hv['views'] as $name => $s) {
        if ($s['state'] === 'present') {
            if (ncd_host_view_broken($pdo, $name) !== null) { $host['broken'][] = $name; } else { $host['present']++; }
        } elseif ($s['state'] === 'cannot') { $host['cannot'][] = $name . ' (' . ($s['note'] ?? '') . ')'; }
        else { $host['missing'][] = $name; }
    }

    /* migrations */
    $applied = [];
    $hasLedger = isset($present['ncd_schema_migrations']);
    if ($hasLedger) { $applied = $pdo->query('SELECT version FROM ncd_schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN); }
    $pending = array_values(array_diff(array_keys($files), $applied));
    $has001 = in_array('001', $applied, true);

    /* old stand-alone schemas (same test as migrate.php) */
    $legacy = $pdo->query("SELECT table_schema FROM information_schema.tables
                            WHERE table_schema NOT IN ('mysql','information_schema','performance_schema','sys') AND table_schema <> DATABASE()
                            GROUP BY table_schema
                           HAVING SUM(table_name IN ('patients','encounters','vitals','program_enrollments','schema_migrations')) = 5
                              AND SUM(table_name = 'clientts') = 0 ORDER BY table_schema")->fetchAll(PDO::FETCH_COLUMN);

    /* module tables that are here without a ledger (the three empty snapshot tables are dropped by migrate itself) */
    $ownHere = array_values(array_filter($owns, fn($n) => isset($present[$n])));
    $selfMade = ['ncd_ms_vitals', 'ncd_ms_vitals_patients', 'ncd_ms_vitals_state'];
    $orphans = !$hasLedger ? array_values(array_diff($ownHere, $selfMade)) : [];

    /* a few numbers for the end user */
    $counts = [];
    if ($has001) {
        foreach (['patients' => 'ncd_patients', 'encounters' => 'ncd_encounters', 'appointments' => 'ncd_appointments'] as $k => $t) {
            try { $counts[$k] = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); } catch (Throwable $e) { $counts[$k] = null; }
        }
    }

    /* one state */
    if (!$has001) {
        if ($orphans)              { $state = 'blocked'; }
        elseif (count($legacy) > 1) { $state = 'choose'; }
        elseif (count($legacy) === 1) { $state = 'import'; }
        else                       { $state = 'install'; }
    } elseif ($pending) {
        $state = 'update';
    } elseif ($missTables || $missViews || $brokenViews || $host['missing'] || $host['broken']) {
        $state = 'heal';
    } else {
        $state = 'ready';
    }

    echo json_encode([
        'ok'         => true,
        'database'   => DB_NAME,
        'mysql'      => (string) $pdo->query('SELECT VERSION()')->fetchColumn(),
        'state'      => $state,
        'tables'     => ['expected' => count($expTables), 'present' => count($expTables) - count($missTables), 'missing' => $missTables],
        'views'      => ['expected' => count($expViews), 'present' => count($expViews) - count($missViews) - count($brokenViews), 'missing' => $missViews, 'broken' => $brokenViews],
        'host_views' => $host,
        'migrations' => ['total' => count($files), 'applied' => $applied, 'pending' => $pending],
        'legacy'     => $legacy,
        'imported'   => isset($present['ncd_legacy_users']),
        'orphans'    => $orphans,
        'counts'     => $counts,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
