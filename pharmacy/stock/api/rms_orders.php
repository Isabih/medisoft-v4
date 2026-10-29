<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
ensure_rms_tables($pdo);

$status = trim((string) param('status', ''));
$allowed = ['draft', 'pending approval', 'submitted', 'delivered', 'cancelled'];

$sql = 'SELECT po.id, po.order_number, po.facility_id, po.program, po.order_date, po.delivery_date,
               po.status, po.total_amount, po.created_by, u.fullname,
               poi.npc_code, poi.item_name, poi.quantity, poi.price
        FROM purchase_orders po
        LEFT JOIN purchase_order_items poi ON poi.order_id = po.id
        LEFT JOIN users u ON u.id = po.created_by';
$args = [];
if ($status !== '' && in_array($status, $allowed, true)) {
    $sql .= ' WHERE po.status = ?';
    $args[] = $status;
}
$sql .= ' ORDER BY po.order_date DESC, po.id DESC, poi.item_name ASC';

$st = $pdo->prepare($sql);
$st->execute($args);

$orders = [];
foreach ($st->fetchAll() as $row) {
    $id = $row['id'];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            'id'            => (int) $row['id'],
            'order_number'  => $row['order_number'],
            'facility_id'   => $row['facility_id'],
            'program'       => $row['program'],
            'order_date'    => $row['order_date'],
            'delivery_date' => $row['delivery_date'],
            'status'        => $row['status'],
            'total_amount'  => (float) $row['total_amount'],
            'fullname'      => $row['fullname'],
            'lines'         => 0,
            'units'         => 0,
            'items'         => [],
        ];
    }
    if ($row['npc_code'] !== null || $row['item_name'] !== null) {
        $qty = (int) $row['quantity'];
        $price = (float) $row['price'];
        $orders[$id]['items'][] = [
            'npc_code'  => $row['npc_code'],
            'item_name' => $row['item_name'],
            'quantity'  => $qty,
            'price'     => $price,
            'total'     => $qty * $price,
        ];
        $orders[$id]['lines']++;
        $orders[$id]['units'] += $qty;
    }
}

$facility = '';
try {
    $r = $pdo->query('SELECT hc, hospital FROM address LIMIT 1')->fetch();
    if ($r) $facility = trim((string) ($r['hc'] ?: $r['hospital'] ?: ''));
} catch (Exception $e) {}

ok(array_values($orders), ['role' => $ME['role'], 'facility' => $facility]);
