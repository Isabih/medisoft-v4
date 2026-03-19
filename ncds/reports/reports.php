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
// ----------------------
// Monthly NCD registrations
// ----------------------
$monthlyData = [];

$res = mysqli_query($link, "
  SELECT DATE_FORMAT(date_erollement, '%Y-%m') as month, COUNT(*) as total
  FROM ncds
  WHERE date_erollement IS NOT NULL
  GROUP BY month
  ORDER BY month ASC
");

while ($row = mysqli_fetch_assoc($res)) {
    $monthlyData[] = $row;
}

// ----------------------
// Top diseases (from appointments)
// ----------------------
$diseaseData = [];

$res = mysqli_query($link, "
  SELECT diagnosis, COUNT(*) as total
  FROM appointement
  WHERE diagnosis IS NOT NULL AND diagnosis != ''
  GROUP BY diagnosis
  ORDER BY total DESC
  LIMIT 5
");

while ($row = mysqli_fetch_assoc($res)) {
    $diseaseData[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <title>Dashboard - Home</title>
    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Optional font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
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
    <div class="container-fluid py-4">

        <div class="container">

            <!-- HEADER -->
            <?php
            require "../../php/reports-ncds-header.php";
            createHeaderDash('home', 'NCDs Dashboard', 'reports');
            ?>

            <!-- ===================== -->
            <!-- SUMMARY CARDS -->
            <!-- ===================== -->
            <div class="row g-4 mb-4">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body">

                        <div class="row g-3 align-items-end">

                            <div class="col-md-3">
                                <label class="form-label small text-muted">From</label>
                                <input type="date" id="global_from" class="form-control" value="<?= $today ?>">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small text-muted">To</label>
                                <input type="date" id="global_to" class="form-control" value="<?= $today ?>">
                            </div>

                            <div class="col-md-3">
                                <button class="btn btn-primary w-100" id="applyFilter">
                                    Apply Filter
                                </button>
                            </div>

                            <div class="col-md-3 text-end">
                                <small id="dateLabel" class="text-muted"></small>
                            </div>

                        </div>

                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <i class="bi bi-heart-pulse fs-4 text-primary"></i>
                            <h6 class="mt-2 text-muted">NCD Patients</h6>
                            <h3 class="fw-bold"><?= $ncdsCount ?></h3>
                            <small class="text-muted">Year <?= $currentYear ?></small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <i class="bi bi-calendar-check fs-4 text-success"></i>
                            <h6 class="mt-2 text-muted">Appointments Today</h6>
                            <h3 class="fw-bold"><?= $appointmentsToday ?></h3>
                            <small class="text-muted"><?= $today ?></small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <i class="bi bi-exclamation-circle fs-4 text-info"></i>
                            <h6 class="mt-2 text-muted">Missed Yesterday</h6>
                            <h3 class="fw-bold"><?= $missedYesterday ?></h3>
                            <small class="text-muted"><?= $yesterday ?></small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body">
                            <i class="bi bi-capsule fs-4 text-danger"></i>
                            <h6 class="mt-2 text-muted">Low Stock</h6>
                            <h3 class="fw-bold"><?= $lowCount ?></h3>
                            <small class="text-muted">Stock &lt; 300</small>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ===================== -->
            <!-- ANALYTICS -->
            <!-- ===================== -->
            <div class="row g-4 mb-4">

                <!-- Monthly -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white fw-semibold">
                            <i class="bi bi-graph-up me-2"></i>
                            Monthly Registrations
                        </div>
                        <div class="card-body">
                            <canvas id="monthlyChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Diseases -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white fw-semibold">
                            <i class="bi bi-virus me-2"></i>
                            Top Diseases
                        </div>
                        <div class="card-body">
                            <canvas id="diseaseChart"></canvas>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ===================== -->
            <!-- TOMORROW + SUMMARY -->
            <!-- ===================== -->
            <div class="row g-4 mb-4">

                <!-- Tomorrow -->
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-primary text-white">
                            <i class="bi bi-calendar-event me-2"></i>
                            Tomorrow Appointments (<?= count($tomorrowList) ?>)
                        </div>
                        <ul class="list-group list-group-flush">
                            <?php if ($tomorrowList): foreach ($tomorrowList as $t): ?>
                            <li class="list-group-item">
                                <strong><?= htmlspecialchars($t['name']) ?></strong>
                                <br>
                                <small class="text-muted"><?= htmlspecialchars($t['date']) ?></small>
                            </li>
                            <?php endforeach;
                            else: ?>
                            <li class="list-group-item text-muted">No appointments tomorrow</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- Status Summary -->
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white fw-semibold">
                            Status Summary
                        </div>
                        <div class="card-body">

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-success">Completed</span>
                                <strong id="completedCount">0</strong>
                            </div>

                            <div class="d-flex justify-content-between">
                                <span class="text-danger">Missed</span>
                                <strong id="missedCount">0</strong>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

            <!-- ===================== -->
            <!-- LOW STOCK + TABLE -->
            <!-- ===================== -->
            <div class="row g-4">

                <!-- Low Stock -->
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-box-seam me-2"></i>Low Stock</span>
                            <ul id="lowStockPagination" class="pagination pagination-sm mb-0"></ul>
                        </div>
                        <ul id="lowStockList" class="list-group list-group-flush"></ul>
                    </div>
                </div>

                <!-- Appointments -->
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0">
                        <div class="card-header">
                            <i class="bi bi-people me-2"></i>Appointments
                        </div>

                        <div class="card-body">

                            <!-- Filters -->
                            <div class="row g-2 mb-3">

                                <div class="col-auto">
                                    <button class="btn btn-outline-secondary btn-sm" id="apt_today">Today</button>
                                </div>

                                <div class="col-auto">
                                    <button class="btn btn-outline-secondary btn-sm" id="apt_tomorrow">Tomorrow</button>
                                </div>

                                <div class="col-auto">
                                    <button class="btn btn-outline-secondary btn-sm" id="apt_3d">Last 3 Days</button>
                                </div>

                                <div class="col-auto">
                                    <button class="btn btn-outline-secondary btn-sm" id="apt_7d">Last 7 Days</button>
                                </div>

                                <div class="col-auto ms-auto">
                                    <input type="date" id="apt_from" class="form-control form-control-sm"
                                        value="<?= $today ?>">
                                </div>

                                <div class="col-auto">
                                    <input type="date" id="apt_to" class="form-control form-control-sm"
                                        value="<?= $today ?>">
                                </div>

                            </div>

                            <!-- Table -->
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="upcomingBody"></tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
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
    /* ===============================
   📦 DATA FROM PHP
================================ */
    const lowProducts = <?= json_encode($lowProducts, JSON_NUMERIC_CHECK) ?>;
    const appointments = <?= json_encode($allAppointments) ?>;
    const monthlyData = <?= json_encode($monthlyData) ?>;
    const diseaseData = <?= json_encode($diseaseData) ?>;

    /* ===============================
       🧠 GLOBAL STATE
    ================================ */
    let lowPage = 1;
    let page = 1;
    const perPage = 5;
    const lowPerPage = 5;

    let chartMonthly, chartDisease;

    /* ===============================
       🦠 DISEASE MAP
    ================================ */
    const diseaseMap = {
        1: "Asthma",
        2: "Diabetes",
        3: "Heart Failure",
        4: "Hypertension"
    };

    /* ===============================
       📅 GLOBAL FILTER
    ================================ */
    function getGlobalRange() {
        const from = new Date(document.getElementById('global_from').value);
        const to = new Date(document.getElementById('global_to').value + 'T23:59:59');
        return {
            from,
            to
        };
    }

    /* ===============================
       📉 LOW STOCK
    ================================ */
    function renderLow() {
        const ul = document.getElementById('lowStockList');
        const pg = document.getElementById('lowStockPagination');

        const totalPages = Math.max(1, Math.ceil(lowProducts.length / lowPerPage));
        lowPage = Math.min(lowPage, totalPages);

        const start = (lowPage - 1) * lowPerPage;
        const data = lowProducts.slice(start, start + lowPerPage);

        ul.innerHTML = data.length ?
            data.map(p => `
            <li class="list-group-item d-flex justify-content-between">
                ${p.description}
                <span class="badge bg-danger">${p.qtty}</span>
            </li>
        `).join('') :
            `<li class="list-group-item text-muted">No low stock items</li>`;

        pg.innerHTML = `
        <li class="page-item ${lowPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#">«</a>
        </li>
        <li class="page-item disabled">
            <span class="page-link">${lowPage} / ${totalPages}</span>
        </li>
        <li class="page-item ${lowPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#">»</a>
        </li>
    `;

        const [prev, , next] = pg.querySelectorAll('li');

        prev.onclick = e => {
            e.preventDefault();
            if (lowPage > 1) lowPage--;
            renderLow();
        };

        next.onclick = e => {
            e.preventDefault();
            if (lowPage < totalPages) lowPage++;
            renderLow();
        };
    }

    /* ===============================
       📋 FILTERED APPOINTMENTS
    ================================ */
    function getFilteredAppointments() {
        const {
            from,
            to
        } = getGlobalRange();

        return appointments.filter(a => {
            const d = new Date(a.app_date);
            return d >= from && d <= to;
        });
    }

    /* ===============================
       📋 APPOINTMENTS TABLE
    ================================ */
    function renderApts() {
        const filtered = getFilteredAppointments();

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        page = Math.min(page, totalPages);

        const start = (page - 1) * perPage;
        const data = filtered.slice(start, start + perPage);

        const tbody = document.getElementById('upcomingBody');

        tbody.innerHTML = data.length ?
            data.map(a => `
            <tr>
                <td>${a.beneficiary}</td>
                <td>${a.app_date}</td>
                <td><button class="btn btn-sm btn-primary">View</button></td>
            </tr>
        `).join('') :
            `<tr><td colspan="3" class="text-center text-muted">
            No appointments for selected date(s)
        </td></tr>`;

        const pg = document.getElementById('upcomingPagination');

        pg.innerHTML = `
        <li class="page-item ${page === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#">«</a>
        </li>
        <li class="page-item disabled">
            <span class="page-link">${page} / ${totalPages}</span>
        </li>
        <li class="page-item ${page === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#">»</a>
        </li>
    `;

        const [prev, , next] = pg.querySelectorAll('li');

        prev.onclick = e => {
            e.preventDefault();
            if (page > 1) page--;
            renderApts();
        };

        next.onclick = e => {
            e.preventDefault();
            if (page < totalPages) page++;
            renderApts();
        };
    }

    /* ===============================
       📊 MONTHLY CHART (FILTERED)
    ================================ */
    function renderMonthlyChart() {
        const {
            from,
            to
        } = getGlobalRange();

        const filtered = monthlyData.filter(m => {
            const d = new Date(m.month + "-01");
            return d >= from && d <= to;
        });

        const labels = filtered.map(m => {
            const d = new Date(m.month + "-01");
            return d.toLocaleDateString('default', {
                month: 'short',
                year: 'numeric'
            });
        });

        const values = filtered.map(m => m.total);

        if (chartMonthly) chartMonthly.destroy();

        chartMonthly = new Chart(document.getElementById('monthlyChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Patients Registered',
                    data: values,
                    fill: true,
                    tension: 0.3
                }]
            }
        });
    }

    /* ===============================
       🦠 DISEASE CHART (FILTERED)
    ================================ */
    function renderDiseaseChart() {
        const filtered = getFilteredAppointments();

        const counts = {};

        filtered.forEach(a => {
            counts[a.diagnosis] = (counts[a.diagnosis] || 0) + 1;
        });

        const labels = Object.keys(counts).map(d =>
            diseaseMap[d] || d
        );

        const values = Object.values(counts);

        if (chartDisease) chartDisease.destroy();

        chartDisease = new Chart(document.getElementById('diseaseChart'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Cases',
                    data: values
                }]
            }
        });
    }

    /* ===============================
       📅 DATE LABEL
    ================================ */
    function updateDateLabel() {
        const from = document.getElementById('global_from').value;
        const to = document.getElementById('global_to').value;
        const label = document.getElementById('dateLabel');

        if (!label) return;

        if (from === to) {
            label.innerText = `Date: ${from}`;
        } else {
            label.innerText = `${from} → ${to}`;
        }
    }

    /* ===============================
       🔄 UPDATE DASHBOARD
    ================================ */
    function updateDashboard() {
        page = 1;

        renderApts();
        renderMonthlyChart();
        renderDiseaseChart();
        updateDateLabel();
    }

    /* ===============================
       🚀 INIT
    ================================ */
    document.addEventListener('DOMContentLoaded', () => {

        renderLow();
        updateDashboard();

        // Global filter button
        document.getElementById('applyFilter').onclick = updateDashboard;

    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>