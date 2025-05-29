<?php
// nurse-dashboard.php
session_start();
include '../link.php'; // your mysqli connection

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// 1) Unique NCDs clients count
$res = mysqli_query($link,
  "SELECT COUNT(DISTINCT client_id) AS cnt 
     FROM ncds"
);
$row = mysqli_fetch_assoc($res);
$ncdsCount   = $row['cnt'] ?? 0;
$currentYear = date('Y');

// 2) Appointments Today
$stmt = mysqli_prepare($link,
  "SELECT COUNT(*) 
     FROM appointement 
    WHERE `date` = ? 
      AND status = 1 
      AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $appointmentsToday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 3) Missed Yesterday
$stmt = mysqli_prepare($link,
  "SELECT COUNT(*) 
     FROM appointement 
    WHERE `date` = ? 
      AND status = 2 
      AND deleted = 0"
);
mysqli_stmt_bind_param($stmt, 's', $yesterday);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 4) All Upcoming Appointments (for client-side filter & pagination)
$stmt = mysqli_prepare($link,
  "SELECT a.appointement, a.`date`, c.beneficiary
     FROM appointement a
     JOIN clients   c ON a.client_id = c.client_id
    WHERE a.`date` >= ?
      AND a.status = 1
      AND a.deleted = 0
    ORDER BY a.`date` ASC"
);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $chkType, $chkDate, $patientName);

$upcoming = [];
while (mysqli_stmt_fetch($stmt)) {
    $upcoming[] = [
      'name'    => $patientName,
      'checkup' => $chkType,
      'date'    => $chkDate
    ];
}
mysqli_stmt_close($stmt);

