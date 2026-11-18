<?php
/**
 * GET dashboard.php?date=YYYY-MM-DD      (default today)
 * The Dispensing dashboard: the day at a glance, the last 14 days, the services the patients come from, the most
 * dispensed medicines of the month and the lowest stock. Read-only; same tables and rules as queue.php / reports.php.
 *
 *   today    waiting / unpaid / dispensed patients (medicine orders), diagnosed patients and how many of them have no
 *            medicine ordered, units ordered and handed over
 *   trend    per day, last 14 days up to `date`: diagnosed patients, patients with medicine, units handed over
 *   services patients diagnosed that day per service (all services)
 *   top      5 most ordered medicines of the month, low = 5 lowest stock, stock_out = products at 0 or below
 */
require __DIR__ . '/_bootstrap.php';

function dq(PDO $pdo, $sql, $args = []) { $st = $pdo->prepare($sql); $st->execute($args); return $st->fetchAll(); }

$date = (string) param('date', date('Y-m-d'));
if (!is_ymd($date)) fail('Bad date');
$first14 = date('Y-m-d', strtotime($date . ' -13 days'));
$monthFirst = substr($date, 0, 8) . '01';

/* medicine side of the day: one row per patient */
$med = dq($pdo, 'SELECT client_id, SUM(CASE WHEN done <> 2 AND quantity > 0 THEN 1 ELSE 0 END) AS w,
                        SUM(CASE WHEN done <> 2 AND quantity > 0 THEN quantity ELSE 0 END) AS wu,
                        SUM(CASE WHEN done = 2 THEN quantity ELSE 0 END) AS du,
                        SUM(quantity) AS ou
                 FROM orders WHERE date = ? AND type = \'med\' AND deleted = 0 AND item <> ? GROUP BY client_id', [$date, EXCLUDED_ITEM]);
$waiting = 0; $unpaid = 0; $dispensed = 0; $unitsOrdered = 0; $unitsHanded = 0; $medClients = [];
$dxSet = []; foreach (dq($pdo, 'SELECT DISTINCT client_id FROM diag_client WHERE date = ? AND deleted = 0 AND (diag_id > 0 OR diag_id_sec > 0)', [$date]) as $r0) $dxSet[(string) $r0['client_id']] = 1;   // only patients with a diagnosis count, like the queue
foreach ($med as $m) {
    if (!isset($dxSet[(string) $m['client_id']])) continue;
    $medClients[(string) $m['client_id']] = 1;
    $unitsOrdered += (int) $m['ou']; $unitsHanded += (int) $m['du'];
    if ((int) $m['w'] > 0) { $waiting++; if (unpaid_lines($pdo, (string) $m['client_id'], $date)) $unpaid++; }
    else $dispensed++;
}

