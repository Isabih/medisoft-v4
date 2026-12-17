<?php
error_reporting(0);
ini_set('display_errors', 0);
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

// Handle bulk verification request - must be before any HTML output
if (isset($_POST['bulk_verify']) && $_POST['bulk_verify'] == '1') {
    header('Content-Type: application/json');
    error_log("Bulk verify request received");

    $client_ids = json_decode($_POST['client_ids'], true);
    $visit_dates = json_decode($_POST['visit_dates'], true);
    $status = mysqli_real_escape_string($link, $_POST['status']);
    $note = mysqli_real_escape_string($link, cbhi_verification_note_for_status($status, $_POST['note'] ?? ''));
    $verified_by = $_SESSION['valid_user'];
    $verified_at = date('Y-m-d H:i:s');

    error_log("Client IDs: " . print_r($client_ids, true));
    error_log("Visit dates: " . print_r($visit_dates, true));
    error_log("Status: " . $status);

    $success_count = 0;
    $errors = [];

    for ($i = 0; $i < count($client_ids); $i++) {
        $client_id = mysqli_real_escape_string($link, $client_ids[$i]);
        $visit_date = mysqli_real_escape_string($link, $visit_dates[$i]);

        error_log("Processing client $client_id, visit date $visit_date");

        // Check if verification record exists
        $check_sql = "SELECT id FROM cbhi_verification_notes WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
        $check_res = mysqli_query($link, $check_sql);

        if (mysqli_num_rows($check_res) > 0) {
            $update_sql = "UPDATE cbhi_verification_notes SET ver_status = '$status', notes = '$note', verified_by = '$verified_by', verified_at = '$verified_at' WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
            if (mysqli_query($link, $update_sql)) {
                $success_count++;
                error_log("Updated client $client_id successfully");
            } else {
                $errors[] = "Failed to update client $client_id: " . mysqli_error($link);
                error_log("Failed to update client $client_id: " . mysqli_error($link));
            }
        } else {
            $insert_sql = "INSERT INTO cbhi_verification_notes (client_id, visit_date, ver_status, notes, verified_by, verified_at) VALUES ('$client_id', '$visit_date', '$status', '$note', '$verified_by', '$verified_at')";
            if (mysqli_query($link, $insert_sql)) {
                $success_count++;
                error_log("Inserted client $client_id successfully");
            } else {
                $errors[] = "Failed to insert client $client_id: " . mysqli_error($link);
                error_log("Failed to insert client $client_id: " . mysqli_error($link));
            }
        }
    }

    error_log("Bulk verify completed. Success: $success_count, Errors: " . count($errors));

    if (count($errors) > 0) {
        echo json_encode(['success' => false, 'message' => implode('; ', $errors)]);
    } else {
        echo json_encode(['success' => true, 'message' => "Successfully verified $success_count clients"]);
    }
    exit;
}

