<?php
session_start();
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';  // DB connection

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

    // --- Handle conditional rupture fields ---
    // If membranes are not ruptured, set related fields to NULL
    if (($data['state_mebrane'] ?? '') !== '2') {  // '2' = Ruptured
        $data['date_time_membrane'] = null;
        $data['quantity_amniotic'] = null;
        $data['colour_amniotic'] = null;
        $data['odor_amniotic'] = null;
    }

    // --- Prepare parameters safely (null if not set or empty) ---
    $fields = [
        'sfh',
        'fhr',
        'contraction_sec',
        'contraction_min',
        'state_mebrane',
        'date_time_membrane',
        'quantity_amniotic',
        'colour_amniotic',
        'odor_amniotic',
        'inspection',
        'sub_public_angle',
        'cervical_position',
        'head_descent',
        'cervical_consistancy',
        'cervical_dilatation',
        'feotus_presentation',
        'specify_feotus_presentation',
        'molding',
        'sacral_promontary',
        'Coccygeal_mobility'
    ];

    $params = [
        ':patient_id' => $patient_id,
        ':user_id' => $user_id
    ];

    foreach ($fields as $field) {
        $params[":$field"] = isset($data[$field]) && $data[$field] !== '' ? $data[$field] : null;
    }

    // --- Insert Query ---
    // --- If editing, perform UPDATE ---
    if (!empty($input['id'])) {
        $params[':id'] = intval($input['id']);

        // Remove :patient_id because it's not in the UPDATE query
        unset($params[':patient_id']);

        $stmt = $db->prepare("
        UPDATE gynecology SET
            sfh = :sfh,
            fhr = :fhr,
            contraction_sec = :contraction_sec,
            contraction_min = :contraction_min,
            state_mebrane = :state_mebrane,
            date_time_membrane = :date_time_membrane,
            quantity_amniotic = :quantity_amniotic,
            colour_amniotic = :colour_amniotic,
            odor_amniotic = :odor_amniotic,
            inspection = :inspection,
            sub_public_angle = :sub_public_angle,
            cervical_position = :cervical_position,
            head_descent = :head_descent,
            cervical_consistancy = :cervical_consistancy,
            cervical_dilatation = :cervical_dilatation,
            feotus_presentation = :feotus_presentation,
            specify_feotus_presentation = :specify_feotus_presentation,
            molding = :molding,
            sacral_promontary = :sacral_promontary,
            Coccygeal_mobility = :Coccygeal_mobility,
            user_id = :user_id
        WHERE id = :id
    ");
        $stmt->execute($params);
        echo json_encode(['status' => 'success', 'message' => 'Record updated successfully']);
        exit;
    }


    // --- Otherwise, INSERT new record ---
    $stmt = $db->prepare("
    INSERT INTO gynecology (
        patient_id, sfh, fhr, contraction_sec, contraction_min,
        state_mebrane, date_time_membrane, quantity_amniotic,
        colour_amniotic, odor_amniotic, inspection, sub_public_angle,
        cervical_position, head_descent, cervical_consistancy, cervical_dilatation,
        feotus_presentation, specify_feotus_presentation, molding,
        sacral_promontary, Coccygeal_mobility, user_id
    ) VALUES (
        :patient_id, :sfh, :fhr, :contraction_sec, :contraction_min,
        :state_mebrane, :date_time_membrane, :quantity_amniotic,
        :colour_amniotic, :odor_amniotic, :inspection, :sub_public_angle,
        :cervical_position, :head_descent, :cervical_consistancy, :cervical_dilatation,
        :feotus_presentation, :specify_feotus_presentation, :molding,
        :sacral_promontary, :Coccygeal_mobility, :user_id
    )
");
    $stmt->execute($params);
    $newId = $db->lastInsertId();
    echo json_encode(['status' => 'success', 'message' => 'Record inserted successfully', 'id' => $newId]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>