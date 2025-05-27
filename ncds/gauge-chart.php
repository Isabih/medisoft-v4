<?php
	// ——————————————————————————————————
	// 1) Pull the latest BPM & history for this client
	// ——————————————————————————————————
	$client_id = isset($_GET['client_id']) ? trim($_GET['client_id']) : '';
	// prepare & execute: latest rate
	$stmt = mysqli_prepare($link,
	    "SELECT value, date_debut 
	       FROM ncds 
	      WHERE client_id = ? 
	        AND vitael_id  = 5 
	   ORDER BY date_debut DESC 
	      LIMIT 1"
	);
	mysqli_stmt_bind_param($stmt, 's', $client_id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_bind_result($stmt, $latestRate, $rateTime);
	mysqli_stmt_fetch($stmt);
	mysqli_stmt_close($stmt);

	// prepare & execute: full history
	$readings = [];
	$stmt = mysqli_prepare($link,
	    "SELECT date_debut, value 
	       FROM ncds 
	      WHERE client_id = ? 
	        AND vitael_id  = 5 
	   ORDER BY date_debut ASC"
	);
	mysqli_stmt_bind_param($stmt, 's', $client_id);
	mysqli_stmt_execute($stmt);
	mysqli_stmt_bind_result($stmt, $rTime, $rValue);
	while (mysqli_stmt_fetch($stmt)) {
	    $readings[] = [
	        'time'  => date('Y-m-d H:i', strtotime($rTime)),
	        'value' => (int)$rValue
	    ];
	}
	mysqli_stmt_close($stmt);
?>
<div class="col-md-6">
    <!-- Gauge Section -->
    <div class="gauge-section">
        <canvas id="gauge" width="300" height="150"></canvas>
        <div class="summary">
            <p><strong>Current BPM:</strong> <span id="currentBpm"><?= htmlspecialchars($latestRate ?? 0) ?></span></p>
            <p><strong>Status:</strong> <span id="bpmStatus">Loading…</span></p>
            <p><strong>Recorded:</strong> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($rateTime ?? 'now'))) ?></p>
        </div>
    </div>
</div>

<script>
	// ——————————————————————————————————
	// 2) Inject PHP data into JS & compute status
	// ——————————————————————————————————
	const bpm = <?= json_encode((int)($latestRate ?? 0)) ?>;
	const bpmReadings = <?= json_encode($readings) ?>;

	// Decide a status string
	const status = bpm < 100 
	  ? 'Normal – keep it steady' 
	  : bpm < 140 
	    ? 'Elevated – monitor closely' 
	    : 'High – seek immediate care';

	document.getElementById('bpmStatus').textContent = status;
	document.getElementById('currentBpm').textContent = bpm;

	// ——————————————————————————————————
	// 3) Draw the gauge
	// ——————————————————————————————————
	(function drawGauge() {
	  const canvas = document.getElementById('gauge');
	  const ctx    = canvas.getContext('2d');
	  const maxBPM = 200;
	  // background arc
	  ctx.beginPath();
	  ctx.arc(150,150,120, Math.PI, 2*Math.PI);
	  ctx.lineWidth = 20;
	  ctx.strokeStyle = "#eee";
	  ctx.stroke();
	  // colored arc
	  const angle = Math.PI + (bpm/maxBPM)*Math.PI;
	  ctx.beginPath();
	  ctx.arc(150,150,120, Math.PI, angle);
	  ctx.lineWidth = 20;
	  ctx.strokeStyle = bpm < 100 
	    ? "#2ecc71" 
	    : bpm < 140 
	      ? "#f1c40f" 
	      : "#e74c3c";
	  ctx.stroke();
	  // needle
	  const needleLen = 100;
	  const x = 150 + Math.cos(angle)*needleLen;
	  const y = 150 + Math.sin(angle)*needleLen;
	  ctx.beginPath();
	  ctx.moveTo(150,150);
	  ctx.lineTo(x,y);
	  ctx.lineWidth = 3;
	  ctx.strokeStyle = "#000";
	  ctx.stroke();
	  // center dot
	  ctx.beginPath();
	  ctx.arc(150,150,5, 0,2*Math.PI);
	  ctx.fillStyle="#000";
	  ctx.fill();
	})();
</script>
