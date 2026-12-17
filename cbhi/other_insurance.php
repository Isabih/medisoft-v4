<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['valid_user'];
$name = $_SESSION['name'];

// Date range filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$month_filter = isset($_GET['month_filter']) ? $_GET['month_filter'] : '';

if ($month_filter) {
    $start_date = $month_filter . '-01';
    $end_date = date('Y-m-t', strtotime($month_filter . '-01'));
}

// 17 Dec 2026: only accept real dates (they go into the SQL below) and keep start <= end
$ms_valid_day = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; };
if (!$ms_valid_day($start_date)) $start_date = date('Y-m-d', strtotime('-30 days'));
if (!$ms_valid_day($end_date))   $end_date   = date('Y-m-d');
if ($start_date > $end_date) { $tmp = $start_date; $start_date = $end_date; $end_date = $tmp; }
if (!preg_match('/^\d{4}-\d{2}$/', (string)$month_filter)) $month_filter = '';

// 17 Dec 2026: speed. With "insured = 0 AND deleted = 0" MySQL picks the insured/deleted index and
// scans every non-insured order (~5-7 s per query for one month). Use an index that starts with `date`
// instead. The name is looked up because it can differ between installs.
$ord_ix = '';
if ($ixr = mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));

// Insurance selection
$selected_insurance_id = isset($_GET['insurance_id']) ? intval($_GET['insurance_id']) : 0;

// Fetch list of insurances
$insurances_sql = "SELECT id, insurance FROM insurances ORDER BY insurance ASC";
$insurances_res = mysqli_query($link, $insurances_sql);
$insurances_list = [];
while ($row = mysqli_fetch_assoc($insurances_res)) {
    $insurances_list[] = $row;
}

// Get selected insurance name
$selected_insurance_name = "All Insurances";
if ($selected_insurance_id > 0) {
    foreach ($insurances_list as $ins) {
        if ($ins['id'] == $selected_insurance_id) {
            $selected_insurance_name = $ins['insurance'];
            break;
        }
    }
}

// Insurance filter - non-CBHI only
if ($selected_insurance_id > 0) {
    $insurance_filter = " AND o.insured = 0 AND EXISTS (SELECT 1 FROM patients p WHERE p.patient_id = o.client_id AND p.insurance_id = $selected_insurance_id)";
} else {
    $insurance_filter = " AND o.insured = 0";
}

// Revenue data
$revenue_sql = "SELECT 
                   SUM(CASE WHEN o.insured = 1 THEN o.quantity * o.unityp ELSE 0 END) as cbhi_claims,
                   SUM(CASE WHEN o.insured = 0 THEN o.quantity * o.unityp ELSE 0 END) as private_revenue,
                   SUM(o.quantity * o.unityp) as total_revenue
                FROM orders o
                WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0";
$revenue_res = mysqli_query($link, $revenue_sql);
$revenue_data = mysqli_fetch_assoc($revenue_res);

// Daily summary for other insurances
$daily_summary_sql = "SELECT o.date, 
                             COUNT(DISTINCT o.client_id) as daily_patients,
                             SUM(o.quantity * o.unityp) as daily_amount
                      FROM orders o{$ord_ix}
                      WHERE o.date BETWEEN '$start_date' AND '$end_date'$insurance_filter AND o.deleted = 0
                      GROUP BY o.date
                      ORDER BY o.date DESC";
$daily_summary_res = mysqli_query($link, $daily_summary_sql);

// Category breakdown
$category_breakdown_sql = "SELECT o.type, SUM(o.quantity * o.unityp) as total_amount
                           FROM orders o{$ord_ix}
                           WHERE o.date BETWEEN '$start_date' AND '$end_date'$insurance_filter AND o.deleted = 0
                           GROUP BY o.type
                           ORDER BY total_amount DESC";
$category_breakdown_res = mysqli_query($link, $category_breakdown_sql);

