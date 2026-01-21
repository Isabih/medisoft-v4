<?php
// nurse-dashboard.php
// session_start();
include __DIR__ . '/../../link.php'; // mysqli connection

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow  = date('Y-m-d', strtotime('+1 day'));


// Date period filter 

function safe_date($value)
{
  if (!is_string($value)) return null;
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $value);
  return $dt ? $dt->format('Y-m-d') : null;
}

$from = safe_date($_GET['from'] ?? '');
$to   = safe_date($_GET['to'] ?? '');

// Validate from_date 
if ($from && $to && $from > $to) {
  $tmp = $from;
  $from = $to;
  $to = $tmp;
}
// Use date_erollement 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(DISTINCT client_id) AS cnt
       FROM ncds
      WHERE (date_erollement BETWEEN ? AND ?)
         OR (date_erollement IS NULL AND DATE(date) BETWEEN ? AND ?)"
  );
  mysqli_stmt_bind_param($stmt, 'ssss', $from, $to, $from, $to);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $ncdsCount);
  mysqli_stmt_fetch($stmt);
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS cnt FROM ncds");
  $row = mysqli_fetch_assoc($res);
  $ncdsCount = $row['cnt'] ?? 0;
}


// Date period filter 

function safe_date($value)
{
  if (!is_string($value)) return null;
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $value);
  return $dt ? $dt->format('Y-m-d') : null;
}

$from = safe_date($_GET['from'] ?? '');
$to   = safe_date($_GET['to'] ?? '');

// Validate from_date 
if ($from && $to && $from > $to) {
  $tmp = $from;
  $from = $to;
  $to = $tmp;
}
// Use date_erollement 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(DISTINCT client_id) AS cnt
       FROM ncds
      WHERE (date_erollement BETWEEN ? AND ?)
         OR (date_erollement IS NULL AND DATE(date) BETWEEN ? AND ?)"
  );
  mysqli_stmt_bind_param($stmt, 'ssss', $from, $to, $from, $to);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $ncdsCount);
  mysqli_stmt_fetch($stmt);
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS cnt FROM ncds");
  $row = mysqli_fetch_assoc($res);
  $ncdsCount = $row['cnt'] ?? 0;
}

$currentYear = date('Y');

//  Appointments Today 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date BETWEEN ?
          AND ?
          AND status = 1 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
} else {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date = ?
          AND status = 1 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 's', $today);
}
//  Appointments Today 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date BETWEEN ?
          AND ?
          AND status = 1 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
} else {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date = ?
          AND status = 1 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 's', $today);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

//  Missed Yesterday 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date BETWEEN ?
          AND ?
          AND status = 2
          AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
} else {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date = ?
          AND status = 2
          AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 's', $yesterday);
}
//  Missed Yesterday 
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date BETWEEN ?
          AND ?
          AND status = 2
          AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
} else {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
         FROM appointement
        WHERE app_date = ?
          AND status = 2
          AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 's', $yesterday);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Tomorrow's Appointments List (by app_date)
// If date period is provided and tomorrow is outside, return empty list.
$tomorrowList = [];
$tomorrowAllowed = true;
if ($from && $to) {
  if ($tomorrow < $from || $tomorrow > $to) $tomorrowAllowed = false;
}

if ($tomorrowAllowed) {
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
  while (mysqli_stmt_fetch($stmt)) {
    $tomorrowList[] = [
      'client'    => $tmClient,
      'diagnosis' => $tmComorb,
      'date'      => $tmAppDate,
      'name'      => $tmName
    ];
  }
  mysqli_stmt_close($stmt);
}
// Tomorrow's Appointments List (by app_date)
// If date period is provided and tomorrow is outside, return empty list.
$tomorrowList = [];
$tomorrowAllowed = true;
if ($from && $to) {
  if ($tomorrow < $from || $tomorrow > $to) $tomorrowAllowed = false;
}

if ($tomorrowAllowed) {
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
  while (mysqli_stmt_fetch($stmt)) {
    $tomorrowList[] = [
      'client'    => $tmClient,
      'diagnosis' => $tmComorb,
      'date'      => $tmAppDate,
      'name'      => $tmName
    ];
  }
  mysqli_stmt_close($stmt);
}

// All upcoming appointments 
$allAppointments = [];

