<?php
header("Content-Type: application/json");

$host = "localhost";
<<<<<<< HEAD
$dbname = "gihogwe";
$user = "root";
$password = "";
=======
$dbname = "gihogwenew";
$user = "root";
$password = "raymond1";
>>>>>>> 7ba9b1ff395a95a6f8cf8b9a8e4c8f17f82bcc87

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