// Top services
$top_services_sql = "SELECT o.service, SUM(o.quantity * o.unityp) as total_amount, COUNT(*) as count
                     FROM orders o{$ord_ix}
                     WHERE o.date BETWEEN '$start_date' AND '$end_date'$insurance_filter AND o.deleted = 0
                     GROUP BY o.service
                     ORDER BY total_amount DESC
                     LIMIT 10";
$top_services_res = mysqli_query($link, $top_services_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Other Insurances Report - Medisoft</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap');
        
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #10b981;
            --text: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --bg: #f8fafc;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: var(--text);
        }
        
        .sidebar {
            width: 260px;
            height: 100vh;
            background: white;
            border-right: 1px solid var(--border);
            position: fixed;
            left: 0;
            top: 0;
            display: flex;
            flex-direction: column;
            padding: 20px;
        }
        
        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 32px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .logo-text {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
        }
        
        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-muted);
            font-weight: 500;
            transition: all 0.2s;
        }
        
        .nav-link:hover {
            background: #f1f5f9;
            color: var(--primary);
        }
        
        .nav-link.active {
            background: var(--primary);
            color: white;
        }
        
        .sidebar-footer {
            border-top: 1px solid var(--border);
            padding-top: 20px;
        }
        
        .main-wrapper {
            margin-left: 260px;
            padding: 32px;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        
        .metric-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        
        .metric-title {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .metric-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text);
        }
        
        .metric-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }
        
        .chart-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        
        .chart-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text);
        }
        
        .btn-action {
            padding: 10px 20px;
            border-radius: 10px;
            border: 1px solid var(--border);
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
            border: none;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        th {
            background: #f8fafc;
            font-weight: 600;
            font-size: 13px;
            color: var(--text-muted);
        }
        
        td {
            font-size: 14px;
        }
    </style>
    <style>
        /* 17 Dec 2026: same chrome as the other Medisoft modules (navy sidebar, blue accents) and a more compact page */
        body { background: #F3F6FB; font-size: 13.5px; }
        .sidebar { width: 220px; padding: 18px 12px; background: linear-gradient(180deg, #1F3B70 0%, #172E57 100%); box-shadow: 2px 0 10px rgba(15, 32, 66, .12); }
        .logo-area { margin-bottom: 22px; padding: 0 6px; gap: 10px; }
        .logo-area img { height: 34px !important; border-radius: 6px !important; background: #fff; }
        .logo-text { font-size: 16px; }
        .sidebar { border-right: 0 !important; color: #fff; }
        .logo-area { border-bottom-color: rgba(255,255,255,.14) !important; }
        .logo-text { color: #fff !important; }
        .logo-area span[style*="font-size: 10px"] { color: rgba(255,255,255,.7) !important; }
        .sidebar-footer, .sidebar-footer div { color: #fff !important; }
        .nav-link { padding: 9px 12px; margin-bottom: 4px; border-radius: 8px; font-size: 13.5px; color: rgba(255,255,255,.78); }
        .nav-link i { font-size: 15px; width: 20px; }
        .nav-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .nav-link.active { background: #2C7BE5; box-shadow: 0 3px 10px rgba(44, 123, 229, .35); }
        .sidebar-footer { padding-top: 12px; border-top-color: rgba(255,255,255,.14); }
        .main-wrapper { margin-left: 220px; padding: 18px 22px; }
        .main-wrapper > .page-header { padding: 12px 16px !important; border-radius: 12px !important; margin-bottom: 14px !important; gap: 14px; flex-wrap: wrap;
            background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%) !important; border: 0 !important; box-shadow: 0 8px 20px rgba(27, 59, 111, .18) !important; }
        .main-wrapper > .page-header h1 { font-size: 19px !important; color: #fff !important; }
        .main-wrapper > .page-header p { font-size: 12px !important; color: rgba(255,255,255,.85) !important; }
        .main-wrapper > .page-header p span { color: #fff !important; }
        .main-wrapper > .page-header form { padding: 6px 8px !important; border: 0 !important; border-radius: 10px !important; gap: 8px !important; }
        .main-wrapper > .page-header form input, .main-wrapper > .page-header form select { padding: 5px 8px !important; font-size: 12.5px !important; }
        .main-wrapper > .page-header .btn-action { padding: 6px 12px; border-radius: 8px; font-size: 12.5px; }
        .main-wrapper > .page-header .btn-primary { background: #1D5FC4; }
        .main-wrapper > .page-header > div[style*="margin-top"] { margin-top: 10px !important; }
        .main-wrapper > .page-header form select[name="insurance_id"] { min-width: 140px !important; }
        .main-wrapper > .chart-card table { width: 100%; border-collapse: collapse; }
        .metrics-grid { gap: 12px; margin-bottom: 14px; }
        .metric-card { padding: 12px 14px; border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .metric-card:hover { transform: none; }
        .metric-title { font-size: 12px; margin-bottom: 6px; }
        .metric-value { font-size: 22px; }
        .metric-subtitle { margin-top: 4px; }
        .charts-grid { gap: 14px; margin-bottom: 14px; }
        .chart-card { padding: 14px 16px; border-radius: 10px; }
        .chart-card div[style*="height: 300px"] { height: 240px !important; }
        .chart-title { font-size: 14.5px; margin-bottom: 10px; }
        .report-panel { border-radius: 10px; margin-bottom: 14px; }
        .panel-header { padding: 10px 14px; }
        .panel-title { font-size: 14.5px; }
        th { padding: 9px 12px; font-size: 11px; }
        td { padding: 8px 12px; font-size: 13px; }
        @media (max-width: 1200px) { .metrics-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
    <div class="sidebar">
        <div class="logo-area">
            <img src="Medisoft logo.jpeg" alt="Medisoft Logo" style="height: 42px; border-radius: 8px;">
            <div style="display: flex; flex-direction: column;">
                <span class="logo-text" style="line-height: 1;">Medisoft</span>
                <span style="font-size: 10px; color: #94a3b8; font-weight: 500;">OTHER INSURANCES</span>
            </div>
        </div>
        <div class="nav-menu">
            <?= cbhi_nav_links('other') ?>
        </div>
        <div class="sidebar-footer">
            <?php require_once __DIR__ . '/../config/facility_name.php'; $msFac = medisoft_facility_foot_html('inherit', false); if ($msFac !== '') echo '<div style="font-size:11px;opacity:.9;margin-bottom:8px">' . $msFac . '</div>'; /* 17 Dec 2026 */ ?>
            <span data-ms-lang-slot></span>
            <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="page-header" style="background: white; padding: 24px; border-radius: 20px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 32px;">
            <div style="flex: 1;">
                <h1 style="margin: 0; font-size: 26px;"><?= $selected_insurance_id > 0 ? "$selected_insurance_name Report" : "Other Insurances Report" ?></h1>
                <p style="margin: 0;">Revenue tracking for <span style="color: var(--primary); font-weight: 600;"><?= $selected_insurance_name ?></span> in <?= $display_range ?></p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center; margin-top: 20px;">
                <form method="GET" style="display: flex; gap: 10px; align-items: center; background: white; padding: 10px; border-radius: 12px; border: 1px solid var(--border);">
                    <select name="insurance_id" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px; min-width: 150px;" onchange="this.form.submit()">
                        <option value="0" <?= $selected_insurance_id == 0 ? 'selected' : '' ?>>All Insurances</option>
                        <?php foreach ($insurances_list as $ins): ?>
                        <option value="<?= $ins['id'] ?>" <?= $selected_insurance_id == $ins['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ins['insurance']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="start_date" value="<?= $start_date ?>" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px;">
                    <span style="color: var(--text-muted);">to</span>
                    <input type="date" name="end_date" value="<?= $end_date ?>" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px;">
                    <select name="month_filter" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 6px; font-size: 13px;" onchange="this.form.submit()">
                        <option value="">Custom Range...</option>
                        <?php 
                        for ($i = 0; $i < 6; $i++) {
                            $m_val = date('Y-m', strtotime("-$i months"));
                            $m_lbl = date('F Y', strtotime("-$i months"));
                            $sel = ($month_filter == $m_val) ? 'selected' : '';
                            echo "<option value=\"$m_val\" $sel>$m_lbl</option>";
                        }
                        ?>
                    </select>
                    <button type="submit" class="btn-action btn-primary">Apply</button>
                </form>
            </div>
        </div>

        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-title"><?= $selected_insurance_id > 0 ? "$selected_insurance_name Revenue" : "Other Insurances Revenue" ?></div>
                <div class="metric-value" style="color: var(--primary);">RWF <?= number_format($revenue_data['private_revenue']) ?></div>
                <p class="metric-subtitle">Total Non-CBHI Revenue</p>
            </div>
            <div class="metric-card">
                <div class="metric-title"><?= $selected_insurance_id > 0 ? "$selected_insurance_name Share" : "Other Insurances Share" ?></div>
                <div class="metric-value"><?= $revenue_data['total_revenue'] > 0 ? round(($revenue_data['private_revenue'] / $revenue_data['total_revenue']) * 100) : 0 ?>%</div>
                <p class="metric-subtitle">Of Total Facility Revenue</p>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-chart-line"></i> Daily Revenue Trend</div>
                <div style="height: 300px;"><canvas id="dailyTrendChart"></canvas></div>
            </div>
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-chart-pie"></i> Service Category Breakdown</div>
                <div style="height: 300px;"><canvas id="categoryChart"></canvas></div>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-title"><i class="fas fa-list"></i> Top Services</div>
            <table>
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Revenue (RWF)</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($top_services_res)): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['service'] ?: 'N/A') ?></td>
                        <td style="font-weight: 600;">RWF <?= number_format($row['total_amount']) ?></td>
                        <td><?= $row['count'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        Chart.defaults.font.family = "'Outfit', sans-serif";
        Chart.defaults.color = '#64748b';

        // Daily Trend Chart
        const dailyTrendCtx = document.getElementById('dailyTrendChart').getContext('2d');
        <?php 
        mysqli_data_seek($daily_summary_res, 0);
        $daily_data_arr = [];
        while($d = mysqli_fetch_assoc($daily_summary_res)) $daily_data_arr[] = $d;
        ?>
        const dailyData = <?= json_encode(array_reverse($daily_data_arr)) ?>;
        
        new Chart(dailyTrendCtx, {
            type: 'line',
            data: {
                labels: dailyData.map(d => new Date(d.date).toLocaleDateString('en-GB', {day:'2-digit', month:'short'})),
                datasets: [{
                    label: 'Revenue',
                    data: dailyData.map(d => d.daily_amount),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.05)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#fff',
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    /* 17 Dec 2026: the two axes were swapped, so the dates showed as 0, 1, 2 ... */
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: v => v >= 1000 ? (v/1000)+'k' : v } }
                }
            }
        });

        // Category Breakdown Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = <?= json_encode(mysqli_fetch_all($category_breakdown_res, MYSQLI_ASSOC)) ?>;
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: {
                labels: categoryData.map(d => d.type.charAt(0).toUpperCase() + d.type.slice(1)),
                datasets: [{
                    data: categoryData.map(d => d.total_amount),
                    backgroundColor: ['#2563eb', '#16a34a', '#dc2626', '#f59e0b', '#0891b2', '#7c3aed', '#ec4899', '#64748b'],
                    borderWidth: 2,
                    borderColor: '#fff',
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 15, font: { weight: 600 } } } },
                cutout: '70%'
            }
        });
    </script>
</body>
</html>
