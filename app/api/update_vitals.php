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
$date = $_POST['date']; // use only the given date, never default to today
$age = $_POST['age'] ?? null;

$fields = [
    'poids'       => 7,
    'taille'      => 8,
    'temperature' => 37,
    'tension'     => 45,
    'oxygen'      => 38
];

$db = new Database();
$conn = $db->connect();

try {
    $conn->beginTransaction();
    $changes = 0;

    foreach ($fields as $key => $indicator_id) {
        if (isset($_POST[$key])) {
            $value = $_POST[$key];

            if ($key === 'tension') {
                $sql = "
                    INSERT INTO evaluations_old (client_id, date, indicator_id, comment)
                    VALUES (:client_id, :date, :indicator_id, :comment)
                    ON DUPLICATE KEY UPDATE comment = VALUES(comment)
                ";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':client_id'     => $client_id,
                    ':date'          => $date,
                    ':indicator_id'  => $indicator_id,
                    ':comment'       => $value,
                    // ':age'           => $age
                ]);
            } else {
                $sql = "
                    INSERT INTO evaluations_old (client_id, date, indicator_id, value)
                    VALUES (:client_id, :date, :indicator_id, :value)
                    ON DUPLICATE KEY UPDATE value = VALUES(value)  ";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':client_id'     => $client_id,
                    ':date'          => $date,
                    ':indicator_id'  => $indicator_id,
                    ':value'         => $value,
                    // ':age'           => $age
                ]);
            }

            $changes += $stmt->rowCount();
        }
    }

    $conn->commit();

    if ($changes === 0) {
        echo json_encode(['status' => 'no changes', 'message' => 'Nothing was inserted/updated']);
    } else {
        echo json_encode(['status' => 'success', 'changes' => $changes]);
    }
} catch (PDOException $e) {
    $conn->rollBack();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
