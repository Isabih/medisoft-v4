<?php
header('Content-Type: application/json');
require_once '../../../link2.php'; 

$database = new Database();
$dbh = $database->connect();

$client_id = $_GET['client_id'] ?? '';

if (!$client_id) {
    echo json_encode(['success' => false, 'message' => 'Missing client_id']);
    exit;
}

try {
    $stmt = $dbh->prepare("SELECT contact, risk, pofa, urinary, updated_at 
                           FROM cpns
                           WHERE client_id = ? 
                           ORDER BY updated_at DESC");
    $stmt->execute([$client_id]);
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $data]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
