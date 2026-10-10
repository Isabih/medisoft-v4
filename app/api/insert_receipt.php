<?php
file_put_contents('receipt_debug.log', json_encode([
  'time' => date('Y-m-d H:i:s'),
  'input' => file_get_contents('php://input'),
  'server' => $_SERVER
], JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);

require_once  __DIR__ . '/../../link2.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['client_id'], $data['receipt_date'])) {
  echo json_encode(["status" => "error", "message" => "Missing client_id or receipt_date"]);
  exit;
}

$client_id = $data['client_id'];
$receipt_date = $data['receipt_date'];
$all = isset($data['all']) && $data['all'] == 1;

$database = new Database();
$pdo = $database->connect();

try {
  // 1. Get new receipts ID
  $stmt = $pdo->query("SELECT MAX(receipt_id) AS last_id FROM receipts");
  $last = $stmt->fetch(PDO::FETCH_ASSOC);
  $new_receipt_id = $last['last_id'] ? $last['last_id'] + 1 : 1;

  if ($all) {

    // 🔥 FIRST: check if already paid
    $alreadyPaid = $pdo->prepare("
        SELECT COUNT(*) 
        FROM orders 
        WHERE client_id = :client_id 
        AND date = :date 
        AND status = 1
    ");
    $alreadyPaid->execute([
      ':client_id' => $client_id,
      ':date' => $receipt_date
    ]);

    if ($alreadyPaid->fetchColumn() > 0) {
      echo json_encode([
        "status" => "error",
        "message" => "Receipt already generated for this client/date"
      ]);
      exit;
    }

    // 🔥 THEN fetch unpaid orders
    $orders = $pdo->prepare("
        SELECT order_id 
        FROM orders 
        WHERE client_id = :client_id 
        AND date = :date 
        AND status = 'finished'
    ");
    $orders->execute([
      ':client_id' => $client_id,
      ':date' => $receipt_date
    ]);

    $orderList = $orders->fetchAll(PDO::FETCH_COLUMN);

    if (empty($orderList)) {
      echo json_encode([
        "status" => "error",
        "message" => "No unpaid orders found for this client/date"
      ]);
      exit;
    }

    $pdo->beginTransaction();

    $insert = $pdo->prepare("
        INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date) 
        VALUES (:receipt_id, :client_id, :order_id, :receipt_date)
    ");

    foreach ($orderList as $order_id) {
      $insert->execute([
        ':receipt_id' => $new_receipt_id,
        ':client_id' => $client_id,
        ':order_id' => $order_id,
        ':receipt_date' => $receipt_date
      ]);
    }

    $update = $pdo->prepare("
        UPDATE orders SET status = 1 WHERE client_id = :client_id AND date = :date AND status = 'finished'
    ");
    $update->execute([
      ':client_id' => $client_id,
      ':date' => $receipt_date
    ]);
    $affected = $update->rowCount();

    file_put_contents(
      __DIR__ . '/receipt_debug.log',
      json_encode([
        'time' => date('Y-m-d H:i:s'),
        'input' => file_get_contents('php://input'),
        'server' => $_SERVER
      ], JSON_PRETTY_PRINT) . "\n\n",
      FILE_APPEND
    );

    $pdo->commit();

    echo json_encode([
      "status" => "success",
      "message" => "Receipt generated successfully",
      "receipt_id" => $new_receipt_id,
      "total_items" => count($orderList)
    ]);
  } else {
    // Fallback: insert one order manually
    if (!isset($data['order_id'])) {
      echo json_encode(["status" => "error", "message" => "Missing order_id for single insert"]);
      exit;
    }

    $order_id = $data['order_id'];
    $stmt = $pdo->prepare("INSERT INTO receipts (receipt_id, client_id, order_id, receipt_date) VALUES (:receipt_id, :client_id, :order_id, :receipt_date)");
    $stmt->execute([
      ':receipt_id' => $new_receipt_id,
      ':client_id' => $client_id,
      ':order_id' => $order_id,
      ':receipt_date' => $receipt_date
    ]);

    // Also update order status
    $update = $pdo->prepare("UPDATE orders SET status = 1 WHERE order_id = :order_id AND client_id = :client_id AND date = :date");
    $update->execute([
      ':order_id' => $order_id,
      ':client_id' => $client_id,
      ':date' => $receipt_date
    ]);

    echo json_encode([
      "status" => "success",
      "message" => "Single order inserted into receipts and status updated",
      "receipt_id" => $new_receipt_id
    ]);
  }
} catch (PDOException $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}