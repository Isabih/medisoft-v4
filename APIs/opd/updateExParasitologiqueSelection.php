<?php

/**
 * updateExParasitologiqueSelection.php
 * 
 * API endpoint to update, insert, or retrieve the Ex Parasitologique result.
 * Selections correspond to indicator IDs:
 *   46: Positif (with comment from the input box)
 *   47: Negatif
 *   48: Non applicable
 * 
 * For update/insert mode (default):
 *   Expected GET parameters:
 *     - value: (int) Selected indicator id (must be one of 46, 47, or 48)
 *     - date: (string) Date (e.g., "2025-03-03")
 *     - client: (int) Client ID
 *     - service: (int) Service ID
 *     - comment: (string) Optional comment (used only for indicator 46)
 * 
 * For retrieval mode:
 *   Expected GET parameters:
 *     - action: "get"
 *     - date, client, service
 * 
 * Response:
 *   JSON object with status and message, or with "selected" and "comment" fields when in retrieval mode.
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php'); // Adjust path if needed.
session_start();

// NOTE: Authentication check removed for public access/testing.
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

// If in retrieval mode, return the current selection and comment.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT indicator_id, comment FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND service = $service
                AND indicator_id IN (46,47,48)
              ORDER BY id DESC
              LIMIT 1";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        $row = mysqli_fetch_assoc($qry);
        echo json_encode([
            'status'   => 'success',
            'selected' => intval($row['indicator_id']),
            'comment'  => $row['comment']
        ]);
    } else {
        echo json_encode(['status' => 'success', 'selected' => null, 'comment' => '']);
    }
    exit;
}

// Update/insert mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
if (!$selectedValue) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
    exit;
}

// Validate the selected value.
if (!in_array($selectedValue, [46, 47, 48])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid selection for Ex Parasitologique']);
    exit;
}

// Get comment (only applicable for indicator 46).
$comment = isset($_GET['comment']) ? $_GET['comment'] : '';

$query = "SELECT * FROM evaluations_old 
          WHERE client_id = $client 
            AND date = '$date' 
            AND service = $service
            AND indicator_id IN (46,47,48)";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update existing record.
    if ($selectedValue == 46) {
        $updateQuery = "UPDATE evaluations_old 
                        SET indicator_id = $selectedValue, comment = '" . mysqli_real_escape_string($link, $comment) . "'
                        WHERE client_id = $client 
                          AND date = '$date' 
                          AND service = $service
                          AND indicator_id IN (46,47,48)";
    } else {
        $updateQuery = "UPDATE evaluations_old 
                        SET indicator_id = $selectedValue, comment = ''
                        WHERE client_id = $client 
                          AND date = '$date' 
                          AND service = $service
                          AND indicator_id IN (46,47,48)";
    }
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated Ex Parasitologique selection to ' . $selectedValue]);
} else {
    // Insert new record.
    if ($selectedValue == 46) {
        $insertQuery = "INSERT INTO evaluations_old 
                        (client_id, page, indicator_id, value, comment, date, service, user_id)
                        VALUES ($client, 1, $selectedValue, NULL, '" . mysqli_real_escape_string($link, $comment) . "', '$date', $service, $user_id)";
    } else {
        $insertQuery = "INSERT INTO evaluations_old 
                        (client_id, page, indicator_id, value, comment, date, service, user_id)
                        VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)";
    }
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted new Ex Parasitologique selection with ' . $selectedValue]);
}
