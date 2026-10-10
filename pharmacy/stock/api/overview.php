<?php
/**
 * GET overview.php: the Stock dashboard, counter-first.
 *
 * On most installs the store ledger (`stock`) is empty and every quantity lives at the
 * distribution counter (`products.qtty`), while dispensing history lives in `orders`
 * (type = 'med', done = 2, the same consumption rule the RMS sync uses). So the
 * overview leads with: counter value, dispensing in the last 30 days, counter alerts,
 * and days of cover (qtty ÷ average daily dispensing over 90 days). Store-ledger
 * figures are still returned and shown when the ledger has rows.
 *
 * Reads: products, orders, stock, req_code, users. No writes.
 */
require __DIR__ . '/_bootstrap.php';

/* This dashboard reads three months of `orders` to work out per-medicine use and days of cover, which takes
   about a second on a busy database because `orders` has no index for it. The answer is kept for two minutes
   so moving around the module is instant; the Refresh button and every stock write ask for a fresh one. */
if (empty($_GET['fresh'])) { $cached = cache_get('overview', 120); if ($cached !== null) { echo $cached; exit; } }
ob_start();

$today = date('Y-m-d');
$d30   = date('Y-m-d', strtotime('-30 days'));
$d60   = date('Y-m-d', strtotime('-60 days'));
$d90   = date('Y-m-d', strtotime('-90 days'));
$in90  = date('Y-m-d', strtotime('+90 days'));

/* ---- latest store balance per product (empty on installs that do not use the ledger) ---- */
$latestSql = 'SELECT s.prod_id, s.balance, s.expdate
              FROM stock s JOIN (SELECT prod_id, MAX(stock_id) AS mx FROM stock GROUP BY prod_id) l
                ON l.prod_id = s.prod_id AND l.mx = s.stock_id';

/* ---- dispensing per product: last 30 / 90 days, patients, value ---- */
$disp = [];
$q = $pdo->prepare('SELECT item,
                           SUM(CASE WHEN date >= ? THEN quantity ELSE 0 END) AS u30,
                           SUM(quantity) AS u90,
                           COUNT(DISTINCT CASE WHEN date >= ? THEN client_id END) AS p30,
                           SUM(CASE WHEN date >= ? THEN quantity * unityp ELSE 0 END) AS v30
                    FROM orders WHERE type = \'med\' AND done = 2 AND date >= ? GROUP BY item');
$q->execute([$d30, $d30, $d30, $d90]);
foreach ($q->fetchAll() as $r) { $disp[(string) $r['item']] = $r; }

