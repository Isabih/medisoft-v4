<?php
require_once __DIR__ . '/../config/app_paths.php';
session_start();
require_once __DIR__ . '/cbhi_role_guard.php';
cbhi_require_access();
include(__DIR__ . '/../link.php');
require_once __DIR__ . '/cbhi_invoice_helpers.php';

// Handle AJAX request to save item-level verification data - must be before any HTML output
if (isset($_POST['save_item_details']) && $_POST['save_item_details'] == '1') {
    header('Content-Type: application/json');
    error_log("save_item_details request received");
    $client_id = mysqli_real_escape_string($link, $_POST['client_id']);
    $visit_date = mysqli_real_escape_string($link, $_POST['visit_date']);
    $user = $_SESSION['valid_user'];
    $items_json = $_POST['items'];
    error_log("Items JSON: " . $items_json);
    $items = json_decode($items_json, true);
    error_log("Decoded items: " . print_r($items, true));

    if ($items && is_array($items)) {
        $success_count = 0;
        foreach ($items as $item) {
            $order_id = mysqli_real_escape_string($link, $item['order_id']);
            $item_name = mysqli_real_escape_string($link, $item['item_name']);
            $unit_price = mysqli_real_escape_string($link, $item['unit_price']);
            $quantity = mysqli_real_escape_string($link, $item['quantity']);
            $approved_amount = mysqli_real_escape_string($link, $item['approved_amount']);
            $status = mysqli_real_escape_string($link, $item['status']);

            error_log("Processing item: order_id=$order_id, item_name=$item_name");

            $check_exists = mysqli_query($link, "SELECT id FROM cbhi_verification_item_details WHERE client_id = '$client_id' AND visit_date = '$visit_date' AND order_id = '$order_id'");
            if (mysqli_num_rows($check_exists) > 0) {
                $update_sql = "UPDATE cbhi_verification_item_details
                               SET item_name = '$item_name',
                                   unit_price = '$unit_price',
                                   quantity = '$quantity',
                                   approved_amount = '$approved_amount',
                                   status = '$status',
                                   verified_by = '$user',
                                   verified_at = NOW()
                               WHERE client_id = '$client_id' AND visit_date = '$visit_date' AND order_id = '$order_id'";
                $result = mysqli_query($link, $update_sql);
                error_log("Update result: " . ($result ? 'success' : 'failed: ' . mysqli_error($link)));
                if ($result) $success_count++;
            } else {
                $insert_sql = "INSERT INTO cbhi_verification_item_details
                               (client_id, visit_date, order_id, item_name, unit_price, quantity, approved_amount, status, verified_by, verified_at)
                               VALUES ('$client_id', '$visit_date', '$order_id', '$item_name', '$unit_price', '$quantity', '$approved_amount', '$status', '$user', NOW())";
                $result = mysqli_query($link, $insert_sql);
                error_log("Insert result: " . ($result ? 'success' : 'failed: ' . mysqli_error($link)));
                if ($result) $success_count++;
            }
        }
        error_log("Total items saved: $success_count/" . count($items));
        echo json_encode(['success' => true, 'message' => "Saved $success_count items"]);
    } else {
        error_log("Invalid items data");
        echo json_encode(['success' => false, 'message' => 'Invalid items data']);
    }
    exit;
}

// Check authentication
if (!isset($_SESSION['valid_user'])) {
    header("Location: ../login.php");
    exit;
}

// Get parameters from URL
$client_id = isset($_GET['client_id']) ? mysqli_real_escape_string($link, $_GET['client_id']) : '';
$visit_date = isset($_GET['visit_date']) ? mysqli_real_escape_string($link, $_GET['visit_date']) : '';
$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($link, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($link, $_GET['end_date']) : date('Y-m-t');
$read_only = isset($_GET['readonly']) && $_GET['readonly'] !== '0';
$can_edit_clinical_details = cbhi_can_edit_clinical_details();

if (!$client_id || !$visit_date) {
    header("Location: cbhi_verify.php?start_date=$start_date&end_date=$end_date");
    exit;
}

function cbhi_valid_identifier($identifier) {
    return preg_match('/^[A-Za-z0-9_]+$/', $identifier);
}

function cbhi_table_exists($table) {
    global $link;
    if (!cbhi_valid_identifier($table)) {
        return false;
    }
    $table = mysqli_real_escape_string($link, $table);
    $res = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    return $res && mysqli_num_rows($res) > 0;
}

function cbhi_column_exists($table, $column) {
    global $link;
    if (!cbhi_valid_identifier($table) || !cbhi_valid_identifier($column)) {
        return false;
    }
    $column = mysqli_real_escape_string($link, $column);
    $res = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && mysqli_num_rows($res) > 0;
}

function cbhi_has_visit_service($client_id, $visit_date, $service_id) {
    global $link;

    $client_id = mysqli_real_escape_string($link, $client_id);
    $visit_date = mysqli_real_escape_string($link, $visit_date);
    $service_id = (int)$service_id;

    $checks = [];
    if (cbhi_table_exists('clientts') && cbhi_column_exists('clientts', 'service_id')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM clientts c
            WHERE c.client_id = '$client_id'
              AND DATE(c.date) = '$visit_date'
              AND c.service_id = $service_id
            LIMIT 1
        )";
    }
    if (cbhi_table_exists('orders') && cbhi_column_exists('orders', 'service')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM orders o
            WHERE o.client_id = '$client_id'
              AND DATE(o.date) = '$visit_date'
              AND o.service = $service_id
              AND o.deleted = 0
            LIMIT 1
        )";
    }
    if (cbhi_table_exists('orders') && cbhi_column_exists('orders', 'service_id')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM orders o
            WHERE o.client_id = '$client_id'
              AND DATE(o.date) = '$visit_date'
              AND o.service_id = $service_id
              AND o.deleted = 0
            LIMIT 1
        )";
    }

    if (!$checks) {
        return false;
    }

    $res = mysqli_query($link, 'SELECT CASE WHEN ' . implode(' OR ', $checks) . ' THEN 1 ELSE 0 END AS is_service');
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return (int)($row['is_service'] ?? 0) === 1;
}

function cbhi_allowed_vital_labels() {
    return [
        'height' => 'Height',
        'poids' => 'Poids',
        'bmi' => 'BMI',
        'temperature' => 'Temperature',
        'systolic' => 'Systolic',
        'diastolic' => 'Diastolic'
    ];
}

function cbhi_vital_sort_order($key) {
    $order = [
        'height' => 1,
        'poids' => 2,
        'bmi' => 3,
        'temperature' => 4,
        'systolic' => 5,
        'diastolic' => 6
    ];
    return $order[$key] ?? 99;
}

function cbhi_vital_key($name) {
    $name = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower((string)$name)));
    if ($name === '' || preg_match('/\b(status|statut)\b/', $name)) {
        return '';
    }
    if (preg_match('/\b(height|taille)\b/', $name)) {
        return 'height';
    }
    if (preg_match('/\b(weight|poids|poid)\b/', $name)) {
        return 'poids';
    }
    if (preg_match('/\b(bmi|imc)\b/', $name)) {
        return 'bmi';
    }
    if (preg_match('/\b(temp|temperature)\b/', $name)) {
        return 'temperature';
    }
    if (preg_match('/\b(systolic|systolique)\b/', $name)) {
        return 'systolic';
    }
    if (preg_match('/\b(diastolic|diastolique)\b/', $name)) {
        return 'diastolic';
    }
    if (preg_match('/\b(bp|tension)\b|blood pressure/', $name)) {
        return 'bp';
    }
    return '';
}

