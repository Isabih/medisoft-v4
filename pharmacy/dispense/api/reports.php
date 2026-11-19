<?php
/**
 * GET reports.php?tab=overview&month=YYYY-MM      the dashboard from pharmacy/reporting/housing.php (default)
 * GET reports.php?tab=consumption&from&to          manage_consommables.php: medicines consumed in a period
 * GET reports.php?tab=daily&month=YYYY-MM          manage_daily.php: units per medicine per day of the month
 * GET reports.php?tab=inventory                    manage_inventory.php: every medicine with quantity and value
 * GET reports.php?tab=inventory_cons               manage_inventory_cons.php: non-medical consumables
 * GET reports.php?tab=requisitions                 req_view.php + cons-req_view_rec.php: confirmed requisitions
 * GET reports.php?tab=losses                       perte1.php: the last 200 recorded losses
 * The pharmacy reports as JSON for the Reports page.
 * Same tables and the same queries as that page (products, consommables type='non-med', orders type='med',
 * req_code, req_code_consum_rec, perte), just parameterised. Read-only.
 *
 * Note on "dispensed": housing.php counts every medicine order line of the period (orders.type='med'), whether or
 * not it has been handed over yet. We return that figure unchanged as `ordered`, and add `handed_over`
 * (the same rows with done = 2) so the page can show both without changing the report's numbers.
 */
require __DIR__ . '/_bootstrap.php';

function scalar(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); $v = $st->fetchColumn(); return $v === null || $v === false ? 0 : $v + 0; }
function rows(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }

$tab = (string) param('tab', 'overview');

