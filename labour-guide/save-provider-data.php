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
$patient_id = intval($input['patient_id'] ?? 0);
$id = intval($input['id'] ?? 0);
$action = $input['action'] ?? '';
$data = $input['data'] ?? [];

try {
    $db = (new Database())->connect();

    // DELETE
    if ($action === 'delete' && $id) {
        $stmt = $db->prepare("DELETE FROM delivery_provider WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
        exit;
    }

    // Prepare fields for insert/update
    $fields = [ 'provider_name', 'provider_title'];
    $set = [];
    $params = [];
    foreach ($fields as $f) {
        if (isset($data[$f])) {
            $set[] = "$f = :$f";
            $params[":$f"] = $data[$f];
        }
    }

    if ($id) {
        // UPDATE existing row
        $params[':id'] = $id;
        $params[':patient_id'] = $patient_id;
        $sql = "UPDATE delivery_provider SET " . implode(',', $set) . " WHERE id = :id AND patient_id = :patient_id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'Updated']);
    } else {
        // INSERT new row
        $fields[] = 'patient_id';
        $fields[] = 'user_id';
        $params[':patient_id'] = $patient_id;
        $params[':user_id'] = $user_id;

        $allFields = array_keys($params);
        $columns = implode(',', array_map(fn($f) => ltrim($f, ':'), $allFields));
        $placeholders = implode(',', $allFields);

        $sql = "INSERT INTO delivery_provider ($columns) VALUES ($placeholders)";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $newId = $db->lastInsertId();
        echo json_encode(['status' => 'success', 'id' => $newId, 'message' => 'Inserted']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
