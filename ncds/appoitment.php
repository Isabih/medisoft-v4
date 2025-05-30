<?php
// appointment.php
session_start();
include '../link.php';

// Determine current year & month
$curYear  = date('Y');
$curMonth = date('m');

// Helper to count distinct clients per comorbidity this month
function countClientsThisMonth($link, $comorbidity, $year, $month) {
    $stmt = mysqli_prepare($link, "
        SELECT COUNT(DISTINCT client_id)
          FROM appointement
         WHERE comorbidity = ?
           AND status = 1
           AND deleted = 0
           AND YEAR(`date`) = ?
           AND MONTH(`date`) = ?
    ");
    mysqli_stmt_bind_param($stmt, 'iii', $comorbidity, $year, $month);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $cnt);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return $cnt ?: 0;
}

// Comorbidity codes: asthma=1, diabetes=2, heart failure=3, hypertension=4
$asthmaCount      = countClientsThisMonth($link, 1, $curYear, $curMonth);
$diabetesCount    = countClientsThisMonth($link, 2, $curYear, $curMonth);
$hfCount          = countClientsThisMonth($link, 3, $curYear, $curMonth);
$hypertensionCount= countClientsThisMonth($link, 4, $curYear, $curMonth);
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
  .gradient-1 { background: linear-gradient(135deg,#4e73df,#224abe); color:#fff; }
  .gradient-2 { background: linear-gradient(135deg,#EA5E22,#EA5E22); color:#fff; }
  .gradient-3 { background: linear-gradient(135deg,#7D8586,#7D8586); color:#fff; }
  .gradient-4 { background: linear-gradient(135deg,#E80707,#E80707); color:#fff; }
  .icon-xl { font-size:2.25rem; }
</style>

<div class="container-fluid py-4">
  <!-- Top Summary Cards -->
  <div class="row g-4 mb-5">
    <!-- Diabetes (comorbidity=2) -->
    <div class="col-lg-3 col-md-6">
      <div id="card-diabetes" class="card gradient-1 card-hover h-100" data-target="diabetesForm">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Diabetes</h6>
            <h2 class="fw-bold mb-0"><?= $diabetesCount ?></h2>
            <h5 class="mb-0">people</h5>
            <small>This month</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Hypertension (comorbidity=4) -->
    <div class="col-lg-3 col-md-6">
      <div id="card-hypertension" class="card gradient-2 card-hover h-100" data-target="hypertensionForm">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:chart-area"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Hypertension</h6>
            <h2 class="fw-bold mb-0"><?= $hypertensionCount ?></h2>
            <h5 class="mb-0">people</h5>
            <small>This month</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Asthma (comorbidity=1) -->
    <div class="col-lg-3 col-md-6">
      <div id="card-asthma" class="card gradient-3 card-hover h-100" data-target="asthmaForm">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:stethoscope"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Asthma</h6>
            <h2 class="fw-bold mb-0"><?= $asthmaCount ?></h2>
            <h5 class="mb-0">people</h5>
            <small>This month</small>
          </div>
        </div>
      </div>
    </div>
    <!-- Heart Failure (comorbidity=3) -->
    <div class="col-lg-3 col-md-6">
      <div id="card-heartfailure" class="card gradient-4 card-hover h-100" data-target="heartfailureForm">
        <div class="card-body d-flex align-items-center">
          <span class="iconify icon-xl me-3" data-icon="mdi:heart-beat"></span>
          <div>
            <h6 class="mb-1 text-uppercase">Heart Failure</h6>
            <h2 class="fw-bold mb-0"><?= $hfCount ?></h2>
            <h5 class="mb-0">people</h5>
            <small>This month</small>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content (Initially Hidden) -->
  <div id="mainContent" class="row" style="display:none; margin-top:20px;">
    <!-- Left Side: Form -->
    <div class="col-md-5">
      <form class="d-flex" action="ncds/appointment.php" method="post" onsubmit="setTodayDate()">
        <input type="hidden" name="client_id" value="<?= htmlspecialchars($_GET['client_id'] ?? '') ?>">
        <input type="hidden" name="date"      value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">
        <input type="hidden" name="service"   value="10">
        <input type="hidden" name="today_date" id="today_date">

        <div class="mx-2">
          <label for="cormobidity" class="form-label"><b>Comorbidity</b></label>
          <select name="cormobidity" id="cormobidity" class="form-control" required>
            <option value="" disabled selected>Select</option>
            <option value="1">Asthma</option>
            <option value="2">Diabetes</option>
            <option value="3">Heart Failure</option>
            <option value="4">Hypertension</option>
          </select>
        </div>
        <div class="mx-2">
          <label for="app_date" class="form-label"><b>Appointment Date</b></label>
          <input type="date" name="app_date" id="app_date" class="form-control" required>
        </div>
        <div class="btn-group-vertical mx-3">
          <button type="submit" class="btn btn-success my-2">45 SMS</button>
          <button type="submit" class="btn btn-success my-2">6 last missed SMS</button>
          <button type="submit" class="btn btn-success my-2">2 more missed</button>
        </div>
      </form>
    </div>
    <!-- Right Side: Table -->
    <div class="col-md-7" style="overflow-y:auto; height:380px;">
      <h5 class="text-center mb-3"><b>Appointment List</b></h5>
      <table class="table table-striped table-bordered">
        <thead style="background-color:aliceblue;">
          <tr>
            <th>Clients</th>
            <th>Checkup</th>
            <th>Last Time</th>
            <th>Disease</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <!-- dynamic rows here -->
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
// Show form/table and set comorbidity
function showMainContent(code) {
  document.getElementById('mainContent').style.display = 'flex';
  document.getElementById('cormobidity').value = code;
  setTodayDate();
}

// Attach to cards
document.getElementById('card-diabetes')     .addEventListener('click', ()=>showMainContent(2));
document.getElementById('card-hypertension').addEventListener('click', ()=>showMainContent(4));
document.getElementById('card-asthma')       .addEventListener('click', ()=>showMainContent(1));
document.getElementById('card-heartfailure').addEventListener('click', ()=>showMainContent(3));

// set today's date in hidden input
function setTodayDate(){
  document.getElementById('today_date').value = new Date().toISOString().slice(0,10);
}
</script>
