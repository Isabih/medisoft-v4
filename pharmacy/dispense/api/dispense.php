<?php
/**
 * POST dispense.php?action=confirm   body {client, date, lines:[{order_id, quantity}]}
 *
 * Confirms a visit's dispensing: the host's own two steps, in one transaction, with the flag set
 * server-side (the legacy screen took `done` from a hidden form field):
 *
 *   1. For each line whose given quantity is LOWER than prescribed (host prescribe.php / manage_pointage.php):
 *        UPDATE orders SET quantity = new WHERE order_id = ?
 *        products.qtty  (or consommables.qtty) += prescribed − new       ← the surplus goes back to the counter
 *      A quantity above the prescribed one is refused (the host refused it too: `if ($prev_order >= $new)`).
 *   2. UPDATE orders SET done = 2 WHERE client_id = ? AND date = ? AND type IN ('med','consommable')   (host pointage.php)
 *
 * Refused when the visit is unpaid (host: "Not PAID, return to reception first"), unless the caller's
 * role is admin/titulaire and `override` is set (logged in the response, not silent).
 */
require __DIR__ . '/_bootstrap.php';
require_dispenser();

$action = (string) param('action', '');
if ($action !== 'confirm') fail('Unknown action');

$client = trim((string) param('client', ''));
$date   = (string) param('date', '');
$lines  = param('lines', []);
$override = (bool) param('override', false);
if ($client === '' || !preg_match('/^[A-Za-z0-9_-]{1,20}$/', $client)) fail('Missing patient');
if (!is_ymd($date)) fail('Bad date');
if (!is_array($lines)) $lines = [];

$unpaid = unpaid_lines($pdo, $client, $date);
$overrode = false;
if ($unpaid > 0) {
    if ($override && ms_can('pharmacy_override')) { $overrode = true; }   // 9 Dec 2026: privilege "Override dispensing"
    else fail('Not paid. ' . $unpaid . ' line' . ($unpaid === 1 ? '' : 's') . ' still to be paid at reception', 409, ['code' => 'unpaid', 'unpaid_lines' => $unpaid]);
}

try {
    $pdo->beginTransaction();

    $get = $pdo->prepare('SELECT order_id, item, type, quantity, done, insured FROM orders WHERE order_id = ? AND client_id = ? AND date = ? AND deleted = 0 FOR UPDATE');
    $updQ = $pdo->prepare('UPDATE orders SET quantity = ? WHERE order_id = ?');
    $updP = $pdo->prepare('UPDATE products SET qtty = qtty + ? WHERE prod_id = ?');
    $updC = $pdo->prepare('UPDATE consommables SET qtty = qtty + ? WHERE id = ?');
    $adjusted = []; $returned = 0;

    foreach ($lines as $ln) {
        $oid = isset($ln['order_id']) ? (int) $ln['order_id'] : 0;
        $new = isset($ln['quantity']) ? (int) $ln['quantity'] : -1;
        if ($oid <= 0 || $new < 0) continue;
        $get->execute([$oid, $client, $date]);
        $o = $get->fetch();
        if (!$o) { $pdo->rollBack(); fail('Line ' . $oid . ' does not belong to this visit', 400); }
        if ((int) $o['done'] === 2) continue;                       // already dispensed, leave it
        $prev = (int) $o['quantity'];
        if ($new > $prev) { $pdo->rollBack(); fail('Quantity for line ' . $oid . ' is above the prescribed ' . $prev, 400); }
        if ($new === $prev) continue;
        /* 16 Dec 2026: a not-insured line is handed over as prescribed; its quantity is not changed here */
        if ((int) $o['insured'] !== 1) { $pdo->rollBack(); fail('Line ' . $oid . ' is not insured: it is handed over as prescribed and cannot be changed here', 400, ['code' => 'not_insured']); }
        $updQ->execute([$new, $oid]);
        $diff = $prev - $new;
        if ($o['type'] === 'consommable') $updC->execute([$diff, (int) $o['item']]); else $updP->execute([$diff, (int) $o['item']]);
        $adjusted[] = ['order_id' => $oid, 'from' => $prev, 'to' => $new];
        $returned += $diff;
    }

    $done = $pdo->prepare('UPDATE orders SET done = 2 WHERE client_id = ? AND date = ? AND type IN (\'med\', \'consommable\') AND deleted = 0');
    $done->execute([$client, $date]);
    $flagged = $done->rowCount();
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fail('Could not confirm: ' . $e->getMessage(), 500);
}

ok(['flagged' => $flagged, 'adjusted' => $adjusted, 'returned_units' => $returned, 'unpaid_override' => $overrode, 'by' => $ME['name']],
   ['message' => 'Medicines handed over']);
