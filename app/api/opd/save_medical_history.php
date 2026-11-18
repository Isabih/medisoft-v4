<?php
header("Content-Type: application/json");
require_once "../../../link2.php";
session_start();

$db = new Database(true);
$conn = $db->connect();

try {

    $patient_id  = $_POST['patient_id'] ?? null;
    $user_id     = $_POST['user_id'] ?? null;
    $service     = $_POST['service'] ?? null;
    $record_date = $_POST['date'] ?? date('Y-m-d');

    if (!$patient_id || !$user_id || !$service) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Missing patient, user or service.'
        ]);
        exit;
    }

    // Prevent saving completely empty form
    $fields = [
        'surgical_history',
        'medicines',
        'lung_disease',
        'allergies',
        'kidney_problem',
        'diabetes',
        'hypertension',
        'heart_disease'
    ];

    $hasAnyValue = false;
    foreach ($fields as $field) {
        if (!empty($_POST[$field])) {
            $hasAnyValue = true;
            break;
        }
    }

    if (!$hasAnyValue) {
        echo json_encode([
            'status' => 'error',
            'message' => 'No medical history data provided.'
        ]);
        exit;
    }

    // Store the record date too, if the table has a date column
    $hasDateCol = false;
    try {
        $colCheck = $conn->query("SHOW COLUMNS FROM medical_history LIKE 'date'");
        $hasDateCol = $colCheck && $colCheck->rowCount() > 0;
    } catch (Exception $e) {
        $hasDateCol = false;
    }

    $dateColSql   = $hasDateCol ? "date," : "";
    $dateValueSql = $hasDateCol ? ":record_date," : "";

    $stmt = $conn->prepare("
        INSERT INTO medical_history (
            patient_id,
            user_id,
            service,
            $dateColSql

            surgical_history, surgical_details,
            medicines, medicine_details,
            lung_disease, lung_details,
            allergies, allergy_details,
            kidney_problem, kidney_details,
            diabetes, diabetes_details,
            hypertension, hypertension_details,
            heart_disease, heart_details
        )
        VALUES (
            :patient_id,
            :user_id,
            :service,
            $dateValueSql

            :surgical_history, :surgical_details,
            :medicines, :medicine_details,
            :lung_disease, :lung_details,
            :allergies, :allergy_details,
            :kidney_problem, :kidney_details,
            :diabetes, :diabetes_details,
            :hypertension, :hypertension_details,
            :heart_disease, :heart_details
        )
    ");

    $params = [
        ':patient_id' => $patient_id,
        ':user_id' => $user_id,
        ':service' => $service,

        ':surgical_history' => $_POST['surgical_history'] ?? null,
        ':surgical_details' => $_POST['surgical_details'] ?? null,

        ':medicines' => $_POST['medicines'] ?? null,
        ':medicine_details' => $_POST['medicine_details'] ?? null,

        ':lung_disease' => $_POST['lung_disease'] ?? null,
        ':lung_details' => $_POST['lung_details'] ?? null,

        ':allergies' => $_POST['allergies'] ?? null,
        ':allergy_details' => $_POST['allergy_details'] ?? null,

        ':kidney_problem' => $_POST['kidney_problem'] ?? null,
        ':kidney_details' => $_POST['kidney_details'] ?? null,

        ':diabetes' => $_POST['diabetes'] ?? null,
        ':diabetes_details' => $_POST['diabetes_details'] ?? null,

        ':hypertension' => $_POST['hypertension'] ?? null,
        ':hypertension_details' => $_POST['hypertension_details'] ?? null,

        ':heart_disease' => $_POST['heart_disease'] ?? null,
        ':heart_details' => $_POST['heart_details'] ?? null,
    ];

    if ($hasDateCol) {
        $params[':record_date'] = $record_date;
    }

    $stmt->execute($params);

    echo json_encode([
        'status' => 'success',
        'message' => 'Medical history saved successfully.'
    ]);
} catch (Exception $e) {

    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}