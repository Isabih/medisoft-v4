<?php
/**
 * db/preflight.php - READ-ONLY. Says, before anything is run, whether migration 001
 * can integrate this centre and what would stop it. Added 2026-09-22 for the
 * NCDs Deployment page (settings/ncd_deployment.php).
 *
 * It answers the questions migrate.php only answers by failing:
 *   - which ncd_* objects are already in the Medisoft database, and whose they are
 *     (Medisoft's own, the module's, or unknown);
 *   - whether a module table is already here without a ledger (migrate.php would
 *     stop with "module tables exist but there is no ledger", and an import would
 *     stop with "cannot import: ncd_ tables already exist here");
 *   - for each old stand-alone schema, how many of the module's tables it holds
 *     (the import needs at least 40) and whether a backup of it is on disk.
 * Then it names ONE next action.
 *
 *   db/preflight.php               HTML
 *   db/preflight.php?format=json   for the deployment page
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('preflight: localhost or an admin session is required'); }
session_write_close();

require_once __DIR__ . '/../includes/db_link.php';
$pdo = ncd_pdo();

/* What the migrations own, and what 001 would move in from a stand-alone schema. */
/* Included inside a function: the migration files define their own $owns and
   $renames at top level, and a bare include would overwrite ours. */
function preflight_load(string $f) { return @include $f; }
$owns = []; $renames = [];
foreach (glob(__DIR__ . '/migrations/*.php') ?: [] as $f) {
    $def = preflight_load($f);
    if (!is_array($def)) { continue; }
    foreach ((array) ($def['owns'] ?? []) as $n) { $owns[$n] = true; }
    foreach ((array) ($def['renames'] ?? []) as $r) { $renames[$r[0]] = $r[1]; }
}
$hostKnown = ['ncds' => 1, 'ncd_diagnoses' => 1];
$meta = ['ncd_schema_migrations' => 1, 'ncd_schema_meta' => 1];

$st = $pdo->query("SELECT table_name n, table_type t, table_rows r FROM information_schema.tables
                    WHERE table_schema = DATABASE() AND table_name LIKE 'ncd\\_%' ORDER BY table_name");
$present = ['host' => [], 'module' => [], 'ledger' => [], 'other' => []];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $o) {
    $n = $o['n'];
    $row = ['name' => $n, 'type' => $o['t'] === 'VIEW' ? 'view' : 'table', 'rows' => $o['t'] === 'VIEW' ? null : (int) $o['r']];
    if (isset($meta[$n]))          { $present['ledger'][] = $row; }
    elseif (isset($owns[$n]))      { $present['module'][] = $row; }
    elseif (isset($hostKnown[$n])) { $present['host'][] = $row; }
    elseif ($n === 'ncd_legacy_users') { $present['module'][] = $row; }
    else                           { $present['other'][] = $row; }
}
/* information_schema.table_rows is only an estimate for InnoDB: count for real
   where the answer decides anything. */
foreach ($present['module'] as &$r) {
    if ($r['type'] === 'table') { try { $r['rows'] = (int) $pdo->query('SELECT COUNT(*) FROM `' . $r['name'] . '`')->fetchColumn(); } catch (Throwable $e) {} }
}
unset($r);
$hasLedger = (bool) $present['ledger'];
$ledgerRows = [];
if ($hasLedger) {
    try { $ledgerRows = $pdo->query('SELECT version FROM ncd_schema_migrations')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) {}
}

