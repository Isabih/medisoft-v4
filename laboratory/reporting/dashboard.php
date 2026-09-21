<?php
session_start();

// The lab reporting header needs these; without a session there is nothing to
// show, so send the user to log in rather than rendering a broken page.
if (empty($_SESSION['name'])) {
  header("Location: ../../login.php");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laboratory Dashboard - Medisoft HIS</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

  <style>
    /* Colour roles, not raw hex, so the whole board re-themes from one block.
       Series steps are the validated categorical slots 1 and 2 (blue/orange):
       worst-pair CVD deltaE 24.7, normal-vision 33.6 on this white surface.
       Status steps are reserved for result polarity and never used as a series
       colour - and they always ship next to a text label, because red/green is
       the one pair a deuteranope cannot separate. */
    .viz-root {
      --surface-1: #ffffff;
      --text-primary: #2d3748;
      --text-secondary: #52514e;
      --text-muted: #8a8f98;
      --grid: #eceff3;
      --series-1: #2a78d6;
      --series-2: #eb6834;
      --status-good: #0ca30c;
      --status-critical: #d03b3b;
      --status-neutral: #9aa1ab;
      --accent-1: #FF6B6B;
      --accent-2: #4ECDC4;
    }

    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    .lab-board {
      background: rgba(255, 255, 255, 0.97);
      border-radius: 16px;
      padding: 1.25rem;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
      margin-bottom: 1.25rem;
    }

    .board-title {
      display: flex;
      align-items: center;
      gap: .6rem;
      font-size: 1.15rem;
      font-weight: 700;
      color: var(--text-primary);
      margin: 0;
    }

    .board-sub {
      color: var(--text-muted);
      font-size: .82rem;
      margin: .15rem 0 0;
    }

    .kpi-row {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));
      gap: .75rem;
    }

    .kpi {
      background: var(--surface-1);
      border: 1px solid var(--grid);
      border-left: 4px solid var(--series-1);
      border-radius: 12px;
      padding: .8rem .9rem;
    }

    .kpi:nth-child(2) { border-left-color: var(--series-2); }
    .kpi:nth-child(3) { border-left-color: var(--status-critical); }
    .kpi:nth-child(4) { border-left-color: var(--accent-2); }
    .kpi:nth-child(5) { border-left-color: var(--status-good); }

    .kpi-label {
      font-size: .68rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      color: var(--text-muted);
      font-weight: 700;
    }

    /* Hero number: the tile IS the chart, so it carries the weight. */
    .kpi-value {
      font-size: 1.9rem;
      line-height: 1.15;
      font-weight: 700;
      color: var(--text-primary);
    }

    .kpi-note {
      font-size: .72rem;
      color: var(--text-secondary);
    }

    .chart-wrap { position: relative; height: 280px; }
    .chart-wrap.short { height: 96px; }
    .chart-wrap.tall { height: 320px; }

    .legend-inline {
      display: flex;
      flex-wrap: wrap;
      gap: .9rem;
      font-size: .8rem;
      color: var(--text-secondary);
      margin-top: .5rem;
    }

    .legend-inline span.key {
      display: inline-block;
      width: 11px;
      height: 11px;
      border-radius: 3px;
      margin-right: .35rem;
      vertical-align: -1px;
    }

    details.table-view {
      margin-top: .6rem;
      font-size: .8rem;
      color: var(--text-secondary);
    }

    details.table-view summary {
      cursor: pointer;
      color: var(--text-muted);
    }

    details.table-view table {
      width: 100%;
      margin-top: .5rem;
      border-collapse: collapse;
    }

    details.table-view th,
    details.table-view td {
      border-bottom: 1px solid var(--grid);
      padding: .25rem .4rem;
      text-align: right;
    }

    details.table-view th:first-child,
    details.table-view td:first-child { text-align: left; }

    .empty-note {
      color: var(--text-muted);
      font-size: .85rem;
      padding: 1.5rem 0;
      text-align: center;
    }
  </style>
</head>

