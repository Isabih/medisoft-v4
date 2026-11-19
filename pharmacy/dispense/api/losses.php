<?php
/**
 * Losses recorded at the counter (what pharmacy/reporting/manage_test_report.php did: "Manage Perte").
 *
 *   GET  losses.php?action=products&q=text   medicines to pick from, with the quantity at the counter
 *   POST losses.php?action=record  {product, qtty, date, reason, comment}
 *
 * Same statements as the old page:
 *   INSERT INTO perte (comment, date, period, prod_id, user_id, qtty)
 *   UPDATE products SET qtty = qtty - n
 * perte has no reason column, so the reason is written in front of the comment ("Expired: ..."), which is
 * how the history and the overview already display it. Both statements run in one transaction, and a loss
 * larger than the quantity at the counter is refused (the old page let the stock go negative).
 * The history is reports.php?tab=losses.
 */
require __DIR__ . '/_bootstrap.php';

const LOSS_REASONS = ['Expired', 'Damaged', 'Broken', 'Stolen or missing', 'Spoiled (storage)', 'Recalled', 'Counting error', 'Other'];

$action = (string) param('action', '');

if ($action === 'products') {
    $q = trim((string) param('q', ''));
    $st = $pdo->prepare('SELECT prod_id, description, qtty, unit_price FROM products WHERE description LIKE ? ORDER BY description LIMIT 20');
    $st->execute(['%' . $q . '%']);
    ok(array_map(function ($x) { return ['prod_id' => (int) $x['prod_id'], 'description' => $x['description'], 'counter_qty' => (int) $x['qtty'], 'unit_price' => (float) $x['unit_price']]; }, $st->fetchAll()),
       ['reasons' => LOSS_REASONS]);
}

if ($action === 'record') {
    require_dispenser();
    $prod    = (int) param('product', 0);
    $qty     = (int) param('qtty', 0);
    $date    = trim((string) param('date', date('Y-m-d')));
    $reason  = trim((string) param('reason', ''));
    $comment = trim((string) param('comment', ''));

    if ($prod <= 0) fail('Choose a medicine');
    if ($qty <= 0) fail('Quantity must be greater than zero');
    if (!is_ymd($date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) fail('Bad date');
    if ($date > date('Y-m-d')) fail('The date of a loss cannot be in the future');
    if (!in_array($reason, LOSS_REASONS, true)) fail('Choose the reason for the loss');
    if ($reason === 'Other' && $comment === '') fail('Write a comment to explain the loss');
    if (mb_strlen($comment) > 250) fail('Comment is too long (250 characters at most)');
    if (!$ME['id']) fail('Your session has no user. Sign in again.', 401, ['code' => 'auth']);

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT description, qtty FROM products WHERE prod_id = ? FOR UPDATE');
        $st->execute([$prod]);
        $p = $st->fetch();
        if (!$p) { $pdo->rollBack(); fail('Unknown medicine'); }
        if ($qty > (int) $p['qtty']) { $pdo->rollBack(); fail('Only ' . (int) $p['qtty'] . ' of ' . $p['description'] . ' at the counter, you cannot record a loss of ' . $qty); }

        $text = $reason . ($comment !== '' ? ': ' . $comment : '');
        $pdo->prepare('INSERT INTO perte (comment, date, period, prod_id, user_id, qtty) VALUES (?,?,?,?,?,?)')
            ->execute([$text, $date, date('M-Y', strtotime($date)), $prod, $ME['id'], $qty]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE products SET qtty = qtty - ? WHERE prod_id = ?')->execute([$qty, $prod]);
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    ok(['id' => $id, 'description' => $p['description'], 'counter_qty' => (int) $p['qtty'] - $qty], ['message' => 'Loss recorded']);
}

fail('Unknown action');
