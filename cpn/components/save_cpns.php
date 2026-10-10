<?php
header('Content-Type: application/json');
require __DIR__ . '/../../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
        exit;
    }

    $db = (new Database())->connect();

    $allowed = [
        'client_id',
        'surgical_history',
        'gyne_history',
        'current_meds',
        'current_meds_list',
        'diabetes_history',
        'current_diabetes_med',
        'specified_diabetes_med',
        'current_hypertension',
        'current_hypertension_med',
        'specified_hypertension_med',
        'history_lung_disease',
        'medical_allergies',
        'history_kidney_problems',
        'alcohol_consumption',
        'diagnosed_mental_illness',
        'heart_disease_history',
        'clarified_heart_disease',
        'tabacco_use',
        'preg_location',
        'fetal_heart',
        'fhr_value',
        'fetuses',
        'placenta_location',
        'crl',
        'gestational_age',
        'edd',
        'preg_location_2',
        'fetal_heart_2',
        'fhr_value_2',
        'fetuses_2',
        'fetal_weight',
        'placenta_location_2',
        'afi',
        'presentation',
        'gestational_age_2',
        'edd_2',
        'r1_contacts',
        'r1_iron',
        'r1_mebendazole',
        'r1_td',
        'r1_calcium',
        'r1_mosquito',
        'r1_urinary',
        'r1_rdv',
        'r1_provider',
        'r1_signature',
        'rpr',
        'hiv',
        'cytomegalovirus',
        'rubella',
        'hepatitis_b',
        'hepatitis_c',
        'toxoplasmosis',
        'urine_protein',
        'random_glucose',
        'asat',
        'alat',
        'urea',
        'creatinine',
        'iron',
        'zinc',
        'magnesium',
        'copper',
        'iodine',
        'vitamin_a',
        'vitamin_d3',
        'vitamin_e',
        'vitamin_b1',
        'vitamin_b3',
        'vitamin_b6',
        'vitamin_b9',
        'vitamin_b12',
        'vitamin_c',
        'red_blood_cell_count',
        'white_blood_cell_count',
        'hemoglobin',
        'hematocrit',
        'platelet_count',
        'neutrophils',
        'lymphocytes',
        'thyroid_stimulating_hormone_tsh',
        'thyroxine_t4',
        'triiodothyronine_t3',
        'blood_group',
        'was_referred',
        'referral_decision_time',
        'ambulance_arrival_time',
        'patient_arrival_time',
        'qualified_personnel',
        'qualified_provider',
        'danger_signs',
        'history_premature_delivery',
        'history_macrosomic_baby',
        'history_fetal_malformations',
        'history_pregnancy_hypertension',
        'previous_c_section',
        'multiple_pregnancy_history',
        'history_stillbirth_or_neonatal_death',
        'history_bleeding',
        'recurrent_pregnancy_loss',
        'used_family_planning',
        'low_birthweight_delivery'
    ];

    $client_id = isset($_POST['client_id']) ? trim($_POST['client_id']) : '';
    $field = isset($_POST['field']) ? trim($_POST['field']) : '';
    $value = array_key_exists('value', $_POST) ? trim((string) $_POST['value']) : '';

    if ($client_id === '') {
        echo json_encode(['ok' => false, 'error' => 'Missing client IDs']);
        exit;
    }

    if ($field === '' || !in_array($field, $allowed, true)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid field']);
        exit;
    }

    // Normalize radio buttons (Yes/No → Y/N)
    if (in_array($value, ['Yes', 'No'], true)) {
        $value = ($value === 'Yes') ? 'Y' : 'N';
    }

    // Check if record exists for this client
    $stmt = $db->prepare("SELECT id FROM cpns WHERE client_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $client_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // UPDATE existing record
        $sql = "UPDATE cpns SET `$field` = :val WHERE client_id = :cid";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':val', $value);
        $stmt->bindValue(':cid', $client_id);
        $stmt->execute();

        echo json_encode(['ok' => true, 'id' => (int) $existing['id'], 'op' => 'update']);
        exit;
    } else {
        // INSERT client_id only first
        $stmt = $db->prepare("INSERT INTO cpns (client_id) VALUES (:cid)");
        $stmt->execute([':cid' => $client_id]);

        $newId = (int) $db->lastInsertId();

        // Now update the field if it's not client_id itself
        if ($field !== 'client_id') {
            $sql = "UPDATE cpns SET `$field` = :val WHERE client_id = :cid";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':val', $value);
            $stmt->bindValue(':cid', $client_id);
            $stmt->execute();
        }

        echo json_encode(['ok' => true, 'id' => $newId, 'op' => 'insert']);
        exit;
    }
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit;
}
