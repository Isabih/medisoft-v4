<!DOCTYPE html>
<html>

<head>
  <title>POS Receipt</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <style>
    @media print {
      body {
        width: 72mm;
        /* typical POS-80C width */
        font-size: 12px;
      }

      table {
        width: 100%;
      }

      .btn {
        display: none;
      }
    }
  </style>

</head>

<body class="p-4">
  <div class="container">
    <h3>Client Receipt</h3>
    <input type="number" id="clientId" placeholder="Enter Client ID" class="form-control mb-3">
    <button class="btn btn-primary" onclick="loadReceipt()">Load Receipt</button>

    <div id="receiptDetails" class="mt-4"></div>
  </div>

  <script>
    function loadReceipt() {
      const clientId = document.getElementById("clientId").value;
      fetch(`../api/get_receipt_data.php?client_id=${clientId}`)
        .then(response => response.json())
        .then(data => {
          const container = document.getElementById("receiptDetails");
          if (data.error) {
            container.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
            return;
          }

          let html = `<table class='table table-bordered'><tr><th>Item</th><th>Total</th><th>Status</th></tr>`;
          data.receipts.forEach(item => {
            html += `<tr>
                            <td>${item.item}</td>
                            <td>${item.total}</td>
                            <td>${item.status}</td>
                        </tr>`;
          });
          html += `</table>`;

          if (data.canPay) {
            html += `<button class='btn btn-success'>PAYER</button>`;
          }

          container.innerHTML = html;
        });
    }
  </script>
</body>

</html>