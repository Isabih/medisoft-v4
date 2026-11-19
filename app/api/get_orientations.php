<?php
header("Content-Type: application/json");

require_once  __DIR__ . '/../../link2.php'; // Ensure the correct path

// Initialize database connection
$database = new Database();
$pdo = $database->connect();

if (!$pdo) {
  echo json_encode(["status" => "error", "message" => "Database connection error"]);
  exit;
}

try {
  $query = "SELECT id, orientation FROM orientation_services";
  $stmt = $pdo->prepare($query);
  $stmt->execute();
  $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode(["status" => "success", "data" => $services], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
