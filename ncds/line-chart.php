<?php
// line-chart.php

// ——————————————————————————————————
// 1) Load all BPM readings for the past year
// ——————————————————————————————————
session_start();
include '../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
    echo "<p class='text-danger'>Client ID missing.</p>";
    return;
}

$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
    SELECT date_debut, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id  = 5
       AND date_debut >= ?
     ORDER BY date_debut ASC
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $oneYearAgo);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$allReadings = [];
while (mysqli_stmt_fetch($stmt)) {
    $allReadings[] = [
        'time'  => date('Y-m-d H:i', strtotime($rTime)),
        'value' => (int)$rValue
    ];
}
mysqli_stmt_close($stmt);
?>
<div class="col-md-12 mb-4">
  <div class="row g-2 align-items-end">
    <input type="hidden" id="lc_client_id" value="<?= htmlspecialchars($client_id) ?>">

    <div class="col-auto">
      <label for="lc_from" class="form-label">From</label>
      <input type="date" id="lc_from" class="form-control"
             value="<?= date('Y-m-d', strtotime('-1 month')) ?>">
    </div>
    <div class="col-auto">
      <label for="lc_to" class="form-label">To</label>
      <input type="date" id="lc_to" class="form-control"
             value="<?= date('Y-m-d') ?>">
    </div>

    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="preset1m_chart">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="preset1y_chart">Last Year</button>
    </div>
  </div>
</div>

<div class="col-md-12">
  <div class="chart-section bg-white p-3 rounded shadow-sm">
    <canvas id="rateLineChart" height="200"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // ——————————————————————————————————
  // 2) Prep raw data & chart instance
  // ——————————————————————————————————
  const rawData = <?= json_encode($allReadings) ?>;

  // Create Chart.js with gradient fill
  const ctx = document.getElementById('rateLineChart').getContext('2d');
  const gradient = ctx.createLinearGradient(0, 0, 0, 200);
  gradient.addColorStop(0, 'rgba(231, 76, 60, 0.4)');
  gradient.addColorStop(1, 'rgba(231, 76, 60, 0)');

  const rateChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: [],
      datasets: [{
        label: 'Heart Rate (BPM)',
        data: [],
        fill: true,
        backgroundColor: gradient,
        borderColor: '#e74c3c',
        borderWidth: 2,
        tension: 0.4,
        pointRadius: 3,
        pointHoverRadius: 5
      }]
    },
    options: {
      responsive: true,
      interaction: {
        mode: 'index',
        intersect: false
      },
      plugins: {
        title: {
          display: true,
          text: 'Heart Rate'
        },
        tooltip: {
          callbacks: {
            label: ctx => ` ${ctx.parsed.y} BPM`
          }
        },
        legend: { display: false }
      },
      scales: {
        x: {
          type: 'time',
          time: { parser: 'YYYY-MM-DD HH:mm', tooltipFormat: 'll HH:mm' },
          title: { display: true, text: 'Date / Time' }
        },
        y: {
          suggestedMin: 50,
          suggestedMax: 160,
          title: { display: true, text: 'BPM' }
        }
      }
    }
  });

  // ——————————————————————————————————
  // 3) Filtering logic
  // ——————————————————————————————————
  function updateChart() {
    const from = new Date(document.getElementById('lc_from').value);
    const to   = new Date(document.getElementById('lc_to').value + 'T23:59:59');

    const filtered = rawData.filter(pt => {
      const d = new Date(pt.time.replace(' ', 'T'));
      return d >= from && d <= to;
    });

    rateChart.data.labels = filtered.map(pt => pt.time);
    rateChart.data.datasets[0].data = filtered.map(pt => pt.value);
    rateChart.options.plugins.title.text = 
      `Heart Rate: ${document.getElementById('lc_from').value} → ${document.getElementById('lc_to').value}`;

    rateChart.update();
  }

  // ——————————————————————————————————
  // 4) Wire up controls
  // ——————————————————————————————————
  document.getElementById('lc_from').addEventListener('change', updateChart);
  document.getElementById('lc_to').  addEventListener('change', updateChart);

  document.getElementById('preset1m_chart').addEventListener('click', () => {
    const today = new Date().toISOString().slice(0,10);
    const past  = new Date(Date.now() - 30*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('lc_from').value = past;
    document.getElementById('lc_to').value   = today;
    updateChart();
  });
  document.getElementById('preset1y_chart').addEventListener('click', () => {
    const today = new Date().toISOString().slice(0,10);
    const past  = new Date(Date.now() - 365*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('lc_from').value = past;
    document.getElementById('lc_to').value   = today;
    updateChart();
  });

  // initial draw
  updateChart();
</script>
