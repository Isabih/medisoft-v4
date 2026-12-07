<?php
/* =============================================================================
   fp/db/heal.php - re-create FP tables / views that went MISSING (2026-09-24)
   -----------------------------------------------------------------------------
   For a centre where every migration is recorded as applied, but a table or a
   view has since disappeared (dropped by hand, a partial restore). The
   migration runner cannot help there: it only runs PENDING migrations, and
   migration 001 is not repeatable (plain CREATE TABLE).

   What this does, and nothing more:
     - reads db/pf-schema.sql (the current end state, every statement IF NOT
       EXISTS / CREATE OR REPLACE VIEW);
     - runs ONLY the CREATE statements for fp_ objects that are missing here,
       and the view definitions of fp_ views that are missing or broken;
     - for a table it had to re-create, also runs that table's INSERT IGNORE
       reference seeds (fp_methods, fp_stock_items);
     - an existing table is never touched, never altered, never dropped.
   If fp_v_deliveries was re-created it is back to the manual-only definition:
   run db/maternity-link.php?run=yes afterwards (the dashboard says so).

   ?run=yes  do it          (default: say what WOULD be done, change nothing)
   Output: JSON {ok, created:[], seeded:[], skipped:[], error?}
   Access: this machine, or a Medisoft session whose post is admin / titulaire.
   ============================================================================= */
error_reporting(E_ALL);
ini_set('display_errors', '0');
set_time_limit(300);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) { @session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('{"ok":false,"error":"Local access or an admin session is required."}'); }
session_write_close();

$run = ($_GET['run'] ?? '') === 'yes';
$out = ['ok' => true, 'run' => $run, 'created' => [], 'seeded' => [], 'skipped' => []];

try {
    require_once __DIR__ . '/../../link.php';
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $file = __DIR__ . '/pf-schema.sql';
    if (!is_file($file)) { throw new RuntimeException('pf-schema.sql not found'); }

    /* statements, without -- comments */
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
    $stmts = array_values(array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', (string) $sql))));

    $present = [];
    foreach ($dbh->query("SELECT table_name n, table_type t FROM information_schema.tables
                           WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'")->fetchAll(PDO::FETCH_NUM) as [$n, $t]) {
        $present[$n] = $t;
    }
    $brokenView = function (string $v) use ($dbh): bool {
        try { $dbh->query("SELECT 1 FROM `$v` WHERE 0 = 1")->fetchAll(); return false; } catch (Throwable $e) { return true; }
    };

    $todo = []; $recreated = [];
    foreach ($stmts as $s) {
        if (preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS\s+`?(fp_\w+)`?/i', $s, $m)) {
            if (!isset($present[$m[1]])) { $todo[] = [$m[1], 'table', $s]; $recreated[$m[1]] = true; }
        } elseif (preg_match('/^CREATE\s+OR\s+REPLACE\s+VIEW\s+`?(fp_\w+)`?/i', $s, $m)) {
            if (!isset($present[$m[1]]) || $brokenView($m[1])) { $todo[] = [$m[1], 'view', $s]; }
        } elseif (preg_match('/^INSERT\s+IGNORE\s+INTO\s+`?(fp_\w+)`?/i', $s, $m)) {
            $todo[] = [$m[1], 'seed', $s];               /* kept only if its table is re-created */
        }
    }
    /* tables first, then seeds of re-created tables, then views */
    $order = ['table' => 0, 'seed' => 1, 'view' => 2];
    usort($todo, fn($a, $b) => $order[$a[1]] <=> $order[$b[1]]);

    if ($run) { $dbh->exec('SET FOREIGN_KEY_CHECKS = 0'); }
    try {
        foreach ($todo as [$name, $kind, $s]) {
            if ($kind === 'seed' && !isset($recreated[$name])) { continue; }
            if (stripos($name, 'fp_') !== 0) { $out['skipped'][] = $name; continue; }   /* boundary: fp_ only */
            if ($run) { $dbh->exec($s); }
            if ($kind === 'seed') { $out['seeded'][] = $name; } else { $out['created'][] = $name . ' (' . $kind . ')'; }
        }
    } finally {
        if ($run) { $dbh->exec('SET FOREIGN_KEY_CHECKS = 1'); }
    }
    $out['maternity_relink'] = in_array('fp_v_deliveries (view)', $out['created'], true);
    if ($run && $out['created']) { error_log('[fp] heal.php re-created: ' . implode(', ', $out['created'])); }
} catch (Throwable $e) {
    $out['ok'] = false;
    $out['error'] = $e->getMessage();
}
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
