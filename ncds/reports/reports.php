<?php
include __DIR__ . '/../../link.php';

// Dates
$today     = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$tomorrow  = date('Y-m-d', strtotime('+1 day'));
$currentYear = date('Y');

// ----------------------
// Safe date function
// ----------------------
function safe_date($value)
{
  if (!is_string($value)) return null;
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return null;
  $dt = DateTime::createFromFormat('Y-m-d', $value);
  return $dt ? $dt->format('Y-m-d') : null;
}

$from = safe_date($_GET['from'] ?? '');
$to   = safe_date($_GET['to'] ?? '');

// Swap if reversed
if ($from && $to && $from > $to) {
  [$from, $to] = [$to, $from];
}

// ----------------------
// NCDs count
// ----------------------
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(DISTINCT client_id)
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

// ----------------------
// Appointments Today
// ----------------------
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
     FROM appointement
     WHERE app_date BETWEEN ? AND ?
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

// ----------------------
// Missed Yesterday
// ----------------------
if ($from && $to) {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
     FROM appointement
     WHERE app_date BETWEEN ? AND ?
       AND status = 2 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 'ss', $from, $to);
} else {
  $stmt = mysqli_prepare(
    $link,
    "SELECT COUNT(*)
     FROM appointement
     WHERE app_date = ?
       AND status = 2 AND deleted = 0"
  );
  mysqli_stmt_bind_param($stmt, 's', $yesterday);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $missedYesterday);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// ----------------------
// Tomorrow Appointments
// ----------------------
$tomorrowList = [];
$tomorrowAllowed = true;

if ($from && $to && ($tomorrow < $from || $tomorrow > $to)) {
  $tomorrowAllowed = false;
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
  mysqli_stmt_bind_result($stmt, $cid, $diag, $date, $name);

  while (mysqli_stmt_fetch($stmt)) {
    $tomorrowList[] = compact('cid', 'diag', 'date', 'name');
  }
  mysqli_stmt_close($stmt);
}

// ----------------------
// All Appointments
// ----------------------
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
  $res = mysqli_stmt_get_result($stmt);

  while ($row = mysqli_fetch_assoc($res)) {
    $allAppointments[] = $row;
  }
  mysqli_stmt_close($stmt);
} else {
  $res = mysqli_query(
    $link,
    "SELECT a.client_id, a.diagnosis, a.app_date, p.beneficiary
     FROM appointement a
     JOIN patients p ON a.client_id = p.patient_id
     WHERE a.status = 1 AND a.deleted = 0
     ORDER BY a.app_date ASC"
  );
  while ($row = mysqli_fetch_assoc($res)) {
    $allAppointments[] = $row;
  }
}

// ----------------------
// Low Stock
// ----------------------
$res = mysqli_query(
  $link,
  "SELECT description, qtty
   FROM products
   WHERE qtty < 300 AND ncds != '0'
   ORDER BY qtty ASC"
);

$lowProducts = [];
while ($p = mysqli_fetch_assoc($res)) {
  $lowProducts[] = $p;
}

$lowCount = count($lowProducts);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>NCDs Dashboard</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
    body {
        background: #f5f7fb;
    }

    .card {
        border-radius: 12px;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        transition: 0.3s;
    }
    </style>
</head>

