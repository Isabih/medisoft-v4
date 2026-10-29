<?php
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');

if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
}

$patient_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($patient_id <= 0) {
    echo "Invalid Patient ID";
    exit;
}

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

// Ensure cbhi_notifications table exists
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

// Handle collect error request
if (isset($_POST['collect_error'])) {
    $error_type = $_POST['error_type'] ?? '';
    $visit_date = $_POST['visit_date'] ?? '';
    
    if ($error_type && $visit_date) {
        // Insert or update verification note to mark error as collected
        $check_note = "SELECT id FROM cbhi_verification_notes 
                      WHERE client_id = $patient_id AND visit_date = '$visit_date'";
        $check_res = mysqli_query($link, $check_note);
        
        if (mysqli_num_rows($check_res) > 0) {
            // Update existing note
            $update_note = "UPDATE cbhi_verification_notes 
                          SET error_collected = 1, collected_at = NOW(), collected_by = '{$_SESSION['valid_user']}'
                          WHERE client_id = $patient_id AND visit_date = '$visit_date'";
            mysqli_query($link, $update_note);
        } else {
            // Insert new note
            $insert_note = "INSERT INTO cbhi_verification_notes 
                          (client_id, visit_date, error_collected, collected_at, collected_by, created_at)
                          VALUES ($patient_id, '$visit_date', 1, NOW(), '{$_SESSION['valid_user']}', NOW())";
            mysqli_query($link, $insert_note);
        }
        
        // Get patient name for notification
        $patient_sql = "SELECT beneficiary FROM patients WHERE patient_id = $patient_id";
        $patient_res = mysqli_query($link, $patient_sql);
        $patient_data = mysqli_fetch_assoc($patient_res);
        $patient_name = $patient_data['beneficiary'] ?? 'Unknown Patient';
        
        // Create notification for nurse
        $error_type_display = ($error_type == 'missing_consultation') ? 'Missing Consultation' : 
                             (($error_type == 'lab_without_consult') ? 'Lab Without Consultation' : 'Error');
        $message = "Please correct the $error_type_display for patient: $patient_name (Visit Date: " . date('d M Y', strtotime($visit_date)) . ")";
        
        $insert_notif = "INSERT INTO cbhi_notifications 
                        (client_id, visit_date, message, notification_type, created_by)
                        VALUES ($patient_id, '$visit_date', '$message', 'error_correction', '{$_SESSION['valid_user']}')";
        mysqli_query($link, $insert_notif);
        
        header("Location: cbhi_client_details.php?id=$patient_id&selected_date=$visit_date&collected=1");
        exit;
    }
}

// Fetch basic patient info
$sql_patient = "SELECT p.*, i.insurance 
               FROM patients p
               LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
               LEFT JOIN insurances i ON ip.insu_id = i.id
               WHERE p.patient_id = $patient_id";
$res_patient = mysqli_query($link, $sql_patient);
$patient = mysqli_fetch_assoc($res_patient);

if (!$patient) {
    echo "Patient not found";
    exit;
}

// Get selected date from GET parameter, default to most recent date
$selected_date = isset($_GET['selected_date']) ? $_GET['selected_date'] : '';

// Fetch orders from Orders table with item names based on type - CBHI insured items
$sql_orders = "SELECT o.*,
              CASE 
                WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation') THEN a.act
                WHEN o.type = 'med' THEN pr.full_desc
                WHEN o.type = 'consommable' THEN c.name_consommable
                ELSE o.item
              END as item_name
              FROM orders o
              LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation')
              LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
              LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
              WHERE o.client_id = $patient_id 
                AND o.deleted = 0
                AND o.insured = 1
              ORDER BY o.date DESC, o.time DESC";
$res_orders = mysqli_query($link, $sql_orders);

// Group orders by date and get all available dates
$orders_by_date = [];
$available_dates = [];
while ($row = mysqli_fetch_assoc($res_orders)) {
    $orders_by_date[$row['date']][] = $row;
    $available_dates[] = $row['date'];
}

// Remove duplicates from available dates
$available_dates = array_values(array_unique($available_dates));

// Set default selected date to most recent if not specified
if (empty($selected_date) && !empty($available_dates)) {
    $selected_date = $available_dates[0];
}

