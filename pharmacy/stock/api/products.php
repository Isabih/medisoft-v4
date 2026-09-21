<?php

require __DIR__ . '/_bootstrap.php';

$q  = trim((string) param('q', ''));
$id = (int) param('id', 0);

$latestSql = 'SELECT s.prod_id, s.balance, s.batchno, s.expdate, s.date
              FROM stock s
              JOIN (SELECT prod_id, MAX(stock_id) AS mx FROM stock GROUP BY prod_id) l
                ON l.prod_id = s.prod_id AND l.mx = s.stock_id';

if ($id > 0) {
    $st = $pdo->prepare('SELECT p.*, ls.balance AS store_balance, ls.batchno AS last_batch, ls.expdate AS last_expiry, ls.date AS last_move
                         FROM products p LEFT JOIN (' . $latestSql . ') ls ON ls.prod_id = p.prod_id
                         WHERE p.prod_id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        fail('Product not found', 404);
    }
    ok(shape($p));
}

if ($q !== '') {
    $st = $pdo->prepare('SELECT p.*, ls.balance AS store_balance, ls.batchno AS last_batch, ls.expdate AS last_expiry, ls.date AS last_move
                         FROM products p LEFT JOIN (' . $latestSql . ') ls ON ls.prod_id = p.prod_id
                         WHERE p.description LIKE ? OR p.code LIKE ?
                         ORDER BY p.description ASC LIMIT 30');
    $like = '%' . $q . '%';
    $st->execute([$like, $like]);
    ok(array_map('shape', $st->fetchAll()));
}

$rows = $pdo->query('SELECT p.*, ls.balance AS store_balance, ls.batchno AS last_batch, ls.expdate AS last_expiry, ls.date AS last_move
                     FROM products p LEFT JOIN (' . $latestSql . ') ls ON ls.prod_id = p.prod_id
                     ORDER BY p.description ASC')->fetchAll();
ok(array_map('shape', $rows));

function shape(array $p)
{
    $store = $p['store_balance'] === null ? null : (int) $p['store_balance'];
    $dist  = (int) $p['qtty'];
    $price = (float) $p['unit_price'];
    $sT = store_threshold($p);
    $dT = dist_threshold($p);
    return [
        'prod_id'        => (int) $p['prod_id'],
        'description'    => $p['description'],
        'code'           => $p['code'],
        'type'           => $p['type'],
        'unit_price'     => $price,
        'buying_price'   => round($price / 1.2, 2),
        'dist_qty'       => $dist,
        'store_balance'  => $store,
        'store_value'    => $store === null ? 0 : round($store * $price, 2),
        'dist_value'     => round($dist * $price, 2),
        'min_qty'        => (int) $p['min_qty'],
        'urg_qty'        => (int) $p['urg_qty'],
        'store_threshold'=> $sT,
        'dist_threshold' => $dT,
        'store_status'   => $store === null ? 'none' : ($store <= 0 ? 'out' : ($store <= $sT ? 'low' : 'ok')),
        'dist_status'    => $dist <= 0 ? 'out' : ($dist <= $dT ? 'low' : 'ok'),
        'last_batch'     => $p['last_batch'],
        'last_expiry'    => $p['last_expiry'],
        'last_move'      => $p['last_move'],
        'verified'       => (int) $p['verified'],
        'insured'        => (int) $p['insured'],
    ];
}
