<?php
// line-chart-hf.php

session_start();
include __DIR__ . '/../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo "<p class='text-danger'>Client ID missing.</p>";
  return;
}

// Pull a full year's worth of Heart Failure readings (vitael_id = 10)
$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
    SELECT `date`, `value`
      FROM ncds
     WHERE client_id = ?
       AND vitael_id = 10
       AND `date` >= ?
     ORDER BY `date` ASC
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $oneYearAgo);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$allHF = [];
while (mysqli_stmt_fetch($stmt)) {
  $allHF[] = [
    'time'  => date('Y-m-d H:i', strtotime($rTime)),
    'value' => (int)$rValue
  ];
}
mysqli_stmt_close($stmt);
?>

<div class="mb-4">
  <div class="row g-2 align-items-end">
    <input type="hidden" id="hf_client_id" value="<?= htmlspecialchars($client_id) ?>">

    <div class="col-auto">
      <label for="hf_from" class="form-label">From</label>
      <input type="date" id="hf_from" class="form-control"
        value="<?= date('Y-m-d', strtotime('-1 month')) ?>">
    </div>
    <div class="col-auto">
      <label for="hf_to" class="form-label">To</label>
      <input type="date" id="hf_to" class="form-control"
        value="<?= date('Y-m-d') ?>">
    </div>
    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="hf_preset1m">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="hf_preset1y">Last Year</button>
    </div>
  </div>
</div>

<div class="chart-section bg-white p-4 rounded shadow-sm mb-5">
  <div class="chart-responsive" style="height:400px;">
    <canvas id="hfChartCanvas"></canvas>
  </div>
</div>

<script>
  (function() {
    const raw = <?= json_encode($allHF, JSON_NUMERIC_CHECK) ?>;
    const ctx = document.getElementById('hfChartCanvas').getContext('2d');

    // Chart.js assumed loaded at top
    const grad = ctx.createLinearGradient(0, 0, 0, 400);
    grad.addColorStop(0, 'rgba(231,76,60,0.4)');
    grad.addColorStop(1, 'rgba(231,76,60,0)');

    const hfChart = new Chart(ctx, {
      type: 'line',
      data: {
        datasets: [{
          label: 'Heart Failure Readings',
          data: [],
          fill: true,
          backgroundColor: grad,
          borderColor: '#e74c3c',
          borderWidth: 2,
          tension: 0.3,
          pointRadius: 5,
          pointBackgroundColor: '#fff',
          pointBorderColor: '#e74c3c',
          pointBorderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: 'index',
          intersect: false
        },
        plugins: {
          title: {
            display: true,
            text: 'Heart Failure Over Time',
            font: {
              size: 18,
              weight: 'bold'
            }
          },
          tooltip: {
            callbacks: {
              label: ctx => `${ctx.parsed.y} units at ${ctx.label}`
            }
          }
        },
        scales: {
          x: {
            title: {
              display: true,
              text: 'Date / Time'
            },
            ticks: {
              autoSkip: true
            }
          },
          y: {
            title: {
              display: true,
              text: 'Reading'
            }
          }
        }
      }
    });

    function updateHF() {
      const from = new Date(document.getElementById('hf_from').value);
      const to = new Date(document.getElementById('hf_to').value + 'T23:59:59');
      const filt = raw.filter(pt => {
        const d = new Date(pt.time.replace(' ', 'T'));
        return d >= from && d <= to;
      });
      hfChart.data.datasets[0].data = filt.map(pt => ({
        x: pt.time,
        y: pt.value
      }));
      hfChart.update();
    }

    document.getElementById('hf_from').onchange = updateHF;
    document.getElementById('hf_to').onchange = updateHF;
    document.getElementById('hf_preset1m').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('hf_from').value = past;
      document.getElementById('hf_to').value = today;
      updateHF();
    };
    document.getElementById('hf_preset1y').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 365 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('hf_from').value = past;
      document.getElementById('hf_to').value = today;
      updateHF();
    };

    updateHF();
  })();
</script>