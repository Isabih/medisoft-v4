<?php
require_once  __DIR__ . '/../../link2.php'; // adjust path

$database = new Database();
$db = $database->connect();
$client = $_GET['client'] ?? null;
$date = $_GET['date'] ?? date('Y-m-d');

if ($client) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM signatures WHERE client_id = ? AND date = ?");
    $stmt->execute([$client, $date]);
    $exists = $stmt->fetchColumn();

    echo $exists > 0 ? 'exists' : 'missing';
} else {
    echo 'missing';
}
