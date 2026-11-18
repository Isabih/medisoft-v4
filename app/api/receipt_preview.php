<?php
require_once  __DIR__ . '/../../link2.php';

$client_id = $_GET['client_id'] ?? '';
$date = $_GET['date'] ?? '';

if (!$client_id || !$date) {
  echo "Missing client ID or date.";
  exit;
}

$database = new Database();
$pdo = $database->connect();

try {
  // Get receipt orders
  $stmt = $pdo->prepare("
    SELECT 
      o.item,
      o.type,
      o.quantity,
      o.unityp,
      (o.quantity * o.unityp) AS total,
      CASE 
        WHEN o.type = 'med' THEN pr.description
        WHEN o.type = 'consommable' THEN co.name_consommable
        WHEN o.type IN ('laboratoire', 'soins', 'hospitalisation', 'ambulance') THEN a.act
        ELSE o.item
      END AS item_name
    FROM receipt r
    JOIN orders o ON r.order_id = o.item AND r.client_id = o.client_id AND r.receipt_date = o.date
    LEFT JOIN products pr ON o.item = pr.prod_id
    LEFT JOIN consommables co ON o.item = co.id
    LEFT JOIN acts a ON o.item = a.act_id
    WHERE r.client_id = :client_id AND r.receipt_date = :date
  ");
  $stmt->execute([
    ':client_id' => $client_id,
    ':date' => $date
  ]);

  $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $total = 0;
} catch (Exception $e) {
  echo "Error: " . $e->getMessage();
  exit;
}
?>

<!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <title>Receipt</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      font-size: 14px;
      padding: 20px;
    }

    h2 {
      text-align: center;
      margin-bottom: 20px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
    }

    th,
    td {
      border: 1px solid #333;
      padding: 8px;
      text-align: left;
    }

    th {
      background-color: #f2f2f2;
    }

    .total {
      text-align: right;
      font-weight: bold;
    }
  </style>
</head>

<body>
  <h2>Patient Receipt</h2>
  <p><strong>Client ID:</strong> <?= htmlspecialchars($client_id) ?> | <strong>Date:</strong> <?= htmlspecialchars($date) ?></p>

  <table>
    <thead>
      <tr>
        <th>Item</th>
        <th>Type</th>
        <th>Qty</th>
        <th>Unit Price</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $order):
        $total += $order['total'];
      ?>
        <tr>
          <td><?= htmlspecialchars($order['item_name']) ?></td>
          <td><?= htmlspecialchars($order['type']) ?></td>
          <td><?= htmlspecialchars($order['quantity']) ?></td>
          <td><?= number_format($order['unityp'], 0) ?></td>
          <td><?= number_format($order['total'], 0) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td colspan="4" class="total">Grand Total</td>
        <td><?= number_format($total, 0) ?></td>
      </tr>
    </tbody>
  </table>
</body>

</html>