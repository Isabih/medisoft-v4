<?php
/**
 * GET visit.php?client=ID&date=YYYY-MM-DD
 * Everything the dispensing screen needs for one patient-visit: identity, diagnosis and who treated,
 * payment state, the medicine and consumable lines (prescribed qty, posology, counter stock), and the
 * MUSA-fiche state. Read-only.
 */
require __DIR__ . '/_bootstrap.php';

$client = trim((string) param('client', ''));
$date   = (string) param('date', date('Y-m-d'));
if ($client === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $client)) fail('Missing patient');
if (!is_ymd($date)) fail('Bad date');

$p = patient_row($pdo, $client);
if (!$p) fail('Patient not found', 404);

/* diagnosis on that visit date (host used today; the visit date is what the pharmacist needs) */
$diags = [];
try {
    $gc = table_columns($pdo, 'diags'); $dc = table_columns($pdo, 'diag_client');
    if ($gc && $dc) {
        $label = in_array('french', $gc, true) ? 'g.french' : (in_array('english', $gc, true) ? 'g.english' : (in_array('name', $gc, true) ? 'g.name' : 'NULL'));
        $alt   = in_array('english', $gc, true) ? 'g.english' : 'NULL';
        $code  = in_array('code', $gc, true) ? 'g.code' : (in_array('icd', $gc, true) ? 'g.icd' : 'NULL');
        $who   = in_array('user', $dc, true) ? 'd.user' : (in_array('user_id', $dc, true) ? 'd.user_id' : 'NULL');
        $del   = in_array('deleted', $dc, true) ? ' AND d.deleted = 0' : '';
        $svc   = in_array('service', $dc, true) ? 'd.service' : 'NULL';
        $when  = in_array('time', $dc, true) ? 'd.time' : 'NULL';
        $dg = $pdo->prepare("SELECT $label AS label, $alt AS alt, $code AS code, u.fullname, $when AS time, $svc AS service
                             FROM diag_client d LEFT JOIN diags g ON g.id = d.diag_id LEFT JOIN users u ON u.id = $who
                             WHERE d.client_id = ? AND d.date = ?$del ORDER BY d.id DESC");
        $dg->execute([$client, $date]);
        $diags = $dg->fetchAll();
    }
} catch (Exception $e) { $diags = []; }   // the diagnosis is context only; never block dispensing on it

/* medicine lines (host manage_pointage.php medicaments(): done=0, quantity>0, deleted=0), plus the already-dispensed ones for the read-only view */
$ml = $pdo->prepare('SELECT o.order_id, o.item, o.quantity, o.unityp, o.done, o.status, o.insured, o.time, o.service, o.printed, o.voucher_no,
                            p.description, p.qtty AS stock, p.unit_price,
                            (SELECT posologie FROM posologies ps WHERE ps.order_id = o.order_id AND ps.deleted = 0 ORDER BY ps.id DESC LIMIT 1) AS posologie_by_order,
                            (SELECT posologie FROM posologies ps WHERE ps.client_id = o.client_id AND ps.date = o.date AND ps.item = p.description AND ps.deleted = 0 ORDER BY ps.id DESC LIMIT 1) AS posologie_by_item,
                            (SELECT duration FROM posologies ps WHERE ps.order_id = o.order_id AND ps.deleted = 0 ORDER BY ps.id DESC LIMIT 1) AS duration
                     FROM orders o JOIN products p ON p.prod_id = o.item
                     WHERE o.client_id = ? AND o.date = ? AND o.type = \'med\' AND o.deleted = 0
                     ORDER BY o.order_id');
$ml->execute([$client, $date]);
$meds = array_map(function ($r) {
    return ['order_id' => (int) $r['order_id'], 'kind' => 'med', 'item' => (string) $r['item'], 'description' => $r['description'],
            'quantity' => (int) $r['quantity'], 'unit_price' => (float) $r['unityp'], 'stock' => (int) $r['stock'],
            'posologie' => $r['posologie_by_order'] ?: ($r['posologie_by_item'] ?: ''), 'duration' => $r['duration'],
            'done' => (int) $r['done'], 'status' => (string) $r['status'], 'insured' => (int) $r['insured'],
            'excluded' => (string) $r['item'] === EXCLUDED_ITEM, 'time' => $r['time']];
}, $ml->fetchAll());

/* consumable lines (host consommables(): item NOT IN (288)) */
$cl = $pdo->prepare('SELECT o.order_id, o.item, o.quantity, o.unityp, o.done, o.status, o.insured, o.time, c.name_consommable, c.qtty AS stock
                     FROM orders o JOIN consommables c ON c.id = o.item
                     WHERE o.client_id = ? AND o.date = ? AND o.type = \'consommable\' AND o.deleted = 0 AND o.item <> ?
                     ORDER BY o.order_id');
$cl->execute([$client, $date, EXCLUDED_ITEM]);
$cons = array_map(function ($r) {
    return ['order_id' => (int) $r['order_id'], 'kind' => 'cons', 'item' => (string) $r['item'], 'description' => $r['name_consommable'],
            'quantity' => (int) $r['quantity'], 'unit_price' => (float) $r['unityp'], 'stock' => (int) $r['stock'], 'posologie' => '', 'duration' => null,
            'done' => (int) $r['done'], 'status' => (string) $r['status'], 'insured' => (int) $r['insured'], 'excluded' => false, 'time' => $r['time']];
}, $cl->fetchAll());

/* 16 Dec 2026: every other line of the visit (consultation, lab exams, acts / care, hospitalisation, ambulance, TM),
   read-only, so the pharmacist sees the whole visit and which lines the insurance covers (orders.insured 1 / 0). */
$TYPE_LABELS = ['consultation' => 'Consultation', 'laboratoire' => 'Lab exam', 'soins' => 'Act / care', 'hospitalisation' => 'Hospitalisation',
                'ambulance' => 'Ambulance', 'TM' => 'Ticket modérateur'];
$ol = $pdo->prepare("SELECT o.order_id, o.type, o.item, o.quantity, o.unityp, o.insured, o.status, o.time, a.act
                     FROM orders o LEFT JOIN acts a ON a.act_id = o.item AND o.type NOT IN ('med', 'consommable', 'TM')
                     WHERE o.client_id = ? AND o.date = ? AND o.deleted = 0 AND o.type NOT IN ('med', 'consommable')
                     ORDER BY FIELD(o.type, 'consultation', 'laboratoire', 'soins', 'hospitalisation', 'ambulance', 'TM'), o.order_id");
$ol->execute([$client, $date]);
$others = array_map(function ($r) use ($TYPE_LABELS) {
    $type = (string) $r['type'];
    $label = $type === 'TM' ? 'Ticket modérateur (' . $r['item'] . ')' : ((string) ($r['act'] ?? '') !== '' ? $r['act'] : 'Item ' . $r['item']);
    return ['order_id' => (int) $r['order_id'], 'type' => $type, 'type_label' => $TYPE_LABELS[$type] ?? ucfirst($type), 'description' => $label,
            'quantity' => (float) $r['quantity'], 'unit_price' => (float) $r['unityp'], 'insured' => (int) $r['insured'],
            'paid' => (string) $r['status'] === '1', 'time' => $r['time']];
}, $ol->fetchAll());

$pendingMed  = array_values(array_filter($meds, function ($l) { return $l['done'] !== 2 && $l['quantity'] > 0; }));
$pendingCons = array_values(array_filter($cons, function ($l) { return $l['done'] !== 2 && $l['quantity'] > 0; }));
$doneAny     = count(array_filter(array_merge($meds, $cons), function ($l) { return $l['done'] === 2; })) > 0;

/* MUSA fiche (host pointage.php): voucher + printed + service; needs a diagnosis on the day and a MUSA patient */
$fv = $pdo->prepare('SELECT MAX(voucher_no) AS vn, MAX(printed) AS printed, MAX(service) AS service FROM orders WHERE client_id = ? AND date = ? AND deleted = 0');
$fv->execute([$client, $date]);
$f = $fv->fetch();
$names = service_names($pdo);
$db = current_db($pdo);
$unpaid = unpaid_lines($pdo, $client, $date);

ok([
    'patient'   => $p,
    'date'      => $date,
    'diagnosis' => array_map(function ($d) { return ['label' => $d['label'] ?: ($d['alt'] ?: ''), 'code' => $d['code'], 'by' => $d['fullname'], 'time' => $d['time']]; }, $diags),
    'payment'   => ['unpaid_lines' => $unpaid, 'paid' => $unpaid === 0],
    'meds'      => $meds,
    'cons'      => $cons,
    'others'    => $others,
    'state'     => (count($pendingMed) + count($pendingCons)) > 0 ? 'waiting' : ($doneAny ? 'dispensed' : 'nothing'),
    'service'   => ['id' => (int) $f['service'], 'name' => $names[(int) $f['service']] ?? ''],
    'fiche'     => ['available' => $p['is_musa'] && count($diags) > 0, 'printed' => (int) $f['printed'] === 1, 'voucher' => (int) $f['vn'], 'service' => (int) $f['service'],
                    'url' => '../../app/views/forms/form_copy_nurse.php?client_id=' . rawurlencode($client) . '&date=' . $date . '&vn=' . (int) $f['vn'] . '&service=' . (int) $f['service']],
    /* host rule from pointage.php: on the remerakgl database a MUSA visit is confirmed through the fiche print, not the Confirm button */
    'confirm_via_fiche' => ($db === 'remerakgl' && $p['is_musa']),
    'can_dispense' => can_dispense(),
]);
