<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

$result = [];

/* =========================
   1️⃣  Get Height (vital_id = 2)
========================= */
$sqlHeight = "
    SELECT value 
    FROM vital_sign
    WHERE patient_id = :pid 
    AND vital_id = 2
    LIMIT 1
";

$stmtHeight = $conn->prepare($sqlHeight);
$stmtHeight->execute([':pid' => $patient_id]);
$height = $stmtHeight->fetch(PDO::FETCH_ASSOC);

if ($height) {
    $result[2] = $height['value']; // Always key = 2
}

/* =========================
   TODAY VITALS
========================= */
$sqlToday = "
    SELECT vital_id, value
    FROM vital_sign
    WHERE patient_id = :pid
    AND vital_id IN (3,4,5,9,11,12,20,27,28,29,30,31,32,33,34)
    AND DATE(created_at) = CURDATE()
    ORDER BY created_at DESC
";

$stmtToday = $conn->prepare($sqlToday);
$stmtToday->execute([':pid' => $patient_id]);
$rows = $stmtToday->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    if (!isset($result[$row['vital_id']])) {
        $result[$row['vital_id']] = $row['value'];
    }
}

// 
/* =========================
   2️⃣  Get Today Online Vitals
========================= */
$sqlOnline = "
    SELECT vital_name, vital_value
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
    AND DATE(measurement_time) = CURDATE()
";

$stmtOnline = $conn->prepare($sqlOnline);
$stmtOnline->execute([':pid' => $patient_id]);
$onlineVitals = $stmtOnline->fetchAll(PDO::FETCH_ASSOC);

foreach ($onlineVitals as $row) {
    $result[$row['vital_name']] = $row['vital_value'];
}


/* =========================
   3️⃣  Return JSON
========================= */
echo json_encode([
    "status" => "success",
    "data" => $result
]);
