<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once  __DIR__ . '/../../../link2.php'; // adjust to your DB connection file

try {
  // Get POST data
  $data = json_decode(file_get_contents("php://input"), true);

  if (!isset($data['client_id']) || !isset($data['date'])) {
    echo json_encode(["status" => "error", "message" => "Missing client_id or date"]);
    exit;
  }

  $client_id = $data['client_id'];
  $date = $data['date'];

  // Prepare query
  $stmt = $pdo->prepare("SELECT * 
    FROM orders o
    LEFT JOIN patients p ON o.client_id = p.patient_id
    WHERE client_id = ? AND date = ? AND deleted = 0
    AND status IN (1 , 0) AND insured = 0
  ");
  $stmt->execute([$client_id, $date]);
  $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

  if ($orders) {
    echo json_encode(["status" => "success", "count" => count($orders), "data" => $orders]);
  } else {
    echo json_encode(["status" => "empty", "message" => "No orders found for this client on this date."]);
  }
} catch (Exception $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
