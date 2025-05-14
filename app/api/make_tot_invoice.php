<?php
header('Content-Type: application/json');
require_once '../config/Database.php';

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

$client_id = $_GET['client_id'] ?? '';
$date = $_GET['date'] ?? '';
$insu = $_GET['insu'] ?? '';
$categorie = $_GET['categorie'] ?? '';

if (!$client_id || !$date || !$insu) {
  echo json_encode(["status" => "error", "message" => "Client ID and date and Insurance are required"]);
  exit;
}

// Initialize to avoid undefined errors
$ordersInsured = [];
$total_insured = 0;
$insuType = 'TM-' . $insu;

try {
  $stmtInsured = $pdo->prepare("SELECT 
    o.order_id,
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
      WHEN o.type = 'consultation' THEN a.act
      WHEN o.type = 'hospitalisation' THEN a.act
      ELSE o.item
    END AS item_name
    FROM orders o
    LEFT JOIN consommables co ON o.item = co.id
    LEFT JOIN products pr ON o.item = pr.prod_id
    LEFT JOIN acts a ON o.item = a.act_id
    WHERE o.insured = 1 
    AND o.type IN ('consultation','consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
    AND o.client_id = :client_id
    AND o.date = :date AND o.deleted=0 LIMIT 50
  ");
  $stmtInsured->bindParam(':client_id', $client_id);
  $stmtInsured->bindParam(':date', $date);
  $stmtInsured->execute();

  $stmtNotInsured = $pdo->prepare("SELECT 
    o.order_id,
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
    AND o.date = :date AND o.deleted=0 LIMIT 50
  ");
  $stmtNotInsured->bindParam(':client_id', $client_id);
  $stmtNotInsured->bindParam(':date', $date);
  $stmtNotInsured->execute();

  $ambulanceStmt = $pdo->prepare("SELECT       
    o.order_id,
    o.item,
    o.type,
    o.quantity,
    o.unityp,
    o.insured, 
    a.act AS item_name
   FROM orders o 
   JOIN acts a ON o.item = a.act_id 
   WHERE o.insured = 1 AND o.type = 'ambulance'
   AND o.client_id = :client_id AND o.date = :date AND o.deleted=0 LIMIT 50
  ");
  $ambulanceStmt->bindParam(':client_id', $client_id);
  $ambulanceStmt->bindParam(':date', $date);
  $ambulanceStmt->execute();

  $TMStmt = $pdo->prepare("SELECT       
    o.order_id,
    o.item,
    o.type,
    o.quantity,
    o.unityp
   FROM orders o 
   WHERE o.type = 'TM'
   AND o.item = :item AND o.client_id = :client_id AND o.date = :date AND o.deleted=0 LIMIT 5
  ");
  $TMStmt->bindParam(':client_id', $client_id);
  $TMStmt->bindParam(':date', $date);
  $TMStmt->bindParam(':item', $insuType);
  $TMStmt->execute();

  // Check if TM-MUSA exists
  $stmtTM = $TMStmt->fetch(PDO::FETCH_ASSOC);

  $tm = $TMStmt->fetchAll(PDO::FETCH_ASSOC);
  $ambulance = $ambulanceStmt->fetchAll(PDO::FETCH_ASSOC);
  $ordersNotInsured = $stmtNotInsured->fetchAll(PDO::FETCH_ASSOC);

  $total_not_insured = 0;
  $total_insured_line = 0;
  $total_not_insured_line = 0;

  $ordersInsured = $stmtInsured->fetchAll(PDO::FETCH_ASSOC);
  foreach ($ordersInsured as &$order) {
    $order['line_total_insured'] = $order['quantity'] * $order['unityp'];
    $total_insured += $order['line_total_insured'];
  }
  $total_insured_line = $total_insured;

  foreach ($ordersNotInsured as &$order) {
    $order['line_total_not_insured'] = $order['quantity'] * $order['unityp'];
    $total_not_insured += $order['line_total_not_insured'];
  }
  $total_not_insured_line = $total_not_insured;

  $tm_ambulance_amount = 0;
  foreach ($ambulance as &$order) {
    $order['line_total_ambulance'] = $order['quantity'] * $order['unityp'];
    $tm_ambulance_amount += $order['line_total_ambulance'];
  }

  if ($insu == 'PRIVE') {
    $tm = 0;
  } elseif ($insu == 'MUSA') {
    $tm = $stmtTM['unityp'];
  } else {
    $tm = $total_insured * 0.10;
  }

  echo json_encode([
    "status" => "success",
    "total_insured" => round($total_insured_line, 2),
    "total_not_insured" => round($total_not_insured_line, 2),
    "tm" => $tm,
    "total_ambulance" => round($tm_ambulance_amount, 2),
    "insu" => $insu
  ]);
} catch (Exception $e) {
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}
