<?php

if (PHP_SAPI !== 'cli') { http_response_code(403); echo "Command line only.\n"; exit(1); }
error_reporting(E_ALL); ini_set('display_errors', '1');
set_time_limit(0);

ob_start();
require_once __DIR__ . '/../../../link.php';
ob_end_clean();
if (!isset($dbh) || !($dbh instanceof PDO)) { fwrite(STDERR, "Database connection failed\n"); exit(2); }
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

require __DIR__ . '/_rms_tables.php';
require __DIR__ . '/_rms_sync_lib.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
$CFG = require __DIR__ . '/_rms_config.php';

$force = in_array('--force', $argv ?? [], true);
$r = rms_auto_run($pdo, $CFG, 'scheduler', $force);

$stamp = date('Y-m-d H:i:s');
if (isset($r['skipped'])) { echo "[$stamp] skipped: {$r['skipped']}\n"; exit(0); }
echo "[$stamp] run #{$r['run_id']}: {$r['summary']}\n";
foreach ($r['actions'] as $a) {
    echo '  - ' . str_pad($a['kind'], 12) . ($a['day'] ?? '') . '  ' . $a['result'] . (isset($a['status']) ? ' ' . $a['status'] : '') . (isset($a['reference']) && $a['reference'] ? ' ' . $a['reference'] : '') . (isset($a['message']) && $a['message'] ? '  ' . $a['message'] : '') . "\n";
}
exit($r['errors'] ? 1 : 0);
