<?php

require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_rms_tables.php';
ensure_rms_tables($pdo);

$fosaRow = $pdo->query('SELECT fosaid FROM address LIMIT 1')->fetch();
$fosaId = $fosaRow ? $fosaRow['fosaid'] : '';

$seq = 1;
$last = $pdo->query('SELECT order_number FROM purchase_orders ORDER BY id DESC LIMIT 1')->fetch();
if ($last && !empty($last['order_number'])) {
    $parts = explode('-', $last['order_number']);
    if (count($parts) >= 4) {
        $lastYear = (int) substr($parts[2], 0, 4);
        $seq = ($lastYear === (int) date('Y')) ? ((int) $parts[3] + 1) : 1;
    }
}
$orderNumber = 'ORD-' . $fosaId . '-' . date('Ymd') . '-' . $seq;

ok([
    'facility_id'  => $fosaId,
    'order_number' => $orderNumber,
    'programs'     => ['CA', 'CB', 'CP', 'OTHER'],
    'role'         => $ME['role'],
    'user_name'    => $ME['name'],
]);
