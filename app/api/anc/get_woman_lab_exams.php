<?php
// app/api/anc/get_woman_lab_exams.php
require_once __DIR__ . '/../../../link2.php';
$db = new Database();
$conn = $db->connect();

if (!isset($_GET['patient_id'])) {
    echo json_encode(["error" => "Missing patient_id"]);
    exit;
}

$patient_id = (int)$_GET['patient_id'];
$date = isset($_GET['date']) ? trim($_GET['date']) : '';

$sql = "SELECT distinct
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
WHERE 
    o.client_id = ?
    AND o.service = 2
    AND o.type = 'laboratoire'
    AND o.deleted = 0
";

if ($date !== '') {
    $sql .= " AND DATE(o.date) = ? ";
}

$sql .= " ORDER BY o.date DESC ";

$stmt = $conn->prepare($sql);
if ($date !== '') {
    $stmt->execute([$patient_id, $date]);
} else {
    $stmt->execute([$patient_id]);
}

$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as &$r) {
    if (isset($r['pos_neg_result'])) {
        switch ((int)$r['pos_neg_result']) {
            case 1:
                $r['result_text'] = "Positive";
                break;
            case 2:
                $r['result_text'] = $r['comment'] ?: "Positive (no comment)";
                break;
            case 3:
                $r['result_text'] = "Negative";
                break;
            case 4:
                $r['result_text'] = "Not Done";
                break;
            default:
                $r['result_text'] = "Unknown";
        }
    } else {
        // Not yet in lab_results
        $r['result_text'] = "Pending";
    }
}

echo json_encode($rows);