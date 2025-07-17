<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Payment Status</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body class="p-4">

  <div class="container">
    <h2 class="mb-4">Payment Status</h2>

    <input type="date" id="filterDate" class="form-control mb-4" />

    <div class="d-flex justify-content-between mb-3">
      <h5>Total Paid: <span id="paidCount" class="badge bg-success">0 </span></h5>
      <h5>Total Not Paid: <span id="notPaidCount" class="badge bg-danger">0</span></h5>
    </div>

    <div id="statusList" class="row g-3" ></div>
  </div>

  <script>
    
    function loadPaymentStatus(date) {
      $.get('../api/payment_status.php', {
        date
      }, function(response) {
        let data;
        try {
          data = typeof response === 'string' ? JSON.parse(response) : response;
        } catch (e) {
          console.error("Invalid JSON:", response);
          return;
        }

        let paid = 0,
          notPaid = 0;
        $('#statusList').empty();

        data.forEach(row => {
          let badge = row.payment_status === 'Paid' ?
            '<span class="badge bg-success">Paid</span>' :
            '<span class="badge bg-danger">Not Paid</span>';

          if (row.payment_status === 'Paid') paid++;
          else notPaid++;

          $('#statusList').append(`
            <div class="col-md-6">
              <div class="card p-3 shadow-sm">
                <h5>${row.client_id}-${row.beneficiary || 'No UPID'}( ${row.upid || 'No UPID'})</h5>
                <p>Token: <strong>${row.token}</strong> - Served at: ${new Date(row.token_start).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false })}</p>
                ${badge}
              </div>
            </div>
          `);
        });

        $('#paidCount').text(paid);
        $('#notPaidCount').text(notPaid);
      });
    }

    $('#filterDate').on('blur', function() {
    let today = new Date().toISOString().split("T")[0];

      loadPaymentStatus(today);
    });
  </script>
</body>

</html>