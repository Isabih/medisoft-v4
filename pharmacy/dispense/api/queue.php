<?php
/**
 * GET queue.php?date=YYYY-MM-DD
 * The pharmacy worklist for one day: every patient with medicine orders that day, waiting or dispensed,
 * with payment state, service, ordered lines/units and how long they have been waiting.
 *
 * Waiting  = orders.type='med' AND done <> 2 AND quantity > 0 AND deleted = 0 AND item <> 288   (host inservice.php rule,
 *            minus its `insured = 1` filter, because a patient who pays privately still needs their medicines)
 * Dispensed = the same patient/day has med lines with done = 2 and none waiting.
 */
require __DIR__ . '/_bootstrap.php';

$date = (string) param('date', date('Y-m-d'));
if (!is_ymd($date)) fail('Bad date');

$st = $pdo->prepare('SELECT o.client_id,
                            SUM(CASE WHEN o.done <> 2 AND o.quantity > 0 THEN 1 ELSE 0 END) AS waiting_lines,
                            SUM(CASE WHEN o.done <> 2 AND o.quantity > 0 THEN o.quantity ELSE 0 END) AS waiting_units,
                            SUM(CASE WHEN o.done = 2 THEN 1 ELSE 0 END) AS done_lines,
                            SUM(CASE WHEN o.done = 2 THEN o.quantity ELSE 0 END) AS done_units,
                            COUNT(*) AS line_count, MAX(o.time) AS last_time, MIN(o.time) AS first_time, MAX(o.service) AS service,
                            MAX(o.printed) AS printed, MAX(o.voucher_no) AS voucher
                     FROM orders o
                     WHERE o.date = ? AND o.type = \'med\' AND o.deleted = 0 AND o.item <> ?
                     GROUP BY o.client_id');
$st->execute([$date, EXCLUDED_ITEM]);
$groups = $st->fetchAll();

$cons = $pdo->prepare('SELECT client_id, SUM(CASE WHEN done <> 2 AND quantity > 0 THEN 1 ELSE 0 END) AS waiting, COUNT(*) AS line_count FROM orders WHERE date = ? AND type = \'consommable\' AND deleted = 0 GROUP BY client_id');
$cons->execute([$date]);
$consBy = []; foreach ($cons->fetchAll() as $c) $consBy[(string) $c['client_id']] = $c;

prefetch_patients($pdo, array_column($groups, 'client_id'));   // one query for the whole list, not one per patient
$names = service_names($pdo);
$now = new DateTime(); $isToday = ($date === date('Y-m-d'));
$rows = []; $stats = ['waiting' => 0, 'dispensed' => 0, 'unpaid' => 0, 'wait_minutes' => [], 'units_waiting' => 0, 'units_done' => 0];

foreach ($groups as $g) {
    $client = (string) $g['client_id'];
    $p = patient_row($pdo, $client);
    if (!$p) $p = ['patient_id' => $client, 'name' => 'Patient #' . $client, 'sex' => '', 'age' => '', 'tel' => '', 'insurance' => '', 'insurance_label' => 'Unknown patient', 'is_musa' => false, 'categorie' => null];
    $waiting = (int) $g['waiting_lines'] > 0;
    $unpaid = unpaid_lines($pdo, $client, $date, $p['insurance']);
    $since = null; $minutes = null;
    if ($g['last_time'] && $g['last_time'] !== '0000-00-00 00:00:00') {
        try { $t = new DateTime($g['last_time']); $since = $t->format('H:i'); if ($waiting && $isToday) { $minutes = max(0, (int) floor(($now->getTimestamp() - $t->getTimestamp()) / 60)); } } catch (Exception $e) {}
    }
    $c = isset($consBy[$client]) ? $consBy[$client] : null;
    $rows[] = [
        'client_id'      => $client,
        'name'           => $p['name'], 'sex' => $p['sex'], 'age' => $p['age'], 'tel' => $p['tel'],
        'insurance'      => $p['insurance'], 'insurance_label' => $p['insurance_label'], 'is_musa' => $p['is_musa'],
        'service_id'     => (int) $g['service'], 'service' => $names[(int) $g['service']] ?? ('Service ' . $g['service']),
        'status'         => $waiting ? ($unpaid ? 'unpaid' : 'waiting') : 'dispensed',
        'unpaid_lines'   => $unpaid,
        'lines'          => (int) $g['line_count'],
        'waiting_lines'  => (int) $g['waiting_lines'], 'waiting_units' => (int) $g['waiting_units'],
        'done_lines'     => (int) $g['done_lines'],    'done_units'    => (int) $g['done_units'],
        'cons_waiting'   => $c ? (int) $c['waiting'] : 0, 'cons_lines' => $c ? (int) $c['line_count'] : 0,
        'since'          => $since, 'wait_minutes' => $minutes,
        'printed'        => (int) $g['printed'], 'voucher' => (int) $g['voucher'],
    ];
    if ($waiting) { $stats['waiting']++; $stats['units_waiting'] += (int) $g['waiting_units']; if ($minutes !== null) $stats['wait_minutes'][] = $minutes; if ($unpaid) $stats['unpaid']++; }
    else { $stats['dispensed']++; $stats['units_done'] += (int) $g['done_units']; }
}
usort($rows, function ($a, $b) {
    $ra = $a['status'] === 'dispensed' ? 1 : 0; $rb = $b['status'] === 'dispensed' ? 1 : 0;
    if ($ra !== $rb) return $ra - $rb;
    return strcmp((string) $a['since'], (string) $b['since']);       // oldest waiting first
});
$wm = $stats['wait_minutes']; sort($wm);
ok($rows, ['date' => $date, 'stats' => [
    'waiting' => $stats['waiting'], 'dispensed' => $stats['dispensed'], 'unpaid' => $stats['unpaid'],
    'units_waiting' => $stats['units_waiting'], 'units_done' => $stats['units_done'],
    'median_wait' => $wm ? $wm[(int) floor((count($wm) - 1) / 2)] : null, 'longest_wait' => $wm ? end($wm) : null,
], 'can_dispense' => can_dispense(), 'generated_at' => date('H:i')]);
