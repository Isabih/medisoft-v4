<?php
session_start();

if (!isset($_SESSION['valid_user'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports Overview - Medisoft HIS</title>

<link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<style>
    :root {
        --accent-1: #FF6B6B;
        --accent-2: #4ECDC4;
        --ink: #2d3748;
        --muted: #718096;
    }

    body {
        margin: 0;
        padding: 20px;
        background: #f4f6fb;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        color: var(--ink);
    }

    .dash-wrap {
        max-width: 100%;
    }

    .dash-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 18px;
    }

    .dash-title h4 {
        margin: 0;
        font-weight: 700;
    }

    .dash-title p {
        margin: 2px 0 0;
        color: var(--muted);
        font-size: 0.85rem;
    }

    .filter-bar {
        background: #fff;
        border-radius: 14px;
        padding: 14px 18px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        margin-bottom: 22px;
        display: flex;
        align-items: end;
        gap: 14px;
        flex-wrap: wrap;
    }

    .filter-bar .field label {
        display: block;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--muted);
        margin-bottom: 4px;
    }

    .filter-bar input[type="date"] {
        border: 1px solid #dbe3ea;
        border-radius: 8px;
        padding: 7px 10px;
        font-size: 0.85rem;
    }

    .btn-dash {
        background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 10px;
        padding: 8px 20px;
        font-size: 0.85rem;
        box-shadow: 0 4px 12px rgba(255, 107, 107, 0.25);
    }

    .btn-dash:hover {
        opacity: 0.92;
        color: #fff;
    }

    .kpi-row {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 16px;
        margin-bottom: 22px;
    }

    @media (max-width: 992px) {
        .kpi-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .kpi-card {
        background: #fff;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
        border-left: 4px solid var(--accent-1);
    }

    .kpi-card:nth-child(2) { border-left-color: var(--accent-2); }
    .kpi-card:nth-child(3) { border-left-color: #667eea; }
    .kpi-card:nth-child(4) { border-left-color: #f6ad55; }
    .kpi-card:nth-child(5) { border-left-color: #38b2ac; }

    .kpi-card .label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--muted);
        font-weight: 700;
        margin-bottom: 6px;
    }

    .kpi-card .value {
        font-size: 1.7rem;
        font-weight: 700;
        color: var(--ink);
        line-height: 1.1;
    }

    .kpi-card .sub {
        font-size: 0.78rem;
        color: var(--muted);
        margin-top: 4px;
    }

    .chart-grid {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 18px;
        margin-bottom: 18px;
    }

    @media (max-width: 992px) {
        .chart-grid {
            grid-template-columns: 1fr;
        }
    }

    .chart-card {
        background: #fff;
        border-radius: 14px;
        padding: 18px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
    }

    .chart-card h6 {
        font-weight: 700;
        color: var(--ink);
        margin-bottom: 12px;
    }

    .chart-card .canvas-wrap {
        position: relative;
        height: 260px;
    }

    .empty-hint {
        text-align: center;
        color: var(--muted);
        font-size: 0.85rem;
        padding: 40px 0;
    }

    #loadError {
        display: none;
        background: #fff5f5;
        border: 1px solid #feb2b2;
        color: #c53030;
        padding: 10px 14px;
        border-radius: 10px;
        margin-bottom: 18px;
        font-size: 0.85rem;
    }

    /* 12 Nov 2026: smaller data display (tighter padding, smaller figures, shorter charts) */
    body { padding: 10px; font-size: 13px; }
    .dash-title { margin-bottom: 8px; gap: 8px; }
    .dash-title h4 { font-size: 1.1rem; }
    .dash-title p { font-size: 0.75rem; margin-top: 0; }
    .filter-bar { padding: 8px 12px; margin-bottom: 10px; gap: 10px; border-radius: 10px; }
    .filter-bar .field label { font-size: 0.7rem; margin-bottom: 2px; }
    .filter-bar input[type="date"] { padding: 4px 8px; font-size: 0.78rem; }
    .btn-dash { padding: 5px 14px; font-size: 0.78rem; border-radius: 8px; }
    .kpi-row { gap: 8px; margin-bottom: 10px; }
    .kpi-card { padding: 8px 12px; border-radius: 10px; border-left-width: 3px; }
    .kpi-card .label { font-size: 0.66rem; margin-bottom: 2px; }
    .kpi-card .value { font-size: 1.2rem; }
    .kpi-card .sub { font-size: 0.68rem; margin-top: 2px; }
    .chart-grid { gap: 10px; margin-bottom: 10px; }
    .chart-card { padding: 10px 12px; border-radius: 10px; }
    .chart-card h6 { font-size: 0.82rem; margin-bottom: 6px; }
    .chart-card .canvas-wrap { height: 175px !important; }
    .empty-hint { padding: 20px 0; font-size: 0.78rem; }
</style>
</head>

<body>

<div class="dash-wrap">

    <div class="dash-title">
        <div>
            <h4><i class="fas fa-chart-pie" style="color:var(--accent-1);"></i>&nbsp; Reports Overview</h4>
            <p>Snapshot of visits, services, and diagnostics for the selected period</p>
        </div>
    </div>

    <div class="filter-bar">
        <div class="field">
            <label>From Date</label>
            <input type="date" id="p1">
        </div>
        <div class="field">
            <label>To Date</label>
            <input type="date" id="p2">
        </div>
        <div class="field">
            <button type="button" class="btn-dash" id="applyBtn">
                <i class="fas fa-sync-alt"></i>&nbsp; Refresh
            </button>
        </div>
    </div>

    <div id="loadError">Could not load dashboard data. Please try again.</div>

    <div class="kpi-row">
        <div class="kpi-card">
            <div class="label">Total Visits</div>
            <div class="value" id="kpiVisits">—</div>
            <div class="sub">clientts records in range</div>
        </div>
        <div class="kpi-card">
            <div class="label">Unique Patients</div>
            <div class="value" id="kpiPatients">—</div>
            <div class="sub">distinct clients served</div>
        </div>
        <div class="kpi-card">
            <div class="label">Male / Female</div>
            <div class="value" id="kpiGender">— / —</div>
            <div class="sub">gender split of visits</div>
        </div>
        <div class="kpi-card">
            <div class="label">Lab Exams</div>
            <div class="value" id="kpiLabs">—</div>
            <div class="sub">laboratory orders placed</div>
        </div>
        <div class="kpi-card">
            <div class="label">Top Service</div>
            <div class="value" id="kpiTopService" style="font-size:1.15rem;">—</div>
            <div class="sub" id="kpiTopServiceCount">&nbsp;</div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h6>Daily Visits Trend</h6>
            <div class="canvas-wrap"><canvas id="trendChart"></canvas></div>
        </div>
        <div class="chart-card">
            <h6>Patients Seen by Provider</h6>
            <div class="canvas-wrap"><canvas id="providerChart"></canvas></div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h6>Patients by Service</h6>
            <div class="canvas-wrap"><canvas id="serviceChart"></canvas></div>
        </div>
        <div class="chart-card">
            <h6>Insurance Breakdown</h6>
            <div class="canvas-wrap"><canvas id="insuranceChart"></canvas></div>
        </div>
    </div>

    <div class="chart-card" style="margin-bottom:10px;">
        <h6>Top 5 Diagnoses</h6>
        <div class="canvas-wrap" id="diagWrap"><canvas id="diagChart"></canvas></div>
    </div>

</div>

<script>
const API_URL = 'app/api/reports/dashboard_api.php';
const palette = ['#FF6B6B', '#4ECDC4', '#667eea', '#f6ad55', '#38b2ac', '#a0aec0', '#f56565', '#4299e1'];

let trendChart, providerChart, serviceChart, insuranceChart, diagChart;

function todayStr(offsetDays) {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return d.toISOString().slice(0, 10);
}

function fmt(n) {
    return (n ?? 0).toLocaleString();
}

function destroyIfExists(chart) {
    if (chart) chart.destroy();
}

function renderEmpty(canvasId, hasData) {
    const canvas = document.getElementById(canvasId);
    canvas.style.display = hasData ? 'block' : 'none';
    let hint = canvas.parentElement.querySelector('.empty-hint');
    if (!hasData) {
        if (!hint) {
            hint = document.createElement('div');
            hint.className = 'empty-hint';
            hint.textContent = 'No data for this period';
            canvas.parentElement.appendChild(hint);
        }
    } else if (hint) {
        hint.remove();
    }
}

function loadDashboard() {
    const p1 = document.getElementById('p1').value;
    const p2 = document.getElementById('p2').value;
    document.getElementById('loadError').style.display = 'none';

    fetch(`${API_URL}?p1=${encodeURIComponent(p1)}&p2=${encodeURIComponent(p2)}`)
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') throw new Error(data.message || 'error');

            document.getElementById('kpiVisits').textContent = fmt(data.total_visits);
            document.getElementById('kpiPatients').textContent = fmt(data.total_patients);
            document.getElementById('kpiGender').textContent = `${fmt(data.gender.M)} / ${fmt(data.gender.F)}`;
            document.getElementById('kpiLabs').textContent = fmt(data.lab_exams);

            if (data.by_service && data.by_service.length) {
                document.getElementById('kpiTopService').textContent = data.by_service[0].service;
                document.getElementById('kpiTopServiceCount').textContent = `${fmt(data.by_service[0].count)} patients`;
            } else {
                document.getElementById('kpiTopService').textContent = '—';
                document.getElementById('kpiTopServiceCount').textContent = ' ';
            }

            // Daily trend
            destroyIfExists(trendChart);
            const hasTrend = data.daily_trend && data.daily_trend.length > 0;
            renderEmpty('trendChart', hasTrend);
            if (hasTrend) {
                trendChart = new Chart(document.getElementById('trendChart'), {
                    type: 'line',
                    data: {
                        labels: data.daily_trend.map(r => r.date),
                        datasets: [{
                            label: 'Visits',
                            data: data.daily_trend.map(r => r.count),
                            borderColor: '#FF6B6B',
                            backgroundColor: 'rgba(255,107,107,0.12)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 3,
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            // Patients by provider (from diag_client.user)
            destroyIfExists(providerChart);
            const hasProvider = data.by_provider && data.by_provider.length > 0;
            renderEmpty('providerChart', hasProvider);
            if (hasProvider) {
                providerChart = new Chart(document.getElementById('providerChart'), {
                    type: 'bar',
                    data: {
                        labels: data.by_provider.map(r => r.provider),
                        datasets: [{
                            label: 'Patients',
                            data: data.by_provider.map(r => r.count),
                            backgroundColor: data.by_provider.map((_, i) => palette[i % palette.length]),
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            // By service
            destroyIfExists(serviceChart);
            const hasService = data.by_service && data.by_service.length > 0;
            renderEmpty('serviceChart', hasService);
            if (hasService) {
                serviceChart = new Chart(document.getElementById('serviceChart'), {
                    type: 'pie',
                    data: {
                        labels: data.by_service.map(r => r.service),
                        datasets: [{
                            label: 'Patients',
                            data: data.by_service.map(r => r.count),
                            backgroundColor: data.by_service.map((_, i) => palette[i % palette.length]),
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }

            // Insurance
            destroyIfExists(insuranceChart);
            const hasIns = data.insurance && data.insurance.length > 0;
            renderEmpty('insuranceChart', hasIns);
            if (hasIns) {
                insuranceChart = new Chart(document.getElementById('insuranceChart'), {
                    type: 'doughnut',
                    data: {
                        labels: data.insurance.map(r => r.insurance),
                        datasets: [{ data: data.insurance.map(r => r.count), backgroundColor: palette }]
                    },
                    options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                });
            }

            // Top diagnoses
            destroyIfExists(diagChart);
            const hasDiag = data.top_diagnoses && data.top_diagnoses.length > 0;
            renderEmpty('diagChart', hasDiag);
            if (hasDiag) {
                /* 12 Nov 2026: compact: about 26 px per diagnosis instead of a fixed 220 px box */
                document.getElementById('diagWrap').style.setProperty('height', Math.max(70, data.top_diagnoses.length * 26 + 30) + 'px', 'important');
                diagChart = new Chart(document.getElementById('diagChart'), {
                    type: 'bar',
                    data: {
                        labels: data.top_diagnoses.map(r => r.diagnosis),
                        datasets: [{
                            label: 'Cases',
                            data: data.top_diagnoses.map(r => r.count),
                            backgroundColor: '#667eea',
                            borderRadius: 4,
                            barThickness: 16,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('loadError').style.display = 'block';
        });
}

document.getElementById('p1').value = todayStr(-6);
document.getElementById('p2').value = todayStr(0);
document.getElementById('applyBtn').addEventListener('click', loadDashboard);

loadDashboard();
</script>

</body>
</html>
