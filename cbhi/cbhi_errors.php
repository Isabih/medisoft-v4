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
// scans every insured order on record (~5 s per query). Use an index that starts with `date` instead.
// The name is looked up because it can differ between installs.
$ord_ix = '';
if ($ixr = mysqli_query($link, "SHOW INDEX FROM orders WHERE Column_name = 'date' AND Seq_in_index = 1")) {
    $best = '';
    while ($ixrow = mysqli_fetch_assoc($ixr)) { if ($best === '' || $ixrow['Key_name'] === 'idx_order_date') $best = $ixrow['Key_name']; }
    if ($best !== '') $ord_ix = ' FORCE INDEX (`' . str_replace('`', '', $best) . '`)';
}

$display_range = date('d M Y', strtotime($start_date)) . ' - ' . date('d M Y', strtotime($end_date));

// Ensure cbhi_verification_notes table has error collection columns
$check_columns = "SHOW COLUMNS FROM cbhi_verification_notes LIKE 'error_collected'";
$col_res = mysqli_query($link, $check_columns);
if (mysqli_num_rows($col_res) == 0) {
    $add_columns = "ALTER TABLE cbhi_verification_notes 
                   ADD COLUMN error_collected TINYINT(1) DEFAULT 0,
                   ADD COLUMN collected_at DATETIME NULL,
                   ADD COLUMN collected_by VARCHAR(100) NULL";
    mysqli_query($link, $add_columns);
}

// Ensure cbhi_notifications table exists and has required columns
$check_notif_table = "SHOW TABLES LIKE 'cbhi_notifications'";
$notif_table_exists = mysqli_query($link, $check_notif_table);
if (mysqli_num_rows($notif_table_exists) == 0) {
    $create_notif_table = "CREATE TABLE cbhi_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id VARCHAR(50),
        visit_date DATE,
        message TEXT,
        notification_type VARCHAR(50) DEFAULT 'error_correction',
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_by VARCHAR(100)
    )";
    mysqli_query($link, $create_notif_table);
} else {
    // Add missing columns if they don't exist
    $columns_to_add = [
        'client_id' => 'VARCHAR(50)',
        'visit_date' => 'DATE',
        'message' => 'TEXT',
        'notification_type' => 'VARCHAR(50) DEFAULT "error_correction"',
        'is_read' => 'TINYINT(1) DEFAULT 0',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'created_by' => 'VARCHAR(100)'
    ];
    
    foreach ($columns_to_add as $col_name => $col_def) {
        $check_column = "SHOW COLUMNS FROM cbhi_notifications LIKE '$col_name'";
        $col_res = mysqli_query($link, $check_column);
        if (mysqli_num_rows($col_res) == 0) {
            $add_column = "ALTER TABLE cbhi_notifications ADD COLUMN $col_name $col_def";
            mysqli_query($link, $add_column);
        }
    }
}

// Function to create notification for error
function createErrorNotification($link, $patient_id, $visit_date, $error_type, $patient_name) {
    $message = "Please correct the $error_type for patient: $patient_name (Visit Date: " . date('d M Y', strtotime($visit_date)) . ")";
    // 17 Dec 2026: escape the values (a name with an apostrophe broke the insert) and quote client_id (a text column)
    $patient_id = "'" . mysqli_real_escape_string($link, (string)$patient_id) . "'";
    $visit_date = mysqli_real_escape_string($link, (string)$visit_date);
    $message    = mysqli_real_escape_string($link, $message);
    
    // Check if notification already exists for this patient and date
    $check_notif = "SELECT id FROM cbhi_notifications 
                   WHERE client_id = $patient_id AND visit_date = '$visit_date' 
                   AND notification_type = 'error_correction'";
    $check_res = mysqli_query($link, $check_notif);
    
    if (mysqli_num_rows($check_res) == 0) {
        $insert_notif = "INSERT INTO cbhi_notifications 
                        (client_id, visit_date, message, notification_type, created_by)
                        VALUES ($patient_id, '$visit_date', '$message', 'error_correction', 'System')";
        mysqli_query($link, $insert_notif);
    }
}

// Error Detection Queries

// 1. Missing Consultations
$missing_consult_sql = "SELECT DISTINCT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(u.fullname) as provider_name,
                       CASE WHEN vn.error_collected = 1 THEN 1 ELSE 0 END as is_collected
                        FROM orders o{$ord_ix}
                        JOIN patients p ON o.client_id = p.patient_id
                        LEFT JOIN users u ON o.user = u.id
                        LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                        WHERE o.date BETWEEN '$start_date' AND '$end_date'
                          AND o.insured = 1
                          AND o.deleted = 0
                        GROUP BY o.client_id, o.date, vn.error_collected
                        HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
                        ORDER BY o.date DESC";
