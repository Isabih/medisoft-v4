<?php
require_once 'link2.php';

// $from = $_GET['from'] ?? date('Y-m-01');
// $to = $_GET['to'] ?? date('Y-m-d');
$from = $_GET['p1'];
$to = $_GET['p2'];
$db = new Database();
$conn = $db->connect();

// Define view list
$views = [
  'Products' => 'cashier_details_products_view',
  'Acts' => 'cashier_details_acts_view',
  'Consommables' => 'cashier_details_consommables_view',
  'TM Charges (To be Created)' => 'cashier_details_create_TM_view',
];

// Store all results
$data = [];
$grand_total = 0;

foreach ($views as $label => $view) {
  if ($view === 'cashier_details_create_TM_view') {
    // TM view uses tm_date instead of order_date
    $sql = "SELECT item, quantity, unityp FROM $view WHERE tm_date BETWEEN :from AND :to";
  } else {
    $sql = "SELECT item, quantity, unityp FROM $view WHERE order_date BETWEEN :from AND :to";
  }

  $stmt = $conn->prepare($sql);
  $stmt->execute([':from' => $from, ':to' => $to]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $total = 0;
  foreach ($rows as &$r) {
    $r['amount'] = $r['quantity'] * $r['unityp'];
    $total += $r['amount'];
  }

  $data[$label] = ['rows' => $rows, 'total' => $total];
  $grand_total += $total;
}
?>

<!DOCTYPE html>
<html>

<head>
  <title>Cashier Full Invoice</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="p-4">
  <div class="text-center mb-4">
    <img src="logo.png" height="80" alt="Logo" />
    <h3>Cashier Invoice Report</h3>
    <p>From <strong><?= htmlspecialchars($from) ?></strong> to <strong><?= htmlspecialchars($to) ?></strong></p>
  </div>

  <?php foreach ($data as $section => $details): ?>
    <h5 class="mt-4"><?= $section ?></h5>
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>No</th>
          <th>Item</th>
          <th>Quantity</th>
          <th>Unit Price</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details['rows'] as $i => $row): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($row['item']) ?></td>
            <td><?= (int)$row['quantity'] ?></td>
            <td><?= number_format($row['unityp'], 0) ?></td>
            <td><?= number_format($row['amount'], 0) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr class="fw-bold text-end">
          <td colspan="4">Subtotal (<?= $section ?>)</td>
          <td><?= number_format($details['total'], 0) ?></td>
        </tr>
      </tbody>
    </table>
  <?php endforeach; ?>

  <h4 class="text-end mt-5">💰 Grand Total: <strong><?= number_format($grand_total, 0) ?> RWF</strong></h4>

  <div class="mt-4">
    <a href="export_invoice_excel.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success">Export to Excel</a>
    <a href="export_invoice_pdf.php?from=<?= $from ?>&to=<?= $to ?>" class="btn btn-danger">Export to PDF</a>
  </div>
</body>

</html>