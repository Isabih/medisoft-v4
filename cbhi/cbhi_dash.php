<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');
require_once __DIR__ . '/cbhi_invoice_helpers.php';

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['valid_user'];
$name = $_SESSION['name'];

// Handle notification fetching
if (isset($_GET['fetch_notifications'])) {
    $sql = "SELECT * FROM cbhi_notifications WHERE is_read = FALSE ORDER BY created_at DESC LIMIT 10";
    $result = mysqli_query($link, $sql);
    $notifications = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $notifications[] = $row;
    }
    header('Content-Type: application/json');
    echo json_encode($notifications);
    exit;
}

// Handle marking notification as read
if (isset($_GET['mark_read'])) {
    $notification_id = intval($_GET['mark_read']);
    $sql = "UPDATE cbhi_notifications SET is_read = TRUE WHERE id = $notification_id";
    mysqli_query($link, $sql);
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Handle explanation submission
if (isset($_POST['submit_explanation'])) {
    $client_id = mysqli_real_escape_string($link, $_POST['client_id']);
    $date = mysqli_real_escape_string($link, $_POST['date']);
    $explanation = mysqli_real_escape_string($link, $_POST['explanation']);
    
    // Create table if not exists
    $create_table = "CREATE TABLE IF NOT EXISTS cbhi_explanations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id VARCHAR(50),
        visit_date DATE,
        explanation TEXT,
        submitted_by VARCHAR(100),
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    mysqli_query($link, $create_table);
    
    // Insert explanation
    $insert_sql = "INSERT INTO cbhi_explanations (client_id, visit_date, explanation, submitted_by) 
                    VALUES ('$client_id', '$date', '$explanation', '$user')";
    mysqli_query($link, $insert_sql);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// ── AJAX: Trend chart data endpoint ──────────────────────────────────────────
if (isset($_GET['trend_ajax'])) {
    $range = $_GET['range'] ?? '';
    if ($range === '3m') {
        $t_start = date('Y-m-d', strtotime('-3 months'));
        $t_end   = date('Y-m-d');
    } elseif ($range === '6m') {
        $t_start = date('Y-m-d', strtotime('-6 months'));
        $t_end   = date('Y-m-d');
    } elseif ($range === '12m') {
        $t_start = date('Y-m-d', strtotime('-12 months'));
        $t_end   = date('Y-m-d');
    } else {
        $t_start = isset($_GET['start']) ? $_GET['start'] : date('Y-m-01');
        $t_end   = isset($_GET['end'])   ? $_GET['end']   : date('Y-m-d');
    }
    $t_start = mysqli_real_escape_string($link, $t_start);
    $t_end   = mysqli_real_escape_string($link, $t_end);

    /* 17 Dec 2026: the chart data is kept 10 minutes (it covers months; a few minutes old is fine) */
    $cacheFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'medisoft_cbhi_trend_' . md5((defined('DB_NAME') ? DB_NAME : '') . '|' . $t_start . '|' . $t_end) . '.json';
    if (is_file($cacheFile) && time() - (int) @filemtime($cacheFile) < 600 && ($cached = @file_get_contents($cacheFile)) !== false) {
        header('Content-Type: application/json');
        echo $cached;
        exit;
    }
    $ajax_sql = "SELECT DATE_FORMAT(o.date, '%b %Y') as month_name,
                        SUM(o.quantity * o.unityp) as total_amount,
                        SUM(CASE WHEN o.voucher_rssb > 0 THEN o.quantity * o.unityp ELSE 0 END) as submitted_amount,
                        COUNT(DISTINCT CONCAT(o.client_id,'-',o.date)) as total_vouchers,
                        COUNT(DISTINCT CASE WHEN o.voucher_rssb > 0 THEN CONCAT(o.client_id,'-',o.date) END) as submitted_vouchers,
                        COUNT(DISTINCT CASE WHEN vn.ver_status != 0 THEN CONCAT(o.client_id,'-',o.date) END) as verified_vouchers
                 FROM orders o
                 LEFT JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
                 WHERE o.date BETWEEN '$t_start' AND '$t_end' AND o.insured = 1 AND o.deleted = 0
                 GROUP BY DATE_FORMAT(o.date, '%Y-%m'), month_name
                 ORDER BY MIN(o.date) ASC";
    $ajax_res = mysqli_query($link, $ajax_sql);
    $ajax_data = [];
    while ($row = mysqli_fetch_assoc($ajax_res)) { $ajax_data[] = $row; }
    $json = json_encode($ajax_data);
    @file_put_contents($cacheFile, $json, LOCK_EX);
    header('Content-Type: application/json');
    echo $json;
    exit;
}
// ─────────────────────────────────────────────────────────────────────────────

// Ensure cbhi_verification_notes table exists with correct structure
$check_table = "SHOW TABLES LIKE 'cbhi_verification_notes'";
$table_exists = mysqli_query($link, $check_table);

if (mysqli_num_rows($table_exists) == 0) {
    // Table doesn't exist, create it with indexes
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

// Add indexes to orders table for performance (check if they exist first)
try {
    $check_idx_date = mysqli_query($link, "SHOW INDEX FROM orders WHERE Key_name = 'idx_date_insured'");
    if (mysqli_num_rows($check_idx_date) == 0) {
        mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_date_insured (date, insured)");
    }
} catch (Exception $e) {
    // Index creation failed, continue without it
}

try {
    $check_idx_client = mysqli_query($link, "SHOW INDEX FROM orders WHERE Key_name = 'idx_client_date'");
    if (mysqli_num_rows($check_idx_client) == 0) {
        mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_client_date (client_id, date)");
    }
} catch (Exception $e) {
    // Index creation failed, continue without it
}

try {
    $check_idx_insured = mysqli_query($link, "SHOW INDEX FROM orders WHERE Key_name = 'idx_insured_deleted'");
    if (mysqli_num_rows($check_idx_insured) == 0) {
        mysqli_query($link, "ALTER TABLE orders ADD INDEX idx_insured_deleted (insured, deleted)");
    }
} catch (Exception $e) {
    // Index creation failed, continue without it
}

// Date filtering - default to current date only
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
$month_filter = isset($_GET['month_filter']) ? $_GET['month_filter'] : '';

if ($month_filter) {
    $start_date = $month_filter . '-01';
    $end_date = date('Y-m-t', strtotime($month_filter . '-01'));
}

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Quick action handling
if (isset($_POST['quick_action'])) {
    $cid = mysqli_real_escape_string($link, $_POST['client_id']);
    $vdate = mysqli_real_escape_string($link, $_POST['visit_date']);
    $status = (int)$_POST['status'];
    $note = mysqli_real_escape_string($link, cbhi_verification_note_for_status($status, $_POST['note']));
    
    // Update or insert verification status
    $check = mysqli_query($link, "SELECT id FROM cbhi_verification_notes WHERE client_id = '$cid' AND visit_date = '$vdate'");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($link, "UPDATE cbhi_verification_notes SET ver_status = $status, notes = '$note', verified_by = '$user', verified_at = NOW() WHERE client_id = '$cid' AND visit_date = '$vdate'");
    } else {
        mysqli_query($link, "INSERT INTO cbhi_verification_notes (client_id, visit_date, ver_status, notes, verified_by, verified_at) VALUES ('$cid', '$vdate', $status, '$note', '$user', NOW())");
    }
    
    header("Location: cbhi_dash.php?start_date=$start_date&end_date=$end_date");
    exit;
}

/* 17 Dec 2026: five "debug" counts over the whole orders table were removed here (COUNT(*) of 1.1 million orders
   took ~59 s, MIN/MAX date ~5 s); nothing on the page used them. */

// Main query for CBHI patients
$sql_main = "SELECT
                o.client_id,
                o.date,
                p.beneficiary,
                p.insurance_code,
                MAX(u.username) as nurse_name,
                MAX(vn.ver_status) as ver_status,
                MAX(vn.notes) as notes,
                MAX(o.voucher_rssb) as voucher_rssb,
                SUM(CASE WHEN o.type = 'consultation' THEN o.quantity * o.unityp ELSE 0 END) as cat_cons,
                SUM(CASE WHEN o.type = 'laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as cat_lab,
                SUM(CASE WHEN o.type = 'med' THEN o.quantity * o.unityp ELSE 0 END) as cat_med,
                SUM(CASE WHEN o.type = 'consommable' THEN o.quantity * o.unityp ELSE 0 END) as cat_consum,
                SUM(CASE WHEN o.type = 'soins' THEN o.quantity * o.unityp ELSE 0 END) as cat_soins,
                SUM(CASE WHEN o.type = 'hospitalisation' THEN o.quantity * o.unityp ELSE 0 END) as cat_hosp,
                SUM(CASE WHEN o.type = 'ambulance' THEN o.quantity * o.unityp ELSE 0 END) as cat_amb,
                SUM(CASE WHEN o.type = 'TM' THEN o.quantity * o.unityp ELSE 0 END) as cat_tm,
                SUM(CASE WHEN o.type NOT IN ('consultation','laboratoire','med','consommable','soins','hospitalisation','ambulance','TM') THEN o.quantity * o.unityp ELSE 0 END) as cat_other,
                SUM(o.quantity * o.unityp) as total_amount,
                (SELECT GROUP_CONCAT(DISTINCT ev.comment SEPARATOR ', ')
                 FROM evaluations ev
                 JOIN pcm pm ON ev.pcmid = pm.id
                 WHERE ev.client_id = o.client_id AND ev.date = o.date
                 AND (pm.indicators LIKE '%Diag%' OR pm.indicators LIKE '%Maladie%')
                ) as diagnosis
             FROM orders o
             JOIN patients p ON o.client_id = p.patient_id
             LEFT JOIN users u ON o.user = u.id
             LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
             WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0 AND o.insured = 1
             GROUP BY o.client_id, o.date, p.beneficiary, p.insurance_code
             ORDER BY MAX(o.time) DESC
             LIMIT $per_page OFFSET $offset";
$res_main = mysqli_query($link, $sql_main);

// Debug: Check query error
if (!$res_main) {
    $debug_error = mysqli_error($link);
} else {
    $debug_error = "";
    $debug_result_count = mysqli_num_rows($res_main);
}

// Get total count for pagination
$sql_count = "SELECT COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total
              FROM orders o
              WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0 AND o.insured = 1";
$count_result = mysqli_query($link, $sql_count);
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total'];
$total_pages = ceil($total_records / $per_page);

// Status counts
$status_counts = [0 => 0, 1 => 0, 2 => 0, 3 => 0];
$total_period = 0;
$pending_period = 0;

while ($row = mysqli_fetch_assoc($res_main)) {
    $total_period++;
    $status = (int)($row['ver_status'] ?? 0);
    $status_counts[$status]++;
    if ($status == 0) $pending_period++;
}

mysqli_data_seek($res_main, 0);

// Error detection - missing consultations (optimized)
$error_clients = [];
$error_count = 0;
$error_sql = "SELECT DISTINCT o.client_id
              FROM orders o
              WHERE o.date BETWEEN '$start_date' AND '$end_date'
                AND o.deleted = 0
                AND NOT EXISTS (
                    SELECT 1
                    FROM orders o2
                    WHERE o2.type = 'consultation'
                      AND o2.date BETWEEN '$start_date' AND '$end_date'
                      AND o2.deleted = 0
                      AND o2.client_id = o.client_id
                ) LIMIT 100";
$error_res = mysqli_query($link, $error_sql);
while ($row = mysqli_fetch_assoc($error_res)) {
    $error_clients[] = $row['client_id'];
    $error_count++;
}

// Aggregated stats for the period
$stats_sql = "SELECT
                COUNT(DISTINCT o.client_id) as total_vouchers,
                SUM(o.quantity * o.unityp) as total_rwf,
                SUM(CASE WHEN o.voucher_rssb != 0 THEN o.quantity * o.unityp ELSE 0 END) as submitted_rwf,
                COUNT(DISTINCT CASE WHEN o.voucher_rssb != 0 THEN o.client_id ELSE NULL END) as submitted_count,
                SUM(CASE WHEN o.voucher_rssb = 0 THEN o.quantity * o.unityp ELSE 0 END) as pending_rwf,
                COUNT(DISTINCT CASE WHEN o.voucher_rssb = 0 THEN o.client_id ELSE NULL END) as pending_count
              FROM orders o
              WHERE o.date BETWEEN '$start_date' AND '$end_date' AND o.deleted = 0 AND o.insured = 1";
$stats_res = mysqli_query($link, $stats_sql);
$stats = mysqli_fetch_assoc($stats_res);

/* 17 Dec 2026: the 12-month chart is no longer computed before the page shows (~7.6 s); the page asks for it just after
   loading (?trend_ajax=1, kept 10 minutes on the server). */
$trend_data = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medisoft CBHI Claims Processing Dashboard</title>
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
            --glass: rgba(255, 255, 255, 0.7);
            --sidebar: #0f172a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f9; color: var(--text-main); line-height: 1.5; display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar { width: 280px; background: var(--sidebar); color: white; padding: 32px 20px; display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 100; transition: all 0.3s; }
        .logo-area { display: flex; align-items: center; gap: 12px; margin-bottom: 40px; padding: 0 12px; }
        .logo-area img { height: 40px; border-radius: 8px; }
        .logo-text { font-size: 20px; font-weight: 700; letter-spacing: -0.5px; }
        
        .nav-menu { flex: 1; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 8px; font-weight: 500; transition: all 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3); }
        .nav-link i { font-size: 18px; width: 24px; text-align: center; }

        .sidebar-footer { border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px; margin-top: auto; }

        /* Main Content */
        .main-wrapper { flex: 1; margin-left: 280px; padding: 32px; display: flex; flex-direction: column; gap: 24px; }
        .dashboard-container { width: 100%; max-width: 1400px; margin: 0 auto; }

        /* Header */
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .page-title { font-size: 24px; font-weight: 700; color: #334155; }
        .search-container { position: relative; width: 400px; }
        .search-container input { width: 100%; padding: 10px 16px 10px 40px; border-radius: 8px; border: 1px solid var(--border); background: var(--card); font-size: 14px; outline: none; transition: border-color 0.2s; }
        .search-container input:focus { border-color: var(--primary); }
        .search-container i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px; }

        /* Filters */
        .filter-bar { display: flex; gap: 12px; margin-bottom: 24px; }
        .filter-btn { padding: 10px 20px; border-radius: 8px; border: 1px solid var(--border); background: var(--card); font-size: 14px; font-weight: 500; cursor: pointer; display: flex; align-items: center; gap: 8px; color: var(--text-main); transition: all 0.2s; }
        .filter-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
        .filter-btn i { font-size: 14px; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 24px; }
        .stat-card { background: var(--card); border-radius: 12px; padding: 20px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); position: relative; overflow: hidden; }
        .stat-card::after { content: ''; position: absolute; bottom: 0; left: 0; width: 100%; height: 4px; background: var(--accent); }
        .stat-card.total { --accent: var(--primary); }
        .stat-card.submitted { --accent: var(--success); }
        .stat-card.pending { --accent: var(--danger); }
        .stat-card.rate { --accent: var(--success); }
        .stat-label { font-size: 14px; color: var(--text-muted); font-weight: 500; margin-bottom: 12px; }
        .stat-content { display: flex; align-items: baseline; gap: 12px; }
        .stat-value { font-size: 28px; font-weight: 700; color: var(--text-main); }
        .stat-subvalue { font-size: 18px; font-weight: 600; color: var(--accent); }
        .stat-progress { margin-top: 12px; height: 4px; background: #f1f5f9; border-radius: 2px; overflow: hidden; }
        .stat-progress-bar { height: 100%; background: var(--accent); border-radius: 2px; }

        /* Chart */
        .chart-card { background: var(--card); border-radius: 12px; padding: 24px; border: 1px solid var(--border); margin-bottom: 24px; }
        .chart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .chart-title { font-size: 16px; font-weight: 600; }

        /* Table Card */
        .table-card { background: var(--card); border-radius: 12px; border: 1px solid var(--border); overflow: hidden; }
        .table-tabs { display: flex; gap: 24px; padding: 0 24px; border-bottom: 1px solid var(--border); background: #f8fafc; }
        .table-tab { padding: 16px 8px; font-size: 14px; font-weight: 600; color: var(--text-muted); cursor: pointer; position: relative; border: none; background: none; }
        .table-tab.active { color: var(--primary); }
        .table-tab.active::after { content: ''; position: absolute; bottom: -1px; left: 0; width: 100%; height: 2px; background: var(--primary); }
        .tab-badge { margin-left: 6px; padding: 2px 8px; border-radius: 20px; font-size: 11px; background: #e2e8f0; color: var(--text-main); }
        .table-tab.active .tab-badge { background: var(--primary); color: white; }

        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { padding: 14px 24px; font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 14px 24px; font-size: 14px; color: var(--text-main); border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #fbfcfd; }

        .status-badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; gap: 6px; }
        .status-badge.submitted { background: #dcfce7; color: var(--success); }
        .status-badge.pending { background: #fff7ed; color: var(--pending); }
        .status-badge.rejected { background: #fee2e2; color: var(--danger); }

        .btn-view { padding: 6px 16px; border-radius: 6px; border: 1px solid var(--border); background: #f8fafc; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; color: var(--text-main); transition: all 0.2s; }
        .btn-view:hover { background: #f1f5f9; border-color: #cbd5e1; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; align-items: center; gap: 8px; padding: 20px; border-top: 1px solid var(--border); }
        .page-link { width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px solid var(--border); font-size: 13px; font-weight: 600; text-decoration: none; color: var(--text-main); transition: all 0.2s; }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
        .page-link:hover:not(.active) { background: #f8fafc; }

        /* Quick Action Modal-like handling */
        .qa-form { display: none; }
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
        .main-wrapper { margin-left: 220px; padding: 18px 22px; gap: 14px; }
        .dashboard-container > header { padding: 12px 16px !important; border-radius: 12px !important; margin-bottom: 14px !important; gap: 14px !important;
            background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%) !important; border: 0 !important; box-shadow: 0 8px 20px rgba(27, 59, 111, .18) !important; }
        .dashboard-container > header > img { height: 40px !important; border-radius: 8px !important; background: #fff; box-shadow: none !important; }
        .dashboard-container > header .page-title { font-size: 19px !important; color: #fff !important; }
        .dashboard-container > header p { font-size: 12px !important; color: rgba(255,255,255,.85) !important; }
        .search-container { width: 360px; }
        .search-container input { padding: 8px 12px 8px 36px !important; font-size: 13px !important; border: 0 !important; }
        .search-container button { padding: 8px 12px !important; background: #fff !important; color: #1D5FC4 !important; border-color: #fff !important; }
        .search-container button i { position: static !important; transform: none !important; color: #1D5FC4 !important; }
        .dashboard-container > div[style*="inline-block"] { margin-bottom: 12px !important; }
        .dashboard-container > div[style*="inline-block"] > button { padding: 7px 12px !important; border-radius: 8px !important; font-size: 13px; }
        .filter-bar { margin-bottom: 14px; gap: 8px; }
        .filter-btn { padding: 7px 14px; font-size: 13px; }
        .stats-grid { gap: 12px; margin-bottom: 14px; }
        .stat-card { padding: 12px 14px; border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .stat-label { font-size: 12px; margin-bottom: 6px; }
        .stat-value { font-size: 22px; }
        .stat-subvalue { font-size: 15px; }
        .stat-progress { margin-top: 8px; }
        .chart-card { padding: 14px 16px; border-radius: 10px; margin-bottom: 14px; }
        .chart-card div[style*="height: 340px"] { height: 260px !important; }
        .chart-header { margin-bottom: 10px; }
        .chart-title { font-size: 14.5px; }
        .table-card { border-radius: 10px; }
        .table-tabs { padding: 0 14px; gap: 14px; }
        .table-tab { padding: 10px 6px; font-size: 13px; }
        th { padding: 9px 12px; font-size: 11px; }
        td { padding: 8px 12px; font-size: 13px; }
        .btn-view { padding: 4px 10px; }
        .pagination { padding: 12px; }
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .search-container { width: 260px; } }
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
            <?= cbhi_nav_links('dashboard') ?>
        </div>
        <div class="sidebar-footer">
            <?php require_once __DIR__ . '/../config/facility_name.php'; $msFac = medisoft_facility_foot_html('inherit', false); if ($msFac !== '') echo '<div style="font-size:11px;opacity:.9;margin-bottom:8px">' . $msFac . '</div>'; /* 17 Dec 2026 */ ?>
            <span data-ms-lang-slot></span>
            <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="dashboard-container">
            <header style="display: flex; align-items: center; gap: 20px; background: white; padding: 24px; border-radius: 20px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 30px;">
                <img src="Medisoft logo.jpeg" alt="Medisoft" style="height: 60px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
                <div style="flex: 1;">
                    <h1 class="page-title" style="margin: 0; font-size: 26px;">CBHI Claims Processing Dashboard</h1>
                    <p style="margin: 0; color: var(--text-muted); font-size: 14px;">Streamlined insurance verification and financial auditing system</p>
                </div>
                <div class="search-container">
                    <form method="GET" action="cbhi_search.php" style="display: flex; gap: 8px; width: 100%;">
                        <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 14px;"></i>
                        <input type="text" name="search" placeholder="Search by Patient ID, Name, Client Code, Voucher Number" style="width: 100%; padding: 10px 16px 10px 40px; border-radius: 8px; border: 1px solid var(--border); background: var(--card); font-size: 14px; outline: none; transition: border-color 0.2s;">
                        <button type="submit" style="padding: 10px 16px; border-radius: 8px; border: 1px solid var(--primary); background: var(--primary); color: white; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.2s;">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Mailbox Notification Icon -->
            <div style="position: relative; display: inline-block; margin-bottom: 24px;">
                <button onclick="toggleMailbox()" style="background: white; border: 1px solid var(--border); border-radius: 12px; padding: 12px 16px; cursor: pointer; display: flex; align-items: center; gap: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <i class="fas fa-envelope" style="color: var(--primary); font-size: 18px;"></i>
                    <span style="font-weight: 600; color: var(--text-main);">Notifications</span>
                    <span id="notificationBadge" style="background: var(--danger); color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700;">0</span>
                </button>
            </div>

            <!-- Mailbox Panel -->
            <div id="mailboxPanel" style="display: none; position: fixed; top: 100px; right: 20px; background: white; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); width: 400px; max-height: 500px; overflow-y: auto; z-index: 1000;">
                <div style="padding: 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: var(--text-main);">Structural Errors Notifications</h3>
                    <button onclick="toggleMailbox()" style="background: none; border: none; font-size: 18px; cursor: pointer; color: var(--text-muted);">&times;</button>
                </div>
                <div id="mailboxContent" style="padding: 12px;"></div>
            </div>

            <div class="filter-bar">
                <div style="position: relative;">
                    <button class="filter-btn active">
                        <i class="fas fa-calendar-day"></i> Today <i class="fas fa-chevron-down" style="font-size: 10px;"></i>
                    </button>
                </div>
                <form method="GET" id="dateRangeForm" style="display: flex; gap: 8px; align-items: center;">
                    <!-- Date range picker -->
                    <div style="display: flex; align-items: center; gap: 6px; background: white; border: 1px solid var(--border); border-radius: 10px; padding: 0 12px; height: 38px;">
                        <i class="fas fa-calendar-alt" style="color: var(--text-muted); font-size: 13px;"></i>
                        <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>"
                               style="border: none; outline: none; font-size: 13px; font-family: inherit; color: var(--text-main); background: transparent;"
                               onchange="document.getElementById('dateRangeForm').submit()">
                        <span style="color: var(--text-muted); font-size: 12px; margin: 0 2px;">→</span>
                        <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>"
                               style="border: none; outline: none; font-size: 13px; font-family: inherit; color: var(--text-main); background: transparent;"
                               onchange="document.getElementById('dateRangeForm').submit()">
                    </div>

                    <!-- Month quick-selector -->
                    <select name="month_filter" class="filter-btn" style="appearance: auto; height: 38px; padding: 0 12px; min-width: 160px;">
                        <option value="">All Months</option>
                        <?php
                        for ($i = 0; $i < 36; $i++) {
                            $m_val = date('Y-m', strtotime("-$i months"));
                            $m_lbl = date('F Y', strtotime("-$i months"));
                            $sel = ($month_filter == $m_val) ? 'selected' : '';
                            echo "<option value=\"$m_val\" $sel>$m_lbl</option>";
                        }
                        ?>
                    </select>

                    <!-- Apply filter button -->
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-filter"></i> Apply Filter
                    </button>
                </form>
                <?php if (!empty($_GET['start_date']) || !empty($_GET['month_filter'])): ?>
                    <a href="cbhi_dash.php" class="filter-btn" style="text-decoration: none;"><i class="fas fa-sync"></i> Reset</a>
                <?php endif; ?>
            </div>

            <div class="stats-grid">
                <div class="stat-card total">
                    <p class="stat-label">Total CBHI Clients </p>
                    <div class="stat-content">
                        <span class="stat-value"><?= number_format($stats['total_vouchers'] ?: 0) ?></span>
                        <span class="stat-subvalue">RWF <?= number_format($stats['total_rwf'] ?: 0) ?></span>
                    </div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: 100%"></div>
                    </div>
                </div>
                <div class="stat-card submitted">
                    <p class="stat-label">Submitted RSSB Vouchers</p>
                    <div class="stat-content">
                        <span class="stat-value"><?= number_format($stats['submitted_count'] ?: 0) ?></span>
                        <span class="stat-subvalue">RWF <?= number_format($stats['submitted_rwf'] ?: 0) ?></span>
                    </div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: <?= $stats['total_vouchers'] > 0 ? ($stats['submitted_count'] / $stats['total_vouchers'] * 100) : 0 ?>%"></div>
                    </div>
                </div>
                <div class="stat-card pending">
                    <p class="stat-label">Pending RSSB Vouchers</p>
                    <div class="stat-content">
                        <span class="stat-value"><?= number_format($stats['pending_count'] ?: 0) ?></span>
                        <span class="stat-subvalue">RWF <?= number_format($stats['pending_rwf'] ?: 0) ?></span>
                    </div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: <?= $stats['total_vouchers'] > 0 ? ($stats['pending_count'] / $stats['total_vouchers'] * 100) : 0 ?>%"></div>
                    </div>
                </div>
                <div class="stat-card rate">
                    <?php $rate = $stats['total_vouchers'] > 0 ? round(($stats['submitted_count'] / $stats['total_vouchers']) * 100) : 0; ?>
                    <p class="stat-label">Claims Submission Rate</p>
                    <div class="stat-content">
                        <span class="stat-value"><?= $rate ?>%</span>
                        <span style="font-size: 12px; color: var(--text-muted); margin-left: auto;">Submission Rate</span>
                    </div>
                    <div class="stat-progress">
                        <div class="stat-progress-bar" style="width: <?= $rate ?>%"></div>
                    </div>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <h2 class="chart-title" style="margin: 0;">Claims Submission Trend</h2>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 4px 0 0;">RWF Amount by Period</p>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <div style="display: flex; gap: 6px;">
                            <button class="trend-range-btn active" onclick="loadTrendChart('3m', this)" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border); background: var(--primary); color: white; cursor: pointer; font-size: 12px; font-weight: 600; font-family: inherit;">3M</button>
                            <button class="trend-range-btn" onclick="loadTrendChart('6m', this)" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border); background: white; color: var(--text-muted); cursor: pointer; font-size: 12px; font-weight: 600; font-family: inherit;">6M</button>
                            <button class="trend-range-btn" onclick="loadTrendChart('12m', this)" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--border); background: white; color: var(--text-muted); cursor: pointer; font-size: 12px; font-weight: 600; font-family: inherit;">12M</button>
                        </div>
                        <div style="width: 1px; height: 24px; background: var(--border);"></div>
                        <input type="date" id="trendStart" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 12px; font-family: inherit; color: var(--text-main);">
                        <span style="font-size: 12px; color: var(--text-muted);">to</span>
                        <input type="date" id="trendEnd" style="padding: 6px 10px; border: 1px solid var(--border); border-radius: 8px; font-size: 12px; font-family: inherit; color: var(--text-main);">
                        <button onclick="loadTrendCustom()" style="padding: 6px 14px; border-radius: 8px; border: none; background: #0f172a; color: white; cursor: pointer; font-size: 12px; font-weight: 600; font-family: inherit;">Apply</button>
                    </div>
                </div>
                <div id="trendKpis"></div>
                <div style="height: 340px; position: relative;">
                    <canvas id="trendChart"></canvas>
                    <div id="trendLoader" style="display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.8); align-items: center; justify-content: center; border-radius: 8px;">
                        <div style="font-size: 14px; color: var(--text-muted); font-weight: 600;"><i class="fas fa-circle-notch fa-spin" style="margin-right: 8px;"></i>Loading...</div>
                    </div>
                </div>
            </div>

            <div class="table-card">
                <div class="table-tabs">
                    <button class="table-tab active" onclick="filterTable('all')">All <span class="tab-badge"><?= $total_records ?></span></button>
                    <button class="table-tab" onclick="filterTable('submitted')">Submitted <span class="tab-badge"><?= $stats['submitted_count'] ?></span></button>
                    <button class="table-tab" onclick="filterTable('unsubmitted')">Unsubmitted <span class="tab-badge"><?= $stats['pending_count'] ?></span></button>
                </div>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher Number</th>
                                <th>Patient Name</th>
                                <th>Client Code</th>
                                <th>Amount</th>
                                <th>Status (RSSB)</th>
                                <th>RSSB Verification Report</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($res_main) == 0): ?>
                                <tr><td colspan="8" style="text-align: center; padding: 40px; color: var(--text-muted);">No records found.</td></tr>
                            <?php endif; ?>
                            <?php while($row = mysqli_fetch_assoc($res_main)):
                                $internal_status = (int)($row['ver_status'] ?? 0);
                                $rssb_submitted = !empty($row['voucher_rssb']) && $row['voucher_rssb'] != 0 && $row['voucher_rssb'] != '';
                            ?>
                                <tr class="table-row <?= $rssb_submitted ? 'row-submitted' : 'row-unsubmitted' ?>">
                                    <td><?= date('d/m/Y', strtotime($row['date'])) ?></td>
                                    <td style="font-weight: 500;"><?= $row['voucher_rssb'] ?: '0' ?></td>
                                    <td style="font-weight: 500;"><?= htmlspecialchars($row['beneficiary']) ?></td>
                                    <td><?= $row['client_id'] ?></td>
                                    <td style="font-weight: 700;"><?= number_format($row['total_amount']) ?> RWF</td>
                                    <td>
                                        <?php if ($rssb_submitted): ?>
                                            <span class="status-badge submitted"><i class="fas fa-check-circle"></i> Submitted</span>
                                        <?php else: ?>
                                            <span class="status-badge <?= $internal_status == 1 ? 'pending' : 'rejected' ?>">
                                                <i class="fas <?= $internal_status == 1 ? 'fa-clock' : 'fa-exclamation-triangle' ?>"></i>
                                                <?= $internal_status == 1 ? 'Pending' : 'Not Ready' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <?php if ($row['ver_status'] == 1): ?>
                                                <span class="status-badge submitted" style="font-size: 10px; padding: 2px 6px;"><i class="fas fa-check"></i> Verified</span>
                                            <?php elseif ($row['ver_status'] == 2): ?>
                                                <span class="status-badge rejected" style="font-size: 10px; padding: 2px 6px;"><i class="fas fa-times"></i> Rejected</span>
                                            <?php elseif ($row['ver_status'] == 3): ?>
                                                <span class="status-badge pending" style="font-size: 10px; padding: 2px 6px;"><i class="fas fa-flag"></i> Flagged</span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #f1f5f9; color: #64748b; font-size: 10px; padding: 2px 6px;"><i class="fas fa-clock"></i> Not Verified</span>
                                            <?php endif; ?>
                                            <button type="button" class="btn-view" onclick="viewVerificationReport('<?= $row['client_id'] ?>', '<?= $row['date'] ?>', '<?= addslashes(htmlspecialchars($row['beneficiary'])) ?>', '<?= $row['ver_status'] ?? 0 ?>', '<?= addslashes(htmlspecialchars($row['notes'] ?? '')) ?>', '<?= $row['voucher_rssb'] ?? '' ?>')">View Report</button>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="approvebill.php?client_id=<?= urlencode($row['client_id']) ?>&visit_date=<?= urlencode($row['date']) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&readonly=1" class="btn-view">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <span style="font-size: 14px; color: var(--text-muted); margin-right: auto;">Page <?= $page ?> of <?= $total_pages ?></span>
                    
                    <?php if ($page > 1): ?>
                        <a href="?page=1" class="page-link"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=<?= $page - 1 ?>" class="page-link"><i class="fas fa-angle-left"></i></a>
                    <?php endif; ?>

                    <?php 
                    $start_p = max(1, $page - 2);
                    $end_p = min($total_pages, $page + 2);
                    for ($p = $start_p; $p <= $end_p; $p++): ?>
                        <a href="?page=<?= $p ?>" class="page-link <?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="page-link"><i class="fas fa-angle-right"></i></a>
                        <a href="?page=<?= $total_pages ?>" class="page-link"><i class="fas fa-angle-double-right"></i></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Hidden form for quick actions (legacy support) -->
    <form id="quickActionForm" method="POST" style="display:none;">
        <input type="hidden" name="quick_action" value="1">
        <input type="hidden" name="client_id" id="qa_cid">
        <input type="hidden" name="visit_date" id="qa_date">
        <input type="hidden" name="status" id="qa_status">
        <input type="hidden" name="note" id="qa_note">
    </form>

    <script>
        // Chart setup
        const ctx = document.getElementById('trendChart').getContext('2d');
        const trendData = <?= json_encode($trend_data) ?>;
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: trendData.map(d => d.month_name),
                datasets: [{
                    label: 'Submitted Voucher Amount (RWF)',
                    data: trendData.map(d => d.submitted_amount),
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                    barThickness: 30,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            callback: function(value) {
                                if (value >= 1000000) return (value / 1000000) + 'M';
                                if (value >= 1000) return (value / 1000) + 'k';
                                return value;
                            }
                        }
                    },
                    x: { grid: { display: false } }
                }
            }
        });

        function filterTable(type) {
            const tabs = document.querySelectorAll('.table-tab');
            const rows = document.querySelectorAll('.table-row');
            
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.closest('.table-tab').classList.add('active');

            rows.forEach(row => {
                if (type === 'all') {
                    row.style.display = '';
                } else if (type === 'submitted') {
                    row.style.display = row.classList.contains('row-submitted') ? '' : 'none';
                } else if (type === 'unsubmitted') {
                    row.style.display = row.classList.contains('row-unsubmitted') ? '' : 'none';
                }
            });
        }

        function toggleDropdown(id) {
            // Dropdown logic if needed
        }
    </script>
</body>
</html>

    <!-- Hidden form for quick actions (legacy support) -->
    <form id="quickActionForm" method="POST" style="display:none;">
        <input type="hidden" name="quick_action" value="1">
        <input type="hidden" name="client_id" id="qa_cid">
        <input type="hidden" name="visit_date" id="qa_date">
        <input type="hidden" name="status" id="qa_status">
        <input type="hidden" name="note" id="qa_note">
    </form>

    <script>
        // Chart setup
        const trendCtx = document.getElementById('trendChart').getContext('2d');
        let trendChart = null;
        const initialTrendData = <?= json_encode($trend_data) ?>;
        const currentPeriodSubmitted = <?= $stats['submitted_count'] ?? 0 ?>;

        function renderTrendChart(data) {
            try {
                if (trendChart) {
                    trendChart.destroy();
                    trendChart = null;
                }
                const onCanvas = (window.Chart && Chart.getChart) ? Chart.getChart(trendCtx.canvas) : null;   // 17 Dec 2026
                if (onCanvas) onCanvas.destroy();

                // Compute summary KPIs
                
                trendChart = new Chart(trendCtx, {
                    type: 'bar',
                    data: {
                        labels: data.map(d => d.month_name || d.period),
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Submitted Voucher Amount (RWF)',
                                data: data.map(d => parseFloat(d.submitted_amount || 0)),
                                backgroundColor: 'rgba(22, 163, 74, 0.80)',
                                borderColor: 'rgba(22, 163, 74, 1)',
                                borderWidth: 1,
                                borderRadius: 6,
                                order: 1,
                                yAxisID: 'y'
                            },
                            {
                                type: 'line',
                                label: 'Submitted Vouchers',
                                data: data.map(d => parseInt(d.submitted_vouchers || 0)),
                                borderColor: 'rgba(37, 99, 235, 1)',
                                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                                borderWidth: 3,
                                pointRadius: 5,
                                pointBackgroundColor: 'rgba(37, 99, 235, 1)',
                                pointBorderColor: '#fff',
                                pointBorderWidth: 2,
                                tension: 0.3,
                                order: 0,
                                yAxisID: 'y1'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: {
                                display: true,
                                position: 'top',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20,
                                    font: { size: 13, weight: 500 }
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(15, 23, 42, 0.95)',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                padding: 12,
                                cornerRadius: 8,
                                displayColors: true
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { font: { size: 12 } }
                            },
                            y: {
                                type: 'linear',
                                display: true,
                                position: 'left',
                                grid: { color: '#f1f5f9' },
                                ticks: {
                                    callback: function(value) {
                                        return 'RWF ' + value.toLocaleString();
                                    },
                                    font: { size: 11 }
                                }
                            },
                            y1: {
                                type: 'linear',
                                display: true,
                                position: 'right',
                                grid: { display: false },
                                ticks: { font: { size: 11 } }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Chart.js error:', error);
            }
        }

        function kpiChip(label, value, color, bg) {
            return '<div style="flex:1;min-width:130px;padding:14px 18px;background:' + bg + ';border-right:1px solid #e2e8f0;">' +
                   '<div style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px;">' + label + '</div>' +
                   '<div style="font-size:18px;font-weight:800;color:' + color + ';line-height:1;">' + value + '</div>' +
                   '</div>';
        }


        function showTrendLoader(show) {
            const loader = document.getElementById('trendLoader');
            loader.style.display = show ? 'flex' : 'none';
        }

        async function loadTrendChart(range, btn) {
            document.querySelectorAll('.trend-range-btn').forEach(b => {
                b.style.background = 'white'; b.style.color = 'var(--text-muted)';
            });
            if (btn) { btn.style.background = 'var(--primary)'; btn.style.color = 'white'; }
            showTrendLoader(true);
            try {
                const res = await fetch(`cbhi_dash.php?trend_ajax=1&range=${range}`);
                const data = await res.json();
                renderTrendChart(data);
            } catch(e) { console.error(e); }
            showTrendLoader(false);
        }

        async function loadTrendCustom() {
            const start = document.getElementById('trendStart').value;
            const end = document.getElementById('trendEnd').value;
            if (!start || !end) { alert('Please select both start and end dates.'); return; }
            document.querySelectorAll('.trend-range-btn').forEach(b => {
                b.style.background = 'white'; b.style.color = 'var(--text-muted)';
            });
            showTrendLoader(true);
            try {
                const res = await fetch(`cbhi_dash.php?trend_ajax=1&start=${start}&end=${end}`);
                const data = await res.json();
                renderTrendChart(data);
            } catch(e) { console.error(e); }
            showTrendLoader(false);
        }

        loadTrendChart('12m', document.querySelector('.trend-range-btn:nth-child(3)'));   // 17 Dec 2026: was computed before the page showed

        // Default to 12 months — mark button active and set date pickers
        const twelveMonthBtn = document.querySelector('.trend-range-btn:nth-child(3)');
        document.querySelectorAll('.trend-range-btn').forEach(b => {
            b.style.background = 'white'; b.style.color = 'var(--text-muted)';
        });
        if (twelveMonthBtn) { twelveMonthBtn.style.background = 'var(--primary)'; twelveMonthBtn.style.color = 'white'; }

        const todayD = new Date();
        const twelveMonthsAgo = new Date(todayD); twelveMonthsAgo.setFullYear(todayD.getFullYear() - 1);
        document.getElementById('trendEnd').value = todayD.toISOString().split('T')[0];
        document.getElementById('trendStart').value = twelveMonthsAgo.toISOString().split('T')[0];


        function filterTable(type) {
            const tabs = document.querySelectorAll('.table-tab');
            const rows = document.querySelectorAll('.table-row');
            
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.closest('.table-tab').classList.add('active');

            rows.forEach(row => {
                if (type === 'all') {
                    row.style.display = '';
                } else if (type === 'submitted') {
                    row.style.display = row.classList.contains('row-submitted') ? '' : 'none';
                } else if (type === 'unsubmitted') {
                    row.style.display = row.classList.contains('row-unsubmitted') ? '' : 'none';
                }
            });
        }

        function toggleDropdown(id) {
            // Dropdown logic if needed
        }

        function formatReportDate(value) {
            if (!value) return '-';
            const parts = String(value).slice(0, 10).split('-').map(Number);
            if (parts.length !== 3 || parts.some(Number.isNaN)) return value;
            return new Date(parts[0], parts[1] - 1, parts[2]).toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short',
                year: 'numeric'
            });
        }

        function viewVerificationReport(client_id, date, beneficiary, ver_status, notes, voucher_rssb) {
            console.log('viewVerificationReport called', { client_id, date, beneficiary, ver_status, notes, voucher_rssb });
            const modal = document.getElementById('verificationReportModal');
            if (!modal) {
                console.error('Modal not found');
                alert('Modal not found');
                return;
            }
            const statusText = ver_status == 1 ? 'Approved' : (ver_status == 2 ? 'Rejected' : (ver_status == 3 ? 'Flagged' : 'Pending'));
            const statusClass = ver_status == 1 ? 'status-approved' : (ver_status == 2 ? 'status-rejected' : (ver_status == 3 ? 'status-flagged' : 'status-pending'));
            const statusIcon = ver_status == 1 ? 'fa-check' : (ver_status == 2 ? 'fa-xmark' : (ver_status == 3 ? 'fa-flag' : 'fa-clock'));
            const statusMarkup = `<span class="status-pill ${statusClass}"><i class="fas ${statusIcon}"></i>${statusText}</span>`;
            const displayDate = formatReportDate(date);
            
            modal.dataset.clientId = client_id;
            modal.dataset.visitDate = date;
            document.getElementById('report_subtitle').textContent = client_id + ' - ' + displayDate;
            document.getElementById('report_beneficiary').textContent = beneficiary;
            document.getElementById('report_client_id').textContent = client_id;
            document.getElementById('report_date').textContent = displayDate;
            document.getElementById('report_voucher').textContent = voucher_rssb || 'Not submitted';
            document.getElementById('report_status').innerHTML = statusMarkup;
            document.getElementById('report_footer_status').innerHTML = `<i class="fas ${statusIcon}"></i>${statusText}`;
            document.getElementById('report_footer_status').className = 'status-pill ' + statusClass;
            document.getElementById('report_notes').textContent = notes || 'No notes';
            document.getElementById('report_explanation').value = '';
            
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeVerificationReportModal() {
            document.getElementById('verificationReportModal').style.display = 'none';
            document.body.style.overflow = '';
        }

        function submitExplanation() {
            const explanation = document.getElementById('report_explanation').value;
            const modal = document.getElementById('verificationReportModal');
            const client_id = modal.dataset.clientId || document.getElementById('report_client_id').textContent;
            const date = modal.dataset.visitDate || document.getElementById('report_date').textContent;
            
            if (!explanation.trim()) {
                alert('Please provide an explanation.');
                return;
            }
            
            // Send explanation to server via AJAX
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'cbhi_dash.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    alert('Explanation submitted successfully for Client ID: ' + client_id + ' on ' + date);
                    closeVerificationReportModal();
                }
            };
            xhr.send(`submit_explanation=1&client_id=${encodeURIComponent(client_id)}&date=${encodeURIComponent(date)}&explanation=${encodeURIComponent(explanation)}`);
        }

        function reportBillUrl() {
            const modal = document.getElementById('verificationReportModal');
            const client_id = modal.dataset.clientId || document.getElementById('report_client_id').textContent;
            const date = modal.dataset.visitDate || document.getElementById('report_date').textContent;
            if (client_id) {
                const startDate = <?= json_encode($start_date) ?>;
                const endDate = <?= json_encode($end_date) ?>;
                return 'approvebill.php?client_id=' + encodeURIComponent(client_id)
                    + '&visit_date=' + encodeURIComponent(date)
                    + '&start_date=' + encodeURIComponent(startDate)
                    + '&end_date=' + encodeURIComponent(endDate)
                    + '&readonly=1';
            }
            return '';
        }

        function viewClientInfo() {
            const url = reportBillUrl();
            if (url) {
                window.open(url, '_blank');
            }
        }

        function openFullClaim() {
            viewClientInfo();
        }

        function quickVerifyReport(status) {
            const modal = document.getElementById('verificationReportModal');
            const client_id = modal.dataset.clientId || document.getElementById('report_client_id').textContent;
            const date = modal.dataset.visitDate || '';
            if (!client_id || !date) {
                alert('Client and visit date are required.');
                return;
            }

            let note = document.getElementById('report_explanation').value.trim();
            if (status === 2 || status === 3) {
                const promptLabel = status === 2 ? 'Enter rejection reason:' : 'Enter flag note:';
                const typed = prompt(promptLabel, note);
                if (typed === null) return;
                note = typed.trim();
            }

            const body = new URLSearchParams({
                quick_action: '1',
                client_id,
                visit_date: date,
                status: String(status),
                note
            });

            fetch('cbhi_dash.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            }).then(response => {
                if (!response.ok) throw new Error('Unable to update verification status.');
                alert('Verification status updated.');
                window.location.reload();
            }).catch(error => {
                alert(error.message);
            });
        }

        function saveReportItems() {
            const url = reportBillUrl();
            if (url) {
                window.open(url, '_blank');
            }
        }

        // Display notifications from database
        function displayNotifications() {
            console.log('displayNotifications called');
            // Fetch notifications from server to update badge count
            fetch('cbhi_dash.php?fetch_notifications=1')
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(notifications => {
                    console.log('Notifications received:', notifications);
                    if (notifications && notifications.length > 0) {
                        // Update badge count
                        const badge = document.getElementById('notificationBadge');
                        if (badge) {
                            badge.textContent = notifications.length;
                            badge.style.display = 'flex';
                        }
                    } else {
                        const badge = document.getElementById('notificationBadge');
                        if (badge) {
                            badge.style.display = 'none';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error fetching notifications:', error);
                });
        }

        function toggleMailbox() {
            const panel = document.getElementById('mailboxPanel');
            if (panel.style.display === 'none') {
                panel.style.display = 'block';
                loadMailbox();
            } else {
                panel.style.display = 'none';
            }
        }

        function loadMailbox() {
            const content = document.getElementById('mailboxContent');
            content.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-muted);">Loading...</div>';
            
            fetch('cbhi_dash.php?fetch_notifications=1')
                .then(response => response.json())
                .then(notifications => {
                    if (notifications && notifications.length > 0) {
                        let html = '<div style="display: flex; flex-direction: column; gap: 8px;">';
                        
                        notifications.forEach(notification => {
                            html += `<div style="display: flex; align-items: center; justify-content: space-between; padding: 12px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #dc2626; cursor: pointer; transition: all 0.2s;" onclick="showAffectedClients(${JSON.stringify(notification).replace(/"/g, '&quot;')})">`;
                            html += `<div style="display: flex; align-items: center; gap: 12px;">`;
                            html += `<i class="fas fa-bell" style="color: #dc2626; font-size: 16px;"></i>`;
                            html += `<div>`;
                            html += `<div style="font-weight: 600; font-size: 14px; color: #0f172a;">${notification.message}</div>`;
                            html += `<div style="font-size: 12px; color: #64748b;">${new Date(notification.created_at).toLocaleString()}</div>`;
                            html += `</div></div>`;
                            html += `<button onclick="event.stopPropagation(); markAsRead(${notification.id}); this.parentElement.remove(); updateBadge();" style="background: none; border: none; font-size: 16px; cursor: pointer; color: #94a3b8; padding: 4px;">&times;</button>`;
                            html += `</div>`;
                        });
                        
                        html += '</div>';
                        content.innerHTML = html;
                    } else {
                        content.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--text-muted);">No notifications</div>';
                    }
                })
                .catch(error => {
                    console.error('Error loading mailbox:', error);
                    content.innerHTML = '<div style="text-align: center; padding: 20px; color: var(--danger);">Error loading notifications</div>';
                });
        }

        function updateBadge() {
            fetch('cbhi_dash.php?fetch_notifications=1')
                .then(response => response.json())
                .then(notifications => {
                    const badge = document.getElementById('notificationBadge');
                    if (badge) {
                        if (notifications && notifications.length > 0) {
                            badge.textContent = notifications.length;
                            badge.style.display = 'flex';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                });
        }

        function showAffectedClients(notification) {
            console.log('showAffectedClients called with:', notification);
            // Fetch affected clients from server based on error_type
            fetch(`cbhi_verify.php?fetch_affected_clients=1&error_type=${notification.error_type}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Data received:', data);
                    const affectedClients = data.affected_clients || [];
                    let html = '<div style="max-height: 400px; overflow-y: auto;">';
                    
                    if (affectedClients.length === 0) {
                        html += '<p style="padding: 20px; text-align: center; color: #64748b;">No client details available for this notification.</p>';
                    } else {
                        html += '<table style="width: 100%; border-collapse: collapse;">';
                        html += '<thead><tr style="background: #f8fafc;"><th style="padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0;">Client ID</th><th style="padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0;">Voucher Number</th><th style="padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0;">Action</th></tr></thead>';
                        html += '<tbody>';
                        
                        affectedClients.forEach(client => {
                            html += `<tr style="border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 12px;">${client.client_id}</td>
                                <td style="padding: 12px;">${client.voucher_rssb || '-'}</td>
                                <td style="padding: 12px;">
                                    <a href="cbhi_client_details.php?id=${client.client_id}" target="_blank" style="color: #2563eb; text-decoration: none; font-weight: 600;">View Details</a>
                                </td>
                            </tr>`;
                        });
                        
                        html += '</tbody></table>';
                    }
                    
                    html += '</div>';
                    
                    document.getElementById('errorClientsContent').innerHTML = html;
                    document.getElementById('errorClientsModal').style.display = 'flex';
                })
                .catch(error => {
                    console.error('Error fetching affected clients:', error);
                    document.getElementById('errorClientsContent').innerHTML = '<p style="padding: 20px; text-align: center; color: #dc2626;">Error loading client details: ' + error.message + '</p>';
                    document.getElementById('errorClientsModal').style.display = 'flex';
                });
        }

        function markAsRead(notificationId) {
            fetch('cbhi_dash.php?mark_read=' + notificationId)
                .then(response => response.json())
                .then(data => console.log('Notification marked as read'))
                .catch(error => console.error('Error marking notification as read:', error));
        }

        // Call displayNotifications when page loads
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', displayNotifications);
        } else {
            displayNotifications();
        }
    </script>

    <style>
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .rssb-report-overlay {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(15, 23, 42, 0.66);
            backdrop-filter: blur(5px);
        }

        .rssb-report-card {
            width: min(1180px, 100%);
            max-height: min(90vh, 920px);
            overflow: hidden;
            background: #ffffff;
            border-radius: 8px;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.28);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
        }

        .rssb-report-head,
        .rssb-report-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .rssb-report-foot {
            border-top: 1px solid #e2e8f0;
            border-bottom: 0;
        }

        .rssb-report-title {
            color: #020617;
            font-size: 16px;
            font-weight: 800;
        }

        .rssb-report-subtitle {
            margin-top: 4px;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .rssb-report-head-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rssb-report-actions {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .rssb-report-close {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #ffffff;
            color: #020617;
            cursor: pointer;
            font-size: 18px;
            font-weight: 800;
            line-height: 1;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.08);
        }

        .rssb-report-close:hover {
            background: #f1f5f9;
            color: var(--text-main);
        }

        .rssb-report-body {
            overflow: auto;
            padding: 16px;
        }

        .dashboard-report-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }

        .dashboard-report-field {
            min-width: 0;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fbfdff;
            padding: 11px 10px;
        }

        .dashboard-report-field span {
            display: block;
            color: var(--text-muted);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .dashboard-report-field strong {
            display: block;
            margin-top: 5px;
            color: #0f172a;
            font-size: 14px;
            font-weight: 800;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .rssb-report-field {
            margin-top: 14px;
        }

        .rssb-report-field label {
            display: block;
            margin-bottom: 6px;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .rssb-report-textarea {
            width: 100%;
            min-height: 86px;
            resize: vertical;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: var(--text-main);
            font: inherit;
            line-height: 1.45;
            outline: none;
        }

        .rssb-report-textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .rssb-report-actions {
            justify-content: flex-start;
            margin-top: 12px;
        }

        .rssb-report-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 40px;
            padding: 9px 13px;
            border: 1px solid #dbe4ef;
            border-radius: 6px;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.04);
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .rssb-report-btn:hover,
        .rssb-report-btn:focus-visible {
            transform: translateY(-1px);
            border-color: var(--primary);
            box-shadow: 0 10px 22px rgba(37, 99, 235, 0.12);
            outline: none;
        }

        .rssb-report-btn.primary {
            border-color: var(--primary);
            background: var(--primary);
            color: #ffffff;
        }

        .rssb-report-btn.success {
            border-color: #0f9f6e;
            background: #0f9f6e;
            color: #ffffff;
        }

        .rssb-report-btn.danger {
            border-color: #dc2626;
            background: #dc2626;
            color: #ffffff;
        }

        .rssb-report-btn.warning {
            border-color: #f8dda2;
            background: #fffbeb;
            color: #9a3412;
        }

        .rssb-report-foot-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .dashboard-report-field .status-pill {
            width: 100%;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            border-radius: 999px;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 800;
            line-height: 1;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-approved {
            background: #dcfce7;
            color: #047857;
        }

        .status-rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-flagged {
            background: #fef3c7;
            color: #b45309;
        }

        .status-pending {
            background: #eef2f7;
            color: #64748b;
        }

        @media (max-width: 640px) {
            .rssb-report-overlay {
                padding: 10px;
            }

            .rssb-report-head {
                align-items: flex-start;
            }

            .rssb-report-foot {
                align-items: flex-start;
                flex-direction: column;
            }

            .rssb-report-head-actions,
            .rssb-report-foot-actions {
                width: 100%;
                justify-content: flex-start;
            }

            .dashboard-report-grid {
                grid-template-columns: 1fr;
            }

            .rssb-report-actions {
                justify-content: stretch;
            }

            .rssb-report-btn {
                flex: 1 1 auto;
                justify-content: center;
            }
        }
    </style>

    <!-- Verification Report Modal -->
    <div class="rssb-report-overlay" id="verificationReportModal" onclick="if (event.target === this) closeVerificationReportModal()">
        <div class="rssb-report-card" role="dialog" aria-modal="true" aria-labelledby="verificationReportTitle">
            <div class="rssb-report-head">
                <div>
                    <div class="rssb-report-title" id="verificationReportTitle">RSSB Verification Report</div>
                    <div class="rssb-report-subtitle" id="report_subtitle">Client report</div>
                </div>
                <div class="rssb-report-head-actions">
                    <button type="button" class="rssb-report-close" onclick="closeVerificationReportModal()" aria-label="Close">&times;</button>
                </div>
            </div>
            <div class="rssb-report-body">
                <div class="dashboard-report-grid">
                    <div class="dashboard-report-field"><span>Beneficiary</span><strong id="report_beneficiary">-</strong></div>
                    <div class="dashboard-report-field"><span>Client ID</span><strong id="report_client_id">-</strong></div>
                    <div class="dashboard-report-field"><span>Visit Date</span><strong id="report_date">-</strong></div>
                    <div class="dashboard-report-field"><span>Voucher</span><strong id="report_voucher">Not submitted</strong></div>
                    <div class="dashboard-report-field"><span>Status</span><strong id="report_status"><span class="status-pill status-pending"><i class="fas fa-clock"></i>Pending</span></strong></div>
                    <div class="dashboard-report-field"><span>Notes</span><strong id="report_notes">No notes</strong></div>
                </div>
                <div class="rssb-report-field">
                    <label for="report_explanation">Explanation / Feedback</label>
                    <textarea id="report_explanation" class="rssb-report-textarea" placeholder="Add explanation for this client..."></textarea>
                </div>
                <div class="rssb-report-actions">
                    <button type="button" class="rssb-report-btn" onclick="viewClientInfo()"><i class="fas fa-user"></i>View Client Info</button>
                    <button type="button" class="rssb-report-btn primary" onclick="submitExplanation()"><i class="fas fa-paper-plane"></i>Submit Explanation</button>
                    <button type="button" class="rssb-report-btn" onclick="openFullClaim()"><i class="fas fa-list"></i>Open Full Claim</button>
                </div>
            </div>
            <div class="rssb-report-foot">
                <span id="report_footer_status" class="status-pill status-pending"><i class="fas fa-clock"></i>Pending</span>
                <div class="rssb-report-foot-actions">
                    <button type="button" class="rssb-report-btn success" onclick="quickVerifyReport(1)"><i class="fas fa-check"></i>Approve</button>
                    <button type="button" class="rssb-report-btn danger" onclick="quickVerifyReport(2)"><i class="fas fa-xmark"></i>Reject</button>
                    <button type="button" class="rssb-report-btn warning" onclick="quickVerifyReport(3)"><i class="fas fa-flag"></i>Flag</button>
                    <button type="button" class="rssb-report-btn primary" onclick="submitExplanation()"><i class="fas fa-floppy-disk"></i>Save Changes</button>
                    <button type="button" class="rssb-report-btn primary" onclick="saveReportItems()"><i class="fas fa-floppy-disk"></i>Save Items</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Clients Modal -->
    <div class="modal-overlay" id="errorClientsModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="modal-content" style="background: white; border-radius: 16px; width: 90%; max-width: 700px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; padding: 24px; border-bottom: 1px solid var(--border);">
                <div class="modal-title" style="font-size: 20px; font-weight: 700; color: var(--text-main);"><i class="fas fa-exclamation-triangle"></i> Affected Clients</div>
                <button onclick="document.getElementById('errorClientsModal').style.display='none'" style="background: none; border: none; font-size: 24px; cursor: pointer; color: var(--text-muted);">&times;</button>
            </div>
            <div class="modal-body" style="padding: 24px;">
                <div id="errorClientsContent"></div>
            </div>
        </div>
    </div>
</body>
</html>
