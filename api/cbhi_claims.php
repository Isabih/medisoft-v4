<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../cbhi/cbhi_role_guard.php';
require_once __DIR__ . '/../cbhi/cbhi_invoice_helpers.php';

if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = $_SESSION['valid_user'];

function respond($payload, $status = 200) {
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function fail_json($message, $status = 400) {
    respond(['success' => false, 'error' => $message], $status);
}

function require_clinical_edit_access() {
    if (!cbhi_can_edit_clinical_details()) {
        fail_json('Clinical edit mode is not allowed for CBHI Officer.', 403);
    }
}

function esc($value) {
    global $link;
    return mysqli_real_escape_string($link, trim((string)$value));
}

function normalized_text_list($items, $key = '') {
    if (!is_array($items)) {
        return [];
    }

    $values = [];
    $seen = [];
    foreach ($items as $item) {
        if (is_array($item)) {
            $value = $key !== '' && isset($item[$key]) ? $item[$key] : reset($item);
        } else {
            $value = $item;
        }
        $value = trim((string)$value);
        if ($value === '') {
            continue;
        }
        $lookup = strtolower($value);
        if (isset($seen[$lookup])) {
            continue;
        }
        $seen[$lookup] = true;
        $values[] = $value;
    }
    return $values;
}

function current_user_numeric_id() {
    foreach (['user_id', 'id'] as $key) {
        if (isset($_SESSION[$key]) && is_numeric($_SESSION[$key])) {
            return (int)$_SESSION[$key];
        }
    }
    return is_numeric($_SESSION['valid_user'] ?? '') ? (int)$_SESSION['valid_user'] : 0;
}

function valid_date_or($value, $fallback) {
    $value = (string)$value;
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : $fallback;
}

function int_param($name, $default, $min = 0, $max = 100000) {
    $value = isset($_GET[$name]) ? (int)$_GET[$name] : $default;
    return max($min, min($max, $value));
}

function table_exists($table) {
    global $link;
    $table = esc($table);
    $res = mysqli_query($link, "SHOW TABLES LIKE '$table'");
    return $res && mysqli_num_rows($res) > 0;
}

function column_exists($table, $column) {
    global $link;
    $table = esc($table);
    $column = esc($column);
    $res = mysqli_query($link, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    return $res && mysqli_num_rows($res) > 0;
}

function add_column_if_missing($table, $column, $definition) {
    global $link;
    if (!column_exists($table, $column)) {
        @mysqli_query($link, "ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}

function rows($sql) {
    global $link;
    $res = mysqli_query($link, $sql);
    if (!$res) {
        fail_json(mysqli_error($link), 500);
    }
    $data = [];
    while ($row = mysqli_fetch_assoc($res)) {
        $data[] = $row;
    }
    return $data;
}

function one($sql) {
    global $link;
    $res = mysqli_query($link, $sql);
    if (!$res) {
        fail_json(mysqli_error($link), 500);
    }
    return mysqli_fetch_assoc($res) ?: [];
}

function query_or_fail($sql) {
    global $link;
    if (!mysqli_query($link, $sql)) {
        throw new RuntimeException(mysqli_error($link));
    }
}

function claim_visit_service($clientId, $visitDate) {
    $clientId = esc($clientId);
    $visitDate = esc($visitDate);

    if (table_exists('orders') && column_exists('orders', 'service')) {
        $row = one("SELECT COALESCE(MAX(service), 1) AS service_id
            FROM orders
            WHERE client_id = '$clientId' AND date = '$visitDate' AND deleted = 0");
        if ((int)($row['service_id'] ?? 0) > 0) {
            return (int)$row['service_id'];
        }
    }
    if (table_exists('orders') && column_exists('orders', 'service_id')) {
        $row = one("SELECT COALESCE(MAX(service_id), 1) AS service_id
            FROM orders
            WHERE client_id = '$clientId' AND date = '$visitDate' AND deleted = 0");
        if ((int)($row['service_id'] ?? 0) > 0) {
            return (int)$row['service_id'];
        }
    }
    if (table_exists('vital_sign') && column_exists('vital_sign', 'service')) {
        $row = one("SELECT COALESCE(MAX(service), 1) AS service_id
            FROM vital_sign
            WHERE patient_id = '$clientId' AND date = '$visitDate'");
        if ((int)($row['service_id'] ?? 0) > 0) {
            return (int)$row['service_id'];
        }
    }

    return 1;
}

function ensure_diag_id($label) {
    global $link;

    $labelEsc = esc($label);
    $row = one("SELECT id FROM diags
        WHERE TRIM(french) = '$labelEsc' OR TRIM(english) = '$labelEsc'
        LIMIT 1");
    if (!empty($row['id'])) {
        return (int)$row['id'];
    }

    query_or_fail("INSERT INTO diags (english, french, online)
        VALUES ('$labelEsc', '$labelEsc', 0)");
    return (int)mysqli_insert_id($link);
}

function ensure_plainte_id($label) {
    global $link;

    $labelEsc = esc($label);
    $row = one("SELECT id FROM plaintes WHERE TRIM(plainte) = '$labelEsc' LIMIT 1");
    if (!empty($row['id'])) {
        return (int)$row['id'];
    }

    query_or_fail("INSERT INTO plaintes (plainte) VALUES ('$labelEsc')");
    return (int)mysqli_insert_id($link);
}

function insert_diag_client($clientId, $visitDate, $diagId) {
    global $user;

    $columns = ['client_id', 'diag_id', 'date'];
    $values = ["'" . esc($clientId) . "'", (int)$diagId, "'" . esc($visitDate) . "'"];

    if (column_exists('diag_client', 'diag_id_sec')) {
        $columns[] = 'diag_id_sec';
        $values[] = 0;
    }
    if (column_exists('diag_client', 'ref')) {
        $columns[] = 'ref';
        $values[] = "''";
    }
    if (column_exists('diag_client', 'user')) {
        $columns[] = 'user';
        $userId = current_user_numeric_id();
        $values[] = $userId > 0 ? $userId : "'" . esc($user) . "'";
    }
    if (column_exists('diag_client', 'rhie_status')) {
        $columns[] = 'rhie_status';
        $values[] = 0;
    }
    if (column_exists('diag_client', 'time')) {
        $columns[] = 'time';
        $values[] = 'NOW()';
    }
    if (column_exists('diag_client', 'deleted')) {
        $columns[] = 'deleted';
        $values[] = 0;
    }

    $columnSql = '`' . implode('`, `', $columns) . '`';
    query_or_fail("INSERT INTO diag_client ($columnSql) VALUES (" . implode(', ', $values) . ")");
}

function ensure_diag_client_for_visit($clientId, $visitDate, $diagId) {
    $clientIdEsc = esc($clientId);
    $visitDateEsc = esc($visitDate);
    $diagId = (int)$diagId;
    if ($diagId <= 0) {
        return;
    }

    if (column_exists('diag_client', 'deleted')) {
        $row = one("SELECT id, COALESCE(deleted, 0) AS deleted
            FROM diag_client
            WHERE client_id = '$clientIdEsc' AND date = '$visitDateEsc' AND diag_id = $diagId
            ORDER BY COALESCE(deleted, 0) ASC, id DESC
            LIMIT 1");
        if (!empty($row['id'])) {
            if ((int)($row['deleted'] ?? 0) !== 0) {
                $deletedAtSql = column_exists('diag_client', 'deleted_at') ? ', deleted_at = NULL' : '';
                query_or_fail("UPDATE diag_client SET deleted = 0$deletedAtSql WHERE id = " . (int)$row['id']);
            }
            return;
        }
    } else {
        $row = one("SELECT id
            FROM diag_client
            WHERE client_id = '$clientIdEsc' AND date = '$visitDateEsc' AND diag_id = $diagId
            LIMIT 1");
        if (!empty($row['id'])) {
            return;
        }
    }

    insert_diag_client($clientId, $visitDate, $diagId);
}

function ensure_plainte_for_visit($clientId, $visitDate, $plainteId, $serviceId, $userId) {
    $clientIdEsc = esc($clientId);
    $visitDateEsc = esc($visitDate);
    $plainteId = (int)$plainteId;
    if ($plainteId <= 0) {
        return;
    }

    $row = one("SELECT vital_sign_id
        FROM vital_sign
        WHERE patient_id = '$clientIdEsc'
          AND date = '$visitDateEsc'
          AND vital_id = 9
          AND value = $plainteId
        LIMIT 1");
    if (!empty($row['vital_sign_id'])) {
        return;
    }

    query_or_fail("INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id)
        VALUES ('$clientIdEsc', 9, $plainteId, '$visitDateEsc', $serviceId, $userId)");
}

function save_clinical_details($input) {
    global $link;

    require_clinical_edit_access();

    $clientId = esc($input['client_id'] ?? '');
    $visitDate = valid_date_or($input['visit_date'] ?? '', '');
    if ($clientId === '' || $visitDate === '') {
        fail_json('Client ID and visit date are required');
    }
    $visitDate = esc($visitDate);

    $diagnostics = normalized_text_list($input['diagnostics'] ?? [], 'french');
    $plaints = normalized_text_list($input['plaints'] ?? [], 'plainte');
    $vitals = is_array($input['vitals'] ?? null) ? $input['vitals'] : [];
    $serviceId = claim_visit_service($clientId, $visitDate);
    $userId = current_user_numeric_id();

    mysqli_begin_transaction($link);
    try {
        if (table_exists('diag_client') && table_exists('diags')) {
            foreach ($diagnostics as $diagnostic) {
                ensure_diag_client_for_visit($clientId, $visitDate, ensure_diag_id($diagnostic));
            }
        }

        if (table_exists('vital_sign') && table_exists('plaintes')) {
            foreach ($plaints as $plaint) {
                ensure_plainte_for_visit($clientId, $visitDate, ensure_plainte_id($plaint), $serviceId, $userId);
            }
        }

        if (table_exists('vital_sign')) {
            $seenVitals = [];
            foreach ($vitals as $vital) {
                if (!is_array($vital)) {
                    continue;
                }
                $vitalId = (int)($vital['vital_id'] ?? 0);
                if ($vitalId <= 0 || $vitalId === 9 || isset($seenVitals[$vitalId])) {
                    continue;
                }
                $seenVitals[$vitalId] = true;
                $value = trim((string)($vital['value'] ?? ''));
                if ($value !== '' && !is_numeric($value)) {
                    throw new RuntimeException('Vital sign values must be numeric.');
                }

                query_or_fail("DELETE FROM vital_sign
                    WHERE patient_id = '$clientId' AND date = '$visitDate' AND vital_id = $vitalId");
                if ($value !== '') {
                    $valueSql = (float)$value;
                    query_or_fail("INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id)
                        VALUES ('$clientId', $vitalId, $valueSql, '$visitDate', $serviceId, $userId)");
                }
            }
        }

        mysqli_commit($link);
    } catch (Throwable $exception) {
        mysqli_rollback($link);
        fail_json($exception->getMessage(), 500);
    }

    respond(['success' => true, 'message' => 'Clinical details saved.']);
}

function ensure_cbhi_tables() {
    global $link;

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `cbhi_verification_notes` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    add_column_if_missing('cbhi_verification_notes', 'ver_status', "int(1) DEFAULT 0");
    add_column_if_missing('cbhi_verification_notes', 'notes', "text DEFAULT NULL");
    add_column_if_missing('cbhi_verification_notes', 'voucher_rssb', "varchar(100) DEFAULT NULL");
    add_column_if_missing('cbhi_verification_notes', 'verified_by', "varchar(100) DEFAULT NULL");
    add_column_if_missing('cbhi_verification_notes', 'verified_at', "datetime DEFAULT NULL");
    add_column_if_missing('cbhi_verification_notes', 'error_collected', "tinyint(1) DEFAULT 0");
    add_column_if_missing('cbhi_verification_notes', 'collected_at', "datetime DEFAULT NULL");
    add_column_if_missing('cbhi_verification_notes', 'collected_by', "varchar(100) DEFAULT NULL");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `cbhi_notifications` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `client_id` varchar(50) DEFAULT NULL,
        `patient_id` varchar(50) DEFAULT NULL,
        `visit_date` date DEFAULT NULL,
        `error_type` varchar(50) DEFAULT NULL,
        `message` text DEFAULT NULL,
        `count` int(11) DEFAULT 0,
        `notification_type` varchar(50) DEFAULT 'error_correction',
        `is_read` tinyint(1) DEFAULT 0,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        `created_by` varchar(100) DEFAULT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    add_column_if_missing('cbhi_notifications', 'client_id', "varchar(50) DEFAULT NULL");
    add_column_if_missing('cbhi_notifications', 'patient_id', "varchar(50) DEFAULT NULL");
    add_column_if_missing('cbhi_notifications', 'visit_date', "date DEFAULT NULL");
    add_column_if_missing('cbhi_notifications', 'error_type', "varchar(50) DEFAULT NULL");
    add_column_if_missing('cbhi_notifications', 'message', "text DEFAULT NULL");
    add_column_if_missing('cbhi_notifications', 'count', "int(11) DEFAULT 0");
    add_column_if_missing('cbhi_notifications', 'notification_type', "varchar(50) DEFAULT 'error_correction'");
    add_column_if_missing('cbhi_notifications', 'is_read', "tinyint(1) DEFAULT 0");
    add_column_if_missing('cbhi_notifications', 'created_by', "varchar(100) DEFAULT NULL");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `cbhi_explanations` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `client_id` varchar(50) DEFAULT NULL,
        `visit_date` date DEFAULT NULL,
        `explanation` text DEFAULT NULL,
        `submitted_by` varchar(100) DEFAULT NULL,
        `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `idx_client_visit` (`client_id`, `visit_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($link, "CREATE TABLE IF NOT EXISTS `cbhi_verification_item_details` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `client_id` varchar(50) NOT NULL,
        `visit_date` date NOT NULL,
        `order_id` int(11) NOT NULL,
        `item_name` varchar(255) NOT NULL,
        `unit_price` decimal(10,2) DEFAULT NULL,
        `quantity` decimal(10,2) DEFAULT NULL,
        `deduction_amount` decimal(10,2) DEFAULT 0.00,
        `approved_amount` decimal(10,2) DEFAULT NULL,
        `action` varchar(100) DEFAULT NULL,
        `status` varchar(100) DEFAULT NULL,
        `duplicate_amount` decimal(10,2) DEFAULT 0.00,
        `rejection_reason` text DEFAULT NULL,
        `verified_by` varchar(100) DEFAULT NULL,
        `verified_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `unique_order` (`client_id`, `visit_date`, `order_id`),
        KEY `idx_client_visit` (`client_id`, `visit_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    add_column_if_missing('cbhi_verification_item_details', 'deduction_amount', "decimal(10,2) DEFAULT 0.00");
    add_column_if_missing('cbhi_verification_item_details', 'action', "varchar(100) DEFAULT NULL");
    add_column_if_missing('cbhi_verification_item_details', 'duplicate_amount', "decimal(10,2) DEFAULT 0.00");
    add_column_if_missing('cbhi_verification_item_details', 'rejection_reason', "text DEFAULT NULL");
}

function date_range() {
    $start = valid_date_or($_GET['start_date'] ?? '', date('Y-m-01'));
    $end = valid_date_or($_GET['end_date'] ?? '', date('Y-m-d'));
    if (isset($_GET['month_filter']) && preg_match('/^\d{4}-\d{2}$/', $_GET['month_filter'])) {
        $start = $_GET['month_filter'] . '-01';
        $end = date('Y-m-t', strtotime($start));
    }
    return [esc($start), esc($end)];
}

function voucher_condition() {
    return "(o.voucher_rssb IS NOT NULL AND o.voucher_rssb != '' AND o.voucher_rssb != '0')";
}

function cbhi_base_where($start, $end) {
    return "o.date BETWEEN '$start' AND '$end' AND o.insured = 1 AND o.deleted = 0";
}

function search_condition($search) {
    if ($search === '') {
        return '';
    }
    $s = esc($search);
    return " AND (o.voucher_rssb LIKE '%$s%' OR p.beneficiary LIKE '%$s%' OR p.insurance_code LIKE '%$s%' OR o.client_id LIKE '%$s%')";
}

function status_text($status) {
    $status = (int)$status;
    if ($status === 1) return 'Approved';
    if ($status === 2) return 'Rejected';
    if ($status === 3) return 'Flagged';
    return 'Pending';
}

function claim_select_sql($where, $search = '', $having = '', $order = 'o.date DESC, MAX(o.time) DESC') {
    $searchSql = search_condition($search);
    return "SELECT
                o.client_id,
                o.date,
                MAX(p.beneficiary) as beneficiary,
                MAX(p.insurance_code) as insurance_code,
                COALESCE(MAX(vn.ver_status), 0) as ver_status,
                MAX(vn.notes) as notes,
                COALESCE(MAX(vn.voucher_rssb), MAX(o.voucher_rssb)) as voucher_rssb,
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
                SUM(o.quantity * o.unityp) as total_amount,
                COUNT(*) as item_count
             FROM orders o
             JOIN patients p ON o.client_id = p.patient_id
             LEFT JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
             WHERE $where $searchSql
             GROUP BY o.client_id, o.date
             $having
             ORDER BY $order";
}

function claim_having_sql($status = null, $submittedOnly = false, $submittedMode = '') {
    $parts = [];
    if ($status !== null) {
        $parts[] = "ver_status = " . (int)$status;
    }
    if ($submittedOnly || $submittedMode === 'submitted') {
        $parts[] = "voucher_rssb IS NOT NULL AND voucher_rssb != '' AND voucher_rssb != '0'";
    } elseif ($submittedMode === 'unsubmitted') {
        $parts[] = "(voucher_rssb IS NULL OR voucher_rssb = '' OR voucher_rssb = '0')";
    }
    return count($parts) ? 'HAVING ' . implode(' AND ', $parts) : '';
}

function error_counts($start, $end) {
    $where = cbhi_base_where($start, $end);
    $missing = one("SELECT COUNT(*) as total FROM (
        SELECT o.client_id, o.date
        FROM orders o
        WHERE $where
        GROUP BY o.client_id, o.date
        HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
    ) x");

    $lab = one("SELECT COUNT(*) as total FROM (
        SELECT o.client_id, o.date
        FROM orders o
        WHERE $where
          AND o.type = 'laboratoire'
          AND NOT EXISTS (
              SELECT 1
              FROM orders c
              WHERE c.client_id = o.client_id
                AND c.date = o.date
                AND c.type = 'consultation'
                AND c.insured = 1
                AND c.deleted = 0
          )
        GROUP BY o.client_id, o.date
    ) x");

    $duplicate = one("SELECT COUNT(*) as total FROM (
        SELECT o.client_id, o.date, o.item
        FROM orders o
        WHERE $where AND o.type = 'med'
        GROUP BY o.client_id, o.date, o.item
        HAVING COUNT(*) > 1
    ) x");

    $voucher = one("SELECT COUNT(*) as total FROM (
        SELECT o.client_id, o.date
        FROM orders o
        WHERE $where AND (o.voucher_rssb IS NULL OR o.voucher_rssb = '' OR o.voucher_rssb = '0')
        GROUP BY o.client_id, o.date
    ) x");

    return [
        'missing_consultation' => (int)($missing['total'] ?? 0),
        'lab_without_consultation' => (int)($lab['total'] ?? 0),
        'duplicate_drugs' => (int)($duplicate['total'] ?? 0),
        'missing_voucher' => (int)($voucher['total'] ?? 0),
    ];
}

function cbhi_trend_rows($where) {
    return rows("SELECT
        DATE_FORMAT(o.date, '%Y-%m') as period,
        DATE_FORMAT(o.date, '%b %Y') as label,
        DATE_FORMAT(o.date, '%b %Y') as month_name,
        COALESCE(SUM(o.quantity * o.unityp), 0) as amount,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount,
        COALESCE(SUM(CASE WHEN " . voucher_condition() . " THEN o.quantity * o.unityp ELSE 0 END), 0) as submitted_amount,
        COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as claims,
        COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total_vouchers,
        COUNT(DISTINCT CASE WHEN " . voucher_condition() . " THEN CONCAT(o.client_id, '-', o.date) END) as submitted,
        COUNT(DISTINCT CASE WHEN " . voucher_condition() . " THEN CONCAT(o.client_id, '-', o.date) END) as submitted_vouchers,
        COUNT(DISTINCT CASE WHEN COALESCE(vn.ver_status, 0) != 0 THEN CONCAT(o.client_id, '-', o.date) END) as verified,
        COUNT(DISTINCT CASE WHEN COALESCE(vn.ver_status, 0) != 0 THEN CONCAT(o.client_id, '-', o.date) END) as verified_vouchers
        FROM orders o
        LEFT JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
        WHERE $where
        GROUP BY DATE_FORMAT(o.date, '%Y-%m'), DATE_FORMAT(o.date, '%b %Y')
        ORDER BY MIN(o.date) ASC");
}

function item_name_sql() {
    $joins = "LEFT JOIN acts a ON o.item = a.act_id AND o.type IN ('soins','consultation','laboratoire','hospitalisation')";
    $medExpr = "o.item";
    $consExpr = "o.item";

    if (table_exists('products')) {
        $field = column_exists('products', 'full_desc') ? 'full_desc' : (column_exists('products', 'prod_name') ? 'prod_name' : '');
        if ($field !== '') {
            $joins .= " LEFT JOIN products pr ON o.item = pr.prod_id AND o.type = 'med'";
            $medExpr = "pr.`$field`";
        }
    }

    if (table_exists('consommables')) {
        $field = column_exists('consommables', 'name_consommable') ? 'name_consommable' : (column_exists('consommables', 'name') ? 'name' : '');
        if ($field !== '') {
            $joins .= " LEFT JOIN consommables c ON o.item = c.id AND o.type = 'consommable'";
            $consExpr = "c.`$field`";
        }
    }

    $itemExpr = "CASE
        WHEN o.type IN ('soins','consultation','laboratoire','hospitalisation') THEN COALESCE(a.act, o.item)
        WHEN o.type = 'med' THEN COALESCE($medExpr, o.item)
        WHEN o.type = 'consommable' THEN COALESCE($consExpr, o.item)
        ELSE o.item
    END";

    return [$joins, $itemExpr];
}

function is_service_visit($clientId, $visitDate, $serviceId) {
    $clientId = esc($clientId);
    $visitDate = esc($visitDate);
    $serviceId = (int)$serviceId;

    $checks = [];
    if (table_exists('clientts') && column_exists('clientts', 'service_id')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM clientts c
            WHERE c.client_id = '$clientId'
              AND DATE(c.date) = '$visitDate'
              AND c.service_id = $serviceId
            LIMIT 1
        )";
    }
    if (table_exists('orders') && column_exists('orders', 'service')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM orders o
            WHERE o.client_id = '$clientId'
              AND DATE(o.date) = '$visitDate'
              AND o.service = $serviceId
              AND o.deleted = 0
            LIMIT 1
        )";
    }
    if (table_exists('orders') && column_exists('orders', 'service_id')) {
        $checks[] = "EXISTS (
            SELECT 1
            FROM orders o
            WHERE o.client_id = '$clientId'
              AND DATE(o.date) = '$visitDate'
              AND o.service_id = $serviceId
              AND o.deleted = 0
            LIMIT 1
        )";
    }

    if (!$checks) {
        return false;
    }

    $row = one('SELECT CASE WHEN ' . implode(' OR ', $checks) . ' THEN 1 ELSE 0 END AS is_service');
    return (int)($row['is_service'] ?? 0) === 1;
}

function claim_allowed_vital_labels() {
    return [
        'height' => 'Height',
        'poids' => 'Poids',
        'bmi' => 'BMI',
        'temperature' => 'Temperature',
        'systolic' => 'Systolic',
        'diastolic' => 'Diastolic'
    ];
}

function claim_vital_sort_order($key) {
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

function claim_vital_key($name) {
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

function claim_split_bp_value($value) {
    preg_match_all('/\d+(?:\.\d+)?/', (string)$value, $matches);
    if (count($matches[0]) < 2) {
        return [];
    }
    return [
        'systolic' => $matches[0][0],
        'diastolic' => $matches[0][1]
    ];
}

function claim_add_vital_row(&$vitals, $key, $row, $value = null, $allowEmpty = false) {
    $labels = claim_allowed_vital_labels();
    if (!isset($labels[$key])) {
        return;
    }

    $value = trim((string)($value ?? ($row['value'] ?? '')));
    if (isset($vitals[$key])) {
        if (($vitals[$key]['value'] ?? '') === '' && $value !== '') {
            $vitals[$key]['value'] = $value;
        }
        return;
    }

    if ($value === '' && !$allowEmpty) {
        return;
    }

    $vitals[$key] = array_merge($row, [
        'vital_name' => $labels[$key],
        'value' => $value
    ]);
}

function claim_sort_vital_rows($vitals) {
    $rows = [];
    foreach ($vitals as $key => $row) {
        $row['key'] = $key;
        $rows[] = $row;
    }
    usort($rows, function ($a, $b) {
        return claim_vital_sort_order($a['key']) <=> claim_vital_sort_order($b['key']);
    });
    foreach ($rows as &$row) {
        unset($row['key']);
    }
    unset($row);
    return $rows;
}

function claim_complete_vital_map($vitals) {
    foreach (claim_allowed_vital_labels() as $key => $label) {
        claim_add_vital_row($vitals, $key, ['vital_id' => '', 'vital_sign_id' => '', 'value' => ''], '', true);
    }
    return claim_sort_vital_rows($vitals);
}

function claim_vital_row_key($row) {
    return claim_vital_key($row['vital_name'] ?? $row['name'] ?? '');
}

function claim_merge_vital_rows($baseRows, $overlayRows) {
    $merged = [];
    foreach ($baseRows as $row) {
        $key = claim_vital_row_key($row);
        if ($key !== '') {
            $merged[$key] = $row;
        }
    }

    foreach ($overlayRows as $row) {
        $key = claim_vital_row_key($row);
        if ($key === '') {
            continue;
        }
        if (isset($merged[$key])) {
            $merged[$key]['value'] = $row['value'] ?? $merged[$key]['value'] ?? '';
            continue;
        }
        $merged[$key] = [
            'vital_id' => $row['vital_id'] ?? '',
            'vital_sign_id' => $row['vital_sign_id'] ?? '',
            'vital_name' => claim_allowed_vital_labels()[$key],
            'value' => $row['value'] ?? ''
        ];
    }

    return claim_complete_vital_map($merged);
}

function anc_vitals_rows($clientId, $visitDate) {
    if (!table_exists('anc_vitals')) {
        return [];
    }

    $clientId = esc($clientId);
    $visitDate = esc($visitDate);

    $join = '';
    $dateFilters = [];
    if (table_exists('anc_consultation') && column_exists('anc_vitals', 'consultation_id')) {
        $join = 'LEFT JOIN anc_consultation ac ON av.consultation_id = ac.anc_consultation_id';
        $dateFilters[] = "ac.visit_date = '$visitDate'";
    }
    if (column_exists('anc_vitals', 'created_at')) {
        $dateFilters[] = "DATE(av.created_at) = '$visitDate'";
    }
    if (!$dateFilters) {
        return [];
    }

    $baseSql = "FROM anc_vitals av
                $join
                WHERE av.patient_id = '$clientId'
                  AND (" . implode(' OR ', $dateFilters) . ")";

    $rows = rows("SELECT vital_name, value
        FROM (
          SELECT av.anc_vitals_id, 1 AS sort_order, 'Height' AS vital_name, CAST(av.height_cm AS CHAR) AS value $baseSql
          UNION ALL SELECT av.anc_vitals_id, 2, 'Poids', CAST(av.weight_kg AS CHAR) $baseSql
          UNION ALL SELECT av.anc_vitals_id, 3, 'BMI', CAST(av.bmi AS CHAR) $baseSql
          UNION ALL SELECT av.anc_vitals_id, 4, 'Temperature', CAST(av.temperature AS CHAR) $baseSql
          UNION ALL SELECT av.anc_vitals_id, 5, 'BP', av.bp $baseSql
        ) vitals
        WHERE value IS NOT NULL AND value <> ''
        ORDER BY anc_vitals_id DESC, sort_order");

    $vitals = [];
    foreach ($rows as $row) {
        $key = claim_vital_key($row['vital_name']);
        if ($key === 'bp') {
            foreach (claim_split_bp_value($row['value']) as $bpKey => $bpValue) {
                claim_add_vital_row($vitals, $bpKey, ['vital_id' => '', 'vital_sign_id' => ''], $bpValue);
            }
            continue;
        }
        claim_add_vital_row($vitals, $key, $row);
    }

    return claim_sort_vital_rows($vitals);
}

function standard_vital_rows($clientId, $visitDate) {
    if (!table_exists('vital') || !table_exists('vital_sign')) {
        return [];
    }

    $clientId = esc($clientId);
    $visitDate = esc($visitDate);

    $rows = rows("SELECT
            v.vital_id,
            v.vital_name,
            (
                SELECT vs.vital_sign_id
                FROM vital_sign vs
                WHERE vs.patient_id = '$clientId'
                  AND vs.date = '$visitDate'
                  AND vs.vital_id = v.vital_id
                ORDER BY vs.vital_sign_id DESC
                LIMIT 1
            ) AS vital_sign_id,
            (
                SELECT vs.value
                FROM vital_sign vs
                WHERE vs.patient_id = '$clientId'
                  AND vs.date = '$visitDate'
                  AND vs.vital_id = v.vital_id
                ORDER BY vs.vital_sign_id DESC
                LIMIT 1
            ) AS value
        FROM vital v
        WHERE v.vital_id <> 9
          AND v.vital_name NOT LIKE '%Complainte%'
          AND v.vital_name NOT LIKE '%Plainte%'
        ORDER BY v.vital_id");

    $vitals = [];
    $bpRows = [];
    foreach ($rows as $row) {
        $key = claim_vital_key($row['vital_name']);
        if ($key === 'bp') {
            $bpRows[] = $row;
            continue;
        }
        claim_add_vital_row($vitals, $key, $row, null, true);
    }

    foreach ($bpRows as $row) {
        foreach (claim_split_bp_value($row['value']) as $bpKey => $bpValue) {
            claim_add_vital_row($vitals, $bpKey, ['vital_id' => '', 'vital_sign_id' => ''], $bpValue);
        }
    }

    return claim_complete_vital_map($vitals);
}

ensure_cbhi_tables();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}
$action = $_GET['action'] ?? ($input['action'] ?? 'summary');

function cbhi_officer_allowed_api_actions() {
    return [
        'permissions',
        'summary',
        'claims',
        'report',
        'diagnostic_groups',
        'diagnostic_options',
        'claim_details',
        'invoice',
        'verify_claim',
        'bulk_verify',
        'save_item_details'
    ];
}

if ($action === 'permissions') {
    respond([
        'success' => true,
        'role' => cbhi_current_role(),
        'is_cbhi_officer' => cbhi_is_cbhi_officer(),
        'allowed_views' => cbhi_is_cbhi_officer()
            ? array_keys(cbhi_officer_allowed_menu_pages())
            : ['dashboard', 'verification', 'errors', 'reports', 'invoice', 'other']
    ]);
}

if (cbhi_is_cbhi_officer() && !in_array($action, cbhi_officer_allowed_api_actions(), true)) {
    fail_json('CBHI Officer may access Verification and Invoice only.', 403);
}

if ($action === 'trend') {
    $range = $_GET['range'] ?? '';
    if (in_array($range, ['3m', '6m', '12m'], true)) {
        $months = (int)rtrim($range, 'm');
        $start = esc(date('Y-m-d', strtotime("-$months months")));
        $end = esc(date('Y-m-d'));
    } else {
        [$start, $end] = date_range();
    }
    $where = cbhi_base_where($start, $end);
    respond([
        'success' => true,
        'range' => ['start_date' => $start, 'end_date' => $end],
        'trend' => cbhi_trend_rows($where)
    ]);
}

if ($action === 'summary') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);

    $summary = one("SELECT
        COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total_claims,
        COUNT(DISTINCT o.client_id) as total_patients,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount,
        COUNT(DISTINCT CASE WHEN " . voucher_condition() . " THEN CONCAT(o.client_id, '-', o.date) END) as submitted_claims,
        COALESCE(SUM(CASE WHEN " . voucher_condition() . " THEN o.quantity * o.unityp ELSE 0 END), 0) as submitted_amount
        FROM orders o
        WHERE $where");

    $statusRows = rows("SELECT status, COUNT(*) as total FROM (
        SELECT o.client_id, o.date, COALESCE(MAX(vn.ver_status), 0) as status
        FROM orders o
        LEFT JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
        WHERE $where
        GROUP BY o.client_id, o.date
    ) x GROUP BY status");

    $statusCounts = ['0' => 0, '1' => 0, '2' => 0, '3' => 0];
    foreach ($statusRows as $row) {
        $statusCounts[(string)(int)$row['status']] = (int)$row['total'];
    }

    $categories = rows("SELECT
        CASE
            WHEN o.type = 'consultation' THEN 'Consultations'
            WHEN o.type = 'laboratoire' THEN 'Laboratory'
            WHEN o.type = 'soins' THEN 'Procedures'
            WHEN o.type = 'hospitalisation' THEN 'Hospitalisation'
            WHEN o.type = 'ambulance' THEN 'Ambulance'
            WHEN o.type = 'med' THEN 'Medicine'
            WHEN o.type = 'consommable' THEN 'Consumables'
            WHEN o.type = 'TM' THEN 'Imaging'
            ELSE 'Other'
        END as label,
        o.type,
        COALESCE(SUM(o.quantity * o.unityp), 0) as amount,
        COUNT(*) as line_count
        FROM orders o
        WHERE $where
        GROUP BY label, o.type
        ORDER BY amount DESC");

    $trend = cbhi_trend_rows($where);

    $latestClaims = rows(claim_select_sql($where, '', '', 'MAX(o.time) DESC') . " LIMIT 8");
    foreach ($latestClaims as &$claim) {
        $claim['status_text'] = status_text($claim['ver_status']);
    }

    $errors = error_counts($start, $end);
    $notificationCount = one("SELECT COUNT(*) as total FROM cbhi_notifications WHERE COALESCE(is_read, 0) = 0");

    respond([
        'success' => true,
        'range' => ['start_date' => $start, 'end_date' => $end],
        'summary' => [
            'total_claims' => (int)($summary['total_claims'] ?? 0),
            'total_patients' => (int)($summary['total_patients'] ?? 0),
            'total_amount' => (float)($summary['total_amount'] ?? 0),
            'submitted_claims' => (int)($summary['submitted_claims'] ?? 0),
            'submitted_amount' => (float)($summary['submitted_amount'] ?? 0),
            'verified_claims' => ($statusCounts['1'] + $statusCounts['2'] + $statusCounts['3']),
            'status_counts' => $statusCounts,
            'errors' => $errors,
            'notification_count' => (int)($notificationCount['total'] ?? 0)
        ],
        'categories' => $categories,
        'trend' => $trend,
        'latest_claims' => $latestClaims
    ]);
}

if ($action === 'claims' || $action === 'report') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);
    $search = $_GET['search'] ?? '';
    $page = int_param('page', 1, 1, 100000);
    $perPage = int_param('per_page', $action === 'report' ? 500 : 25, 5, 500);
    $offset = ($page - 1) * $perPage;
    $status = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
    $submittedOnly = isset($_GET['submitted_only']) && $_GET['submitted_only'] !== '0';
    $submittedMode = $_GET['submitted_state'] ?? '';
    if (!in_array($submittedMode, ['submitted', 'unsubmitted'], true)) {
        $submittedMode = '';
    }
    $verifiedOnly = isset($_GET['verified_only']) && $_GET['verified_only'] !== '0';
    if ($verifiedOnly && $status === null) {
        $having = claim_having_sql(null, $submittedOnly, $submittedMode);
        $having = $having === '' ? 'HAVING ver_status != 0' : $having . ' AND ver_status != 0';
    } else {
        $having = claim_having_sql($status, $submittedOnly, $submittedMode);
    }

    $baseSql = claim_select_sql($where, $search, $having);
    $totalRow = one("SELECT COUNT(*) as total FROM ($baseSql) q");
    $claims = rows("$baseSql LIMIT $perPage OFFSET $offset");

    foreach ($claims as &$claim) {
        $claim['status_text'] = status_text($claim['ver_status']);
    }

    respond([
        'success' => true,
        'claims' => $claims,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => (int)($totalRow['total'] ?? 0),
            'pages' => (int)ceil(((int)($totalRow['total'] ?? 0)) / $perPage)
        ]
    ]);
}

if ($action === 'report_analytics') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);

    $revenue = one("SELECT
        COALESCE(SUM(CASE WHEN o.insured = 1 THEN o.quantity * o.unityp ELSE 0 END), 0) as cbhi_claims,
        COALESCE(SUM(CASE WHEN o.insured = 0 THEN o.quantity * o.unityp ELSE 0 END), 0) as private_revenue,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_revenue
        FROM orders o
        WHERE o.date BETWEEN '$start' AND '$end' AND o.deleted = 0");

    $daily = rows("SELECT
        o.date,
        COUNT(DISTINCT o.client_id) as daily_patients,
        COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as daily_claims,
        COALESCE(SUM(o.quantity * o.unityp), 0) as daily_amount,
        COUNT(DISTINCT CASE WHEN COALESCE(vn.ver_status, 0) = 1 THEN CONCAT(o.client_id, '-', o.date) END) as approved,
        COUNT(DISTINCT CASE WHEN COALESCE(vn.ver_status, 0) = 2 THEN CONCAT(o.client_id, '-', o.date) END) as rejected
        FROM orders o
        LEFT JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
        WHERE $where
        GROUP BY o.date
        ORDER BY o.date DESC");

    $categories = rows("SELECT
        o.type,
        CASE
            WHEN o.type = 'consultation' THEN 'Consultations'
            WHEN o.type = 'laboratoire' THEN 'Laboratory'
            WHEN o.type = 'soins' THEN 'Procedures'
            WHEN o.type = 'hospitalisation' THEN 'Hospitalisation'
            WHEN o.type = 'ambulance' THEN 'Ambulance'
            WHEN o.type = 'med' THEN 'Medicine'
            WHEN o.type = 'consommable' THEN 'Consumables'
            WHEN o.type = 'TM' THEN 'Medical Imaging'
            ELSE COALESCE(NULLIF(o.type, ''), 'Other')
        END as label,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount,
        COUNT(*) as item_count
        FROM orders o
        WHERE $where
        GROUP BY o.type, label
        ORDER BY total_amount DESC");

    $providers = rows("SELECT
        COALESCE(MAX(u.username), 'System User') as provider_name,
        COUNT(DISTINCT o.client_id) as patients_served,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount
        FROM orders o
        LEFT JOIN users u ON o.user = u.id
        WHERE $where
        GROUP BY o.user
        ORDER BY patients_served DESC, total_amount DESC
        LIMIT 10");

    $rejectionReasons = rows("SELECT
        COALESCE(NULLIF(vn.notes, ''), 'Unspecified') as rejection_reason,
        COUNT(*) as count
        FROM cbhi_verification_notes vn
        WHERE vn.ver_status = 2
          AND vn.visit_date BETWEEN '$start' AND '$end'
        GROUP BY rejection_reason
        ORDER BY count DESC
        LIMIT 10");

    $rejectedInvoices = rows("SELECT
        o.client_id,
        o.date,
        MAX(p.beneficiary) as beneficiary,
        MAX(p.insurance_code) as insurance_code,
        MAX(vn.notes) as rejection_reason,
        MAX(vn.voucher_rssb) as voucher_rssb,
        MAX(vn.verified_at) as rejected_at,
        MAX(vn.verified_by) as verified_by,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        JOIN cbhi_verification_notes vn ON o.client_id = vn.client_id AND o.date = vn.visit_date
        WHERE vn.ver_status = 2
          AND vn.visit_date BETWEEN '$start' AND '$end'
          AND o.insured = 1
          AND o.deleted = 0
        GROUP BY o.client_id, o.date
        ORDER BY MAX(vn.verified_at) DESC, o.date DESC
        LIMIT 50");

    respond([
        'success' => true,
        'range' => ['start_date' => $start, 'end_date' => $end],
        'revenue' => [
            'cbhi_claims' => (float)($revenue['cbhi_claims'] ?? 0),
            'private_revenue' => (float)($revenue['private_revenue'] ?? 0),
            'total_revenue' => (float)($revenue['total_revenue'] ?? 0)
        ],
        'daily' => $daily,
        'categories' => $categories,
        'providers' => $providers,
        'rejection_reasons' => $rejectionReasons,
        'rejected_invoices' => $rejectedInvoices
    ]);
}

if ($action === 'diagnostic_groups') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);
    $search = $_GET['search'] ?? '';
    $status = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
    $limit = int_param('limit', 500, 25, 1500);
    $having = claim_having_sql($status, true);

    if (!table_exists('diag_client') || !table_exists('diags')) {
        respond([
            'success' => true,
            'groups' => [],
            'total_claims' => 0,
            'warning' => 'Diagnostics tables are not available.'
        ]);
    }

    $claims = rows(claim_select_sql($where, $search, $having) . " LIMIT $limit");
    $groups = [];
    foreach ($claims as $claim) {
        $clientId = esc($claim['client_id'] ?? '');
        $visitDate = esc($claim['date'] ?? '');
        $diagRows = rows("SELECT d.french
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = '$clientId' AND dc.date = '$visitDate'
            ORDER BY d.french");
        $labels = [];
        foreach ($diagRows as $diag) {
            if (($diag['french'] ?? '') !== '') {
                $labels[] = $diag['french'];
            }
        }
        sort($labels, SORT_NATURAL | SORT_FLAG_CASE);
        $key = count($labels) ? implode(', ', $labels) : 'No Diagnostics';
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'diagnostics' => $key,
                'clients' => [],
                'total_amount' => 0,
                'count' => 0
            ];
        }
        $claim['status_text'] = status_text($claim['ver_status']);
        $groups[$key]['clients'][] = $claim;
        $groups[$key]['total_amount'] += (float)($claim['total_amount'] ?? 0);
        $groups[$key]['count']++;
    }

    $groupList = array_values($groups);
    usort($groupList, function ($a, $b) {
        if ($a['count'] === $b['count']) {
            return $b['total_amount'] <=> $a['total_amount'];
        }
        return $b['count'] <=> $a['count'];
    });

    respond([
        'success' => true,
        'groups' => $groupList,
        'total_claims' => count($claims)
    ]);
}

if ($action === 'diagnostic_options') {
    if (!table_exists('diags')) {
        respond(['success' => true, 'diagnostics' => []]);
    }

    $diagnostics = rows("SELECT id, french
        FROM diags
        WHERE french IS NOT NULL AND TRIM(french) <> ''
        ORDER BY french ASC");

    respond([
        'success' => true,
        'diagnostics' => $diagnostics
    ]);
}

if ($action === 'claim_details') {
    $clientId = esc($_GET['client_id'] ?? '');
    $visitDate = valid_date_or($_GET['visit_date'] ?? '', '');
    if ($clientId === '' || $visitDate === '') {
        fail_json('Client ID and visit date are required');
    }
    $visitDate = esc($visitDate);

    $patient = one("SELECT *
        FROM patients
        WHERE patient_id = '$clientId'
        LIMIT 1");

    [$joins, $itemExpr] = item_name_sql();
    $orderIdExpr = column_exists('orders', 'id') ? 'o.id' : (column_exists('orders', 'order_id') ? 'o.order_id' : '0');
    $orders = rows("SELECT
            $orderIdExpr as order_id,
            o.client_id,
            o.date,
            o.time,
            o.type,
            o.item,
            $itemExpr as item_name,
            o.quantity,
            o.unityp,
            (o.quantity * o.unityp) as billed_amount,
            o.voucher_rssb
        FROM orders o
        $joins
        WHERE o.client_id = '$clientId'
          AND o.date = '$visitDate'
          AND o.deleted = 0
          AND o.insured = 1
        ORDER BY o.time");

    $verification = one("SELECT * FROM cbhi_verification_notes
        WHERE client_id = '$clientId' AND visit_date = '$visitDate'
        LIMIT 1");
    if ($verification) {
        $verification['status_text'] = status_text($verification['ver_status'] ?? 0);
    }

    $itemDetails = [];
    $itemRows = rows("SELECT * FROM cbhi_verification_item_details
        WHERE client_id = '$clientId' AND visit_date = '$visitDate'");
    foreach ($itemRows as $row) {
        $itemDetails[(string)$row['order_id']] = $row;
    }

    $diagnostics = [];
    if (table_exists('diag_client') && table_exists('diags')) {
        $diagDeletedFilter = column_exists('diag_client', 'deleted') ? " AND COALESCE(dc.deleted, 0) = 0" : "";
        $diagnostics = rows("SELECT dc.id AS diag_client_id, dc.diag_id, d.french
            FROM diag_client dc
            JOIN diags d ON dc.diag_id = d.id
            WHERE dc.client_id = '$clientId' AND dc.date = '$visitDate'$diagDeletedFilter");
    }

    $labResults = [];
    if (table_exists('lab_results') && table_exists('acts')) {
        $labResults = rows("SELECT DISTINCT
                a.act,
                CASE
                    WHEN lr.pos_neg_result = 1 THEN 'Positive'
                    WHEN lr.pos_neg_result = 3 THEN 'Negative'
                    WHEN lr.comment IS NOT NULL AND lr.comment != '' THEN lr.comment
                    ELSE '-'
                END as result
            FROM orders o
            LEFT JOIN acts a ON o.item = a.act_id
            LEFT JOIN lab_results lr ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.type = 'laboratoire'
              AND o.client_id = '$clientId'
              AND o.date = '$visitDate'
              AND o.deleted = 0");
    }

    $plaints = [];
    if (table_exists('vital_sign') && table_exists('plaintes')) {
        $plaints = rows("SELECT DISTINCT vs.vital_sign_id, p.id AS plainte_id, p.plainte
            FROM vital_sign vs
            JOIN plaintes p ON vs.value = p.id
            WHERE vs.vital_id = 9
              AND vs.patient_id = '$clientId'
              AND vs.date = '$visitDate'");
    }

    $vitals = standard_vital_rows($clientId, $visitDate);
    if (is_service_visit($clientId, $visitDate, 2)) {
        $ancVitals = anc_vitals_rows($clientId, $visitDate);
        if ($ancVitals) {
            $vitals = claim_merge_vital_rows($vitals, $ancVitals);
        }
    }
    if (!$vitals) {
        $vitals = claim_complete_vital_map([]);
    }

    $explanations = [];
    if (table_exists('cbhi_explanations')) {
        $explanations = rows("SELECT explanation, submitted_by, submitted_at
            FROM cbhi_explanations
            WHERE client_id = '$clientId' AND visit_date = '$visitDate'
            ORDER BY submitted_at DESC");
    }

    $errors = [];
    $hasConsult = one("SELECT COUNT(*) as total FROM orders
        WHERE client_id = '$clientId' AND date = '$visitDate' AND type = 'consultation' AND deleted = 0");
    if ((int)($hasConsult['total'] ?? 0) === 0) {
        $errors[] = 'Missing consultation';
    }
    if (table_exists('lab_results') && table_exists('acts')) {
        $missingLabResults = rows("SELECT DISTINCT o.item
            FROM orders o
            LEFT JOIN lab_results lr ON lr.exam_id = o.item AND lr.client_id = o.client_id
            WHERE o.client_id = '$clientId'
              AND o.date = '$visitDate'
              AND o.type = 'laboratoire'
              AND o.deleted = 0
              AND (lr.exam_id IS NULL OR (lr.pos_neg_result IS NULL AND (lr.comment IS NULL OR lr.comment = '')))");
        if (count($missingLabResults) > 0) {
            $errors[] = 'Lab Without Results';
        }
    }
    $dupes = rows("SELECT item, COUNT(*) as total FROM orders
        WHERE client_id = '$clientId' AND date = '$visitDate' AND type = 'med' AND deleted = 0
        GROUP BY item HAVING COUNT(*) > 1");
    if (count($dupes) > 0) {
        $errors[] = 'Duplicate medicines';
    }

    respond([
        'success' => true,
        'patient' => $patient,
        'orders' => $orders,
        'verification' => $verification,
        'item_details' => $itemDetails,
        'can_edit_clinical_details' => cbhi_can_edit_clinical_details(),
        'diagnostics' => $diagnostics,
        'lab_results' => $labResults,
        'plaints' => $plaints,
        'vitals' => $vitals,
        'explanations' => $explanations,
        'errors' => $errors
    ]);
}

if ($action === 'errors') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);
    $limit = int_param('limit', 50, 5, 200);
    $counts = error_counts($start, $end);

    $missing = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, SUM(o.quantity * o.unityp) as total_amount
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        WHERE $where
        GROUP BY o.client_id, o.date
        HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
        ORDER BY o.date DESC
        LIMIT $limit");

    $lab = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, SUM(o.quantity * o.unityp) as total_amount
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        WHERE $where
          AND o.type = 'laboratoire'
          AND NOT EXISTS (
              SELECT 1
              FROM orders c
              WHERE c.client_id = o.client_id
                AND c.date = o.date
                AND c.type = 'consultation'
                AND c.insured = 1
                AND c.deleted = 0
          )
        GROUP BY o.client_id, o.date
        ORDER BY o.date DESC
        LIMIT $limit");

    $duplicate = rows("SELECT o.client_id, o.date, o.item, MAX(p.beneficiary) as beneficiary, COUNT(*) as duplicate_count, SUM(o.quantity * o.unityp) as total_amount
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        WHERE $where AND o.type = 'med'
        GROUP BY o.client_id, o.date, o.item
        HAVING COUNT(*) > 1
        ORDER BY o.date DESC
        LIMIT $limit");

    $voucher = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, SUM(o.quantity * o.unityp) as total_amount
        FROM orders o
        JOIN patients p ON o.client_id = p.patient_id
        WHERE $where AND (o.voucher_rssb IS NULL OR o.voucher_rssb = '' OR o.voucher_rssb = '0')
        GROUP BY o.client_id, o.date
        ORDER BY o.date DESC
        LIMIT $limit");

    respond([
        'success' => true,
        'counts' => $counts,
        'lists' => [
            'missing_consultation' => $missing,
            'lab_without_consultation' => $lab,
            'duplicate_drugs' => $duplicate,
            'missing_voucher' => $voucher
        ]
    ]);
}

if ($action === 'affected_clients') {
    [$start, $end] = date_range();
    $where = cbhi_base_where($start, $end);
    $limit = int_param('limit', 100, 5, 300);
    $errorType = $_GET['error_type'] ?? '';
    if ($errorType === 'lab_without_request' || $errorType === 'lab_without_consult') {
        $errorType = 'lab_without_consultation';
    }

    if ($errorType === 'missing_consultation') {
        $affected = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, MAX(o.voucher_rssb) as voucher_rssb
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE $where
            GROUP BY o.client_id, o.date
            HAVING SUM(CASE WHEN o.type = 'consultation' THEN 1 ELSE 0 END) = 0
            ORDER BY o.date DESC
            LIMIT $limit");
    } elseif ($errorType === 'lab_without_consultation') {
        $affected = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, MAX(o.voucher_rssb) as voucher_rssb
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE $where
              AND o.type = 'laboratoire'
              AND NOT EXISTS (
                  SELECT 1
                  FROM orders c
                  WHERE c.client_id = o.client_id
                    AND c.date = o.date
                    AND c.type = 'consultation'
                    AND c.insured = 1
                    AND c.deleted = 0
              )
            GROUP BY o.client_id, o.date
            ORDER BY o.date DESC
            LIMIT $limit");
    } elseif ($errorType === 'duplicate_drugs') {
        $affected = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, MAX(o.voucher_rssb) as voucher_rssb
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE $where AND o.type = 'med'
            GROUP BY o.client_id, o.date, o.item
            HAVING COUNT(*) > 1
            ORDER BY o.date DESC
            LIMIT $limit");
    } elseif ($errorType === 'missing_voucher') {
        $affected = rows("SELECT o.client_id, o.date, MAX(p.beneficiary) as beneficiary, MAX(p.insurance_code) as insurance_code, MAX(o.voucher_rssb) as voucher_rssb
            FROM orders o
            JOIN patients p ON o.client_id = p.patient_id
            WHERE $where AND (o.voucher_rssb IS NULL OR o.voucher_rssb = '' OR o.voucher_rssb = '0')
            GROUP BY o.client_id, o.date
            ORDER BY o.date DESC
            LIMIT $limit");
    } else {
        $affected = [];
    }

    respond([
        'success' => true,
        'error_type' => $errorType,
        'affected_clients' => $affected
    ]);
}

if ($action === 'notifications') {
    $notifications = rows("SELECT * FROM cbhi_notifications
        WHERE COALESCE(is_read, 0) = 0
        ORDER BY created_at DESC
        LIMIT 20");
    respond(['success' => true, 'notifications' => $notifications]);
}

if ($action === 'invoice') {
    [$start, $end] = date_range();
    $invoice = cbhi_invoice_data($link, $start, $end);
    $invoice['success'] = true;
    respond($invoice);
}

if ($action === 'other_insurance') {
    [$start, $end] = date_range();
    $insuranceId = int_param('insurance_id', 0, 0, 1000000);
    $insurances = table_exists('insurances')
        ? rows("SELECT id, insurance FROM insurances ORDER BY insurance ASC")
        : [];
    $selectedInsurance = 'All Insurances';
    foreach ($insurances as $insurance) {
        if ((int)($insurance['id'] ?? 0) === $insuranceId) {
            $selectedInsurance = $insurance['insurance'] ?? $selectedInsurance;
            break;
        }
    }
    $patientJoin = $insuranceId > 0 ? "JOIN patients p ON o.client_id = p.patient_id" : "";
    $insuranceFilter = $insuranceId > 0 ? "AND p.insurance_id = $insuranceId" : "";

    $summary = one("SELECT
        COUNT(DISTINCT o.client_id) as total_patients,
        COUNT(DISTINCT CONCAT(o.client_id, '-', o.date)) as total_claims,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount
        FROM orders o
        $patientJoin
        WHERE o.date BETWEEN '$start' AND '$end'
          AND o.deleted = 0
          AND o.insured = 0
          $insuranceFilter");
    $revenue = one("SELECT
        COALESCE(SUM(CASE WHEN o.insured = 1 THEN o.quantity * o.unityp ELSE 0 END), 0) as cbhi_claims,
        COALESCE(SUM(CASE WHEN o.insured = 0 THEN o.quantity * o.unityp ELSE 0 END), 0) as all_other_revenue,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_revenue
        FROM orders o
        WHERE o.date BETWEEN '$start' AND '$end' AND o.deleted = 0");
    $daily = rows("SELECT o.date, COUNT(DISTINCT o.client_id) as patients, COALESCE(SUM(o.quantity * o.unityp), 0) as amount
        FROM orders o
        $patientJoin
        WHERE o.date BETWEEN '$start' AND '$end'
          AND o.deleted = 0
          AND o.insured = 0
          $insuranceFilter
        GROUP BY o.date
        ORDER BY o.date DESC
        LIMIT 60");
    $categories = rows("SELECT
        o.type,
        CASE
            WHEN o.type = 'consultation' THEN 'Consultations'
            WHEN o.type = 'laboratoire' THEN 'Laboratory'
            WHEN o.type = 'soins' THEN 'Procedures'
            WHEN o.type = 'hospitalisation' THEN 'Hospitalisation'
            WHEN o.type = 'ambulance' THEN 'Ambulance'
            WHEN o.type = 'med' THEN 'Medicine'
            WHEN o.type = 'consommable' THEN 'Consumables'
            WHEN o.type = 'TM' THEN 'Medical Imaging'
            ELSE COALESCE(NULLIF(o.type, ''), 'Other')
        END as label,
        COALESCE(SUM(o.quantity * o.unityp), 0) as amount,
        COUNT(*) as item_count
        FROM orders o
        $patientJoin
        WHERE o.date BETWEEN '$start' AND '$end'
          AND o.deleted = 0
          AND o.insured = 0
          $insuranceFilter
        GROUP BY o.type, label
        ORDER BY amount DESC");
    $topServices = rows("SELECT
        COALESCE(NULLIF(CAST(o.service AS CHAR), ''), 'N/A') as service,
        COALESCE(SUM(o.quantity * o.unityp), 0) as total_amount,
        COUNT(*) as count
        FROM orders o
        $patientJoin
        WHERE o.date BETWEEN '$start' AND '$end'
          AND o.deleted = 0
          AND o.insured = 0
          $insuranceFilter
        GROUP BY o.service
        ORDER BY total_amount DESC
        LIMIT 10");
    respond([
        'success' => true,
        'range' => ['start_date' => $start, 'end_date' => $end],
        'selected_insurance_id' => $insuranceId,
        'selected_insurance_name' => $selectedInsurance,
        'insurances' => $insurances,
        'summary' => [
            'total_patients' => (int)($summary['total_patients'] ?? 0),
            'total_claims' => (int)($summary['total_claims'] ?? 0),
            'total_amount' => (float)($summary['total_amount'] ?? 0)
        ],
        'revenue' => [
            'cbhi_claims' => (float)($revenue['cbhi_claims'] ?? 0),
            'all_other_revenue' => (float)($revenue['all_other_revenue'] ?? 0),
            'selected_revenue' => (float)($summary['total_amount'] ?? 0),
            'total_revenue' => (float)($revenue['total_revenue'] ?? 0)
        ],
        'daily' => $daily,
        'categories' => $categories,
        'top_services' => $topServices
    ]);
}

if ($method === 'POST' && $action === 'save_clinical_details') {
    save_clinical_details($input);
}

if ($method === 'POST' && $action === 'verify_claim') {
    $clientId = esc($input['client_id'] ?? '');
    $visitDate = valid_date_or($input['visit_date'] ?? '', '');
    $status = (int)($input['status'] ?? 0);
    $note = esc(cbhi_verification_note_for_status($status, $input['note'] ?? ''));
    $voucher = esc($input['voucher_rssb'] ?? '');
    if ($clientId === '' || $visitDate === '') {
        fail_json('Client ID and visit date are required');
    }
    if (!in_array($status, [0, 1, 2, 3], true)) {
        fail_json('Invalid verification status');
    }
    $visitDate = esc($visitDate);
    $sql = "INSERT INTO cbhi_verification_notes
        (client_id, visit_date, ver_status, notes, voucher_rssb, verified_by, verified_at)
        VALUES ('$clientId', '$visitDate', $status, '$note', '$voucher', '$user', NOW())
        ON DUPLICATE KEY UPDATE
            ver_status = VALUES(ver_status),
            notes = VALUES(notes),
            voucher_rssb = VALUES(voucher_rssb),
            verified_by = VALUES(verified_by),
            verified_at = VALUES(verified_at)";
    if (!mysqli_query($link, $sql)) {
        fail_json(mysqli_error($link), 500);
    }
    respond(['success' => true, 'status_text' => status_text($status)]);
}

if ($method === 'POST' && $action === 'bulk_verify') {
    $claims = $input['claims'] ?? [];
    $status = (int)($input['status'] ?? 0);
    $note = esc(cbhi_verification_note_for_status($status, $input['note'] ?? ''));
    if (!is_array($claims) || count($claims) === 0) {
        fail_json('No claims selected');
    }
    if (!in_array($status, [0, 1, 2, 3], true)) {
        fail_json('Invalid verification status');
    }
    $saved = 0;
    foreach ($claims as $claim) {
        $clientId = esc($claim['client_id'] ?? '');
        $visitDate = valid_date_or($claim['visit_date'] ?? '', '');
        if ($clientId === '' || $visitDate === '') {
            continue;
        }
        $visitDate = esc($visitDate);
        $sql = "INSERT INTO cbhi_verification_notes
            (client_id, visit_date, ver_status, notes, verified_by, verified_at)
            VALUES ('$clientId', '$visitDate', $status, '$note', '$user', NOW())
            ON DUPLICATE KEY UPDATE
                ver_status = VALUES(ver_status),
                notes = VALUES(notes),
                verified_by = VALUES(verified_by),
                verified_at = VALUES(verified_at)";
        if (mysqli_query($link, $sql)) {
            $saved++;
        }
    }
    respond(['success' => true, 'saved' => $saved, 'status_text' => status_text($status)]);
}

if ($method === 'POST' && $action === 'save_item_details') {
    $clientId = esc($input['client_id'] ?? '');
    $visitDate = valid_date_or($input['visit_date'] ?? '', '');
    $items = $input['items'] ?? [];
    if ($clientId === '' || $visitDate === '' || !is_array($items)) {
        fail_json('Client ID, visit date, and items are required');
    }
    $visitDate = esc($visitDate);
    $saved = 0;
    foreach ($items as $item) {
        $orderId = (int)($item['order_id'] ?? 0);
        $itemName = esc($item['item_name'] ?? '');
        $unitPrice = (float)($item['unit_price'] ?? 0);
        $quantity = (float)($item['quantity'] ?? 0);
        $deductionAmount = (float)($item['deduction_amount'] ?? 0);
        $approvedAmount = (float)($item['approved_amount'] ?? 0);
        $itemAction = esc($item['action'] ?? '');
        $status = esc($item['status'] ?? '');
        $duplicateAmount = (float)($item['duplicate_amount'] ?? 0);
        $rejectionReason = esc($item['rejection_reason'] ?? '');
        if ($orderId <= 0 || $itemName === '') {
            continue;
        }
        $sql = "INSERT INTO cbhi_verification_item_details
            (client_id, visit_date, order_id, item_name, unit_price, quantity, deduction_amount, approved_amount, action, status, duplicate_amount, rejection_reason, verified_by, verified_at)
            VALUES ('$clientId', '$visitDate', $orderId, '$itemName', $unitPrice, $quantity, $deductionAmount, $approvedAmount, '$itemAction', '$status', $duplicateAmount, '$rejectionReason', '$user', NOW())
            ON DUPLICATE KEY UPDATE
                item_name = VALUES(item_name),
                unit_price = VALUES(unit_price),
                quantity = VALUES(quantity),
                deduction_amount = VALUES(deduction_amount),
                approved_amount = VALUES(approved_amount),
                action = VALUES(action),
                status = VALUES(status),
                duplicate_amount = VALUES(duplicate_amount),
                rejection_reason = VALUES(rejection_reason),
                verified_by = VALUES(verified_by),
                verified_at = VALUES(verified_at)";
        if (mysqli_query($link, $sql)) {
            $saved++;
        }
    }
    respond(['success' => true, 'saved' => $saved]);
}

if ($method === 'POST' && $action === 'mark_notification_read') {
    $id = (int)($input['id'] ?? 0);
    if ($id <= 0) {
        fail_json('Notification ID is required');
    }
    if (!mysqli_query($link, "UPDATE cbhi_notifications SET is_read = 1 WHERE id = $id")) {
        fail_json(mysqli_error($link), 500);
    }
    respond(['success' => true]);
}

if ($method === 'POST' && $action === 'submit_explanation') {
    $clientId = esc($input['client_id'] ?? '');
    $visitDate = valid_date_or($input['visit_date'] ?? ($input['date'] ?? ''), '');
    $explanation = esc($input['explanation'] ?? '');
    if ($clientId === '' || $visitDate === '' || $explanation === '') {
        fail_json('Client ID, visit date, and explanation are required');
    }
    $visitDate = esc($visitDate);
    $sql = "INSERT INTO cbhi_explanations (client_id, visit_date, explanation, submitted_by)
        VALUES ('$clientId', '$visitDate', '$explanation', '$user')";
    if (!mysqli_query($link, $sql)) {
        fail_json(mysqli_error($link), 500);
    }
    respond(['success' => true]);
}

fail_json('Unknown action', 404);
