<?php
header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php';

function calculateLineTotal($quantity, $price)
{
  return $quantity * $price;
}

/* 28 Sep 2026: ?all=1 also lists the lines already settled (status 1), so a paid
   invoice still shows its items. Default behaviour (unpaid 'finished' lines only) unchanged;
   the paid / receipt checks below never use this flag. */
$HZ_ALL = !empty($_GET['all']);
function fetchOrders($pdo, $client_id, $date, $insured, $status)
{
  global $HZ_ALL;
  $statusSql = $HZ_ALL ? "o.status IN ('finished','1')" : "o.status = :status";
  $query = "SELECT o.order_id, o.item, o.type, o.quantity, o.unityp, o.insured, o.status,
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
      AND $statusSql
      AND o.deleted = 0 LIMIT 50";

  $stmt = $pdo->prepare($query);
  $params = [':insured' => $insured, ':client_id' => $client_id, ':date' => $date];
  if (!$HZ_ALL) $params[':status'] = $status;
  $stmt->execute($params);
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
    AND " . ($GLOBALS['HZ_ALL'] ? "o.status IN ('finished','1')" : "o.status = 'finished'") . " LIMIT 5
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
  // (SELECT * so a facility DB without address.musa_patient_percentage still works)
  $stmtAddress = $pdo->prepare("SELECT * FROM address WHERE address_id = 1");
  $stmtAddress->execute();
  //assign percentage
  $address = $stmtAddress->fetch(PDO::FETCH_ASSOC);
  if (!$address) {
    throw new Exception("Address not found");
  }
  $percentage = $address['percentage'];

  /* Settings > Insurance Billing - the same rule make_tot_invoice.php (the summary
     cards) applies, so the TM shown here, which PAYER posts and saves as the
     TM-MUSA order, is the patient share the summary shows. */
  require_once __DIR__ . '/../logics/musa_insurance_billing.php';
  $musa_billing = musa_insurance_billing($pdo, $address, $client_id, $insu);
  $musa_patient_total = 0; // patient's share of the insured lines, Percentage mode only
  $musa_insured_gross = 0; // full price of those same lines (no TM, no ambulance), Percentage mode only
  // Fetch insured orders
  $ordersNotInsured = fetchOrders($pdo, $client_id, $date, 0, 'finished');
  $ambulance = fetchAmbulance($pdo, $client_id, $date);
  $tmOrder = fetchTM($pdo, $client_id, $date, $insu);

  // ===============
  // PREPARE TOTALS
  // ===============
  $total_insured = 0;
  $total_not_insured = 0;
  $total_insurer_part = 0;
  $tm_amount = 0;
  $tm_ambulance_amount = 0;


  // ================================
  // 1. HANDLE INSURED & NOT INSURED
  // ================================
  $ordersInsured = fetchOrders($pdo, $client_id, $date, 1, 'finished');
  $ordersNotInsured = fetchOrders($pdo, $client_id, $date, 0, 'finished');

  foreach ($ordersInsured as &$order) {
    // Exclude ambulance from TM calculation
    if ($order['type'] !== 'ambulance') {
      $order['line_total_insured'] = calculateLineTotal($order['quantity'], $order['unityp']);
      $total_insured += $order['line_total_insured'];
      // same lines as the summary's insured total (it never counts TM rows)
      if ($musa_billing['percentage_mode'] && $order['type'] !== 'TM') {
        $musa_patient_total += musa_patient_line_share($order['line_total_insured'], $musa_billing['patient_share']);
        $musa_insured_gross += $order['line_total_insured'];
      }
    } else {
      $order['line_total_insured'] = calculateLineTotal($order['quantity'], $order['unityp']); // keep for display
    }
  }

  foreach ($ordersNotInsured as &$order) {
    if ($order['type'] !== 'TM') {
      $order['line_total_not_insured'] = calculateLineTotal($order['quantity'], $order['unityp']);
      $total_not_insured += $order['line_total_not_insured'];
    }
  }


  // ================================
  // 2. HANDLE AMBULANCE
  // ================================
  $ambulanceData = fetchAmbulance($pdo, $client_id, $date);

  if ($ambulanceData) {
    $ambulanceData['line_total_ambulance'] = calculateLineTotal($ambulanceData['quantity'], $ambulanceData['unityp']);

    if ($insu === 'MUSA') {

      if ($categorie == 1) {
        $tm_ambulance_amount = 0;    // 100% coverage
      } else {
        $tm_ambulance_amount = $ambulanceData['line_total_ambulance'] * 0.10;
      }
    } elseif ($insu === 'MMI' || $insu === 'RSSB') {

      $tm_ambulance_amount = round($ambulanceData['line_total_ambulance'] * ($categorie / 100), 2);
    } elseif ($insu === 'PRIVE' || $insu === 'GBV') {

      $tm_ambulance_amount = $ambulanceData['line_total_ambulance'];
    } else {

      $tm_ambulance_amount = round($ambulanceData['line_total_ambulance'] * ($categorie / 100), 2);
    }
  }


  // ================================
  // 3. HANDLE TM
  // ================================
  $tmOrder = fetchTM($pdo, $client_id, $date, $insu);

  // if ($insu === 'PRIVE' || $insu === 'GBV') {
  if ($insu === 'PRIVE') {

    $tm_amount = $total_insured + $total_not_insured + $tm_ambulance_amount;
  } elseif ($insu === 'MUSA') {

    if ($musa_billing['percentage_mode']) {
      $tm_amount = $musa_patient_total;   // Patient pays the configured share of the insured part
    } else {
      $tm_amount = $tmOrder ? calculateLineTotal($tmOrder['quantity'], $tmOrder['unityp']) : 0;
    }
  } elseif ($insu === 'MMI' || $insu === 'RSSB') {

    $tm_amount = round($total_insured * ($categorie / 100), 2);  // DO NOT INCLUDE ambulance

  } else {

    $tm_amount = round($total_insured * ($categorie / 100), 2);
  }


  // ================================
  // 4. CALCULATE GLOBAL TOTAL
  // ================================
  if ($insu === 'PRIVE') {
    $total_global = $total_not_insured + $total_insured + $tm_ambulance_amount;
  } else {
    $total_global = $total_not_insured + $tm_amount + $tm_ambulance_amount;
  }
  $total_global = round($total_global, 2);

  // ================================
  // 5. CHECK IF ALREADY PAID
  // ================================
  $checkUnpaid = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE client_id = :client_id AND date = :date 
  AND status = 'finished' AND deleted = 0");

  $checkUnpaid->execute([
    ':client_id' => $client_id,
    ':date' => $date
  ]);

  $unpaidCount = (int)$checkUnpaid->fetchColumn();

  // If no finished orders remain → fully paid
  $paid = ($unpaidCount === 0);
  // Check if receipt already exists for this client and date
  $receiptCheck = $pdo->prepare("
    SELECT COUNT(*)
    FROM receipts
    WHERE client_id = :client_id
      AND receipt_date = :receipt_date
      AND deleted = 0
");

  $receiptCheck->execute([
    ':client_id' => $client_id,
    ':receipt_date' => $date
  ]);

  $hasReceipt = ((int)$receiptCheck->fetchColumn() > 0);
  // ================================
  // 6. SEND RESPONSE
  // ================================
  echo json_encode([
    "status" => "success",
    "orders_insured" => $ordersInsured,
    "orders_not_insured" => $ordersNotInsured,
    "orders_ambulance" => $ambulanceData ? [$ambulanceData] : [],
    "total_insured" => round($total_insured, 2),
    "total_not_insured" => round($total_not_insured, 2),
    "tm_ambulance" => round($tm_ambulance_amount, 2),
    "total_tm" => round($tm_amount, 2),
    "total_global" => round($total_global, 2),
    "insu" => $insu,
    "categorie" => $categorie,
    "percentage" => $percentage,
    "musa_percentage_mode" => $musa_billing['percentage_mode'],
    "musa_patient_percentage" => $musa_billing['patient_share'],
    "musa_insured_gross" => round($musa_insured_gross, 2),
    "paid" => $paid,
    "has_receipt" => $hasReceipt
  ]);
} catch (Exception $e) {
  echo json_encode([
    "status" => "error",
    "message" => $e->getMessage()
  ]);
}