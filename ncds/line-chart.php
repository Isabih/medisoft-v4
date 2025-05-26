<?php
// ——————————————————————————————————
// 1) Range‐based data fetch
// ——————————————————————————————————
$client_id = $_GET['client_id'] ?? '';
// User picks from/to; default = last 30 days
$from_date = $_GET['from_date'] ?? date('Y-m-d', strtotime('-1 month'));
$to_date   = $_GET['to_date']   ?? date('Y-m-d');

// Securely query all BPM readings in that range
$stmt = mysqli_prepare($link, "
    SELECT date_debut, value
      FROM ncds
     WHERE client_id = ?
       AND vitael_id  = 5
       AND date_debut BETWEEN ? AND ?
  ORDER BY date_debut ASC
");
mysqli_stmt_bind_param($stmt, 'sss', $client_id, $from_date, $to_date);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $rTime, $rValue);

$rangeReadings = [];
while (mysqli_stmt_fetch($stmt)) {
    $rangeReadings[] = [
        'time'  => date('Y-m-d H:i', strtotime($rTime)),
        'value' => (int)$rValue
    ];
}
mysqli_stmt_close($stmt);
?>

<!-- —————————————————————————————————— -->
<!-- 2) Date‐picker + presets UI -->
<!-- —————————————————————————————————— -->
<div class="col-md-12 mb-4">
  <form method="GET" class="row g-2 align-items-end">
    <input type="hidden" name="client_id" value="<?= htmlspecialchars($client_id) ?>">
    <div class="col-auto">
      <label for="from_date" class="form-label">From</label>
      <input type="date" id="from_date" name="from_date" class="form-control"
             value="<?= htmlspecialchars($from_date) ?>">
    </div>
    <div class="col-auto">
      <label for="to_date" class="form-label">To</label>
      <input type="date" id="to_date" name="to_date" class="form-control"
             value="<?= htmlspecialchars($to_date) ?>">
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary">Apply</button>
    </div>
    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="preset1m">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="preset1y">Last Year</button>
    </div>
  </form>
</div>

<!-- —————————————————————————————————— -->
<!-- 3) Chart container -->
<!-- —————————————————————————————————— -->
<div class="col-md-12">
  <div class="chart-section bg-white p-3 rounded shadow-sm">
    <canvas id="rateLineChart" height="200"></canvas>
  </div>
</div>

<!-- —————————————————————————————————— -->
<!-- 4) Chart.js + rendering -->
<!-- —————————————————————————————————— -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // Preset buttons: auto‐fill the date inputs
  document.getElementById('preset1m').addEventListener('click', () => {
    const to   = new Date().toISOString().slice(0,10);
    const from = new Date(Date.now() - 30*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('from_date').value = from;
    document.getElementById('to_date').value   = to;
  });
  document.getElementById('preset1y').addEventListener('click', () => {
    const to   = new Date().toISOString().slice(0,10);
    const from = new Date(Date.now() - 365*24*60*60*1000).toISOString().slice(0,10);
    document.getElementById('from_date').value = from;
    document.getElementById('to_date').value   = to;
  });

  // Inject PHP‐fetched data
  const dataPoints = <?= json_encode($rangeReadings) ?>;
  const labels     = dataPoints.map(p => p.time);
  const values     = dataPoints.map(p => p.value);

  // Render the line chart
  const ctx = document.getElementById('rateLineChart').getContext('2d');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: 'Heart Rate (BPM)',
        data: values,
        fill: true,
        tension: 0.3,
        pointRadius: 4,
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      plugins: {
        title: {
          display: true,
          text: `Heart Rate from <?= $from_date ?> to <?= $to_date ?>`
        },
        legend: { display: false }
      },
      scales: {
        x: {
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
</script>