<body>
  <?php include "../sections/sidenav-reporting.html"; ?>

  <div class="container-fluid viz-root">
    <div class="container" style="height: 95vh; overflow: auto;">
      <?php
      require "../../php/header.php";
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>

      <!-- Filters: one row, above the charts -->
      <div class="lab-board">
        <div class="d-flex flex-wrap align-items-end" style="gap:.75rem;">
          <div>
            <h4 class="board-title"><i class="fas fa-flask" style="color:var(--accent-1);"></i> Laboratory Dashboard</h4>
            <p class="board-sub">Exam requests, results and workload for the selected period</p>
          </div>
          <div class="ms-auto d-flex align-items-end" style="gap:.5rem;">
            <div>
              <label class="kpi-label" for="p1">From</label>
              <input type="date" id="p1" class="form-control form-control-sm">
            </div>
            <div>
              <label class="kpi-label" for="p2">To</label>
              <input type="date" id="p2" class="form-control form-control-sm">
            </div>
            <button id="refresh" class="btn btn-sm text-white" style="background:var(--accent-1);">
              <i class="fas fa-sync"></i> Refresh
            </button>
          </div>
        </div>

        <div class="kpi-row mt-3">
          <div class="kpi">
            <div class="kpi-label">Exams ordered</div>
            <div class="kpi-value" id="kpi-ordered">-</div>
            <div class="kpi-note">lab requests placed</div>
          </div>
          <div class="kpi">
            <div class="kpi-label">Results recorded</div>
            <div class="kpi-value" id="kpi-resulted">-</div>
            <div class="kpi-note">results entered</div>
          </div>
          <div class="kpi">
            <div class="kpi-label">Still pending</div>
            <div class="kpi-value" id="kpi-pending">-</div>
            <div class="kpi-note">ordered, not yet done</div>
          </div>
          <div class="kpi">
            <div class="kpi-label">Patients tested</div>
            <div class="kpi-value" id="kpi-patients">-</div>
            <div class="kpi-note">distinct clients</div>
          </div>
          <div class="kpi">
            <div class="kpi-label">Positivity rate</div>
            <div class="kpi-value" id="kpi-positivity">-</div>
            <div class="kpi-note">of conclusive results</div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-lg-8">
          <div class="lab-board">
            <h6 class="board-title" style="font-size:.98rem;">Ordered vs resulted, by day</h6>
            <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
            <details class="table-view">
              <summary>View data as table</summary>
              <table id="trendTable"></table>
            </details>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="lab-board">
            <h6 class="board-title" style="font-size:.98rem;">Result outcome</h6>
            <div class="chart-wrap short"><canvas id="outcomeChart"></canvas></div>
            <!-- Colour is never the only channel here: every segment is named
                 and counted in this legend, and again in the table below. -->
            <div class="legend-inline" id="outcomeLegend"></div>
            <details class="table-view">
              <summary>View data as table</summary>
              <table id="outcomeTable"></table>
            </details>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="lab-board">
            <h6 class="board-title" style="font-size:.98rem;">Most requested exams</h6>
            <div class="chart-wrap tall"><canvas id="examsChart"></canvas></div>
          </div>
        </div>

        <div class="col-lg-6">
          <div class="lab-board">
            <h6 class="board-title" style="font-size:.98rem;">Results entered by lab technician</h6>
            <div class="chart-wrap tall"><canvas id="techChart"></canvas></div>
          </div>
        </div>

        <div class="col-lg-12">
          <div class="lab-board">
            <h6 class="board-title" style="font-size:.98rem;">Requesting clinicians</h6>
            <div class="chart-wrap"><canvas id="clinicianChart"></canvas></div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <script>
    const API_URL = 'php/dashboard_api.php';

    const css = getComputedStyle(document.querySelector('.viz-root'));
    const C = n => css.getPropertyValue(n).trim();

    const INK = C('--text-secondary');
    const MUTED = C('--text-muted');
    const GRID = C('--grid');

    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.color = INK;

    const charts = {};

    function destroy(key) {
      if (charts[key]) {
        charts[key].destroy();
        delete charts[key];
      }
    }

    // Recessive axes: the data should be the loudest thing on the card.
    const axis = (extra = {}) => Object.assign({
      grid: { color: GRID, drawBorder: false },
      ticks: { color: MUTED, font: { size: 11 } }
    }, extra);

    function horizontalBar(canvasId, key, rows, labelField, colour) {
      destroy(key);
      const el = document.getElementById(canvasId);
      if (!rows.length) {
        el.parentElement.innerHTML = '<div class="empty-note">No data in this period</div>';
        return;
      }
      charts[key] = new Chart(el, {
        type: 'bar',
        data: {
          labels: rows.map(r => r[labelField]),
          datasets: [{
            // One series, one hue - magnitude is carried by bar length, not colour.
            data: rows.map(r => r.count),
            backgroundColor: colour,
            borderRadius: 4,
            borderSkipped: 'start',
            barPercentage: 0.7,
            categoryPercentage: 0.8
          }]
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          // Single series - the card title names it, so no legend box.
          plugins: { legend: { display: false } },
          scales: {
            x: axis({ beginAtZero: true, ticks: { color: MUTED, precision: 0 } }),
            y: axis({ grid: { display: false } })
          }
        }
      });
    }

    function renderTrend(rows) {
      destroy('trend');
      const el = document.getElementById('trendChart');
      const tbl = document.getElementById('trendTable');

      if (!rows.length) {
        el.parentElement.innerHTML = '<div class="empty-note">No data in this period</div>';
        tbl.innerHTML = '';
        return;
      }

      charts.trend = new Chart(el, {
        type: 'line',
        data: {
          labels: rows.map(r => r.date),
          datasets: [
            {
              label: 'Ordered',
              data: rows.map(r => r.ordered),
              borderColor: C('--series-1'),
              backgroundColor: 'rgba(42,120,214,0.10)',
              borderWidth: 2,
              pointRadius: 4,
              pointHoverRadius: 6,
              tension: 0.3,
              fill: true
            },
            {
              label: 'Resulted',
              data: rows.map(r => r.resulted),
              borderColor: C('--series-2'),
              backgroundColor: 'rgba(235,104,52,0.10)',
              borderWidth: 2,
              pointRadius: 4,
              pointHoverRadius: 6,
              tension: 0.3,
              fill: true
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          // Crosshair-style read: hovering anywhere on a day shows both series.
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 11, boxHeight: 11, usePointStyle: false } }
          },
          scales: {
            x: axis({ grid: { display: false } }),
            y: axis({ beginAtZero: true, ticks: { color: MUTED, precision: 0 } })
          }
        }
      });

      tbl.innerHTML =
        '<thead><tr><th>Date</th><th>Ordered</th><th>Resulted</th></tr></thead><tbody>' +
        rows.map(r => `<tr><td>${r.date}</td><td>${r.ordered}</td><td>${r.resulted}</td></tr>`).join('') +
        '</tbody>';
    }

    function renderOutcome(b) {
      destroy('outcome');
      const el = document.getElementById('outcomeChart');
      const total = b.positive + b.negative + b.other;

      const segments = [
        { name: 'Positive', value: b.positive, colour: C('--status-critical') },
        { name: 'Negative', value: b.negative, colour: C('--status-good') },
        { name: 'Other / text', value: b.other, colour: C('--status-neutral') }
      ];

      if (!total) {
        el.parentElement.innerHTML = '<div class="empty-note">No results in this period</div>';
        document.getElementById('outcomeLegend').innerHTML = '';
        document.getElementById('outcomeTable').innerHTML = '';
        return;
      }

      // A single stacked bar rather than a pie: part-to-whole with three
      // categories reads better as one bar, and it leaves room for the counts.
      charts.outcome = new Chart(el, {
        type: 'bar',
        data: {
          labels: [''],
          datasets: segments.map(s => ({
            label: s.name,
            data: [s.value],
            backgroundColor: s.colour,
            borderColor: '#ffffff',
            // 2px surface gap between adjacent fills.
            borderWidth: 2,
            borderRadius: 4
          }))
        },
        options: {
          indexAxis: 'y',
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: ctx => `${ctx.dataset.label}: ${ctx.raw} (${Math.round(ctx.raw / total * 100)}%)`
              }
            }
          },
          scales: {
            x: { stacked: true, display: false, beginAtZero: true },
            y: { stacked: true, display: false }
          }
        }
      });

      document.getElementById('outcomeLegend').innerHTML = segments.map(s =>
        `<span><span class="key" style="background:${s.colour}"></span>${s.name} <strong>${s.value}</strong> (${Math.round(s.value / total * 100)}%)</span>`
      ).join('');

      document.getElementById('outcomeTable').innerHTML =
        '<thead><tr><th>Outcome</th><th>Results</th><th>Share</th></tr></thead><tbody>' +
        segments.map(s => `<tr><td>${s.name}</td><td>${s.value}</td><td>${Math.round(s.value / total * 100)}%</td></tr>`).join('') +
        '</tbody>';
    }

    function load() {
      const p1 = document.getElementById('p1').value;
      const p2 = document.getElementById('p2').value;

      fetch(`${API_URL}?p1=${encodeURIComponent(p1)}&p2=${encodeURIComponent(p2)}`)
        .then(r => r.json())
        .then(d => {
          if (d.status !== 'success') return;

          document.getElementById('kpi-ordered').textContent = d.exams_ordered;
          document.getElementById('kpi-resulted').textContent = d.results_recorded;
          document.getElementById('kpi-pending').textContent = d.pending;
          document.getElementById('kpi-patients').textContent = d.patients_tested;
          // Null, not zero, when nothing conclusive was recorded - "0%" would
          // read as "nothing was positive", which is a different claim.
          document.getElementById('kpi-positivity').textContent =
            d.positivity_rate === null ? '-' : d.positivity_rate + '%';

          renderTrend(d.daily_trend || []);
          renderOutcome(d.result_breakdown || { positive: 0, negative: 0, other: 0 });
          horizontalBar('examsChart', 'exams', d.top_exams || [], 'exam', C('--series-1'));
          horizontalBar('techChart', 'tech', d.by_lab_tech || [], 'person', C('--series-1'));
          horizontalBar('clinicianChart', 'clinician', d.by_clinician || [], 'person', C('--series-2'));
        })
        .catch(err => console.error('Laboratory dashboard failed to load:', err));
    }

    (function init() {
      const today = new Date();
      const from = new Date();
      from.setDate(today.getDate() - 29);
      const fmt = dt => dt.toISOString().split('T')[0];

      document.getElementById('p2').value = fmt(today);
      document.getElementById('p1').value = fmt(from);
      document.getElementById('refresh').addEventListener('click', load);
      load();
    })();
  </script>
</body>

</html>
