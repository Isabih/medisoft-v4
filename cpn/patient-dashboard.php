<?php
// patient-dashboard.php
session_start();
include __DIR__ . '/../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo "<p class='text-danger'>Client ID missing.</p>";
  return;
}

// Helper to fetch last date for a given condition
function fetch_last_date($link, $client_id, $whereSql, $paramTypes = '', $params = [])
{
  $sql = "SELECT `date` FROM ncds WHERE client_id = ? AND $whereSql ORDER BY `date` DESC LIMIT 1";
  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, 's' . $paramTypes, $client_id, ...$params);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $dt);
  mysqli_stmt_fetch($stmt);
  mysqli_stmt_close($stmt);
  return $dt ? date('Y-m-d', strtotime($dt)) : 'N/A';
}

$lastDiabetes     = fetch_last_date($link, $client_id, "`type` IS NOT NULL AND `type`<>''");
$lastHypertension = fetch_last_date($link, $client_id, "vitael_id = 5");
$lastAsthma       = fetch_last_date($link, $client_id, "vitael_id = 10");
$lastHeartFailure = fetch_last_date($link, $client_id, "vitael_id = 10");
?>
<link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
<script src="https://code.iconify.design/2/2.2.1/iconify.min.js"></script>
<style>
  .card-hover {
    transition: transform .3s, box-shadow .3s;
    cursor: pointer;
  }

  .card-hover:hover {
    transform: translateY(-6px);
    box-shadow: 0 .75rem 1.5rem rgba(0, 0, 0, .15);
  }

  .card-active {
    box-shadow: 0 0 0 .25rem rgba(13, 110, 253, .5);
  }

  .chart-container {
    display: none;
  }

  .chart-container.active {
    display: block;
  }
</style>

<div class="row g-4 mb-5">
  <!-- Diabetes Card -->
  <div class="col-lg-3 col-md-6">
    <div id="card-diabetes" class="card gradient-1 card-hover card-active h-100" data-target="bg-chart">
      <div class="card-body d-flex align-items-center">
        <span class="iconify icon-xl me-3" data-icon="mdi:diabetes"></span>
        <div>
          <h6 class="mb-1 text-uppercase">Diabetes</h6>
          <h4 class="fw-bold mb-0"><?= htmlspecialchars($lastDiabetes) ?></h4>
          <small class="text-muted">Last tested</small>
        </div>
      </div>
    </div>
  </div>
  <!-- Hypertension Card -->
  <div class="col-lg-3 col-md-6">
    <div id="card-hypertension" class="card gradient-2 card-hover h-100" data-target="pressure-chart">
      <div class="card-body d-flex align-items-center">
        <span class="iconify icon-xl me-3" data-icon="mdi:heart-pulse"></span>
        <div>
          <h6 class="mb-1 text-uppercase">Hypertension</h6>
          <h4 class="fw-bold mb-0"><?= htmlspecialchars($lastHypertension) ?></h4>
          <small class="text-muted">Last reading</small>
        </div>
      </div>
    </div>
  </div>
  <!-- Asthma Card -->
  <div class="col-lg-3 col-md-6">
    <div id="card-asthma" class="card gradient-3 card-hover h-100" data-target="asthma">
      <div class="card-body d-flex align-items-center">
        <span class="iconify icon-xl me-3" data-icon="mdi:stethoscope"></span>
        <div>
          <h6 class="mb-1 text-uppercase">Asthma</h6>
          <h4 class="fw-bold mb-0"><?= htmlspecialchars($lastAsthma) ?></h4>
          <small class="text-muted">Last reading</small>
        </div>
      </div>
    </div>
  </div>
  <!-- Heart Failure Card -->
  <div class="col-lg-3 col-md-6">
    <div id="card-heartfailure" class="card gradient-4 card-hover h-100" data-target="heartfailure">
      <div class="card-body d-flex align-items-center">
        <span class="iconify icon-xl me-3" data-icon="mdi:heart-flash"></span>
        <div>
          <h6 class="mb-1 text-uppercase">Heart Failure</h6>
          <h4 class="fw-bold mb-0"><?= htmlspecialchars($lastHeartFailure) ?></h4>
          <small class="text-muted">Last reading</small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Chart Containers -->
<div id="bg-chart" class="chart-container active">
  <?php include __DIR__ . '/./line-chart-bg.php'; ?>
</div>
<div id="pressure-chart" class="chart-container">
  <?php include __DIR__ . '/./line-chart-pressure.php'; ?>
</div>
<div id="asthma" class="chart-container">
  <?php include __DIR__ . '/./line-chart-asthma.php'; ?>
</div>
<div id="heartfailure" class="chart-container">
  <?php include __DIR__ . '/./line-chart-hf.php'; ?>
</div>

<script>
  // Handle card clicks
  document.querySelectorAll('.card-hover').forEach(card => {
    card.addEventListener('click', () => {
      // cards
      document.querySelectorAll('.card-hover').forEach(c => c.classList.remove('card-active'));
      card.classList.add('card-active');
      // containers
      const target = card.dataset.target;
      document.querySelectorAll('.chart-container').forEach(c => {
        c.classList.toggle('active', c.id === target);
      });
    });
  });
</script>