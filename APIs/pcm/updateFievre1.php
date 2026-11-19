<?php

/**
 * updateFievre.php
 *
 * API to insert, update, or retrieve Fièvre indicators.
 * 
 * pcmid:
 *   - Checkboxes: 34–38, 401
 *   - Radios: 398, 399
 *
 * GET parameters:
 * - action: 'get' to retrieve values
 * - pcmid: (optional) pcmid to update
 * - value: (optional) value to insert/update (1/0 for boolean or any text)
 * - client, service, date: required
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
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// ✅ Retrieval
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $data = [];
    $query = "SELECT pcmid, value FROM evaluations 
              WHERE client_id = $client AND date = '$date' AND user_id = $user_id 
              AND pcmid IN (34,35,36,37,38,398,399,401)";
    $result = mysqli_query($link, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $data[intval($row['pcmid'])] = $row['value'];
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

// ✅ Update
$pcmid = $_GET['pcmid'] ?? null;
$value = $_GET['value'] ?? null;

if (!$pcmid || $value === null) {
    echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value']);
    exit;
}

$pcmid = intval($pcmid);

// Check existence
$exists = mysqli_query($link, "SELECT id FROM evaluations 
    WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    if ($value === '' || $value === 'null' || $value === '0') {
        mysqli_query($link, "DELETE FROM evaluations 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
    } else {
        mysqli_query($link, "UPDATE evaluations 
            SET value = '$value' 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    }
} else {
    if ($value !== '' && $value !== 'null' && $value !== '0') {
        $insert = "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id)
                   VALUES ($client, 1, $pcmid, '$value', '', '$date', $user_id)";
        mysqli_query($link, $insert);
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'No insert (empty value)']);
    }
}
