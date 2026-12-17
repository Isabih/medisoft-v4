<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

$user = $_SESSION['valid_user'];
$name = $_SESSION['name'];

// Ensure cbhi_verification_notes table exists with correct structure
$check_table = "SHOW TABLES LIKE 'cbhi_verification_notes'";
$table_exists = mysqli_query($link, $check_table);

if (mysqli_num_rows($table_exists) == 0) {
    // Table doesn't exist, create it
    $create_table = "CREATE TABLE `cbhi_verification_notes` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `client_id` varchar(50) NOT NULL,
      `visit_date` date NOT NULL,
      `ver_status` int(1) DEFAULT 0 COMMENT '0=Pending, 1=Approved, 2=Rejected, 3=Flagged',
      `notes` text DEFAULT NULL,
      `voucher_rssb` varchar(100) DEFAULT NULL,
      `verified_by` varchar(100) DEFAULT NULL,
      `verified_at` datetime DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `unique_visit` (`client_id`, `visit_date`),
      KEY `idx_client_id` (`client_id`),
      KEY `idx_visit_date` (`visit_date`),
      KEY `idx_ver_status` (`ver_status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($link, $create_table);
} else {
    // Table exists, check if it has the required columns
    $check_columns = "SHOW COLUMNS FROM cbhi_verification_notes LIKE 'ver_status'";
    $column_exists = mysqli_query($link, $check_columns);
    
    if (mysqli_num_rows($column_exists) == 0) {
        // Column missing, drop and recreate table
        mysqli_query($link, "DROP TABLE IF EXISTS cbhi_verification_notes");
        $create_table = "CREATE TABLE `cbhi_verification_notes` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `client_id` varchar(50) NOT NULL,
          `visit_date` date NOT NULL,
          `ver_status` int(1) DEFAULT 0 COMMENT '0=Pending, 1=Approved, 2=Rejected, 3=Flagged',
          `notes` text DEFAULT NULL,
          `voucher_rssb` varchar(100) DEFAULT NULL,
          `verified_by` varchar(100) DEFAULT NULL,
          `verified_at` datetime DEFAULT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          UNIQUE KEY `unique_visit` (`client_id`, `visit_date`),
          KEY `idx_client_id` (`client_id`),
          KEY `idx_visit_date` (`visit_date`),
          KEY `idx_ver_status` (`ver_status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        mysqli_query($link, $create_table);
    }
}

// Date filtering
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$month_filter = isset($_GET['month_filter']) ? $_GET['month_filter'] : '';

if ($month_filter) {
    $start_date = $month_filter . '-01';
    $end_date = date('Y-m-t', strtotime($month_filter . '-01'));
}

// 17 Dec 2026: only accept real dates (they go into the SQL below) and keep start <= end
$ms_valid_day = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false; };
if (!$ms_valid_day($start_date)) $start_date = date('Y-m-01');
if (!$ms_valid_day($end_date))   $end_date   = date('Y-m-d');
if ($start_date > $end_date) { $tmp = $start_date; $start_date = $end_date; $end_date = $tmp; }
if (!preg_match('/^\d{4}-\d{2}$/', (string)$month_filter)) $month_filter = '';

// 17 Dec 2026: speed. With "insured = 1 AND deleted = 0" MySQL picks the insured/deleted index and
// scans every insured order (~5 s per query for one month). Use an index that starts with `date`
// instead (~0.5 s). The name is looked up because it can differ between installs.
$ord_ix = '';
if ($ixr = mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));

