<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
        exit;
    }

    $db = (new Database())->connect();
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $data = $input['data'] ?? [];
    $patient_id = intval($input['patient_id'] ?? 0);
    $record_id = intval($input['id'] ?? 0);
    $user_id = $_SESSION['user_id'] ?? 0;

    if (!$user_id) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        exit;
    }

    if ($action === 'save_new_record') {
        // INSERT NEW RECORD
        $fields = [
            'patient_id' => $patient_id,
            'date_time_delivery' => $data['date_time_delivery'] ?? null,
            'names' => $data['names'] ?? null,
            'patient_name' => $data['patient_name'] ?? null,
            'sex' => $data['sex'] ?? null,
            'state_newborn' => $data['state_newborn'] ?? null,
            'condition_birth' => $data['condition_birth'] ?? null,
            'death_within_30' => $data['death_within_30min'] ?? null,
            'apgar_1' => $data['apgar_1'] ?? null,
            'apgar_5' => $data['apgar_5'] ?? null,
            'apgar_10' => $data['apgar_10'] ?? null,
            'outcome_newborn' => $data['outcome_newborn'] ?? null,
            'skin_after_birth' => $data['skin_after_birth'] ?? null,
            'cry_birth' => $data['cry_birth'] ?? null,
            'resuscitation_action' => $data['resuscitation_action'] ?? null,
            'resuscitation_cry_5' => $data['resuscitation_cry_5'] ?? null,
            'head_circumference' => $data['head_circumference'] ?? null,
            'height' => $data['height'] ?? null,
            'weight' => $data['weight'] ?? null,
            'congenital_malformation' => $data['congenital_malformation'] ?? null,
            'specification_malformation' => $data['specification_malformation'] ?? null,
            'cleft_palate' => $data['cleft_palate'] ?? null,
            'breast_fed_1hour' => $data['breast_fed_1hour'] ?? null,
            'vit_k_delivery' => $data['vit_k_delivery'] ?? null,
            'observation_24' => $data['observation_24'] ?? null,
            'user_id' => $user_id
        ];

        // convert empty strings to null
        foreach ($fields as $key => $value) {
            if ($value === '')
                $fields[$key] = null;
        }

        // optionally cast numeric fields
        $intFields = ['sex', 'state_newborn', 'condition_birth', 'death_within_30', 'apgar_1', 'apgar_5', 'apgar_10', 'resuscitation_action', 'resuscitation_cry_5', 'skin_after_birth', 'cry_birth', 'height', 'weight', 'congenital_malformation', 'cleft_palate', 'breast_fed_1hour', 'vit_k_delivery', 'observation_24'];
        foreach ($intFields as $f) {
            if (isset($fields[$f]) && $fields[$f] !== null)
                $fields[$f] = (int) $fields[$f];
        }

        $columns = implode(',', array_keys($fields));
        $placeholders = ':' . implode(',:', array_keys($fields));
        $sql = "INSERT INTO newborn_details ($columns, created_at) VALUES ($placeholders, NOW())";
        $stmt = $db->prepare($sql);
        $stmt->execute($fields);

        echo json_encode(['status' => 'success', 'message' => 'Record added']);
        exit;
    }

    if ($action === 'update_record' && $record_id) {
        // UPDATE RECORD
        unset($data['id'], $data['patient_id']);
        $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['id'] = $record_id;
        $sql = "UPDATE newborn_details SET $set WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($data);

        echo json_encode(['status' => 'success', 'message' => 'Record updated']);
        exit;
    }

    if ($action === 'delete_record' && $record_id) {
        // DELETE RECORD
        $stmt = $db->prepare("DELETE FROM newborn_details WHERE id = ?");
        $stmt->execute([$record_id]);
        echo json_encode(['status' => 'success', 'message' => 'Record deleted']);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
