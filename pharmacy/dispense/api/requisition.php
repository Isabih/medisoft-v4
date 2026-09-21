<?php
/**
 * The counter's requisition to the store (what pharmacy/reporting/manage_req.php, req.php and request.php did).
 *
 *   GET  requisition.php?action=current            the requisition being prepared (or the last one), with its lines
 *   GET  requisition.php?action=products&q=text    medicines to add, with the counter quantity and the store balance
 *   GET  requisition.php?action=low                 medicines running low at the counter (qtty at or under urg_qty), with a suggested quantity
 *   GET  requisition.php?action=pending             requisitions sent to the store and still waiting for its confirmation
 *   GET  requisition.php?action=lines&req_number=N  the lines of any requisition (read-only), for the "view" of a sent one
 *   POST requisition.php?action=update  {req_number, product, qtty}                 change the quantity of a line
 *   POST requisition.php?action=add     {req_number, date, comment, product, qtty}   add a line
 *   POST requisition.php?action=remove  {req_number, product}                       take a line out
 *   POST requisition.php?action=send    {req_number}                                mark it sent to the store (confirm_dist = 1)
 *
 * Same statements as the old pages:
 *   add    : INSERT INTO req (req_id, req_number, prod_id, prev_qtty, order_qtty, date, user_id)   prev_qtty = products.qtty now
 *            INSERT INTO req_code (req_number, facility_id, prod_id, period, date, comment, user_id)   facility = internal 'Main'
 *   remove : DELETE FROM req ... AND DELETE FROM req_code ... WHERE prod_id AND req_number
 *   send   : UPDATE req_code SET confirm_dist = 1 WHERE req_number = ? AND user_id = ?
 * The code follows manage_req.php: the last requisition's number, plus one once the store has confirmed it.
 * The old check against the store balance is kept, but only where the store ledger has a row for the product;
 * on sites that do not use the ledger there is nothing to compare with and the line is accepted.
 * The old "requisition 0" branch (which added the quantity to the counter stock) is not reproduced.
 */
require __DIR__ . '/_bootstrap.php';

$action = (string) param('action', 'current');
function rows(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }

