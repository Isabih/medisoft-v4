<?php
// line-chart-pressure.php

session_start();
include __DIR__ . '/../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo "<p class='text-danger'>Client ID missing.</p>";
  return;
}

// Pull a full year’s worth of systolic (11) & diastolic (12) readings
$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
    SELECT `date`, vitael_id, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id IN (11,12)
       AND `date` >= ?
     ORDER BY `date` ASC
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $oneYearAgo);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rId, $rValue);

$pressureReadings = [];
while (mysqli_stmt_fetch($stmt)) {
  $pressureReadings[] = [
    'time'  => date('Y-m-d H:i', strtotime($rTime)),
    'id'    => (int)$rId,
    'value' => (int)$rValue
  ];
}
mysqli_stmt_close($stmt);
?>

<div class="mb-4">
  <div class="row g-2 align-items-end">
    <input type="hidden" id="pressure_client_id" value="<?= htmlspecialchars($client_id) ?>">

    <div class="col-auto">
      <label for="pressure_from" class="form-label">From</label>
      <input type="date" id="pressure_from" class="form-control"
        value="<?= date('Y-m-d', strtotime('-1 month')) ?>">
    </div>
    <div class="col-auto">
      <label for="pressure_to" class="form-label">To</label>
      <input type="date" id="pressure_to" class="form-control"
        value="<?= date('Y-m-d') ?>">
    </div>

    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="pressure_preset1m_chart">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="pressure_preset1y_chart">Last Year</button>
    </div>
  </div>
</div>

<div class="chart-section bg-white p-4 rounded shadow-sm mb-5">
  <div class="chart-responsive" style="height:400px;">
    <canvas id="pressureChartCanvas"></canvas>
  </div>
</div>

<script>
  (function() {
    const raw = <?= json_encode($pressureReadings, JSON_NUMERIC_CHECK) ?>;

    // Shadow plugin (same as before)
    const shadowPlugin = {
      id: 'shadow',
      beforeDatasetDraw(chart, _, options) {
        const {
          ctx
        } = chart;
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

    // Create Chart
    const ctx = document.getElementById('pressureChartCanvas').getContext('2d');
    const gradSys = ctx.createLinearGradient(0, 0, 0, 400);
    gradSys.addColorStop(0, 'rgba(231,76,60,0.4)');
    gradSys.addColorStop(1, 'rgba(231,76,60,0)');
    const gradDia = ctx.createLinearGradient(0, 0, 0, 400);
    gradDia.addColorStop(0, 'rgba(52,152,219,0.4)');
    gradDia.addColorStop(1, 'rgba(52,152,219,0)');
    const pressureChart = new Chart(ctx, {
      type: 'line',
      data: {
        datasets: [{
            label: 'Systolic (mmHg)',
            data: [],
            fill: true,
            backgroundColor: gradSys,
            borderColor: '#e74c3c',
            borderWidth: 3,
            tension: 0.3,
            pointRadius: 4,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#e74c3c',
            pointBorderWidth: 2
          },
          {
            label: 'Diastolic (mmHg)',
            data: [],
            fill: true,
            backgroundColor: gradDia,
            borderColor: '#3498db',
            borderWidth: 3,
            tension: 0.3,
            pointRadius: 4,
            pointBackgroundColor: '#fff',
            pointBorderColor: '#3498db',
            pointBorderWidth: 2
          }
        ]
      },
      plugins: [shadowPlugin],
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
          mode: 'index',
          intersect: false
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
            text: 'Blood Pressure',
            font: {
              size: 18,
              weight: 'bold'
            }
          },
          tooltip: {
            backgroundColor: 'rgba(0,0,0,0.7)',
            titleFont: {
              size: 14,
              weight: 'bold'
            },
            bodyFont: {
              size: 12
            },
            callbacks: {
              label: ctx => ` ${ctx.parsed.y} mmHg at ${ctx.label}`
            }
          },
          legend: {
            display: true,
            position: 'left',
            labels: {
              boxWidth: 12,
              padding: 12
            }
          }
        },
        scales: {
          x: {
            type: 'category',
            title: {
              display: true,
              text: 'Date / Time'
            },
            ticks: {
              maxRotation: 45,
              minRotation: 45,
              autoSkip: true
            },
            grid: {
              color: 'rgba(0,0,0,0.05)'
            }
          },
          y: {
            suggestedMin: 40,
            suggestedMax: 200,
            title: {
              display: true,
              text: 'mmHg'
            },
            grid: {
              color: 'rgba(0,0,0,0.05)'
            }
          }
        }
      }
    });

    function updatePressure() {
      const from = new Date(document.getElementById('pressure_from').value);
      const to = new Date(document.getElementById('pressure_to').value + 'T23:59:59');
      const filt = raw.filter(pt => {
        const d = new Date(pt.time.replace(' ', 'T'));
        return d >= from && d <= to;
      });
      pressureChart.data.datasets[0].data = filt.filter(p => p.id === 11).map(p => ({
        x: p.time,
        y: p.value
      }));
      pressureChart.data.datasets[1].data = filt.filter(p => p.id === 12).map(p => ({
        x: p.time,
        y: p.value
      }));
      pressureChart.options.plugins.title.text =
        `Blood Pressure: ${document.getElementById('pressure_from').value} → ${document.getElementById('pressure_to').value}`;
      pressureChart.update();
    }

    document.getElementById('pressure_from').onchange = updatePressure;
    document.getElementById('pressure_to').onchange = updatePressure;
    document.getElementById('pressure_preset1m_chart').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('pressure_from').value = past;
      document.getElementById('pressure_to').value = today;
      updatePressure();
    };
    document.getElementById('pressure_preset1y_chart').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 365 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('pressure_from').value = past;
      document.getElementById('pressure_to').value = today;
      updatePressure();
    };

    updatePressure();
  })();
</script>