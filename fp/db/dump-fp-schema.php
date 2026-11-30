<?php
/* =============================================================================
   fp/db/dump-fp-schema.php - READ-ONLY. Prints SHOW CREATE for every fp_ object
   on this database, plus the migration ledger, so a consolidated installer can
   be written from what the schema ACTUALLY is rather than from what the
   migration chain is believed to have done.
   Usage: /hie/medisoft/fp/db/dump-fp-schema.php
   ============================================================================= */
error_reporting(E_ALL); ini_set('display_errors', '1');
header('Content-Type: text/plain; charset=utf-8');
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('Local access only.'); }
require_once __DIR__ . '/../../link.php';
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

echo "-- database: " . $dbh->query('SELECT DATABASE()')->fetchColumn() . "\n";
$rows = $dbh->query("SELECT TABLE_NAME, TABLE_TYPE, TABLE_ROWS FROM information_schema.tables
                     WHERE table_schema = DATABASE() AND table_name LIKE 'fp\\_%'
                     ORDER BY TABLE_TYPE, TABLE_NAME")->fetchAll();
echo "-- objects: " . count($rows) . "\n\n";
foreach ($rows as $r) {
    echo "-- ===== {$r['TABLE_NAME']}  ({$r['TABLE_TYPE']}, ~{$r['TABLE_ROWS']} rows) =====\n";
    $c = $dbh->query("SHOW CREATE TABLE `{$r['TABLE_NAME']}`")->fetch(PDO::FETCH_NUM);
    echo $c[1] . ";\n\n";
}
echo "-- ===== reference seeds =====\n";
foreach (['fp_methods', 'fp_stock_items'] as $t) {
    echo "-- $t\n";
    foreach ($dbh->query("SELECT * FROM `$t`")->fetchAll() as $r) {
        $cols = implode(', ', array_map(fn($c) => "`$c`", array_keys($r)));
        $vals = implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $dbh->quote((string)$v), $r));
        echo "INSERT IGNORE INTO `$t` ($cols) VALUES ($vals);\n";
    }
    echo "\n";
}

echo "-- ===== migration ledger =====\n";
try {
    foreach ($dbh->query("SELECT * FROM fp_schema_migrations ORDER BY version")->fetchAll() as $m) {
        echo implode(' | ', array_map(fn($v) => (string)$v, $m)) . "\n";
    }
} catch (Throwable $e) { echo "(no ledger: " . $e->getMessage() . ")\n"; }
