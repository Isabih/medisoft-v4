<?php
header("Content-Type: application/json");

require_once '../config/database.php'; // Make sure the path is correct

$database = new Database();
$pdo = $database->connect();

try {
    $query = "SELECT id, service FROM services";
    $stmt = $pdo->query($query);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $services]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
