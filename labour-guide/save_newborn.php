<?php
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);
require __DIR__ . '/../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

     $client_id = $_POST['client_id'] ?? null;
    if (!$client_id) {
        throw new Exception('Missing client_id');
    }

    $fields = ['datetime', 'hr', 'temp', 'respiration', 'umbilicus', 'breastfeeding', 'observation', 'provider'];
    $data = [];

    foreach ($fields as $field) {
        $data[$field] = $_POST[$field] ?? [];
        if (!is_array($data[$field])) {
            throw new Exception("Expected array for $field");
        }
    }

    $rowCount = count($data['datetime']);
    foreach ($fields as $field) {
        if (count($data[$field]) !== $rowCount) {
            throw new Exception("Mismatched count for $field");
        }
    }

    // Decode JSON
    $counselled = isset($_POST['counselled']) ? json_decode($_POST['counselled'], true) : [];
    $custom = isset($_POST['custom_counselled']) ? json_decode($_POST['custom_counselled'], true) : [];
    $visit_time_baby = $_POST['visit_time_baby'] ?? null;
    $first_pnc_baby = isset($_POST['first_pnc_baby']) ? json_decode($_POST['first_pnc_baby'], true) : [];

    $counselled_json = json_encode($counselled);
    $custom_json = json_encode($custom);
    $first_pnc_json = json_encode($first_pnc_baby);

    $db = (new Database())->connect();
    if (!$db) {
        throw new Exception("Failed to connect to the database.");
    }

    $db->beginTransaction();

    // Clear today's entries for this client
    $delete = $db->prepare("DELETE FROM newborn_observations WHERE client_id = :cid AND DATE(created_at) = CURDATE()");
    $delete->execute([':cid' => $client_id]);

    $insert = $db->prepare("
        INSERT INTO newborn_observations (
            client_id, datetime, hr, temp, respiration, umbilicus,
            breastfeeding, observation, provider,
            counselled, custom_counselled, visit_time_baby, first_pnc_baby
        ) VALUES (
            :client_id, :datetime, :hr, :temp, :respiration, :umbilicus,
            :breastfeeding, :observation, :provider,
            :counselled, :custom_counselled, :visit_time_baby, :first_pnc_baby
        )
    ");

    for ($i = 0; $i < $rowCount; $i++) {
        $insert->execute([
            ':client_id' => $client_id,
            ':datetime' => $data['datetime'][$i],
            ':hr' => $data['hr'][$i],
            ':temp' => $data['temp'][$i],
            ':respiration' => $data['respiration'][$i],
            ':umbilicus' => $data['umbilicus'][$i],
            ':breastfeeding' => $data['breastfeeding'][$i],
            ':observation' => $data['observation'][$i],
            ':provider' => $data['provider'][$i],

            // Only first row gets counselling info
            ':counselled' => $i === 0 ? $counselled_json : null,
            ':custom_counselled' => $i === 0 ? $custom_json : null,
            ':visit_time_baby' => $i === 0 ? $visit_time_baby : null,
            ':first_pnc_baby' => $i === 0 ? $first_pnc_json : null
        ]);
    }

    $db->commit();
    echo json_encode(['ok' => true, 'rows' => $rowCount]);

} catch (Throwable $e) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        $db->rollBack();
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