<body>

    <div class="container py-4">

        <!-- HEADER -->
        <div class="d-flex justify-content-between mb-3">
            <h3>NCDs Dashboard</h3>
            <span><?= ($from && $to) ? "$from → $to" : "Today" ?></span>
        </div>

        <!-- FILTER -->
        <div class="card mb-4">
            <div class="card-body row g-3">

                <div class="col-md-3">
                    <input type="date" id="fromDate" class="form-control" value="<?= $today ?>">
                </div>

                <div class="col-md-3">
                    <input type="date" id="toDate" class="form-control" value="<?= $today ?>">
                </div>

                <div class="col-md-6">
                    <input type="text" id="searchInput" class="form-control" placeholder="Search patient...">
                </div>

            </div>
        </div>

        <!-- CARDS -->
        <div class="row g-3 mb-4">

            <div class="col-md-3">
                <div class="card bg-primary text-white stat-card">
                    <div class="card-body">
                        <h6>NCD Patients</h6>
                        <h3><?= $ncdsCount ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-success text-white stat-card">
                    <div class="card-body">
                        <h6>Appointments</h6>
                        <h3><?= $appointmentsToday ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-info text-white stat-card">
                    <div class="card-body">
                        <h6>Missed</h6>
                        <h3><?= $missedYesterday ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card bg-danger text-white stat-card">
                    <div class="card-body">
                        <h6>Low Stock</h6>
                        <h3><?= $lowCount ?></h3>
                    </div>
                </div>
            </div>

        </div>

        <!-- CHARTS -->
        <div class="row g-4 mb-4">

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Appointments Trend</div>
                    <div class="card-body">
                        <canvas id="appointmentsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Patients Registered</div>
                    <div class="card-body">
                        <canvas id="patientsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">Missed vs Completed</div>
                    <div class="card-body">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

        </div>

        <!-- TABLE -->
        <div class="card">
            <div class="card-header">Appointments</div>

            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="appointmentsBody"></tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- DATA FROM PHP -->
    <script>
    const appointments = <?= json_encode($allAppointments) ?>;
    </script>

    <!-- JS LOGIC -->
    <script>
    let chart1, chart2, chart3;

    // FILTER
    function getFilteredData() {
        const from = new Date(document.getElementById('fromDate').value);
        const to = new Date(document.getElementById('toDate').value + 'T23:59:59');
        const keyword = document.getElementById('searchInput').value.toLowerCase();

        return appointments.filter(a => {
            const d = new Date(a.app_date);
            return d >= from && d <= to &&
                a.beneficiary.toLowerCase().includes(keyword);
        });
    }

    // STATUS COLORS
    function getStatusBadge(status) {
        if (status == 1) return `<span class="badge bg-success">Completed</span>`;
        if (status == 2) return `<span class="badge bg-danger">Missed</span>`;
        return `<span class="badge bg-secondary">Pending</span>`;
    }

    // TABLE
    function renderTable(data) {
        const tbody = document.getElementById('appointmentsBody');
        tbody.innerHTML = '';

        if (!data.length) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center">No data</td></tr>`;
            return;
        }

        data.forEach(a => {
            tbody.innerHTML += `
      <tr>
        <td>${a.beneficiary}</td>
        <td>${a.app_date}</td>
        <td>${getStatusBadge(a.status)}</td>
      </tr>
    `;
        });
    }

    // CHARTS
    function renderCharts(data) {

        // Trend
        const counts = {};
        data.forEach(a => {
            counts[a.app_date] = (counts[a.app_date] || 0) + 1;
        });

        const labels = Object.keys(counts).sort();
        const values = labels.map(d => counts[d]);

        if (chart1) chart1.destroy();
        chart1 = new Chart(document.getElementById('appointmentsChart'), {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Appointments',
                    data: values
                }]
            }
        });

        // Patients
        if (chart2) chart2.destroy();
        chart2 = new Chart(document.getElementById('patientsChart'), {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Patients',
                    data: values
                }]
            }
        });

        // Status
        let completed = 0,
            missed = 0;
        data.forEach(a => {
            if (a.status == 1) completed++;
            if (a.status == 2) missed++;
        });

        if (chart3) chart3.destroy();
        chart3 = new Chart(document.getElementById('statusChart'), {
            type: 'pie',
            data: {
                labels: ['Completed', 'Missed'],
                datasets: [{
                    data: [completed, missed]
                }]
            }
        });
    }

    // UPDATE
    function updateDashboard() {
        const data = getFilteredData();
        renderTable(data);
        renderCharts(data);
    }

    // EVENTS
    document.getElementById('fromDate').addEventListener('change', updateDashboard);
    document.getElementById('toDate').addEventListener('change', updateDashboard);
    document.getElementById('searchInput').addEventListener('input', updateDashboard);

    // INIT
    document.addEventListener('DOMContentLoaded', updateDashboard);
    </script>

</body>

</html>