<?php
session_start();
require_once __DIR__ . '../../link2.php'; // adjust if needed

$database = new Database();
$dbh = $database->connect();

// Get values from URL
$clientId  = $_GET['client_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null;
$date      = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$serviceId) {
    echo json_encode(["success" => false, "message" => "❌ Missing client/service/date"]);
    exit;
}

try {
    // update token_end for that client, service, date
    $stmt = $dbh->prepare("
        UPDATE clientts
        SET token_end = NOW()
        WHERE client_id = :client_id AND service_id = :service_id AND date = :date
        ORDER BY mouvement_id DESC
        LIMIT 1
    ");

    $stmt->execute([
        ':client_id'  => $clientId,
        ':service_id' => $serviceId,
        ':date'       => $date
    ]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => true, "message" => "✅ Token end updated successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => "❌ No matching record found."]);
    }

} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "❌ DB Error: " . $e->getMessage()]);
}
