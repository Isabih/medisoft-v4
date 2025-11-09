<?php
require __DIR__ . '/../link2.php';
header('Content-Type: application/json');

try {
    $patient_id = intval($_GET['patient_id'] ?? 0);
    if (!$patient_id) {
        echo json_encode(['status' => 'error', 'message' => 'Missing patient_id']);
        exit;
    }

    $db = (new Database())->connect();
    if (!$db) throw new Exception('Database connection failed');

    $stmt = $db->prepare("
        SELECT 
            id,
            date_time_delivery,
            names AS newborn_names,
            sex AS newborn_sex,
            state_newborn AS newborn_state,
            height AS newborn_height_cm,
            weight AS newborn_weight_kg,
            apgar_1, apgar_5, apgar_10,
            outcome_newborn,
            skin_after_birth,
            resuscitation_action,
            resuscitation_cry_5,
            congenital_malformation,
            specification_malformation,
            cleft_palate,
            breast_fed_1hour,
            vit_k_delivery,
            observation_24,
            cry_birth,
            condition_birth,
            death_within_30
        FROM newborn_details
        WHERE patient_id = ?
        ORDER BY id ASC
    ");

    $stmt->execute([$patient_id]);
    $newborns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $newborns]);

} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
