<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = intval($input['id'] ?? 0);

if (!$id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing record ID']);
    exit;
}

try {
    $db = (new Database())->connect();

    // Optional: check ownership or patient match before deleting for security
    $stmt = $db->prepare("DELETE FROM gynecology WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode(['status' => 'success', 'message' => 'Record deleted successfully']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
