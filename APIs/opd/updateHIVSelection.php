<?php

/**
 * updateHIVSelection.php
 *
 * API endpoint to update, insert, or retrieve an HIV screening selection.
 * 
 * For update/insert mode (default):
 *   Expected GET parameters:
 *     - value: (int) Selected indicator id (must be 28, 29, or 30)
 *     - date: (string) Date (e.g., "2025-03-03")
 *     - client: (int) Client ID
 *     - service: (int) Service ID
 * 
 * For retrieval mode:
 *   Expected GET parameters:
 *     - action: "get"
 *     - date, client, service
 *
 * Response:
 *   JSON object with status and either a message or the "selected" indicator id.
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php'); // Adjust path as necessary.
session_start();

// For testing, we allow public access.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve common parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date, client, or service']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Check if we're in retrieval mode.
if (isset($_GET['action']) && $_GET['action'] == 'get') {
    // Retrieve the existing HIV screening selection.
    $query = "SELECT indicator_id FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND service = $service
                AND indicator_id IN (28,29,30)
              ORDER BY id DESC
              LIMIT 1";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        $row = mysqli_fetch_assoc($qry);
        echo json_encode(['status' => 'success', 'selected' => intval($row['indicator_id'])]);
    } else {
        echo json_encode(['status' => 'success', 'selected' => null]);
    }
    exit;
}

// Otherwise, assume update/insert mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
if (!$selectedValue) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
    exit;
}

// Validate the selected value.
if (!in_array($selectedValue, [28, 29, 30])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid selection for HIV screening']);
    exit;
}

$query = "SELECT * FROM evaluations_old 
          WHERE client_id = $client 
            AND date = '$date' 
            AND service = $service
            AND indicator_id IN (28,29,30)";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update the existing record.
    $updateQuery = "UPDATE evaluations_old 
                    SET indicator_id = $selectedValue 
                    WHERE client_id = $client 
                      AND date = '$date' 
                      AND service = $service
                      AND indicator_id IN (28,29,30)";
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated HIV screening selection to ' . $selectedValue]);
} else {
    // Insert a new record.
    $insertQuery = "INSERT INTO evaluations_old 
                    (client_id, page, indicator_id, value, comment, date, service, user_id)
                    VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)";
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted new HIV screening selection with ' . $selectedValue]);
}