$missing_consult_res = mysqli_query($link, $missing_consult_sql);
$missing_consult_count = mysqli_num_rows($missing_consult_res);

// Create automatic notifications for missing consultations
while ($row = mysqli_fetch_assoc($missing_consult_res)) {
    createErrorNotification($link, $row['client_id'], $row['date'], 'Missing Consultation', $row['beneficiary']);
}
// Reset result pointer for display later
mysqli_data_seek($missing_consult_res, 0);

// 2. Lab Without Consultation Request
$lab_without_consult_sql = "SELECT DISTINCT o.client_id, o.date, o.item, o.quantity, o.unityp,
                                  MAX(p.beneficiary) as beneficiary,
                                  CASE WHEN vn.error_collected = 1 THEN 1 ELSE 0 END as is_collected
                           FROM orders o{$ord_ix}
                           JOIN patients p ON o.client_id = p.patient_id
                           LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                           WHERE o.date BETWEEN '$start_date' AND '$end_date'
                             AND o.type = 'laboratoire'
                             AND o.insured = 1
                             AND o.deleted = 0
                             AND o.client_id NOT IN (
                                 SELECT DISTINCT o2.client_id
                                 FROM orders o2
                                 WHERE o2.type = 'consultation'
                                   AND o2.date = o.date
                                   AND o2.client_id = o.client_id
                                   AND o2.insured = 1
                                   AND o2.deleted = 0
                             )
                           GROUP BY o.client_id, o.date, o.item, o.quantity, o.unityp, vn.error_collected
                           ORDER BY o.date DESC";
$lab_without_consult_res = mysqli_query($link, $lab_without_consult_sql);
$lab_without_consult_count = mysqli_num_rows($lab_without_consult_res);

// Create automatic notifications for lab without consultation
while ($row = mysqli_fetch_assoc($lab_without_consult_res)) {
    createErrorNotification($link, $row['client_id'], $row['date'], 'Lab Without Consultation', $row['beneficiary']);
}
// Reset result pointer for display later
mysqli_data_seek($lab_without_consult_res, 0);

// 3. Duplicate Drugs
$duplicate_drugs_sql = "SELECT o.client_id, o.date, o.item, o.quantity, o.unityp,
                               MAX(p.beneficiary) as beneficiary, COUNT(*) as duplicate_count
                        FROM orders o{$ord_ix}
                        JOIN patients p ON o.client_id = p.patient_id
                        WHERE o.date BETWEEN '$start_date' AND '$end_date'
                          AND o.type = 'med'
                          AND o.insured = 1
                          AND o.deleted = 0
                        GROUP BY o.client_id, o.date, o.item, o.quantity, o.unityp
                        HAVING COUNT(*) > 1
                        ORDER BY o.date DESC";
$duplicate_drugs_res = mysqli_query($link, $duplicate_drugs_sql);
$duplicate_drugs_count = mysqli_num_rows($duplicate_drugs_res);

// 4. Missing Voucher Numbers
$missing_voucher_sql = "SELECT DISTINCT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code
                        FROM orders o{$ord_ix}
                        JOIN patients p ON o.client_id = p.patient_id
                        WHERE o.date BETWEEN '$start_date' AND '$end_date'
                          AND o.insured = 1
                          AND o.deleted = 0
                          AND (o.voucher_rssb IS NULL OR o.voucher_rssb = '')
                        GROUP BY o.client_id, o.date
                        ORDER BY o.date DESC";
$missing_voucher_res = mysqli_query($link, $missing_voucher_sql);
$missing_voucher_count = mysqli_num_rows($missing_voucher_res);

