<?php
// Replace with your DB connection
$conn = new mysqli("localhost", "root", "raymond1", "gihogwenew");;

// Replace with desired client ID
$client_id = '699';

$sql = "SELECT item, quantity, unityp FROM orders WHERE insured = 0 AND client_id = '$client_id'";
$result = $conn->query($sql);

$total = 0;
?>

<!DOCTYPE html>
<html>

<head>
  <title>POS Mini Receipt</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-size: 11px;
      max-width: 58mm;
      margin: auto;
      padding: 10px;
      font-family: 'Courier New', monospace;
    }

    .border-bottom-dashed {
      border-bottom: 1px dashed #000;
    }

    .no-print {
      display: block;
    }

    @media print {
      .no-print {
        display: none;
      }

      body {
        margin: 0;
        padding: 0;
      }
    }
  </style>
</head>

<body>
  <div class="text-center fw-bold">Kigali Rwanda</div>
  <div class="text-center fw-bold mb-1">Kabuye HC</div>
  <div class="text-center">Client ID: <?= $client_id ?></div>
  <div class="border-bottom-dashed my-2"></div>

  <table class="table table-sm table-borderless mb-1">
    <tbody id="orders-body"></tbody>
  </table>

  <div class="d-flex justify-content-between fw-bold">
    <span>TOTAL</span>
    <span id="total-amount">0 RWF</span>
  </div>

  <div class="border-bottom-dashed my-2"></div>
  <div class="text-center">🧾 Thank you!</div>

  <div class="text-center mt-3 no-print">
    <button class="btn btn-sm btn-primary" onclick="window.print()">🖨️ Print Receipt</button>
  </div>
  <script src="js/bill.js"></script>

</body>

</html>