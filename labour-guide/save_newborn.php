<?php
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
    if (!$action) throw new Exception('Missing action');

    $db = (new Database())->connect();
    if (!$db) throw new Exception('Database connection failed');

    if ($action === 'save_new_record') {
        $patient_id = $input['patient_id'] ?? null;
        $data = $input['data'] ?? [];

        if (!$patient_id) throw new Exception('Missing patient_id');

        $fields = [
            'names', 'sex', 'state_newborn', 'height', 'weight',
            'apgar_1', 'apgar_5', 'apgar_10', 'outcome_newborn', 'skin_after_birth',
            'resuscitation_action', 'resuscitation_cry_5', 'congenital_malformation',
            'specification_malformation', 'cleft_palate', 'breast_fed_1hour',
            'vit_k_delivery', 'observation_24', 'cry_birth', 'condition_birth', 'death_within_30'
        ];

        $placeholders = [];
        $values = [':patient_id' => $patient_id];

        foreach ($fields as $field) {
            $placeholders[$field] = ':' . $field;
            $values[':' . $field] = $data[$field] ?? null; // allow nulls
        }

        $sql = "INSERT INTO newborn_details (patient_id, " . implode(',', $fields) . ")
                VALUES (:patient_id, " . implode(',', $placeholders) . ")";
        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        echo json_encode(['status' => 'success', 'message' => 'Record saved']);

    } elseif ($action === 'update_record') {
        $id = $input['id'] ?? null;
        $data = $input['data'] ?? [];
        if (!$id) throw new Exception('Missing record id');

        $fields = [
            'names', 'sex', 'state_newborn', 'height', 'weight',
            'apgar_1', 'apgar_5', 'apgar_10', 'outcome_newborn', 'skin_after_birth',
            'resuscitation_action', 'resuscitation_cry_5', 'congenital_malformation',
            'specification_malformation', 'cleft_palate', 'breast_fed_1hour',
            'vit_k_delivery', 'observation_24', 'cry_birth', 'condition_birth', 'death_within_30'
        ];

        $setParts = [];
        $values = [':id' => $id];

        foreach ($fields as $field) {
            $setParts[] = "$field = :$field";
            $values[':' . $field] = $data[$field] ?? null;
        }

        $sql = "UPDATE newborn_details SET " . implode(',', $setParts) . " WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($values);

        echo json_encode(['status' => 'success', 'message' => 'Record updated']);

    } elseif ($action === 'delete_record') {
        $id = $input['id'] ?? null;
        if (!$id) throw new Exception('Missing record id');

        $stmt = $db->prepare("DELETE FROM newborn_details WHERE id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['status' => 'success', 'message' => 'Record deleted']);

    } else {
        throw new Exception('Unknown action');
    }

} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
