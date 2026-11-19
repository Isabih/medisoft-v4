<?php
require __DIR__ . '/../api_auth_guard.php';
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

    // Observation fields (array)
    $fields = ['datetime', 'pulse', 'temp', 'bp', 'bleeding', 'uterine', 'observation', 'provider'];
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
            throw new Exception("Mismatched field count for $field");
        }
    }

    // Decode counselled and first_pnc arrays (JSON strings from JS)
    $counselled = isset($_POST['counselled']) ? json_decode($_POST['counselled'], true) : [];
    $custom = isset($_POST['custom_counselled']) ? json_decode($_POST['custom_counselled'], true) : [];
    $first_pnc = isset($_POST['first_pnc']) ? json_decode($_POST['first_pnc'], true) : [];

    $visit_time = $_POST['visit_time'] ?? null;

    // Connect DB
    $db = (new Database())->connect();
    $db->beginTransaction();

    // Instead of deleting all rows for today, delete only rows that match
    // client_id AND datetime date matches any of the submitted datetime dates.
    // This preserves older entries on different dates.

    // Extract dates from submitted datetime values
    $dates = array_map(function($dt) {
        return substr($dt, 0, 10); // 'YYYY-MM-DD'
    }, $data['datetime']);

    // Prepare unique dates for deletion
    $uniqueDates = array_unique($dates);

    // Delete existing rows for client for submitted dates
    $placeholders = implode(',', array_fill(0, count($uniqueDates), '?'));
    $deleteSql = "DELETE FROM postnatal_observations WHERE client_id = ? AND DATE(datetime) IN ($placeholders)";
    $deleteStmt = $db->prepare($deleteSql);
    $deleteStmt->execute(array_merge([$client_id], $uniqueDates));

    // Insert new rows
    $insertStmt = $db->prepare("
        INSERT INTO postnatal_observations (
            client_id, datetime, pulse, temp, bp, bleeding, uterine, observation, provider,
            counselled, custom_counselled_1, visit_time, first_pnc
        ) VALUES (
            :client_id, :datetime, :pulse, :temp, :bp, :bleeding, :uterine, :observation, :provider,
            :counselled, :custom_counselled_1, :visit_time, :first_pnc
        )
    ");

    for ($i = 0; $i < $rowCount; $i++) {
        $insertStmt->execute([
            ':client_id' => $client_id,
            ':datetime' => $data['datetime'][$i],
            ':pulse' => $data['pulse'][$i],
            ':temp' => $data['temp'][$i],
            ':bp' => $data['bp'][$i],
            ':bleeding' => $data['bleeding'][$i],
            ':uterine' => $data['uterine'][$i],
            ':observation' => $data['observation'][$i],
            ':provider' => $data['provider'][$i],

            // Only set counselling data, custom counselling, visit_time and first_pnc for the first row
            ':counselled' => $i === 0 ? json_encode($counselled) : null,
            ':custom_counselled_1' => $i === 0 ? json_encode($custom) : null,
            ':visit_time' => $i === 0 ? $visit_time : null,
            ':first_pnc' => $i === 0 ? json_encode($first_pnc) : null,
        ]);
    }

    $db->commit();
    echo json_encode(['ok' => true, 'rows' => $rowCount]);

} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