function cbhi_split_bp_value($value) {
    preg_match_all('/\d+(?:\.\d+)?/', (string)$value, $matches);
    if (count($matches[0]) < 2) {
        return [];
    }
    return [
        'systolic' => $matches[0][0],
        'diastolic' => $matches[0][1]
    ];
}

function cbhi_add_vital_row(&$vitals, $key, $value, $vital_id = '', $allow_empty = false) {
    $labels = cbhi_allowed_vital_labels();
    if (!isset($labels[$key])) {
        return;
    }

    $value = trim((string)$value);
    if (isset($vitals[$key])) {
        if (($vitals[$key]['value'] ?? '') === '' && $value !== '') {
            $vitals[$key]['value'] = $value;
        }
        return;
    }

    if ($value === '' && !$allow_empty) {
        return;
    }

    $vitals[$key] = [
        'vital_id' => $vital_id,
        'name' => $labels[$key],
        'value' => $value
    ];
}

function cbhi_sort_vital_rows($vitals) {
    $rows = [];
    foreach ($vitals as $key => $row) {
        $row['key'] = $key;
        $rows[] = $row;
    }
    usort($rows, function ($a, $b) {
        return cbhi_vital_sort_order($a['key']) <=> cbhi_vital_sort_order($b['key']);
    });
    foreach ($rows as &$row) {
        unset($row['key']);
    }
    unset($row);
    return $rows;
}

function cbhi_complete_vital_map($vitals) {
    foreach (cbhi_allowed_vital_labels() as $key => $label) {
        cbhi_add_vital_row($vitals, $key, '', '', true);
    }
    return cbhi_sort_vital_rows($vitals);
}

function cbhi_vital_row_key($row) {
    return cbhi_vital_key($row['name'] ?? $row['vital_name'] ?? '');
}

function cbhi_merge_vital_rows($base_rows, $overlay_rows) {
    $merged = [];
    foreach ($base_rows as $row) {
        $key = cbhi_vital_row_key($row);
        if ($key !== '') {
            $merged[$key] = $row;
        }
    }

    foreach ($overlay_rows as $row) {
        $key = cbhi_vital_row_key($row);
        if ($key === '') {
            continue;
        }
        if (isset($merged[$key])) {
            $merged[$key]['value'] = $row['value'] ?? $merged[$key]['value'] ?? '';
            continue;
        }
        $merged[$key] = [
            'vital_id' => $row['vital_id'] ?? '',
            'name' => cbhi_allowed_vital_labels()[$key],
            'value' => $row['value'] ?? ''
        ];
    }

    return cbhi_complete_vital_map($merged);
}

function cbhi_fetch_anc_vitals($client_id, $visit_date) {
    global $link;

    if (!cbhi_table_exists('anc_vitals')) {
        return [];
    }

    $client_id = mysqli_real_escape_string($link, $client_id);
    $visit_date = mysqli_real_escape_string($link, $visit_date);

    $join = '';
    $date_filters = [];
    if (cbhi_table_exists('anc_consultation') && cbhi_column_exists('anc_vitals', 'consultation_id')) {
        $join = 'LEFT JOIN anc_consultation ac ON av.consultation_id = ac.anc_consultation_id';
        $date_filters[] = "ac.visit_date = '$visit_date'";
    }
    if (cbhi_column_exists('anc_vitals', 'created_at')) {
        $date_filters[] = "DATE(av.created_at) = '$visit_date'";
    }
    if (!$date_filters) {
        return [];
    }

    $base_sql = "FROM anc_vitals av
                 $join
                 WHERE av.patient_id = '$client_id'
                   AND (" . implode(' OR ', $date_filters) . ")";

    $anc_vitals_sql = "SELECT vital_name, value
                       FROM (
                         SELECT av.anc_vitals_id, 1 AS sort_order, 'Height' AS vital_name, CAST(av.height_cm AS CHAR) AS value $base_sql
                         UNION ALL SELECT av.anc_vitals_id, 2, 'Poids', CAST(av.weight_kg AS CHAR) $base_sql
                         UNION ALL SELECT av.anc_vitals_id, 3, 'BMI', CAST(av.bmi AS CHAR) $base_sql
                         UNION ALL SELECT av.anc_vitals_id, 4, 'Temperature', CAST(av.temperature AS CHAR) $base_sql
                         UNION ALL SELECT av.anc_vitals_id, 5, 'BP', av.bp $base_sql
                       ) vitals
                       WHERE value IS NOT NULL AND value <> ''
                       ORDER BY anc_vitals_id DESC, sort_order";

    $res = mysqli_query($link, $anc_vitals_sql);
    $vitals = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $key = cbhi_vital_key($row['vital_name']);
            if ($key === 'bp') {
                foreach (cbhi_split_bp_value($row['value']) as $bp_key => $bp_value) {
                    cbhi_add_vital_row($vitals, $bp_key, $bp_value);
                }
                continue;
            }
            cbhi_add_vital_row($vitals, $key, $row['value']);
        }
    }
    return cbhi_sort_vital_rows($vitals);
}

function cbhi_fetch_standard_vitals($client_id, $visit_date) {
    global $link;

    if (!cbhi_table_exists('vital') || !cbhi_table_exists('vital_sign')) {
        return [];
    }

    $client_id = mysqli_real_escape_string($link, $client_id);
    $visit_date = mysqli_real_escape_string($link, $visit_date);

    $sql = "SELECT
                v.vital_id,
                v.vital_name,
                (
                    SELECT vs.value
                    FROM vital_sign vs
                    WHERE vs.patient_id = '$client_id'
                      AND vs.date = '$visit_date'
                      AND vs.vital_id = v.vital_id
                    ORDER BY vs.vital_sign_id DESC
                    LIMIT 1
                ) AS value
            FROM vital v
            WHERE v.vital_id <> 9
              AND v.vital_name NOT LIKE '%Complainte%'
              AND v.vital_name NOT LIKE '%Plainte%'
            ORDER BY v.vital_id";

    $res = mysqli_query($link, $sql);
    $vitals = [];
    $bp_rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $key = cbhi_vital_key($row['vital_name']);
            if ($key === 'bp') {
                $bp_rows[] = $row;
                continue;
            }
            cbhi_add_vital_row($vitals, $key, $row['value'], $row['vital_id'], true);
        }
    }

    foreach ($bp_rows as $row) {
        foreach (cbhi_split_bp_value($row['value']) as $bp_key => $bp_value) {
            cbhi_add_vital_row($vitals, $bp_key, $bp_value);
        }
    }

    return cbhi_complete_vital_map($vitals);
}

