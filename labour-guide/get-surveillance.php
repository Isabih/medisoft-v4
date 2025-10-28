<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$db = (new Database())->connect();

if (!empty($_GET['id'])) {
    // Get single record for edit
    $id = intval($_GET['id']);
    $stmt = $db->prepare("SELECT * FROM surveillance WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($row ?: []);
    exit;
}

$patient_id = intval($_GET['patient_id'] ?? 0);
if (!$patient_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing patient_id']);
    exit;
}

$stmt = $db->prepare("SELECT * FROM surveillance WHERE patient_id = :pid ORDER BY id DESC");
$stmt->execute([':pid' => $patient_id]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode(['status' => 'success', 'data' => $data]);
?>
