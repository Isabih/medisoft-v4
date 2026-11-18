<?php
require __DIR__ . '/../../api_auth_guard.php';
require __DIR__ . '/../../link2.php';

try {
    $db = (new Database())->connect();

    $id = intval($_POST['id'] ?? 0);
    if (!$id) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid ID']);
        exit;
    }

    $stmt = $db->prepare("DELETE FROM anc_general_info WHERE id = :id");
    $stmt->execute([':id' => $id]);

    echo json_encode(['status' => 'ok', 'message' => 'Record deleted']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}