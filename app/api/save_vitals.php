<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../link2.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST method is allowed']);
    exit;
}

// Required fields
$required = ['client_id', 'date', 'age', 'service'];
foreach ($required as $field) {
    if (!isset($_POST[$field]) || $_POST[$field] === '') {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

// Sanitize inputs
$client_id   = intval($_POST['client_id']);
$date        = $_POST['date'];
$service     = isset($_POST['service']) ? intval($_POST['service']) : null; // default service 5
$age         = intval($_POST['age']);
$poids       = isset($_POST['poids']) ? floatval($_POST['poids']) : null;
$taille      = isset($_POST['taille']) ? floatval($_POST['taille']) : null;
$temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : null;
$oxygen      = isset($_POST['oxygen']) ? intval($_POST['oxygen']) : null;
$tension     = isset($_POST['tension']) ? trim($_POST['tension']) : null;
$muac        = isset($_POST['muac']) ? floatval($_POST['muac']) : null;
$pain        = isset($_POST['pain']) ? intval($_POST['pain']) : null;
$heart_rate  = isset($_POST['heart_rate']) ? intval($_POST['heart_rate']) : null;
$user_id     = isset($_POST['user_id']) ? intval($_POST['user_id']) : 1; // default 1 if not set

// Validation
$errors = [];

if ($poids !== null && ($poids < 1 || $poids > 250)) {
    $errors[] = "Poids (kg) must be between 1 and 250.";
}
if ($taille !== null && ($taille < 30 || $taille > 250)) {
    $errors[] = "Taille (cm) must be between 30 and 250.";
}
if ($temperature !== null && ($temperature < 34 || $temperature > 42)) {
    $errors[] = "Température must be between 34 and 42°C.";
}
if ($oxygen !== null && ($oxygen < 50 || $oxygen > 100)) {
    $errors[] = "Oxygen (%) must be between 50 and 100.";
}
// heart rate validation
if ($heart_rate !== null && ($heart_rate < 30 || $heart_rate > 200)) {
    $errors[] = "Heart Rate (bpm) must be between 30 and 200.";
}
if ($tension !== null && !preg_match('/^\d{2,3}\/\d{2,3}$/', $tension)) {
    $errors[] = "Tension must be in format SYS/DIA (e.g. 120/80).";
}

// BMI calculation
$bmi = null;
if ($poids !== null && $taille !== null && $taille > 0) {
    $height_m = $taille / 100;
    $bmi = round($poids / ($height_m * $height_m), 2);
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
    exit;
}

// Prepare vitals array for insertion
$vitals = [
    ['vital_id' => 3,  'value' => $poids],       // Weight
    ['vital_id' => 2,  'value' => $taille],      // Height
    ['vital_id' => 29, 'value' => $temperature], // Temperature
    ['vital_id' => 20, 'value' => $oxygen],      // Oxygen
    ['vital_id' => 1,  'value' => $bmi],         // BMI
    ['vital_id' => 27, 'value' => $muac],        // MUAC
    ['vital_id' => 28, 'value' => $pain],        // Pain Score
    ['vital_id' => 30, 'value' => $heart_rate],        // Heart Rate
];

// Split blood pressure into systolic and diastolic
if ($tension !== null && preg_match('/^(\d{2,3})\/(\d{2,3})$/', $tension, $matches)) {
    $systolic  = intval($matches[1]);
    $diastolic = intval($matches[2]);
    $vitals[] = ['vital_id' => 11, 'value' => $systolic];
    $vitals[] = ['vital_id' => 12, 'value' => $diastolic];
}

try {
    $db = new Database();
    $conn = $db->connect();
    $conn->beginTransaction();

    $inserted = [];

    foreach ($vitals as $vital) {
        $value = $vital['value'];
        $vital_id = $vital['vital_id'];

        if ($value === null || $value === '') continue;

        $insertSql = "INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id)
                      VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($insertSql);
        $stmt->execute([$client_id, $vital_id, $value, $date, $service, $user_id]);
        $inserted[] = $vital_id;
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Vitals saved successfully',
        'inserted' => $inserted
    ]);
} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'details' => $e->getMessage()
    ]);
}