<?php
require_once '../config/database.php'; // Make sure the path is correct

// Initialize database connection
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
    echo json_encode(["status" => "error", "message" => "Database connection error"]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? null;
    $service_id = $_POST['service_id'] ?? null;
    $date = $_POST['date'] ?? null;
    $user_id = 1; // Replace with session user ID if needed

    if (!$client_id || !$service_id || !$date) {
        echo json_encode(["status" => "error", "message" => "Missing data"]);
        exit;
    }

    try {
        // Prepare and execute insert query
        $stmt = $pdo->prepare("INSERT INTO clientts (client_id, service_id, date, token, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
        $token = rand(1000, 9999); // Generate a random token

        if ($stmt->execute([$client_id, $service_id, $date, $token, $user_id])) {
            echo json_encode(["status" => "success", "message" => "Service added"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Database insert failed"]);
        }
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
}
?>
