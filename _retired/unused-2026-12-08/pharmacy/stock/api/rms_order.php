<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
ensure_rms_tables($pdo);

$action = (string) param('action', '');

if ($action === 'delete') {
    $id = (int) param('id', 0);
    if ($id <= 0) fail('Missing order id');

    $st = $pdo->prepare('SELECT id, order_number, status, created_by FROM purchase_orders WHERE id = ?');
    $st->execute([$id]);
    $o = $st->fetch();
    if (!$o) fail('Order not found', 404);
    if ($o['status'] !== 'draft') fail('Only drafts can be deleted (this order is ' . $o['status'] . ')', 409);

    $mine = (string) $o['created_by'] === (string) $ME['id'];
    $boss = in_array(strtolower((string) $ME['role']), ['titulaire', 'admin'], true);
    if (!$mine && !$boss) fail('You can only delete your own drafts', 403, ['code' => 'forbidden']);

    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM purchase_order_items WHERE order_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM purchase_orders WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fail('Could not delete: ' . $e->getMessage(), 500);
    }
    ok(['deleted' => $id, 'order_number' => $o['order_number']], ['message' => 'Draft deleted']);
}

fail('Unknown action');