// Filter orders by selected date
$filtered_orders = isset($orders_by_date[$selected_date]) ? $orders_by_date[$selected_date] : [];

// Fetch diagnostics from diag_client and diags tables for selected date
$diagnostics = [];
if (!empty($selected_date)) {
    $diag_sql = "SELECT d.french 
                 FROM diag_client dc 
                 JOIN diags d ON dc.diag_id = d.id 
                 WHERE dc.client_id = $patient_id 
                   AND dc.date = '$selected_date'";
    $diag_res = mysqli_query($link, $diag_sql);
    if ($diag_res) {
        while ($row = mysqli_fetch_assoc($diag_res)) {
            if (!empty($row['french'])) {
                $diagnostics[] = $row['french'];
            }
        }
    }
}

// Fetch plaints (complaints) from vital_sign and plaintes tables for selected date
$plaints = [];
if (!empty($selected_date)) {
    $plaint_sql = "SELECT p.plainte 
                   FROM vital_sign vs 
                   JOIN plaintes p ON vs.value = p.id 
                   WHERE vs.vital_id = 9 
                     AND vs.patient_id = $patient_id 
                     AND vs.date = '$selected_date'";
    $plaint_res = mysqli_query($link, $plaint_sql);
    if ($plaint_res) {
        while ($row = mysqli_fetch_assoc($plaint_res)) {
            if (!empty($row['plainte'])) {
                $plaints[] = $row['plainte'];
            }
        }
    }
}

// Fetch lab results for selected date
$lab_results = [];
if (!empty($selected_date)) {
    $lab_sql = "SELECT 
                o.client_id, 
                o.date, 
                a.act,
                lr.pos_neg_result,
                lr.comment
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type='laboratoire' 
              AND o.client_id = $patient_id
              AND o.date = '$selected_date'
              AND o.deleted = 0";
    $lab_res = mysqli_query($link, $lab_sql);
    $lab_seen = [];
    if ($lab_res) {
        while ($row = mysqli_fetch_assoc($lab_res)) {
            $k = $row['client_id'].'_'.$row['date'].'_'.$row['act'];
            if (!isset($lab_seen[$k])) {
                $lab_seen[$k] = true;
                if ($row['pos_neg_result'] == 1) {
                    $result = "<span style='color:green;'>Positive</span>";
                } elseif ($row['pos_neg_result'] == 3) {
                    $result = "<span style='color:red;'>Negative</span>";
                } elseif (!empty($row['comment'])) {
                    $result = $row['comment'];
                } else {
                    $result = "<b style='color:black;'>No results</b>";
                }
                $lab_results[] = [
                    'act' => $row['act'],
                    'result' => $result
                ];
            }
        }
    }
}

