<?php
error_reporting(E_ALL); ini_set('display_errors', '1');
require_once __DIR__ . '/link.php';
if (!isset($dbh) || !($dbh instanceof PDO)) { echo "NO DB\n"; exit; }
$pdo = $dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

require __DIR__ . '/pharmacy/stock/api/_rms_tables.php';
require __DIR__ . '/pharmacy/stock/api/_rms_sync_lib.php';
ensure_rms_tables($pdo);
rms_cons_tables($pdo);
$CFG = require __DIR__ . '/pharmacy/stock/api/_rms_config.php';

header('Content-Type: application/json');
echo "function_exists(rms_auto_tick): " . (function_exists('rms_auto_tick') ? 'yes' : 'NO') . "\n";
echo "auto_status: " . json_encode(rms_auto_status($pdo)) . "\n";
echo "auto_tick result: " . json_encode(rms_auto_tick($pdo, $CFG, 'diagnostic')) . "\n";
