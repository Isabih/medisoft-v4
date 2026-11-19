<?php
// line-chart-asthma.php
session_start();
include __DIR__ . '/../link.php';

$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  echo "<p class='text-danger'>Client ID missing.</p>";
  return;
}

// Pull a year's worth of Asthma readings (vitael_id = 10)
$oneYearAgo = date('Y-m-d', strtotime('-1 year'));
$stmt = mysqli_prepare($link, "
    SELECT `date`, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id = 10
       AND `date` >= ?
     ORDER BY `date` ASC
");
mysqli_stmt_bind_param($stmt, 'ss', $client_id, $oneYearAgo);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$asthmaReadings = [];
while (mysqli_stmt_fetch($stmt)) {
  $asthmaReadings[] = [
    'time'  => date('Y-m-d H:i', strtotime($rTime)),
    'value' => (int)$rValue
  ];
}
mysqli_stmt_close($stmt);
?>

<div class="mb-4">
  <div class="row g-2 align-items-end">
    <input type="hidden" id="asthma_client_id" value="<?= htmlspecialchars($client_id) ?>">
    <div class="col-auto">
      <label for="asthma_from" class="form-label">From</label>
      <input type="date" id="asthma_from" class="form-control"
        value="<?= date('Y-m-d', strtotime('-1 month')) ?>">
    </div>
    <div class="col-auto">
      <label for="asthma_to" class="form-label">To</label>
      <input type="date" id="asthma_to" class="form-control"
        value="<?= date('Y-m-d') ?>">
    </div>
    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="preset1m_asthma">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="preset1y_asthma">Last Year</button>
    </div>
  </div>
</div>

<div class="chart-section bg-white p-4 rounded shadow-sm mb-5">
  <div class="chart-responsive" style="height:400px;">
    <canvas id="asthmaChartCanvas"></canvas>
  </div>
</div>

<script>
  // Asthma data
  const asthmaData = <?= json_encode($asthmaReadings, JSON_NUMERIC_CHECK) ?>;

  // Shadow plugin (already registered globally)
  (function() {
    // Create chart
    const ctx = document.getElementById('asthmaChartCanvas').getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 400);
    grad.addColorStop(0, 'rgba(46,204,113,0.4)');
    grad.addColorStop(1, 'rgba(46,204,113,0)');

    const asthmaChart = new Chart(ctx, {
      type: 'line',
      data: {
        datasets: [{
          label: 'Asthma Reading',
          data: [],
          fill: true,
          backgroundColor: grad,
          borderColor: '#2ecc71',
          borderWidth: 2,
          tension: 0.3,
          pointRadius: 5,
          pointBackgroundColor: '#fff',
          pointBorderColor: '#2ecc71',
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
          shadow: {
            color: 'rgba(0,0,0,0.15)',
            blur: 15,
            offsetX: 0,
            offsetY: 6
          },
          title: {
            display: true,
            text: 'Asthma Readings Over Time',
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
              label: ctx => `${ctx.parsed.y} at ${ctx.label}`
            }
          },
          legend: {
            display: false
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
            suggestedMin: 0,
            suggestedMax: Math.max(...asthmaData.map(d => d.value), 100),
            title: {
              display: true,
              text: 'Value'
            },
            grid: {
              color: 'rgba(0,0,0,0.05)'
            }
          }
        }
      }
    });

    function updateAsthmaChart() {
      const from = new Date(document.getElementById('asthma_from').value);
      const to = new Date(document.getElementById('asthma_to').value + 'T23:59:59');
      const filtered = asthmaData.filter(pt => {
        const d = new Date(pt.time.replace(' ', 'T'));
        return d >= from && d <= to;
      });
      asthmaChart.data.datasets[0].data = filtered.map(pt => ({
        x: pt.time,
        y: pt.value
      }));
      asthmaChart.options.plugins.title.text =
        `Asthma: ${document.getElementById('asthma_from').value} → ${document.getElementById('asthma_to').value}`;
      asthmaChart.update();
    }

    document.getElementById('asthma_from').onchange = updateAsthmaChart;
    document.getElementById('asthma_to').onchange = updateAsthmaChart;
    document.getElementById('preset1m_asthma').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 30 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('asthma_from').value = past;
      document.getElementById('asthma_to').value = today;
      updateAsthmaChart();
    };
    document.getElementById('preset1y_asthma').onclick = () => {
      const today = new Date().toISOString().slice(0, 10);
      const past = new Date(Date.now() - 365 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10);
      document.getElementById('asthma_from').value = past;
      document.getElementById('asthma_to').value = today;
      updateAsthmaChart();
    };

    updateAsthmaChart();
  })();
</script>