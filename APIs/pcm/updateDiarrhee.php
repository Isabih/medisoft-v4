<?php
/**
 * updateRedInput.php
 * 
 * API endpoint to update, insert, or retrieve text input for evaluations_red.
 * This is used for input boxes (e.g., for Diarrhée) where the user types a value.
 *
 * For update/insert mode (default):
 *   Expected GET parameters:
 *     - value: (string) The text entered by the user.
 *     - date: (string) Date (e.g., "2025-03-03")
 *     - client: (int) Client ID
 *     - pcmid: (int) Indicator ID (e.g., 240, 241, 242)
 *
 * For retrieval mode:
 *   Expected GET parameters:
 *     - action: "get"
 *     - date, client, pcmid
 *
 * Response:
 *   In update/insert mode: JSON with status and message.
 *   In retrieval mode: JSON with status and a "value" field (or empty string if not found).
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php'); // Adjust path if needed.
session_start();

// For testing, no authentication check is enforced.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve required parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;

if (!$date || !$client || !$pcmid) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date, client, or pcmid']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Retrieval mode: Return the stored input value.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT value FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date' 
                AND pcmid = $pcmid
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

$query = "SELECT * FROM evaluations_red 
          WHERE client_id = $client 
            AND date = '$date' 
            AND pcmid = $pcmid";
$qry = mysqli_query($link, $query);
if (!$qry) {
    echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($qry) > 0) {
    // Update the existing record.
    $updateQuery = "UPDATE evaluations_red 
                    SET value = '" . mysqli_real_escape_string($link, $inputValue) . "'
                    WHERE client_id = $client 
                      AND date = '$date' 
                      AND pcmid = $pcmid";
    $update = mysqli_query($link, $updateQuery);
    if (!$update) {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Updated input for indicator ' . $pcmid]);
} else {
    // Insert a new record.
    $insertQuery = "INSERT INTO evaluations_red 
                    (client_id, page, pcmid, value, comment, date, user_id)
                    VALUES ($client, 1, $pcmid, '" . mysqli_real_escape_string($link, $inputValue) . "', '', '$date', $user_id)";
    $insert = mysqli_query($link, $insertQuery);
    if (!$insert) {
        echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Inserted input for indicator ' . $pcmid]);
}
?>
