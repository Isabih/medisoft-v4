<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>

  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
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
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: Arial, sans-serif;
    }
  </style>
</head>

<body>

<?php include "sections/sidenav.html"; ?>

<div class="container-fluid">
  <div class="container">

    <?php
      require "../php/reports-caisse-header.php";
      createHeaderDash('home', 'Dashboard', 'Payment Summary');
    ?>

    <!-- DATE FILTER -->
    <div class="row mb-3">
      <div class="col-md-3">
        <label>Start date</label>
        <input type="date" id="startDate" class="form-control">
      </div>

      <div class="col-md-3">
        <label>End date</label>
        <input type="date" id="endDate" class="form-control">
      </div>

      <div class="col-md-1 d-flex align-items-end">
        <button id="filterBtn" class="btn btn-primary w-100">
          <i class="fas fa-filter"></i> Filter
        </button>
      </div>
    </div>

    <!-- DASHBOARD CONTENT -->
    <div class="row" id="dashboard-content">
      <div class="col-12 text-center">
        <div class="spinner-border"></div>
      </div>
    </div>

  </div>
</div>

<script>
$(document).ready(function () {

  function formatDate(d) {
    return d.toISOString().split('T')[0];
  }

  /* ===== DEFAULT DATES ===== */
  const today = new Date();
  const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
  const lastDay  = new Date(today.getFullYear(), today.getMonth() + 1, 0);

  $('#startDate').val(formatDate(firstDay));
  $('#endDate').val(formatDate(lastDay));

  /* ===== LOAD GENERAL DASHBOARD ===== */
  function loadDashboard(start, end) {

    $('#dashboard-content').html(
      '<div class="col-12 text-center"><div class="spinner-border"></div></div>'
    );

    $.getJSON(`../app/api/reports/payment_summary_api.php?start=${start}&end=${end}`, function (res) {

      if (res.status !== 'success') {
        $('#dashboard-content').html('<div class="alert alert-danger">API error</div>');
        return;
      }

      const d = res.data;

      $('#dashboard-content').html(`
        <div class="col-md-4 mb-3">
          <div class="card text-dark bg-primary">
            <div class="card-header">Clients</div>
            <div class="card-body">
              <h4>${d.clients.total}</h4>
              <p>Paid: <font color="#333" size=+2>${d.clients.paid} </font> </p>
              <p> Unpaid: <font color="#333" size=+2>${d.clients.unpaid} </font></p>
            </div>
          </div>
        </div>

        <div class="col-md-4 mb-3">
          <div class="card text-dark bg-success">
            <div class="card-header">Amounts (RWF)</div>
            <div class="card-body">
              <h4>${Math.round(d.amounts.expected).toLocaleString()}</h4>
              <p>Paid: <font color="#333" size=+2>${Math.round(d.amounts.paid).toLocaleString()} </font></p>
              <p>Remaining: <font color="#333" size=+2>${Math.round(d.amounts.unpaid).toLocaleString()} </font></p>
            </div>
          </div>
        </div>

        <div class="col-md-4 mb-3">
          <div class="card text-dark bg-warning">
            <div class="card-header">Debts (RWF)</div>
            <div class="card-body">
              <h4>${d.dettes.total}</h4>
              <p>Paid: <font color="#333" size=+2>${d.dettes.paid} </font></p>
              <p>Remaining: <font color="#333" size=+2>  ${d.dettes.remaining} </font></p>
            </div>
          </div>
        </div>
        <div class="col-md-12 mb-3">
          <hr>
        </div>
      `);

      loadDashboardType(start, end);
    });
  }

  /* ===== LOAD DASHBOARD BY TYPE ===== */
  function loadDashboardType(start, end) {

    const types = [
      { key: 'laboratoire', label: 'Laboratory', color: 'light' },
      { key: 'consultation', label: 'Consultation', color: 'light' },
      { key: 'consommable', label: 'Consumables', color: 'light' },
      { key: 'med', label: 'Medication', color: 'light' }
    ];

    let html = '';

    let done = 0;
    types.forEach(t => {

      $.getJSON(
        `../app/api/reports/payment_summary_api.php?start=${start}&end=${end}&type=${t.key}`,
        function (res) {
          if (res.status === 'success') {
            const d = res.data;
            html += `
              <div class="col-md-6 col-lg-3 mb-3 round">
                <div class="card text-dark bg-${t.color}">
                  <div class="card-header">${t.label}</div>
                  <div class="card-body">
                    <p>Clients: <font color="dark" size=+4>${d.clients.total}</font></p>
                    <p>Expected: <font color="#333" size=+2>${Math.round(d.amounts.expected).toLocaleString()}</font> RWF </p>
                    <p>Paid: <font color="#333" size=+2>${Math.round(d.amounts.paid).toLocaleString()}</font> RWF</p>
                    <p>Remaining: <font color="#333" size=+2>${Math.round(d.amounts.unpaid).toLocaleString()}</font> RWF</p>
                  </div>
                </div>
              </div>
            `;
          }
        }
      ).always(function () {
        done++;
        if (done === types.length) {
          $('#dashboard-content').append(html);
        }
      });
    });
  }

  /* ===== FILTER BUTTON ===== */
  $('#filterBtn').on('click', function () {
    const start = $('#startDate').val();
    const end   = $('#endDate').val();

    if (!start || !end) {
      alert('Select both dates');
      return;
    }
    if (start > end) {
      alert('Start date cannot be after end date');
      return;
    }

    loadDashboard(start, end);
  });

  /* ===== INITIAL LOAD ===== */
  loadDashboard($('#startDate').val(), $('#endDate').val());

});
</script>

</body>
</html>
