<?php
// nurse-dashboard.php
// session_start();
include __DIR__ . '/../../link.php'; // mysqli connection

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow  = date('Y-m-d', strtotime('+1 day'));

// 1) Unique NCDs clients count
$res = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS cnt FROM ncds");
$row = mysqli_fetch_assoc($res);
$ncdsCount   = $row['cnt'] ?? 0;
$currentYear = date('Y');

// 2) Appointments Today (by app_date)
$stmt = mysqli_prepare(
  $link,
  "SELECT COUNT(*) 
       FROM appointement 
      WHERE app_date = ? 
        AND status = 1 AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 3) Missed Yesterday (by app_date)
$stmt = mysqli_prepare(
  $link,
  "SELECT COUNT(*) 
       FROM appointement 
      WHERE app_date = ? 
        AND status = 2 
        AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $yesterday);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 4) Tomorrow's Appointments List (by app_date)
$stmt = mysqli_prepare(
  $link,
  "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
       FROM appointement a
       JOIN patients p ON a.client_id = p.patient_id
      WHERE a.app_date = ? 
        AND a.status = 1 
        AND a.deleted = 0
      ORDER BY a.app_date ASC"
);
mysqli_stmt_bind_param($stmt, 's', $tomorrow);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $tmClient, $tmComorb, $tmAppDate, $tmName);
$tomorrowList = [];
while (mysqli_stmt_fetch($stmt)) {
  $tomorrowList[] = [
    'client'    => $tmClient,
    'diagnosis' => $tmComorb,
    'date'      => $tmAppDate,
    'name'      => $tmName
  ];
}
mysqli_stmt_close($stmt);

// 5) All upcoming appointments for JS (by app_date)
$res = mysqli_query(
  $link,
  "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
       FROM appointement a
       JOIN patients p ON a.client_id = p.patient_id
      WHERE a.status = 1 
        AND a.deleted = 0
      ORDER BY a.app_date ASC"
);
$allAppointments = [];
while ($row = mysqli_fetch_assoc($res)) {
  $allAppointments[] = $row;
}

// 6) Products low in stock (<300)
$res = mysqli_query(
  $link,
  "SELECT description, qtty 
       FROM products 
      WHERE qtty < 300 
        AND ncds != '0' 
      ORDER BY qtty ASC"
);