// 5) Products low in stock (<300)
$res = mysqli_query($link,
  "SELECT description, qtty 
     FROM products 
    WHERE qtty < 300
    ORDER BY qtty ASC"
);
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
  .card-hover {
    transition: transform .3s ease, box-shadow .3s ease;
  }
  .card-hover:hover {
    transform: translateY(-6px);
    box-shadow: 0 0.75rem 1.5rem rgba(0,0,0,0.15);
  }
  .gradient-1 { background: linear-gradient(135deg, #4e73df, #224abe); color: #fff; }
  .gradient-2 { background: linear-gradient(135deg, #1cc88a, #17a673); color: #fff; }
  .gradient-3 { background: linear-gradient(135deg, #36b9cc, #2c9faf); color: #fff; }
  .gradient-4 { background: linear-gradient(135deg, #e74c3c, #c0392b); color: #fff; }
  .icon-xl { font-size: 2.25rem; }
</style>

<div class="container-fluid py-4">
  <!-- Top Summary Cards -->
  <div class="row g-4 mb-5">
    <!-- NCDs unique clients -->
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-1 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse" data-inline="false"></span>
          <div>
            <h6 class="mb-1">NCDs Patients</h6>
            <h2 class="fw-bold mb-0"><?= $ncdsCount ?></h2>
            <small>Year <?= $currentYear ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Appointments today -->
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-2 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:calendar-check" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Appointments Today</h6>
            <h2 class="fw-bold mb-0"><?= $appointmentsToday ?></h2>
            <small><?= $today ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Missed yesterday -->
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-3 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:alert-circle-outline" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Missed Yesterday</h6>
            <h2 class="fw-bold mb-0"><?= $missedYesterday ?></h2>
            <small><?= $yesterday ?></small>
          </div>
        </div>
      </div>
    </div>
    <!-- Drug shortage -->
    <div class="col-lg-3 col-md-6">
      <div class="card gradient-4 card-hover h-100">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:pill-box" data-inline="false"></span>
          <div>
            <h6 class="mb-1">Drug Shortage</h6>
            <h2 class="fw-bold mb-0"><?= $lowCount ?> Items</h2>
            <small>Stock &lt; 300</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="row g-4">
    <!-- Left: Drugs Low in Stock with live pagination -->
    <div class="col-lg-4">
      <div class="card h-100 shadow-sm">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
          <div>
            <span class="iconify me-2" data-icon="mdi:medicine-box-outline" data-inline="false"></span>
            Drugs Low in Stock
          </div>
          <nav>
            <ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul>
          </nav>
        </div>
        <ul id="lowStockList" class="list-group list-group-flush"></ul>
      </div>
    </div>

    <!-- Right: Appointments Table with live filter & pagination -->
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header bg-light">
          <span class="iconify me-2" data-icon="mdi:account-group-outline" data-inline="false"></span>
          Upcoming Appointments
        </div>
        <div class="card-body">
          <div class="row g-2 mb-3">
            <div class="col-auto">
              <input type="date" id="apt_from" class="form-control" value="<?= $today ?>">
            </div>
            <div class="col-auto">
              <input type="date" id="apt_to" class="form-control" value="<?= $today ?>">
            </div>
            <div class="col-auto">
              <button class="btn btn-outline-secondary" id="apt_preset_week">Last 7d</button>
              <button class="btn btn-outline-secondary" id="apt_preset_month">Last 30d</button>
            </div>
          </div>
          <div class="table-responsive">
            <table class="table mb-0 align-middle">
              <thead class="table-light">
                <tr>
                  <th>Name</th>
                  <th>Checkup</th>
                  <th>Date</th>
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

<script>
// Data from PHP
const lowProducts = <?= json_encode($lowProducts, JSON_NUMERIC_CHECK) ?>;
const upcomingList = <?= json_encode($upcoming) ?>;

// Low stock pagination
const lowItemsPerPage = 5;
let lowPage = 1;
const lowTotalPages = Math.ceil(lowProducts.length / lowItemsPerPage);
function renderLowStock() {
  const listEl = document.getElementById('lowStockList');
  listEl.innerHTML = '';
  const start = (lowPage - 1) * lowItemsPerPage;
  lowProducts.slice(start, start + lowItemsPerPage).forEach(p => {
    const li = document.createElement('li');
    li.className = 'list-group-item d-flex justify-content-between align-items-center';
    li.innerHTML = `${p.description}<span class="badge bg-danger rounded-pill">${p.qtty}</span>`;
    listEl.appendChild(li);
  });
  const pagEl = document.getElementById('lowStockPagination');
  pagEl.innerHTML = '';
  if (lowTotalPages < 2) return;
  ['prev','next'].forEach(dir => {
    const li = document.createElement('li');
    li.className = 'page-item ' +
      ((dir==='prev' && lowPage===1)||(dir==='next'&&lowPage===lowTotalPages) ? 'disabled':'' );
    li.innerHTML = `<a class="page-link" href="#">${dir==='prev'?'«':'»'}</a>`;
    li.onclick = e => {
      e.preventDefault();
      lowPage += dir==='prev'?-1:1;
      lowPage = Math.min(Math.max(lowPage,1),lowTotalPages);
      renderLowStock();
    };
    pagEl.appendChild(li);
  });
}

// Upcoming filter & pagination
const aptItemsPerPage = 5;
let aptPage = 1;
function filterUpcoming() {
  const from = new Date(document.getElementById('apt_from').value);
  const to   = new Date(document.getElementById('apt_to').value + 'T23:59:59');
  return upcomingList.filter(a => {
    const d = new Date(a.date);
    return d>=from && d<=to;
  });
}
function renderUpcoming() {
  const filtered = filterUpcoming();
  const totalPages = Math.ceil(filtered.length/aptItemsPerPage) || 1;
  aptPage = Math.min(aptPage, totalPages);
  const start = (aptPage-1)*aptItemsPerPage;
  const slice = filtered.slice(start, start+aptItemsPerPage);

  const body = document.getElementById('upcomingBody');
  body.innerHTML = '';
  slice.forEach(a => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${a.name}</td>
      <td>${a.checkup}</td>
      <td>${a.date}</td>
      <td><button class="btn btn-sm btn-primary">View</button></td>
    `;
    body.appendChild(tr);
  });
  // pagination
  const pag = document.getElementById('upcomingPagination');
  pag.innerHTML = '';
  ['prev','next'].forEach(dir => {
    const li = document.createElement('li');
    li.className = 'page-item ' +
      ((dir==='prev' && aptPage===1)||(dir==='next'&&aptPage===totalPages)?'disabled':'');
    li.innerHTML = `<a class="page-link" href="#">${dir==='prev'?'«':'»'}</a>`;
    li.onclick = e => {
      e.preventDefault();
      aptPage += dir==='prev'?-1:1;
      aptPage = Math.min(Math.max(aptPage,1),totalPages);
      renderUpcoming();
    };
    pag.appendChild(li);
  });
}

// Presets & listeners
document.getElementById('apt_preset_week').onclick = () => {
  const today = new Date();
  const past  = new Date(Date.now() - 7*24*3600*1000);
  document.getElementById('apt_from').value = past.toISOString().slice(0,10);
  document.getElementById('apt_to').value   = today.toISOString().slice(0,10);
  aptPage = 1; renderUpcoming();
};
document.getElementById('apt_preset_month').onclick = () => {
  const today = new Date();
  const past  = new Date(Date.now() - 30*24*3600*1000);
  document.getElementById('apt_from').value = past.toISOString().slice(0,10);
  document.getElementById('apt_to').value   = today.toISOString().slice(0,10);
  aptPage = 1; renderUpcoming();
};
document.getElementById('apt_from').onchange =
document.getElementById('apt_to').onchange = () => { aptPage=1; renderUpcoming(); };

document.addEventListener('DOMContentLoaded', () => {
  renderLowStock();
  renderUpcoming();
});
</script>
