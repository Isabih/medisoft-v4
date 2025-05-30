<?php
// nurse-dashboard.php
session_start();
include '../link.php'; // mysqli connection

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow  = date('Y-m-d', strtotime('+1 day'));

// 1) Unique NCDs clients count
$res = mysqli_query($link, "SELECT COUNT(DISTINCT client_id) AS cnt FROM ncds");
$row = mysqli_fetch_assoc($res);
$ncdsCount   = $row['cnt'] ?? 0;
$currentYear = date('Y');

// 2) Appointments Today
$stmt = mysqli_prepare($link,
  "SELECT COUNT(*) FROM appointement WHERE `date` = ? AND status = 1 AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 3) Missed Yesterday
$stmt = mysqli_prepare($link,
  "SELECT COUNT(*) FROM appointement WHERE `date` = ? AND status = 2 AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $yesterday);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 4) Tomorrow's Appointments List
$stmt = mysqli_prepare($link,
  "SELECT a.appointement, a.`date`, c.beneficiary
     FROM appointement a
     JOIN clients c ON a.client_id = c.client_id
    WHERE a.`date` = ? AND a.status = 1 AND a.deleted = 0
    ORDER BY a.`date` ASC"
);
mysqli_stmt_bind_param($stmt, 's', $tomorrow);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $tmType, $tmDate, $tmName);
$tomorrowList = [];
while (mysqli_stmt_fetch($stmt)) {
    $tomorrowList[] = [
      'name'    => $tmName,
      'checkup' => $tmType,
      'date'    => $tmDate
    ];
}
mysqli_stmt_close($stmt);

// 5) All upcoming appointments for JS
$res = mysqli_query($link,
  "SELECT a.appointement, a.`date`, c.beneficiary
     FROM appointement a
     JOIN clients c ON a.client_id = c.client_id
    WHERE a.status = 1 AND a.deleted = 0
    ORDER BY a.`date` ASC"
);
$allAppointments = [];
while ($row = mysqli_fetch_assoc($res)) {
    $allAppointments[] = $row;
}

// 6) Products low in stock (<300)
$res = mysqli_query($link, "SELECT description, qtty FROM products WHERE qtty < 300 ORDER BY qtty ASC");
$lowProducts = [];
while ($p = mysqli_fetch_assoc($res)) {
    $lowProducts[] = $p;
}
$lowCount = count($lowProducts);
?>

<!-- Bootstrap & Iconify -->
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>

<style>
  .card-hover { transition: transform .3s, box-shadow .3s; cursor: pointer; }
  .card-hover:hover { transform: translateY(-6px); box-shadow:0 .75rem 1.5rem rgba(0,0,0,.15); }
  .gradient-1 { background: linear-gradient(135deg,#4e73df,#224abe); color:#fff; }
  .gradient-2 { background: linear-gradient(135deg,#1cc88a,#17a673); color:#fff; }
  .gradient-3 { background: linear-gradient(135deg,#36b9cc,#2c9faf); color:#fff; }
  .gradient-4 { background: linear-gradient(135deg,#e74c3c,#c0392b); color:#fff; }
  .icon-xl { font-size:2.25rem; }
</style>

<div class="container-fluid py-4">
  <!-- Summary Cards -->
  <div class="row g-4 mb-4">
    <!-- NCDs Patients -->
    <div class="col-md-3">
      <div class="card gradient-1 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
          <div>
            <h6>NCDs Patients</h6>
            <h2 class="fw-bold"><?= $ncdsCount ?></h2>
            <small>Year <?= $currentYear ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Appointments Today -->
    <div class="col-md-3">
      <div class="card gradient-2 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:calendar-check"></span>
          <div>
            <h6>Appointments Today</h6>
            <h2 class="fw-bold"><?= $appointmentsToday ?></h2>
            <small><?= $today ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Missed Yesterday -->
    <div class="col-md-3">
      <div class="card gradient-3 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:alert-circle-outline"></span>
          <div>
            <h6>Missed Yesterday</h6>
            <h2 class="fw-bold"><?= $missedYesterday ?></h2>
            <small><?= $yesterday ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Drug Shortage -->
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
          <?php if ($tomorrowList): foreach ($tomorrowList as $t): ?>
            <li class="list-group-item">
              <?= htmlspecialchars($t['date']) ?> –
              <strong><?= htmlspecialchars($t['name']) ?></strong>
              (<?= htmlspecialchars($t['checkup']) ?>)
            </li>
          <?php endforeach; else: ?>
            <li class="list-group-item text-muted">No appointments tomorrow</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Left: Low Stock -->
    <div class="col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <span><span class="iconify me-2" data-icon="mdi:medicine-box-outline"></span>Low Stock</span>
          <nav><ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul></nav>
        </div>
        <ul id="lowStockList" class="list-group list-group-flush"></ul>
      </div>
    </div>

    <!-- Right: Appointments Table -->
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
                <tr><th>Name</th><th>Checkup</th><th>Date</th><th>Action</th></tr>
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

<script>
// Data from PHP
const lowProducts    = <?= json_encode($lowProducts, JSON_NUMERIC_CHECK) ?>;
const appointments   = <?= json_encode($allAppointments) ?>;

// Low stock pagination
const lowPerPage = 5;
let lowPage = 1;
const lowPages = Math.ceil(lowProducts.length / lowPerPage);
function renderLowStock() {
  const ul = document.getElementById('lowStockList');
  ul.innerHTML = '';
  const start = (lowPage - 1) * lowPerPage;
  lowProducts.slice(start, start + lowPerPage)
    .forEach(p => {
      const li = document.createElement('li');
      li.className = 'list-group-item d-flex justify-content-between';
      li.innerHTML = `${p.description}<span class="badge bg-danger">${p.qtty}</span>`;
      ul.appendChild(li);
    });
  const pg = document.getElementById('lowStockPagination');
  pg.innerHTML = '';
  if (lowPages <= 1) return;
  ['«','»'].forEach((sym,i) => {
    const li = document.createElement('li');
    li.className = `page-item ${(i===0&&lowPage===1)||(i===1&&lowPage===lowPages)?'disabled':''}`;
    li.innerHTML = `<a class="page-link" href="#">${sym}</a>`;
    li.onclick = e => {
      e.preventDefault();
      lowPage += i?1:-1;
      lowPage = Math.max(1, Math.min(lowPage, lowPages));
      renderLowStock();
    };
    pg.appendChild(li);
  });
}

// Appointments filtering & pagination
const perPage = 5;
let page = 1;

// always read from inputs
function getRange() {
  const from = new Date(document.getElementById('apt_from').value);
  const to   = new Date(document.getElementById('apt_to').value + 'T23:59:59');
  return {from, to};
}

function renderApts() {
  const {from,to} = getRange();
  const filtered = appointments.filter(a => {
    const d = new Date(a.date);
    return d >= from && d <= to;
  });
  const total = filtered.length;
  const pages = Math.max(1, Math.ceil(total / perPage));
  page = Math.min(page, pages);

  const tbody = document.getElementById('upcomingBody');
  tbody.innerHTML = '';

  if (total === 0) {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td colspan="4" class="text-center text-muted">No appointments for selected date(s)</td>`;
    tbody.appendChild(tr);
  } else {
    const start = (page - 1) * perPage;
    filtered.slice(start, start + perPage).forEach(a => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${a.beneficiary || a.name}</td>
        <td>${a.appointement || a.checkup}</td>
        <td>${a.date}</td>
        <td><button class="btn btn-sm btn-primary">View</button></td>
      `;
      tbody.appendChild(tr);
    });
  }

  // pagination
  const pg = document.getElementById('upcomingPagination');
  pg.innerHTML = '';
  ['«','»'].forEach((sym,i) => {
    const li = document.createElement('li');
    li.className = `page-item ${(i===0&&page===1)||(i===1&&page===pages)?'disabled':''}`;
    li.innerHTML = `<a class="page-link" href="#">${sym}</a>`;
    li.onclick = e => {
      e.preventDefault();
      page += i?1:-1;
      page = Math.max(1, Math.min(page, pages));
      renderApts();
    };
    pg.appendChild(li);
  });
}

// Button helpers to set date inputs and re-render
function setDates(mode) {
  const today = new Date();
  let from, to;
  switch(mode) {
    case 'today':
      from = to = today;
      break;
    case 'tomorrow':
      const tm = new Date(today);
      tm.setDate(tm.getDate() + 1);
      from = to = tm;
      break;
    case '3d':
      const p3 = new Date(today);
      p3.setDate(p3.getDate() - 3);
      from = p3;
      to = today;
      break;
    case '7d':
      const p7 = new Date(today);
      p7.setDate(p7.getDate() - 7);
      from = p7;
      to = today;
      break;
  }
  document.getElementById('apt_from').value = from.toISOString().slice(0,10);
  document.getElementById('apt_to').value   = to.toISOString().slice(0,10);
  page = 1;
  renderApts();
}

// Hook events
document.getElementById('apt_today').onclick    = () => setDates('today');
document.getElementById('apt_tomorrow').onclick = () => setDates('tomorrow');
document.getElementById('apt_3d').onclick       = () => setDates('3d');
document.getElementById('apt_7d').onclick       = () => setDates('7d');
document.getElementById('apt_from').onchange    =
document.getElementById('apt_to').onchange      = () => { page = 1; renderApts(); };

document.addEventListener('DOMContentLoaded', () => {
  renderLowStock();
  // by default show all appointments today
  setDates('today');
});
</script>
