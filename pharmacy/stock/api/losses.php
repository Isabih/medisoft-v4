<?php
/**
 * Losses (legacy "LOSSES" tab: stock-perte.php / stock-perte1.php)
 *
 *   GET  losses.php                 → every loss line (stock.from_to = 'Loss') with value, newest first
 *   GET  losses.php?product=ID      → batches known for that product (to pick instead of typing)
 *   POST losses.php?action=record   → body {product, batchno, issued, observation, date}
 *
 * Write is the legacy statement: the latest stock row for (product, batch) gives the
 * expiry and the running balance; a new row is appended with
 *   from_to = 'Loss', issued = qty, balance = previous balance − qty, observation, user = me.
 */
require __DIR__ . '/_bootstrap.php';

$action = (string) param('action', '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $prod = (int) param('product', 0);
    if ($prod > 0) {
        $b = $pdo->prepare('SELECT s.batchno, s.expdate, s.balance, s.date
                            FROM stock s JOIN (SELECT batchno, MAX(stock_id) mx FROM stock WHERE prod_id = ? GROUP BY batchno) l
                              ON l.mx = s.stock_id
                            ORDER BY s.stock_id DESC');
        $b->execute([$prod]);
        ok($b->fetchAll());
    }
    $rows = $pdo->query('SELECT s.stock_id, s.prod_id, p.description, p.unit_price, s.batchno, s.expdate, s.observation, s.date, s.issued, s.balance, u.fullname,
                                (s.issued * p.unit_price) AS value
                         FROM stock s JOIN products p ON p.prod_id = s.prod_id LEFT JOIN users u ON u.id = s.user
                         WHERE s.from_to = \'Loss\' ORDER BY s.date DESC, s.stock_id DESC LIMIT 1000')->fetchAll();
    $total = 0; foreach ($rows as $r) { $total += (float) $r['value']; }
    ok($rows, ['total' => round($total)]);
}

require_stock_manager();

if ($action === 'record') {
    $prod    = (int) param('product', 0);
    $batch   = trim((string) param('batchno', ''));
    $issued  = (int) param('issued', 0);
    $obs     = trim((string) param('observation', ''));
    $date    = trim((string) param('date', date('Y-m-d')));
    if ($prod <= 0)   fail('Choose a product');
    if ($issued <= 0) fail('Quantity must be greater than zero');
    if ($batch === '') fail('Enter or pick the batch number the loss belongs to');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('Bad date');

    $st = $pdo->prepare('SELECT expdate, balance FROM stock WHERE prod_id = ? AND batchno = ? ORDER BY stock_id DESC LIMIT 1');
    $st->execute([$prod, $batch]);
    $row = $st->fetch();
    if (!$row) fail('No stock found for this product under batch "' . $batch . '". Check the batch matches a goods-received entry.');

    $balance = (int) $row['balance'] - $issued;
    $ins = $pdo->prepare('INSERT INTO stock (prod_id, date, from_to, batchno, expdate, issued, balance, observation, user) VALUES (?,?,?,?,?,?,?,?,?)');
    $ins->execute([$prod, $date, 'Loss', $batch, $row['expdate'], $issued, $balance, $obs, $ME['id']]);
    cache_clear();   /* the dashboard figures changed */
    ok(['stock_id' => (int) $pdo->lastInsertId(), 'balance' => $balance], ['message' => 'Loss recorded']);
}

fail('Unknown action');
