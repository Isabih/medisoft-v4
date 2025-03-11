<?php
/**
 * updateAlimInput.php
 * 
 * API endpoint to update, insert, or retrieve input box values for the 
 * "Problème d'alimentation et d'insuffisance pondérale" group.
 * 
 * Allowed indicator IDs for input boxes: 255 and 256.
 * 
 * Functionality:
 * - Update/Insert mode:
 *      When a value is entered, update the record in evaluations_red for the given indicator.
 *      If no record exists, insert a new record with the provided value.
 * 
 * - Retrieval mode:
 *      When GET parameter action=get is provided (with indicator, date, client, service),
 *      return the stored value.
 *
 * Expected GET parameters for update/insert:
 *    - value: (string) The input text.
 *    - indicator: (int) The indicator ID (255 or 256).
 *    - date: (string) Date (e.g., "2025-03-03").
 *    - client: (int) Client ID.
 *    - service: (int) Service ID (optional).
 *
 * Expected GET parameters for retrieval:
 *    - action: "get"
 *    - indicator, date, client, service (service optional)
 *
 * Response:
 *    In update/insert mode: JSON with status and message.
 *    In retrieval mode: JSON with status and a "value" field.
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php'); // Adjust path if needed.
session_start();

// For testing, authentication is not enforced.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve common parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
$indicator = isset($_GET['indicator']) ? intval($_GET['indicator']) : null;
if (!$date || !$client || !$indicator) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date, client, or indicator']);
    exit;
}
$date = date('Y-m-d', strtotime($date));

// Allowed input indicators.
$allowed = [255, 256];
if (!in_array($indicator, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid indicator for input']);
    exit;
}

// Retrieval mode.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT value FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date' 
                AND user_id = $user_id 
                AND indicator_id = $indicator
              LIMIT 1";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        $row = mysqli_fetch_assoc($qry);
        echo json_encode(['status' => 'success', 'value' => $row['value']]);
    } else {
        echo json_encode(['status' => 'success', 'value' => '']);
    }
    exit;
}

// Update/Insert mode.
$inputValue = isset($_GET['value']) ? $_GET['value'] : '';
// Check if a record exists.
$query = "SELECT * FROM evaluations_red 
          WHERE client_id = $client 
            AND date = '$date' 
            AND user_id = $user_id 
            AND indicator_id = $indicator";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update existing record.
    $updateQuery = "UPDATE evaluations_red 
                    SET value = '" . mysqli_real_escape_string($link, $inputValue) . "'
                    WHERE client_id = $client 
                      AND date = '$date' 
                      AND user_id = $user_id 
                      AND indicator_id = $indicator";
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated input for indicator ' . $indicator]);
} else {
    // Insert new record.
    $insertQuery = "INSERT INTO evaluations_red 
                    (client_id, page, indicator_id, value, comment, date, user_id)
                    VALUES ($client, 1, $indicator, '" . mysqli_real_escape_string($link, $inputValue) . "', '', '$date', $user_id)";
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted input for indicator ' . $indicator]);
}
?>
