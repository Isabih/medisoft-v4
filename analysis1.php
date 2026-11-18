<?php
require_once __DIR__ . '/link2.php';

$from = $_GET['p1'] ?? date('Y-m-01');
$to = $_GET['p2'] ?? date('Y-m-d');

$db = new Database();
$conn = $db->connect();

// Define all view queries with item label mapping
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

// Merge all data
$mergedData = [];

foreach ($queries as $query) {
  $stmt = $conn->prepare($query);
  $stmt->execute([':from' => $from, ':to' => $to]);
  while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $key = $row['label'];
    if (!isset($mergedData[$key])) {
      $mergedData[$key] = ['label' => $key, 'quantity' => 0, 'amount' => 0];
    }
    $mergedData[$key]['quantity'] += $row['quantity'];
    $mergedData[$key]['amount'] += $row['amount'];
  }
}

// Sort by total amount descending
usort($mergedData, function ($a, $b) {
  return $b['amount'] <=> $a['amount'];
});

$grandTotal = array_sum(array_column($mergedData, 'amount'));
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Cashier Summary</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .blinking {
      animation: blinker 1s linear infinite;
    }

    @keyframes blinker {
      50% {
        opacity: 0;
      }
    }
  </style>
</head>

<body class="p-4">
  <div class="container bg-white rounded p-4">
    <div class="row bg-light p-3 m-4 rounded shadow-sm">
      <div class="col-md-12">
        <h4 class="text-center">All Items Summary</h4>
        <p class="text-center">From <strong><?= htmlspecialchars($from) ?></strong> to <strong><?= htmlspecialchars($to) ?></strong></p>
        <div class="text-center mb-3">
          <span class="badge bg-primary">Total Items: <?= count($mergedData) ?></span>
          <span class="badge bg-success">Grand Total: <?= number_format($grandTotal, 0) ?> RWF</span>
          <a href="cashier/export_all_excel.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success">Export to Excel</a>
          <!-- <a href="cashier/export_all_pdf.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-danger">Export to PDF</a> -->

        </div>
      </div>
      <div class="col-md-12">
        <table class="table table-bordered table-striped">
          <thead class="table-dark">
            <tr>
              <th>No</th>
              <th>Item</th>
              <th>Quantity</th>
              <th>Total Amount (RWF)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($mergedData as $i => $row): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td><?= htmlspecialchars($row['label']) ?></td>
                <td><?= (int)$row['quantity'] ?></td>
                <td><?= number_format($row['amount'], 0) ?></td>
              </tr>
            <?php endforeach; ?>
            <tr class="fw-bold text-end">
              <td colspan="3">Grand Total</td>
              <td><?= number_format($grandTotal, 0) ?> RWF</td>
            </tr>
          </tbody>
        </table>
      </div>

</body>

</html>