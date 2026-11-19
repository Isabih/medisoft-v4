<?php
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__.'/../link2.php';

$from = $_GET['p1'] ?? date('Y-m-01');
$to = $_GET['p2'] ?? date('Y-m-d');

$db = new Database();
$conn = $db->connect();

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

usort($data, fn($a, $b) => $b['amount'] <=> $a['amount']);
$grandTotal = array_sum(array_column($data, 'amount'));

// HTML output
$html = '
<div style="text-align: center;">
  <img src="logo.png" height="80" />
  <h3>Unified Cashier Report</h3>
  <p>From <strong>' . htmlspecialchars($from) . '</strong> to <strong>' . htmlspecialchars($to) . '</strong></p>
</div>
<table border="1" cellpadding="8" cellspacing="0" width="100%">
<thead style="background-color: #f2f2f2;">
<tr><th>No</th><th>Item</th><th>Quantity</th><th>Total Amount (RWF)</th></tr>
</thead><tbody>';

$i = 1;
foreach ($data as $row) {
  $html .= '<tr>
        <td>' . $i++ . '</td>
        <td>' . htmlspecialchars($row['label']) . '</td>
        <td>' . (int)$row['quantity'] . '</td>
        <td>' . number_format($row['amount'], 0) . '</td>
    </tr>';
}

$html .= '<tr>
    <td colspan="3" align="right"><strong>Grand Total</strong></td>
    <td><strong>' . number_format($grandTotal, 0) . '</strong></td>
</tr></tbody></table>';

// Generate PDF
$mpdf = new \Mpdf\Mpdf();
$mpdf->WriteHTML($html);
$mpdf->Output('cashier_summary.pdf', 'D');