$products = $pdo->query('SELECT p.prod_id, p.description, p.code, p.unit_price, p.qtty, p.min_qty, p.urg_qty, ls.balance AS store_balance, ls.expdate
                         FROM products p LEFT JOIN (' . $latestSql . ') ls ON ls.prod_id = p.prod_id
                         ORDER BY p.description')->fetchAll();

$kpi = ['products' => count($products), 'counter_value' => 0.0, 'store_value' => 0.0, 'counter_zero' => 0, 'counter_low' => 0,
        'store_low' => 0, 'store_out' => 0, 'expiring' => 0, 'expired' => 0, 'ledgered' => 0,
        'disp30_units' => 0, 'disp30_patients' => 0, 'disp30_value' => 0.0, 'active_products' => 0];
$health = ['ok' => 0, 'low' => 0, 'zero' => 0];                       // counter level per medicine
$cover  = ['critical' => 0, 'short' => 0, 'ok' => 0, 'idle' => 0];    // <30 d / 30–90 d / >90 d / no dispensing in 90 d
$lowCover = []; $counterLow = []; $storeLow = []; $expiring = []; $top = [];

foreach ($products as $p) {
    $price = (float) $p['unit_price'];
    $qty   = (int) $p['qtty'];
    $dT    = dist_threshold($p);
    $kpi['counter_value'] += max(0, $qty) * $price;
    if ($qty <= 0)        { $health['zero']++; $kpi['counter_zero']++; $counterLow[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'qty' => $qty, 'threshold' => $dT]; }
    elseif ($qty <= $dT)  { $health['low']++;  $kpi['counter_low']++;  $counterLow[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'qty' => $qty, 'threshold' => $dT]; }
    else                  { $health['ok']++; }

    $dp = isset($disp[(string) $p['prod_id']]) ? $disp[(string) $p['prod_id']] : null;
    $u90 = $dp ? (int) $dp['u90'] : 0;
    $u30 = $dp ? (int) $dp['u30'] : 0;
    $daily = $u90 / 90;
    $days = $daily > 0 ? (int) floor($qty / $daily) : null;
    if ($u90 > 0) {
        $kpi['active_products']++;
        if ($days < 30)      { $cover['critical']++; }
        elseif ($days < 90)  { $cover['short']++; }
        else                 { $cover['ok']++; }
        if ($days < 90) { $lowCover[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'qty' => $qty, 'days' => $days, 'daily' => round($daily, 1)]; }
    } else { $cover['idle']++; }
    if ($u30 > 0) {
        $kpi['disp30_units'] += $u30; $kpi['disp30_value'] += (float) $dp['v30'];
        $top[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'units' => $u30, 'patients' => (int) $dp['p30'], 'value' => round((float) $dp['v30']), 'qty' => $qty, 'days' => $days];
    }

    /* store ledger (secondary) */
    $store = $p['store_balance'] === null ? null : (int) $p['store_balance'];
    if ($store !== null) {
        $kpi['ledgered']++;
        $kpi['store_value'] += max(0, $store) * $price;
        if ($store <= 0) { $kpi['store_out']++; }
        if ($store <= store_threshold($p)) { $kpi['store_low']++; $storeLow[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'qty' => $store, 'threshold' => store_threshold($p)]; }
        if ($store > 0 && $p['expdate'] && $p['expdate'] !== '0000-00-00' && $p['expdate'] <= $in90) {
            $kpi['expiring']++; if ($p['expdate'] < $today) { $kpi['expired']++; }
            $expiring[] = ['prod_id' => (int) $p['prod_id'], 'description' => $p['description'], 'qty' => $store, 'expdate' => $p['expdate'], 'expired' => $p['expdate'] < $today];
        }
    }
}
usort($lowCover,   function ($a, $b) { return $a['days'] - $b['days']; });
usort($counterLow, function ($a, $b) { return $a['qty'] - $b['qty']; });
usort($storeLow,   function ($a, $b) { return $a['qty'] - $b['qty']; });
usort($expiring,   function ($a, $b) { return strcmp($a['expdate'], $b['expdate']); });
usort($top,        function ($a, $b) { return $b['units'] - $a['units']; });

/* patients served in the last 30 days (distinct, all medicines) and the previous 30 for the trend */
$pt = $pdo->prepare('SELECT COUNT(DISTINCT client_id) FROM orders WHERE type = \'med\' AND done = 2 AND date >= ?');
$pt->execute([$d30]); $kpi['disp30_patients'] = (int) $pt->fetchColumn();
$pv = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM orders WHERE type = \'med\' AND done = 2 AND date >= ? AND date < ?');
$pv->execute([$d60, $d30]); $kpi['disp_prev30_units'] = (int) $pv->fetchColumn();
/* last dispensing date comes free with the recent-days list below, so no separate scan of orders */

/* requisitions waiting for the store */
$pendingReq = (int) $pdo->query('SELECT COUNT(DISTINCT req_number) FROM req_code WHERE confirm_dist = 1 AND confirmed = 0')->fetchColumn();
$pendingInfo = $pdo->query('SELECT MIN(date) AS oldest FROM req_code WHERE confirm_dist = 1 AND confirmed = 0')->fetch();

/* 12-month series: dispensed (orders) and received into the store (ledger, usually zero) */
$series = ['labels' => [], 'months' => [], 'dispensed' => [], 'received' => []];
/* One grouped pass per table over the whole year; asking month by month meant a scan of orders per month.
   Every month is counted from the first of this month rather than from today, because PHP's relative month
   arithmetic skips a month when today is the 29th to the 31st ("-1 month" from 31 March is 3 March). */
