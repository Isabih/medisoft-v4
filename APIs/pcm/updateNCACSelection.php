<?php

/**
 * updateNCACSelection.php
 * 
 * API endpoint to update, insert, or retrieve an NC/AC selection.
 * This endpoint works with the evaluations_red table.
 * 
 * NC/AC selections correspond to:
 *   220: NC
 *   221: AC
 * 
 * For update/insert mode (default):
 *   Expected GET parameters:
 *     - value: (int) Selected indicator id (must be either 220 or 221)
 *     - date: (string) Date in a parseable format (e.g., "2025-03-03")
 *     - client: (int) Client ID
 * 
 * For retrieval mode:
 *   Expected GET parameters:
 *     - action: "get"
 *     - date, client
 * 
 * Response:
 *   JSON object with status and message, or with a "selected" field when in retrieval mode.
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php'); // Adjust path if needed.
session_start();

// For testing purposes, authentication is not enforced.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve required parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;

if (!$date || !$client) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// If in retrieval mode, return the current NC/AC selection.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date' 
                AND pcmid IN (220,221)
              LIMIT 1";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        $row = mysqli_fetch_assoc($qry);
        echo json_encode(['status' => 'success', 'selected' => intval($row['pcmid'])]);
    } else {
        echo json_encode(['status' => 'success', 'selected' => null]);
    }
    exit;
}

// Update/insert mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
if (!$selectedValue) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
    exit;
}

// Validate that the selected value is either 220 or 221.
if (!in_array($selectedValue, [220, 221])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid selection for NC/AC']);
    exit;
}

// Check for an existing record for this client and date in evaluations_red.
$query = "SELECT * FROM evaluations_red 
          WHERE client_id = $client 
            AND date = '$date' 
            AND pcmid IN (220,221)";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update the existing record with the new selection.
    $updateQuery = "UPDATE evaluations_red 
                    SET pcmid = $selectedValue 
                    WHERE client_id = $client 
                      AND date = '$date' 
                      AND pcmid IN (220,221)";
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated NC/AC selection to ' . $selectedValue]);
} else {
    // Insert a new record with the selection.
    $insertQuery = "INSERT INTO evaluations_red 
                    (client_id, page, pcmid, value, comment, date, user_id)
                    VALUES ($client, 1, $selectedValue, NULL, '', '$date', $user_id)";
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted new NC/AC selection with ' . $selectedValue]);
}
