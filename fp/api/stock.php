<?php
/* =============================================================================
   /api/stock.php
   POST {code, qty}   - record a stock movement against fp_stock_items.

   qty > 0 is a restock (a delivery received), qty < 0 a dispense (units given
   to a client). Both are appended to fp_stock_movements and applied to
   fp_stock_items.current_qty in one transaction, so the running balance and
   its audit trail can never drift apart.

   This endpoint was referenced by FP_API.restock() from the stock worklist but
   did not exist - the button posted to a 404 and the toast still said the
   restock had been recorded. Reading the ledger lives in
   api/worklist.php?view=stock; this is the only writer.

   Note on the dashboard: "Commodities at risk" stays badge-free until at least
   one DISPENSE (delta < 0) has been recorded, because opening balances alone
   are not counted stock. See the comment block in api/dashboard.php.
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('POST');

$b    = request_body();
$code = trim((string)($b['code'] ?? ''));
$qty  = (int)($b['qty'] ?? 0);
$why  = trim((string)($b['reason'] ?? ''));

if ($code === '') json_error('code required');
if ($qty === 0)   json_error('qty must be a non-zero number of units');

$pdo = db();

$st = $pdo->prepare("SELECT code, name, current_qty, threshold FROM fp_stock_items WHERE code = ? LIMIT 1");
$st->execute([$code]);
$item = $st->fetch();
if (!$item) json_error('Unknown stock item: ' . $code, 404);

/* A dispense can never take the balance below zero: that would mean handing
   out units the facility does not have, and it corrupts every later count. */
$newQty = (int)$item['current_qty'] + $qty;
if ($newQty < 0) {
    json_error(sprintf('Only %d units of %s are on hand - cannot remove %d',
        (int)$item['current_qty'], $item['name'], abs($qty)));
}

if ($why === '') $why = $qty > 0 ? 'Restock' : 'Dispensed to client';

$pdo->beginTransaction();
try {
    $pdo->prepare("INSERT INTO fp_stock_movements (item_code, delta, reason, moved_by) VALUES (?,?,?,?)")
        ->execute([$code, $qty, $why, current_provider_id()]);

    /* last_restock only advances on a genuine delivery, not on a dispense. */
    $pdo->prepare($qty > 0
        ? "UPDATE fp_stock_items SET current_qty = ?, last_restock = CURDATE() WHERE code = ?"
        : "UPDATE fp_stock_items SET current_qty = ? WHERE code = ?")
        ->execute([$newQty, $code]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    json_error('Could not record the movement: ' . $e->getMessage(), 500);
}

$threshold = (int)$item['threshold'];
json_ok([
    'code'       => $code,
    'name'       => $item['name'],
    'delta'      => $qty,
    'current'    => $newQty,
    'threshold'  => $threshold,
    'status'     => $newQty <= 0 ? 'stockout' : ($newQty < $threshold ? 'low' : 'available'),
    'recordedBy' => current_provider_name(),
]);
