<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$client_id = $data['client_id'] ?? null;
$tm_item = $data['tm_item'] ?? null;
$date = $data['date'] ?? null;

if (!$client_id || !$tm_item || !$date) {
    echo json_encode(['error' => 'Missing parameters']);
    exit;
}

require_once '../../link2.php';  

$stmt = $link->prepare("SELECT COUNT(*) as cnt FROM orders WHERE client_id = ? AND item = ? AND date = ? AND deleted = 0");

if (!$stmt) {
    echo json_encode(['error' => 'Prepare failed: ' . $link->error]);
    exit;
}

$stmt->bind_param("iss", $client_id, $tm_item, $date);
$stmt->execute();
$result = $stmt->get_result();

if ($result) {
    $row = $result->fetch_assoc();
    $count = $row['cnt'];
    echo json_encode(['exists' => $count > 0]);
} else {
    echo json_encode(['error' => 'Query failed']);
}

// $stmt->close();
