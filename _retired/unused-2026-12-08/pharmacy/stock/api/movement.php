<?php
/**
 * GET movement.php?product=ID[&from=YYYY-MM-DD&to=YYYY-MM-DD]
 * The stock card (ledger) of one medicine, the legacy "DRUG MOVEMENT" tab
 * (stock1.php → find_stock.php → stockform/stock_form.php). Read-only.
 */
require __DIR__ . '/_bootstrap.php';

$prod = (int) param('product', 0);
if ($prod <= 0) fail('Missing product');
$from = (string) param('from', '');
$to   = (string) param('to', '');

$p = $pdo->prepare('SELECT prod_id, description, code, unit_price, qtty, min_qty, urg_qty FROM products WHERE prod_id = ?');
$p->execute([$prod]);
$product = $p->fetch();
if (!$product) fail('Product not found', 404);

$sql = 'SELECT s.stock_id, s.date, s.from_to, s.batchno, s.expdate, s.received, s.issued, s.balance, s.observation, u.fullname
        FROM stock s LEFT JOIN users u ON u.id = s.user WHERE s.prod_id = ?';
$args = [$prod];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $sql .= ' AND s.date >= ?'; $args[] = $from; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   { $sql .= ' AND s.date <= ?'; $args[] = $to; }
$sql .= ' ORDER BY s.stock_id DESC LIMIT 500';
$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

foreach ($rows as &$r) {
    $r['kind'] = $r['from_to'] === 'Distribution' ? 'issue' : ($r['from_to'] === 'Loss' ? 'loss' : ((int) $r['received'] > 0 ? 'receipt' : 'other'));
}
unset($r);

/* monthly summary (last 12 months) */
$ms = $pdo->prepare('SELECT DATE_FORMAT(date, \'%Y-%m\') ym,
                            COALESCE(SUM(CASE WHEN received IS NOT NULL THEN received ELSE 0 END),0) received,
                            COALESCE(SUM(CASE WHEN from_to = \'Distribution\' THEN issued ELSE 0 END),0) issued,
                            COALESCE(SUM(CASE WHEN from_to = \'Loss\' THEN issued ELSE 0 END),0) losses
                     FROM stock WHERE prod_id = ? AND date >= ? GROUP BY ym ORDER BY ym');
$ms->execute([$prod, date('Y-m-01', strtotime('-11 months'))]);

$last = last_stock_row($pdo, $prod);
ok([
    'product' => [
        'prod_id'       => (int) $product['prod_id'],
        'description'   => $product['description'],
        'code'          => $product['code'],
        'unit_price'    => (float) $product['unit_price'],
        'dist_qty'      => (int) $product['qtty'],
        'store_balance' => $last ? (int) $last['balance'] : null,
        'last_batch'    => $last ? $last['batchno'] : null,
        'last_expiry'   => $last ? $last['expdate'] : null,
        'store_threshold' => store_threshold($product),
        'dist_threshold'  => dist_threshold($product),
    ],
    'ledger'  => $rows,
    'monthly' => $ms->fetchAll(),
]);
