<?php
header("Content-Type: application/json");

$host = "localhost";
$dbname = "gihogwenew";
$user = "root";
$password = "raymond1";

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
  ]);

  $query = "SELECT id, service FROM services";
  $stmt = $pdo->query($query);
  $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

  echo json_encode(["status" => "success", "data" => $services]);
} catch (PDOException $e) {
  echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
