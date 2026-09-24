<?php
include(__DIR__ . '/link.php');
header('Content-Type: text/plain');
$tables = [
  'products','consommables','stock','req','req_code','req_consum_rec','req_code_consum_rec',
  'cons_req_code','perte','perte_consum','internal','posologies','services','insurances',
  'diags','address','stock_suppliers','purchase_orders','purchase_order_items','rms_products',
  'rms_products_pending','rms_fetch_log','delivery_confirmations','delivery_confirmation_items',
  'rms_product_map','rms_consumption_log','rms_sync_runs','rms_settings','stock_count_sessions',
  'stock_count_lines','dist_count_sessions','dist_count_lines','rms_pharmacy_submission_log'
];
foreach ($tables as $t) {
    echo "=== $t ===\n";
    try {
        $st = $dbh->query("SHOW CREATE TABLE `$t`");
        $row = $st->fetch(PDO::FETCH_ASSOC);
        echo ($row['Create Table'] ?? 'NO ROW') . "\n\n";
    } catch (Exception $e) {
        echo "MISSING/ERROR: " . $e->getMessage() . "\n\n";
    }
}
