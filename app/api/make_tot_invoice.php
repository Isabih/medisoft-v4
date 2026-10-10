<?php
header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php';

$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

$client_id = $_GET['client_id'] ?? '';
$date = $_GET['date'] ?? '';
$insu = $_GET['insu'] ?? '';
$categorie = isset($_GET['cat']) ? floatval($_GET['cat']) : 0;

if (!$client_id || !$date || !$insu) {
  echo json_encode(["status" => "error", "message" => "Client ID, date, and Insurance are required"]);
  exit;
}

try {
  //fecth percentage from address table
  // (SELECT * so a facility DB without address.musa_patient_percentage still works)
  $stmtAddress = $pdo->prepare("SELECT * FROM address WHERE address_id = 1");
  $stmtAddress->execute();
  //assign percentage
  $address = $stmtAddress->fetch(PDO::FETCH_ASSOC);
  if (!$address) {
    throw new Exception("Address not found");
  }
  $percentage = $address['percentage'];

  /* Settings > Insurance Billing: Percentage vs Ticket Moderateur, the patient's share,
     and who it applies to - shared with make_receipt.php (the PAYER side). */
  require_once __DIR__ . '/../logics/musa_insurance_billing.php';
  $musa_billing = musa_insurance_billing($pdo, $address, $client_id, $insu);
  $musa_patient_share = $musa_billing['patient_share'];
  $musa_percentage_mode = $musa_billing['percentage_mode'];
  // --- Insured Orders ---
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
          WHEN o.type IN ('laboratoire', 'soins', 'consultation', 'hospitalisation') THEN a.act
          ELSE o.item
        END AS item_name
        FROM orders o
        LEFT JOIN consommables co ON o.item = co.id
        LEFT JOIN products pr ON o.item = pr.prod_id
        LEFT JOIN acts a ON o.item = a.act_id
        WHERE o.insured = 1 
          AND o.type IN ('consultation','consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
          AND o.client_id = :client_id
          AND o.date = :date 
          AND o.deleted = 0
        LIMIT 50
    ");
  $stmtInsured->execute(['client_id' => $client_id, 'date' => $date]);

  // --- Not Insured Orders ---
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
          WHEN o.type IN ('laboratoire', 'soins', 'hospitalisation') THEN a.act
          ELSE o.item
        END AS item_name
        FROM orders o
        LEFT JOIN consommables co ON o.item = co.id
        LEFT JOIN products pr ON o.item = pr.prod_id
        LEFT JOIN acts a ON o.item = a.act_id
        WHERE o.insured = 0 
          AND o.type IN ('consommable', 'med', 'laboratoire', 'soins', 'hospitalisation')
          AND o.client_id = :client_id
          AND o.date = :date 
          AND o.deleted = 0
        LIMIT 50
    ");
  $stmtNotInsured->execute(['client_id' => $client_id, 'date' => $date]);

  // --- Ambulance Orders ---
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
        WHERE o.insured = 1 
          AND o.type = 'ambulance'
          AND o.client_id = :client_id 
          AND o.date = :date 
          AND o.status IN ('finished', '1') -- whole visit, paid (1) or not, like every other line here
          AND o.deleted = 0
    ");
  $ambulanceStmt->execute(['client_id' => $client_id, 'date' => $date]);
  $ambulance = $ambulanceStmt->fetchAll(PDO::FETCH_ASSOC);
  // After fetching ambulance rows:

  $ambulance_count = count($ambulance);

  // --- TM Fee ---
  $insuType = 'TM-' . $insu;
  $TMStmt = $pdo->prepare("SELECT       
        o.order_id,
        o.item,
        o.type,
        o.quantity,
        o.unityp
        FROM orders o 
        WHERE o.type = 'TM'
          AND o.item = :item 
          AND o.client_id = :client_id 
          AND o.date = :date 
          AND o.deleted = 0 
        LIMIT 1
    ");
  $TMStmt->execute(['item' => $insuType, 'client_id' => $client_id, 'date' => $date]);
  $tmRow = $TMStmt->fetch(PDO::FETCH_ASSOC);

  $ordersInsured = $stmtInsured->fetchAll(PDO::FETCH_ASSOC);
  $total_insured = 0;
  $total_insured_gross = 0; // full price of the insured lines, before any patient/insurer split
  foreach ($ordersInsured as &$order) {
    $lineTotal = $order['quantity'] * $order['unityp'];
    $total_insured_gross += round($lineTotal, 2);

    if ($insu === 'MUSA') {
      if ($musa_percentage_mode) {
        $order['line_total_insured'] = musa_patient_line_share($lineTotal, $musa_patient_share);
      } else {
        $order['line_total_insured'] = round($lineTotal, 2);
      }
    } elseif ($insu === 'PRIVE' || $insu === 'GBV') {
      $order['line_total_insured'] = round($lineTotal, 2);
    } else {
      $order['line_total_insured'] = round($lineTotal, 2); //= round($lineTotal * ($categorie / 100), 2);
    }

    $total_insured += $order['line_total_insured'];
  }



  $ordersNotInsured = $stmtNotInsured->fetchAll(PDO::FETCH_ASSOC);
  $total_not_insured = 0;
  foreach ($ordersNotInsured as &$order) {
    $order['line_total_not_insured'] = $order['quantity'] * $order['unityp'];

    $total_not_insured += $order['line_total_not_insured'];
  }

  $tm_ambulance_amount = 0;
  foreach ($ambulance as $amb) {
    $line_total_ambulance = $amb['quantity'] * $amb['unityp'];
    if ($insu === 'MUSA' && $ambulance_count == 1 && $categorie == 1) {
      $tm_ambulance_amount += $line_total_ambulance * 0.00; // 100% discount
    } elseif ($insu === 'MUSA' && $categorie > 1) {
      $tm_ambulance_amount += $line_total_ambulance * 0.10; // 10% discount
    } elseif ($insu === 'PRIVE' || $insu === 'GBV') {
      $tm_ambulance_amount += $line_total_ambulance; // No charge for private insurance
    } elseif ($insu !== 'MUSA' && $insu !== 'PRIVE') {
      $tm_ambulance_amount += round($line_total_ambulance * ($categorie / 100), 2);
    }
  }

  if ($insu == 'PRIVE') {
    $tm = 0;
  } elseif ($musa_percentage_mode) {
    $tm = $total_insured;
  } elseif ($insu == 'MUSA') {
    $tm = $tmRow ? floatval($tmRow['unityp']) : 0;
  } elseif ($insu == 'MMI' || $insu == 'RSSB') {
    $tm = round($total_insured * ($categorie / 100), 2);
  } else {
    $tm = round($total_insured * ($categorie / 100), 2);
  }


  if ($insu == 'PRIVE') {
    $total_to_be_paid = $total_insured + $total_not_insured + $tm_ambulance_amount;
  } elseif ($musa_percentage_mode) {
    $total_to_be_paid = $total_not_insured  + $tm_ambulance_amount + $total_insured;
  } else {
    $total_to_be_paid = $total_not_insured + $tm + $tm_ambulance_amount;
  }
  $total_to_be_paid = number_format($total_to_be_paid, 2);

  echo json_encode([
    "status" => "success",
    "total_insured" => round($total_insured, 2),
    "total_not_insured" => round($total_not_insured, 2),
    "tm" => number_format($tm, 2),
    "total_ambulance" => round($tm_ambulance_amount, 2),
    "total_to_be_paid" => $total_to_be_paid,
    "insu" => $insu,
    "ambulance_count" => $ambulance_count,
    "categorie" => $categorie,
    "percentage" => $percentage,
    "total_insured_gross" => round($total_insured_gross, 2),
    "musa_percentage_mode" => $musa_percentage_mode,
    "musa_patient_percentage" => $musa_patient_share
  ]);
} catch (Exception $e) {
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}