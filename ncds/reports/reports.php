<?php
// nurse-dashboard.php
// session_start();
include __DIR__.'/../../link.php'; // mysqli connection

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
$stmt = mysqli_prepare($link,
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
$stmt = mysqli_prepare($link,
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
$stmt = mysqli_prepare($link,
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
        'diagnosis'=> $tmComorb,
        'date'      => $tmAppDate,
        'name'      => $tmName
    ];
}
mysqli_stmt_close($stmt);

// 5) All upcoming appointments for JS (by app_date)
$res = mysqli_query($link,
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
$res = mysqli_query($link, 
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
    .card-hover { transition: transform .3s, box-shadow .3s; cursor: pointer; }
    .card-hover:hover { transform: translateY(-6px); box-shadow:0 .75rem 1.5rem rgba(0,0,0,.15); }
    .gradient-1 { background: linear-gradient(135deg,#4e73df,#224abe); color:#fff; }
    .gradient-2 { background: linear-gradient(135deg,#1cc88a,#17a673); color:#fff; }
    .gradient-3 { background: linear-gradient(135deg,#36b9cc,#2c9faf); color:#fff; }
    .gradient-4 { background: linear-gradient(135deg,#e74c3c,#c0392b); color:#fff; }
    .icon-xl { font-size:2.25rem; }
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
</body>

</html>