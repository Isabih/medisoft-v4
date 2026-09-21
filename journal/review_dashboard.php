<?php
session_start();

if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Review Dashboard - Medisoft HIS</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<style>
    :root {
        --accent-1: #0d6aa8;
        --accent-2: #5fccdf;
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
        background: linear-gradient(180deg, var(--accent-1) 0%, var(--accent-2) 100%);
        border: none;
        color: #fff;
        font-weight: 600;
        border-radius: 10px;
        padding: 8px 20px;
        font-size: 0.85rem;
        box-shadow: 0 4px 12px rgba(13, 106, 168, 0.25);
    }

    .btn-dash:hover {
        opacity: 0.92;
        color: #fff;
    }

    .kpi-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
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
        border-left: 4px solid #28a745;
    }

    .kpi-card.cash { border-left-color: var(--accent-1); }
    .kpi-card.irembo { border-left-color: #667eea; }
    .kpi-card.items { border-left-color: #f6ad55; }

    .kpi-card .label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: var(--muted);
        font-weight: 700;
        margin-bottom: 6px;
    }

    .kpi-card .value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--ink);
        line-height: 1.1;
    }

    .chart-grid {
        display: grid;
        grid-template-columns: 1fr 1.4fr;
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
</style>
</head>

<body>

<div class="dash-title">
    <div>
        <h4><i class="fas fa-chart-pie" style="color:var(--accent-1);"></i>&nbsp; Review Dashboard</h4>
        <p>Cash, debt, and item breakdown for the selected period</p>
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

<div id="loadError">Could not load review data. Please try again.</div>

<div class="kpi-row">
    <div class="kpi-card">
        <div class="label">Total en Caisse</div>
        <div class="value" id="kpiCaisse">—</div>
    </div>
    <div class="kpi-card cash">
        <div class="label">Total Cash</div>
        <div class="value" id="kpiCash">—</div>
    </div>
    <div class="kpi-card irembo">
        <div class="label">Total in Irembo</div>
        <div class="value" id="kpiIrembo">—</div>
    </div>
    <div class="kpi-card items">
        <div class="label">Total Items</div>
        <div class="value" id="kpiItems">—</div>
    </div>
</div>

<div class="chart-grid">
    <div class="chart-card">
        <h6>Top Paid Items</h6>
        <div class="canvas-wrap"><canvas id="itemsChart"></canvas></div>
    </div>
    <div class="chart-card">
        <h6>Patients by Receptionist</h6>
        <div class="canvas-wrap"><canvas id="userChart"></canvas></div>
    </div>
</div>

<div class="chart-card" style="margin-bottom:20px;">
    <h6>Daily Collection Trend (last 3 months)</h6>
    <div class="canvas-wrap" style="height:280px;"><canvas id="monthlyChart"></canvas></div>
</div>

<script>
// Reuses the existing Paid Item Report API (app/api/cashier/analysis/paid_item_report_api.php)
// so all figures match what journal/paid_item_report.php already shows — no new backend logic.
const API_URL = '../app/api/cashier/analysis/paid_item_report_api.php';
const API_USERS_URL = '../app/api/cashier/analysis/patients_by_user_api.php';
const API_DAILY_URL = '../app/api/cashier/analysis/daily_collection_api.php';
const API_PAYMENT_SPLIT_URL = '../app/api/cashier/analysis/payment_method_totals_api.php';
const palette = ['#0d6aa8', '#5fccdf', '#28a745', '#f6ad55', '#dc3545', '#a0aec0', '#667eea', '#38b2ac'];

let itemsChart, userChart, monthlyChart;

function formatMoney(amount) {
    return new Intl.NumberFormat().format(amount || 0) + ' RWF';
}

function todayStr() {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().split('T')[0];
}

function monthStartStr(offsetMonths) {
    const d = new Date();
    d.setDate(1);
    d.setMonth(d.getMonth() + offsetMonths);
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().split('T')[0];
}

function monthLabel(offsetMonths) {
    const d = new Date();
    d.setDate(1);
    d.setMonth(d.getMonth() + offsetMonths);
    return d.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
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

function fetchReport(p1, p2) {
    return fetch(`${API_URL}?p1=${encodeURIComponent(p1)}&p2=${encodeURIComponent(p2)}`)
        .then(res => res.json())
        .then(res => {
            if (!res.ok) throw new Error(res.message || 'error');
            return res.data;
        });
}

function loadDashboard() {
    const p1 = document.getElementById('p1').value;
    const p2 = document.getElementById('p2').value;
    document.getElementById('loadError').style.display = 'none';

    fetchReport(p1, p2)
        .then(data => {
            const musaTotal = parseFloat(data.musa_total || 0);
            const totalItems = parseInt(data.total_items || 0);

            document.getElementById('kpiCaisse').textContent = formatMoney(musaTotal);
            document.getElementById('kpiItems').textContent = totalItems.toLocaleString();

            // Top paid items (pie)
            destroyIfExists(itemsChart);
            const rows = (data.rows || []).slice().sort((a, b) => b.total - a.total).slice(0, 8);
            const hasItems = rows.length > 0;
            renderEmpty('itemsChart', hasItems);
            if (hasItems) {
                itemsChart = new Chart(document.getElementById('itemsChart'), {
                    type: 'pie',
                    data: {
                        labels: rows.map(r => r.item_name),
                        datasets: [{
                            label: 'Total (RWF)',
                            data: rows.map(r => r.total),
                            backgroundColor: rows.map((_, i) => palette[i % palette.length]),
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('loadError').style.display = 'block';
        });
}

function loadDailyTrend() {
    // Last 3 calendar months (2 months ago through today), one line per month,
    // plotted by day-of-month so the months line up for comparison.
    const offsets = [-2, -1, 0];
    const rangeStart = monthStartStr(offsets[0]);
    const rangeEnd = todayStr();

    fetch(`${API_DAILY_URL}?p1=${encodeURIComponent(rangeStart)}&p2=${encodeURIComponent(rangeEnd)}`)
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') throw new Error(res.message || 'error');

            // Bucket "YYYY-MM-DD" totals into { "YYYY-MM": { day: total } }.
            const byMonth = {};
            (res.data || []).forEach(r => {
                const ym = r.date.slice(0, 7);
                const day = parseInt(r.date.slice(8, 10), 10);
                if (!byMonth[ym]) byMonth[ym] = {};
                byMonth[ym][day] = parseFloat(r.total || 0);
            });

            const dayLabels = Array.from({ length: 31 }, (_, i) => i + 1);
            const monthColors = [palette[0], palette[2], palette[4]];

            const datasets = offsets.map((o, idx) => {
                const d = new Date();
                d.setDate(1);
                d.setMonth(d.getMonth() + o);
                const ym = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
                const daysInMonth = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();

                return {
                    label: monthLabel(o),
                    data: dayLabels.map(day => {
                        if (day > daysInMonth) return null;
                        return (byMonth[ym] && byMonth[ym][day]) || 0;
                    }),
                    backgroundColor: monthColors[idx % monthColors.length],
                    borderRadius: 4,
                };
            });

            destroyIfExists(monthlyChart);
            const hasData = datasets.some(ds => ds.data.some(v => v !== null && v > 0));
            renderEmpty('monthlyChart', hasData);
            if (hasData) {
                monthlyChart = new Chart(document.getElementById('monthlyChart'), {
                    type: 'bar',
                    data: { labels: dayLabels.map(String), datasets: datasets },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            x: { title: { display: true, text: 'Day of month' } },
                            y: { beginAtZero: true }
                        }
                    }
                });
            }
        })
        .catch(err => {
            console.error(err);
            renderEmpty('monthlyChart', false);
        });
}

function loadPatientsByUser() {
    const p1 = document.getElementById('p1').value;
    const p2 = document.getElementById('p2').value;

    fetch(`${API_USERS_URL}?p1=${encodeURIComponent(p1)}&p2=${encodeURIComponent(p2)}`)
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') throw new Error(res.message || 'error');

            destroyIfExists(userChart);
            const rows = res.data || [];
            const hasUsers = rows.length > 0;
            renderEmpty('userChart', hasUsers);
            if (hasUsers) {
                userChart = new Chart(document.getElementById('userChart'), {
                    type: 'bar',
                    data: {
                        labels: rows.map(r => r.receptionist),
                        datasets: [{
                            label: 'Patients',
                            data: rows.map(r => r.count),
                            backgroundColor: rows.map((_, i) => palette[i % palette.length]),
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
        })
        .catch(err => console.error(err));
}

function loadPaymentSplit() {
    const p1 = document.getElementById('p1').value;
    const p2 = document.getElementById('p2').value;

    fetch(`${API_PAYMENT_SPLIT_URL}?p1=${encodeURIComponent(p1)}&p2=${encodeURIComponent(p2)}`)
        .then(res => res.json())
        .then(res => {
            if (res.status !== 'success') throw new Error(res.message || 'error');
            document.getElementById('kpiCash').textContent = formatMoney(res.data.cash || 0);
            document.getElementById('kpiIrembo').textContent = formatMoney(res.data.irembo || 0);
        })
        .catch(err => console.error(err));
}

function refreshAll() {
    loadDashboard();
    loadPatientsByUser();
    loadPaymentSplit();
}

document.getElementById('p1').value = monthStartStr(0);
document.getElementById('p2').value = todayStr();
document.getElementById('applyBtn').addEventListener('click', refreshAll);

refreshAll();
loadDailyTrend();
</script>

</body>
</html>
