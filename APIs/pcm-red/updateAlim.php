<?php

/**
 * updateAlim.php
 * 
 * API endpoint for the "Problème d'alimentation et d'insuffisance pondérale" section.
 * This endpoint works with the evaluations_red table.
 *
 * Functionality:
 * - Update/Insert/Delete mode (default):
 *    * For input boxes (type="text"): the parameter "data" holds the user-entered value.
 *      The record is inserted (or updated) with that value in the "value" field.
 *    * For checkboxes (type="checkbox"): the parameter "checked" ("true" or "false")
 *      indicates whether the box is checked. If "true", insert the record if not already present;
 *      if "false", delete the record.
 *
 * - Retrieval mode:
 *    When the GET parameter action=get is passed (with date and client),
 *    the endpoint returns an array of all records (with their indicator id and value)
 *    for this section.
 *
 * Expected GET parameters for update/insert/delete:
 *    - value: (int) The indicator ID (e.g., 255, 256, 257, …, 272)
 *    - date: (string) Date in a parseable format (e.g., "2025-03-03")
 *    - client: (int) Client ID
 *    - service: (int) Service ID (if applicable; not used in this table)
 *    - type: (string) "text" or "checkbox"
 *    - For type="text": parameter "data" contains the input text.
 *    - For type="checkbox": parameter "checked" equals "true" or "false".
 *
 * Expected GET parameters for retrieval mode:
 *    - action: "get"
 *    - date, client, and optionally service.
 *
 * Response:
 *    - In update/insert/delete mode: JSON with status and message.
 *    - In retrieval mode: JSON with status and a "records" array containing objects
 *      with keys "pcmid" and "value" (if applicable).
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php'); // Adjust the path as needed.
session_start();

// For testing purposes, we don't enforce authentication.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve required parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : 0; // Not used
if (!$date || !$client) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Define the allowed indicator IDs for this section.
$allowed = [255, 256, 257, 258, 259, 260, 261, 262, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272];

// Retrieval mode: Return all records for this client and date that match the allowed indicators.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid, value FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date'
                AND pcmid IN (" . implode(",", $allowed) . ")";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    $records = [];
    while ($row = mysqli_fetch_assoc($qry)) {
        $records[] = [
            'pcmid' => intval($row['pcmid']),
            'value' => $row['value']
        ];
    }
    echo json_encode(['status' => 'success', 'records' => $records]);
    exit;
}

// Update/Insert/Delete mode:
$selectedIndicator = isset($_GET['value']) ? intval($_GET['value']) : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;

if (!$selectedIndicator || !$type) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or type']);
    exit;
}

// Validate that the indicator is allowed.
if (!in_array($selectedIndicator, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Indicator not allowed in this section']);
    exit;
}

if ($type === "text") {
    // For input boxes: the new data is in parameter "data".
    $data = isset($_GET['data']) ? $_GET['data'] : "";
    // Check if record exists for this indicator.
    $query = "SELECT * FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date'
                AND pcmid = $selectedIndicator";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        // Update the record.
        $updateQuery = "UPDATE evaluations_red 
                        SET value = '" . mysqli_real_escape_string($link, $data) . "'
                        WHERE client_id = $client 
                          AND date = '$date'
                          AND pcmid = $selectedIndicator";
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated input box for indicator ' . $selectedIndicator]);
    } else {
        // Insert a new record (removed service column).
        $insertQuery = "INSERT INTO evaluations_red 
                        (client_id, page, pcmid, value, comment, date, user_id)
                        VALUES ($client, 1, $selectedIndicator, '" . mysqli_real_escape_string($link, $data) . "', '', '$date', $user_id)";
        $insert = mysqli_query($link, $insertQuery);
        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Inserted input for indicator ' . $selectedIndicator]);
    }
} elseif ($type === "checkbox") {
    // For checkboxes: use parameter "checked" ("true" or "false").
    $checked = isset($_GET['checked']) ? $_GET['checked'] : null;
    if ($checked === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameter: checked']);
        exit;
    }
    if ($checked === "true") {
        // Insert if not already present.
        $query = "SELECT * FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid = $selectedIndicator";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) == 0) {
            $insertQuery = "INSERT INTO evaluations_red 
                            (client_id, page, pcmid, value, comment, date, user_id)
                            VALUES ($client, 1, $selectedIndicator, NULL, '', '$date', $user_id)";
            $insert = mysqli_query($link, $insertQuery);
            if (!$insert) {
                echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Inserted checkbox for indicator ' . $selectedIndicator]);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'Checkbox already exists for indicator ' . $selectedIndicator]);
        }
    } elseif ($checked === "false") {
        // Delete the record.
        $deleteQuery = "DELETE FROM evaluations_red 
                        WHERE client_id = $client 
                          AND date = '$date'
                          AND pcmid = $selectedIndicator";
        $delete = mysqli_query($link, $deleteQuery);
        if (!$delete) {
            echo json_encode(['status' => 'error', 'message' => 'Database delete error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Deleted checkbox for indicator ' . $selectedIndicator]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid checked parameter']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid type parameter']);
}
