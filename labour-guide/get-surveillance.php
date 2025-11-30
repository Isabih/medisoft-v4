<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

$id = intval($_GET['id'] ?? 0);
$patient_id = intval($_GET['patient_id'] ?? 0);

try {
    $db = (new Database())->connect();

    if ($id) {
        // Fetch single record for editing
        $stmt = $db->prepare("SELECT * FROM surveillance WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($record) {
            echo json_encode($record);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Record not found']);
        }
        exit;
    }

    if ($patient_id) {
        // Fetch all records for a patient
        $stmt = $db->prepare("SELECT * FROM surveillance WHERE patient_id = :pid ORDER BY id DESC");
        $stmt->execute([':pid' => $patient_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows]);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
