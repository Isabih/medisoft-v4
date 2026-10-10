<?php

/**
 * updateTouxDifficulteRespiratoire.php
 * 
 * API to insert, update, or retrieve respiratory symptom data.
 * Covers pcmid 7 (radio), 8–9 (text), 10–15 (checkbox).
 * 
 * GET parameters:
 * - action: "get" to retrieve all
 * - pcmid: field ID (7–15)
 * - value: string or int (depending on type)
 * - date, client, service: required identifiers
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php');
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

// ✅ RETRIEVE ALL DATA (GET mode)
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $data = [];
    $query = "SELECT pcmid, value FROM evaluations 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid BETWEEN 7 AND 15";
    $result = mysqli_query($link, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $data[intval($row['pcmid'])] = $row['value'];
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

// ✅ INSERT / UPDATE for individual fields
$pcmid = $_GET['pcmid'] ?? null;
$value = $_GET['value'] ?? null;

if (!in_array($pcmid, range(7, 15)) || $value === null) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid pcmid or value']);
    exit;
}

// Check existence
$exists = mysqli_query($link, "SELECT id FROM evaluations WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    if ($value === '' || $value === 'null' || $value === '0') {
        mysqli_query($link, "DELETE FROM evaluations WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
    } else {
        mysqli_query($link, "UPDATE evaluations SET value = '$value' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    }
} else {
    if ($value !== '' && $value !== 'null') {
        $insert = "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id)
                   VALUES ($client, 1, $pcmid, '$value', '', '$date', $user_id)";
        mysqli_query($link, $insert);
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'No insert (empty value)']);
    }
}