// Handle fetching affected clients for a notification - must be before any HTML output
if (isset($_GET['fetch_affected_clients'])) {
    header('Content-Type: application/json');
    
    try {
        $error_type = mysqli_real_escape_string($link, $_GET['error_type']);
        $affected_clients = [];
        
        if ($error_type == 'missing_consultation') {
            $error_sql = "SELECT DISTINCT o.client_id, MAX(o.voucher_rssb) as voucher_rssb
                          FROM orders o 
                          WHERE o.insured = 1 
                            AND o.deleted = 0
                          GROUP BY o.client_id
                          HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
                          LIMIT 100";
            $error_res = @mysqli_query($link, $error_sql);
            if ($error_res) {
                while ($row = mysqli_fetch_assoc($error_res)) {
                    $affected_clients[] = [
                        'client_id' => $row['client_id'],
                        'voucher_rssb' => $row['voucher_rssb'] ?? ''
                    ];
                }
            }
        } elseif ($error_type == 'lab_without_request') {
            $lab_error_sql = "SELECT DISTINCT o.client_id, MAX(o.voucher_rssb) as voucher_rssb
                              FROM orders o 
                              WHERE o.type = 'laboratoire'
                                AND o.insured = 1 
                                AND o.deleted = 0
                              GROUP BY o.client_id
                              HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
                              LIMIT 100";
            $lab_error_res = @mysqli_query($link, $lab_error_sql);
            if ($lab_error_res) {
                while ($row = mysqli_fetch_assoc($lab_error_res)) {
                    $affected_clients[] = [
                        'client_id' => $row['client_id'],
                        'voucher_rssb' => $row['voucher_rssb'] ?? ''
                    ];
                }
            }
        } elseif ($error_type == 'duplicate_drugs') {
            $duplicate_drug_sql = "SELECT DISTINCT o.client_id, MAX(o.voucher_rssb) as voucher_rssb
                                  FROM orders o 
                                  WHERE o.type = 'med'
                                    AND o.insured = 1 
                                    AND o.deleted = 0
                                  GROUP BY o.client_id, o.item
                                  HAVING COUNT(*) > 1
                                  LIMIT 100";
            $duplicate_drug_res = @mysqli_query($link, $duplicate_drug_sql);
            if ($duplicate_drug_res) {
                $duplicate_seen = [];
                while ($row = mysqli_fetch_assoc($duplicate_drug_res)) {
                    $client_id = $row['client_id'];
                    if (!isset($duplicate_seen[$client_id])) {
                        $duplicate_seen[$client_id] = true;
                        $affected_clients[] = [
                            'client_id' => $client_id,
                            'voucher_rssb' => $row['voucher_rssb'] ?? ''
                        ];
                    }
                }
            }
        }
        
        echo json_encode(['success' => true, 'affected_clients' => $affected_clients]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Fetch detailed order breakdown via GET parameter
$detail_client_id = isset($_GET['detail_client_id']) ? mysqli_real_escape_string($link, $_GET['detail_client_id']) : '';
$detail_date = isset($_GET['detail_date']) ? mysqli_real_escape_string($link, $_GET['detail_date']) : '';

$detail_orders = [];
if ($detail_client_id && $detail_date) {
    $detail_sql = "SELECT o.*, p.beneficiary,
                   CASE 
                     WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation') THEN a.act
                     WHEN o.type = 'med' THEN pr.full_desc
                     WHEN o.type = 'consommable' THEN c.name_consommable
                     ELSE o.item
                   END as item_name
                   FROM orders o
                   JOIN patients p ON o.client_id = p.patient_id
                   LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation')
                   LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
                   LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
                   WHERE o.client_id = '$detail_client_id'
                     AND o.date = '$detail_date'
                     AND o.deleted = 0
                     AND o.insured = 1
                   ORDER BY o.time";
    $detail_res = mysqli_query($link, $detail_sql);
    while ($row = mysqli_fetch_assoc($detail_res)) {
        $detail_orders[] = $row;
    }
    
    // Fetch soins items from orders joined with acts
    $soins_sql = "SELECT o.client_id, o.date, o.time, a.act, o.quantity, o.unityp
                  FROM orders o
                  JOIN acts a ON o.item = a.act_id
                  WHERE o.type='soins' 
                    AND o.client_id = '$detail_client_id'
                    AND o.date = '$detail_date'
                    AND o.deleted = 0";
    $soins_res = mysqli_query($link, $soins_sql);
    $soins_items = [];
    while ($row = mysqli_fetch_assoc($soins_res)) {
        $soins_items[] = $row;
    }
    
    // Fetch voucher_rssb from orders table using MAX (same as main query)
    $voucher_sql = "SELECT MAX(o.voucher_rssb) as voucher_rssb
                    FROM orders o
                    WHERE o.client_id = '$detail_client_id'
                      AND o.date = '$detail_date'
                      AND o.deleted = 0";
    $voucher_res = mysqli_query($link, $voucher_sql);
    $voucher_row = mysqli_fetch_assoc($voucher_res);
    $voucher_from_orders = $voucher_row['voucher_rssb'] ?? '';
    
    // Fetch diagnostics from diag_client and diags tables
    $diagnostics = [];
    $diag_sql = "SELECT d.french 
                 FROM diag_client dc 
                 JOIN diags d ON dc.diag_id = d.id 
                 WHERE dc.client_id = '$detail_client_id' 
                   AND dc.date = '$detail_date'";
    $diag_res = mysqli_query($link, $diag_sql);
    if ($diag_res) {
        while ($row = mysqli_fetch_assoc($diag_res)) {
            if (!empty($row['french'])) {
                $diagnostics[] = $row['french'];
            }
        }
    }
    
    // Fetch lab results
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
              AND o.client_id = '$detail_client_id'
              AND o.date = '$detail_date'
              AND o.deleted = 0";
    $lab_res = mysqli_query($link, $lab_sql);
    $lab_results = [];
    $lab_seen = [];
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
    
    // Fetch plaints (complaints) from vital_sign and plaintes tables
    $plaints = [];
    $plaint_sql = "SELECT p.plainte 
                   FROM vital_sign vs 
                   JOIN plaintes p ON vs.value = p.id 
                   WHERE vs.vital_id = 9 
                     AND vs.patient_id = '$detail_client_id' 
                     AND vs.date = '$detail_date'";
    $plaint_res = mysqli_query($link, $plaint_sql);
    if ($plaint_res) {
        while ($row = mysqli_fetch_assoc($plaint_res)) {
            if (!empty($row['plainte'])) {
                $plaints[] = $row['plainte'];
            }
        }
    }
}

// Fetch explanations from cbhi_explanations table
$explanations = [];
if ($detail_client_id && $detail_date) {
    // Check if table exists first
    $table_check = mysqli_query($link, "SHOW TABLES LIKE 'cbhi_explanations'");
    if (mysqli_num_rows($table_check) > 0) {
        $exp_sql = "SELECT explanation, submitted_by, submitted_at 
                    FROM cbhi_explanations 
                    WHERE client_id = '$detail_client_id' 
                      AND visit_date = '$detail_date'
                    ORDER BY submitted_at DESC";
        $exp_res = mysqli_query($link, $exp_sql);
        if ($exp_res) {
            while ($row = mysqli_fetch_assoc($exp_res)) {
                $explanations[] = $row;
            }
        }
    }
}

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

// Handle AJAX request for order details
if (isset($_GET['get_order_details']) && $_GET['get_order_details'] == '1') {
    $client_id = mysqli_real_escape_string($link, $_GET['client_id']);
    $date = mysqli_real_escape_string($link, $_GET['date']);
    
    $detail_sql = "SELECT o.*, p.beneficiary,
                   CASE 
                     WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation') THEN a.act
                     WHEN o.type = 'med' THEN COALESCE(NULLIF(pr.description, ''), pr.full_desc) /* 17 Dec 2026: products has no prod_name */
                     WHEN o.type = 'consommable' THEN COALESCE(NULLIF(c.name_consommable, ''), c.full_desc) /* consommables has no name */
                     ELSE o.item
                   END as item_name
                   FROM orders o
                   JOIN patients p ON o.client_id = p.patient_id
                   LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation')
                   LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
                   LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
                   WHERE o.client_id = '$client_id'
                     AND o.date = '$date'
                     AND o.deleted = 0
                     AND o.insured = 1
                   ORDER BY o.time";
    
    $detail_res = mysqli_query($link, $detail_sql);
    $orders = [];

    while ($row = mysqli_fetch_assoc($detail_res)) {
        $orders[] = $row;
    }

    // complaints (vital_id 9 = plaintes, joined back to their text)
    $plaints = [];
    $plaint_res = mysqli_query($link, "SELECT p.plainte
                   FROM vital_sign vs
                   JOIN plaintes p ON vs.value = p.id
                   WHERE vs.vital_id = 9
                     AND vs.patient_id = '$client_id'
                     AND vs.date = '$date'");
    if ($plaint_res) {
        while ($row = mysqli_fetch_assoc($plaint_res)) {
            if (!empty($row['plainte'])) $plaints[] = $row['plainte'];
        }
    }

    // diagnostics
    $diagnostics = [];
    $diag_res = mysqli_query($link, "SELECT d.french
                 FROM diag_client dc
                 JOIN diags d ON dc.diag_id = d.id
                 WHERE dc.client_id = '$client_id'
                   AND dc.date = '$date'");
    if ($diag_res) {
        while ($row = mysqli_fetch_assoc($diag_res)) {
            if (!empty($row['french'])) $diagnostics[] = $row['french'];
        }
    }

    // lab results — same join as the server-rendered detail view
    $lab_results = [];
    $lab_res = mysqli_query($link, "SELECT a.act, lr.pos_neg_result, lr.comment
            FROM orders o
            JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr
                ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type='laboratoire'
              AND o.client_id = '$client_id'
              AND o.date = '$date'
              AND o.deleted = 0");
    $lab_seen = [];
    if ($lab_res) {
        while ($row = mysqli_fetch_assoc($lab_res)) {
            if (isset($lab_seen[$row['act']])) continue;
            $lab_seen[$row['act']] = true;
            if ($row['pos_neg_result'] == 1)     $result = 'Positive';
            elseif ($row['pos_neg_result'] == 3) $result = 'Negative';
            elseif (!empty($row['comment']))     $result = $row['comment'];
            else                                 $result = 'No results';
            $lab_results[] = ['act' => $row['act'], 'result' => $result, 'pos_neg' => $row['pos_neg_result']];
        }
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'orders' => $orders, 'plaints' => $plaints, 'diagnostics' => $diagnostics, 'lab_results' => $lab_results]);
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

// Handle individual claim verification
if (isset($_POST['verify_claim'])) {
    $cid = mysqli_real_escape_string($link, $_POST['client_id']);
    $vdate = mysqli_real_escape_string($link, $_POST['visit_date']);
    $status = (int)$_POST['status'];
    $note = mysqli_real_escape_string($link, cbhi_verification_note_for_status($status, $_POST['note']));
    $voucher = mysqli_real_escape_string($link, $_POST['voucher_rssb']);
    
    // Update or insert verification status
    $check = mysqli_query($link, "SELECT id FROM cbhi_verification_notes WHERE client_id = '$cid' AND visit_date = '$vdate'");
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($link, "UPDATE cbhi_verification_notes SET ver_status = $status, notes = '$note', voucher_rssb = '$voucher', verified_by = '$user', verified_at = NOW() WHERE client_id = '$cid' AND visit_date = '$vdate'");
    } else {
        mysqli_query($link, "INSERT INTO cbhi_verification_notes (client_id, visit_date, ver_status, notes, voucher_rssb, verified_by, verified_at) VALUES ('$cid', '$vdate', $status, '$note', '$voucher', '$user', NOW())");
    }
    
    header("Location: cbhi_verify.php?start_date=$start_date&end_date=$end_date");
    exit;
}

// Handle quick action from dashboard
if (isset($_POST['quick_action'])) {
    $cid = mysqli_real_escape_string($link, $_POST['client_id']);
    $vdate = mysqli_real_escape_string($link, $_POST['visit_date']);
    $status = (int)$_POST['status'];
    $note = mysqli_real_escape_string($link, cbhi_verification_note_for_status($status, $_POST['note']));

    // Update or insert verification status
    $check = mysqli_query($link, "SELECT id FROM cbhi_verification_notes WHERE client_id = '$cid' AND visit_date = '$vdate'");
    if (!$check) {
        die("Error checking verification status: " . mysqli_error($link));
    }
    
    if (mysqli_num_rows($check) > 0) {
        $update = mysqli_query($link, "UPDATE cbhi_verification_notes SET ver_status = $status, notes = '$note', verified_by = '$user', verified_at = NOW() WHERE client_id = '$cid' AND visit_date = '$vdate'");
        if (!$update) {
            die("Error updating verification status: " . mysqli_error($link));
        }
    } else {
        $insert = mysqli_query($link, "INSERT INTO cbhi_verification_notes (client_id, visit_date, ver_status, notes, verified_by, verified_at) VALUES ('$cid', '$vdate', $status, '$note', '$user', NOW())");
        if (!$insert) {
            die("Error inserting verification status: " . mysqli_error($link));
        }
    }

    header("Location: cbhi_verify.php?start_date=$start_date&end_date=$end_date");
    exit;
}

// Handle notification storage via AJAX
if (isset($_POST['send_notification'])) {
    $error_type = mysqli_real_escape_string($link, $_POST['error_type']);
    $count = intval($_POST['count']);
    
    $error_messages = [
        'missing_consultation' => 'Missing Consultations',
        'lab_without_request' => 'Lab Without Results',
        'duplicate_drugs' => 'Duplicate Drugs'
    ];
    
    $message = "$count {$error_messages[$error_type]} detected";
    
    // Store notification in database (create table if not exists)
    $create_table = "CREATE TABLE IF NOT EXISTS cbhi_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        error_type VARCHAR(50),
        message TEXT,
        count INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        is_read BOOLEAN DEFAULT FALSE
    )";
    $create_res = mysqli_query($link, $create_table);
    if (!$create_res) {
        echo json_encode(['success' => false, 'error' => mysqli_error($link)]);
        exit;
    }
    
    // Insert notification
    $insert_notification = "INSERT INTO cbhi_notifications (error_type, message, count) VALUES ('$error_type', '$message', $count)";
    $insert_res = mysqli_query($link, $insert_notification);
    if (!$insert_res) {
        echo json_encode(['success' => false, 'error' => mysqli_error($link)]);
        exit;
    }
    
    echo json_encode(['success' => true]);
    exit;
}

// Pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Handle search parameter
$search = isset($_GET['search']) ? trim(mysqli_real_escape_string($link, $_GET['search'])) : '';
$search_condition = '';
$date_condition = "o.date BETWEEN '$start_date' AND '$end_date'";
if ($search != '') {
    $search_clean = str_replace(' ', '', $search);
    $search_condition = "AND (o.voucher_rssb LIKE '%$search%' OR p.insurance_code LIKE '%$search%' OR p.insurance_code LIKE '%$search_clean%' OR o.client_id LIKE '%$search%' OR p.beneficiary LIKE '%$search%')";
    $date_condition = "1=1"; // Bypass date filter on quick search
}
// 17 Dec 2026: the date index only helps when the list is filtered by date (not on a quick search)
$ord_main = ($search == '') ? $ord_ix : '';

// Handle grouping by diagnostics
$group_by_diagnostics = isset($_GET['group_by']) && $_GET['group_by'] == 'diagnostics';
$diagnostic_groups = [];

if ($group_by_diagnostics) {
    error_log("Grouping by diagnostics enabled");

    // Check if diag_client table exists
    $table_check = @mysqli_query($link, "SHOW TABLES LIKE 'diag_client'");
    if (!$table_check || mysqli_num_rows($table_check) == 0) {
        error_log("Diagnostics table does not exist, falling back to normal view");
        $group_by_diagnostics = false;
    } else {
        // Fetch all clients with their diagnostics
        $diag_sql = "SELECT
                        o.client_id,
                        o.date,
                        p.beneficiary,
                        p.insurance_code,
                        MAX(vn.ver_status) as ver_status,
                        MAX(vn.notes) as notes,
                        MAX(o.voucher_rssb) as voucher_rssb,
                        MAX(vn.verified_at) as verified_at,
                        MAX(vn.verified_by) as verified_by,
                        SUM(CASE WHEN o.type = 'consultation' THEN o.quantity * o.unityp ELSE 0 END) as cat_cons,
                        SUM(CASE WHEN o.type = 'laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as cat_lab,
                        SUM(CASE WHEN o.type = 'med' THEN o.quantity * o.unityp ELSE 0 END) as cat_med,
                        SUM(CASE WHEN o.type = 'consommable' THEN o.quantity * o.unityp ELSE 0 END) as cat_consum,
                        SUM(CASE WHEN o.type = 'soins' THEN o.quantity * o.unityp ELSE 0 END) as cat_soins,
                        SUM(CASE WHEN o.type = 'hospitalisation' THEN o.quantity * o.unityp ELSE 0 END) as cat_hosp,
                        SUM(o.quantity * o.unityp) as total_amount
                     FROM orders o{$ord_main}
                     JOIN patients p ON o.client_id = p.patient_id
                     LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
                     WHERE $date_condition AND o.deleted = 0 AND o.insured = 1 $search_condition
                     GROUP BY o.client_id, o.date, p.beneficiary, p.insurance_code
                     HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''
                     ORDER BY o.date DESC, MAX(o.time) DESC";

        error_log("Diagnostics SQL: " . $diag_sql);
        $diag_res = mysqli_query($link, $diag_sql);

        if (!$diag_res) {
            error_log("Diagnostics query error: " . mysqli_error($link));
            $group_by_diagnostics = false;
        } else {
            error_log("Diagnostics query successful, rows: " . mysqli_num_rows($diag_res));

            // Fetch diagnostics for each client and group them
            while ($row = mysqli_fetch_assoc($diag_res)) {
                error_log("Processing client: " . $row['client_id']);

                // Get diagnostics for this client/visit
                $client_diagnostics_sql = "SELECT d.french
                                   FROM diag_client dc
                                   JOIN diags d ON dc.diag_id = d.id
                                   WHERE dc.client_id = '{$row['client_id']}' AND dc.date = '{$row['date']}'";
                $client_diag_res = @mysqli_query($link, $client_diagnostics_sql);

                $diags = [];
                if ($client_diag_res) {
                    while ($diag_row = mysqli_fetch_assoc($client_diag_res)) {
                        $diags[] = $diag_row['french'];
                    }
                }

                sort($diags);
                $diag_key = implode(', ', $diags);

                if (empty($diag_key)) {
                    $diag_key = 'No Diagnostics';
                }

                error_log("Diagnostic key for client {$row['client_id']}: " . $diag_key);

                if (!isset($diagnostic_groups[$diag_key])) {
                    $diagnostic_groups[$diag_key] = [
                        'diagnostics' => $diag_key,
                        'clients' => [],
                        'total_amount' => 0,
                        'count' => 0
                    ];
                }

                $diagnostic_groups[$diag_key]['clients'][] = $row;
                $diagnostic_groups[$diag_key]['total_amount'] += $row['total_amount'];
                $diagnostic_groups[$diag_key]['count']++;
            }

            error_log("Total diagnostic groups: " . count($diagnostic_groups));
        }
    }
}

// Main query for CHI patients with detailed order breakdown - optimized
$sql_main = "SELECT
                o.client_id,
                o.date,
                p.beneficiary,
                p.insurance_code,
                MAX(vn.ver_status) as ver_status,
                MAX(vn.notes) as notes,
                MAX(o.voucher_rssb) as voucher_rssb,
                MAX(vn.verified_at) as verified_at,
                MAX(vn.verified_by) as verified_by,
                SUM(CASE WHEN o.type = 'consultation' THEN o.quantity * o.unityp ELSE 0 END) as cat_cons,
                SUM(CASE WHEN o.type = 'laboratoire' THEN o.quantity * o.unityp ELSE 0 END) as cat_lab,
                SUM(CASE WHEN o.type = 'med' THEN o.quantity * o.unityp ELSE 0 END) as cat_med,
                SUM(CASE WHEN o.type = 'consommable' THEN o.quantity * o.unityp ELSE 0 END) as cat_consum,
                SUM(CASE WHEN o.type = 'soins' THEN o.quantity * o.unityp ELSE 0 END) as cat_soins,
                SUM(CASE WHEN o.type = 'hospitalisation' THEN o.quantity * o.unityp ELSE 0 END) as cat_hosp,
                SUM(CASE WHEN o.type = 'ambulance' THEN o.quantity * o.unityp ELSE 0 END) as cat_amb,
                SUM(CASE WHEN o.type = 'TM' THEN o.quantity * o.unityp ELSE 0 END) as cat_tm,
                SUM(o.quantity * o.unityp) as total_amount
             FROM orders o{$ord_main}
             JOIN patients p ON o.client_id = p.patient_id
             LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
             WHERE $date_condition AND o.deleted = 0 AND o.insured = 1 $search_condition
             GROUP BY o.client_id, o.date, p.beneficiary, p.insurance_code
             HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''
             ORDER BY o.date DESC, MAX(o.time) DESC
             LIMIT $per_page OFFSET $offset";
$res_main = mysqli_query($link, $sql_main);

// Get total count for pagination
$sql_count = "SELECT COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total
              FROM orders o{$ord_main}
              JOIN patients p ON o.client_id = p.patient_id
              LEFT JOIN cbhi_verification_notes vn ON (o.client_id = vn.client_id AND o.date = vn.visit_date)
              WHERE $date_condition AND o.deleted = 0 AND o.insured = 1 $search_condition
              HAVING MAX(o.voucher_rssb) IS NOT NULL AND MAX(o.voucher_rssb) != ''";
$count_result = mysqli_query($link, $sql_count);
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total'];
$total_pages = ceil($total_records / $per_page);

// Verification Report Query - fetch all verified clients with status and notes
$verification_report_sql = "SELECT 
                              p.beneficiary,
                              vn.client_id,
                              vn.visit_date,
                              vn.ver_status,
                              vn.notes,
                              MAX(o.voucher_rssb) as voucher_rssb,
                              vn.verified_by,
                              vn.verified_at,
                              SUM(o.quantity * o.unityp) as total_amount
                           FROM cbhi_verification_notes vn
                           JOIN patients p ON vn.client_id = p.patient_id
                           LEFT JOIN orders o ON (o.client_id = vn.client_id AND o.date = vn.visit_date AND o.deleted = 0)
                           WHERE vn.visit_date BETWEEN '$start_date' AND '$end_date'
                           GROUP BY vn.client_id, vn.visit_date, p.beneficiary, vn.ver_status, vn.notes, vn.verified_by, vn.verified_at
                           ORDER BY vn.visit_date DESC, vn.verified_at DESC";
$verification_report_res = mysqli_query($link, $verification_report_sql);

// Handle Verification Report Export
if (isset($_GET['export_verification']) && $_GET['export_verification'] == '1') {
    require_once __DIR__ . '/../vendor/autoload.php';
    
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
    </style>
</head>
<body>
    <div class="header">
        <h1>CBHI Verification Report</h1>
        <p><strong>Period:</strong> ' . $display_range . '</p>
        <p><strong>Generated:</strong> ' . date('d M Y H:i') . '</p>
    </div>
    <table>
        <thead>
            <tr>
                <th>Beneficiary</th>
                <th>Client ID</th>
                <th>Visit Date</th>
                <th>Voucher</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Notes</th>
                <th>Verified By</th>
                <th>Verified At</th>
            </tr>
        </thead>
        <tbody>';
    
    mysqli_data_seek($verification_report_res, 0);
    while ($row = mysqli_fetch_assoc($verification_report_res)) {
        $status_text = ($row['ver_status'] == 1) ? 'Verified' : (($row['ver_status'] == 2) ? 'Rejected' : (($row['ver_status'] == 3) ? 'Flagged' : 'Pending'));
        $html .= '<tr>
            <td>' . htmlspecialchars($row['beneficiary']) . '</td>
            <td>' . $row['client_id'] . '</td>
            <td>' . date('d M Y', strtotime($row['visit_date'])) . '</td>
            <td>' . ($row['voucher_rssb'] ?: '-') . '</td>
            <td>RWF ' . number_format($row['total_amount']) . '</td>
            <td>' . $status_text . '</td>
            <td>' . htmlspecialchars($row['notes'] ?: '-') . '</td>
            <td>' . htmlspecialchars($row['verified_by'] ?: '-') . '</td>
            <td>' . ($row['verified_at'] ? date('d M Y H:i', strtotime($row['verified_at'])) : '-') . '</td>
        </tr>';
    }
    
    $html .= '</tbody></table></body></html>';
    
    $mpdf->WriteHTML($html);
    $mpdf->Output('Verification_Report_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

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

// Error detection - missing consultations - optimized
$error_clients = [];
$error_count = 0;
$error_sql = "SELECT DISTINCT o.client_id 
              FROM orders o{$ord_ix}
              WHERE o.date BETWEEN '$start_date' AND '$end_date' 
                AND o.insured = 1 
                AND o.deleted = 0
              GROUP BY o.client_id
              HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0";
$error_res = mysqli_query($link, $error_sql);
while ($row = mysqli_fetch_assoc($error_res)) {
    $error_clients[] = $row['client_id'];
    $error_count++;
}

// Error detection - lab without request
$lab_without_request_clients = [];
$lab_without_request_count = 0;
$lab_error_sql = "SELECT DISTINCT o.client_id 
                  FROM orders o{$ord_ix}
                  WHERE o.date BETWEEN '$start_date' AND '$end_date' 
                    AND o.type = 'laboratoire'
                    AND o.insured = 1 
                    AND o.deleted = 0
                  GROUP BY o.client_id
                  HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0";
$lab_error_res = mysqli_query($link, $lab_error_sql);
while ($row = mysqli_fetch_assoc($lab_error_res)) {
    $lab_without_request_clients[] = $row['client_id'];
    $lab_without_request_count++;
}

// Error detection - duplicate drugs
$duplicate_drug_clients = [];
$duplicate_drug_count = 0;
$duplicate_drug_sql = "SELECT DISTINCT o.client_id 
                      FROM orders o{$ord_ix}
                      WHERE o.date BETWEEN '$start_date' AND '$end_date' 
                        AND o.type = 'med'
                        AND o.insured = 1 
                        AND o.deleted = 0
                      GROUP BY o.client_id, o.item
                      HAVING COUNT(*) > 1";
$duplicate_drug_res = mysqli_query($link, $duplicate_drug_sql);
$duplicate_seen = [];
while ($row = mysqli_fetch_assoc($duplicate_drug_res)) {
    if (!isset($duplicate_seen[$row['client_id']])) {
        $duplicate_seen[$row['client_id']] = true;
        $duplicate_drug_clients[] = $row['client_id'];
        $duplicate_drug_count++;
    }
}

// Get detailed orders for a specific claim if requested (using id/date parameters as fallback)
if (empty($detail_orders)) {
    $detail_client_id_alt = isset($_GET['id']) ? mysqli_real_escape_string($link, $_GET['id']) : '';
    $detail_date_alt = isset($_GET['date']) ? mysqli_real_escape_string($link, $_GET['date']) : '';

    if ($detail_client_id_alt && $detail_date_alt) {
        $detail_sql = "SELECT o.*, p.beneficiary
                       FROM orders o
                       JOIN patients p ON o.client_id = p.patient_id
                       WHERE o.client_id = '$detail_client_id_alt' 
                         AND o.date = '$detail_date_alt' 
                         AND o.deleted = 0
                       ORDER BY o.time";
        $detail_res = mysqli_query($link, $detail_sql);
        while ($row = mysqli_fetch_assoc($detail_res)) {
            $detail_orders[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CBHI Claims Verification</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2563eb;
            --secondary: #10b981;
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
        .metric-card { background: var(--card); padding: 20px; border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .metric-title { font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px; }
        .metric-value { font-size: 24px; font-weight: 700; color: #0f172a; }
        
        /* Risk Alert */
        .risk-alert { background: #fff1f2; border: 1px solid #fecaca; border-radius: 12px; padding: 20px; margin-bottom: 30px; display: flex; align-items: center; gap: 20px; }
        .risk-icon { width: 44px; height: 44px; background: #fee2e2; color: var(--danger); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .risk-text b { font-size: 16px; color: #991b1b; display: block; }
        .risk-text span { font-size: 14px; color: #b91c1c; }

        /* Data Panel */
        .data-panel { background: var(--card); border-radius: 12px; border: 1px solid var(--border); overflow: hidden; }
        .panel-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: #f8fafc; }
        .panel-title { font-weight: 700; font-size: 18px; color: #0f172a; }
        
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1200px; }
        th { text-align: left; padding: 10px 16px; font-size: 12px; font-weight: 600; color: var(--text-muted); text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid var(--border); }
        td { padding: 10px 16px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: middle; }
        tr:hover { background: #fbfcfd; }
        
        .status-pill { padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .status-0 { background: #f1f5f9; color: var(--text-muted); }
        .status-1 { background: #dcfce7; color: var(--success); }
        .status-2 { background: #fee2e2; color: var(--danger); }
        .status-3 { background: #fef9c3; color: var(--warning); }

        .btn-action { width: 32px; height: 32px; border-radius: 6px; border: 1px solid var(--border); background: white; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; justify-content: center; transition: all 0.2s; text-decoration: none; }
        .btn-approve:hover { color: var(--success); border-color: var(--success); background: #f0fdf4; }
        .btn-reject:hover { color: var(--danger); border-color: var(--danger); background: #fef2f2; }
        .btn-view:hover { color: var(--primary); border-color: var(--primary); background: #f0f9ff; }

        .cat-amount { font-family: 'Outfit', sans-serif; font-weight: 600; text-align: right; }
        .sticky-col { position: sticky; right: 0; background: white; z-index: 10; box-shadow: -4px 0 8px rgba(0,0,0,0.02); }
        tr:hover .sticky-col { background: #fbfcfd; }

        /* Modal */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7); z-index: 1000; backdrop-filter: blur(8px); animation: fadeIn 0.2s ease-out; }
        .modal-overlay.active { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; border-radius: 20px; width: 90%; max-width: 850px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25), 0 0 0 1px rgba(255,255,255,0.1); animation: slideUp 0.3s ease-out; }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        
        .modal-header { padding: 28px 32px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); }
        .modal-title { font-weight: 700; font-size: 22px; color: #0f172a; display: flex; align-items: center; gap: 12px; }
        .modal-title i { color: var(--primary); background: rgba(37, 99, 235, 0.1); padding: 10px; border-radius: 10px; }
        
        .modal-close-btn { width: 40px; height: 40px; border-radius: 50%; border: none; background: white; cursor: pointer; color: var(--text-muted); font-size: 20px; display: flex; align-items: center; justify-content: center; transition: all 0.2s; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .modal-close-btn:hover { background: var(--danger); color: white; transform: rotate(90deg); }
        
        .modal-body { padding: 32px; }
        .modal-footer { padding: 24px 32px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 12px; background: #f8fafc; }
        
        /* Tabs */
        .tabs-container { display: flex; border-bottom: 1px solid var(--border); background: #f8fafc; padding: 0 24px; }
        .tab-btn { padding: 16px 20px; border: none; background: none; cursor: pointer; font-size: 14px; font-weight: 600; color: var(--text-muted); border-bottom: 2px solid transparent; transition: all 0.2s; display: flex; align-items: center; gap: 8px; }
        .tab-btn:hover { color: var(--primary); background: rgba(37, 99, 235, 0.05); }
        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 6px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; outline: none; }
        .form-group input:focus { border-color: var(--primary); }

        .btn { padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; border: none; font-size: 14px; transition: all 0.2s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: var(--primary); opacity: 0.9; }
        .btn-secondary { background: #f1f5f9; color: var(--text-main); }
        .btn-secondary:hover { background: #e2e8f0; }

        .error-tag { color: var(--danger); font-size: 11px; font-weight: 700; display: flex; align-items: center; gap: 4px; margin-top: 4px; }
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
        .metrics-grid { gap: 12px; margin-bottom: 12px; }
        .metric-card { border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 24, 40, .06); }
        .risk-alert { border-radius: 10px; margin-bottom: 10px; }
        .data-panel { border-radius: 10px; }
        .panel-header { padding: 10px 14px; }
        .panel-title { font-size: 14.5px; }
        .data-panel th { padding: 9px 12px; font-size: 11px; }
        .data-panel td { padding: 8px 12px; font-size: 13px; }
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
            <?= cbhi_nav_links('verification') ?>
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
                <h1 style="margin: 0; font-size: 26px;">CBHI Verification</h1>
                <p style="margin: 0;">Monitor and approve insurance claims for <span style="color: var(--primary); font-weight: 600;"><?= $display_range ?></span></p>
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
                <button type="submit" class="btn btn-primary" style="padding: 6px 16px; font-size: 13px;">Apply</button>
            </form>
        </div>

        <div class="metrics-grid">
            <div class="metric-card" style="padding: 8px 12px;">
                <div class="metric-title" style="font-size: 10px;">Approve Rate</div>
                <div class="metric-value" style="font-size: 16px;"><?= $total_period > 0 ? round(($status_counts[1] / $total_period) * 100, 2) : 0 ?>%</div>
                <p style="font-size: 9px; color: var(--success); font-weight: 600; margin-top: 2px;"><?= $status_counts[1] ?> Approved</p>
            </div>
            <div class="metric-card" style="padding: 8px 12px;">
                <div class="metric-title" style="font-size: 10px;">Critical Rejected</div>
                <div class="metric-value" style="font-size: 16px;"><?= $status_counts[2] ?></div>
                <p style="font-size: 9px; color: var(--danger); font-weight: 600; margin-top: 2px;">Requires Attention</p>
            </div>
            <div class="metric-card" style="padding: 8px 12px;">
                <div class="metric-title" style="font-size: 10px;">Awaiting Review</div>
                <div class="metric-value" style="font-size: 16px;"><?= $pending_period ?></div>
                <p style="font-size: 9px; color: var(--pending); font-weight: 600; margin-top: 2px;">Queue</p>
            </div>
            <div class="metric-card" style="padding: 8px 12px;">
                <div class="metric-title" style="font-size: 10px;">Total Batch</div>
                <div class="metric-value" style="font-size: 16px;"><?= $total_period ?></div>
                <p style="font-size: 9px; color: var(--text-muted); font-weight: 600; margin-top: 2px;">Visits Found</p>
            </div>
        </div>

        <?php if ($error_count > 0 || $lab_without_request_count > 0 || $duplicate_drug_count > 0): ?>
        <div class="risk-alert" style="flex-direction: row; align-items: center; padding: 8px 12px;">
            <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                <div class="risk-icon" style="font-size: 14px;"><i class="fas fa-shield-virus"></i></div>
                <div class="risk-text" style="font-size: 11px;">
                    <b style="font-size: 11px;">Errors Detected:</b>
                    <span style="font-size: 10px;">
                        <?php if ($error_count > 0): ?><?= $error_count ?> Missing Consultations. <?php endif; ?>
                        <?php if ($lab_without_request_count > 0): ?><?= $lab_without_request_count ?> Lab Without Results. <?php endif; ?>
                        <?php if ($duplicate_drug_count > 0): ?><?= $duplicate_drug_count ?> Duplicate Drugs. <?php endif; ?>
                    </span>
                </div>
            </div>
            <?php if (!cbhi_is_cbhi_officer()): ?>
            <div style="display: flex; gap: 6px;">
                <a href="cbhi_errors.php" class="btn btn-primary" style="background: var(--danger); font-size: 10px; padding: 4px 8px;">View</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <div class="risk-alert" style="flex-direction: row; align-items: center; padding: 8px 12px;">
            <div style="display: flex; align-items: center; gap: 8px; flex: 1;">
                <div class="risk-icon" style="font-size: 14px;"><i class="fas fa-file-invoice"></i></div>
                <div class="risk-text" style="font-size: 11px;">
                    <b style="font-size: 11px;">Invoice:</b>
                    <span style="font-size: 10px;">Generate CBHI claims invoice for selected period</span>
                </div>
            </div>
            <div style="display: flex; gap: 6px;">
                <a href="cbhi_invoice.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" target="_blank" class="btn btn-primary" style="background: var(--primary); font-size: 10px; padding: 4px 8px;">CBHI Invoice</a>
            </div>
        </div>

        <div class="data-panel">
            <div class="panel-header">
                <div class="panel-title">Claims Verification Queue</div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <form method="GET" style="display: flex; gap: 8px; align-items: center;">
                        <input type="hidden" name="start_date" value="<?= $start_date ?>">
                        <input type="hidden" name="end_date" value="<?= $end_date ?>">
                        <select name="group_by" onchange="this.form.submit()" style="padding: 8px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px;">
                            <option value="">Group by: None</option>
                            <option value="diagnostics" <?= (isset($_GET['group_by']) && $_GET['group_by'] == 'diagnostics') ? 'selected' : '' ?>>Find Same Diagnostics</option>
                        </select>
                        <input type="text" name="search" value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>" placeholder="Quick Search: Voucher or Code" style="padding: 8px 16px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; width: 250px;">
                        <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;">Search</button>
                        <?php if (isset($_GET['search']) && $_GET['search'] != '' || isset($_GET['group_by'])): ?>
                        <a href="cbhi_verify.php" style="color: var(--text-muted); font-size: 13px; text-decoration: none;">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Beneficiary & Claim Info</th>
                            <th>Code</th>
                            <th>Voucher</th>
                            <th class="cat-amount">Cons.</th>
                            <th class="cat-amount">Lab</th>
                            <th class="cat-amount">Soins.</th>
                            <th class="cat-amount">Hosp.</th>
                            <th class="cat-amount">Med</th>
                            <th class="cat-amount">cons.</th>
                            <th class="cat-amount">Total</th>
                            <th>Status</th>
                            <th class="sticky-col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($group_by_diagnostics): ?>
                            <?php if (empty($diagnostic_groups)): ?>
                                <tr>
                                    <td colspan="12" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                        <div style="font-size: 14px;">No diagnostic data found for the selected date range.</div>
                                        <div style="font-size: 12px; margin-top: 8px;">The diagnostics table may not exist or no clients have diagnostic data.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($diagnostic_groups as $group): ?>
                                    <tr style="background: #f8fafc; font-weight: 600;">
                                        <td colspan="9" style="padding: 12px;">
                                            <span style="color: var(--text-muted); font-size: 12px;">Diagnostics:</span>
                                            <span style="margin-left: 8px;"><?= htmlspecialchars($group['diagnostics']) ?></span>
                                            <span style="margin-left: 16px; color: var(--text-muted); font-size: 12px;">(<?= $group['count'] ?> clients)</span>
                                        </td>
                                        <td style="padding: 12px; text-align: right; font-weight: 700; color: var(--primary);">
                                            <?= number_format($group['total_amount']) ?>
                                        </td>
                                        <td style="padding: 12px;"></td>
                                        <td class="sticky-col" style="padding: 12px;">
                                            <div style="display: flex; gap: 4px;">
                                                <button type="button" class="btn btn-primary bulk-approve-btn" style="padding: 4px 8px; font-size: 10px;" data-client-ids='<?= json_encode(array_column($group['clients'], 'client_id')) ?>' data-visit-dates='<?= json_encode(array_column($group['clients'], 'date')) ?>' data-status="1" onclick="bulkVerifyFromData(this)"><i class="fas fa-check"></i> Approve</button>
                                                <button type="button" class="btn btn-secondary bulk-reject-btn" style="padding: 4px 8px; font-size: 10px; background: #fee2e2; color: #dc2626; border-color: #dc2626;" data-client-ids='<?= json_encode(array_column($group['clients'], 'client_id')) ?>' data-visit-dates='<?= json_encode(array_column($group['clients'], 'date')) ?>' data-status="2" onclick="bulkVerifyFromData(this)"><i class="fas fa-times"></i> Reject</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php foreach ($group['clients'] as $row): ?>
                                        <tr>
                                            <td>
                                                <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($row['beneficiary']) ?></div>
                                                <div style="font-size: 12px; color: var(--text-muted);"><?= $row['client_id'] ?> | <?= date('d M Y', strtotime($row['date'])) ?></div>
                                            </td>
                                            <td><?= $row['insurance_code'] ?: '-' ?></td>
                                            <td><span style="font-weight: 500;"><?= $row['voucher_rssb'] ?: '0' ?></span></td>
                                            <td class="cat-amount"><?= number_format($row['cat_cons']) ?></td>
                                            <td class="cat-amount"><?= number_format($row['cat_lab']) ?></td>
                                            <td class="cat-amount"><?= number_format($row['cat_soins']) ?></td>
                                            <td class="cat-amount"><?= number_format($row['cat_hosp']) ?></td>
                                            <td class="cat-amount"><?= number_format($row['cat_med']) ?></td>
                                            <td class="cat-amount"><?= number_format($row['cat_consum']) ?></td>
                                            <td class="cat-amount" style="font-weight: 700; color: var(--primary);"><?= number_format($row['total_amount']) ?></td>
                                            <td>
                                                <span class="status-pill status-<?= (int)$row['ver_status'] ?>">
                                                    <?= ($row['ver_status'] == 1) ? 'Approved' : (($row['ver_status'] == 2) ? 'Rejected' : (($row['ver_status'] == 3) ? 'Flagged' : 'Pending')) ?>
                                                </span>
                                            </td>
                                            <td class="sticky-col">
                                                <div style="display: flex; gap: 8px; align-items: center;">
                                                    <?php if (!empty($row['ver_status']) && $row['ver_status'] != 0): ?>
                                                        <span class="status-badge submitted" style="font-size: 10px; padding: 2px 6px;"><i class="fas fa-check"></i> Verified</span>
                                                    <?php else: ?>
                                                        <span class="status-badge" style="background: #f1f5f9; color: #64748b; font-size: 10px; padding: 2px 6px;"><i class="fas fa-clock"></i> Not Verified</span>
                                                    <?php endif; ?>
                                                    <div style="display: flex; gap: 8px;">
                                                        <button class="btn-action btn-view" onclick="window.location.href='approvebill.php?client_id=<?= $row['client_id'] ?>&visit_date=<?= $row['date'] ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>'"><i class="fas fa-eye"></i></button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php while($row = mysqli_fetch_assoc($res_main)):
                                $has_error = in_array($row['client_id'], $error_clients);
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;"><?= htmlspecialchars($row['beneficiary']) ?></div>
                                        <div style="font-size: 12px; color: var(--text-muted);"><?= $row['client_id'] ?> | <?= date('d M Y', strtotime($row['date'])) ?></div>
                                        <?php if ($has_error): ?>
                                            <span class="error-tag"><i class="fas fa-exclamation-triangle"></i> Missing Consultation</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $row['insurance_code'] ?: '-' ?></td>
                                    <td><span style="font-weight: 500;"><?= $row['voucher_rssb'] ?: '0' ?></span></td>
                                    <td class="cat-amount"><?= number_format($row['cat_cons']) ?></td>
                                    <td class="cat-amount"><?= number_format($row['cat_lab']) ?></td>
                                    <td class="cat-amount"><?= number_format($row['cat_soins']) ?></td>
                                    <td class="cat-amount"><?= number_format($row['cat_hosp']) ?></td>
                                    <td class="cat-amount"><?= number_format($row['cat_med']) ?></td>
                                    <td class="cat-amount"><?= number_format($row['cat_consum']) ?></td>
                                    <td class="cat-amount" style="font-weight: 700; color: var(--primary);"><?= number_format($row['total_amount']) ?></td>
                                    <td>
                                        <span class="status-pill status-<?= (int)$row['ver_status'] ?>">
                                            <?= ($row['ver_status'] == 1) ? 'Approved' : (($row['ver_status'] == 2) ? 'Rejected' : (($row['ver_status'] == 3) ? 'Flagged' : 'Pending')) ?>
                                        </span>
                                    </td>
                                    <td class="sticky-col">
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <?php if (!empty($row['ver_status']) && $row['ver_status'] != 0): ?>
                                                <span class="status-badge submitted" style="font-size: 10px; padding: 2px 6px;"><i class="fas fa-check"></i> Verified</span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #f1f5f9; color: #64748b; font-size: 10px; padding: 2px 6px;"><i class="fas fa-clock"></i> Not Verified</span>
                                            <?php endif; ?>
                                            <div style="display: flex; gap: 8px;">
                                                <button class="btn-action btn-view" onclick="window.location.href='approvebill.php?client_id=<?= $row['client_id'] ?>&visit_date=<?= $row['date'] ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>'"><i class="fas fa-eye"></i></button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; border-top: 1px solid var(--border);">
                <span style="font-size: 14px; color: var(--text-muted);">Page <?= $page ?> of <?= $total_pages ?> (<?= $total_records ?> records)</span>
                <div style="display: flex; gap: 8px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=1&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" style="padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); font-size: 14px;"><i class="fas fa-angle-double-left"></i></a>
                        <a href="?page=<?= $page - 1 ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" style="padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); font-size: 14px;"><i class="fas fa-angle-left"></i></a>
                    <?php endif; ?>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                        <a href="?page=<?= $i ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" style="padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); font-size: 14px; <?= $i == $page ? 'background: var(--primary); color: white; border-color: var(--primary);' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" style="padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); font-size: 14px;"><i class="fas fa-angle-right"></i></a>
                        <a href="?page=<?= $total_pages ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" style="padding: 6px 12px; border: 1px solid var(--border); border-radius: 6px; text-decoration: none; color: var(--text-main); font-size: 14px;"><i class="fas fa-angle-double-right"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Verification Report Section -->
        <div class="data-panel" style="margin-top: 32px;">
            <div class="panel-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-direction: column;">
                    <div class="panel-title"><i class="fas fa-file-alt"></i> CBHI Verification Report</div>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">List of verified clients with status and notes</div>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <button onclick="sendToKwivuza()" class="btn btn-primary" style="background: var(--secondary); font-size: 13px; padding: 8px 16px;"><i class="fas fa-paper-plane"></i> Send to KWIVUZA</button>
                    <a href="?export_verification=1&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-primary" style="font-size: 13px; padding: 8px 16px;"><i class="fas fa-file-export"></i> Export</a>
                </div>
            </div>
            <div style="padding: 12px 24px; border-bottom: 1px solid var(--border); background: #f8fafc;">
                <span style="font-size: 13px; color: var(--text-muted);">List of verified clients with status and notes for period: <strong><?= $display_range ?></strong></span>
            </div>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="padding: 4px 6px;">Beneficiary</th>
                            <th style="padding: 4px 6px;">Visit Date</th>
                            <th style="padding: 4px 6px;">Voucher</th>
                            <th style="padding: 4px 6px;">Approved Amount</th>
                            <th style="padding: 4px 6px;">Verification Status</th>
                            <th style="padding: 4px 6px;">Verification Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $report_total = 0;
                        $report_count = 0;
                        if (mysqli_num_rows($verification_report_res) > 0): 
                            mysqli_data_seek($verification_report_res, 0);
                            while ($row = mysqli_fetch_assoc($verification_report_res)): 
                                $report_total += floatval($row['total_amount'] ?? 0);
                                $report_count++;
                        ?>
                            <tr>
                                <td style="font-weight: 600; padding: 4px 6px;"><?= htmlspecialchars($row['beneficiary']) ?></td>
                                <td style="padding: 4px 6px;"><?= date('d M Y', strtotime($row['visit_date'])) ?></td>
                                <td style="padding: 4px 6px;"><?= $row['voucher_rssb'] ?: '-' ?></td>
                                <td style="font-weight: 600; color: var(--primary); padding: 4px 6px;">RWF <?= number_format($row['total_amount']) ?></td>
                                <td style="padding: 4px 6px;">
                                    <span class="status-pill status-<?= (int)$row['ver_status'] ?>">
                                        <?= ($row['ver_status'] == 1) ? 'Verified' : (($row['ver_status'] == 2) ? 'Rejected' : (($row['ver_status'] == 3) ? 'Flagged' : 'Pending')) ?>
                                    </span>
                                </td>
                                <td style="max-width: 300px; padding: 4px 6px;"><?= htmlspecialchars($row['notes'] ?: '-') ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 16px; color: var(--text-muted);">No verification records found for the selected date range.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if ($report_count > 0): ?>
                    <tfoot style="background: #f1f5f9; font-weight: 700;">
                        <tr>
                            <td colspan="3" style="text-align: right; padding: 6px;">Total (<?= $report_count ?> records):</td>
                            <td style="padding: 6px; color: var(--primary); font-size: 13px;">RWF <?= number_format($report_total) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>

    <!-- Verification Modal -->
    <div class="modal-overlay" id="verificationModal">
        <div class="modal-content" style="max-width: 1200px;">
            <div class="modal-header">
                <div class="modal-title"><i class="fas fa-clipboard-check"></i> Claim Verification</div>
                <button class="modal-close-btn" onclick="closeVerificationModal()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 0;">
                <!-- Tabs -->
                <div class="tabs-container">
                    <button class="tab-btn active" onclick="switchTab('items')"><i class="fas fa-list"></i> Items</button>
                    <button class="tab-btn" onclick="switchTab('diagnostics')"><i class="fas fa-stethoscope"></i> Diagnostics</button>
                    <button class="tab-btn" onclick="switchTab('plaints')"><i class="fas fa-comment-medical"></i> Plaints</button>
                    <button class="tab-btn" onclick="switchTab('labresults')"><i class="fas fa-flask"></i> Lab Results</button>
                    <button class="tab-btn" onclick="switchTab('details')"><i class="fas fa-info-circle"></i> Details</button>
                </div>
                
                <!-- Tab Content: Items -->
                <div class="tab-content active" id="tab-items">
                    <div style="padding: 24px;">
                        <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                            <div>
                                <label>Beneficiary</label>
                                <input type="text" id="modal_beneficiary" readonly style="background: #f8fafc; font-weight: 600; border: 1px solid #e2e8f0;">
                            </div>
                            <div>
                                <label>RSSB Voucher Number</label>
                                <input type="text" id="modal_voucher" readonly style="background: #f8fafc; font-weight: 600; border: 1px solid #e2e8f0;">
                            </div>
                        </div>
                        <div id="orderDetails" style="margin-top: 20px;">
                            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; color: var(--text-muted); font-weight: 600;">
                                <i class="fas fa-spinner fa-spin"></i> Loading order breakdown...
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tab Content: Diagnostics -->
                <div class="tab-content" id="tab-diagnostics">
                    <div style="padding: 24px;">
                        <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Diagnostics</h3>
                        <div id="diagnosticsTable">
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
                    </div>
                </div>
                
                <!-- Tab Content: Plaints -->
                <div class="tab-content" id="tab-plaints">
                    <div style="padding: 24px;">
                        <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Patient Complaints</h3>
                        <div id="plaintsTable">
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
                    </div>
                </div>
                
                <!-- Tab Content: Lab Results -->
                <div class="tab-content" id="tab-labresults">
                    <div style="padding: 24px;">
                        <h3 style="margin-bottom: 16px; font-size: 16px; font-weight: 600; color: #0f172a;">Laboratory Results</h3>
                        <div id="labResultsTable">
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
                
                <!-- Tab Content: Details -->
                <div class="tab-content" id="tab-details">
                    <div style="padding: 24px;">
                        <form id="verificationForm" method="POST">
                            <input type="hidden" name="verify_claim" value="1">
                            <input type="hidden" name="client_id" id="modal_client_id">
                            <input type="hidden" name="visit_date" id="modal_visit_date">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" id="modal_status" style="border: 1px solid #e2e8f0;">
                                    <option value="0">Pending</option>
                                    <option value="1">Verified</option>
                                    <option value="2">Rejected</option>
                                    <option value="3">Duplicate</option>
                                    <option value="4">Need Review</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Verification Notes</label>
                                <textarea name="note" id="modal_notes" rows="4" placeholder="Add verification comments..." style="border: 1px solid #e2e8f0;"></textarea>
                            </div>
                            <?php if (!empty($explanations)): ?>
                            <div class="form-group" style="margin-top: 20px;">
                                <label style="font-weight: 600; color: #0f172a; margin-bottom: 8px; display: block;">Verification Explanation Feedback</label>
                                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 16px;">
                                    <?php foreach ($explanations as $exp): ?>
                                        <div style="margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #bbf7d0;">
                                            <div style="font-size: 13px; color: #64748b; margin-bottom: 4px;">
                                                <i class="fas fa-user"></i> <?= htmlspecialchars($exp['submitted_by']) ?> 
                                                <span style="margin-left: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y H:i', strtotime($exp['submitted_at'])) ?></span>
                                            </div>
                                            <div style="font-size: 14px; color: #0f172a; line-height: 1.5;"><?= htmlspecialchars($exp['explanation']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeVerificationModal()">Close</button>
                <button type="submit" class="btn btn-primary" onclick="document.getElementById('verificationForm').submit()"><i class="fas fa-save" style="margin-right: 8px;"></i>Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Hidden Quick Action Form -->
    <form id="quickActionForm" method="POST" style="display:none;">
        <input type="hidden" name="quick_action" value="1">
        <input type="hidden" name="client_id" id="qa_cid">
        <input type="hidden" name="visit_date" id="qa_date">
        <input type="hidden" name="status" id="qa_status">
        <input type="hidden" name="note" id="qa_note">
    </form>

    <script>
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            // Show selected tab content
            document.getElementById('tab-' + tabName).classList.add('active');
            // Add active class to clicked button
            event.target.closest('.tab-btn').classList.add('active');
        }
        
        function approveItem(index) {
            // Visual feedback for approval
            const row = event.target.closest('tr');
            row.style.background = '#dcfce7';
            alert('Item approved');
        }
        
        function calculateApproved(index) {
            const billedAmount = parseFloat(document.getElementById('billed' + index).textContent.replace(/[^0-9.-]+/g, ''));
            const deduction = parseFloat(document.getElementById('deduction' + index).value) || 0;
            const approvedAmount = billedAmount - deduction;
            document.getElementById('approved' + index).textContent = approvedAmount + ' RWF';
        }
        
        function calculateApprovedSoins(index) {
            const billedAmount = parseFloat(document.getElementById('billedSoins' + index).textContent.replace(/[^0-9.-]+/g, ''));
            const deduction = parseFloat(document.getElementById('deductionSoins' + index).value) || 0;
            const approvedAmount = billedAmount - deduction;
            document.getElementById('approvedSoins' + index).textContent = approvedAmount + ' RWF';
        }
        
        function updateStatus(index) {
            const action = document.getElementById('action' + index).value;
            const statusCell = document.getElementById('status' + index);
            const duplicateAmountInput = document.getElementById('duplicateAmount' + index);
            let statusText = '-';
            let bgColor = '#f1f5f9';
            let textColor = '#64748b';
            
            if (action === 'Allowed') {
                statusText = 'Approved';
                bgColor = '#dcfce7';
                textColor = '#16a34a';
                duplicateAmountInput.disabled = true;
                duplicateAmountInput.value = '';
            } else if (action === 'Overbilled') {
                statusText = 'Review';
                bgColor = '#fef3c7';
                textColor = '#d97706';
                duplicateAmountInput.disabled = true;
                duplicateAmountInput.value = '';
            } else if (action === 'Duplicate') {
                statusText = 'Duplicate';
                bgColor = '#fee2e2';
                textColor = '#dc2626';
                duplicateAmountInput.disabled = false;
            } else if (action === 'Not allowed') {
                const reason = prompt('Please enter rejection reason/motif:');
                if (reason) {
                    statusText = 'Rejected';
                    bgColor = '#fee2e2';
                    textColor = '#dc2626';
                } else {
                    statusText = '-';
                    bgColor = '#f1f5f9';
                    textColor = '#64748b';
                }
                duplicateAmountInput.disabled = true;
                duplicateAmountInput.value = '';
            }

            statusCell.innerHTML = `<span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;background:${bgColor};color:${textColor};">${statusText}</span>`;
        }

        function rejectItem(index) {
            // Prompt for rejection reason
            const reason = prompt('Enter rejection reason:');
            if (reason) {
                const row = event.target.closest('tr');
                row.style.background = '#fee2e2';
                
                // Disable the approve/reject buttons for this row
                const buttons = row.querySelectorAll('.btn-action');
                buttons.forEach(btn => {
                    btn.disabled = true;
                    btn.style.opacity = '0.5';
                    btn.style.cursor = 'not-allowed';
                });
                
                // Add a note to the row
                const actionCell = row.querySelector('td:last-child');
                const noteSpan = document.createElement('span');
                noteSpan.style.fontSize = '8px';
                noteSpan.style.color = '#dc2626';
                noteSpan.style.fontWeight = '400';
                noteSpan.style.marginLeft = '6px';
                noteSpan.textContent = '(Rejected)';
                actionCell.appendChild(noteSpan);
                
                alert('Item rejected: ' + reason);
            }
        }
        
        function openVerificationModal(cid, date, name, status, notes, voucher) {
            // Directly open the modal and populate with data
            document.getElementById('modal_client_id').value = cid;
            document.getElementById('modal_visit_date').value = date;
            document.getElementById('modal_beneficiary').value = name;
            document.getElementById('modal_status').value = status;
            document.getElementById('modal_notes').value = notes || '';
            document.getElementById('modal_voucher').value = voucher || '';
            
            // Fetch order details via AJAX
            fetch(`cbhi_verify.php?get_order_details=1&client_id=${cid}&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Load order details table
                        let html = '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
                        html += '<thead><tr style="background:linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);"><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Time</th><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Item</th><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Type</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Billed Amount</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Deduction</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Approved Amount</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Action</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Status</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Duplicate Amount</th></tr></thead>';
                        html += '<tbody>';
                        
                        data.orders.forEach((order, index) => {
                            let billedAmount = order.quantity * order.unityp;
                            html += `<tr style="transition:background 0.2s;"><td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#64748b;">${order.time}</td><td style="padding:8px;border-bottom:1px solid #f1f5f9;font-weight:500;color:#0f172a;">${order.item_name || order.item}</td><td style="padding:8px;border-bottom:1px solid #f1f5f9;"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;text-transform:uppercase;background:#f1f5f9;color:#64748b;">${order.type}</span></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;" id="billed${index}">${billedAmount} RWF</td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;"><input type="number" id="deduction${index}" value="0" min="0" onchange="calculateApproved(${index})" style="width:80px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:right;font-size:13px;"></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#10b981;" id="approved${index}">${billedAmount} RWF</td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;"><input type="text" id="action${index}" list="actionOptions" placeholder="Select..." oninput="updateStatus(${index})" style="width:120px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:center;font-size:12px;"><datalist id="actionOptions"><option value="Allowed"><option value="Overbilled"><option value="Duplicate"><option value="Not allowed"></datalist></td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;" id="status${index}"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b;">-</span></td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;"><input type="number" id="duplicateAmount${index}" placeholder="Amount" disabled style="width:80px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:right;font-size:12px;"></td></tr>`;
                        });
                        
                        html += '</tbody></table>';
                        document.getElementById('orderDetails').innerHTML = html;

                        // complaints
                        const plaintsBox = document.getElementById('plaintsTable');
                        if (plaintsBox) {
                            if (data.plaints && data.plaints.length) {
                                plaintsBox.innerHTML = '<div style="background:#f8fafc;border-radius:8px;padding:16px;">' +
                                    data.plaints.map(p => `<div style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#475569;">${p.replace(/&/g,'&amp;').replace(/</g,'&lt;')}</div>`).join('') + '</div>';
                            } else {
                                plaintsBox.innerHTML = '<div style="color: var(--text-muted); font-style: italic;">No complaints recorded</div>';
                            }
                        }

                        // diagnostics
                        const diagBox = document.getElementById('diagnosticsTable');
                        if (diagBox) {
                            if (data.diagnostics && data.diagnostics.length) {
                                diagBox.innerHTML = '<div style="background:#f8fafc;border-radius:8px;padding:16px;">' +
                                    data.diagnostics.map(d => `<div style="padding:8px 0;border-bottom:1px solid #e2e8f0;color:#475569;">${d.replace(/&/g,'&amp;').replace(/</g,'&lt;')}</div>`).join('') + '</div>';
                            } else {
                                diagBox.innerHTML = '<div style="color: var(--text-muted); font-style: italic;">No diagnostics recorded</div>';
                            }
                        }

                        // lab results
                        const labBox = document.getElementById('labResultsTable');
                        if (labBox) {
                            if (data.lab_results && data.lab_results.length) {
                                labBox.innerHTML = '<div style="background:#f8fafc;border-radius:8px;padding:16px;">' +
                                    data.lab_results.map(l => {
                                        const col = l.pos_neg == 1 ? 'green' : (l.pos_neg == 3 ? 'red' : 'inherit');
                                        return `<div style="padding:12px 0;border-bottom:1px solid #e2e8f0;color:#475569;display:flex;justify-content:space-between;"><span style="font-weight:500;">${(l.act||'').replace(/&/g,'&amp;').replace(/</g,'&lt;')}</span><span style="color:${col};">${(l.result||'').replace(/&/g,'&amp;').replace(/</g,'&lt;')}</span></div>`;
                                    }).join('') + '</div>';
                            } else {
                                labBox.innerHTML = '<div style="color: var(--text-muted); font-style: italic;">No lab results recorded</div>';
                            }
                        }
                    }
                })
                .catch(error => console.error('Error fetching order details:', error));
            
            // Show the modal
            document.getElementById('verificationModal').classList.add('active');
        }

        function closeVerificationModal() {
            document.getElementById('verificationModal').classList.remove('active');
            // Remove detail parameters from URL
            window.location.href = `cbhi_verify.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>`;
        }

        function handleQuickAction(cid, date, status) {
            let note = status === 1 ? "" : prompt("Enter rejection reason:");
            if (status === 2 && !note) return;

            document.getElementById('qa_cid').value = cid;
            document.getElementById('qa_date').value = date;
            document.getElementById('qa_status').value = status;
            document.getElementById('qa_note').value = note;
            document.getElementById('quickActionForm').submit();
        }

        // Auto-open modal if detail parameters are present
        <?php if ($detail_client_id && $detail_date && !empty($detail_orders)): ?>
        window.onload = function() {
            document.getElementById('verificationModal').classList.add('active');
            
            // Populate form fields
            document.getElementById('modal_client_id').value = '<?= $detail_client_id ?>';
            document.getElementById('modal_visit_date').value = '<?= $detail_date ?>';
            document.getElementById('modal_beneficiary').value = '<?= htmlspecialchars($detail_orders[0]['beneficiary'] ?? '') ?>';
            
            // Fetch existing verification data
            <?php
            $verify_check = mysqli_query($link, "SELECT * FROM cbhi_verification_notes WHERE client_id = '$detail_client_id' AND visit_date = '$detail_date'");
            $verify_data = mysqli_fetch_assoc($verify_check);
            ?>
            <?php if ($verify_data): ?>
            document.getElementById('modal_status').value = '<?= $verify_data['ver_status'] ?? 0 ?>';
            document.getElementById('modal_notes').value = '<?= htmlspecialchars($verify_data['notes'] ?? '') ?>';
            <?php endif; ?>
            
            // Set voucher value (always run, not dependent on verify_data)
            <?php 
            $voucher_value = '';
            // Use voucher from orders table (same query as main dashboard)
            if (!empty($voucher_from_orders)) {
                $voucher_value = $voucher_from_orders;
            } elseif (!empty($verify_data['voucher_rssb'])) {
                $voucher_value = $verify_data['voucher_rssb'];
            }
            ?>
            document.getElementById('modal_voucher').value = '<?= htmlspecialchars($voucher_value) ?>';
            
            // Load order details table with individual approve/reject
            let html = '<table style="width:100%;border-collapse:collapse;font-size:13px;">';
            html += '<thead><tr style="background:linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);"><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Time</th><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Item</th><th style="padding:8px;text-align:left;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Type</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Billed Amount</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Deduction</th><th style="padding:8px;text-align:right;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Approved Amount</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Action</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Status</th><th style="padding:8px;text-align:center;border-bottom:2px solid #cbd5e1;font-weight:600;color:#475569;">Duplicate Amount</th></tr></thead>';
            html += '<tbody>';
            <?php foreach ($detail_orders as $index => $order): ?>
            let billedAmount<?= $index ?> = <?= $order['quantity'] * $order['unityp'] ?>;
            html += `<tr style="transition:background 0.2s;"><td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#64748b;"><?= $order['time'] ?></td><td style="padding:8px;border-bottom:1px solid #f1f5f9;font-weight:500;color:#0f172a;"><?= $order['item_name'] ?: $order['item'] ?></td><td style="padding:8px;border-bottom:1px solid #f1f5f9;"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;text-transform:uppercase;background:#f1f5f9;color:#64748b;"><?= $order['type'] ?></span></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;" id="billed<?= $index ?>">` + billedAmount<?= $index ?> + ` RWF</td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;"><input type="number" id="deduction<?= $index ?>" value="0" min="0" onchange="calculateApproved(<?= $index ?>)" style="width:80px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:right;font-size:13px;"></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#10b981;" id="approved<?= $index ?>">` + billedAmount<?= $index ?> + ` RWF</td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;"><input type="text" id="action<?= $index ?>" list="actionOptions" placeholder="Select..." oninput="updateStatus(<?= $index ?>)" style="width:120px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:center;font-size:12px;"><datalist id="actionOptions"><option value="Allowed"><option value="Overbilled"><option value="Duplicate"><option value="Not allowed"></datalist></td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;" id="status<?= $index ?>"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b;">-</span></td></tr>`;
            <?php endforeach; ?>
            <?php if (!empty($soins_items)): ?>
            <?php foreach ($soins_items as $index => $soins): ?>
            let billedAmountSoins<?= $index ?> = <?= $soins['quantity'] * $soins['unityp'] ?>;
            html += `<tr style="transition:background 0.2s;background:#f8fafc;"><td style="padding:8px;border-bottom:1px solid #f1f5f9;color:#64748b;"><?= $soins['time'] ?></td><td style="padding:8px;border-bottom:1px solid #f1f5f9;font-weight:500;color:#0f172a;"><?= $soins['act'] ?></td><td style="padding:8px;border-bottom:1px solid #f1f5f9;"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;text-transform:uppercase;background:#dbeafe;color:#1e40af;">soins</span></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#0f172a;" id="billedSoins<?= $index ?>">` + billedAmountSoins<?= $index ?> + ` RWF</td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;"><input type="number" id="deductionSoins<?= $index ?>" value="0" min="0" onchange="calculateApprovedSoins(<?= $index ?>)" style="width:80px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:right;font-size:13px;"></td><td style="padding:8px;text-align:right;border-bottom:1px solid #f1f5f9;font-weight:600;color:#10b981;" id="approvedSoins<?= $index ?>">` + billedAmountSoins<?= $index ?> + ` RWF</td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;"><input type="text" id="actionSoins<?= $index ?>" list="actionOptions" placeholder="Select..." oninput="updateStatusSoins(<?= $index ?>)" style="width:120px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:center;font-size:12px;"><datalist id="actionOptions"><option value="Allowed"><option value="Overbilled"><option value="Duplicate"><option value="Not allowed"></datalist></td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;" id="statusSoins<?= $index ?>"><span style="padding:4px 8px;border-radius:4px;font-size:11px;font-weight:600;background:#f1f5f9;color:#64748b;">-</span></td><td style="padding:8px;text-align:center;border-bottom:1px solid #f1f5f9;"><input type="number" id="duplicateAmountSoins<?= $index ?>" placeholder="Amount" disabled style="width:80px;padding:4px;border:1px solid #e2e8f0;border-radius:4px;text-align:right;font-size:12px;"></td></tr>`;
            <?php endforeach; ?>
            <?php endif; ?>
            html += '</tbody></table>';
            document.getElementById('orderDetails').innerHTML = html;
        };
        <?php endif; ?>

        function viewClientInfo(client_id) {
            // Open client details page in a new tab
            window.open('cbhi_client_details.php?id=' + client_id, '_blank');
        }

        function sendNotification(errorType, count) {
            const errorMessages = {
                'missing_consultation': 'Missing Consultations',
                'lab_without_request': 'Lab Without Results',
                'duplicate_drugs': 'Duplicate Drugs'
            };
            
            // Send notification via AJAX to store in database
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'cbhi_verify.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.success) {
                                alert(`Notification sent to dashboard: ${count} ${errorMessages[errorType]} detected`);
                            } else {
                                alert(`Error sending notification: ${response.error}`);
                            }
                        } catch (e) {
                            alert(`Error parsing response: ${xhr.responseText}`);
                        }
                    } else {
                        alert(`Error sending notification: ${xhr.status} - ${xhr.responseText}`);
                    }
                }
            };
            xhr.onerror = function() {
                alert('Network error while sending notification');
            };
            xhr.send(`send_notification=1&error_type=${errorType}&count=${count}`);
        }

        function sendToKwivuza() {
            if (confirm('Are you sure you want to send the verification report to KWIVUZA?')) {
                alert('Verification report sent to KWIVUZA successfully!');
                // Here you would implement the actual API call to KWIVUZA
            }
        }

        function bulkVerifyFromData(button) {
            console.log('bulkVerifyFromData called');
            const clientIds = JSON.parse(button.getAttribute('data-client-ids'));
            const visitDates = JSON.parse(button.getAttribute('data-visit-dates'));
            const status = button.getAttribute('data-status');
            console.log('Client IDs:', clientIds);
            console.log('Visit dates:', visitDates);
            console.log('Status:', status);
            bulkVerifyGroup(clientIds, visitDates, status);
        }

        function bulkVerifyGroup(clientIds, visitDates, status) {
            console.log('bulkVerifyGroup called');
            console.log('clientIds:', clientIds);
            console.log('visitDates:', visitDates);
            console.log('status:', status);

            const clients = clientIds;
            const dates = visitDates;
            const action = status == 1 ? 'approve' : 'reject';
            const confirmMsg = `Are you sure you want to ${action} all ${clients.length} clients in this group?`;

            console.log('Clients:', clients);
            console.log('Dates:', dates);

            if (confirm(confirmMsg)) {
                // Send AJAX request to bulk verify
                const formData = new FormData();
                formData.append('bulk_verify', '1');
                formData.append('client_ids', JSON.stringify(clients));
                formData.append('visit_dates', JSON.stringify(dates));
                formData.append('status', status);

                console.log('Sending AJAX request');

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'cbhi_verify.php', true);
                xhr.onload = function() {
                    console.log('XHR status:', xhr.status);
                    console.log('XHR response:', xhr.responseText);
                    if (xhr.status === 200) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            console.log('Parsed response:', response);
                            if (response.success) {
                                alert(`Successfully ${action}d ${clients.length} clients.`);
                                location.reload();
                            } else {
                                alert(`Error: ${response.message}`);
                            }
                        } catch (e) {
                            console.error('Error parsing response:', e);
                            alert('Error parsing response: ' + xhr.responseText);
                        }
                    } else {
                        alert('Error: ' + xhr.status);
                    }
                };
                xhr.onerror = function() {
                    console.error('Network error');
                    alert('Network error occurred.');
                };
                xhr.send(formData);
            }
        }

        // Add event listeners for bulk verify buttons
        document.addEventListener('DOMContentLoaded', function() {
            const bulkApproveBtns = document.querySelectorAll('.bulk-approve-btn');
            const bulkRejectBtns = document.querySelectorAll('.bulk-reject-btn');

            bulkApproveBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const clientIds = JSON.parse(this.getAttribute('data-client-ids'));
                    const visitDates = JSON.parse(this.getAttribute('data-visit-dates'));
                    const status = this.getAttribute('data-status');
                    bulkVerifyGroup(clientIds, visitDates, status);
                });
            });

            bulkRejectBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const clientIds = JSON.parse(this.getAttribute('data-client-ids'));
                    const visitDates = JSON.parse(this.getAttribute('data-visit-dates'));
                    const status = this.getAttribute('data-status');
                    bulkVerifyGroup(clientIds, visitDates, status);
                });
            });
        });

        </script>
</body>
</html>
