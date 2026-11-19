<?php

/**
 * updateChwTransfer.php
 * 
 * API endpoint to insert, update, or retrieve "Transferée par CHW" checkbox (indicator ID: 1)
 * 
 * GET parameters:
 *  - action: "get" to retrieve value
 *  - value: 1 (checked) or 0 (unchecked)
 *  - date: date in "Y-m-d" format
 *  - client: client ID (int)
 *  - service: service ID (int)
 * 
 * Response:
 *  - JSON with status and message or with "chwTransfer" boolean in retrieval mode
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
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date, client, or service']);
    exit;
}

$indicator_id = 1;

// Retrieval mode
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT value FROM evaluations 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid = $indicator_id
              LIMIT 1";
    $result = mysqli_query($link, $query);

    if (!$result) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo json_encode(['status' => 'success', 'chwTransfer' => $row['value'] == '1']);
    } else {
        echo json_encode(['status' => 'success', 'chwTransfer' => false]);
    }
    exit;
}

// Insert/Update mode
$value = isset($_GET['value']) ? intval($_GET['value']) : null;

if ($value !== 0 && $value !== 1) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or missing value (must be 0 or 1)']);
    exit;
}

// Check for existing record
$check = "SELECT id FROM evaluations 
          WHERE client_id = $client 
          AND date = '$date' 
          AND user_id = $user_id 
          AND pcmid = $indicator_id
          LIMIT 1";
$checkResult = mysqli_query($link, $check);

if (!$checkResult) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($checkResult) > 0) {
    $update = "UPDATE evaluations 
               SET value = '$value' 
               WHERE client_id = $client 
               AND date = '$date' 
               AND user_id = $user_id 
               AND pcmid = $indicator_id";
    $result = mysqli_query($link, $update);
    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'CHW transfer updated']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Update failed: ' . mysqli_error($link)]);
    }
} else {
    $insert = "INSERT INTO evaluations 
           (client_id, page, pcmid, value, comment, date, user_id)
           VALUES ($client, 1, $indicator_id, '$value', '', '$date', $user_id)";
    $result = mysqli_query($link, $insert);
    if ($result) {
        echo json_encode(['status' => 'success', 'message' => 'CHW transfer inserted']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . mysqli_error($link)]);
    }
}
