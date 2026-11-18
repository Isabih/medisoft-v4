<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../link2.php'; // DB connection

// Validate input
if (empty($_POST['client_id']) || empty($_POST['date'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required client_id or date']);
    exit;
}

$client_id = $_POST['client_id'];
$date = $_POST['date'];
$age = $_POST['age'] ?? null;

// Map indicator IDs
$fields = [
    'poids'       => 7,
    'taille'      => 8,
    'temperature' => 37,
    'tension'     => 45,
    'bmi'         => 46,
    'muac'        => 47,
    'pain'        => 48,
    'oxygen'      => 38
];

$db = new Database();
$conn = $db->connect();

try {
    $conn->beginTransaction();
    $changes = 0;

    // Calculate BMI if poids and taille are provided
    if (isset($_POST['poids'], $_POST['taille']) && is_numeric($_POST['poids']) && is_numeric($_POST['taille']) && $_POST['taille'] > 0) {
        $poids = floatval($_POST['poids']);
        $taille = floatval($_POST['taille']);
        $_POST['bmi'] = round($poids / (($taille / 100) ** 2), 2);
    }

    foreach ($fields as $key => $indicator_id) {
        // Skip fields not sent
        if (!isset($_POST[$key])) continue;

        $value = $_POST[$key];

        if ($key === 'tension') {
            // Check if a record exists
            $stmt = $conn->prepare("SELECT COUNT(*) FROM evaluations_old WHERE client_id = :client_id AND date = :date AND indicator_id = :indicator_id");
            $stmt->execute([':client_id'=>$client_id, ':date'=>$date, ':indicator_id'=>$indicator_id]);
            $exists = $stmt->fetchColumn() > 0;

            if ($exists) {
                $sql = "UPDATE evaluations_old SET comment = :comment WHERE client_id = :client_id AND date = :date AND indicator_id = :indicator_id";
            } else {
                $sql = "INSERT INTO evaluations_old (client_id, date, indicator_id, comment) VALUES (:client_id, :date, :indicator_id, :comment)";
            }
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':client_id'=>$client_id,
                ':date'=>$date,
                ':indicator_id'=>$indicator_id,
                ':comment'=>$value
            ]);
        } else {
            // For numeric indicators (including bmi, muac, pain)
            $stmt = $conn->prepare("SELECT COUNT(*) FROM evaluations_old WHERE client_id = :client_id AND date = :date AND indicator_id = :indicator_id");
            $stmt->execute([':client_id'=>$client_id, ':date'=>$date, ':indicator_id'=>$indicator_id]);
            $exists = $stmt->fetchColumn() > 0;

            if ($exists) {
                $sql = "UPDATE evaluations_old SET value = :value WHERE client_id = :client_id AND date = :date AND indicator_id = :indicator_id";
            } else {
                $sql = "INSERT INTO evaluations_old (client_id, date, indicator_id, value) VALUES (:client_id, :date, :indicator_id, :value)";
            }

            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':client_id'=>$client_id,
                ':date'=>$date,
                ':indicator_id'=>$indicator_id,
                ':value'=>$value
            ]);
        }

        $changes += $stmt->rowCount();
    }

    $conn->commit();

    if ($changes === 0) {
        echo json_encode(['status' => 'no changes', 'message' => 'Nothing was updated/inserted']);
    } else {
        echo json_encode(['status' => 'success', 'changes' => $changes]);
    }

} catch (PDOException $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