function facility_id(PDO $pdo) {
    $st = $pdo->prepare('SELECT service_id FROM internal WHERE location = ? LIMIT 1'); $st->execute(['Main']);
    $v = $st->fetchColumn();
    if ($v === false) { $st = $pdo->query('SELECT service_id FROM internal ORDER BY service_id LIMIT 1'); $v = $st->fetchColumn(); }
    return $v === false ? 1 : (int) $v;
}
function has_ledger(PDO $pdo) { static $h = null; if ($h === null) { $h = (int) $pdo->query('SELECT 1 FROM stock LIMIT 1')->fetchColumn() > 0; } return $h; }
/* The latest balance of every medicine, read once per request instead of once per line. */
function store_balances(PDO $pdo) {
    static $map = null;
    if ($map === null) {
        $map = [];
        if (has_ledger($pdo)) {
            $st = $pdo->query('SELECT s.prod_id, s.balance FROM stock s
                               JOIN (SELECT prod_id, MAX(stock_id) AS last_id FROM stock GROUP BY prod_id) t ON t.last_id = s.stock_id');
            foreach ($st->fetchAll() as $r) $map[(int) $r['prod_id']] = (int) $r['balance'];
        }
    }
    return $map;
}
function store_balance(PDO $pdo, $prod) {
    if (!has_ledger($pdo)) return null;
    $m = store_balances($pdo);
    return array_key_exists((int) $prod, $m) ? $m[(int) $prod] : null;
}
/* the requisition the counter is working on: the latest one; a new number once the store confirmed the last */
function current_header(PDO $pdo) {
    $st = $pdo->query('SELECT req_number, confirmed, confirm_dist, date, comment, user_id FROM req_code ORDER BY time DESC, req_number DESC LIMIT 1');
    $last = $st->fetch();
    if (!$last) return ['req_number' => 1, 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false];
    $agg = $pdo->prepare('SELECT MAX(confirmed) AS confirmed, MAX(confirm_dist) AS sent, MIN(date) AS date, MAX(comment) AS comment FROM req_code WHERE req_number = ?');
    $agg->execute([$last['req_number']]); $a = $agg->fetch();
    if ((int) $a['confirmed'] > 0) return ['req_number' => (int) $last['req_number'] + 1, 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false];
    return ['req_number' => (int) $last['req_number'], 'is_new' => false, 'date' => $a['date'], 'comment' => (string) $a['comment'], 'sent' => (int) $a['sent'] > 0, 'confirmed' => false];
}
function lines_of(PDO $pdo, $req) {
    $st = $pdo->prepare('SELECT DISTINCT r.prod_id, r.prev_qtty, r.order_qtty, r.date, p.description, p.qtty AS counter_qty
                         FROM req r JOIN products p ON p.prod_id = r.prod_id WHERE r.req_number = ? ORDER BY p.description');
    $st->execute([$req]);
    return array_map(function ($x) use ($pdo) {
        return ['prod_id' => (int) $x['prod_id'], 'description' => $x['description'], 'prev_qtty' => (int) $x['prev_qtty'], 'order_qtty' => (int) $x['order_qtty'],
                'counter_qty' => (int) $x['counter_qty'], 'store_balance' => store_balance($pdo, (int) $x['prod_id'])];
    }, $st->fetchAll());
}
function payload(PDO $pdo, $extra = []) {
    $h = current_header($pdo);
    $h['lines'] = $h['is_new'] ? [] : lines_of($pdo, $h['req_number']);
    $h['units'] = array_sum(array_column($h['lines'], 'order_qtty'));
    $h['ledger_in_use'] = has_ledger($pdo);
    $h['can_edit'] = can_dispense();
    ok($h, $extra);
}

if ($action === 'current') payload($pdo);

if ($action === 'low') {
    /* the same rule as the Stock module's counter alerts: urg_qty, default 3. Suggested quantity = 30 days of dispensing, at least the threshold.
       The low products are picked in SQL first, then their 90-day use is read in one grouped pass over orders;
       asking for each product separately meant a full scan of orders per medicine and took half a minute. */
    $low = rows($pdo, 'SELECT prod_id, description, qtty, urg_qty FROM products
                       WHERE qtty <= IF(urg_qty > 0, urg_qty, 3) ORDER BY qtty ASC LIMIT 60');
    $used = [];
    if ($low) {
        $ids = array_column($low, 'prod_id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        $u = rows($pdo, 'SELECT item, SUM(quantity) AS used90 FROM orders
                         WHERE type = \'med\' AND done = 2 AND date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY) AND item IN (' . $in . ')
                         GROUP BY item', $ids);
        foreach ($u as $x) $used[(int) $x['item']] = (int) $x['used90'];
    }
    $out = [];
    foreach ($low as $x) {
        $x['used90'] = isset($used[(int) $x['prod_id']]) ? $used[(int) $x['prod_id']] : 0;
        $thr = (int) $x['urg_qty'] > 0 ? (int) $x['urg_qty'] : 3;
        $suggest = max($thr, (int) round((int) $x['used90'] / 3));
        $bal = store_balance($pdo, (int) $x['prod_id']);
        if ($bal !== null) $suggest = min($suggest, max(0, $bal));      // never suggest more than the store has
        $out[] = ['prod_id' => (int) $x['prod_id'], 'description' => $x['description'], 'counter_qty' => (int) $x['qtty'], 'threshold' => $thr, 'suggest' => $suggest, 'store_balance' => $bal];
    }
    $total = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE qtty <= IF(urg_qty > 0, urg_qty, 3)')->fetchColumn();
    ok(array_slice($out, 0, 40), ['count' => $total]);
}

if ($action === 'pending') {
    /* sent to the store (confirm_dist = 1) and not yet confirmed by it. The store sees the same list in the
       Stock module and confirms from there, which is what moves the stock to the counter. */
    $heads = rows($pdo, 'SELECT rc.req_number, MIN(rc.date) AS date, MAX(rc.comment) AS comment, MAX(u.fullname) AS fullname
                         FROM req_code rc LEFT JOIN users u ON u.id = rc.user_id
                         WHERE rc.confirm_dist = 1 AND rc.confirmed = 0
                         GROUP BY rc.req_number ORDER BY rc.req_number DESC LIMIT 50');
    $totals = [];
    if ($heads) {
        $ids = array_column($heads, 'req_number');
        $in = implode(',', array_fill(0, count($ids), '?'));
        /* counted the same way the lines are listed, so the figures agree with the detail view */
        $t = rows($pdo, 'SELECT req_number, COUNT(*) AS line_count, COALESCE(SUM(order_qtty), 0) AS units FROM
                         (SELECT DISTINCT req_number, prod_id, prev_qtty, order_qtty FROM req WHERE req_number IN (' . $in . ')) d
                         GROUP BY req_number', $ids);
        foreach ($t as $x) $totals[(int) $x['req_number']] = $x;
    }
    $today = new DateTime(date('Y-m-d'));
    $out = array_map(function ($h) use ($totals, $today) {
        $n = (int) $h['req_number'];
        $days = null;
        if ($h['date'] && $h['date'] > '1970-01-01') { try { $days = (int) $today->diff(new DateTime($h['date']))->days; } catch (Exception $e) {} }
        return ['req_number' => $n, 'date' => $h['date'], 'comment' => (string) $h['comment'], 'by' => (string) $h['fullname'],
                'lines' => isset($totals[$n]) ? (int) $totals[$n]['line_count'] : 0,
                'units' => isset($totals[$n]) ? (int) $totals[$n]['units'] : 0,
                'days_waiting' => $days];
    }, $heads);
    ok($out, ['count' => count($out)]);
}

if ($action === 'lines') {
    $n = (int) param('req_number', 0); if ($n <= 0) fail('Bad requisition');
    $st = $pdo->prepare('SELECT MAX(confirmed) AS confirmed, MAX(confirm_dist) AS sent, MIN(date) AS date, MAX(comment) AS comment FROM req_code WHERE req_number = ?'); $st->execute([$n]); $h = $st->fetch();
    if (!$h || $h['date'] === null) fail('Requisition not found', 404);
    $ls = rows($pdo, 'SELECT DISTINCT r.prod_id, r.prev_qtty, r.order_qtty, p.description FROM req r JOIN products p ON p.prod_id = r.prod_id WHERE r.req_number = ? ORDER BY p.description', [$n]);
    ok(['req_number' => $n, 'date' => $h['date'], 'comment' => (string) $h['comment'], 'confirmed' => (int) $h['confirmed'] > 0, 'sent' => (int) $h['sent'] > 0,
        'lines' => array_map(function ($x) { return ['prod_id' => (int) $x['prod_id'], 'description' => $x['description'], 'prev_qtty' => (int) $x['prev_qtty'], 'order_qtty' => (int) $x['order_qtty']]; }, $ls)]);
}

if ($action === 'products') {
    $q = trim((string) param('q', ''));
    $st = $pdo->prepare('SELECT prod_id, description, qtty, unit_price FROM products WHERE description LIKE ? ORDER BY description LIMIT 20');
    $st->execute(['%' . $q . '%']);
    ok(array_map(function ($x) use ($pdo) { return ['prod_id' => (int) $x['prod_id'], 'description' => $x['description'], 'counter_qty' => (int) $x['qtty'], 'store_balance' => store_balance($pdo, (int) $x['prod_id'])]; }, $st->fetchAll()));
}

require_dispenser();
$h = current_header($pdo);
$req = (int) param('req_number', 0);
if ($req <= 0 || $req !== $h['req_number']) fail('This requisition is no longer the one being prepared. Reload the page.', 409, ['code' => 'stale']);
/* as in the old page, lines can still be added or removed after sending, until the store confirms; sending again refreshes the request */

if ($action === 'add') {
    $prod = (int) param('product', 0); $qty = (int) param('qtty', 0);
    $date = (string) param('date', $h['date'] ?: date('Y-m-d')); $comment = trim((string) param('comment', $h['comment']));
    if ($prod <= 0) fail('Pick a medicine');
    if ($qty <= 0) fail('Enter a quantity above zero');
    if (!is_ymd($date)) fail('Bad date');
    $p = $pdo->prepare('SELECT qtty FROM products WHERE prod_id = ?'); $p->execute([$prod]); $prev = $p->fetchColumn();
    if ($prev === false) fail('Unknown medicine', 404);
    $bal = store_balance($pdo, $prod);
    if ($bal !== null && $qty > $bal) fail($bal > 0 ? 'Only ' . $bal . ' in the store. Ask for at most that.' : 'The store has none of this medicine right now.', 400, ['code' => 'balance', 'balance' => $bal]);
    $dup = $pdo->prepare('SELECT COUNT(*) FROM req WHERE req_number = ? AND prod_id = ?'); $dup->execute([$req, $prod]);
    if ((int) $dup->fetchColumn() > 0) fail('This medicine is already on the requisition. Take it out first to change the quantity.', 400, ['code' => 'duplicate']);
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO req (req_id, req_number, prod_id, prev_qtty, order_qtty, date, user_id) VALUES (1, ?, ?, ?, ?, ?, ?)')->execute([$req, $prod, (int) $prev, $qty, $date, $ME['id']]);
        $pdo->prepare('INSERT INTO req_code (req_number, facility_id, prod_id, period, date, comment, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$req, facility_id($pdo), $prod, date('M-Y', strtotime($date)), $date, $comment, $ME['id']]);
        $pdo->commit();
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Could not add the line: ' . $e->getMessage(), 500); }
    payload($pdo, ['message' => 'Line added']);
}

if ($action === 'update') {
    $prod = (int) param('product', 0); $qty = (int) param('qtty', 0);
    if ($prod <= 0) fail('Pick a line');
    if ($qty <= 0) fail('Enter a quantity above zero');
    $bal = store_balance($pdo, $prod);
    if ($bal !== null && $qty > $bal) fail($bal > 0 ? 'Only ' . $bal . ' in the store. Ask for at most that.' : 'The store has none of this medicine right now.', 400, ['code' => 'balance', 'balance' => $bal]);
    $u = $pdo->prepare('UPDATE req SET order_qtty = ? WHERE req_number = ? AND prod_id = ?'); $u->execute([$qty, $req, $prod]);
    if (!$u->rowCount()) { $chk = $pdo->prepare('SELECT COUNT(*) FROM req WHERE req_number = ? AND prod_id = ?'); $chk->execute([$req, $prod]); if (!(int) $chk->fetchColumn()) fail('That line is not on the requisition', 404); }
    payload($pdo, ['message' => 'Quantity changed']);
}

if ($action === 'remove') {
    $prod = (int) param('product', 0);
    if ($prod <= 0) fail('Pick a line');
    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM req WHERE prod_id = ? AND req_number = ?')->execute([$prod, $req]);
        $pdo->prepare('DELETE FROM req_code WHERE prod_id = ? AND req_number = ?')->execute([$prod, $req]);
        $pdo->commit();
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Could not remove the line: ' . $e->getMessage(), 500); }
    payload($pdo, ['message' => 'Line removed']);
}

if ($action === 'send') {
    if ($h['is_new'] || !count(lines_of($pdo, $req))) fail('Add at least one medicine before sending');
    /* the old page limited this to the user's own rows; we mark every line of the requisition so the store sees one whole request */
    $u = $pdo->prepare('UPDATE req_code SET confirm_dist = 1 WHERE req_number = ?'); $u->execute([$req]);
    payload($pdo, ['message' => 'Requisition ' . $req . ' sent to the store', 'rows' => $u->rowCount()]);
}

fail('Unknown action');
