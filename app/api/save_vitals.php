<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../../link2.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST method is allowed']);
    exit;
}

$required = ['client_id', 'date', 'age'];
foreach ($required as $field) {
    if (!isset($_POST[$field]) || $_POST[$field] === '') {
        http_response_code(400);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

// Sanitize
$client_id = intval($_POST['client_id']);
$date      = $_POST['date'];
$age       = intval($_POST['age']);

$poids       = isset($_POST['poids']) ? floatval($_POST['poids']) : null;
$taille      = isset($_POST['taille']) ? floatval($_POST['taille']) : null;
$temperature = isset($_POST['temperature']) ? floatval($_POST['temperature']) : null;
$oxygen      = isset($_POST['oxygen']) ? intval($_POST['oxygen']) : null;
$tension     = isset($_POST['tension']) ? trim($_POST['tension']) : null;

$table = $age < 5 ? 'evaluations' : 'evaluations_old';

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
if ($tension !== null && !preg_match('/^\d{2,3}\/\d{2,3}$/', $tension)) {
    $errors[] = "Tension must be in format SYS/DIA (e.g. 120/80).";
}
$bmi = null;
if ($poids !== null && $taille !== null && $taille > 0) {
    // Taille is in cm, convert to meters
    $height_m = $taille / 100;
    $bmi = round($poids / ($height_m * $height_m), 2);
}
$muac = isset($_POST['muac']) ? floatval($_POST['muac']) : null;
$pain = isset($_POST['pain']) ? intval($_POST['pain']) : null;

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['error' => 'Validation failed', 'details' => $errors]);
    exit;
}

// Vitals map
$vitals = [
    ['indicator_id' => 7,  'value' => $poids,       'field' => 'value'],
    ['indicator_id' => 8,  'value' => $taille,      'field' => 'value'],
    ['indicator_id' => 37, 'value' => $temperature, 'field' => 'value'],
    ['indicator_id' => 38, 'value' => $oxygen,      'field' => 'value'],
    ['indicator_id' => 45, 'value' => $tension,     'field' => 'comment'],
    ['indicator_id' => 46, 'value' => $bmi,         'field' => 'value'],  // ✅ BMI now calculated
    ['indicator_id' => 47, 'value' => $muac ?? null,'field' => 'value'],
    ['indicator_id' => 48, 'value' => $pain ?? null,'field' => 'value']
];


try {
    $db = new Database();
    $conn = $db->connect();
    $conn->beginTransaction();

    $updated = [];
    $inserted = [];

    foreach ($vitals as $vital) {
        $id     = $vital['indicator_id'];
        $value  = $vital['value'];
        $field  = $vital['field'];

        if ($value === null || $value === '') continue;

        // Check existing record
        $checkSql = "SELECT $field FROM $table WHERE client_id = ? AND indicator_id = ? AND date = ?";
        $stmt = $conn->prepare($checkSql);
        $stmt->execute([$client_id, $id, $date]);
        $existing = $stmt->fetchColumn();

        if ($existing !== false) {
            // If value differs, update
            if ((string)$existing !== (string)$value) {
                $updateSql = "UPDATE $table SET $field = ? WHERE client_id = ? AND indicator_id = ? AND date = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->execute([$value, $client_id, $id, $date]);
                $updated[] = $id;
            }
        } else {
            // Insert new
            $insertSql = "INSERT INTO $table (client_id, indicator_id, $field, date) VALUES (?, ?, ?, ?)";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->execute([$client_id, $id, $value, $date]);
            $inserted[] = $id;
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Vitals saved successfully',
        'inserted' => $inserted,
        'updated' => $updated
    ]);

} catch (Exception $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'details' => $e->getMessage()
    ]);
}
