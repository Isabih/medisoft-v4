<?php
require_once '../config/database.php'; // Ensure correct path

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
        // ✅ Check if client already has the same service on the same date
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM clientts WHERE client_id = ? AND service_id = ? AND date = ?");
        $stmt->execute([$client_id, $service_id, $date]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            echo json_encode(["status" => "error", "message" => "Client already has this service today"]);
            exit;
        }

        // ✅ Find the last token for this client on the given date
        $stmt = $pdo->prepare("SELECT MAX(token) FROM clientts WHERE client_id = ? AND date = ?");
        $stmt->execute([$client_id, $date]);
        $lastToken = $stmt->fetchColumn();

        // ✅ Assign token (start at 1 if none exists)
        $token = $lastToken ? $lastToken + 1 : 1;

        // ✅ Insert new service record
        $stmt = $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (?, ?, ?, ?, NOW(), ?)");
        
        if ($stmt->execute([$client_id, $service_id, $token, $date, $user_id])) {
            echo json_encode(["status" => "success", "message" => "Service added", "token" => $token]);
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
