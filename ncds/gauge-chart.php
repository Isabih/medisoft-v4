<?php
// gauge-chart.php

// session_start();
// include '../link.php'; // your mysqli connection

$client_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
if (!$client_id) {
    echo "<p class='text-danger'>Client ID missing.</p>";
    return;
}

// Today’s date
$today = date('Y-m-d');

// 1) Fetch today's latest BPM (vitael_id = 5)
$stmt = mysqli_prepare($link, "
    SELECT value, date 
      FROM ncds 
     WHERE client_id = ?
       AND vitael_id  = 5
       AND DATE(`date`) = ?
    ORDER BY `date` DESC 
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $today);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $latestRate, $rateTime);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!isset($latestRate)) {
    // No reading today; default to zero
    $latestRate = 0;
    $rateTime   = null;
}

// 2) (Optional) You can still load full history if needed, but we'll skip—gauge only shows today

?>
<div class="col-md-6">
  <!-- Gauge Section -->
  <div class="gauge-section">
    <canvas id="gauge" width="300" height="150"></canvas>
    <div class="summary">
      <p><strong>Current BPM:</strong> <span id="currentBpm"><?= htmlspecialchars($latestRate) ?></span></p>
      <p><strong>Status:</strong> <span id="bpmStatus">Loading…</span></p>
      <p><strong>Recorded:</strong> <?= $rateTime ? htmlspecialchars(date('Y-m-d H:i', strtotime($rateTime))) : 'No data' ?></p>
    </div>
  </div>
</div>

<script>
  // Inject PHP data into JS
  const bpm = <?= json_encode((int)$latestRate) ?>;

  // Compute status
  const status = bpm === 0
    ? 'No reading'
    : bpm < 100
      ? 'Normal – keep it steady'
      : bpm < 140
        ? 'Elevated – monitor closely'
        : 'High – seek immediate care';

  document.getElementById('currentBpm').textContent = bpm;
  document.getElementById('bpmStatus').textContent = status;

  // Draw the gauge
  (function drawGauge() {
    const canvas = document.getElementById('gauge');
    const ctx    = canvas.getContext('2d');
    const maxBPM = 200;

    // gray background arc
    ctx.beginPath();
    ctx.arc(150, 150, 120, Math.PI, 2 * Math.PI);
    ctx.lineWidth = 20;
    ctx.strokeStyle = "#eee";
    ctx.stroke();

    // colored arc proportional to bpm
    const angle = Math.PI + (bpm / maxBPM) * Math.PI;
    ctx.beginPath();
    ctx.arc(150, 150, 120, Math.PI, angle);
    ctx.lineWidth = 20;
    ctx.strokeStyle = bpm === 0
      ? "#ccc"
      : bpm < 100
        ? "#2ecc71"
        : bpm < 140
          ? "#f1c40f"
          : "#e74c3c";
    ctx.stroke();

    // needle
    const needleLen = 100;
    const x = 150 + Math.cos(angle) * needleLen;
    const y = 150 + Math.sin(angle) * needleLen;
    ctx.beginPath();
    ctx.moveTo(150, 150);
    ctx.lineTo(x, y);
    ctx.lineWidth = 3;
    ctx.strokeStyle = "#000";
    ctx.stroke();

    // center dot
    ctx.beginPath();
    ctx.arc(150, 150, 5, 0, 2 * Math.PI);
    ctx.fillStyle = "#000";
    ctx.fill();
  })();
</script>