/* ------------------------------------------------------------------ consumption (manage_consommables.php) */
if ($tab === 'consumption') {
    $from = (string) param('from', date('Y-m-d')); $to = (string) param('to', date('Y-m-d'));
    if (!is_ymd($from) || !is_ymd($to)) fail('Bad date');
    /* the legacy page: one row per medicine ordered in the period, consumed qty, amount at the order price,
       the current counter quantity and its value. Grouped per product instead of per (product, price). */
    $r = rows($pdo, 'SELECT p.prod_id, p.description, SUM(o.quantity) AS qty, SUM(o.quantity * o.unityp) AS amount,
                            SUM(CASE WHEN o.done = 2 THEN o.quantity ELSE 0 END) AS handed, MAX(o.unityp) AS unityp, p.qtty AS stock
                     FROM orders o JOIN products p ON p.prod_id = o.item
                     WHERE o.type = \'med\' AND o.date BETWEEN ? AND ?
                     GROUP BY p.prod_id, p.description, p.qtty ORDER BY p.description', [$from, $to]);
    /* The shape of the period for each medicine, so a row shows whether it went out steadily or in one
       order. Buckets are days for a period up to two months and calendar months beyond that, which keeps
       the payload and the little chart readable whatever range is asked for. */
    $span    = (int) floor((strtotime($to) - strtotime($from)) / 86400) + 1;
    $byDay   = $span <= 62;
    $expr    = $byDay ? 'DATE(o.date)' : 'DATE_FORMAT(o.date, \'%Y-%m\')';
    $buckets = [];
    if ($byDay) {
        for ($t = strtotime($from); $t <= strtotime($to); $t = strtotime('+1 day', $t)) $buckets[] = date('Y-m-d', $t);
    } else {
        for ($t = strtotime(date('Y-m-01', strtotime($from))); $t <= strtotime($to); $t = strtotime('+1 month', $t)) $buckets[] = date('Y-m', $t);
    }
    $slot = array_flip($buckets);
    $ser  = rows($pdo, 'SELECT o.item, ' . $expr . ' AS b, SUM(o.quantity) AS qty
                        FROM orders o WHERE o.type = \'med\' AND o.date BETWEEN ? AND ? GROUP BY o.item, b', [$from, $to]);
    $seriesBy = [];
    foreach ($ser as $x) {
        $id = (int) $x['item'];
        if (!isset($seriesBy[$id])) $seriesBy[$id] = array_fill(0, count($buckets), 0);
        $k = (string) $x['b'];
        if (isset($slot[$k])) $seriesBy[$id][$slot[$k]] = (int) $x['qty'];
    }

    $tot = 0; $totStock = 0; $out = [];
    foreach ($r as $x) {
        $stockValue = (int) $x['stock'] * (float) $x['unityp'];
        $tot += (float) $x['amount']; $totStock += $stockValue;
        $id = (int) $x['prod_id'];
        $out[] = ['prod_id' => $id, 'description' => $x['description'], 'qty' => (int) $x['qty'], 'handed' => (int) $x['handed'],
                  'amount' => round((float) $x['amount']), 'stock' => (int) $x['stock'], 'stock_value' => round($stockValue),
                  'series' => isset($seriesBy[$id]) ? $seriesBy[$id] : array_fill(0, count($buckets), 0)];
    }
    /* busiest medicine first, so the row number reads as a rank; ties keep alphabetical order */
    usort($out, function ($a, $b) {
        if ($a['qty'] === $b['qty']) return strcasecmp($a['description'], $b['description']);
        return $b['qty'] - $a['qty'];
    });
    ok($out, ['from' => $from, 'to' => $to, 'total_amount' => round($tot), 'total_stock_value' => round($totStock),
              'total_qty' => array_sum(array_column($out, 'qty')), 'buckets' => $buckets, 'by_day' => $byDay]);
}

/* ------------------------------------------------------------------ daily (manage_daily.php) */
if ($tab === 'daily') {
    $month = (string) param('month', date('Y-m'));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) fail('Bad month');
    $first = $month . '-01'; $last = date('Y-m-t', strtotime($first)); $days = (int) date('t', strtotime($first));
    $r = rows($pdo, 'SELECT o.item, p.description, DAY(o.date) AS d, SUM(o.quantity) AS qty
                     FROM orders o JOIN products p ON p.prod_id = o.item
                     WHERE o.type = \'med\' AND o.date BETWEEN ? AND ?
                     GROUP BY o.item, p.description, DAY(o.date) ORDER BY p.description, d', [$first, $last]);
    $items = [];
    foreach ($r as $x) {
        $k = (string) $x['item'];
        if (!isset($items[$k])) $items[$k] = ['item' => (int) $x['item'], 'description' => $x['description'], 'days' => array_fill(1, $days, 0), 'total' => 0];
        $items[$k]['days'][(int) $x['d']] = (int) $x['qty']; $items[$k]['total'] += (int) $x['qty'];
    }
    $list = array_values($items);
    foreach ($list as &$it) $it['days'] = array_values($it['days']);
    unset($it);
    /* busiest medicine first, so the row number reads as a rank; ties keep alphabetical order */
    usort($list, function ($a, $b) {
        if ($a['total'] === $b['total']) return strcasecmp($a['description'], $b['description']);
        return $b['total'] - $a['total'];
    });
    $dayTotals = array_fill(0, $days, 0); foreach ($list as $it) foreach ($it['days'] as $i => $q) $dayTotals[$i] += $q;
    ok($list, ['month' => $month, 'days' => $days, 'day_totals' => $dayTotals, 'total' => array_sum($dayTotals)]);
}

/* ------------------------------------------------------------------ inventories (manage_inventory.php, manage_inventory_cons.php) */
if ($tab === 'inventory') {
    $r = rows($pdo, 'SELECT prod_id AS id, description, unit_price, qtty FROM products ORDER BY description');
    $total = 0; foreach ($r as $x) $total += (float) $x['unit_price'] * (int) $x['qtty'];   // sum first, round once (as the old page does)
    $out = array_map(function ($x) { return ['id' => (int) $x['id'], 'description' => $x['description'], 'unit_price' => (float) $x['unit_price'], 'qty' => (int) $x['qtty'], 'value' => round((float) $x['unit_price'] * (int) $x['qtty'])]; }, $r);
    ok($out, ['total_value' => round($total), 'count' => count($out)]);
}
if ($tab === 'inventory_cons') {
    $r = rows($pdo, 'SELECT id, name_consommable AS description, unit_price, qtty FROM consommables WHERE type = \'non-med\' ORDER BY name_consommable');
    $total = 0; foreach ($r as $x) $total += (float) $x['unit_price'] * (int) $x['qtty'];   // sum first, round once (as the old page does)
    $out = array_map(function ($x) { return ['id' => (int) $x['id'], 'description' => $x['description'], 'unit_price' => (float) $x['unit_price'], 'qty' => (int) $x['qtty'], 'value' => round((float) $x['unit_price'] * (int) $x['qtty'])]; }, $r);
    ok($out, ['total_value' => round($total), 'count' => count($out)]);
}

/* ------------------------------------------------------------------ requisitions (req_view.php, cons-req_view_rec.php) */
if ($tab === 'requisitions') {
    $meds = rows($pdo, 'SELECT DISTINCT rc.req_number, rc.comment, rc.date, u.fullname
                        FROM req_code rc JOIN internal i ON rc.facility_id = i.service_id JOIN users u ON rc.user_id = u.id
                        WHERE rc.confirmed = 1 ORDER BY rc.req_number DESC LIMIT 500');
    $cons = [];
    try {
        $cons = rows($pdo, 'SELECT DISTINCT rc.req_number, rc.comment, rc.date, u.fullname
                            FROM req_code_consum_rec rc JOIN internal i ON rc.facility_id = i.service_id JOIN users u ON rc.user_id = u.id
                            WHERE rc.confirmed = 1 ORDER BY rc.req_number DESC LIMIT 500');
    } catch (Exception $e) { $cons = []; }
    $shape = function ($x) { return ['req_number' => (int) $x['req_number'], 'comment' => (string) $x['comment'], 'date' => $x['date'], 'by' => $x['fullname']]; };
    ok(['meds' => array_map($shape, $meds), 'cons' => array_map($shape, $cons)]);
}

/* ------------------------------------------------------------------ losses (perte1.php) */
if ($tab === 'losses') {
    $r = rows($pdo, 'SELECT p.description, p.unit_price, pe.id_perte, pe.comment, pe.date, pe.prod_id, pe.qtty, u.fullname
                     FROM perte pe JOIN products p ON pe.prod_id = p.prod_id LEFT JOIN users u ON u.id = pe.user_id ORDER BY pe.time DESC, pe.id_perte DESC LIMIT 200');
    $total = 0; foreach ($r as $x) $total += (float) $x['unit_price'] * (int) $x['qtty'];
    $out = array_map(function ($x) { return ['id' => (int) $x['id_perte'], 'description' => $x['description'], 'date' => $x['date'], 'comment' => (string) $x['comment'], 'qty' => (int) $x['qtty'], 'by' => (string) ($x['fullname'] ?? ''), 'unit_price' => (float) $x['unit_price'], 'value' => round((float) $x['unit_price'] * (int) $x['qtty'])]; }, $r);
    ok($out, ['total_value' => round($total), 'count' => count($out)]);
}

if ($tab !== 'overview') fail('Unknown report');

/* ------------------------------------------------------------------ overview (housing.php) */
$month = (string) param('month', date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) fail('Bad month');
$first = $month . '-01';
$isCurrent = ($month === date('Y-m'));
$last = $isCurrent ? date('Y-m-d') : date('Y-m-t', strtotime($first));   // housing.php stops at today
$today = date('Y-m-d');

/* stock values (same as inv_print.php / inv_print_cons_rec.php) */
$medStockValue  = scalar($pdo, 'SELECT SUM(unit_price * qtty) FROM products');
$medStockCount  = scalar($pdo, 'SELECT COUNT(*) FROM products');
$consStockValue = scalar($pdo, 'SELECT SUM(unit_price * qtty) FROM consommables WHERE type = \'non-med\'');
$consStockCount = scalar($pdo, 'SELECT COUNT(*) FROM consommables WHERE type = \'non-med\'');

/* medicines ordered / handed over */
$orderedToday    = scalar($pdo, 'SELECT SUM(quantity) FROM orders WHERE type = \'med\' AND date = ?', [$today]);
$handedToday     = scalar($pdo, 'SELECT SUM(quantity) FROM orders WHERE type = \'med\' AND done = 2 AND date = ?', [$today]);
$orderedMonth    = scalar($pdo, 'SELECT SUM(quantity) FROM orders WHERE type = \'med\' AND date BETWEEN ? AND ?', [$first, $last]);
$handedMonth     = scalar($pdo, 'SELECT SUM(quantity) FROM orders WHERE type = \'med\' AND done = 2 AND date BETWEEN ? AND ?', [$first, $last]);
$patientsMonth   = scalar($pdo, 'SELECT COUNT(DISTINCT client_id, date) FROM orders WHERE type = \'med\' AND done = 2 AND date BETWEEN ? AND ?', [$first, $last]);

/* requisitions (req_code / req_code_consum_rec, as req.php and cons-req-rec.php) */
$reqTotal     = scalar($pdo, 'SELECT COUNT(*) FROM req_code WHERE date BETWEEN ? AND ?', [$first, $last]);
$reqConfirmed = scalar($pdo, 'SELECT COUNT(*) FROM req_code WHERE confirmed = 1 AND date BETWEEN ? AND ?', [$first, $last]);
$reqCons      = 0;
try { $reqCons = scalar($pdo, 'SELECT COUNT(*) FROM req_code_consum_rec WHERE date BETWEEN ? AND ?', [$first, $last]); } catch (Exception $e) { $reqCons = null; }

/* losses (perte joined to products, as perte1.php) */
$lossValue = scalar($pdo, 'SELECT SUM(products.unit_price * perte.qtty) FROM perte JOIN products ON perte.prod_id = products.prod_id WHERE perte.date BETWEEN ? AND ?', [$first, $last]);
$lossQty   = scalar($pdo, 'SELECT SUM(perte.qtty) FROM perte WHERE perte.date BETWEEN ? AND ?', [$first, $last]);

/* top 10 medicines of the month */
$top = rows($pdo, 'SELECT products.description AS description, SUM(orders.quantity) AS qty
                   FROM orders JOIN products ON orders.item = products.prod_id
                   WHERE orders.type = \'med\' AND orders.date BETWEEN ? AND ?
                   GROUP BY products.prod_id, products.description ORDER BY qty DESC LIMIT 10', [$first, $last]);

/* daily trend */
$trend = rows($pdo, 'SELECT orders.date AS d, SUM(orders.quantity) AS qty, SUM(CASE WHEN orders.done = 2 THEN orders.quantity ELSE 0 END) AS handed
                     FROM orders WHERE orders.type = \'med\' AND orders.date BETWEEN ? AND ?
                     GROUP BY orders.date ORDER BY orders.date ASC', [$first, $last]);

/* most recent losses (all time, as housing.php) and lowest stock */
$losses = rows($pdo, 'SELECT products.description, products.unit_price, perte.date, perte.comment, perte.qtty
                      FROM perte JOIN products ON perte.prod_id = products.prod_id ORDER BY perte.time DESC LIMIT 5');
$low = rows($pdo, 'SELECT prod_id, description, qtty, unit_price FROM products ORDER BY qtty ASC LIMIT 5');

ok([
    'month' => $month, 'from' => $first, 'to' => $last, 'is_current' => $isCurrent, 'today' => $today,
    'stock' => ['med_value' => (float) $medStockValue, 'med_products' => (int) $medStockCount, 'cons_value' => (float) $consStockValue, 'cons_items' => (int) $consStockCount],
    'dispensed' => [
        'today' => ['ordered' => (int) $orderedToday, 'handed_over' => (int) $handedToday],
        'month' => ['ordered' => (int) $orderedMonth, 'handed_over' => (int) $handedMonth, 'visits' => (int) $patientsMonth,
                    'days' => count($trend), 'per_day' => count($trend) ? round($orderedMonth / count($trend)) : 0],
    ],
    'requisitions' => ['meds' => (int) $reqTotal, 'confirmed' => (int) $reqConfirmed, 'pending' => (int) ($reqTotal - $reqConfirmed), 'consumables' => $reqCons === null ? null : (int) $reqCons],
    'losses' => ['value' => (float) $lossValue, 'units' => (int) $lossQty],
    'top' => array_map(function ($r) { return ['description' => $r['description'], 'qty' => (int) $r['qty']]; }, $top),
    'trend' => array_map(function ($r) { return ['date' => $r['d'], 'qty' => (int) $r['qty'], 'handed' => (int) $r['handed']]; }, $trend),
    'recent_losses' => array_map(function ($r) { return ['description' => $r['description'], 'date' => $r['date'], 'qty' => (int) $r['qtty'], 'value' => round((float) $r['unit_price'] * (int) $r['qtty']), 'comment' => (string) ($r['comment'] ?? '')]; }, $losses),
    'lowest_stock' => array_map(function ($r) { return ['prod_id' => (int) $r['prod_id'], 'description' => $r['description'], 'qty' => (int) $r['qtty'], 'unit_price' => round((float) $r['unit_price'])]; }, $low),
]);
