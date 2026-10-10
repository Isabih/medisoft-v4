<?php

/**
 * updateSignesGeneraux.php
 *
 * API to insert, update, or retrieve multiple danger sign checkboxes.
 * Covers indicator IDs: 1 to 6.
 *
 * GET parameters:
 *  - action: 'get' to fetch checked pcmids
 *  - pcmid: the specific ID to update (1–6)
 *  - value: 1 (checked) or 0 (unchecked)
 *  - date: date in "Y-m-d" format
 *  - client: client ID (int)
 *  - service: service ID (int)
 *
 * Responses:
 *  - Retrieval: { status, checked: [1, 2, 4] }
 *  - Update: { status, message }
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php');
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing date, client, or service']);
    exit;
}

// Retrieval: return all selected pcmids from 1 to 6
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations
              WHERE client_id = $client
              AND date = '$date'
              AND user_id = $user_id
              AND pcmid BETWEEN 1 AND 6";
    $result = mysqli_query($link, $query);
    $checked = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $checked[] = intval($row['pcmid']);
    }

    echo json_encode(['status' => 'success', 'checked' => $checked]);
    exit;
}

// Update single checkbox
$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
$value = isset($_GET['value']) ? intval($_GET['value']) : null;

if (!$pcmid || !in_array($pcmid, range(1, 6)) || ($value !== 0 && $value !== 1)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid pcmid or value']);
    exit;
}

// Check for existing
$exists = mysqli_query($link, "SELECT id FROM evaluations
                               WHERE client_id = $client
                               AND date = '$date'
                               AND user_id = $user_id
                               AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    if ($value === 0) {
        // Uncheck: delete
        mysqli_query($link, "DELETE FROM evaluations
                             WHERE client_id = $client
                             AND date = '$date'
                             AND user_id = $user_id
                             AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Unchecked']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Already checked']);
    }
} else {
    if ($value === 1) {
        // Insert checked
        $insert = "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id)
                   VALUES ($client, 1, $pcmid, '1', '', '$date', $user_id)";
        if (mysqli_query($link, $insert)) {
            echo json_encode(['status' => 'success', 'message' => 'Checked']);
        } else {
            echo json_encode(['status' => 'error', 'message' => mysqli_error($link)]);
        }
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Already unchecked']);
    }
}