// Total errors
$total_errors = $missing_consult_count + $lab_without_consult_count + $duplicate_drugs_count + $missing_voucher_count;
?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        /* Error Summary Grid */
        .error-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .error-card { background: var(--card); padding: 24px; border-radius: 16px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); transition: transform 0.2s; }
        .error-card:hover { transform: translateY(-4px); }
        .error-title { font-size: 13px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        .error-value { font-size: 32px; font-weight: 800; color: #0f172a; }
        .error-badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
        
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #9a3412; }
        .badge-info { background: #f0f9ff; color: #075985; }
        .badge-success { background: #f0fdf4; color: #15803d; }

        /* Error Panels */
        .error-panel { background: var(--card); border-radius: 16px; border: 1px solid var(--border); overflow: hidden; margin-bottom: 30px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #fbfcfd; }
        .panel-title { font-weight: 700; font-size: 18px; color: #0f172a; display: flex; align-items: center; gap: 12px; }
        .panel-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        
        .icon-critical { background: #fee2e2; color: #991b1b; }
        .icon-warning { background: #fef3c7; color: #9a3412; }
        .icon-info { background: #f0f9ff; color: #075985; }

        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 16px 24px; font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 16px 24px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tr:hover { background: #fbfcfd; }

        .btn-action { padding: 8px 16px; border-radius: 10px; border: 1px solid var(--border); background: white; cursor: pointer; color: var(--text-main); transition: all 0.2s; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-weight: 600; }
        .btn-action:hover { color: var(--primary); border-color: var(--primary); background: #f0f9ff; }

        .severity-label { padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; }
        .label-critical { background: #991b1b; color: white; }
        .label-high { background: #ea580c; color: white; }
        .label-medium { background: #0284c7; color: white; }
        .label-low { background: #059669; color: white; }

        .summary-box { background: var(--sidebar); color: white; padding: 32px; border-radius: 20px; margin-top: 40px; display: flex; align-items: center; gap: 40px; }
        .summary-item { flex: 1; }
        .summary-label { font-size: 14px; color: #94a3b8; margin-bottom: 8px; font-weight: 500; }
        .summary-value { font-size: 36px; font-weight: 800; }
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
        .main-wrapper > .page-header { padding: 12px 16px !important; border-radius: 12px !important; margin-bottom: 14px !important; gap: 14px !important; flex-wrap: wrap;
            background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 60%, #2C7BE5 100%) !important; border: 0 !important; box-shadow: 0 8px 20px rgba(27, 59, 111, .18) !important; }
        .main-wrapper > .page-header > img { height: 40px !important; border-radius: 8px !important; background: #fff; box-shadow: none !important; }
        .main-wrapper > .page-header h1 { font-size: 19px !important; color: #fff !important; }
        .main-wrapper > .page-header p { font-size: 12px !important; color: rgba(255,255,255,.85) !important; margin-top: 2px !important; }
        .main-wrapper > .page-header p span { color: #fff !important; }
        .main-wrapper > .page-header form { padding: 6px 8px !important; border: 0 !important; border-radius: 10px !important; gap: 8px !important; }
        .main-wrapper > .page-header form input, .main-wrapper > .page-header form select { padding: 5px 8px !important; font-size: 12.5px !important; }
        .main-wrapper > .page-header form .btn-primary { background: #1D5FC4; border-radius: 8px; }
        .error-grid { gap: 12px; margin-bottom: 14px; }
        .error-card { padding: 12px 14px; border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .error-card:hover { transform: none; }
        .error-title { font-size: 12px; margin-bottom: 6px; }
        .error-value { font-size: 24px; }
        .error-panel { border-radius: 10px; margin-bottom: 14px; }
        .panel-icon { width: 30px; height: 30px; font-size: 14px; border-radius: 8px; }
        .btn-action { padding: 5px 12px; border-radius: 8px; font-size: 12.5px; }
        .summary-box { padding: 18px 22px; border-radius: 12px; margin-top: 18px; gap: 24px; background: linear-gradient(135deg, #1F3B70 0%, #1D5FC4 100%); }
        .summary-value { font-size: 26px; }
        .panel-header { padding: 10px 14px; }
        .panel-title { font-size: 14.5px; }
        .error-panel th { padding: 9px 12px; font-size: 11px; }
        .error-panel td { padding: 8px 12px; font-size: 13px; }
        @media (max-width: 1200px) { .error-grid { grid-template-columns: repeat(2, 1fr); } }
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
            <?= cbhi_nav_links('errors') ?>
        </div>
        <div class="sidebar-footer">
            <?php require_once __DIR__ . '/../config/facility_name.php'; $msFac = medisoft_facility_foot_html('inherit', false); if ($msFac !== '') echo '<div style="font-size:11px;opacity:.9;margin-bottom:8px">' . $msFac . '</div>'; /* 17 Dec 2026 */ ?>
            <span data-ms-lang-slot></span>
            <a href="../logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-wrapper">
        <div class="page-header" style="display: flex; align-items: center; gap: 20px; background: white; padding: 24px; border-radius: 20px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); margin-bottom: 32px;">
            <img src="Medisoft logo.jpeg" alt="Medisoft" style="height: 60px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
            <div style="flex: 1;">
                <h1 style="margin: 0; font-size: 26px;">Error Detection</h1>
                <p style="margin: 0;">Automated validation for claims in <span style="color: var(--primary); font-weight: 600;"><?= $display_range ?></span></p>
            </div>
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
                <button type="submit" class="btn-action" style="background: var(--primary); color: white; border: none;">Apply Range</button>
            </form>
        </div>

        <div class="error-grid">
            <div class="error-card" style="border-top: 4px solid var(--danger);">
                <div class="error-title">Missing Consultations <span class="error-badge badge-critical">Critical</span></div>
                <div class="error-value" style="color: var(--danger);"><?= $missing_consult_count ?></div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">Visits without doctor consult</p>
            </div>
            <div class="error-card" style="border-top: 4px solid var(--warning);">
                <div class="error-title">Lab Without Results <span class="error-badge badge-warning">High</span></div>
                <div class="error-value" style="color: var(--warning);"><?= $lab_without_consult_count ?></div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">Laboratory tests without results</p>
            </div>
            <div class="error-card" style="border-top: 4px solid var(--primary);">
                <div class="error-title">Duplicate Drugs <span class="error-badge badge-info">Medium</span></div>
                <div class="error-value" style="color: var(--primary);"><?= $duplicate_drugs_count ?></div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;">Overlapping medication entries</p>
            </div>
            <div class="error-card" style="border-top: 4px solid var(--success);">
                <div class="error-title">Voucher Recording <span class="error-badge badge-success">Info</span></div>
                <div class="error-value" style="color: var(--success);"><?= $missing_voucher_count ?></div>
                <p style="font-size: 12px; color: var(--text-muted); margin-top: 8px;"> Not recorded in RSSB Kwivuza</p>
            </div>
        </div>

        <!-- Missing Consultations -->
        <div class="error-panel">
            <div class="panel-header">
                <div class="panel-title">
                    <div class="panel-icon icon-critical"><i class="fas fa-user-md"></i></div>
                    Missing Consultation Records (<?= $missing_consult_count ?>)
                </div>
                <span class="severity-label label-critical">BLOCKING ERROR</span>
            </div>
            <?php if ($missing_consult_count > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Patient ID</th>
                            <th>Beneficiary Name</th>
                            <th>Provider Name</th>
                            <th>Visit Date</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($missing_consult_res)): ?>
                        <tr>
                            <td style="font-weight: 700;"><?= $row['client_id'] ?></td>
                            <td><?= htmlspecialchars($row['beneficiary']) ?></td>
                            <td><?= $row['provider_name'] ?: 'N/A' ?></td>
                            <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                            <td style="text-align: right;">
                                <a href="approvebill.php?client_id=<?= urlencode($row['client_id']) ?>&visit_date=<?= urlencode($row['date']) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&readonly=1" class="btn-action">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <?php if ($row['is_collected'] == 1): ?>
                                <span style="color: var(--success); font-size: 12px; margin-left: 8px;"><i class="fas fa-check-circle"></i> Collected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="padding: 60px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-check-circle" style="font-size: 48px; color: var(--success); margin-bottom: 16px;"></i>
                <p style="font-weight: 600;">System Clean: All visits have consultations.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Lab Without Consultation -->
        <div class="error-panel">
            <div class="panel-header">
                <div class="panel-title">
                    <div class="panel-icon icon-warning"><i class="fas fa-flask"></i></div>
                    Laboratory Exams without Answers (<?= $lab_without_consult_count ?>)
                </div>
                <span class="severity-label label-high">HIGH RISK</span>
            </div>
            <?php if ($lab_without_consult_count > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Patient Beneficiary</th>
                            <th>Lab Product</th>
                            <th>Quantity</th>
                            <th>Claimed (RWF)</th>
                            <th>Visit Date</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($lab_without_consult_res)): ?>
                        <tr>
                            <td style="font-weight: 700;"><?= htmlspecialchars($row['beneficiary']) ?></td>
                            <td><?= htmlspecialchars($row['item']) ?></td>
                            <td><?= $row['quantity'] ?></td>
                            <td style="font-weight: 700; color: var(--primary);"><?= number_format($row['quantity'] * $row['unityp']) ?></td>
                            <td><?= date('d M Y', strtotime($row['date'])) ?></td>
                            <td style="text-align: right;">
                                <a href="approvebill.php?client_id=<?= urlencode($row['client_id']) ?>&visit_date=<?= urlencode($row['date']) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&readonly=1" class="btn-action">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <?php if ($row['is_collected'] == 1): ?>
                                <span style="color: var(--success); font-size: 12px; margin-left: 8px;"><i class="fas fa-check-circle"></i> Collected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="padding: 60px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-check-circle" style="font-size: 48px; color: var(--success); margin-bottom: 16px;"></i>
                <p style="font-weight: 600;">System Clean: All lab tests are correctly requested.</p>
            </div>
            <?php endif; ?>
        </div>

        <div class="summary-box">
            <div class="summary-item">
                <div class="summary-label">Total Errors Found</div>
                <div class="summary-value"><?= $total_errors ?></div>
            </div>
            <div style="width: 2px; height: 60px; background: rgba(255,255,255,0.1);"></div>
            <div class="summary-item">
                <div class="summary-label">Blocking Issues</div>
                <div class="summary-value" style="color: var(--danger);"><?= $missing_consult_count ?></div>
            </div>
            <div style="width: 2px; height: 60px; background: rgba(255,255,255,0.1);"></div>
            <div class="summary-item">
                <div class="summary-label">Financial Risk (RWF)</div>
                <div class="summary-value">System Calculated</div>
            </div>
        </div>
    </div>
</body>
</html>
