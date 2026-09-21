<?php
require __DIR__ . '/../api_auth_guard.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);
require __DIR__ . '/../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) throw new Exception('Invalid JSON input');

    $action = $input['action'] ?? null;
    if (!$action) throw new Exception('Invalid or missing action');

    $db = (new Database())->connect();
    if (!$db) throw new Exception('Database connection failed');

    $data = $input['data'] ?? [];
    $patient_id = $data['patient_id'] ?? null;
    $user_id = $data['user_id'] ?? ($_SESSION['user_id'] ?? 1); // fallback for now

    if (!$patient_id) throw new Exception('Missing patient_id');
    if (!$user_id) throw new Exception('Missing user_id');

    $fields = [
        'date_time_delivery', 'names', 'patient_name', 'sex', 'state_newborn',
        'condition_birth', 'death_within_30', 'apgar_1', 'apgar_5', 'apgar_10',
        'outcome_newborn', 'skin_after_birth', 'cry_birth', 'resuscitation_action',
        'resuscitation_cry_5', 'head_circumference', 'height', 'weight',
        'congenital_malformation', 'specification_malformation', 'cleft_palate',
        'breast_fed_1hour', 'vit_k_delivery', 'observation_24'
    ];

    if ($action === 'save_new_record') {
        $columns = ['patient_id', 'user_id'];
        $placeholders = [':patient_id', ':user_id'];
        $values = [
            ':patient_id' => $patient_id,
            ':user_id' => $user_id
        ];

        foreach ($fields as $field) {
            $columns[] = $field;
            $placeholders[] = ':' . $field;
            $values[':' . $field] = $data[$field] ?? null;
        }

        $sql = "INSERT INTO newborn_details (" . implode(',', $columns) . ")
                VALUES (" . implode(',', $placeholders) . ")";
        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        echo json_encode(['status' => 'success', 'message' => 'Record saved', 'id' => $db->lastInsertId()]);
    }

    elseif ($action === 'update_record') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception('Missing record id');

        $setParts = [];
        $values = [':id' => $id, ':user_id' => $user_id];

        foreach ($fields as $field) {
            $setParts[] = "$field = :$field";
            $values[':' . $field] = $data[$field] ?? null;
        }

        // Include user_id update if desired
        $setParts[] = "user_id = :user_id";

        $sql = "UPDATE newborn_details SET " . implode(',', $setParts) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        echo json_encode(['status' => 'success', 'message' => 'Record updated', 'id' => $id]);
    }

    else {
        throw new Exception('Unknown action');
    }

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
