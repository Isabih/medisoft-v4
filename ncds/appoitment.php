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
    }

    .card-hover:hover {
        transform: translateY(-6px);
        box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.15);
    }

    .gradient-1 {
        background: linear-gradient(135deg, #4e73df, #224abe);
        color: #fff;
    }

    .gradient-2 {
        background: linear-gradient(135deg, #EA5E22FF, #EA5E22FF);
        color: #fff;
    }

    .gradient-3 {
        background: linear-gradient(135deg, #7D8586FF, #7D8586FF);
        color: #fff;
    }

    .gradient-4 {
        background: linear-gradient(135deg, #E80707FF, #E80707FF);
        color: #fff;
    }

    .icon-xl {
        font-size: 2.25rem;
    }
</style>

<div class="container-fluid py-4">
    <!-- Top Summary Cards -->
    <div class="row g-4 mb-5">
        <div class="col-lg-3 col-md-6">
            <div class="card gradient-1 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse" data-inline="false"></span>
                    <div>
                        <h6 class="mb-1">diabetes</h6>
                        <h2 class="fw-bold mb-0">24</h2>
                        <h5>people</h5>
                        <!-- <small>Year 2025</small> -->
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card gradient-2 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class='fas fa-chart-area' style='font-size:48px'></span>&nbsp;
                    <div>
                        <h6 class="mb-1">hypertansion</h6>
                        <h2 class="fw-bold mb-0">32</h2>
                        <h5>people</h5>
                        <!-- <small><?= date('Y-m-d') ?></small> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card gradient-3 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="fa fa-stethoscope" data-icon="mdi:pill" data-inline="false" style="font-size:45px;"></span>&nbsp;
                    <div>
                        <h6 class="mb-1">asthma</h6>
                        <h2 class="fw-bold mb-0">5 people</h2>
                        <h5>people</h5>
                        <!-- <small>Appointments</small> -->
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="card gradient-4 card-hover h-100">
                <div class="card-body d-flex align-items-center">
                    <span class="fa fa-heartbeat" data-icon="mdi:heart-pulse" data-inline="false" style="font-size:45px;"></span>
                    <div>
                        <h7 class="mb-1">heart failure</h7>
                        <h2 class="fw-bold mb-0">20</h2>
                        <h5>people</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Asthma (comorbidity=1) -->
    <div class="col-lg-3 col-md-6">
      <div id="card-asthma" class="card gradient-3 card-hover h-100" data-comorbidity="1">
        <div class="card-body d-flex align-items-center">
          <span class="fa fa-stethoscope" data-icon="mdi:pill" data-inline="false" style="font-size:45px;"></span>&nbsp;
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
    <div class="col-lg-3 col-md-6">
      <div id="card-heartfailure" class="card gradient-4 card-hover h-100" data-comorbidity="3">
        <div class="card-body d-flex align-items-center">
          <span class="fa fa-heartbeat" data-icon="mdi:heart-pulse" data-inline="false" style="font-size:45px;"></span>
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
  </div>
</div>

<script>
// All appointments from PHP
const allApts = <?= json_encode($allApts) ?>;

// Utility: get YYYY-MM from input
function getFilterYM() {
  return document.getElementById('monthFilter').value; // "2025-05"
}

// Count distinct clients per comorbidity for a given YYYY-MM
function countFor(comorbidity, ym) {
  const [y,m] = ym.split('-').map(Number);
  const clients = new Set();
  allApts.forEach(a => {
    const dt = new Date(a.date);
    if (a.comorbidity == comorbidity
        && dt.getFullYear() === y
        && dt.getMonth()+1 === m) {
      clients.add(a.client_id);
    }
  });
  return clients.size;
}

// Update all cards
function updateCounts() {
  const ym = getFilterYM();
  [
    ['diabetes',     2],
    ['hypertension', 4],
    ['asthma',       1],
    ['heartfailure', 3],
  ].forEach(([key, code])=>{
    const cnt = countFor(code, ym);
    document.getElementById(`count-${key}`).textContent = cnt;
    const label = document.getElementById(`label-${key}`);
    const [year,month] = ym.split('-');
    const date = new Date(year, month-1);
    label.textContent = date.toLocaleString('default',{month:'long',year:'numeric'});
  });
}

// Month filter change
document.getElementById('monthFilter').addEventListener('change', updateCounts);

// On load
updateCounts();
</script>