/* Stand-alone schemas: same test as migrate.php's legacy_candidates(). */
$cands = $pdo->query("SELECT table_schema AS s,
                             SUM(table_name IN ('patients','encounters','vitals','program_enrollments','schema_migrations')) AS hits,
                             SUM(table_name = 'clientts') AS host
                        FROM information_schema.tables
                       WHERE table_schema NOT IN ('mysql','information_schema','performance_schema','sys') AND table_schema <> DATABASE()
                       GROUP BY table_schema HAVING hits = 5 AND host = 0 ORDER BY table_schema")->fetchAll(PDO::FETCH_COLUMN);
$backups = array_map('basename', glob(__DIR__ . '/backups/*.sql') ?: []);
$legacy = [];
foreach ($cands as $s) {
    $q = $pdo->prepare('SELECT table_name FROM information_schema.tables WHERE table_schema = ?');
    $q->execute([$s]);
    $have = array_flip($q->fetchAll(PDO::FETCH_COLUMN));
    $movable = array_values(array_filter(array_keys($renames), fn($n) => isset($have[$n])));
    $pq = 0; try { $pq = (int) $pdo->query('SELECT COUNT(*) FROM `' . $s . '`.`patients`')->fetchColumn(); } catch (Throwable $e) {}
    $bk = array_values(array_filter($backups, fn($b) => strpos($b, $s . '_') === 0));
    rsort($bk);
    $legacy[] = ['schema' => $s, 'movable' => count($movable), 'of' => count($renames), 'patients' => $pq,
                 'complete' => count($movable) >= 40, 'backup' => $bk[0] ?? null];
}

/* Blockers, in the order migrate.php would hit them. */
$blockers = [];
$moduleHere = array_column($present['module'], 'name');
/* The three vitals-snapshot tables the old includes/ms_vitals.php created on first
   use: when they are the only module tables here and all empty, migrate.php drops
   them itself (2026-09-22), so they are not a blocker. */
$selfMade = ['ncd_ms_vitals', 'ncd_ms_vitals_patients', 'ncd_ms_vitals_state'];
$selfMadeOnly = !$hasLedger && $moduleHere && !array_diff($moduleHere, $selfMade)
    && array_sum(array_map(fn($r) => (int) $r['rows'], $present['module'])) === 0;
$notes = [];
if ($selfMadeOnly) {
    $notes[] = 'Found ' . implode(', ', $moduleHere) . ' - empty vitals-snapshot tables made before the module was installed. Apply migrations drops them first; nothing to do by hand.';
    $moduleHere = [];
}
if (!$hasLedger && $moduleHere) {
    $blockers[] = count($moduleHere) . ' module table(s) are already in ' . DB_NAME . ' without a ledger: ' . implode(', ', $moduleHere)
        . '. migrate.php refuses to run until they are dealt with.';
}
foreach ($legacy as $l) {
    if (!$l['complete']) { $blockers[] = $l['schema'] . ' holds only ' . $l['movable'] . ' of the module\'s tables - the import needs 40 or more.'; }
}

/* One next action. */
$next = ['action' => 'none', 'text' => '', 'url' => ''];
$pendingAll = !$hasLedger || count($ledgerRows) < count(glob(__DIR__ . '/migrations/*.php') ?: []);
if (!$pendingAll) {
    $next = ['action' => 'selftest', 'text' => 'Everything is applied. Run the self-test.', 'url' => 'selftest.php'];
} elseif (!$hasLedger && $moduleHere) {
    $empty = array_filter($present['module'], fn($r) => $r['type'] === 'table' && (int) $r['rows'] === 0);
    $next = ['action' => 'resolve', 'url' => 'preflight.php',
             'text' => 'Module tables are here from an earlier, unfinished attempt ('
                     . implode(', ', $moduleHere) . '). '
                     . (count($empty) === count($present['module'])
                        ? 'They are empty: drop them in phpMyAdmin (after the backup), then press Integrate again.'
                        : 'Some hold rows - do not drop them. Report this before going on.')];
} elseif (count($legacy) === 1 && $legacy[0]['complete']) {
    $l = $legacy[0];
    $next = ['action' => 'import', 'legacy' => $l['schema'], 'backup' => $l['backup'],
             'text' => 'Case B: import ' . $l['schema'] . ' (' . $l['movable'] . ' tables, ' . $l['patients'] . ' patients) into ' . DB_NAME . '.',
             'url' => 'migrate.php?action=up&legacy=' . rawurlencode($l['schema'])];
} elseif (count($legacy) > 1) {
    $next = ['action' => 'choose', 'text' => 'Several stand-alone schemas are on this server - choose which one to import.', 'url' => 'migrate.php'];
} else {
    $next = ['action' => 'fresh', 'text' => 'Case A: fresh install into ' . DB_NAME . '.', 'url' => 'migrate.php?action=up'];
}

$out = ['ok' => !$blockers, 'notes' => $notes, 'database' => DB_NAME, 'ledger' => $hasLedger, 'applied' => $ledgerRows,
        'owned' => count($owns), 'present' => $present, 'legacy' => $legacy, 'blockers' => $blockers, 'next' => $next];

if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json');
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
$e = fn($s) => htmlspecialchars((string) $s);
echo '<!doctype html><meta charset="utf-8"><title>HEARTS360 preflight</title><body style="font:14px/1.5 system-ui,sans-serif;max-width:960px;margin:32px auto;padding:0 16px">';
echo '<h1 style="font-size:20px">HEARTS360 preflight <small style="color:#64748b;font-weight:400">' . $e(DB_NAME) . ' - read-only</small></h1>';
echo '<p><b>Next:</b> ' . $e($next['text']) . '</p>';
foreach ($notes as $n) { echo '<p style="color:#475569">' . $e($n) . '</p>'; }
if ($blockers) { echo '<p style="color:#B91C1C;font-weight:600">Blocking:</p><ul>'; foreach ($blockers as $b) { echo '<li style="color:#B91C1C">' . $e($b) . '</li>'; } echo '</ul>'; }
echo '<h3 style="font-size:16px">ncd_* objects in ' . $e(DB_NAME) . '</h3><ul>';
foreach (['host' => 'Medisoft\'s own (never touched)', 'module' => 'module (HEARTS360)', 'ledger' => 'migration ledger', 'other' => 'unknown - neither Medisoft\'s nor the module\'s'] as $k => $label) {
    echo '<li><b>' . $e($label) . ':</b> ' . ($present[$k] ? $e(implode(', ', array_map(fn($r) => $r['name'] . ($r['rows'] !== null ? ' (' . $r['rows'] . ' rows)' : ' (view)'), $present[$k]))) : 'none') . '</li>';
}
echo '</ul><h3 style="font-size:16px">Stand-alone schemas</h3><ul>';
if (!$legacy) { echo '<li>none</li>'; }
foreach ($legacy as $l) { echo '<li>' . $e($l['schema']) . ': ' . $l['movable'] . ' / ' . $l['of'] . ' tables, ' . $l['patients'] . ' patients, backup: ' . $e($l['backup'] ?? 'none') . '</li>'; }
echo '</ul><p><a href="migrate.php">migrations</a> - <a href="?format=json">json</a></p></body>';
