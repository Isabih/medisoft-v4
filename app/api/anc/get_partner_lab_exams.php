<?php
// app/api/anc/get_partner_lab_exams.php
require_once __DIR__ . '/../../../link2.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

$db = new Database();
$conn = $db->connect();

// Check partner_id
if (!isset($_GET['partner_id'])) {
    echo json_encode(["error" => "Missing partner_id"]);
    exit;
}

$partner_id = (int)$_GET['partner_id'];

// Optional date filter (YYYY-MM-DD)
$date = isset($_GET['date']) ? trim($_GET['date']) : '';
if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(["error" => "Invalid date format. Use YYYY-MM-DD"]);
    exit;
}

// Base SQL
$sql = "SELECT 
    o.order_id,
    a.act_id,
    a.act AS act_name,
    a.rhic AS act_code,
    o.date,
    l.pos_neg_result,
    l.comment
FROM orders o
INNER JOIN acts a ON a.act_id = o.item
LEFT JOIN lab_results l 
    ON l.exam_id = o.item 
    AND l.client_id = o.client_id
WHERE o.client_id = ?
  AND o.service = 2
  AND o.type = 'laboratoire'
  AND o.deleted = 0";

// Add date filter if provided
$params = [$partner_id];
if ($date !== '') {
    $sql .= " AND DATE(o.date) = ? ";
    $params[] = $date;
}

$sql .= " ORDER BY o.date DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Map result codes to text
    foreach ($rows as &$r) {
        if (isset($r['pos_neg_result'])) {
            switch ($r['pos_neg_result']) {
                case 1:
                    $r['result_text'] = "Positive";
                    break;
                case 2:
                    $r['result_text'] = $r['comment'] ?: "Positive (no comment)";
                    break;
                case 3:
                    $r['result_text'] = "Negative" . ($r['comment'] ? " ({$r['comment']})" : "");
                    break;
                case 4:
                    $r['result_text'] = "Not Done";
                    break;
                default:
                    $r['result_text'] = "Unknown";
            }
        } else {
            $r['result_text'] = "Pending";
        }
    }

    echo json_encode($rows);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database error: " . $e->getMessage()]);
}