if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
         FROM appointement a
         JOIN patients p ON a.client_id = p.patient_id
        WHERE a.status = 1
          AND a.deleted = 0
          AND a.app_date BETWEEN ? AND ?
        ORDER BY a.app_date ASC"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $cid, $diag, $adate, $benef);

  while (mysqli_stmt_fetch($stmt)) {
    $allAppointments[] = [
      'client_id' => $cid,
      'diagnosis' => $diag,
      'app_date' => $adate,
      'beneficiary' => $benef
    ];
  }
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
         FROM appointement a
         JOIN patients p ON a.client_id = p.patient_id
        WHERE a.status = 1
          AND a.deleted = 0
        ORDER BY a.app_date ASC"
  );
  while ($row = mysqli_fetch_assoc($res)) {
    $allAppointments[] = $row;
  }
// All upcoming appointments 
$allAppointments = [];

if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
         FROM appointement a
         JOIN patients p ON a.client_id = p.patient_id
        WHERE a.status = 1
          AND a.deleted = 0
          AND a.app_date BETWEEN ? AND ?
        ORDER BY a.app_date ASC"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $cid, $diag, $adate, $benef);

  while (mysqli_stmt_fetch($stmt)) {
    $allAppointments[] = [
      'client_id' => $cid,
      'diagnosis' => $diag,
      'app_date' => $adate,
      'beneficiary' => $benef
    ];
  }
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
         FROM appointement a
         JOIN patients p ON a.client_id = p.patient_id
        WHERE a.status = 1
          AND a.deleted = 0
        ORDER BY a.app_date ASC"
  );
  while ($row = mysqli_fetch_assoc($res)) {
    $allAppointments[] = $row;
  }
}