// Calculate totals for selected date
$total_cbhi = 0;
$total_items = 0;
foreach ($filtered_orders as $order) {
    $amount = $order['quantity'] * $order['unityp'];
    if ($order['type'] == 'TM') {
        $total_cbhi += $amount;
    } else {
        $total_cbhi += $amount;
    }
    $total_items++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Details - <?php echo htmlspecialchars($patient['beneficiary']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --primary: #2563eb;
            --primary-light: #eff6ff;
            --success: #10b981;
            --success-light: #ecfdf5;
            --warning: #f59e0b;
            --warning-light: #fef3c7;
            --border: #e2e8f0;
            --font-family: 'Inter', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-family);
            background-color: var(--bg-color);
            color: var(--text-main);
            padding: 40px 20px;
            line-height: 1.5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 24px;
            transition: transform 0.2s;
        }

        .back-link:hover {
            transform: translateX(-4px);
        }

        .header {
            background: white;
            padding: 24px 32px;
            border-radius: 16px;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo-container img {
            height: 56px;
            width: auto;
            object-fit: contain;
        }

        .header-title h1 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .header-title p {
            font-size: 14px;
            color: var(--text-muted);
        }

        .header-badge {
            padding: 8px 16px;
            background: var(--primary-light);
            color: var(--primary);
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            border: 1px solid var(--border);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .summary-card h3 {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }

        .summary-card .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-dark);
        }

        .summary-card .value.cbhi { color: var(--primary); }
        .summary-card .value.tm { color: var(--success); }

        .patient-info {
            background: white;
            padding: 24px 32px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .patient-info h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px 24px;
        }

        .info-item {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .orders-section {
            background: white;
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            padding: 20px 32px;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .date-group {
            border-bottom: 1px solid var(--border);
        }

        .date-group:last-child {
            border-bottom: none;
        }

        .date-header {
            padding: 16px 32px;
            background: #fdfdfd;
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
            border-bottom: 1px solid var(--border);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 12px 32px;
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: white;
            border-bottom: 1px solid var(--border);
        }

        td {
            padding: 14px 32px;
            font-size: 14px;
            color: var(--text-dark);
            border-bottom: 1px solid var(--border);
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background-color: #f8fafc;
        }

        .type-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .type-cbhi {
            background: var(--primary-light);
            color: var(--primary);
        }

        .type-tm {
            background: var(--success-light);
            color: var(--success);
        }

        .amount {
            font-weight: 600;
            font-family: 'Monaco', 'Consolas', monospace;
        }

        .empty-state {
            padding: 60px 32px;
            text-align: center;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .empty-state p {
            font-size: 16px;
        }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
    <div class="container">
        <a href="cbhi_dash.php" class="back-link"><i class="fas fa-chevron-left"></i> Back to Dashboard</a>
        
        <div class="header">
            <div class="logo-container">
                <img src="Medisoft logo.jpeg" alt="Medisoft Logo">
                <div class="header-title">
                    <h1><?php echo htmlspecialchars($patient['beneficiary']); ?></h1>
                    <p>Patient ID: <?php echo $patient['patient_id']; ?></p>
                </div>
            </div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <?php if (isset($_GET['collected']) && $_GET['collected'] == 1): ?>
                    <div style="background: var(--success-light); color: var(--success); padding: 8px 16px; border-radius: 8px; font-weight: 600; font-size: 14px;">
                        <i class="fas fa-check-circle"></i> Error Collected
                    </div>
                <?php endif; ?>
                <div class="header-badge">CBHI Insurance</div>
            </div>
        </div>

        <div class="summary-cards">
            <div class="summary-card">
                <h3><i class="fas fa-shield-alt"></i> Total CBHI Claims (<?php echo date('F d, Y', strtotime($selected_date)); ?>)</h3>
                <div class="value cbhi"><?php echo number_format($total_cbhi); ?> RWF</div>
            </div>
            <div class="summary-card">
                <h3><i class="fas fa-file-invoice"></i> Total Items</h3>
                <div class="value"><?php echo $total_items; ?></div>
            </div>
        </div>

        <div class="patient-info" style="margin-bottom: 30px;">
            <h2><i class="fas fa-calendar-alt"></i> Select Visit Date</h2>
            <select id="dateSelector" onchange="changeDate()" style="padding: 10px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; font-family: var(--font-family); min-width: 200px;">
                <?php foreach ($available_dates as $date): ?>
                    <option value="<?php echo $date; ?>" <?php echo $date == $selected_date ? 'selected' : ''; ?>>
                        <?php echo date('F d, Y', strtotime($date)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="patient-info">
            <h2><i class="fas fa-user-circle"></i> Patient Information</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Insurance</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['insurance'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Insurance Code</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['insurance_code'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date of Birth / Age</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['age'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Sex</span>
                    <span class="info-value"><?php echo $patient['sex'] ?: 'N/A'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Phone</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['tel'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">NIDA / ID Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['nida'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Head of Family</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['chef'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Family Code</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['famille'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Affiliation Number</span>
                    <span class="info-value"><?php echo htmlspecialchars($patient['num_affiliation'] ?: 'N/A'); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Disability</span>
                    <span class="info-value"><?php echo $patient['disability'] ? 'Yes' : 'No'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Prisoner</span>
                    <span class="info-value"><?php echo $patient['prisoner'] ? 'Yes' : 'No'; ?></span>
                </div>
            </div>
        </div>

        <div class="orders-section">
            <div class="section-header">
                <h2><i class="fas fa-file-medical-alt"></i> Orders History (CBHI Insured Items) - <?php echo date('F d, Y', strtotime($selected_date)); ?></h2>
            </div>
            
            <!-- Tabs -->
            <div style="display: flex; gap: 8px; padding: 16px 32px 0; border-bottom: 1px solid var(--border);">
                <button class="tab-btn active" onclick="switchTab('items')" style="padding: 8px 16px; border: none; background: var(--primary); color: white; border-radius: 6px 6px 0 0; cursor: pointer; font-size: 14px; font-weight: 600;">Items</button>
                <button class="tab-btn" onclick="switchTab('diagnostics')" style="padding: 8px 16px; border: none; background: #f1f5f9; color: var(--text-muted); border-radius: 6px 6px 0 0; cursor: pointer; font-size: 14px; font-weight: 600;">Diagnostics</button>
                <button class="tab-btn" onclick="switchTab('plaints')" style="padding: 8px 16px; border: none; background: #f1f5f9; color: var(--text-muted); border-radius: 6px 6px 0 0; cursor: pointer; font-size: 14px; font-weight: 600;">Plaints</button>
                <button class="tab-btn" onclick="switchTab('labresults')" style="padding: 8px 16px; border: none; background: #f1f5f9; color: var(--text-muted); border-radius: 6px 6px 0 0; cursor: pointer; font-size: 14px; font-weight: 600;">Lab Results</button>
            </div>
            
            <!-- Tab Content: Items -->
            <div class="tab-content active" id="tab-items">
                <?php if (empty($filtered_orders)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>No CBHI-insured items found for this date.</p>
                    </div>
                <?php else: ?>
                    <div style="padding: 24px;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>Unit Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($filtered_orders as $order): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($order['item_name'] ?: 'N/A'); ?></td>
                                        <td><?php echo $order['quantity']; ?></td>
                                        <td><?php echo number_format($order['unityp']); ?> RWF</td>
                                        <td class="amount"><?php echo number_format($order['quantity'] * $order['unityp']); ?> RWF</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Tab Content: Diagnostics -->
            <div class="tab-content" id="tab-diagnostics" style="display: none; padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Diagnostics</h3>
                <?php if (!empty($diagnostics)): ?>
                    <div style="background: #f8fafc; border-radius: 8px; padding: 16px;">
                        <?php foreach ($diagnostics as $diag): ?>
                            <div style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; color: #475569;"><?= htmlspecialchars($diag) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: var(--text-muted); font-style: italic;">No diagnostics recorded</div>
                <?php endif; ?>
            </div>
            
            <!-- Tab Content: Plaints -->
            <div class="tab-content" id="tab-plaints" style="display: none; padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Patient Complaints</h3>
                <?php if (!empty($plaints)): ?>
                    <div style="background: #f8fafc; border-radius: 8px; padding: 16px;">
                        <?php foreach ($plaints as $plaint): ?>
                            <div style="padding: 8px 0; border-bottom: 1px solid #e2e8f0; color: #475569;"><?= htmlspecialchars($plaint) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: var(--text-muted); font-style: italic;">No complaints recorded</div>
                <?php endif; ?>
            </div>
            
            <!-- Tab Content: Lab Results -->
            <div class="tab-content" id="tab-labresults" style="display: none; padding: 24px;">
                <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Laboratory Results</h3>
                <?php if (!empty($lab_results)): ?>
                    <div style="background: #f8fafc; border-radius: 8px; padding: 16px;">
                        <?php foreach ($lab_results as $lab): ?>
                            <div style="padding: 12px 0; border-bottom: 1px solid #e2e8f0; color: #475569; display: flex; justify-content: space-between;">
                                <span style="font-weight: 500;"><?= htmlspecialchars($lab['act']) ?></span>
                                <span><?= $lab['result'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="color: var(--text-muted); font-style: italic;">No lab results recorded</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
        function changeDate() {
            const selectedDate = document.getElementById('dateSelector').value;
            window.location.href = 'cbhi_client_details.php?id=<?php echo $patient_id; ?>&selected_date=' + selectedDate;
        }

        function switchTab(tabName) {
            // Hide all tab content
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.style.display = 'none';
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById('tab-' + tabName).style.display = 'block';
            document.getElementById('tab-' + tabName).classList.add('active');
            
            // Update button styles
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.style.background = '#f1f5f9';
                btn.style.color = 'var(--text-muted)';
            });
            event.target.style.background = 'var(--primary)';
            event.target.style.color = 'white';
        }
    </script>
</body>
</html>
