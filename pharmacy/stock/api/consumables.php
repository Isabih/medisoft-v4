<?php
/**
 * Consumables (the legacy pair stock-consumx.php / cons-req-rec.php / perte-cons.php, in one place)
 *
 *   GET  consumables.php                  → the list with unit price, counter quantity and what was used
 *   GET  consumables.php?action=entries   → the deliveries and losses recorded here, newest first
 *   POST consumables.php?action=receive   → body {id, qtty, date, comment}
 *   POST consumables.php?action=loss      → body {id, qtty, date, comment}
 *
 * The writes are the legacy ones, unchanged:
 *   receive  INSERT req_consum_rec + INSERT req_code_consum_rec + UPDATE consommables SET qtty = qtty + n
 *            (cons-req-rec.php lines 179, 184, 198)
 *   loss     INSERT perte_consum + UPDATE consommables SET qtty = qtty - n
 *            (perte-cons.php lines 136, 137)
 *
 * A word on the counter quantity. Every consumable was created with a large starting number and, on a
 * site where no delivery and no loss has ever been recorded, the figure has only come down as items were
 * put on bills. `tracked` reports that state so the page can say what the column really is instead of
 * presenting 963,166 envelopes as a stock level.
 */
require __DIR__ . '/_bootstrap.php';

$action = (string) param('action', '');

