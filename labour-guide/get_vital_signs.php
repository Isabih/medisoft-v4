<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../link2.php';

try {
    // Your actual DB connection method (same as newborn_details example)
    $db = (new Database())->connect();

    if (!isset($_GET['pid'])) {
        throw new Exception("Missing patient ID");
    }

    $patient_id = $_GET['pid'];

    $query = "
        SELECT vital_id, value
        FROM vital_sign
        WHERE patient_id = :pid
          AND date = CURDATE()
          AND service = 5
    ";

    $stmt = $db->prepare($query);
    $stmt->execute([':pid' => $patient_id]);
    $vitals = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Default values
    $height = $weight = $systolic = $diastolic = $heart_rate = $case = "";


    foreach ($vitals as $row) {
        switch ($row['vital_id']) {
            case 2:
                $height = $row['value'];
                break;
            case 3:
                $weight = $row['value'];
                break;
            case 11:
                $diastolic = $row['value'];
                break;
            case 12:
                $systolic = $row['value'];
                break;
            case 8:
                $case = $row['value'];
                break;
            case 30:
                $heart_rate = $row['value'];
                break;
                // Add other vitals as needed
        }
    }

    echo json_encode([
        'success'    => true,
        'height'     => $height,
        'weight'     => $weight,
        'systolic'   => $systolic,
        'diastolic'  => $diastolic,
        'heart_rate' => $heart_rate,
        'case'       => $case  // add the case value
    ]);
} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}