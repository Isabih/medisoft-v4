<?php
require_once __DIR__.'/../link2.php';

$from = $_GET['p1'] ?? date('Y-m-01');
$to = $_GET['p2'] ?? date('Y-m-d');

$db = new Database();
$conn = $db->connect();

// Queries from views
$queries = [
  "SELECT product_name AS label, quantity, unityp, quantity * unityp AS amount
     FROM cashier_details_products_view
     WHERE order_date BETWEEN :from AND :to",

  "SELECT act AS label, quantity, unityp, quantity * unityp AS amount
     FROM cashier_details_acts_view
     WHERE order_date BETWEEN :from AND :to",

  "SELECT name_consommable AS label, quantity, unityp, quantity * unityp AS amount
     FROM cashier_details_consommables_view
     WHERE order_date BETWEEN :from AND :to",

  "SELECT item AS label, quantity, unityp, quantity * unityp AS amount
     FROM cashier_details_create_TM_view
     WHERE tm_date BETWEEN :from AND :to",
  "SELECT item AS label, quantity, unityp, quantity * unityp AS amount 
    FROM orders
    WHERE date BETWEEN :from AND :to AND type = 'TM'",
];

$data = [];

foreach ($queries as $query) {
  $stmt = $conn->prepare($query);
  $stmt->execute([':from' => $from, ':to' => $to]);
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $key = $row['label'];
    if (!isset($data[$key])) {
      $data[$key] = ['label' => $key, 'quantity' => 0, 'amount' => 0];
    }
    $data[$key]['quantity'] += $row['quantity'];
    $data[$key]['amount'] += $row['amount'];
  }
}

// Output Excel headers
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Cashier_summary_" . date('Ymd') . ".xls");

echo "No\tItem\tQuantity\tTotal Amount (RWF)\n";
$i = 1;
$grandTotal = 0;
foreach ($data as $row) {
  echo $i++ . "\t" . $row['label'] . "\t" . $row['quantity'] . "\t" . $row['amount'] . "\n";
  $grandTotal += $row['amount'];
}
echo "\t\tGrand Total\t" . $grandTotal . "\n";