$thisMonth  = date('Y-m-01');
$seriesFrom = date('Y-m-01', strtotime($thisMonth . ' -11 months'));
$seriesTo   = date('Y-m-t');
$byMonth = function ($sql) use ($pdo, $seriesFrom, $seriesTo) {
    $st = $pdo->prepare($sql); $st->execute([$seriesFrom, $seriesTo]);
    $m = []; foreach ($st->fetchAll() as $r) $m[(string) $r['ym']] = (int) $r['total'];
    return $m;
};
$dispMonths = $byMonth('SELECT DATE_FORMAT(date, \'%Y-%m\') AS ym, COALESCE(SUM(quantity),0) AS total
                       FROM orders WHERE type = \'med\' AND done = 2 AND date BETWEEN ? AND ? GROUP BY ym');
$recvMonths = $byMonth('SELECT DATE_FORMAT(date, \'%Y-%m\') AS ym, COALESCE(SUM(CASE WHEN received IS NOT NULL THEN received ELSE 0 END),0) AS total
                       FROM stock WHERE date BETWEEN ? AND ? GROUP BY ym');
$thisYear = date('Y');
for ($k = 11; $k >= 0; $k--) {
    $t   = strtotime($thisMonth . " -$k months");
    $ym  = date('Y-m', $t);
    /* a year of months repeats month names, so anything outside this year carries its year */
    $series['labels'][]    = date('Y', $t) === $thisYear ? date('M', $t) : date('M y', $t);
    $series['months'][]    = $ym;
    $series['dispensed'][] = isset($dispMonths[$ym]) ? $dispMonths[$ym] : 0;
    $series['received'][]  = isset($recvMonths[$ym]) ? $recvMonths[$ym] : 0;
}

/* recent dispensing days (for the "recent" table): units, patients, value per day, last 10 days with activity */
$recent = $pdo->query('SELECT date, SUM(quantity) AS units, COUNT(DISTINCT client_id) AS patients, COUNT(DISTINCT item) AS medicines, ROUND(SUM(quantity * unityp)) AS value
                       FROM orders WHERE type = \'med\' AND done = 2 GROUP BY date ORDER BY date DESC LIMIT 10')->fetchAll();
$kpi['last_dispense'] = $recent ? $recent[0]['date'] : null;

$__out = json_encode(['ok' => true, 'data' => [
    'kpi' => [
        'products'          => $kpi['products'],
        'active_products'   => $kpi['active_products'],
        'counter_value'     => round($kpi['counter_value']),
        'counter_zero'      => $kpi['counter_zero'],
        'counter_low'       => $kpi['counter_low'],
        'disp30_units'      => $kpi['disp30_units'],
        'disp_prev30_units' => $kpi['disp_prev30_units'],
        'disp30_patients'   => $kpi['disp30_patients'],
        'disp30_value'      => round($kpi['disp30_value']),
        'last_dispense'     => $kpi['last_dispense'],
        'cover_critical'    => $cover['critical'],
        'store_in_use'      => $kpi['ledgered'] > 0,
        'ledgered'          => $kpi['ledgered'],
        'store_value'       => round($kpi['store_value']),
        'store_low'         => $kpi['store_low'],
        'store_out'         => $kpi['store_out'],
        'expiring'          => $kpi['expiring'],
        'expired'           => $kpi['expired'],
        'pending_req'       => $pendingReq,
        'pending_oldest'    => $pendingInfo ? $pendingInfo['oldest'] : null,
    ],
    'health'    => $health,
    'cover'     => $cover,
    'low_cover' => array_slice($lowCover, 0, 10),
    'counter_low' => array_slice($counterLow, 0, 10),
    'store_low' => array_slice($storeLow, 0, 10),
    'expiring'  => array_slice($expiring, 0, 10),
    'top'       => array_slice($top, 0, 10),
    'recent'    => $recent,
    'series'    => $series,
    'today'     => $today,
    'generated_at' => date('H:i'),
]], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
ob_end_clean();
cache_put('overview', $__out);
echo $__out;