/* diagnosis side of the day */
$dx = dq($pdo, 'SELECT client_id, MAX(service) AS service FROM diag_client
                WHERE date = ? AND deleted = 0 AND (diag_id > 0 OR diag_id_sec > 0) GROUP BY client_id', [$date]);
$diagnosed = count($dx); $noMed = 0; $bySvc = [];
foreach ($dx as $x) {
    if (!isset($medClients[(string) $x['client_id']])) $noMed++;
    $sid = (int) $x['service']; $bySvc[$sid] = ($bySvc[$sid] ?? 0) + 1;
}
$names = service_names($pdo); $services = [];
foreach ($bySvc as $sid => $n) $services[] = ['service' => $names[$sid] ?? ('Service ' . $sid), 'patients' => $n];
usort($services, function ($a, $b) { return $b['patients'] - $a['patients']; });

/* trend: three small grouped queries, merged by day */
$days = [];
for ($t = strtotime($first14); $t <= strtotime($date); $t += 86400) $days[date('Y-m-d', $t)] = ['date' => date('Y-m-d', $t), 'diagnosed' => 0, 'medicine' => 0, 'handed' => 0];
foreach (dq($pdo, 'SELECT date, COUNT(DISTINCT client_id) n FROM diag_client WHERE date BETWEEN ? AND ? AND deleted = 0 AND (diag_id > 0 OR diag_id_sec > 0) GROUP BY date', [$first14, $date]) as $r) if (isset($days[$r['date']])) $days[$r['date']]['diagnosed'] = (int) $r['n'];
foreach (dq($pdo, 'SELECT date, COUNT(DISTINCT client_id) n, SUM(CASE WHEN done = 2 THEN quantity ELSE 0 END) h FROM orders WHERE date BETWEEN ? AND ? AND type = \'med\' AND deleted = 0 AND item <> ? GROUP BY date', [$first14, $date, EXCLUDED_ITEM]) as $r) if (isset($days[$r['date']])) { $days[$r['date']]['medicine'] = (int) $r['n']; $days[$r['date']]['handed'] = (int) $r['h']; }

$top = dq($pdo, 'SELECT products.description AS description, SUM(orders.quantity) AS qty
                 FROM orders JOIN products ON orders.item = products.prod_id
                 WHERE orders.type = \'med\' AND orders.deleted = 0 AND orders.date BETWEEN ? AND ?
                 GROUP BY products.prod_id, products.description ORDER BY qty DESC LIMIT 5', [$monthFirst, $date]);
$low = dq($pdo, 'SELECT description, qtty FROM products ORDER BY qtty ASC LIMIT 5');
$out = (int) dq($pdo, 'SELECT COUNT(*) c FROM products WHERE qtty <= 0')[0]['c'];

/* staff: who recorded the diagnoses of the day (diag_client.user), how many patients each, and the medicines
   (orders type 'med') the same person ordered that day: lines and units. Everyone who diagnosed, whatever their post. */
$staffRows = dq($pdo, 'SELECT dc.user AS uid, COUNT(DISTINCT dc.client_id) AS patients, u.fullname, u.post
                       FROM diag_client dc LEFT JOIN users u ON u.id = dc.user
                       WHERE dc.date = ? AND dc.deleted = 0 AND (dc.diag_id > 0 OR dc.diag_id_sec > 0)
                       GROUP BY dc.user, u.fullname, u.post ORDER BY patients DESC, u.fullname', [$date]);
$drugBy = [];
foreach (dq($pdo, 'SELECT user AS uid, COUNT(*) AS lines_n, SUM(quantity) AS units, COUNT(DISTINCT client_id) AS pts
                   FROM orders WHERE date = ? AND type = \'med\' AND deleted = 0 AND item <> ? GROUP BY user', [$date, EXCLUDED_ITEM]) as $r) $drugBy[(string) $r['uid']] = $r;
$staff = [];
foreach ($staffRows as $s) {
    $g = $drugBy[(string) $s['uid']] ?? null;
    $staff[] = ['name' => $s['fullname'] ?: ('User #' . $s['uid']), 'post' => (string) $s['post'], 'patients' => (int) $s['patients'],
                'drug_patients' => $g ? (int) $g['pts'] : 0, 'drug_lines' => $g ? (int) $g['lines_n'] : 0, 'drug_units' => $g ? (int) $g['units'] : 0];
}

ok([
    'date' => $date,
    'today' => ['waiting' => $waiting, 'unpaid' => $unpaid, 'dispensed' => $dispensed, 'diagnosed' => $diagnosed, 'no_medicine' => $noMed,
                'units_ordered' => $unitsOrdered, 'units_handed' => $unitsHanded],
    'trend' => array_values($days),
    'services' => $services,
    'staff' => $staff,
    'top' => array_map(function ($r) { return ['description' => $r['description'], 'qty' => (int) $r['qty']]; }, $top),
    'low' => array_map(function ($r) { return ['description' => $r['description'], 'qty' => (int) $r['qtty']]; }, $low),
    'stock_out' => $out,
    'month_label' => substr($date, 0, 7),
    'generated_at' => date('H:i'),
]);
