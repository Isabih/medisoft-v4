<?php
session_start();

// The lab reporting header needs these; without a session there is nothing to
// show, so send the user to log in rather than rendering a broken page.
if (empty($_SESSION['name'])) {
  header("Location: ../../login.php");
  exit;
}
require_once __DIR__ . '/../sections/lab_shell.php';

lab_shell_head([
  'title'    => 'Laboratory dashboard',
  'crumb'    => 'Dashboard',
  'subtitle' => 'Exam requests, results and workload for the selected period.',
  'active'   => 'dashboard',
  'base'     => '../',
  'actions'  => '<div class="date-wrap" id="dashPeriod"><span class="date-label">Period</span>'
              . '<input type="date" id="p1" aria-label="From"><span class="muted">to</span><input type="date" id="p2" aria-label="To">'
              . '<button type="button" id="refresh" class="btn btn-primary small" style="height:30px">Refresh</button></div>'
              . '<button class="btn" type="button" data-action="print"><span class="h-icon" data-icon="print"></span> Print</button>',
  'head'     => '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>'
              . '<style>
    /* Colour roles for the charts, read by the JS below. Series colours are the
       module accent + the kit accent (violet / orange): distinct for every
       common colour-vision deficiency. Status colours carry result polarity and
       always ship next to a text label. */
    .viz-root {
      --surface-1: var(--surface);
      --text-primary: var(--text);
      --text-secondary: var(--muted);
      --text-muted: var(--muted-2);
      --grid: var(--border);
      --series-1: #2C7BE5;
      --series-2: #F39200;
      --status-good: #16A34A;
      --status-critical: #E63946;
      --status-neutral: #9AA4B2;
    }
    /* One-screen layout: stat strip + two chart rows that share the remaining height. */
    .dash-fit { display: grid; grid-template-rows: auto minmax(0, 1fr) minmax(0, 1fr); gap: 12px; min-height: 480px; }
    .dash-row { display: grid; gap: 12px; min-height: 0; }
    .dash-row-1 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
    .dash-row-2 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .dash-fit .dash-card { display: flex; flex-direction: column; min-height: 0; padding: 12px 14px; overflow: auto; }
    .dash-fit .dash-card-head { margin-bottom: 6px; }
    .dash-fit .dash-card-head h3 { font-size: 13px; }
    .dash-fit .dash-card-head p { font-size: 11px; }
    .chart-wrap { position: relative; flex: 1 1 auto; min-height: 120px; }
    .chart-wrap.short { flex: 0 0 auto; height: 64px; min-height: 0; }
    .dash-stats { margin-bottom: 0; }
    .dash-stats .stat { padding: 9px 12px; }
    .dash-stats .stat .label { font-size: 11px; }
    .dash-stats .stat .value { font-size: 21px; margin-top: 2px; }
    .dash-stats .stat .stat-sub { font-size: 10px; }
    .dash-stats .stat .icon-pill { width: 26px; height: 26px; top: 8px; right: 8px; }
    .dash-stats .stat .icon-pill .h-icon { width: 14px; height: 14px; }
    .page-header { margin-bottom: 12px; }
    .shell { min-height: 0; }   /* the topbar is 3px taller than --topbar-h; the board sets its own height */
    .legend-inline { display: flex; flex-wrap: wrap; gap: 10px 14px; font-size: 12px; color: var(--muted); margin-top: 8px; }
    .legend-inline span.key { display: inline-block; width: 11px; height: 11px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
    .legend-inline strong { color: var(--text); }
    details.table-view { margin-top: 8px; font-size: 12px; color: var(--muted); }
    details.table-view summary { cursor: pointer; }
    details.table-view table { width: 100%; margin-top: 6px; border-collapse: collapse; }
    details.table-view th, details.table-view td { border-bottom: 1px solid var(--border); padding: 3px 6px; text-align: right; font-variant-numeric: tabular-nums; }
    details.table-view th:first-child, details.table-view td:first-child { text-align: left; }
    .empty-note { color: var(--muted-2); font-size: 13px; padding: 28px 0; text-align: center; }
    @media (max-width: 1100px) {
      .dash-fit { height: auto !important; grid-template-rows: auto; }
      .dash-row-1, .dash-row-2 { grid-template-columns: 1fr; }
      .chart-wrap { height: 240px; }
    }
  </style>',
]);
?>
      <div class="viz-root dash-fit" id="dashFit">
        <div class="stats cols-5 dash-stats">
          <div class="stat s1"><div class="icon-pill"><span class="h-icon" data-icon="clipboard"></span></div><div class="label">Exams ordered</div><div class="value" id="kpi-ordered">-</div><div class="stat-sub">lab requests placed</div></div>
          <div class="stat s4"><div class="icon-pill"><span class="h-icon" data-icon="flask"></span></div><div class="label">Results recorded</div><div class="value" id="kpi-resulted">-</div><div class="stat-sub">results entered</div></div>
          <div class="stat s3"><div class="icon-pill"><span class="h-icon" data-icon="clock"></span></div><div class="label">Still pending</div><div class="value" id="kpi-pending">-</div><div class="stat-sub">ordered, not yet done</div></div>
          <div class="stat s5"><div class="icon-pill"><span class="h-icon" data-icon="users"></span></div><div class="label">Patients tested</div><div class="value" id="kpi-patients">-</div><div class="stat-sub">distinct clients</div></div>
          <div class="stat s6"><div class="icon-pill"><span class="h-icon" data-icon="activity"></span></div><div class="label">Positivity rate</div><div class="value" id="kpi-positivity">-</div><div class="stat-sub">of conclusive results</div></div>
        </div>

        <div class="dash-row dash-row-1">
          <div class="dash-card">
            <div class="dash-card-head"><div><h3>Ordered vs resulted, by day</h3><p>Requests placed and results entered</p></div></div>
            <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
            <details class="table-view"><summary>View data as table</summary><table id="trendTable"></table></details>
          </div>
          <div class="dash-card">
            <div class="dash-card-head"><div><h3>Result outcome</h3><p>Share of positive, negative and other</p></div></div>
            <div class="chart-wrap short"><canvas id="outcomeChart"></canvas></div>
            <!-- Colour is never the only channel here: every segment is named
                 and counted in this legend, and again in the table below. -->
            <div class="legend-inline" id="outcomeLegend"></div>
            <details class="table-view"><summary>View data as table</summary><table id="outcomeTable"></table></details>
          </div>
        </div>

        <div class="dash-row dash-row-2">
          <div class="dash-card">
            <div class="dash-card-head"><div><h3>Most requested exams</h3><p>Top 8 in the period</p></div></div>
            <div class="chart-wrap"><canvas id="examsChart"></canvas></div>
          </div>
          <div class="dash-card">
            <div class="dash-card-head"><div><h3>Results by lab technician</h3><p>Top 8 · workload</p></div></div>
            <div class="chart-wrap"><canvas id="techChart"></canvas></div>
          </div>
          <div class="dash-card">
            <div class="dash-card-head"><div><h3>Requesting clinicians</h3><p>Top 8 · who orders examinations</p></div></div>
            <div class="chart-wrap"><canvas id="clinicianChart"></canvas></div>
          </div>
        </div>
      </div>
<?php
ob_start();
?>
  <script>
    const API_URL = 'php/dashboard_api.php';

    const css = getComputedStyle(document.querySelector('.viz-root'));
    const C = n => css.getPropertyValue(n).trim();

    const INK = C('--text-secondary');
    const MUTED = C('--text-muted');
    const GRID = C('--grid');

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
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
      rows = rows.slice(0, 8);   // one screen: the long tail is in the line listing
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
              backgroundColor: 'rgba(109,40,217,0.10)',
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
              backgroundColor: 'rgba(243,146,0,0.10)',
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
      const btn = document.getElementById('refresh');
      btn.classList.add('loading');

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
        .catch(err => console.error('Laboratory dashboard failed to load:', err))
        .finally(() => btn.classList.remove('loading'));
    }

    // Fit the board to the viewport so nothing scrolls on a desktop screen.
    function fitBoard() {
      const el = document.getElementById('dashFit');
      if (window.innerWidth <= 1100) { el.style.height = ''; return; }
      const top = el.getBoundingClientRect().top + window.scrollY;
      el.style.height = Math.max(480, window.innerHeight - top - 28) + 'px';
    }
    window.addEventListener('resize', fitBoard);
    fitBoard();

    (function init() {
      // Today by default; local date, not UTC, so the day does not shift in the evening.
      const n = new Date();
      const today = n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0');
      document.getElementById('p2').value = today;
      document.getElementById('p1').value = today;
      document.getElementById('refresh').addEventListener('click', load);
      load();
    })();
  </script>
<?php
$dashScripts = ob_get_clean();
lab_shell_foot(['base' => '../', 'scripts' => $dashScripts]);
?>
