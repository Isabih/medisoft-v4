<?php
// header('Content-Type: application/json');
require_once  __DIR__ . '/../../link2.php'; // Make sure the path is correct

// Initialize PDO connection
$database = new Database();
$pdo = $database->connect();

$stmt = $pdo->query("SELECT MAX(receipt_id) AS last_id FROM receipts");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$lastId = $row['last_id'] ?? 0;
$no = $lastId + 1;
