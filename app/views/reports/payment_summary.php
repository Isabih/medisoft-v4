<?php //require_once __DIR__ . '/../_common.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Payment Summary Report</title>
  <link rel="stylesheet" href="../../../bootstrap/css/bootstrap.min.css">
</head>

<body class="bg-light">

  <div class="container mt-4">
    <h4 class="mb-3">Payment Summary Report</h4>

    <!-- FILTERS -->
    <form id="filterForm" class="row g-3">
      <div class="col-md-3">
        <label class="form-label">From</label>
        <input type="date" class="form-control" id="start" required>
      </div>

      <div class="col-md-3">
        <label class="form-label">To</label>
        <input type="date" class="form-control" id="end" required>
      </div>

      <div class="col-md-3">
        <label class="form-label">Type</label>
        <select class="form-select" id="type">
          <option value="">All</option>
          <option value="laboratoire">Laboratory</option>
          <option value="pharmacy">Pharmacy</option>
          <option value="consultation">Consultation</option>
        </select>
      </div>

      <div class="col-md-3 d-flex align-items-end">
        <button class="btn btn-primary w-100" type="submit">Generate</button>
      </div>
    </form>

    <!-- ACTIONS -->
    <div class="mt-3 d-flex gap-2">
      <button class="btn btn-success" onclick="exportExcel()">Export Excel</button>
      <button class="btn btn-danger" onclick="exportPDF()">Export PDF</button>
    </div>

    <!-- RESULTS -->
    <div id="result" class="mt-4" style="display:none;">
      <div class="card">
        <div class="card-body">

          <h5>Clients</h5>
          <table class="table table-bordered">
            <tr>
              <th>Total</th>
              <th>Paid</th>
              <th>Unpaid</th>
            </tr>
            <tr>
              <td id="c_total"></td>
              <td id="c_paid"></td>
              <td id="c_unpaid"></td>
            </tr>
          </table>

          <h5>Amounts</h5>
          <table class="table table-bordered">
            <tr>
              <th>Expected</th>
              <th>Paid</th>
              <th>Remaining</th>
            </tr>
            <tr>
              <td id="a_expected"></td>
              <td id="a_paid"></td>
              <td id="a_unpaid"></td>
            </tr>
          </table>

          <h5>Dettes</h5>
          <table class="table table-bordered">
            <tr>
              <th>Total</th>
              <th>Paid</th>
              <th>Remaining</th>
            </tr>
            <tr>
              <td id="d_total"></td>
              <td id="d_paid"></td>
              <td id="d_remaining"></td>
            </tr>
          </table>

        </div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById('filterForm').addEventListener('submit', function(e) {
      e.preventDefault();

      const start = start.value;
      const end = end.value;
      const type = document.getElementById('type').value;

      let url = `../../api/reports/payment_summary_api.php?start=${start}&end=${end}`;
      if (type) url += `&type=${type}`;

      fetch(url)
        .then(res => res.json())
        .then(res => {
          if (res.status !== 'success') {
            alert(res.message);
            return;
          }

          const d = res.data;

          c_total.innerText = d.clients.total;
          c_paid.innerText = d.clients.paid;
          c_unpaid.innerText = d.clients.unpaid;

          a_expected.innerText = d.amounts.expected.toLocaleString();
          a_paid.innerText = d.amounts.paid.toLocaleString();
          a_unpaid.innerText = d.amounts.unpaid.toLocaleString();

          d_total.innerText = d.dettes.total.toLocaleString();
          d_paid.innerText = d.dettes.paid.toLocaleString();
          d_remaining.innerText = d.dettes.remaining.toLocaleString();

          result.style.display = 'block';
        });
    });

    function exportExcel() {
      window.open('payment_summary_excel.php?' + new URLSearchParams(new FormData(filterForm)));
    }

    function exportPDF() {
      window.open('payment_summary_pdf.php?' + new URLSearchParams(new FormData(filterForm)));
    }
  </script>

</body>

</html>