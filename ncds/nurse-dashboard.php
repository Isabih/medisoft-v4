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

// 4) Next 5 Upcoming Appointments
$stmt = mysqli_prepare($link,
  "SELECT a.appointement, a.`date`, c.beneficiary
     FROM appointement a
     JOIN clients   c ON a.client_id = c.client_id
    WHERE a.`date` >= ?
      AND a.status = 1
      AND a.deleted = 0
    ORDER BY a.`date` ASC
    LIMIT 5"
);
mysqli_stmt_bind_param($stmt, 's', $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $chkType, $chkDate, $patientName);

$upcoming = [];
while (mysqli_stmt_fetch($stmt)) {
    $upcoming[] = [
      'name'    => $patientName,
      'checkup' => $chkType,
      'date'    => $chkDate,
      'drug'    => 'N/A'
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
          <!-- Pagination controls -->
          <nav>
            <ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul>
          </nav>
        </div>
        <ul id="lowStockList" class="list-group list-group-flush"></ul>
      </div>
    </div>

    <!-- Right: Appointments Table -->
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header bg-light">
          <span class="iconify me-2" data-icon="mdi:account-group-outline" data-inline="false"></span>
          Upcoming Appointments
        </div>
        <div class="table-responsive">
          <table class="table mb-0 align-middle">
            <thead class="table-light">
              <tr>
                <th>Name</th>
                <th>Checkup</th>
                <th>Date</th>
                <th>Drug</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($upcoming as $apt): ?>
                <tr>
                  <td><?= htmlspecialchars($apt['name'])    ?></td>
                  <td><?= htmlspecialchars($apt['checkup']) ?></td>
                  <td><?= htmlspecialchars($apt['date'])    ?></td>
                  <td><?= htmlspecialchars($apt['drug'])    ?></td>
                  <td><button class="btn btn-sm btn-primary">View</button></td>
                </tr>
              <?php endforeach; ?>
              <?php if(empty($upcoming)): ?>
                <tr>
                  <td colspan="5" class="text-center text-muted">No upcoming appointments</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Pass PHP array into JS
const lowProducts = <?= json_encode($lowProducts, JSON_NUMERIC_CHECK) ?>;

const itemsPerPage = 5;
let currentPage = 1;
const totalItems = lowProducts.length;
const totalPages = Math.ceil(totalItems / itemsPerPage);

function renderLowStock() {
  const listEl = document.getElementById('lowStockList');
  listEl.innerHTML = '';
  const start = (currentPage - 1) * itemsPerPage;
  const pageItems = lowProducts.slice(start, start + itemsPerPage);
  pageItems.forEach(p => {
    const li = document.createElement('li');
    li.className = 'list-group-item d-flex justify-content-between align-items-center';
    li.innerHTML = `
      ${p.description}
      <span class="badge bg-danger rounded-pill">${p.qtty}</span>
    `;
    listEl.appendChild(li);
  });
  renderPagination();
}

function renderPagination() {
  const pagEl = document.getElementById('lowStockPagination');
  pagEl.innerHTML = '';

  if (totalPages <= 1) {
    pagEl.style.display = 'none';
    return;
  }
  pagEl.style.display = 'flex';

  const prevLi = document.createElement('li');
  prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
  prevLi.innerHTML = `<a class="page-link" href="#" aria-label="Previous">&laquo;</a>`;
  prevLi.addEventListener('click', e => {
    e.preventDefault();
    if (currentPage > 1) {
      currentPage--;
      renderLowStock();
    }
  });
  pagEl.appendChild(prevLi);

  const nextLi = document.createElement('li');
  nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
  nextLi.innerHTML = `<a class="page-link" href="#" aria-label="Next">&raquo;</a>`;
  nextLi.addEventListener('click', e => {
    e.preventDefault();
    if (currentPage < totalPages) {
      currentPage++;
      renderLowStock();
    }
  });
  pagEl.appendChild(nextLi);
}

document.addEventListener('DOMContentLoaded', renderLowStock);
</script>
