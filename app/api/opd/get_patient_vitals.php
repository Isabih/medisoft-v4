<?php
header("Content-Type: application/json");
include_once "../../../link2.php";

$db = new Database();
$conn = $db->connect();

$patient_id = $_GET['patient_id'] ?? null;

if (!$patient_id) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing patient_id"
    ]);
    exit;
}

/*
  We fetch:
  - Height (vital_id = 2) from vital_sign
  - Online vitals from vital_sign_online
*/

$sql = "SELECT vital_id, value
    FROM (
        SELECT vital_id, value, created_at
        FROM vital_sign
        WHERE patient_id = :pid AND vital_id IN (1, 2, 3, 4, 5, 9, 28, 29, 30, 31)

        UNION ALL

        SELECT vital_name, vital_value, created_at
        FROM vital_sign_online
        WHERE patient_id = :pid
          AND vital_name IN (
    'Heart Rate',
    'Respiration Rate',
    'PRQ',
    'Stress Level',
    'Mean R-R Interval',
    'HRV',
    'Blood Pressure'
)
    ) t
    ORDER BY created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute([':pid' => $patient_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Keep latest value per vital_id
$result = [];
foreach ($rows as $row) {
    if (!isset($result[$row['vital_id']])) {
        $result[$row['vital_id']] = $row['value'];
    }
}

echo json_encode([
    "status" => "success",
    "data" => $result
]);