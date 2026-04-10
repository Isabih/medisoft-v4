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

    // ----------------- DELETE -----------------
    if ($action === 'delete' && $id) {
        $stmt = $db->prepare("DELETE FROM postpartum WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
        exit;
    }

    // ----------------- FIELDS -----------------
    $fields = [
        'done_on',
        'heart_rate',
        'temperature',
        'breast',
        'respiratory_rate',
        'paleur_conjoctive',
        'pertes',
        'obervation'
    ];

    // ----------------- VALIDATION (all required) -----------------
    $missing = [];
    foreach ($fields as $f) {
        if (!isset($data[$f]) || trim($data[$f]) === '') {
            $missing[] = $f;
        }
    }

    if (!empty($missing)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Please fill all required fields: ' . implode(', ', $missing)
        ]);
        exit;
    }

    // ----------------- PREPARE QUERY -----------------
    $set = [];
    $params = [];
    foreach ($fields as $f) {
        $set[] = "$f = :$f";
        $params[":$f"] = trim($data[$f]);
    }

    if ($id) {
        $params[':id'] = $id;
        $params[':patient_id'] = $patient_id;

        $sql = "UPDATE postpartum 
                SET " . implode(',', $set) . " 
                WHERE id = :id AND patient_id = :patient_id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'Updated successfully']);
        exit;
    }

    // ----------------- INSERT -----------------
    $params[':patient_id'] = $patient_id;
    $params[':user_id'] = $user_id;

    $columns = implode(',', array_map(fn($k) => ltrim($k, ':'), array_keys($params)));
    $placeholders = implode(',', array_keys($params));

    $sql = "INSERT INTO postpartum ($columns) VALUES ($placeholders)";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $newId = $db->lastInsertId();

    echo json_encode(['status' => 'success', 'id' => $newId, 'message' => 'Inserted successfully']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}