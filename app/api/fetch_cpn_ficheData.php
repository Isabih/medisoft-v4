<?php
require_once(__DIR__ . '/../../link2.php');
header("Content-Type: application/json");

try {
    $db = new Database();
    $conn = $db->connect(); // PDO connection
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Database connection failed", "details" => $e->getMessage()]);
    exit;
}

// Get client_id from URL (e.g. ?client_id=123)
$client_id = isset($_GET['client_id']) ? $_GET['client_id'] : null;
if (!$client_id) {
    http_response_code(400);
    echo json_encode(["error" => "Missing client_id parameter"]);
    exit;
}

try {
    // 1. Fetch address info
    $sql1 = "SELECT hospital, hc FROM address";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->execute();
    $addressData = $stmt1->fetchAll(PDO::FETCH_ASSOC);

    // 2. Fetch patient info by client_id
    $sql2 = "SELECT beneficiary, age, village, cellule, sector, district, tel 
             FROM patients 
             WHERE patient_id = :client_id 
             LIMIT 1";

    $stmt2 = $conn->prepare($sql2);
    $stmt2->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt2->execute();
    $patientData = $stmt2->fetch(PDO::FETCH_ASSOC);

    // Combine results
    $response = [
        "address" => $addressData,
        "patient" => $patientData ?: null  // Return null if not found
    ];

    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Query failed", "details" => $e->getMessage()]);
}
?>
