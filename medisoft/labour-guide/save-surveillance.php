<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

$user_id = $_SESSION['user_id'] ?? 0;
if (!$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

// Decode incoming JSON
$input = json_decode(file_get_contents('php://input'), true);
$patient_id = intval($input['patient_id'] ?? 0);
$data = $input['data'] ?? [];

if (!$patient_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing patient_id']);
    exit;
}

try {
    $db = (new Database())->connect();

    // If membranes not ruptured, clear related fields
    if (($data['state_membrane'] ?? '') != '1') { // 1 = ruptured
        $data['date_time_membrane'] = null;
        $data['quanttity_amniotic'] = null;
        $data['color_amniotic'] = null;
        $data['odor_amniotic'] = null;
    }

    // Prepare params safely (null if empty)
    $fields = [
        'done_on',
        'bp_diastolic',
        'bp_systolic',
        'temperature',
        'heart_rate',
        'fhr',
        'state_membrane',
        'date_time_membrane',
        'quanttity_amniotic',
        'color_amniotic',
        'odor_amniotic',
        'molding',
        'cervical_duratation',
        'head_descent',
        'duration_sec',
        'duration_min',
        'observation'
    ];

    $params = [
        ':patient_id' => $patient_id,
        ':user_id' => $user_id
    ];

    foreach ($fields as $f) {
        $params[":$f"] = isset($data[$f]) && $data[$f] !== '' ? $data[$f] : null;
    }

    // Update if ID provided
    if (!empty($input['id'])) {
        // Update existing record
        $params = []; // reset and only include needed params

        foreach ($fields as $f) {
            $params[":$f"] = isset($data[$f]) && $data[$f] !== '' ? $data[$f] : null;
        }

        $params[':user_id'] = $user_id;
        $params[':id'] = intval($input['id']);

        $stmt = $db->prepare("
        UPDATE surveillance SET
            done_on = :done_on,
            bp_diastolic = :bp_diastolic,
            bp_systolic = :bp_systolic,
            temperature = :temperature,
            heart_rate = :heart_rate,
            fhr = :fhr,
            state_membrane = :state_membrane,
            date_time_membrane = :date_time_membrane,
            quanttity_amniotic = :quanttity_amniotic,
            color_amniotic = :color_amniotic,
            odor_amniotic = :odor_amniotic,
            molding = :molding,
            cervical_duratation = :cervical_duratation,
            head_descent = :head_descent,
            duration_sec = :duration_sec,
            duration_min = :duration_min,
            observation = :observation,
            user_id = :user_id
        WHERE id = :id
    ");
        $stmt->execute($params);
        echo json_encode(['status' => 'success', 'message' => 'Record updated successfully']);
        exit;
    }


    // Insert new record
    $stmt = $db->prepare("
        INSERT INTO surveillance (
            patient_id, done_on, bp_diastolic, bp_systolic, temperature, heart_rate, fhr,
            state_membrane, date_time_membrane, quanttity_amniotic, color_amniotic, odor_amniotic,
            molding, cervical_duratation, head_descent, duration_sec, duration_min, observation, user_id
        ) VALUES (
            :patient_id, :done_on, :bp_diastolic, :bp_systolic, :temperature, :heart_rate, :fhr,
            :state_membrane, :date_time_membrane, :quanttity_amniotic, :color_amniotic, :odor_amniotic,
            :molding, :cervical_duratation, :head_descent, :duration_sec, :duration_min, :observation, :user_id
        )
    ");
    $stmt->execute($params);
    $newId = $db->lastInsertId();

    echo json_encode(['status' => 'success', 'message' => 'Record inserted successfully', 'id' => $newId]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>