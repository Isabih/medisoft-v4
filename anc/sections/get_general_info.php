<?php
require __DIR__ . '/../../api_auth_guard.php';
require __DIR__ . '/../../link2.php';

try {
    $db = (new Database())->connect();

    /*
    |--------------------------------------------------------------------------
    | DELETE RECORD
    |--------------------------------------------------------------------------
    */
    if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
        $stmt = $db->prepare("DELETE FROM anc_general_info WHERE anc_general_info_id = :id");
        $stmt->execute([':id' => $_POST['id']]);

        echo json_encode(['status' => 'ok']);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | FETCH SINGLE ROW FOR EDIT / VIEW
    |--------------------------------------------------------------------------
    */
    if (isset($_GET['id'])) {

        $stmt = $db->prepare("SELECT * FROM anc_general_info WHERE anc_general_info_id = :id");
        $stmt->execute([':id' => $_GET['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // decode JSON field for multi-select
        if (!empty($row['heart_disease_type'])) {
            $row['heart_disease_type'] = json_decode($row['heart_disease_type'], true);
        }

        echo json_encode($row);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE RECORD (NO INSERT REQUIRED)
    |--------------------------------------------------------------------------
    */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['anc_general_info_id'])) {

        $id = intval($_POST['anc_general_info_id']);

        // all fields from your form
        $fields = [
            'surgical_cervical_trauma',
            'kidney_history',
            'taking_medicines',
            'specify_medicines',
            'diabetes_history',
            'diabetes_medication',
            'diabetes_medication_specify',
            'lung_disease_history',
            'medical_allergies',
            'allergy_spec',
            'hypertension_history',
            'hypertension_medication',
            'hypertension_medication_specify',
            'alcohol_use',
            'mental_illness',
            'tobacco_use',
            'hiv_test',
            'heart_disease_history',
            'heart_disease_med_specify',
            'torch_screening',
            'sti_screening',
            'is_risky'
        ];

        $set = [];
        $params = [];

        foreach ($fields as $f) {
            $set[] = "$f = :$f";
            $params[":$f"] = $_POST[$f] ?? null;
        }

        // Handle multi-select heart disease types
        if (isset($_POST['heart_disease_type'])) {
            $set[] = "heart_disease_type = :heart_disease_type";
            $params[':heart_disease_type'] = json_encode($_POST['heart_disease_type']);
        } else {
            $set[] = "heart_disease_type = :heart_disease_type";
            $params[':heart_disease_type'] = json_encode([]);
        }

        $params[':id'] = $id;

        $sql = "UPDATE anc_general_info SET " . implode(", ", $set) . " WHERE anc_general_info_id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        echo json_encode(['status' => 'ok', 'message' => 'Updated']);
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | FETCH TABLE FOR PATIENT
    |--------------------------------------------------------------------------
    */
    $patient_id = intval($_POST['patient_id'] ?? 0);

    if ($patient_id > 0) {

        $stmt = $db->prepare("SELECT * FROM anc_general_info WHERE patient_id = :pid ORDER BY created_at DESC");
        $stmt->execute([':pid' => $patient_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $output = "";
        $i = 1;

        foreach ($rows as $row) {

            $output .= "
                <tr>
                    <td>{$i}</td>
                    <td>{$row['surgical_cervical_trauma']}</td>
                    <td>{$row['kidney_history']}</td>
                    <td>{$row['taking_medicines']}</td>
                    <td>{$row['specify_medicines']}</td>

                    <td>
                        <button class='btn btn-info btn-sm view-btn' data-id='{$row['anc_general_info_id']}'>View</button>
                        <button class='btn btn-warning btn-sm edit-btn' data-id='{$row['anc_general_info_id']}'>Edit</button>
                        <button class='btn btn-danger btn-sm delete-btn' data-id='{$row['anc_general_info_id']}'>Delete</button>
                    </td>
                </tr>
            ";

            $i++;
        }

        echo $output;
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}