// Fetch order details
$detail_sql = "SELECT o.*, p.beneficiary, p.nida,
               CASE 
                 WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation') THEN a.act
                 WHEN o.type = 'med' THEN pr.full_desc
                 WHEN o.type = 'consommable' THEN c.name_consommable
                 ELSE o.item
               END as item_name,
               CASE 
                 WHEN o.type = 'laboratoire' AND lr.pos_neg_result = 1 THEN 'Positive'
                 WHEN o.type = 'laboratoire' AND lr.pos_neg_result = 3 THEN 'Negative'
                 WHEN o.type = 'laboratoire' AND lr.comment IS NOT NULL AND lr.comment != '' THEN lr.comment
                 ELSE NULL
               END as lab_result
               FROM orders o
               JOIN patients p ON o.client_id = p.patient_id
               LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation')
               LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'
               LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'
               LEFT JOIN lab_results lr ON lr.exam_id = o.item AND lr.client_id = o.client_id AND o.type = 'laboratoire'
               WHERE o.client_id = '$client_id'
                 AND o.date = '$visit_date'
                 AND o.deleted = 0
                 AND o.insured = 1
               ORDER BY o.time";

$detail_res = mysqli_query($link, $detail_sql);
$detail_orders = [];
while ($row = mysqli_fetch_assoc($detail_res)) {
    $detail_orders[] = $row;
}

// Fetch voucher
$voucher_sql = "SELECT MAX(o.voucher_rssb) as voucher_rssb
                FROM orders o
                WHERE o.client_id = '$client_id'
                  AND o.date = '$visit_date'
                  AND o.deleted = 0";
$voucher_res = mysqli_query($link, $voucher_sql);
$voucher_data = mysqli_fetch_assoc($voucher_res);
$voucher_value = $voucher_data['voucher_rssb'] ?? '';

// Fetch verification progress statistics
$submitted_sql = "SELECT COUNT(DISTINCT o.voucher_rssb) as total_submitted
                  FROM orders o
                  WHERE o.date BETWEEN '$start_date' AND '$end_date'
                    AND o.voucher_rssb IS NOT NULL
                    AND o.voucher_rssb != ''
                    AND o.deleted = 0";
$submitted_res = mysqli_query($link, $submitted_sql);
$submitted_data = mysqli_fetch_assoc($submitted_res);
$total_submitted = $submitted_data['total_submitted'] ?? 0;

$verified_sql = "SELECT COUNT(DISTINCT o.voucher_rssb) as total_verified
                 FROM orders o
                 JOIN cbhi_verification_notes v ON o.client_id = v.client_id AND o.date = v.visit_date
                 WHERE o.date BETWEEN '$start_date' AND '$end_date'
                   AND v.ver_status = 1
                   AND o.deleted = 0";
$verified_res = mysqli_query($link, $verified_sql);
$verified_data = mysqli_fetch_assoc($verified_res);
$total_verified = $verified_data['total_verified'] ?? 0;

$verification_rate = $total_submitted > 0 ? round(($total_verified / $total_submitted) * 100, 2) : 0;

// Fetch diagnostics
$diagnostics = [];
$diag_deleted_filter = cbhi_column_exists('diag_client', 'deleted') ? "AND COALESCE(dc.deleted, 0) = 0" : "";
$diag_sql = "SELECT dc.id AS diag_client_id, dc.diag_id, d.french 
             FROM diag_client dc 
             JOIN diags d ON dc.diag_id = d.id 
             WHERE dc.client_id = '$client_id' 
               AND dc.date = '$visit_date'
               $diag_deleted_filter";
$diag_res = mysqli_query($link, $diag_sql);
if ($diag_res) {
    while ($row = mysqli_fetch_assoc($diag_res)) {
        $diagnostics[] = $row['french'];
    }
}

$diagnostic_options = [];
$diag_options_res = mysqli_query($link, "SELECT id, french FROM diags WHERE french IS NOT NULL AND TRIM(french) <> '' ORDER BY french ASC");
if ($diag_options_res) {
    while ($row = mysqli_fetch_assoc($diag_options_res)) {
        $diagnostic_options[] = $row;
    }
}

// Fetch lab results
$lab_results = [];
$lab_sql = "SELECT lr.pos_neg_result, lr.comment, a.act, o.client_id, o.date
            FROM orders o
            LEFT JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr 
                ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type='laboratoire' 
              AND o.client_id = '$client_id'
              AND o.date = '$visit_date'
              AND o.deleted = 0";
$lab_res = mysqli_query($link, $lab_sql);
if ($lab_res) {
    $lab_seen = [];
    while ($row = mysqli_fetch_assoc($lab_res)) {
        $k = $row['client_id'].'_'.$row['date'].'_'.$row['act'];
        if (!isset($lab_seen[$k])) {
            $lab_seen[$k] = true;
            if ($row['pos_neg_result'] == 1) {
                $result = "Positive";
            } elseif ($row['pos_neg_result'] == 3) {
                $result = "Negative";
            } else {
                $result = $row['comment'] ?: '-';
            }
            $lab_results[] = ['act' => $row['act'], 'result' => $result];
        }
    }
}

// Fetch plaints
$plaints = [];
$plaint_sql = "SELECT p.plainte 
               FROM vital_sign vs 
               JOIN plaintes p ON vs.value = p.id 
               WHERE vs.vital_id = 9 
                 AND vs.patient_id = '$client_id' 
                 AND vs.date = '$visit_date'";
$plaint_res = mysqli_query($link, $plaint_sql);
if ($plaint_res) {
    while ($row = mysqli_fetch_assoc($plaint_res)) {
        if (!empty($row['plainte'])) {
            $plaints[] = $row['plainte'];
        }
    }
}

