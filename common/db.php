<?php
$dsn = "mysql:host=127.0.0.1;dbname=rukumberi_new;charset=utf8mb4";
$user = "rootr";
$pass = "";

$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try { $pdo = new PDO($dsn, $user, $pass, $options); }
catch (PDOException $ex) {
  http_response_code(500);
  echo json_encode(["error" => "DB connection failed"]);
  exit;
}