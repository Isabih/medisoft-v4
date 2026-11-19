<?php
include(__DIR__ . '/../link.php');

if (!$link) {
  http_response_code(500);
  echo json_encode(['error' => 'Database connection failed']);
  exit;
}

$query = "SELECT id, order_number, facility_id, program, status, order_date, delivery_date 
          FROM purchase_orders 
          WHERE status = 'submitted' 
          ORDER BY order_date DESC 
          LIMIT 50";

$result = mysqli_query($link, $query);

if (!$result) {
  http_response_code(500);
  echo json_encode(['error' => 'Query failed: ' . mysqli_error($link)]);
  exit;
}

$orders = [];
while ($row = mysqli_fetch_assoc($result)) {
  $orders[] = [
    'id' => $row['id'],
    'order_number' => $row['order_number'],
    'facility_id' => $row['facility_id'],
    'program' => $row['program'],
    'status' => $row['status'],
    'order_date' => $row['order_date'],
    'delivery_date' => $row['delivery_date']
  ];
}

http_response_code(200);
echo json_encode($orders);
mysqli_close($link);
