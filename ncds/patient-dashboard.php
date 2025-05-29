<?php
// patient-dashboard.php
session_start();
include '../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo "<p class='text-danger'>Client ID missing.</p>";
  return;
}

// Helper to fetch last date for a given condition
function fetch_last_date($link, $client_id, $whereSql, $paramTypes = '', $params = []) {
    $sql = "SELECT `date` 
              FROM ncds 
             WHERE client_id = ? AND $whereSql 
          ORDER BY `date` DESC 
             LIMIT 1";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, 's' . $paramTypes, $client_id, ...$params);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $dt);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return $dt ? date('Y-m-d', strtotime($dt)) : 'N/A';
}

// 1) Last diabetes test date (type IS NOT NULL)
$lastDiabetes = fetch_last_date(
    $link, $client_id,
    "`type` IS NOT NULL AND `type` <> ''"
);

// 2) Last hypertension reading (vitael_id = 5)
$lastHypertension = fetch_last_date(
    $link, $client_id,
    "vitael_id = 5"
);

// 3) Last asthma reading (vitael_id = 10)
$lastAsthma = fetch_last_date(
    $link, $client_id,
    "vitael_id = 10"
);

// 4) Last heart failure reading (also vitael_id = 10)
$lastHeartFailure = fetch_last_date(
    $link, $client_id,
    "vitael_id = 10"
);
?>
<!-- patient-dashboard.php -->
<div class="row g-4 mb-5">
  <!-- Diabetes -->
  <div class="col-lg-3 col-md-6">
    <div class="card gradient-1 card-hover h-100">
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
  <!-- Hypertension -->
  <div class="col-lg-3 col-md-6">
    <div class="card gradient-2 card-hover h-100">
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
  <!-- Asthma -->
  <div class="col-lg-3 col-md-6">
    <div class="card gradient-3 card-hover h-100">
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
  <!-- Heart Failure -->
  <div class="col-lg-3 col-md-6">
    <div class="card gradient-4 card-hover h-100">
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

<div class="row g-4">
  <div class="col-md-4">
    <?php include './gauge-chart.php' ?>
  </div>
  <div class="col-md-8">
    <?php include './line-chart-pressure.php' ?>
  </div>
  <div class="col-md-8">
    <?php include './line-chart-bg.php' ?>
  </div>
</div>