// Ensure cbhi_verification_item_details table exists for item-level verification data
$create_item_details_table = "CREATE TABLE IF NOT EXISTS `cbhi_verification_item_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `client_id` varchar(50) NOT NULL,
  `visit_date` date NOT NULL,
  `order_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT NULL,
  `approved_amount` decimal(10,2) DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `verified_by` varchar(100) DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order` (`client_id`, `visit_date`, `order_id`),
  KEY `idx_client_visit` (`client_id`, `visit_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
@mysqli_query($link, $create_item_details_table);

// Fetch existing verification data
$verify_check = mysqli_query($link, "SELECT * FROM cbhi_verification_notes WHERE client_id = '$client_id' AND visit_date = '$visit_date'");
$verify_data = mysqli_fetch_assoc($verify_check);

// Detect errors for this client
$error_messages = [];

// Check for missing consultation
$consultation_check = mysqli_query($link, "SELECT COUNT(*) as count FROM orders o WHERE o.client_id = '$client_id' AND o.date = '$visit_date' AND o.type = 'consultation' AND o.deleted = 0");
$consultation_data = mysqli_fetch_assoc($consultation_check);
if ($consultation_data['count'] == 0) {
    $error_messages[] = "Missing Consultation";
}

// Check for lab without results
$lab_check = mysqli_query($link, "
    SELECT DISTINCT o.item, a.act
    FROM orders o
    LEFT JOIN acts a ON o.item = a.act_id
    LEFT JOIN lab_results lr ON lr.exam_id = o.item AND lr.client_id = o.client_id
    WHERE o.client_id = '$client_id'
      AND o.date = '$visit_date'
      AND o.type = 'laboratoire'
      AND o.deleted = 0
      AND (lr.exam_id IS NULL OR (lr.pos_neg_result IS NULL AND lr.comment IS NULL))
");
if (mysqli_num_rows($lab_check) > 0) {
    $error_messages[] = "Lab Without Results";
}

// Check for duplicate drugs
$duplicate_check = mysqli_query($link, "
    SELECT o.item, COUNT(*) as count
    FROM orders o
    WHERE o.client_id = '$client_id'
      AND o.date = '$visit_date'
      AND o.type = 'med'
      AND o.deleted = 0
    GROUP BY o.item
    HAVING COUNT(*) > 1
");
if (mysqli_num_rows($duplicate_check) > 0) {
    $error_messages[] = "Duplicate Drugs";
}

// If there are errors and no existing notes, add them to the notes and save to database
if (!empty($error_messages) && empty($verify_data['notes'])) {
    $error_notes = "Errors Detected: " . implode(', ', $error_messages);
    $verify_data['notes'] = $error_notes;
    
    // Save to database
    if (mysqli_num_rows($verify_check) > 0) {
        $update_error_sql = "UPDATE cbhi_verification_notes SET notes = '$error_notes' WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
        mysqli_query($link, $update_error_sql);
    } else {
        $insert_error_sql = "INSERT INTO cbhi_verification_notes (client_id, visit_date, notes) VALUES ('$client_id', '$visit_date', '$error_notes')";
        mysqli_query($link, $insert_error_sql);
    }
}

// Fetch existing item verification details
$item_details_map = [];
$item_details_sql = "SELECT * FROM cbhi_verification_item_details WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
$item_details_res = @mysqli_query($link, $item_details_sql);
if ($item_details_res) {
    while ($row = mysqli_fetch_assoc($item_details_res)) {
        $item_details_map[$row['order_id']] = $row;
    }
}

// Fetch vital signs
$vital_signs = cbhi_fetch_standard_vitals($client_id, $visit_date);
$is_cpn_visit = cbhi_has_visit_service($client_id, $visit_date, 2);

if ($is_cpn_visit) {
    $anc_vital_signs = cbhi_fetch_anc_vitals($client_id, $visit_date);
    if (!empty($anc_vital_signs)) {
        $vital_signs = cbhi_merge_vital_rows($vital_signs, $anc_vital_signs);
    }
}
if (empty($vital_signs)) {
    $vital_signs = cbhi_complete_vital_map([]);
}

// Fetch explanations
$explanations = [];
$table_check = mysqli_query($link, "SHOW TABLES LIKE 'cbhi_explanations'");
if (mysqli_num_rows($table_check) > 0) {
    $exp_sql = "SELECT explanation, submitted_by, submitted_at
                FROM cbhi_explanations
                WHERE client_id = '$client_id'
                  AND visit_date = '$visit_date'
                ORDER BY submitted_at DESC";
    $exp_res = mysqli_query($link, $exp_sql);
    if ($exp_res) {
        while ($row = mysqli_fetch_assoc($exp_res)) {
            $explanations[] = $row;
        }
    }
}

// Ensure cbhi_verification_statuses table exists for custom statuses
$status_table_check = mysqli_query($link, "SHOW TABLES LIKE 'cbhi_verification_statuses'");
if (mysqli_num_rows($status_table_check) == 0) {
    $create_status_table = "CREATE TABLE `cbhi_verification_statuses` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `status_name` varchar(100) NOT NULL,
      `created_by` varchar(100) DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`),
      UNIQUE KEY `unique_status` (`status_name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    mysqli_query($link, $create_status_table);

    // Insert default statuses
    $default_statuses = ['Allowed', 'Not Allowed', 'Duplicate', 'Over Billed'];
    foreach ($default_statuses as $status) {
        mysqli_query($link, "INSERT IGNORE INTO cbhi_verification_statuses (status_name, created_by) VALUES ('$status', 'system')");
    }
} else {
    // Check if default statuses exist, if not insert them
    $default_statuses = ['Allowed', 'Not Allowed', 'Duplicate', 'Over Billed'];
    foreach ($default_statuses as $status) {
        mysqli_query($link, "INSERT IGNORE INTO cbhi_verification_statuses (status_name, created_by) VALUES ('$status', 'system')");
    }
}

// Fetch custom verification statuses
$custom_statuses = [];
$status_sql = "SELECT status_name FROM cbhi_verification_statuses ORDER BY status_name";
$status_res = mysqli_query($link, $status_sql);
if ($status_res) {
    while ($row = mysqli_fetch_assoc($status_res)) {
        $custom_statuses[] = $row['status_name'];
    }
}
// Debug: log the custom statuses
error_log("Custom statuses fetched: " . print_r($custom_statuses, true));

// Handle AJAX request to auto-save new status from Status column
if (isset($_GET['ajax_add_status']) && $_GET['ajax_add_status'] == '1') {
    $new_status = mysqli_real_escape_string($link, $_GET['status_name']);
    $user = $_SESSION['valid_user'];

    if (!empty($new_status)) {
        $check_exists = mysqli_query($link, "SELECT id FROM cbhi_verification_statuses WHERE status_name = '$new_status'");
        if (mysqli_num_rows($check_exists) == 0) {
            $insert_status = "INSERT INTO cbhi_verification_statuses (status_name, created_by) VALUES ('$new_status', '$user')";
            $result = mysqli_query($link, $insert_status);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Status saved successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($link)]);
            }
        } else {
            echo json_encode(['success' => true, 'message' => 'Status already exists']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Empty status name']);
    }
    exit;
}

// Handle form submission
if (isset($_POST['verify_claim'])) {
    $status = mysqli_real_escape_string($link, $_POST['status']);
    $notes = mysqli_real_escape_string($link, cbhi_verification_note_for_status($status, $_POST['note']));
    $verified_by = $_SESSION['valid_user'];
    $verified_at = date('Y-m-d H:i:s');
    $approve_and_next = isset($_POST['approve_and_next']);
    
    $check_sql = "SELECT * FROM cbhi_verification_notes WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
    $check_res = mysqli_query($link, $check_sql);
    
    if (mysqli_num_rows($check_res) > 0) {
        $update_sql = "UPDATE cbhi_verification_notes 
                       SET ver_status = '$status', 
                           notes = '$notes', 
                           verified_by = '$verified_by', 
                           verified_at = '$verified_at' 
                       WHERE client_id = '$client_id' AND visit_date = '$visit_date'";
        mysqli_query($link, $update_sql);
    } else {
        $insert_sql = "INSERT INTO cbhi_verification_notes (client_id, visit_date, ver_status, notes, verified_by, verified_at) 
                       VALUES ('$client_id', '$visit_date', '$status', '$notes', '$verified_by', '$verified_at')";
        mysqli_query($link, $insert_sql);
    }
    
    if ($approve_and_next) {
        // Get next client in the queue
        $next_client_sql = "SELECT o.client_id, o.date, p.beneficiary, MAX(o.voucher_rssb) as voucher_rssb
                            FROM orders o
                            JOIN patients p ON o.client_id = p.patient_id
                            WHERE o.date BETWEEN '$start_date' AND '$end_date'
                              AND o.insured = 1
                              AND o.deleted = 0
                              AND NOT EXISTS (
                                  SELECT 1 FROM cbhi_verification_notes cvn 
                                  WHERE cvn.client_id = o.client_id AND cvn.visit_date = o.date
                              )
                            GROUP BY o.client_id, o.date
                            ORDER BY o.date ASC, o.client_id ASC
                            LIMIT 1";
        $next_client_res = mysqli_query($link, $next_client_sql);
        $next_client = mysqli_fetch_assoc($next_client_res);
        
        if ($next_client) {
            header("Location: approvebill.php?client_id=" . $next_client['client_id'] . "&visit_date=" . $next_client['date'] . "&start_date=$start_date&end_date=$end_date");
        } else {
            header("Location: cbhi_verify.php?start_date=$start_date&end_date=$end_date");
        }
    } else {
        header("Location: cbhi_verify.php?start_date=$start_date&end_date=$end_date");
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Bill - CBHI</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        body { font-family: 'Outfit', sans-serif; background-color: #f0f2f9; color: var(--text-main); line-height: 1.5; min-height: 100vh; }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        .page-header {
            background: white;
            padding: 10px 20px;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title { font-size: 24px; font-weight: 600; color: var(--text-main); }
        
        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #f1f5f9; color: var(--text-main); }
        .btn-secondary:hover { background: #e2e8f0; }
        
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .card-header {
            padding: 20px 30px;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        
        .card-title { font-size: 18px; font-weight: 600; color: var(--text-main); }
        
        .card-body { padding: 30px; }
        
        .tabs-container {
            display: flex;
            gap: 8px;
            border-bottom: 2px solid var(--border);
            margin-bottom: 24px;
        }
        
        .tab-btn {
            padding: 8px 12px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-muted);
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        
        .tab-btn:hover { color: var(--primary); }
        .tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
        
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 500; margin-bottom: 8px; color: var(--text-main); }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { padding: 12px; text-align: left; border-bottom: 2px solid var(--border); font-weight: 600; color: var(--text-muted); }
        td { padding: 12px; border-bottom: 1px solid var(--border); }
        
        .card-footer {
            padding: 20px 30px;
            border-top: 1px solid var(--border);
            background: #f8fafc;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }
    </style>
<?php require_once __DIR__ . '/../lang/i18n_tag.php'; ?>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <div class="page-title"><i class="fas fa-clipboard-check" style="margin-right: 12px; color: var(--primary);"></i>Approve Bill</div>
            <div style="display: flex; gap: 12px; align-items: center;">
                <div style="background: #f8fafc; border-radius: 8px; padding: 8px 16px; border: 1px solid var(--border); display: flex; gap: 20px;">
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted);">Submitted:</span>
                        <span style="font-weight: 600; font-size: 13px; color: var(--primary); margin-left: 4px;"><?= $total_submitted ?></span>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted);">Verified:</span>
                        <span style="font-weight: 600; font-size: 13px; color: var(--success); margin-left: 4px;"><?= $total_verified ?></span>
                    </div>
                    <div>
                        <span style="font-size: 11px; color: var(--text-muted);">Rate:</span>
                        <span style="font-weight: 600; font-size: 13px; color: var(--warning); margin-left: 4px;"><?= $verification_rate ?>%</span>
                    </div>
                </div>
                <form method="GET" action="cbhi_search.php" style="display: flex; gap: 8px;">
                    <input type="text" name="search" placeholder="Search by Voucher, Name, or Code..." style="padding: 8px 12px; border: 1px solid var(--border); border-radius: 4px; font-size: 13px; width: 250px;">
                    <button type="submit" class="btn btn-primary" style="padding: 8px 16px; font-size: 13px;"><i class="fas fa-search"></i> Search</button>
                </form>
                <a href="cbhi_verify.php?start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
        
        <!-- Voucher Number Display -->
        <div style="padding: 12px 30px; background: #f8fafc; border-radius: 8px; border: 1px solid var(--border); margin-bottom: 24px;">
            <span style="font-size: 13px; color: var(--text-muted); font-weight: 500;">Voucher Number:</span>
            <span style="font-size: 14px; font-weight: 600; color: var(--text-main); margin-left: 8px;"><?= htmlspecialchars($voucher_value) ?: 'N/A' ?></span>
        </div>
        
            <!-- Patient Info -->
        <div class="card" style="margin-bottom: 24px;">
            <div class="card-body" style="position: relative;<?= trim((string) ($detail_orders[0]['nida'] ?? '')) !== '' ? ' padding-right: 130px;' : '' ?>">
                <?php // NIDA citizen photo (National ID Registry) — same lookup as the service pages, top-right of the card
                      $cbhiNida = trim((string) ($detail_orders[0]['nida'] ?? ''));
                      $cbhiIni  = strtoupper(substr(trim((string) ($detail_orders[0]['beneficiary'] ?? '')), 0, 1)); ?>
                <?php if ($cbhiNida): ?>
                <div id="cbhiCitizenPhoto" data-nida="<?= htmlspecialchars($cbhiNida, ENT_QUOTES) ?>"
                     style="position:absolute;top:16px;right:16px;width:98px;height:118px;border-radius:10px;overflow:hidden;background:#eef2f7;border:2px solid #dbe3ee;display:flex;align-items:center;justify-content:center;">
                    <span style="font-size:30px;font-weight:700;color:#94a3b8;"><?= htmlspecialchars($cbhiIni) ?></span>
                    <img id="cbhiCitizenPhotoImg" alt="Citizen photo" title="Citizen photo (National ID Registry)" hidden
                         style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block;">
                </div>
                <script>
                (function () {
                    var slot = document.getElementById('cbhiCitizenPhoto');
                    if (!slot) return;
                    var rawNida = String(slot.getAttribute('data-nida') || '').trim();
                    var nid = rawNida.replace(/\D/g, '');
                    if (nid.length !== 16 || rawNida.toUpperCase().indexOf('TP') === 0) return;
                    fetch('../app/views/forms/fetch_citizen.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ documentType: 'NID', documentNumber: nid })
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        var p = '';
                        if (j && typeof j.photo === 'string') p = j.photo;
                        else if (j && j.data && typeof j.data.photo === 'string') p = j.data.photo;
                        else if (j && j.data && j.data.photo && j.data.photo[0] && j.data.photo[0].data) p = j.data.photo[0].data;
                        p = String(p || '').trim();
                        if (j && j.status === 'ok' && p) {
                            var im = document.getElementById('cbhiCitizenPhotoImg');
                            im.src = p.indexOf('data:') === 0 ? p : 'data:image/jpeg;base64,' + p;
                            im.hidden = false;
                        }
                    })
                    .catch(function () {});
                })();
                </script>
                <?php endif; ?>
                <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 0;">
                    <div>
                        <label>Beneficiary</label>
                        <input type="text" value="<?= htmlspecialchars($detail_orders[0]['beneficiary'] ?? '') ?>" readonly style="background: #f8fafc; font-weight: 600;">
                        <div style="margin-top: 12px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
                            <?php if ($can_edit_clinical_details): ?>
                                <button type="button" class="btn btn-secondary" id="clinicalEditToggle" onclick="setClinicalEditMode(true)"><i class="fas fa-edit"></i> Edit Clinical Details</button>
                                <button type="button" class="btn btn-primary" id="clinicalSaveButton" onclick="saveClinicalDetails()" style="display: none;"><i class="fas fa-save"></i> Save Clinical Details</button>
                                <button type="button" class="btn btn-secondary" id="clinicalCancelButton" onclick="setClinicalEditMode(false)" style="display: none;"><i class="fas fa-times"></i> Cancel</button>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($diagnostics)): ?>
                        <div class="clinical-readonly" style="margin-top: 12px;">
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Diagnostics</label>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px;">
                                <?php foreach ($diagnostics as $diag): ?>
                                    <div style="padding: 4px 0; border-bottom: 1px solid var(--border); font-size: 13px;"><?= htmlspecialchars($diag) ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($plaints)): ?>
                        <div class="clinical-readonly" style="margin-top: 12px;">
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Patient Complaints</label>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px;">
                                <?php foreach ($plaints as $plaint): ?>
                                    <div style="padding: 4px 0; border-bottom: 1px solid var(--border); font-size: 13px;"><?= htmlspecialchars($plaint) ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if (!empty($vital_signs)): ?>
                        <div class="clinical-readonly" style="margin-top: 12px;">
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Vital Signs</label>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px; display: flex; gap: 20px;">
                                <?php foreach ($vital_signs as $vital): ?>
                                <div style="flex: 1;">
                                    <span style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($vital['name']) ?>:</span>
                                    <span style="font-weight: 600; font-size: 13px;"><?= htmlspecialchars(($vital['value'] ?? '') !== '' ? $vital['value'] : '-') ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($explanations)): ?>
                        <div style="margin-top: 12px;">
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Verification Explanation Feedback</label>
                            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px; margin-top: 4px;">
                                <?php foreach ($explanations as $exp): ?>
                                    <div style="margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px solid #bbf7d0;">
                                        <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($exp['submitted_by']) ?> 
                                            <span style="margin-left: 8px;"><i class="fas fa-clock"></i> <?= date('d M Y H:i', strtotime($exp['submitted_at'])) ?></span>
                                        </div>
                                        <div style="font-size: 13px; line-height: 1.5;"><?= htmlspecialchars($exp['explanation']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($can_edit_clinical_details): ?>
                <div id="clinicalEditPanel" style="display: none; margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--border);">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Saved Diagnostics</label>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px; margin-bottom: 12px; min-height: 48px;">
                                <?php if (!empty($diagnostics)): ?>
                                    <?php foreach ($diagnostics as $diag): ?>
                                        <div style="padding: 4px 0; border-bottom: 1px solid var(--border); font-size: 13px;"><?= htmlspecialchars($diag) ?></div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div style="color: var(--text-muted); font-size: 13px;">No diagnostics recorded</div>
                                <?php endif; ?>
                            </div>
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Add Diagnostics</label>
                            <select id="clinicalDiagnostics" multiple size="6" style="width: 100%; min-height: 150px; padding: 10px; border: 1px solid var(--border); border-radius: 8px; margin-top: 4px;">
                                <?php foreach ($diagnostic_options as $option): ?>
                                    <?php $diag_label = (string)($option['french'] ?? ''); ?>
                                    <?php if ($diag_label !== '' && !in_array($diag_label, $diagnostics, true)): ?>
                                        <option value="<?= htmlspecialchars($diag_label) ?>"><?= htmlspecialchars($diag_label) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted); display: block; margin-top: 10px;">Other Diagnostics</label>
                            <textarea id="clinicalDiagnosticsText" rows="3" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; margin-top: 4px;"></textarea>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Saved Patient Complaints</label>
                            <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px; margin-bottom: 12px; min-height: 48px;">
                                <?php if (!empty($plaints)): ?>
                                    <?php foreach ($plaints as $plaint): ?>
                                        <div style="padding: 4px 0; border-bottom: 1px solid var(--border); font-size: 13px;"><?= htmlspecialchars($plaint) ?></div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div style="color: var(--text-muted); font-size: 13px;">No complaints recorded</div>
                                <?php endif; ?>
                            </div>
                            <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Add Patient Complaints</label>
                            <textarea id="clinicalPlaints" rows="5" style="width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; margin-top: 4px;"></textarea>
                        </div>
                    </div>
                    <div style="margin-top: 14px;">
                        <label style="font-size: 12px; font-weight: 600; color: var(--text-muted);">Vital Signs</label>
                        <div style="background: #f8fafc; border-radius: 8px; padding: 12px; margin-top: 4px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;">
                            <?php foreach ($vital_signs as $vital): ?>
                                <?php if (!empty($vital['vital_id'])): ?>
                                    <label style="display: grid; grid-template-columns: minmax(110px, 1fr) 120px; gap: 8px; align-items: center; font-size: 13px;">
                                        <span><?= htmlspecialchars($vital['name']) ?></span>
                                        <input type="number" step="any" data-clinical-vital-id="<?= htmlspecialchars($vital['vital_id']) ?>" value="<?= htmlspecialchars((string)($vital['value'] ?? '')) ?>" style="padding: 7px; border: 1px solid var(--border); border-radius: 6px;">
                                    </label>
                                <?php else: ?>
                                    <div style="font-size: 13px;">
                                        <strong><?= htmlspecialchars($vital['name']) ?>:</strong>
                                        <span><?= htmlspecialchars(($vital['value'] ?? '') !== '' ? $vital['value'] : '-') ?></span>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if (empty($vital_signs)): ?>
                                <div style="font-size: 13px; color: var(--text-muted);">No vital sign definitions available</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tabs Card -->
        <div class="card">
            <div class="card-body">
                <!-- Tab Buttons -->
                <div class="tabs-container">
                    <button class="tab-btn active" onclick="switchTab('items')"><i class="fas fa-list"></i> Items</button>
                </div>

                <!-- Tab Content: Items -->
                <div class="tab-content active" id="tab-items">
                    <div style="margin-top: 20px;">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 30%;">Item</th>
                                    <th style="width: 10%;">Type</th>
                                    <th style="width: 10%; text-align: right;">Unit Price</th>
                                    <th style="width: 12%; text-align: right;">Billed Amount</th>
                                    <th style="width: 10%; text-align: right;">Quantity</th>
                                    <th style="width: 12%; text-align: right;">Approved Amount</th>
                                    <th style="width: 16%; text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detail_orders as $index => $order): ?>
                                <?php
                                $billedAmount = $order['quantity'] * $order['unityp'];
                                $order_id = isset($order['id']) ? $order['id'] : (isset($order['order_id']) ? $order['order_id'] : $index);
                                $saved_item = isset($item_details_map[$order_id]) ? $item_details_map[$order_id] : null;
                                $saved_unit_price = $saved_item ? $saved_item['unit_price'] : $order['unityp'];
                                $saved_quantity = $saved_item ? $saved_item['quantity'] : $order['quantity'];
                                $saved_approved_amount = $saved_item ? $saved_item['approved_amount'] : $billedAmount;
                                $saved_status = $saved_item ? $saved_item['status'] : 'Allowed';
                                ?>
                                <tr>
                                    <td><?= $order['item_name'] ?: $order['item'] ?><?php if ($order['type'] == 'laboratoire' && !empty($order['lab_result'])): ?> (<?= htmlspecialchars($order['lab_result']) ?>)<?php elseif ($order['type'] != 'laboratoire'): ?> (<?= $order['quantity'] ?>)<?php endif; ?></td>
                                    <td><span style="padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; text-transform: uppercase; background: #f1f5f9; color: #64748b;"><?= $order['type'] ?></span></td>
                                    <td style="text-align: right;"><input type="number" id="unitprice<?= $index ?>" data-order-id="<?= $order_id ?>" value="<?= $saved_unit_price ?>" min="0" onchange="calculateApprovedFromPrice(<?= $index ?>, <?= $saved_quantity ?>)" style="width: 80px; padding: 4px; border: 1px solid var(--border); border-radius: 4px; text-align: right; font-size: 13px;"></td>
                                    <td style="text-align: right; font-weight: 600;"><?= number_format($billedAmount) ?> RWF</td>
                                    <td style="text-align: right;"><input type="number" id="deduction<?= $index ?>" value="<?= $saved_quantity ?>" min="0" onchange="calculateApproved(<?= $index ?>, <?= $billedAmount ?>, <?= $saved_unit_price ?>)" style="width: 80px; padding: 4px; border: 1px solid var(--border); border-radius: 4px; text-align: right; font-size: 13px;"></td>
                                    <td style="text-align: right; font-weight: 600; color: var(--success);" id="approved<?= $index ?>"><?= number_format($saved_approved_amount) ?> RWF</td>
                                    <td style="text-align: center;">
                                        <input type="text" id="action<?= $index ?>" data-order-id="<?= $order_id ?>" list="actionOptions" placeholder="Select..." value="<?= htmlspecialchars($saved_status) ?>" onchange="updateStatus(<?= $index ?>)" style="width: 120px; padding: 4px; border: 1px solid var(--border); border-radius: 4px; text-align: center; font-size: 12px;">
                                        <datalist id="actionOptions">
                                            <?php foreach ($custom_statuses as $status): ?>
                                                <option value="<?= htmlspecialchars($status) ?>">
                                            <?php endforeach; ?>
                                        </datalist>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background: #f8fafc; font-weight: bold;">
                                    <td colspan="5" style="text-align: right; padding: 12px;">Total Approved Amount:</td>
                                    <td style="text-align: right; padding: 12px; color: var(--success);" id="totalApproved">0 RWF</td>
                                    <td></td>
                                </tr>
                                <tr style="background: #f8fafc;">
                                    <td colspan="7" style="padding: 12px;">
                                        <label style="font-weight: 600; font-size: 13px; margin-bottom: 6px; display: block;">Verification Notes:</label>
                                        <textarea id="verificationNotes" name="note" rows="2" style="width: 100%; padding: 6px; border: 1px solid var(--border); border-radius: 4px; font-size: 13px; resize: vertical;"><?= htmlspecialchars($verify_data['notes'] ?? '') ?></textarea>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div style="margin-top: 24px; display: flex; gap: 12px;">
                            <form method="POST" id="approveForm">
                                <input type="hidden" name="verify_claim" value="1">
                                <input type="hidden" name="client_id" value="<?= $client_id ?>">
                                <input type="hidden" name="visit_date" value="<?= $visit_date ?>">
                                <input type="hidden" name="status" value="1">
                                <input type="hidden" name="approve_and_next" value="1">
                                <button type="button" class="btn btn-primary" <?= $read_only ? 'disabled title="Approval is disabled in this view"' : '' ?> onclick="<?= $read_only ? 'return false;' : "saveItemDetailsAndSubmit('$client_id', '$visit_date', '$start_date', '$end_date', true)" ?>"><i class="fas fa-check"></i> Approve Bill</button>
                            </form>
                            <a href="#" class="btn btn-secondary" onclick="openFicheMUSA('<?= $client_id ?>', '<?= $visit_date ?>'); return false;"><i class="fas fa-file-medical"></i> Fiche MUSA</a>
                        </div>
                    </div>
                </div>

                </div>
            <!-- Persistent action footer -->
            <div class="card-footer">
                <form id="verify-form" method="POST">
                    <input type="hidden" name="verify_claim" value="1">
                    <input type="hidden" name="client_id" value="<?= $client_id ?>">
                    <input type="hidden" name="visit_date" value="<?= $visit_date ?>">
                </form>
            </div>
        </div>
    </div>
    
    <script>
        const canEditClinicalDetails = <?= json_encode($can_edit_clinical_details) ?>;
        const clinicalClientId = <?= json_encode($client_id) ?>;
        const clinicalVisitDate = <?= json_encode($visit_date) ?>;

        function setClinicalEditMode(isEditing) {
            if (!canEditClinicalDetails) {
                alert('Clinical edit mode is not allowed for CBHI Officer.');
                return;
            }
            document.querySelectorAll('.clinical-readonly').forEach((section) => {
                section.style.display = isEditing ? 'none' : '';
            });
            const panel = document.getElementById('clinicalEditPanel');
            const editButton = document.getElementById('clinicalEditToggle');
            const saveButton = document.getElementById('clinicalSaveButton');
            const cancelButton = document.getElementById('clinicalCancelButton');
            if (panel) panel.style.display = isEditing ? 'block' : 'none';
            if (editButton) editButton.style.display = isEditing ? 'none' : 'inline-flex';
            if (saveButton) saveButton.style.display = isEditing ? 'inline-flex' : 'none';
            if (cancelButton) cancelButton.style.display = isEditing ? 'inline-flex' : 'none';
        }

        function clinicalLines(id) {
            const field = document.getElementById(id);
            if (field && field.tagName === 'SELECT') {
                return Array.from(field.selectedOptions)
                    .map((option) => option.value.trim())
                    .filter(Boolean);
            }
            return (field ? field.value : '')
                .split(/\r?\n/)
                .map((value) => value.trim())
                .filter(Boolean);
        }

        function clinicalValues() {
            const seen = new Set();
            const values = [];
            Array.from(arguments).forEach((id) => {
                clinicalLines(id).forEach((value) => {
                    const lookup = value.toLowerCase();
                    if (!seen.has(lookup)) {
                        seen.add(lookup);
                        values.push(value);
                    }
                });
            });
            return values;
        }

        function appendClinicalLines(textareaId, values) {
            const textarea = document.getElementById(textareaId);
            if (!textarea) return;

            const current = clinicalLines(textareaId);
            const seen = new Set(current.map((value) => value.toLowerCase()));
            values.forEach((value) => {
                value = String(value || '').trim();
                const lookup = value.toLowerCase();
                if (value && !seen.has(lookup)) {
                    seen.add(lookup);
                    current.push(value);
                }
            });
            textarea.value = current.join('\n');
        }

        function bindClinicalDiagnosticPicker() {
            const picker = document.getElementById('clinicalDiagnostics');
            if (!picker) return;

            picker.addEventListener('change', () => {
                const values = Array.from(picker.selectedOptions)
                    .map((option) => option.value.trim())
                    .filter(Boolean);
                appendClinicalLines('clinicalDiagnosticsText', values);
                Array.from(picker.options).forEach((option) => {
                    option.selected = false;
                });
            });
        }

        function saveClinicalDetails() {
            if (!canEditClinicalDetails) {
                alert('Clinical edit mode is not allowed for CBHI Officer.');
                return;
            }

            const vitals = Array.from(document.querySelectorAll('[data-clinical-vital-id]')).map((input) => ({
                vital_id: input.dataset.clinicalVitalId,
                value: input.value.trim()
            }));

            fetch('../api/cbhi_claims.php?action=save_clinical_details', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save_clinical_details',
                    client_id: clinicalClientId,
                    visit_date: clinicalVisitDate,
                    diagnostics: clinicalValues('clinicalDiagnostics', 'clinicalDiagnosticsText'),
                    plaints: clinicalLines('clinicalPlaints'),
                    vitals: vitals
                })
            })
                .then((response) => response.json().then((data) => ({ response, data })))
                .then(({ response, data }) => {
                    if (!response.ok || data.success === false) {
                        throw new Error(data.error || 'Unable to save clinical details.');
                    }
                    window.location.reload();
                })
                .catch((error) => alert(error.message));
        }

        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.getElementById('tab-' + tabName).classList.add('active');
            event.target.closest('.tab-btn').classList.add('active');
        }
        
        function calculateApproved(index, billedAmount, unitPrice) {
            const deduction = parseFloat(document.getElementById('deduction' + index).value) || 0;
            const approvedAmount = unitPrice * deduction;
            document.getElementById('approved' + index).textContent = approvedAmount + ' RWF';
            updateTotalApproved();
        }

        function calculateApprovedFromPrice(index, quantity) {
            const unitPrice = parseFloat(document.getElementById('unitprice' + index).value) || 0;
            const approvedAmount = unitPrice * quantity;
            document.getElementById('approved' + index).textContent = approvedAmount + ' RWF';
            updateTotalApproved();
        }

        function updateTotalApproved() {
            const rows = document.querySelectorAll('tbody tr');
            let total = 0;
            rows.forEach((row, index) => {
                const approvedCell = document.getElementById('approved' + index);
                if (approvedCell) {
                    const approvedText = approvedCell.textContent.replace(' RWF', '').replace(/,/g, '');
                    const approvedAmount = parseFloat(approvedText) || 0;
                    total += approvedAmount;
                }
            });
            document.getElementById('totalApproved').textContent = total.toLocaleString() + ' RWF';
        }

        // Calculate total on page load
        window.onload = function() {
            updateTotalApproved();
        };

        function updateStatus(index) {
            const action = document.getElementById('action' + index).value;
            const duplicateAmountInput = document.getElementById('duplicateAmount' + index);

            // Check if status is new and save it
            if (action && action.trim() !== '') {
                const existingStatuses = Array.from(document.querySelectorAll('#actionOptions option')).map(opt => opt.value);
                if (!existingStatuses.includes(action)) {
                    saveNewStatus(action);
                }
            }

            // Handle duplicate amount input if it exists
            if (duplicateAmountInput) {
                if (action === 'Duplicate') {
                    duplicateAmountInput.disabled = false;
                } else {
                    duplicateAmountInput.disabled = true;
                    duplicateAmountInput.value = '';
                }
            }

            checkAllAllowed();
        }

        function saveItemDetailsAndSubmit(clientId, visitDate, startDate, endDate, goToNext) {
            const items = [];
            const rows = document.querySelectorAll('tbody tr');

            console.log('Starting saveItemDetailsAndSubmit');
            console.log('Client ID:', clientId, 'Visit Date:', visitDate);

            rows.forEach((row, index) => {
                const unitPriceInput = document.getElementById('unitprice' + index);
                const quantityInput = document.getElementById('deduction' + index);
                const approvedAmountCell = document.getElementById('approved' + index);
                const statusInput = document.getElementById('action' + index);

                if (unitPriceInput && quantityInput && statusInput) {
                    const orderId = unitPriceInput.getAttribute('data-order-id');
                    const item_name = row.querySelector('td:first-child').textContent.split('(')[0].trim();
                    const unitPrice = unitPriceInput.value;
                    const quantity = quantityInput.value;
                    const approvedAmount = approvedAmountCell.textContent.replace(' RWF', '').replace(/,/g, '');
                    const status = statusInput.value;

                    console.log('Item:', { orderId, item_name, unitPrice, quantity, approvedAmount, status });

                    items.push({
                        order_id: orderId,
                        item_name: item_name,
                        unit_price: unitPrice,
                        quantity: quantity,
                        approved_amount: approvedAmount,
                        status: status
                    });
                }
            });

            console.log('Total items to save:', items.length);
            console.log('Items JSON:', JSON.stringify(items));

            const formData = new FormData();
            formData.append('save_item_details', '1');
            formData.append('client_id', clientId);
            formData.append('visit_date', visitDate);
            formData.append('items', JSON.stringify(items));

            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'approvebill.php', true);
            xhr.onload = function() {
                console.log('XHR status:', xhr.status);
                console.log('XHR response:', xhr.responseText);
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log('Parsed response:', response);
                        if (response.success) {
                            console.log('Item details saved successfully:', response.message);
                            // Submit the form
                            const form = document.getElementById('approveForm');
                            form.submit();
                        } else {
                            console.error('Failed to save item details:', response.message);
                            alert('Failed to save item details: ' + response.message);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e);
                        alert('Error saving item details. Server response: ' + xhr.responseText);
                    }
                } else {
                    console.error('AJAX request failed with status:', xhr.status);
                    alert('Error saving item details. Server returned status: ' + xhr.status);
                }
            };
            xhr.onerror = function() {
                console.error('AJAX request error');
                alert('Error saving item details. Network error occurred.');
            };
            xhr.send(formData);
        }

        function saveNewStatus(statusName) {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'approvebill.php?ajax_add_status=1&status_name=' + encodeURIComponent(statusName), true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        console.log('Status save response:', response);
                        if (response.success) {
                            // Add to datalist
                            const datalist = document.getElementById('actionOptions');
                            const option = document.createElement('option');
                            option.value = statusName;
                            datalist.appendChild(option);
                            console.log('Status added to datalist:', statusName);
                        } else {
                            console.error('Failed to save status:', response.message);
                        }
                    } catch (e) {
                        console.error('Error parsing response:', e, 'Response:', xhr.responseText);
                    }
                } else {
                    console.error('AJAX request failed with status:', xhr.status);
                }
            };
            xhr.onerror = function() {
                console.error('AJAX request error');
            };
            xhr.send();
        }
        
        function checkAllAllowed() {
            const statusCells = document.querySelectorAll('[id^="status"]');
            let allApproved = true;
            
            statusCells.forEach(cell => {
                const text = cell.textContent.trim();
                if (text !== 'Verified' && text !== '-') {
                    allApproved = false;
                }
            });
            
            if (allApproved && statusCells.length > 0) {
                const statusSelect = document.querySelector('select[name="status"]');
                if (statusSelect) {
                    statusSelect.value = '1';
                }
            }
        }
        
        function openFicheMUSA(clientId, visitDate) {
            const modal = document.getElementById('musaModal');
            const modalContent = document.getElementById('musaModalContent');
            
            modal.style.display = 'flex';
            modalContent.innerHTML = '<iframe src="<?= app_href('app/views/forms/form_copy_nurse.php') ?>?client_id=' + clientId + '&date=' + visitDate + '&service=1" style="width: 100%; height: 80vh; border: none;"></iframe>';
        }
        
        function closeMusaModal() {
            document.getElementById('musaModal').style.display = 'none';
        }
        
        // Check on page load
        document.addEventListener('DOMContentLoaded', checkAllAllowed);
        document.addEventListener('DOMContentLoaded', bindClinicalDiagnosticPicker);
    </script>
    
    <!-- MUSA Modal -->
    <div id="musaModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); justify-content: center; align-items: center; z-index: 10000;">
        <div style="background: white; border-radius: 8px; width: 95%; max-width: 1200px; max-height: 95vh; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.4);">
            <div style="padding: 12px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
                <h3 style="margin: 0; font-size: 16px; font-weight: 600; color: #1e293b;">Fiche MUSA</h3>
                <button onclick="closeMusaModal()" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #64748b; line-height: 1; padding: 0 8px;">&times;</button>
            </div>
            <div id="musaModalContent" style="height: calc(95vh - 50px);">
            </div>
        </div>
    </div>
</body>
</html>
