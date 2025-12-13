<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <!-- online jquery link -->

  <script src="../js/jquery-1.9.1.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
       
      <?php
      require "../php/reports-caisse-header.php";
      createHeaderDash('home', 'Dashboard', 'Underconstraction');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row" id="dashboard-content">
        <div class="col-12 text-center">
          <div class="spinner-border" role="status">
            <span class="sr-only">Loading...</span>
          </div>
        </div>
      </div>

    </div>
  </div>
<script>
$(document).ready(function() {
  const today = new Date();
  const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
  const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);

  const start = firstDay.toISOString().split('T')[0];
  const end = lastDay.toISOString().split('T')[0];

  $.ajax({
    url: '../app/api/reports/payment_summary_api.php?start=' + start + '&end=' + end,
    method: 'GET',
    dataType: 'json', // ✅ REQUIRED
    success: function(response) {

      console.log(response); // DEBUG

      if (response.status !== 'success') {
        $('#dashboard-content').html(
          '<div class="alert alert-danger">API returned error</div>'
        );
        return;
      }

      const data = response.data;

      $('#dashboard-content').html(`
        <div class="col-md-4 mb-3">
          <div class="card text-white bg-primary">
            <div class="card-header"><i class="fas fa-users"></i> Clients</div>
            <div class="card-body">
              <h4>${data.clients.total.toLocaleString()}</h4>
              <p>Paid: ${data.clients.paid} | Unpaid: ${data.clients.unpaid}</p>
            </div>
          </div>
        </div>

        <div class="col-md-4 mb-3">
          <div class="card text-white bg-success">
            <div class="card-header"><i class="fas fa-money-bill"></i> Amounts (RWF)</div>
            <div class="card-body">
              <h4>${Math.round(data.amounts.expected).toLocaleString()}</h4>
              <p>Paid: ${Math.round(data.amounts.paid).toLocaleString()} |
                 Remaining: ${Math.round(data.amounts.unpaid).toLocaleString()}</p>
            </div>
          </div>
        </div>

        <div class="col-md-4 mb-3">
          <div class="card text-white bg-warning">
            <div class="card-header"><i class="fas fa-credit-card"></i> Debts</div>
            <div class="card-body">
              <h4>${data.dettes.total.toLocaleString()}</h4>
              <p>Paid: ${data.dettes.paid.toLocaleString()} |
                 Remaining: ${data.dettes.remaining.toLocaleString()}</p>
            </div>
          </div>
        </div>
      `);
    },
    error: function(xhr) {
      console.error(xhr.responseText);
      $('#dashboard-content').html(
        '<div class="alert alert-danger">Failed to load dashboard data</div>'
      );
    }
  });
});
</script>

</body>

</html>