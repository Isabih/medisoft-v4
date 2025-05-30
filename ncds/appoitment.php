<?php
// appointment.php
session_start();
include '../link.php';

// Fetch all upcoming (status=1, not deleted) appointments for JS filtering
$res = mysqli_query($link, "
    SELECT client_id, comorbidity, `date`
      FROM appointement
     WHERE status = 1
       AND deleted = 0
");
$allApts = [];
while ($row = mysqli_fetch_assoc($res)) {
    $allApts[] = $row;
}
?>
<!-- Bootstrap & Iconify -->
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>

<style>
  .card-hover {
    transition: transform .3s ease, box-shadow .3s ease;
    cursor: pointer;
  }
  .card-hover:hover {
    transform: translateY(-6px);
    box-shadow: 0 0.75rem 1.5rem rgba(0,0,0,0.15);
  }
  .gradient-0 { background: linear-gradient(135deg,#6c757d,#5a6268); color:#fff; } /* All */
  .gradient-1 { background: linear-gradient(135deg,#4e73df,#224abe); color:#fff; }
  .gradient-2 { background: linear-gradient(135deg,#EA5E22,#EA5E22); color:#fff; }
  .gradient-3 { background: linear-gradient(135deg,#7D8586,#7D8586); color:#fff; }
  .gradient-4 { background: linear-gradient(135deg,#E80707,#E80707); color:#fff; }
  .icon-xl { font-size:2.25rem; }
  .w-20 { width:20%; }
</style>

<div class="container-fluid py-4">

  <!-- Month Filter -->
  <div class="d-flex align-items-center mb-4">
    <label for="monthFilter" class="me-2 fw-bold">Select Month:</label> &nbsp;&nbsp;
    <input type="month" id="monthFilter" class="form-control w-auto"
           value="<?= date('Y-m') ?>">
  </div>

  <!-- Top Summary Cards (5 cards) -->
  <div class="d-flex mb-5">
    <!-- All Appointments -->
    <div class="w-20 p-2">
      <div id="card-monthall" class="card gradient-0 card-hover h-100" data-comorbidity="all">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:calendar-multiple"></span>
          <div>
            <h6 class="mb-1 text-uppercase">All Appointments</h6>
            <h2 class="fw-bold mb-0">
              <span id="count-monthall">0</span>
            </h2>
            <small id="label-monthall">--</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Diabetes (comorbidity=2) -->
    <div class="w-20 p-2">
      <div id="card-diabetes" class="card gradient-1 card-hover h-100" data-comorbidity="2">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Diabetes</h6>
            <h2 class="fw-bold mb-0">
              <span id="count-diabetes">0</span>
            </h2>
            <small id="label-diabetes">--</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Hypertension (comorbidity=4) -->
    <div class="w-20 p-2">
      <div id="card-hypertension" class="card gradient-2 card-hover h-100" data-comorbidity="4">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:chart-area"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Hypertension</h6>
            <h2 class="fw-bold mb-0">
              <span id="count-hypertension">0</span>
            </h2>
            <small id="label-hypertension">--</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Asthma (comorbidity=1) -->
    <div class="w-20 p-2">
      <div id="card-asthma" class="card gradient-3 card-hover h-100" data-comorbidity="1">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:stethoscope"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Asthma</h6>
            <h2 class="fw-bold mb-0">
              <span id="count-asthma">0</span>
            </h2>
            <small id="label-asthma">--</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Heart Failure (comorbidity=3) -->
    <div class="w-20 p-2">
      <div id="card-heartfailure" class="card gradient-4 card-hover h-100" data-comorbidity="3">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-beat"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Heart Failure</h6>
            <h2 class="fw-bold mb-0">
              <span id="count-heartfailure">0</span>
            </h2>
            <small id="label-heartfailure">--</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content (Initially Hidden) -->
  <div id="mainContent" class="row" style="display:none; margin-top:20px;">
    <!-- form & table as before... -->
     <div class="col-12">
  <div class="card shadow">
    <div class="card-body">
      <h5 class="mb-4">Appointments</h5>
      <div class="table-responsive">
        <table class="table table-bordered" id="appointmentsTable">
          <thead class="table-light">
            <tr>
              <th>apppointment list</th>
              <th>Client ID</th>
              <th>Comorbidity</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

  </div>
</div>

<script>
// All appointments from PHP
const allApts = <?= json_encode($allApts) ?>;

// Utility: get YYYY-MM from input
function getFilterYM() {
  return document.getElementById('monthFilter').value; // "2025-05"
}

// Count distinct clients for a comorbidity or 'all'
function countFor(code, ym) {
  const [y,m] = ym.split('-').map(Number);
  const clients = new Set();
  allApts.forEach(a => {
    const dt = new Date(a.date);
    const monthMatch = dt.getFullYear() === y && dt.getMonth()+1 === m;
    if (!monthMatch) return;
    if (code === 'all' || a.comorbidity == code) {
      clients.add(a.client_id);
    }
  });
  return clients.size;
}

// Update all cards
function updateCounts() {
  const ym = getFilterYM();
  // First 'all'
  const allCnt = countFor('all', ym);
  document.getElementById('count-monthall').textContent = allCnt;
  document.getElementById('label-monthall').textContent =
    new Date(ym+'-01').toLocaleString('default',{month:'long',year:'numeric'});
  // Others
  [
    ['diabetes',     2],
    ['hypertension', 4],
    ['asthma',       1],
    ['heartfailure', 3],
  ].forEach(([key, code])=>{
    const cnt = countFor(code, ym);
    document.getElementById(`count-${key}`).textContent = cnt;
    document.getElementById(`label-${key}`).textContent =
      new Date(ym+'-01').toLocaleString('default',{month:'long',year:'numeric'});
  });
}

// Month filter change
document.getElementById('monthFilter').addEventListener('change', updateCounts);

// On load
updateCounts();
</script>
