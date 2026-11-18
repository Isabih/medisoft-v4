<?php
session_start();
header('Content-Type: application/json');
include(__DIR__ . '/../link.php');

if (!$link) {
  http_response_code(500);
  echo json_encode(['error' => 'Database connection failed']);
  exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['order_number'])) {
  http_response_code(400);
  echo json_encode(['error' => 'Missing order_number']);
  exit;
}

$orderNumber = trim($input['order_number']);
$query = "SELECT 
            poi.id,
            poi.npc_code,
            poi.quantity as requested_quantity
          FROM purchase_order_items poi
          JOIN purchase_orders po ON poi.order_id = po.id
          WHERE po.order_number = ?
          ORDER BY poi.id ASC";

$stmt = mysqli_prepare($link, $query);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['error' => 'Query preparation failed: ' . mysqli_error($link)]);
  exit;
}

mysqli_stmt_bind_param($stmt, 's', $orderNumber);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$items = [];
while ($row = mysqli_fetch_assoc($result)) {
  $items[] = [
    'npc_code' => $row['npc_code'],
    'requested_quantity' => intval($row['requested_quantity'])
  ];
}

mysqli_stmt_close($stmt);
mysqli_close($link);

http_response_code(200);
echo json_encode($items);
