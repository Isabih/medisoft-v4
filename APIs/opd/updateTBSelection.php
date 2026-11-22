<?php

/**
 * updateTBSelection.php
 * 
 * API endpoint to update, insert, or retrieve a TB screening selection.
 * TB screening selections correspond to indicator IDs:
 *   26: Y = Presumptive TB
 *   27: N = Not Presumptive
 * 
 * For update/insert mode (default):
 *   Expected GET parameters:
 *     - value: (int) Selected indicator id (must be either 26 or 27)
 *     - date: (string) Date in a parseable format (e.g., "2025-03-03")
 *     - client: (int) Client ID
 *     - service: (int) Service ID
 * 
 * For retrieval mode:
 *   Expected GET parameters:
 *     - action: "get"
 *     - date, client, service
 * 
 * Response:
 *   JSON object with status and message, or with a "selected" field when in retrieval mode.
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php'); // Adjust the path as needed.
session_start();

// NOTE: Removed authentication check for public access/testing.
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
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT indicator_id FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND service = $service
                AND indicator_id IN (26,27)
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

// Otherwise, process update/insert mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
if (!$selectedValue) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
    exit;
}

// Validate the selected value.
if (!in_array($selectedValue, [26, 27])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid selection for TB screening']);
    exit;
}

$query = "SELECT * FROM evaluations_old 
          WHERE client_id = $client 
            AND date = '$date' 
            AND service = $service
            AND indicator_id IN (26,27)";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update the existing TB screening record.
    $updateQuery = "UPDATE evaluations_old 
                    SET indicator_id = $selectedValue 
                    WHERE client_id = $client 
                      AND date = '$date' 
                      AND service = $service
                      AND indicator_id IN (26,27)";
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated TB screening selection to ' . $selectedValue]);
} else {
    // Insert a new TB screening record.
    $insertQuery = "INSERT INTO evaluations_old 
                    (client_id, page, indicator_id, value, comment, date, service, user_id)
                    VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)";
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted new TB screening selection with ' . $selectedValue]);
}
