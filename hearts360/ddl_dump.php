<?php
/** ddl_dump.php - READ-ONLY, localhost only. Writes the live hearts360_v2 DDL to _bundle/live_ddl.json. Retire when done. */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit; }
ini_set('display_errors', '1'); error_reporting(E_ALL); set_time_limit(120);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json');
$pdo = db(); $H = DB_NAME; $M = MEDISOFT_DB; $out = ['schema' => $H, 'host' => $M, 'tables' => [], 'views' => [], 'fks' => [], 'host' => []];
$st = $pdo->prepare("SELECT table_name n, table_type t FROM information_schema.tables WHERE table_schema = ? ORDER BY table_name");
$st->execute([$H]);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $row = $pdo->query("SHOW CREATE " . ($r['t'] === 'VIEW' ? 'VIEW' : 'TABLE') . " `$H`.`{$r['n']}`")->fetch(PDO::FETCH_NUM);
    if ($r['t'] === 'VIEW') { $out['views'][$r['n']] = $row[1]; } else { $out['tables'][$r['n']] = $row[1]; }
}
$st = $pdo->prepare("SELECT rc.constraint_name c, rc.table_name t, rc.referenced_table_name rt, rc.delete_rule d, rc.update_rule u,
                            GROUP_CONCAT(kcu.column_name ORDER BY kcu.ordinal_position) cols, GROUP_CONCAT(kcu.referenced_column_name ORDER BY kcu.ordinal_position) rcols
                     FROM information_schema.referential_constraints rc
                     JOIN information_schema.key_column_usage kcu ON kcu.constraint_schema = rc.constraint_schema AND kcu.constraint_name = rc.constraint_name AND kcu.table_name = rc.table_name
                     WHERE rc.constraint_schema = ? GROUP BY 1,2,3,4,5 ORDER BY 2,1");
$st->execute([$H]); $out['fks'] = $st->fetchAll(PDO::FETCH_ASSOC);
$out['host']['users_ddl'] = $pdo->query("SHOW CREATE TABLE `$M`.`users`")->fetch(PDO::FETCH_NUM)[1];
$st = $pdo->prepare("SELECT default_character_set_name cs, default_collation_name co FROM information_schema.schemata WHERE schema_name = ?");
$st->execute([$M]); $out['host']['charset'] = $st->fetch(PDO::FETCH_ASSOC);
$st->execute([$H]); $out['module_charset'] = $st->fetch(PDO::FETCH_ASSOC);
// host objects the module reads (so the baseline can assert they exist)
$st = $pdo->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = ? AND table_name IN ('view_ncd_clients','view_ncd_vital_signs','view_ncd_lab_orders','view_ncd_medications','ncds','ncd_diagnoses','vitael_sign','vital_sign','clientts','appointement','orders','posologies','products','acts','diags','users','patients','services','insurances','insurance_patients','address') ORDER BY 1");
$st->execute([$M]); $out['host']['objects_present'] = $st->fetchAll(PDO::FETCH_COLUMN);
$dir = __DIR__ . '/_bundle'; @mkdir($dir);
file_put_contents("$dir/live_ddl.json", json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo json_encode(['ok' => true, 'tables' => count($out['tables']), 'views' => count($out['views']), 'fks' => count($out['fks']),
                  'bytes' => filesize("$dir/live_ddl.json"), 'host' => ['charset' => $out['host']['charset'], 'present' => $out['host']['objects_present']], 'module_charset' => $out['module_charset']], JSON_PRETTY_PRINT);
