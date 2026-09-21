<?php
/**
 * Requisitions from the distribution counter to the store (legacy stock_req_view.php / stock_req_view1.php).
 *
 *   GET  requisitions.php                       → requisitions sent to the store (req_code.confirm_dist = 1)
 *   GET  requisitions.php?req_number=N&user_id=U → header + lines (with the store balance per line)
 *   POST requisitions.php?action=update_qty     → body {req_number, prod_id, qty}         (pending only)
 *   POST requisitions.php?action=confirm        → body {req_number, user_id}              (transfers store → distribution)
 *
 * The confirm step is exactly the legacy sequence, wrapped in one transaction:
 *   req.confirmed = 1, req_code.confirmed = 1 (for that req_number + requesting user)
 *   for each line: products.qtty += order_qtty, products.date = today
 *                  stock ← (prod_id, today, 'Distribution', last batch, last expiry, issued = order_qtty,
 *                           balance = last balance − order_qtty, user = me)   [skipped if an identical row exists]
 */
require __DIR__ . '/_bootstrap.php';

$action = (string) param('action', '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $reqNo = (int) param('req_number', 0);
    if ($reqNo > 0) {
        $userId = (int) param('user_id', 0);
        $h = $pdo->prepare('SELECT rc.req_number, rc.date, rc.comment, rc.confirmed, rc.confirm_dist, rc.user_id, rc.period, rc.facility_id, u.fullname, i.location
                            FROM req_code rc LEFT JOIN users u ON u.id = rc.user_id LEFT JOIN internal i ON i.service_id = rc.facility_id
                            WHERE rc.req_number = ? ' . ($userId ? 'AND rc.user_id = ? ' : '') . 'ORDER BY rc.time DESC LIMIT 1');
        $h->execute($userId ? [$reqNo, $userId] : [$reqNo]);
        $head = $h->fetch();
        if (!$head) fail('Requisition not found', 404);
        if (!$userId) $userId = (int) $head['user_id'];

        $l = $pdo->prepare('SELECT r.req_id, r.prod_id, p.description, p.unit_price, p.qtty AS dist_qty_now, r.prev_qtty, r.order_qtty, r.confirmed, r.date,
                                   (SELECT balance FROM stock s WHERE s.prod_id = r.prod_id ORDER BY s.stock_id DESC LIMIT 1) AS store_balance
                            FROM req r JOIN products p ON p.prod_id = r.prod_id
                            WHERE r.req_number = ? AND r.user_id = ? ORDER BY r.req_id DESC');
        $l->execute([$reqNo, $userId]);
        $lines = $l->fetchAll();
        foreach ($lines as &$ln) {
            $ln['store_balance'] = $ln['store_balance'] === null ? null : (int) $ln['store_balance'];
            $ln['after'] = $ln['store_balance'] === null ? null : $ln['store_balance'] - (int) $ln['order_qtty'];
            $ln['short'] = $ln['after'] !== null && $ln['after'] < 0;
        }
        unset($ln);
        ok(['header' => $head, 'lines' => $lines, 'user_id' => $userId]);
    }

    /* list: same join as the legacy screen (facility must exist in `internal`) */
    $rows = $pdo->query('SELECT rc.req_number, MIN(rc.date) AS date, MAX(rc.comment) AS comment, MAX(rc.confirmed) AS confirmed,
                                rc.user_id, u.fullname, i.location,
                                (SELECT COUNT(*) FROM req r WHERE r.req_number = rc.req_number AND r.user_id = rc.user_id) AS line_count,
                                (SELECT COALESCE(SUM(order_qtty),0) FROM req r WHERE r.req_number = rc.req_number AND r.user_id = rc.user_id) AS units
                         FROM req_code rc JOIN internal i ON i.service_id = rc.facility_id JOIN users u ON u.id = rc.user_id
                         WHERE rc.confirm_dist = 1
                         GROUP BY rc.req_number, rc.user_id, u.fullname, i.location
                         ORDER BY rc.req_number DESC LIMIT 500')->fetchAll();
    ok($rows);
}

/* ---------------------------------------------------------------- writes */
require_stock_manager();

if ($action === 'update_qty') {
    $reqNo = (int) param('req_number', 0);
    $prod  = (int) param('prod_id', 0);
    $qty   = (int) param('qty', -1);
    if ($reqNo <= 0 || $prod <= 0) fail('Missing requisition or product');
    if ($qty < 0) fail('Quantity must be zero or more');
    $c = $pdo->prepare('SELECT MAX(confirmed) FROM req WHERE req_number = ? AND prod_id = ?');
    $c->execute([$reqNo, $prod]);
    if ((int) $c->fetchColumn() === 1) fail('This requisition is already confirmed');
    $u = $pdo->prepare('UPDATE req SET order_qtty = ? WHERE prod_id = ? AND req_number = ?');
    $u->execute([$qty, $prod, $reqNo]);
    cache_clear();   /* the dashboard figures changed */
    ok(['updated' => $u->rowCount()], ['message' => 'Quantity updated']);
}

if ($action === 'confirm') {
    $reqNo  = (int) param('req_number', 0);
    $userId = (int) param('user_id', 0);
    if ($reqNo <= 0 || $userId <= 0) fail('Missing requisition');
    $today = date('Y-m-d');

    try {
        $pdo->beginTransaction();

        $chk = $pdo->prepare('SELECT MAX(confirmed) FROM req_code WHERE req_number = ? AND user_id = ?');
        $chk->execute([$reqNo, $userId]);
        if ((int) $chk->fetchColumn() === 1) { $pdo->rollBack(); fail('Already confirmed'); }

        $pdo->prepare('UPDATE req SET confirmed = 1 WHERE req_number = ? AND user_id = ?')->execute([$reqNo, $userId]);
        $pdo->prepare('UPDATE req_code SET confirmed = 1 WHERE req_number = ? AND user_id = ?')->execute([$reqNo, $userId]);

        $l = $pdo->prepare('SELECT r.prod_id, r.order_qtty, p.qtty FROM req r JOIN products p ON p.prod_id = r.prod_id WHERE r.req_number = ? AND r.user_id = ? ORDER BY r.req_id DESC');
        $l->execute([$reqNo, $userId]);
        $lines = $l->fetchAll();

        $updP = $pdo->prepare('UPDATE products SET qtty = ?, date = ? WHERE prod_id = ?');
        $dup  = $pdo->prepare('SELECT stock_id FROM stock WHERE prod_id = ? AND date = ? AND from_to = \'Distribution\' AND batchno = ? AND expdate = ? AND issued = ? AND balance = ? AND user = ?');
        $ins  = $pdo->prepare('INSERT INTO stock (prod_id, date, from_to, batchno, expdate, issued, balance, user) VALUES (?,?,?,?,?,?,?,?)');

        $moved = 0; $skipped = 0;
        foreach ($lines as $ln) {
            $pid = (int) $ln['prod_id']; $ord = (int) $ln['order_qtty'];
            $updP->execute([(int) $ln['qtty'] + $ord, $today, $pid]);
            $last = last_stock_row($pdo, $pid);
            if (!$last) { $skipped++; continue; }              // legacy: no store row → nothing to issue from
            $balance = (int) $last['balance'] - $ord;
            $dup->execute([$pid, $last['date'], $last['batchno'], $last['expdate'], $ord, $balance, $ME['id']]);
            if ($dup->fetch()) { $skipped++; continue; }       // legacy duplicate guard
            $ins->execute([$pid, $today, 'Distribution', $last['batchno'], $last['expdate'], $ord, $balance, $ME['id']]);
            $moved++;
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not confirm: ' . $e->getMessage(), 500);
    }
    cache_clear();   /* the dashboard figures changed */
    ok(['moved' => $moved, 'skipped' => $skipped], ['message' => 'Requisition confirmed. Stock moved to distribution.']);
}

fail('Unknown action');
