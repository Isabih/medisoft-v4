<?php
/**
 * GET history.php?from=YYYY-MM-DD&to=YYYY-MM-DD[&client=ID]
 * Dispensed visits (orders.type='med' AND done=2) grouped per patient-day, newest first, max 500. Read-only.
 */
require __DIR__ . '/_bootstrap.php';
$from = (string) param('from', date('Y-m-d', strtotime('-7 days')));
$to   = (string) param('to', date('Y-m-d'));
$client = trim((string) param('client', ''));
if (!is_ymd($from) || !is_ymd($to)) fail('Bad date');
$sql = 'SELECT o.client_id, o.date, COUNT(*) AS line_count, SUM(o.quantity) AS units, ROUND(SUM(o.quantity * o.unityp)) AS value, MAX(o.time) AS last_time, MAX(o.service) AS service, MAX(o.printed) AS printed
        FROM orders o WHERE o.type = \'med\' AND o.done = 2 AND o.deleted = 0 AND o.date BETWEEN ? AND ?';
$args = [$from, $to];
if ($client !== '') { $sql .= ' AND o.client_id = ?'; $args[] = $client; }
$sql .= ' GROUP BY o.client_id, o.date ORDER BY o.date DESC, last_time DESC LIMIT 500';
$st = $pdo->prepare($sql); $st->execute($args);
/* whole-range totals so the page can say "first 500 of N" honestly */
$tsql = 'SELECT COUNT(DISTINCT o.client_id, o.date) AS visits, COALESCE(SUM(o.quantity), 0) AS units FROM orders o WHERE o.type = \'med\' AND o.done = 2 AND o.deleted = 0 AND o.date BETWEEN ? AND ?' . ($client !== '' ? ' AND o.client_id = ?' : '');
$ts = $pdo->prepare($tsql); $ts->execute($args); $tot = $ts->fetch();
$names = service_names($pdo);
$groups = $st->fetchAll();
prefetch_patients($pdo, array_column($groups, 'client_id'));   // one query for the whole page, not one per visit
$rows = [];
foreach ($groups as $g) {
    $p = patient_row($pdo, (string) $g['client_id']);
    $rows[] = ['client_id' => (string) $g['client_id'], 'date' => $g['date'], 'name' => $p ? $p['name'] : 'Patient #' . $g['client_id'],
               'insurance_label' => $p ? $p['insurance_label'] : '', 'sex' => $p ? $p['sex'] : '', 'age' => $p ? $p['age'] : '',
               'lines' => (int) $g['line_count'], 'units' => (int) $g['units'], 'value' => (float) $g['value'],
               'service' => $names[(int) $g['service']] ?? '', 'time' => $g['last_time'], 'printed' => (int) $g['printed']];
}
ok($rows, ['from' => $from, 'to' => $to, 'total_visits' => (int) $tot['visits'], 'total_units' => (int) $tot['units']]);
