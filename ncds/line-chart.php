<?php
// line-chart.php

session_start();
include '../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
    echo "<p class='text-danger'>Client ID missing.</p>";
    return;
}

// Pull a full year’s worth of BPM readings
$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
    SELECT date, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id  = 5
       AND date >= ?
     ORDER BY date ASC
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
  <div class="chart-section bg-white p-4 rounded shadow-sm">
    <div class="chart-responsive" style="position: relative; height:400px;">
      <canvas id="rateLineChart"></canvas>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // Raw data loaded once
  const rawData = <?= json_encode($allReadings, JSON_NUMERIC_CHECK) ?>;

  // Define a shadow plugin for Chart.js
  const shadowPlugin = {
    id: 'shadow',
    beforeDatasetDraw(chart, args, options) {
      const {ctx} = chart;
      ctx.save();
      ctx.shadowColor = options.color;
      ctx.shadowBlur = options.blur;
      ctx.shadowOffsetX = options.offsetX;
      ctx.shadowOffsetY = options.offsetY;
    },
    afterDatasetDraw(chart) {
      chart.ctx.restore();
    }
  };
  Chart.register(shadowPlugin);

  // Create chart context
  const ctx = document.getElementById('rateLineChart').getContext('2d');

  // Create gradient fill
  const gradient = ctx.createLinearGradient(0, 0, 0, 400);
  gradient.addColorStop(0, 'rgba(46, 204, 113, 0.4)');
  gradient.addColorStop(1, 'rgba(46, 204, 113, 0)');

  // Instantiate Chart
  const rateChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: [],
      datasets: [{
        label: 'Heart Rate (BPM)',
        data: [],
        fill: true,
        backgroundColor: gradient,
        borderColor: '#2ecc71',
        borderWidth: 3,
        tension: 0.3,
        pointRadius: 5,
        pointHoverRadius: 7,
        pointBackgroundColor: '#ffffff',
        pointBorderColor: '#2ecc71',
        pointBorderWidth: 2
      }]
    },
    plugins: [shadowPlugin],
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      animation: {
        tension: {
          duration: 800,
          easing: 'easeOutQuart',
          from: 0.4,
          to: 0.3
        }
      },
      plugins: {
        shadow: {
          color: 'rgba(0,0,0,0.2)',
          blur: 20,
          offsetX: 0,
          offsetY: 8
        },
        title: {
          display: true,
          text: 'Heart Rate',
          font: { size: 18, weight: 'bold' }
        },
        tooltip: {
          backgroundColor: 'rgba(0, 0, 0, 0.7)',
          titleFont: { size: 14, weight: 'bold' },
          bodyFont: { size: 12 },
          callbacks: {
            label: context => ` ${context.parsed.y} BPM at ${context.label}`
          }
        },
        legend: { display: false }
      },
      scales: {
        x: {
          type: 'category',
          title: {
            display: true,
            text: 'Date / Time',
            font: { size: 14 }
          },
          ticks: { maxRotation: 45, minRotation: 45, autoSkip: true },
          grid: { color: 'rgba(0,0,0,0.05)' }
        },
        y: {
          suggestedMin: 50,
          suggestedMax: 160,
          title: {
            display: true,
            text: 'BPM',
            font: { size: 14 }
          },
          grid: { color: 'rgba(0,0,0,0.05)' }
        }
      }
    }
  });

  // Function to update chart based on date filters
  function updateChart() {
    const from = new Date(document.getElementById('lc_from').value);
    const to = new Date(document.getElementById('lc_to').value + 'T23:59:59');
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

  // Wire up controls
  document.getElementById('lc_from').addEventListener('change', updateChart);
  document.getElementById('lc_to').addEventListener('change', updateChart);

  document.getElementById('preset1m_chart').addEventListener('click', () => {
    const today = new Date().toISOString().slice(0,10);
    const past = new Date(Date.now() - 30*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('lc_from').value = past;
    document.getElementById('lc_to').value = today;
    updateChart();
  });

  document.getElementById('preset1y_chart').addEventListener('click', () => {
    const today = new Date().toISOString().slice(0,10);
    const past = new Date(Date.now() - 365*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('lc_from').value = past;
    document.getElementById('lc_to').value = today;
    updateChart();
  });

  // Initial draw
  updateChart();
</script>