$lowProducts = [];
while ($p = mysqli_fetch_assoc($res)) {
  $lowProducts[] = $p;
}
$lowCount = count($lowProducts);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/sidemenu.css">

  <style>
    .card-hover {
      transition: transform .3s, box-shadow .3s;
      cursor: pointer;
    }

    .card-hover:hover {
      transform: translateY(-6px);
      box-shadow: 0 .75rem 1.5rem rgba(0, 0, 0, .15);
    }

    .gradient-1 {
      background: linear-gradient(135deg, #4e73df, #224abe);
      color: #fff;
    }

    .gradient-2 {
      background: linear-gradient(135deg, #1cc88a, #17a673);
      color: #fff;
    }

    .gradient-3 {
      background: linear-gradient(135deg, #36b9cc, #2c9faf);
      color: #fff;
    }

    .gradient-4 {
      background: linear-gradient(135deg, #e74c3c, #c0392b);
      color: #fff;
    }

    .icon-xl {
      font-size: 2.25rem;
    }

    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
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
      require "../../php/reports-ncds-header.php";
      createHeaderDash('home', 'NCDs Dashboard', 'reports');
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">


      </div>

    </div>
  </div>


  <script>
    // Data from PHP
    const lowProducts = <?= json_encode($lowProducts, JSON_NUMERIC_CHECK) ?>;
    const appointments = <?= json_encode($allAppointments) ?>;

    // Low stock pagination
    let lowPage = 1,
      lowPerPage = 5;
    const lowPages = Math.ceil(lowProducts.length / lowPerPage);

    function renderLow() {
      const ul = document.getElementById('lowStockList');
      ul.innerHTML = '';
      const start = (lowPage - 1) * lowPerPage;
      lowProducts.slice(start, start + lowPerPage).forEach(p => {
        ul.innerHTML += `<li class="list-group-item d-flex justify-content-between">
      ${p.description}<span class="badge bg-danger">${p.qtty}</span>
    </li>`;
      });
      const pg = document.getElementById('lowStockPagination');
      pg.innerHTML = '';
      if (lowPages <= 1) return;
      ['«', '»'].forEach((sym, i) => {
        pg.innerHTML += `<li class="page-item ${i===0&&lowPage===1||i===1&&lowPage===lowPages?'disabled':''}">
      <a class="page-link" href="#">${sym}</a>
    </li>`;
      });
      pg.querySelectorAll('li').forEach((li, i) => {
        li.onclick = e => {
          e.preventDefault();
          lowPage += i ? 1 : -1;
          lowPage = Math.max(1, Math.min(lowPage, lowPages));
          renderLow();
        };
      });
    }

    // Appointments pagination & filtering by app_date
    let page = 1,
      perPage = 5;

    function getRange() {
      const from = new Date(document.getElementById('apt_from').value);
      const to = new Date(document.getElementById('apt_to').value + 'T23:59:59');
      return {
        from,
        to
      };
    }

    function renderApts() {
      const {
        from,
        to
      } = getRange();
      const filtered = appointments.filter(a => {
        const d = new Date(a.app_date);
        return d >= from && d <= to;
      });
      const total = filtered.length;
      const pages = Math.max(1, Math.ceil(total / perPage));
      page = Math.min(page, pages);
      const tbody = document.getElementById('upcomingBody');
      tbody.innerHTML = '';
      if (!total) {
        tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted">
      No appointments for selected date(s)
    </td></tr>`;
      } else {
        const start = (page - 1) * perPage;
        filtered.slice(start, start + perPage).forEach(a => {
          tbody.innerHTML += `<tr>
        <td>${a.beneficiary}</td>
        <td>${a.app_date}</td>
        <td><button class="btn btn-sm btn-primary">View</button></td>
      </tr>`;
        });
      }
      // pagination
      const pg = document.getElementById('upcomingPagination');
      pg.innerHTML = '';
      ['«', '»'].forEach((sym, i) => {
        pg.innerHTML += `<li class="page-item ${i===0&&page===1||i===1&&page===pages?'disabled':''}">
      <a class="page-link" href="#">${sym}</a>
    </li>`;
      });
      pg.querySelectorAll('li').forEach((li, i) => {
        li.onclick = e => {
          e.preventDefault();
          page += i ? 1 : -1;
          page = Math.max(1, Math.min(page, pages));
          renderApts();
        };
      });
    }

    // Quick filters
    function setDates(mode) {
      const today = new Date();
      let from, to;
      switch (mode) {
        case 'today':
          from = to = today;
          break;
        case 'tomorrow':
          to = new Date(today.setDate(today.getDate() + 1));
          from = to;
          break;
        case '3d':
          from = new Date(today.setDate(today.getDate() - 3));
          to = new Date();
          break;
        case '7d':
          from = new Date(today.setDate(today.getDate() - 7));
          to = new Date();
          break;
      }
      document.getElementById('apt_from').value = from.toISOString().slice(0, 10);
      document.getElementById('apt_to').value = to.toISOString().slice(0, 10);
      page = 1;
      renderApts();
    }

    // Event hooks
    document.getElementById('apt_today').onclick = () => setDates('today');
    document.getElementById('apt_tomorrow').onclick = () => setDates('tomorrow');
    document.getElementById('apt_3d').onclick = () => setDates('3d');
    document.getElementById('apt_7d').onclick = () => setDates('7d');
    document.getElementById('apt_from').onchange =
      document.getElementById('apt_to').onchange = () => {
        page = 1;
        renderApts();
      };

    document.addEventListener('DOMContentLoaded', () => {
      renderLow();
      setDates('today');
    });
  </script>
</body>

</html>