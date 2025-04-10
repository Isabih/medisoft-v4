<?php
header('Content-Type: application/json');

require_once '../config/database.php';

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

$client_id = $_GET['client_id'] ?? '';
$date = $_GET['date'] ?? '';

if (!$client_id || !$date) {
  echo json_encode(["status" => "error", "message" => "Client ID and date are required"]);
  exit;
}

try {
  $stmtInsured = $pdo->prepare("SELECT 
      o.item,
      o.type,
      o.quantity,
      o.unityp,
      o.insured,
      CASE 
        WHEN o.type = 'med' THEN pr.description
        WHEN o.type = 'consommable' THEN co.name_consommable
        WHEN o.type = 'laboratoire' THEN a.act
        WHEN o.type = 'soins' THEN a.act
        WHEN o.type = 'hospitalisation' THEN a.act
        ELSE o.item
      END AS item_name
    FROM orders o
    LEFT JOIN consommables co ON o.item = co.id
    LEFT JOIN products pr ON o.item = pr.prod_id
    LEFT JOIN acts a ON o.item = a.act_id
    WHERE o.insured = 1 
      AND o.type IN ('consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
      AND o.client_id = :client_id
      AND o.date = :date AND o.status = 'finished'
  ");

  $stmtInsured->bindParam(':client_id', $client_id);
  $stmtInsured->bindParam(':date', $date);
  $stmtInsured->execute();
  $ordersInsured = $stmtInsured->fetchAll(PDO::FETCH_ASSOC);

  $total_insured = 0;
  foreach ($ordersInsured as &$order) {
    $order['line_total_insured'] = $order['quantity'] * $order['unityp'];
    $total_insured += $order['line_total_insured'];
  }

  $stmtNotInsured = $pdo->prepare("SELECT 
      o.item,
      o.type,
      o.quantity,
      o.unityp,
      o.insured,
      CASE 
        WHEN o.type = 'med' THEN pr.description
        WHEN o.type = 'consommable' THEN co.name_consommable
        WHEN o.type = 'laboratoire' THEN a.act
        WHEN o.type = 'soins' THEN a.act
        WHEN o.type = 'hospitalisation' THEN a.act
        ELSE o.item
      END AS item_name
    FROM orders o
    LEFT JOIN consommables co ON o.item = co.id
    LEFT JOIN products pr ON o.item = pr.prod_id
    LEFT JOIN acts a ON o.item = a.act_id
    WHERE o.insured = 0 
      AND o.type IN ('consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
      AND o.client_id = :client_id
      AND o.date = :date AND o.status = 'finished'
  ");

  $stmtNotInsured->bindParam(':client_id', $client_id);
  $stmtNotInsured->bindParam(':date', $date);
  $stmtNotInsured->execute();
  $ordersNotInsured = $stmtNotInsured->fetchAll(PDO::FETCH_ASSOC);

  $total_not_insured = 0;
  foreach ($ordersNotInsured as &$order) {
    $order['line_total_not_insured'] = $order['quantity'] * $order['unityp'];
    $total_not_insured += $order['line_total_not_insured'];
  }

  // Calculate TM and TM-Ambulance if applicable a patient get only one item
  $ambulance = $pdo->prepare("SELECT       
    o.item,
    o.type,
    o.quantity,
    o.unityp,
    o.insured, 
    a.act AS item_name
   FROM orders o 
   JOIN acts a ON o.item = a.act_id 
   WHERE o.insured = 1 AND o.type = 'ambulance'
   AND o.client_id = :client_id AND o.date = :date AND o.status = 'finished'");
  $ambulance->bindParam(':client_id', $client_id);
  $ambulance->bindParam(':date', $date);
  $ambulance->execute();
  $ambulance = $ambulance->fetchAll(PDO::FETCH_ASSOC);

  $tm_ambulance_amount = 0;
  foreach ($ambulance as &$order) {
    $order['line_total_ambulance'] = $order['quantity'] * $order['unityp'];
    $tm_ambulance_amount += $order['line_total_ambulance'];
  }
  // if ($ambulance) {
  //   // $amb=$ambulance['item_name'];
  //   $tm_ambulance_amount = $ambulance['quantity'] * $ambulance['unityp'];
  // } else {
  //   $tm_ambulance_amount = 0;
  // }

  echo json_encode([
    "status" => "success",
    "orders_insured" => $ordersInsured,
    "orders_not_insured" => $ordersNotInsured,
    "total_insured" => $total_insured,
    "total_not_insured" => $total_not_insured,
    "orders_ambulance" => $ambulance,
    "total_ambulance" => $tm_ambulance_amount
  ]);
} catch (Exception $e) {
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}