// Handle PDF export
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    require_once __DIR__ . '/../vendor/autoload.php';
    
    // Generate PDF report
    $sql_report = "SELECT 
                      o.client_id,
                      o.date,
                      MAX(p.beneficiary) as beneficiary,
                      MAX(p.insurance_code) as insurance_code,
                      MAX(u.username) as nurse_name,
                      MAX(vn.ver_status) as ver_status,
                      MAX(vn.notes) as notes,
                      MAX(vn.voucher_rssb) as voucher_rssb,
                      SUM(CASE WHEN o.type = 'consultation' THEN o.quantity * o.unityp ELSE 0 END) as cat_cons,
                      SUM(CASE WHEN o.type = 'laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as cat_lab,
                      SUM(CASE WHEN o.type = 'med' THEN o.quantity * o.unityp ELSE 0 END) as cat_med,
                      SUM(CASE WHEN o.type = 'consommable' THEN o.quantity * o.unityp ELSE 0 END) as cat_consum,
                      SUM(CASE WHEN o.type = 'soins' THEN o.quantity * o.unityp ELSE 0 END) as cat_soins,
                      SUM(CASE WHEN o.type = 'hospitalisation' THEN o.quantity * o.unityp ELSE 0 END) as cat_hosp,
                      SUM(CASE WHEN o.type = 'ambulance' THEN o.quantity * o.unityp ELSE 0 END) as cat_amb,
                      SUM(CASE WHEN o.type = 'TM' THEN o.quantity * o.unityp ELSE 0 END) as cat_tm,
                      SUM(CASE WHEN o.type NOT IN ('consultation','laboratoire','med','consommable','soins','hospitalisation','ambulance','TM') THEN o.quantity * o.unityp ELSE 0 END) as cat_other,
                      SUM(o.quantity * o.unityp) as total_amount
                   FROM orders o{$ord_ix}
                   JOIN patients p ON o.client_id = p.patient_id
                   LEFT JOIN users u ON o.user = u.id
                   LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                   WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.insured = 1 AND o.deleted = 0
                   GROUP BY o.client_id, o.date
                   ORDER BY MAX(o.time) DESC";
    $report_res = mysqli_query($link, $sql_report);
    
    // Create PDF
    $mpdf = new \Mpdf\Mpdf();
    $html = '<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        h1 { color: #2563eb; border-bottom: 2px solid #2563eb; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #f8fafc; padding: 10px; text-align: left; font-weight: bold; border: 1px solid #e2e8f0; }
        td { padding: 10px; border: 1px solid #e2e8f0; }
        .header { margin-bottom: 30px; }
        .summary { background: #f0f9ff; padding: 15px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>CBHI Claims Verification Report</h1>
        <p><strong>Period:</strong> ' . $display_range . '</p>
        <p><strong>Generated:</strong> ' . date('d M Y H:i') . '</p>
        <p><strong>Generated By:</strong> ' . htmlspecialchars($name) . '</p>
    </div>';
    
    // Summary statistics
    $status_counts = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
    $total_amount = 0;
    $total_claims = 0;
    
    while ($row = mysqli_fetch_assoc($report_res)) {
        $total_claims++;
        $status = (int)($row['ver_status'] ?? 0);
        $status_counts[$status]++;
        $total_amount += $row['total_amount'];
    }
    
    mysqli_data_seek($report_res, 0);
    
    $html .= '<div class="summary">
        <h2>Summary Statistics</h2>
        <p><strong>Total Claims:</strong> ' . $total_claims . '</p>
        <p><strong>Total Amount Claimed:</strong> RWF ' . number_format($total_amount) . '</p>
        <p><strong>Approved:</strong> ' . $status_counts[1] . ' (' . ($total_claims > 0 ? round(($status_counts[1] / $total_claims) * 100) : 0) . '%)</p>
        <p><strong>Rejected:</strong> ' . $status_counts[2] . '</p>
        <p><strong>Pending:</strong> ' . $status_counts[0] . '</p>
    </div>';
    
    $html .= '<table>
        <thead>
            <tr>
                <th>Patient</th>
                <th>Visit Date</th>
                <th>CBHI Code</th>
                <th>Voucher</th>
                <th>Status</th>
                <th>Total (RWF)</th>
            </tr>
        </thead>
        <tbody>';
    
    while ($row = mysqli_fetch_assoc($report_res)) {
        $status_text = ($row['ver_status'] == 1) ? 'APPROVED' : (($row['ver_status'] == 2) ? 'REJECTED' : (($row['ver_status'] == 3) ? 'FLAGGED' : 'PENDING'));
        $html .= '<tr>
            <td>' . htmlspecialchars($row['beneficiary']) . '</td>
            <td>' . date('d M Y', strtotime($row['date'])) . '</td>
            <td>' . ($row['insurance_code'] ?: 'N/A') . '</td>
            <td>' . ($row['voucher_rssb'] ?: '-') . '</td>
            <td>' . $status_text . '</td>
            <td>' . number_format($row['total_amount']) . '</td>
        </tr>';
    }
    
    $html .= '</tbody></table></body></html>';
    
    $mpdf->WriteHTML($html);
    $mpdf->Output('CBHI_Report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

// Report Queries

// Daily CBHI Summary
$daily_summary_sql = "SELECT o.date, 
                             COUNT(DISTINCT o.client_id) as daily_patients,
                             SUM(o.quantity * o.unityp) as daily_amount,
                             SUM(CASE WHEN vn.ver_status = 1 THEN 1 ELSE 0 END) as approved,
                             SUM(CASE WHEN vn.ver_status = 2 THEN 1 ELSE 0 END) as rejected
                      FROM orders o{$ord_ix}
                      LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                      WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.insured = 1 AND o.deleted = 0
                      GROUP BY o.date
                      ORDER BY o.date DESC";
$daily_summary_res = mysqli_query($link, $daily_summary_sql);

// Category Breakdown
$category_breakdown_sql = "SELECT 
                               o.type,
                               SUM(o.quantity * o.unityp) as total_amount,
                               COUNT(*) as item_count
                          FROM orders o{$ord_ix}
                          WHERE o.date BETWEEN '$start_date' AND '$end_date' 
                            AND o.insured = 1 
                            AND o.deleted = 0
                          GROUP BY o.type
                          ORDER BY total_amount DESC";
$category_breakdown_res = mysqli_query($link, $category_breakdown_sql);

// Rejection Reasons Analysis
$rejection_reasons_sql = "SELECT
                             vn.notes as rejection_reason,
                             COUNT(*) as count
                          FROM cbhi_verification_notes vn
                          WHERE vn.ver_status = 2
                            AND vn.visit_date BETWEEN '$start_date' AND '$end_date'
                          GROUP BY vn.notes
                          ORDER BY count DESC
                          LIMIT 10";
$rejection_reasons_res = mysqli_query($link, $rejection_reasons_sql);

// Detailed Rejected Invoices
$rejected_invoices_sql = "SELECT
                             o.client_id,
                             o.date,
                             MAX(p.beneficiary) as beneficiary,
                             MAX(p.insurance_code) as insurance_code,
                             MAX(vn.notes) as rejection_reason,
                             MAX(vn.voucher_rssb) as voucher_rssb,
                             MAX(vn.verified_at) as rejected_at,
                             MAX(u.username) as verified_by,
                             SUM(o.quantity * o.unityp) as total_amount
                          FROM orders o
                          JOIN patients p ON o.client_id = p.patient_id
                          JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                          LEFT JOIN users u ON vn.verified_by = u.username
                          WHERE vn.ver_status = 2
                            AND vn.visit_date BETWEEN '$start_date' AND '$end_date'
                            AND o.insured = 1
                            AND o.deleted = 0
                          GROUP BY o.client_id, o.date
                          ORDER BY vn.verified_at DESC
                          LIMIT 50";
$rejected_invoices_res = mysqli_query($link, $rejected_invoices_sql);

// Revenue vs CBHI Claims
$revenue_sql = "SELECT 
                   SUM(CASE WHEN o.insured = 1 THEN o.quantity * o.unityp ELSE 0 END) as cbhi_claims,
                   SUM(CASE WHEN o.insured = 0 THEN o.quantity * o.unityp ELSE 0 END) as private_revenue,
                   SUM(o.quantity * o.unityp) as total_revenue
                FROM orders o
                WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0";
$revenue_res = mysqli_query($link, $revenue_sql);
$revenue_data = mysqli_fetch_assoc($revenue_res);

// Top Providers
$top_providers_sql = "SELECT 
                         MAX(u.username) as provider_name,
                         COUNT(DISTINCT o.client_id) as patients_served,
                         SUM(o.quantity * o.unityp) as total_amount
                      FROM orders o{$ord_ix}
                      LEFT JOIN users u ON o.user = u.id
                      WHERE o.date BETWEEN '$start_date' AND '$end_date' 
                        AND o.insured = 1 
                        AND o.deleted = 0
                      GROUP BY o.user
                      ORDER BY patients_served DESC
                      LIMIT 10";
$top_providers_res = mysqli_query($link, $top_providers_sql);
?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --success: #16a34a;
            --danger: #dc2626;
            --warning: #f59e0b;
            --pending: #f97316;
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --sidebar: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f9; color: var(--text-main); line-height: 1.5; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 280px; background: var(--sidebar); color: white; padding: 32px 20px; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; }
        .logo-area { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding: 0 12px; }
        .logo-area img { height: 40px; border-radius: 8px; }
        .logo-text { font-size: 20px; font-weight: 700; }
        
        .nav-menu { flex: 1; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3); }

        .sidebar-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; }

        /* Main Content */
        .main-wrapper { flex: 1; margin-left: 280px; padding: 32px; min-width: 0; }
        
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h1 { font-size: 24px; font-weight: 700; color: #0f172a; }
        .page-header p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }

        /* Metrics Grid */
        .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .metric-card { background: var(--card); padding: 24px; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .metric-card:hover { transform: translateY(-4px); }
        .metric-title { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; margin-bottom: 12px; }
        .metric-value { font-size: 28px; font-weight: 800; color: #0f172a; }
        .metric-subtitle { font-size: 12px; color: var(--text-muted); margin-top: 8px; }

        /* Charts Section */
        .charts-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 24px; margin-bottom: 30px; }
        .chart-card { background: var(--card); border-radius: 16px; border: 1px solid var(--border); padding: 24px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .chart-title { font-weight: 700; font-size: 18px; color: #0f172a; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        .chart-title i { color: var(--primary); }

        /* Report Panels */
        .report-panel { background: var(--card); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #fbfcfd; }
        .panel-title { font-weight: 700; font-size: 18px; color: #0f172a; }
        
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 16px 24px; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 16px 24px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tr:hover { background: #fbfcfd; }

        .btn-action { padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border); background: white; cursor: pointer; color: var(--text-main); transition: all 0.2s; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-weight: 600; }
        .btn-action:hover { color: var(--primary); border-color: var(--primary); background: #f0f9ff; }
        .btn-primary { background: var(--primary); color: white; border: none; }
        .btn-primary:hover { background: #1d4ed8; color: white; }

        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        .badge-success { background: #f0fdf4; color: #15803d; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
    </style>
    <style>
        /* 17 Dec 2026: same chrome as the other Medisoft modules (navy sidebar, blue accents) and a more compact page */
        body { background: #F3F6FB; font-size: 13.5px; }
        .sidebar { width: 220px; padding: 18px 12px; background: linear-gradient(180deg, #1F3B70 0%, #172E57 100%); box-shadow: 2px 0 10px rgba(15, 32, 66, .12); }
        .logo-area { margin-bottom: 22px; padding: 0 6px; gap: 10px; }
        .logo-area img { height: 34px !important; border-radius: 6px !important; background: #fff; }
        .logo-text { font-size: 16px; }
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
        .main-wrapper > .page-header > div > a.btn-action { background: #fff !important; color: #1D5FC4 !important; }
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
                <span style="font-size: 10px; color: #94a3b8; font-weight: 500;">CBHI CLAIMS</span>
            </div>
        </div>
        <div class="nav-menu">
            <?= cbhi_nav_links('reports') ?>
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
                <h1 style="margin: 0; font-size: 26px;">Reports & Analytics</h1>
                <p style="margin: 0;">Performance tracking for <span style="color: var(--primary); font-weight: 600;"><?= $display_range ?></span></p>
            </div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <form method="GET" style="display: flex; gap: 10px; align-items: center; background: white; padding: 10px; border-radius: 12px; border: 1px solid var(--border);">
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
                <a href="?export=pdf&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn-action" style="background: #0f172a; color: white; border: none;">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </a>
            </div>
        </div>

        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-title">CBHI Claims</div>
                <div class="metric-value" style="color: var(--primary);">RWF <?= number_format($revenue_data['cbhi_claims']) ?></div>
                <p class="metric-subtitle">Total Insurance Billing</p>
            </div>
            <div class="metric-card">
                <div class="metric-title">Private Revenue</div>
                <div class="metric-value">RWF <?= number_format($revenue_data['private_revenue']) ?></div>
                <p class="metric-subtitle">Cash & Other Insurance</p>
            </div>
            <div class="metric-card">
                <div class="metric-title">Total Revenue</div>
                <div class="metric-value" style="color: #0f172a;">RWF <?= number_format($revenue_data['total_revenue']) ?></div>
                <p class="metric-subtitle">Gross Facility Revenue</p>
            </div>
            <div class="metric-card">
                <div class="metric-title">CBHI Share</div>
                <div class="metric-value"><?= $revenue_data['total_revenue'] > 0 ? round(($revenue_data['cbhi_claims'] / $revenue_data['total_revenue']) * 100) : 0 ?>%</div>
                <p class="metric-subtitle">Of Total Gross Revenue</p>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-chart-line"></i> Daily Claims Trend</div>
                <div style="height: 300px;"><canvas id="dailyTrendChart"></canvas></div>
            </div>
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-chart-pie"></i> Service Category Breakdown</div>
                <div style="height: 300px;"><canvas id="categoryChart"></canvas></div>
            </div>
        </div>

        <div class="report-panel">
            <div class="panel-header">
                <div class="panel-title">Daily Performance Summary</div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Visit Date</th>
                            <th>Patients</th>
                            <th>Approved</th>
                            <th>Rejected</th>
                            <th style="text-align: right;">Total Amount (RWF)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($daily_summary_res)): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= date('d M Y', strtotime($row['date'])) ?></td>
                            <td><?= $row['daily_patients'] ?></td>
                            <td><span class="status-badge badge-success"><?= $row['approved'] ?></span></td>
                            <td><span class="status-badge badge-danger"><?= $row['rejected'] ?></span></td>
                            <td style="text-align: right; font-weight: 700; color: var(--primary);"><?= number_format($row['daily_amount']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-coins"></i> Revenue Mix Analysis</div>
                <div style="height: 300px;"><canvas id="revenueChart"></canvas></div>
            </div>
            <div class="chart-card">
                <div class="chart-title"><i class="fas fa-user-nurse"></i> Provider Productivity</div>
                <div style="height: 300px;"><canvas id="providersChart"></canvas></div>
            </div>
        </div>

        <?php if (mysqli_num_rows($rejection_reasons_res) > 0): ?>
        <div class="charts-grid">
            <div class="chart-card" style="grid-column: span 2;">
                <div class="chart-title"><i class="fas fa-exclamation-triangle"></i> Rejection Reasons Analysis</div>
                <div style="height: 300px;"><canvas id="rejectionReasonsChart"></canvas></div>
            </div>
        </div>
        <?php endif; ?>

        <div class="report-panel">
            <div class="panel-header">
                <div class="panel-title">Provider Performance Ranking</div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Provider / User</th>
                            <th>Patients Served</th>
                            <th style="text-align: right;">Billing Value (RWF)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($top_providers_res)): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= htmlspecialchars($row['provider_name'] ?: 'System User') ?></td>
                            <td><?= $row['patients_served'] ?></td>
                            <td style="text-align: right; font-weight: 700;"><?= number_format($row['total_amount']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (mysqli_num_rows($rejection_reasons_res) > 0): ?>
        <div class="report-panel">
            <div class="panel-header">
                <div class="panel-title">Top Reasons for Rejection</div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Observation / Reason</th>
                            <th style="text-align: right;">Occurrences</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($rejection_reasons_res)): ?>
                        <tr>
                            <td style="font-weight: 500;"><?= htmlspecialchars($row['rejection_reason'] ?: 'Unspecified') ?></td>
                            <td style="text-align: right; color: var(--danger); font-weight: 700;"><?= $row['count'] ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($rejected_invoices_res) > 0): ?>
        <div class="report-panel">
            <div class="panel-header">
                <div class="panel-title">Rejected Invoices Details</div>
                <span class="status-badge badge-danger"><?= mysqli_num_rows($rejected_invoices_res) ?> Rejected</span>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>CBHI Code</th>
                            <th>Visit Date</th>
                            <th>Rejection Reason</th>
                            <th>Rejected By</th>
                            <th>Rejected At</th>
                            <th style="text-align: right;">Amount (RWF)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($rejected_invoices_res)): ?>
                        <tr>
                            <td style="font-weight: 600;"><?= htmlspecialchars($row['beneficiary']) ?></td>
                            <td><?= $row['insurance_code'] ?: 'N/A' ?></td>
                            <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                            <td style="color: var(--danger); font-weight: 500;"><?= htmlspecialchars($row['rejection_reason'] ?: 'Not specified') ?></td>
                            <td><?= htmlspecialchars($row['verified_by'] ?: 'System') ?></td>
                            <td><?= $row['rejected_at'] ? date('d M Y H:i', strtotime($row['rejected_at'])) : '-' ?></td>
                            <td style="text-align: right; font-weight: 700;"><?= number_format($row['total_amount']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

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
                    label: 'Claim Amount',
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
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: v => v >= 1000 ? (v/1000)+'k' : v } },
                    x: { grid: { display: false } }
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

        // Revenue Comparison Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: ['Insurance (CBHI)', 'Private/Cash'],
                datasets: [{
                    data: [<?= $revenue_data['cbhi_claims'] ?>, <?= $revenue_data['private_revenue'] ?>],
                    backgroundColor: ['#2563eb', '#16a34a'],
                    borderRadius: 8,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Top Providers Chart
        const providersCtx = document.getElementById('providersChart').getContext('2d');
        <?php mysqli_data_seek($top_providers_res, 0); ?>
        const providersDataArr = <?= json_encode(mysqli_fetch_all($top_providers_res, MYSQLI_ASSOC)) ?>;

        new Chart(providersCtx, {
            type: 'bar',
            data: {
                labels: providersDataArr.map(d => d.provider_name || 'System'),
                datasets: [{
                    label: 'Patients',
                    data: providersDataArr.map(d => d.patients_served),
                    backgroundColor: 'rgba(37, 99, 235, 0.2)',
                    borderColor: '#2563eb',
                    borderWidth: 2,
                    borderRadius: 4
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#f1f5f9' } },
                    y: { grid: { display: false } }
                }
            }
        });

        // Rejection Reasons Analysis Chart
        <?php mysqli_data_seek($rejection_reasons_res, 0); ?>
        const rejectionReasonsCtx = document.getElementById('rejectionReasonsChart');
        if (rejectionReasonsCtx) {
            const rejectionReasonsData = <?= json_encode(mysqli_fetch_all($rejection_reasons_res, MYSQLI_ASSOC)) ?>;
            new Chart(rejectionReasonsCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: rejectionReasonsData.map(d => d.rejection_reason || 'Unspecified').slice(0, 10),
                    datasets: [{
                        label: 'Count',
                        data: rejectionReasonsData.map(d => d.count),
                        backgroundColor: ['#dc2626', '#ef4444', '#f87171', '#fca5a5', '#fecaca', '#fee2e2', '#b91c1c', '#991b1b', '#7f1d1d', '#450a0a'],
                        borderRadius: 8,
                        barThickness: 40
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { callback: v => v >= 1000 ? (v/1000)+'k' : v } },
                        y: { grid: { display: false } }
                    }
                }
            });
        }
    </script>
</body>
</html>
