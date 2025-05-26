<?php
session_start();
$client_id = $_GET['client_id'] ?? '';
?>
<div class="col-md-12 mb-4">
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">
  <div class="row g-2 align-items-end">
    <div class="col-auto">
      <label for="from_date" class="form-label">From</label>
      <input type="date" id="from_date" class="form-control">
    </div>
    <div class="col-auto">
      <label for="to_date" class="form-label">To</label>
      <input type="date" id="to_date" class="form-control">
    </div>
    <div class="col-auto">
      <button type="button" class="btn btn-primary" id="applyRange">Apply</button>
    </div>
    <div class="col-auto">
      <button type="button" class="btn btn-outline-secondary" id="preset1m">Last Month</button>
      <button type="button" class="btn btn-outline-secondary" id="preset1y">Last Year</button>
    </div>
  </div>
</div>

<div class="col-md-12">
  <div class="chart-section bg-white p-3 rounded shadow-lg">
    <canvas id="rateLineChart" height="200"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  // Utility to format Date to YYYY-MM-DD
  function fmt(d) {
    return d.toISOString().slice(0,10);
  }

  // Elements
  const fromInput = document.getElementById('from_date');
  const toInput   = document.getElementById('to_date');
  const applyBtn  = document.getElementById('applyRange');
  const preset1m  = document.getElementById('preset1m');
  const preset1y  = document.getElementById('preset1y');
  const clientId  = document.getElementById('client_id').value;
  const ctx       = document.getElementById('rateLineChart').getContext('2d');

  // Initialize date inputs to last month
  const today = new Date();
  toInput.value = fmt(today);
  fromInput.value = fmt(new Date(today - 30*24*60*60*1000));

  // Create Chart.js instance with empty data
  const gradient = ctx.createLinearGradient(0,0,0,200);
  gradient.addColorStop(0, 'rgba(75,192,192,0.4)');
  gradient.addColorStop(1, 'rgba(75,192,192,0)');

  const chart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: [],
      datasets: [{
        label: 'Heart Rate (BPM)',
        data: [],
        borderColor: '#4bc0c0',
        backgroundColor: gradient,
        fill: true,
        tension: 0.4,
        pointRadius: 5,
        borderWidth: 3
      }]
    },
    options: {
      responsive: true,
      animation: {
        duration: 1000,
        easing: 'easeInOutQuart'
      },
      plugins: {
        title: {
          display: true,
          text: ''
        },
        legend: { display: false }
      },
      scales: {
        x: {
          type: 'time',
          time: { tooltipFormat: 'MMM D, YYYY HH:mm' },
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

  // Fetch & update chart
  function updateChart() {
    const from = fromInput.value;
    const to   = toInput.value;
    fetch(`get-rate-readings.php?client_id=${clientId}&from_date=${from}&to_date=${to}`)
      .then(res => res.json())
      .then(data => {
        const times  = data.map(p => p.time);
        const values = data.map(p => p.value);
        chart.data.labels = times;
        chart.data.datasets[0].data = values;
        chart.options.plugins.title.text = `Heart Rate from ${from} to ${to}`;
        chart.update();
      });
  }

  // Event listeners
  applyBtn.addEventListener('click', updateChart);
  preset1m.addEventListener('click', () => {
    const now = new Date();
    toInput.value = fmt(now);
    fromInput.value = fmt(new Date(now - 30*24*60*60*1000));
    updateChart();
  });
  preset1y.addEventListener('click', () => {
    const now = new Date();
    toInput.value = fmt(now);
    fromInput.value = fmt(new Date(now - 365*24*60*60*1000));
    updateChart();
  });

  // Initial load
  window.addEventListener('load', updateChart);
</script>
