<?php
header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php';

function calculateLineTotal($quantity, $price)
{
  return $quantity * $price;
}

function fetchOrders($pdo, $client_id, $date, $insured, $status)
{
  $query = "SELECT o.order_id, o.item, o.type, o.quantity, o.unityp, o.insured,
    CASE 
      WHEN o.type = 'med' THEN pr.description
      WHEN o.type = 'consommable' THEN co.name_consommable
      WHEN o.type = 'laboratoire' THEN a.act
      WHEN o.type = 'soins' THEN a.act
      WHEN o.type = 'consultation' THEN a.act
      WHEN o.type = 'ambulance' THEN a.act
      WHEN o.type = 'hospitalisation' THEN a.act
      ELSE o.item
    END AS item_name
    FROM orders o
    LEFT JOIN consommables co ON o.item = co.id
    LEFT JOIN products pr ON o.item = pr.prod_id
    LEFT JOIN acts a ON o.item = a.act_id
    WHERE o.insured = :insured
      AND o.type IN ('TM','ambulance','consultation','consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
      AND o.client_id = :client_id
      AND o.date = :date
      AND o.status = :status
      AND o.deleted = 0 LIMIT 50";

  $stmt = $pdo->prepare($query);
  $stmt->execute([
    ':insured' => $insured,
    ':client_id' => $client_id,
    ':date' => $date,
    ':status' => $status
  ]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function fetchAmbulance($pdo, $client_id, $date)
{
  $stmt = $pdo->prepare(
    "SELECT 
      o.order_id,
      o.item,
      o.type,
      o.quantity,
      o.unityp,
      o.insured,
      a.act AS item_name
    FROM orders o
    JOIN acts a ON o.item = a.act_id
    WHERE o.insured = 1
    AND o.type = 'ambulance'
    AND o.client_id = :client_id
    AND o.date = :date
    AND o.status = 'finished'
    AND o.deleted = 0 LIMIT 1"
  );

  $stmt->execute([':client_id' => $client_id, ':date' => $date]);
  return $stmt->fetch(PDO::FETCH_ASSOC);
}

function fetchTM($pdo, $client_id, $date, $insurance)
{
  $stmt = $pdo->prepare("SELECT o.order_id, o.item, o.item AS item_name, o.type, o.quantity, o.unityp
    FROM orders o
    WHERE o.type = 'TM'
    AND o.item = :item
    AND o.client_id = :client_id
    AND o.date = :date
    AND o.deleted = 0
    AND o.status = 'finished' LIMIT 5
  ");

  $item = 'TM-' . $insurance;

  $stmt->execute([
    ':item' => $item,
    ':client_id' => $client_id,
    ':date' => $date
  ]);

  return $stmt->fetch(PDO::FETCH_ASSOC);
}


// Database connection
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

// Inputs
$client_id = $_GET['client_id'] ?? '';
$date = $_GET['date'] ?? '';
$insu = $_GET['insu'] ?? '';
// $percentage = $_GET['percentage'] ?? 0;
// $categorie = $_GET['categorie'] ?? 0;
$categorie = isset($_GET['cat']) ? floatval($_GET['cat']) : 0;

if (!$client_id || !$date || !$insu) {
  echo json_encode(["status" => "error", "message" => "Client ID, date and Insurance are required"]);
  exit;
}

try {
  $stmtAddress = $pdo->prepare("SELECT percentage FROM address WHERE address_id = 1");
  $stmtAddress->execute();
  //assign percentage
  $address = $stmtAddress->fetch(PDO::FETCH_ASSOC);
  if (!$address) {
    throw new Exception("Address not found");
  }
  $percentage = $address['percentage'];
  // Fetch insured orders
  $ordersNotInsured = fetchOrders($pdo, $client_id, $date, 0, 'finished');
  $ambulance = fetchAmbulance($pdo, $client_id, $date);
  $tmOrder = fetchTM($pdo, $client_id, $date, $insu);

  $gr_total = 0;
  $total_insured = 0;
  $total_insurance = 0;
  $total_not_insured = 0;
  $total_insured_line = 0;
  $total_not_insured_line = 0;

  if ($insu === 'MUSA'  && $percentage == 0) {
    foreach ($ordersNotInsured as &$order) {
      $order['line_total_not_insured'] = calculateLineTotal($order['quantity'], $order['unityp']);
      $total_not_insured += $order['line_total_not_insured'];
    }
    if ($ambulance) {
      $ordersInsured = $ambulance;
    }
  } else {
    $ordersInsured = fetchOrders($pdo, $client_id, $date, 1, 'finished');
    foreach ($ordersInsured as &$order) {
      $order['line_total_insured'] = calculateLineTotal($order['quantity'], $order['unityp']);
      $total_insured_line += $order['line_total_insured'];
    }
    foreach ($ordersNotInsured as &$order) {
      $order['line_total_not_insured'] = calculateLineTotal($order['quantity'], $order['unityp']);
      $total_not_insured_line += $order['line_total_not_insured'];
    }
    $total_not_insured = $total_not_insured_line;
    $total_insured = $total_insured_line; //* ($categorie / 100);
    $total_insured_not_printed = $total_insured_line_not_printed * ($categorie / 100);
    $total_insurance = $total_insured_line; //* ((100 - $categorie) / 100);
  }

  $tm_ambulance_amount = 0;
  $tm_amount = 0;
  $tm_amount_not_printed = 0;
  $ambulanceData = null;
  $tmData = null;

  if ($ambulance) {
    $ambulance['line_total_ambulance'] = calculateLineTotal($ambulance['quantity'], $ambulance['unityp']);
    $ambulanceData = $ambulance;

    if ($insu === 'MUSA') {
      $tm_ambulance_amount = ($categorie == 1) ? $ambulance['line_total_ambulance'] * 1 : $ambulance['line_total_ambulance'] * 0.10;
    } else {
      $tm_ambulance_amount = $ambulance['line_total_ambulance'] * ($categorie / 100);
    }
  }

  if ($insu === 'MUSA') {
    if ($tmOrder) {
      $tmOrder['line_total_tm'] = calculateLineTotal($tmOrder['quantity'], $tmOrder['unityp']);
      $tm_amount = $tmOrder['line_total_tm'];
      $tmData = $tmOrder;
    }
  } else {
    // $tm_amount = $total_insured;
    $tm_amount = round($total_insured * ($categorie / 100), 2);
    $tm_amount_not_printed = $total_insured_not_printed;
  }


  if ($insu == 'MUSA' && $categorie == 1) {
    $gr_total = $total_insurance + $total_not_insured;
  } elseif ($insu == 'MUSA' && $categorie > 1) {
    $gr_total = $total_insurance + $total_not_insured + $tm_ambulance_amount;
  } elseif ($insu == 'PRIVE' || $insu == 'GBV') {
    $gr_total = $total_insurance + $total_not_insured + $tm_ambulance_amount;
  } else {
    $gr_total = $total_insurance + $total_not_insured + $tm_ambulance_amount;
  }
  $gr_total = round($gr_total, 2);



  echo json_encode([
    "status" => "success",
    "orders_insured" => $ordersInsured,
    "orders_not_insured" => $ordersNotInsured,
    "orders_ambulance" => $ambulance,
    "total_insured" => round($total_insurance, 2),
    "total_not_insured" => round($total_not_insured, 2),
    "orders_tm" => $tmData,
    "tm_ambulance" => round($tm_ambulance_amount, 2),
    "total_tm" => round($tm_amount, 2),
    "total_global" => round($gr_total, 2),
    "insu" => $insu,
    "categorie" => $categorie,
    "percentage" => $percentage,
  ]);
} catch (Exception $e) {
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}