<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET");

require_once __DIR__ . '/../link.php';

if (!$link) {
    echo json_encode(["error" => "Database connection failed"]);
    exit;
}

// Check if table exists
$tableCheck = $link->query("SHOW TABLES LIKE 'wced_screening'");
if ($tableCheck->num_rows == 0) {
    echo json_encode(["error" => "Database table 'wced_screening' is missing. Please contact administrator."]);
    exit;
}

// HANDLE POST (SAVE DATA)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!$data) {
        echo json_encode(["error" => "No data provided"]);
        exit;
    }

    $stmt = $link->prepare("INSERT INTO wced_screening 
    (patient_id, patient_name, age, hiv_status, screening_type, hpv_result, via_result, breast_exam, breast_findings, treatment, referral, referral_reason, next_visit)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        echo json_encode(["error" => "Prepare failed: " . $link->error]);
        exit;
    }

    $hpvResult = $data['hpvResult'] ?? 'N/A';
    $viaResult = $data['viaResult'] ?? 'N/A';
    $breastFindings = $data['breastFindings'] ?? '';
    $nextVisit = $data['nextVisit'] ?: null;

    $stmt->bind_param(
        "ssissssssssss",
        $data['patientId'],
        $data['patientName'],
        $data['age'],
        $data['hivStatus'],
        $data['screeningType'],
        $hpvResult,
        $viaResult,
        $data['breastExam'],
        $breastFindings,
        $data['treatment'],
        $data['referral'],
        $data['referralReason'],
        $nextVisit
    );

    if ($stmt->execute()) {
        echo json_encode(["message" => "Saved successfully", "id" => $stmt->insert_id]);
    } else {
        echo json_encode(["error" => $stmt->error]);
    }
}

// HANDLE GET (FETCH DATA FOR DASHBOARD)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT * FROM wced_screening ORDER BY created_at DESC";
    
    if (isset($_GET['from']) && isset($_GET['to'])) {
        $from = mysqli_real_escape_string($link, $_GET['from']);
        $to = mysqli_real_escape_string($link, $_GET['to']);
        $sql = "SELECT * FROM wced_screening WHERE created_at BETWEEN '$from 00:00:00' AND '$to 23:59:59' ORDER BY created_at DESC";
    }

    $result = $link->query($sql);
    $data = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
    }

    echo json_encode($data);
}
?>