/* ---------------------------------------------------------------- reads */

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    if ($action === 'entries') {
        $recv = $pdo->query('SELECT h.req_number, h.date, h.comment, h.consum_id, c.name_consommable, c.unit_price,
                                    r.order_qtty AS qtty, r.prev_qtty, u.fullname
                             FROM req_code_consum_rec h
                             JOIN consommables c ON c.id = h.consum_id
                             LEFT JOIN req_consum_rec r ON r.req_number = h.req_number AND r.consum_id = h.consum_id
                             LEFT JOIN users u ON u.id = h.user_id
                             ORDER BY h.date DESC, h.req_number DESC LIMIT 300')->fetchAll();
        $loss = $pdo->query('SELECT p.id_perte, p.date, p.comment, p.consum_id, c.name_consommable, c.unit_price,
                                    p.qtty, u.fullname
                             FROM perte_consum p
                             JOIN consommables c ON c.id = p.consum_id
                             LEFT JOIN users u ON u.id = p.user_id
                             ORDER BY p.date DESC, p.id_perte DESC LIMIT 300')->fetchAll();

        $out = [];
        foreach ($recv as $r) {
            $q = (int) $r['qtty'];
            $out[] = [
                'kind'  => 'receive',
                'ref'   => 'No. ' . (int) $r['req_number'],
                'date'  => $r['date'],
                'item'  => $r['name_consommable'],
                'id'    => (int) $r['consum_id'],
                'qtty'  => $q,
                'value' => round($q * (float) $r['unit_price']),
                'note'  => trim((string) $r['comment']) === 'none' ? '' : $r['comment'],
                'who'   => $r['fullname'],
            ];
        }
        foreach ($loss as $r) {
            $q = (int) $r['qtty'];
            $out[] = [
                'kind'  => 'loss',
                'ref'   => '',
                'date'  => $r['date'],
                'item'  => $r['name_consommable'],
                'id'    => (int) $r['consum_id'],
                'qtty'  => $q,
                'value' => round($q * (float) $r['unit_price']),
                'note'  => $r['comment'],
                'who'   => $r['fullname'],
            ];
        }
        usort($out, function ($a, $b) { return strcmp($b['date'], $a['date']); });
        ok(array_slice($out, 0, 300));
    }

    $from30 = date('Y-m-d', strtotime('-30 days'));

    /* the last twelve calendar months, oldest first, for the little usage bars on each row */
    $months = [];
    for ($i = 11; $i >= 0; $i--) { $months[] = date('Y-m', strtotime('first day of -' . $i . ' month')); }
    $from12 = $months[0] . '-01';

    $items = $pdo->query('SELECT id, name_consommable, type, unit_price, qtty, urg_qty, insured, date
                          FROM consommables ORDER BY name_consommable')->fetchAll();

    /* What actually left the counter. The bill is what moves consommables.qtty, so the figures here are
       counted the same way: every order line that was not deleted. One query gives both the twelve-month
       total and the month by month shape. */
    $um = $pdo->prepare('SELECT item, DATE_FORMAT(date, \'%Y-%m\') ym, SUM(quantity) q FROM orders
                         WHERE type = \'consommable\' AND deleted = 0 AND date >= ? GROUP BY item, ym');
    $um->execute([$from12]);
    $byMonth = [];
    foreach ($um->fetchAll() as $r) { $byMonth[(int) $r['item']][$r['ym']] = (int) $r['q']; }

    $u30 = $pdo->prepare('SELECT item, SUM(quantity) q FROM orders
                          WHERE type = \'consommable\' AND deleted = 0 AND date >= ? GROUP BY item');
    $u30->execute([$from30]);
    $used30 = [];
    foreach ($u30->fetchAll() as $r) { $used30[(int) $r['item']] = (int) $r['q']; }

    $nRecv = (int) $pdo->query('SELECT COUNT(*) FROM req_code_consum_rec')->fetchColumn();
    $nLoss = (int) $pdo->query('SELECT COUNT(*) FROM perte_consum')->fetchColumn();
    $tracked = ($nRecv + $nLoss) > 0;

    $rows = [];
    $tot = ['medical' => 0, 'other' => 0, 'units30' => 0, 'value30' => 0.0, 'itemsUsed' => 0,
            'units12' => 0, 'value12' => 0.0, 'inUse' => 0];
    foreach ($items as $it) {
        $id    = (int) $it['id'];
        $price = (float) $it['unit_price'];
        $qtty  = (int) $it['qtty'];
        $u30n  = isset($used30[$id]) ? $used30[$id] : 0;
        $urg   = (int) $it['urg_qty'];

        $series = [];
        $uyn = 0;
        foreach ($months as $m) {
            $v = isset($byMonth[$id][$m]) ? $byMonth[$id][$m] : 0;
            $series[] = $v;
            $uyn += $v;
        }

        $rows[] = [
            'id'         => $id,
            'name'       => $it['name_consommable'],
            'type'       => $it['type'],
            'unit_price' => round($price, 2),
            'qtty'       => $qtty,
            'value'      => round($qtty * $price),
            'used30'     => $u30n,
            'usedYear'   => $uyn,
            'series'     => $series,
            'value30'    => round($u30n * $price),
            'value12'    => round($uyn * $price),
            'urg_qty'    => $urg,
            'low'        => ($tracked && $urg > 0 && $qtty <= $urg),
            'insured'    => (int) $it['insured'],
            'last_move'  => $it['date'],
        ];
        if ($it['type'] === 'medical') { $tot['medical']++; } else { $tot['other']++; }
        $tot['units30'] += $u30n;
        $tot['value30'] += $u30n * $price;
        $tot['units12'] += $uyn;
        $tot['value12'] += $uyn * $price;
        if ($u30n > 0) { $tot['itemsUsed']++; }
        if ($uyn > 0)  { $tot['inUse']++; }
    }

    ok($rows, ['meta' => [
        'tracked'   => $tracked,
        'receives'  => $nRecv,
        'losses'    => $nLoss,
        'medical'   => $tot['medical'],
        'other'     => $tot['other'],
        'units30'   => $tot['units30'],
        'value30'   => round($tot['value30']),
        'itemsUsed' => $tot['itemsUsed'],
        'units12'   => $tot['units12'],
        'value12'   => round($tot['value12']),
        'inUse'     => $tot['inUse'],
        'notUsed'   => count($items) - $tot['inUse'],
        'months'    => $months,
        'from30'    => $from30,
    ]]);
}

/* --------------------------------------------------------------- writes */

require_stock_manager();

$id   = (int) param('id', 0);
$qty  = (int) param('qtty', 0);
$date = trim((string) param('date', date('Y-m-d')));
$note = trim((string) param('comment', ''));

if ($id <= 0)  fail('Choose a consumable');
if ($qty <= 0) fail('Quantity must be greater than zero');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail('Bad date');
if (strlen($note) > 100) $note = substr($note, 0, 100);

$st = $pdo->prepare('SELECT id, name_consommable, qtty FROM consommables WHERE id = ?');
$st->execute([$id]);
$item = $st->fetch();
if (!$item) fail('That consumable is no longer in the list');
$prev   = (int) $item['qtty'];
$period = date('M-Y', strtotime($date));

if ($action === 'receive') {
    /* the facility the counter belongs to, the way the legacy page looked it up */
    $fac = $pdo->query('SELECT service_id FROM internal WHERE location = \'Main\' LIMIT 1')->fetchColumn();
    if ($fac === false || $fac === null) { $fac = 'main'; }

    $no = (int) $pdo->query('SELECT COALESCE(MAX(req_number), 0) FROM req_code_consum_rec')->fetchColumn();
    $no = $no + 1;

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO req_consum_rec (req_id, req_number, consum_id, prev_qtty, order_qtty) VALUES (1,?,?,?,?)')
            ->execute([$no, $id, $prev, $qty]);
        $pdo->prepare('INSERT INTO req_code_consum_rec (req_number, facility_id, consum_id, period, date, comment, user_id) VALUES (?,?,?,?,?,?,?)')
            ->execute([$no, (string) $fac, $id, $period, $date, ($note === '' ? 'none' : $note), $ME['id']]);
        $pdo->prepare('UPDATE consommables SET qtty = qtty + ?, date = ? WHERE id = ?')
            ->execute([$qty, $date, $id]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        fail('Nothing was saved: ' . $e->getMessage(), 500);
    }
    cache_clear();
    ok(['req_number' => $no, 'qtty' => $prev + $qty], ['message' => 'Delivery recorded']);
}

if ($action === 'loss') {
    if ($qty > $prev) fail('The counter only holds ' . number_format($prev) . ' of this item');

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO perte_consum (comment, date, period, consum_id, user_id, qtty) VALUES (?,?,?,?,?,?)')
            ->execute([$note, $date, $period, $id, $ME['id'], $qty]);
        $pdo->prepare('UPDATE consommables SET qtty = qtty - ? WHERE id = ?')
            ->execute([$qty, $id]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        fail('Nothing was saved: ' . $e->getMessage(), 500);
    }
    cache_clear();
    ok(['qtty' => $prev - $qty], ['message' => 'Loss recorded']);
}

fail('Unknown action');
