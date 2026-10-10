<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Submitted Orders - Medisoft HIS</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../jquery.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/home.css">
  <?php
  include(__DIR__ . '/../link.php');
  session_start();
  if (!isset($_SESSION['user_id'])) {
    header('Location: rms_api_login.php');
    exit;
  }
  $user_id = $_SESSION['user_id'];
  ?>
  <style>
    /* body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
      line-height: 1.6;
    } */
    .orders-container {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      border-radius: 16px;
      padding: 1.5rem;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
      min-height: 600px;
    }
    .order-card {
      border: 1px solid #ddd;
      border-radius: 8px;
      margin-bottom: 1rem;
      overflow: hidden;
    }
    .order-summary {
      padding: 1rem;
      background: #9fa0a0;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: background-color 0.3s ease;
    }
    .order-summary:hover {
      background-color: #d3d3d4;
    }
    .order-summary-content {
      display: flex;
      gap: 2rem;
      flex: 1;
    }
    .order-summary-item {
      flex: 1;
    }
    .order-summary-item strong {
      display: block;
      font-size: 0.85rem;
      color: #666;
      margin-bottom: 0.25rem;
    }
    .order-summary-item span {
      font-size: 1rem;
      color: #333;
    }
    .order-details-content {
      padding: 1rem;
      display: none;
      border-top: 1px solid #ddd;
    }
    .order-details-content.show {
      display: block;
    }
    .expand-icon {
      font-size: 1.5rem;
      color: #069;
      transition: transform 0.3s ease;
      min-width: 30px;
      text-align: center;
    }
    .expand-icon.expanded {
      transform: rotate(180deg);
    }
  </style>
</head>
<body>
  <?php
  require __DIR__ . "/../php/header.php";
//   createHeaderRMS('home', 'Purchase Orders', 'View your purchase orders');
  $i = 0;
  $query = "SELECT po.id, po.order_number, po.facility_id, po.program, po.order_date, po.delivery_date, po.status, po.total_amount, 
                   poi.npc_code, poi.item_name, poi.quantity, poi.price, (poi.quantity * poi.price) as total, u.fullname
            FROM purchase_orders po
            LEFT JOIN purchase_order_items poi ON po.id = poi.order_id
            LEFT JOIN users u ON po.created_by = u.id
            WHERE po.status IN ('submitted', 'draft', 'pending approval')
            ORDER BY po.status ASC, po.order_date DESC, poi.item_name ASC";

  $stmt = mysqli_prepare($link, $query);
  if (!$stmt) {
    die('Query preparation failed: ' . mysqli_error($link));
  }

//   mysqli_stmt_bind_param($stmt, 's', $user_id);
  if (!mysqli_stmt_execute($stmt)) {
    die('Query execution failed: ' . mysqli_stmt_error($stmt));
  }

  $result = mysqli_stmt_get_result($stmt);
  $orders = [];
  while ($row = mysqli_fetch_assoc($result)) {
    $orderId = $row['id'];
    if (!isset($orders[$orderId])) {
      $orders[$orderId] = [
        'id' => $orderId,
        'orderNumber' => $row['order_number'],
        'facilityId' => $row['facility_id'],
        'program' => $row['program'],
        'date' => $row['order_date'],
        'deliveryDate' => $row['delivery_date'],
        'status' => $row['status'],
        'totalAmount' => $row['total_amount'],
        'fullname' => $row['fullname'],
        'items' => []
      ];
    }
    if ($row['npc_code']) {
      $orders[$orderId]['items'][] = [
        'npcCode' => $row['npc_code'],
        'itemName' => $row['item_name'],
        'quantity' => $row['quantity'],
        'price' => $row['price'],
        'total' => $row['total']
      ];
    }
  }
  mysqli_stmt_close($stmt);
  ?>

  <div class="container-fluid">
    <div class="orders-container">
      <h4>Purchase Orders</h4>
      <?php if (empty($orders)): ?>
        <p>No orders found.</p>
      <?php else: ?>
        <?php $j = 1; foreach ($orders as $order): ?>
          <div class="order-card">
            <div class="order-summary" onclick="toggleOrderDetails(this)">
              <div class="order-summary-content">
                <div class="order-summary-item-no">
                  <strong><span><?= $j++; ?></span></strong>
                  
                </div>
                <div class="order-summary-item">
                  <strong>Order Number</strong>
                  <span><?= htmlspecialchars($order['orderNumber']) ?></span>
                </div>
                <div class="order-summary-item">
                  <strong>Order Date</strong>
                  <span><?= htmlspecialchars($order['date']) ?></span>
                </div>
                <div class="order-summary-item">
                  <strong>Delivery Date</strong>
                  <span><?= htmlspecialchars($order['deliveryDate']) ?></span>
                </div>
                <div class="order-summary-item">
                  <strong>Status</strong>
                  <span>
                    <?= $order['status'] === 'draft' ? '<span class="badge badge-warning">Draft</span>' : ($order['status'] === 'pending approval' ? '<span class="badge badge-info">Pending Approval</span>' : '<span class="badge badge-success">Submitted</span>') ?>
                  </span>
                </div>
                <div class="order-summary-item">
                  <strong>Total Amount</strong>
                  <span><?= number_format($order['totalAmount'], 2) ?> Rwf</span>
                </div>
              </div>
              <div class="expand-icon">▼</div>
            </div>
            <div class="order-details-content">
              <div class="order-details row" style="margin-bottom: 1rem;">
                <div class="col-md-3">
                  <strong>Facility ID:</strong> <?= htmlspecialchars($order['facilityId']) ?>
                </div>
                <div class="col-md-3">
                  <strong>Program:</strong> <?= htmlspecialchars($order['program']) ?>
                </div>
                <div class="col-md-4">
                  <strong>Ordered By:</strong> <?= htmlspecialchars($order['fullname']) ?>
                </div>
                <?php if ($_SESSION['post'] === 'titulaire' && $order['status'] === 'pending approval'): ?>
                  <div class="col-md-2">
                    <a href="rms_submit_order.php?orderId=<?= $order['id'] ?>" class="btn btn-success btn-sm">Approve & Send</a>
                  </div>
                <?php endif; ?>
              </div>
              <div class="items-table">
                <h6>Order Items</h6>
                <table class="table table-striped table-sm">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>NPC Code</th>
                      <th>Item Name</th>
                      <th>Quantity</th>
                      <th>Price</th>
                      <th style="text-align: center;">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $i = 1; foreach ($order['items'] as $item): ?>
                      <tr>
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($item['npcCode']) ?></td>
                        <td><?= htmlspecialchars($item['itemName']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td><?= number_format($item['price'], 2) ?> Rwf</td>
                        <td style="text-align:right;padding-right:20px;"><?= number_format($item['total'], 2) ?> Rwf</td>
                      </tr>
                      <?php endforeach; ?>
                      <tr>
                        <td colspan="6" style="background-color:#f1f1f1;text-align:right;padding-right:20px;"><strong>Total: <?= number_format($order['totalAmount'], 2) ?> Rwf</strong></td>
                      </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <script>
    function toggleOrderDetails(summaryElement) {
      const detailsElement = summaryElement.nextElementSibling;
      const expandIcon = summaryElement.querySelector('.expand-icon');
      
      detailsElement.classList.toggle('show');
      expandIcon.classList.toggle('expanded');
    }
  </script>

  <?php include(__DIR__ . '/../foot.php'); ?>
</body>
</html>