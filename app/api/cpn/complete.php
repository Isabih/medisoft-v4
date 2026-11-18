<?php
header('Content-Type: application/json');
ini_set('display_errors', 0); 
error_reporting(E_ALL);

// Handle PHP errors as JSON
set_exception_handler(function ($e) {
    echo json_encode(["success" => false, "message" => "❌ Exception: " . $e->getMessage()]);
    exit;
});
set_error_handler(function ($severity, $message, $file, $line) {
    echo json_encode(["success" => false, "message" => "❌ Error: $message"]);
    exit;
});

session_start();
require_once __DIR__ . '../../../link2.php';

$database = new Database();
$dbh = $database->connect();

$clientId  = $_GET['client_id'] ?? null;
$serviceId = $_GET['service_id'] ?? null;
$date      = $_GET['date'] ?? date('Y-m-d');

if (!$clientId || !$serviceId) {
    echo json_encode(["success" => false, "message" => "😏 Missing client/service/date"]);
    exit;
}

try {
    $stmt = $dbh->prepare("
        UPDATE clientts
        SET token_end = NOW()
        WHERE mouvement_id = (
            SELECT m.mouvement_id
            FROM clientts m
            WHERE m.client_id = :client_id 
              AND m.service_id = :service_id 
              AND m.date = :date
              AND m.token_end IS NULL
            ORDER BY m.mouvement_id DESC
            LIMIT 1
        )
    ");

    $stmt->execute([
        ':client_id'  => $clientId,
        ':service_id' => $serviceId,
        ':date'       => $date
    ]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(["success" => true, "message" => "✅ Token end updated successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => "❌ No unfinished record found."]);
    }

} catch (PDOException $e) {
    echo json_encode(["success" => false, "message" => "😠 DB Error: " . $e->getMessage()]);
}
?>
 