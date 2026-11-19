<?php
/**
 * Goods received (the legacy "NEW STOCK" tab: new_stock.php / new_stock1.php / new_stocks.php / new_stock_view.php)
 *
 *   GET  stock.php?days=1            → distinct receipt days with the user who entered them (latest 200)
 *   GET  stock.php?date=YYYY-MM-DD   → receipt lines on that day
 *   POST stock.php?action=receive    → body {product, received, batchno, expdate, PA, date, from}
 *   POST stock.php?action=delete     → body {stock_id}   (only the latest ledger row of a product can be removed)
 *
 * Writes go to exactly the same columns as new_stock1.php:
 *   products.unit_price = PA + 20 %, products.date, products.verified = 0
 *   stock(prod_id, date, from_to, batchno, expdate, received, balance = previous balance + received, user)
 */
require __DIR__ . '/_bootstrap.php';

$action = (string) param('action', '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (param('days') !== null) {
        $rows = $pdo->query('SELECT s.date, u.fullname, COUNT(*) AS line_count, SUM(s.received) AS units, GROUP_CONCAT(DISTINCT s.from_to SEPARATOR \', \') AS suppliers
                             FROM stock s LEFT JOIN users u ON u.id = s.user
                             WHERE s.received IS NOT NULL AND s.received > 0
                             GROUP BY s.date, u.fullname ORDER BY s.date DESC LIMIT 200')->fetchAll();
        ok($rows);
    }
    $date = (string) param('date', date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        fail('Bad date');
    }
    $st = $pdo->prepare('SELECT s.stock_id, s.prod_id, p.description, p.unit_price, s.from_to, s.batchno, s.expdate, s.received, s.balance, s.user, u.fullname,
                                (s.stock_id = (SELECT MAX(stock_id) FROM stock x WHERE x.prod_id = s.prod_id)) AS is_latest
                         FROM stock s JOIN products p ON p.prod_id = s.prod_id LEFT JOIN users u ON u.id = s.user
                         WHERE s.date = ? AND s.received IS NOT NULL AND s.received > 0
                         ORDER BY s.stock_id DESC');
    $st->execute([$date]);
    ok($st->fetchAll(), ['date' => $date]);
}

/* ---------------------------------------------------------------- writes */
require_stock_manager();

if ($action === 'receive') {
    $prod     = (int) param('product', 0);
    $received = (int) param('received', 0);
    $batchno  = trim((string) param('batchno', ''));
    $expdate  = trim((string) param('expdate', ''));
    $pa       = (float) param('PA', 0);
    $date     = trim((string) param('date', date('Y-m-d')));
    $from     = trim((string) param('from', ''));

    if ($prod <= 0)                         fail('Choose a product');
    if ($received <= 0)                     fail('Quantity must be greater than zero');
    if ($from === '')                       fail('Enter the supplier (from)');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date))    fail('Bad date');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expdate)) fail('Enter the expiry date');
    if ($pa <= 0)                           fail('Enter the buying price');   // legacy screen silently set the price to 0 when left blank

    $pv = $pa + (20 * $pa) / 100;           // same formula as new_stock1.php

    try {
        $pdo->beginTransaction();
        $chk = $pdo->prepare('SELECT prod_id FROM products WHERE prod_id = ?');
        $chk->execute([$prod]);
        if (!$chk->fetch()) { $pdo->rollBack(); fail('Product not found', 404); }

        $u = $pdo->prepare('UPDATE products SET unit_price = ?, date = ?, verified = 0 WHERE prod_id = ?');
        $u->execute([$pv, $date, $prod]);

        $last = last_stock_row($pdo, $prod);
        $balance = ($last ? (int) $last['balance'] : 0) + $received;

        $ins = $pdo->prepare('INSERT INTO stock (prod_id, date, from_to, batchno, expdate, received, balance, user) VALUES (?,?,?,?,?,?,?,?)');
        $ins->execute([$prod, $date, $from, $batchno, $expdate, $received, $balance, $ME['id']]);
        $newId = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not save: ' . $e->getMessage(), 500);
    }
    cache_clear();   /* the dashboard figures changed */
    ok(['stock_id' => $newId, 'balance' => $balance, 'unit_price' => $pv], ['message' => 'Stock received']);
}

if ($action === 'delete') {
    $id = (int) param('stock_id', 0);
    if ($id <= 0) fail('Missing stock_id');
    $st = $pdo->prepare('SELECT prod_id, received FROM stock WHERE stock_id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) fail('Entry not found', 404);
    if ((int) $row['received'] <= 0) fail('Only goods-received lines can be removed here');
    $last = last_stock_row($pdo, $row['prod_id']);
    if (!$last || (int) $last['stock_id'] !== $id) {
        fail('Later movements exist for this product; the running balance would break. Record a loss or a correction instead.');
    }
    $d = $pdo->prepare('DELETE FROM stock WHERE stock_id = ?');
    $d->execute([$id]);
    cache_clear();   /* the dashboard figures changed */
    ok(['deleted' => $id], ['message' => 'Entry removed']);
}

fail('Unknown action');