// 6) Products low in stock
// 6) Products low in stock
$res = mysqli_query(
  $link,
  "SELECT description, qtty
       FROM products
      WHERE qtty < 300
        AND ncds != '0'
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

      <!-- NCDS Reports Date Filter (From / To) -->
      <div class="row mb-3">
        <div class="col">
          <div class="card shadow-sm">
            <div class="card-body">
              <form method="get" class="row g-2 align-items-end">
                <div class="col-auto">
                  <label class="form-label mb-1">From Date</label>
                  <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from ?? '') ?>">
                </div>
                <div class="col-auto">
                  <label class="form-label mb-1">To Date</label>
                  <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to ?? '') ?>">
                </div>
                <div class="col-auto">
                  <button type="submit" class="btn btn-primary">Apply</button>
                  <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
                <div class="col ms-auto text-end text-muted small">
                  <?php if ($from && $to): ?>
                    Period: <strong><?= htmlspecialchars($from) ?></strong> - <strong><?= htmlspecialchars($to) ?></strong>
                  <?php else: ?>
                    Period: <strong>All data</strong>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- NCDS Reports Date Filter (From / To) -->
      <div class="row mb-3">
        <div class="col">
          <div class="card shadow-sm">
            <div class="card-body">
              <form method="get" class="row g-2 align-items-end">
                <div class="col-auto">
                  <label class="form-label mb-1">From Date</label>
                  <input type="date" name="from" class="form-control" value="<?= htmlspecialchars($from ?? '') ?>">
                </div>
                <div class="col-auto">
                  <label class="form-label mb-1">To Date</label>
                  <input type="date" name="to" class="form-control" value="<?= htmlspecialchars($to ?? '') ?>">
                </div>
                <div class="col-auto">
                  <button type="submit" class="btn btn-primary">Apply</button>
                  <a href="<?= htmlspecialchars(basename($_SERVER['PHP_SELF'])) ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
                <div class="col ms-auto text-end text-muted small">
                  <?php if ($from && $to): ?>
                    Period: <strong><?= htmlspecialchars($from) ?></strong> - <strong><?= htmlspecialchars($to) ?></strong>
                  <?php else: ?>
                    Period: <strong>All data</strong>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="row g-4 mb-4">
        <div class="col-md-3">
          <div class="card gradient-1 card-hover h-100">
            <div class="card-body d-flex align-items-center">
              <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
              <div>
                <h6>NCDs Patients</h6>
                <h2 class="fw-bold"><?= $ncdsCount ?></h2>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : "Year " . $currentYear ?></small>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : "Year " . $currentYear ?></small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card gradient-2 card-hover h-100">
            <div class="card-body d-flex align-items-center">
              <span class="iconify icon-xl me-3" data-icon="mdi:calendar-check"></span>
              <div>
                <h6>Appointments <?= ($from && $to) ? '' : 'Today' ?></h6>
                <h6>Appointments <?= ($from && $to) ? '' : 'Today' ?></h6>
                <h2 class="fw-bold"><?= $appointmentsToday ?></h2>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : $today ?></small>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : $today ?></small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card gradient-3 card-hover h-100">
            <div class="card-body d-flex align-items-center">
              <span class="iconify icon-xl me-3" data-icon="mdi:alert-circle-outline"></span>
              <div>
                <h6>Missed <?= ($from && $to) ? '' : 'Yesterday' ?></h6>
                <h6>Missed <?= ($from && $to) ? '' : 'Yesterday' ?></h6>
                <h2 class="fw-bold"><?= $missedYesterday ?></h2>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : $yesterday ?></small>
                <small><?= ($from && $to) ? htmlspecialchars($from . " - " . $to) : $yesterday ?></small>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card gradient-4 card-hover h-100">
            <div class="card-body d-flex align-items-center">
              <span class="iconify icon-xl me-3" data-icon="mdi:pill-box"></span>
              <div>
                <h6>Drug Shortage</h6>
                <h2 class="fw-bold"><?= $lowCount ?> Items</h2>
                <small>Stock &lt; 300</small>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tomorrow's Appointments -->
      <div class="row mb-4">
        <div class="col">
          <div class="card border-primary">
            <div class="card-header bg-primary text-white d-flex align-items-center">
              <span class="iconify me-2" data-icon="mdi:calendar-tomorrow"></span>
              <h6 class="mb-0">Tomorrow's Appointments (<?= count($tomorrowList) ?>)</h6>
            </div>
            <ul class="list-group list-group-flush">
              <?php if ($from && $to && ($tomorrow < $from || $tomorrow > $to)): ?>
                <li class="list-group-item text-muted">Tomorrow is outside selected period</li>
              <?php else: ?>
                <?php if ($tomorrowList): foreach ($tomorrowList as $t): ?>
                    <li class="list-group-item">
                      <?= htmlspecialchars($t['date']) ?> –
                      <strong><?= htmlspecialchars($t['name']) ?></strong>
                    </li>
                  <?php endforeach;
                else: ?>
                  <li class="list-group-item text-muted">No appointments tomorrow</li>
                <?php endif; ?>
              <?php if ($from && $to && ($tomorrow < $from || $tomorrow > $to)): ?>
                <li class="list-group-item text-muted">Tomorrow is outside selected period</li>
              <?php else: ?>
                <?php if ($tomorrowList): foreach ($tomorrowList as $t): ?>
                    <li class="list-group-item">
                      <?= htmlspecialchars($t['date']) ?> –
                      <strong><?= htmlspecialchars($t['name']) ?></strong>
                    </li>
                  <?php endforeach;
                else: ?>
                  <li class="list-group-item text-muted">No appointments tomorrow</li>
                <?php endif; ?>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Low Stock -->
        <div class="col-lg-4">
          <div class="card h-100 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span><span class="iconify me-2" data-icon="mdi:medicine-box-outline"></span>Low Stock</span>
              <nav>
                <ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul>
              </nav>
            </div>
            <ul id="lowStockList" class="list-group list-group-flush"></ul>
          </div>
        </div>

        <!-- Appointments Table -->
        <div class="col-lg-8">
          <div class="card shadow-sm">
            <div class="card-header">
              <span class="iconify me-2" data-icon="mdi:account-group-outline"></span>
              Upcoming Appointments
            </div>
            <div class="card-body">
              <div class="row g-2 mb-3">
                <div class="col-auto"><button class="btn btn-outline-secondary" id="apt_today">Today</button></div>
                <div class="col-auto"><button class="btn btn-outline-secondary" id="apt_tomorrow">Tomorrow</button></div>
                <div class="col-auto"><button class="btn btn-outline-secondary" id="apt_3d">Last 3 Days</button></div>
                <div class="col-auto"><button class="btn btn-outline-secondary" id="apt_7d">Last 7 Days</button></div>
                <div class="col-auto ms-auto">
                  <input type="date" id="apt_from" class="form-control" value="<?= $today ?>">
                </div>
                <div class="col-auto">
                  <input type="date" id="apt_to" class="form-control" value="<?= $today ?>">
                </div>
              </div>
              <div class="table-responsive">
                <table class="table align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Name</th>
                      <th>App Date</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody id="upcomingBody"></tbody>
                </table>
              </div>
              <nav class="mt-3">
                <ul id="upcomingPagination" class="pagination justify-content-center mb-0"></ul>
              </nav>
            </div>
          </div>
        </div>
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

