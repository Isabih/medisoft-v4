<?php
/**
 * updateAlimCheck.php
 * 
 * API endpoint to update, insert, or retrieve checkbox selections for the 
 * "Problème d'alimentation et d'insuffisance pondérale" group.
 * 
 * Allowed indicator IDs: 257, 258, 259, 263, 264, 265, 266, 267, 268, 269, 270, 271, 272, 260, 261, 262.
 * 
 * Functionality:
 * - Update/Insert/Delete mode:
 *      When a checkbox is checked (parameter "checked" = "true"), insert a record into evaluations_red (if not already present).
 *      When unchecked ("checked" = "false"), delete the corresponding record.
 * 
 * - Retrieval mode:
 *      When GET parameter action=get is provided, return an array of all checked indicator IDs (pcmid) for the given client and date.
 *
 * Expected GET parameters for update/insert/delete:
 *    - value: (int) The indicator ID.
 *    - date: (string) Date (e.g., "2025-03-03").
 *    - client: (int) Client ID.
 *    - service: (int) Service ID (optional).
 *    - checked: ("true" or "false") Whether the checkbox is being checked.
 *
 * Expected GET parameters for retrieval:
 *    - action: "get"
 *    - date, client
 *
 * Response:
 *    In update/insert/delete mode: JSON with status and message.
 *    In retrieval mode: JSON with status and a "selected" array.
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php'); // Adjust path if needed.
session_start();

// Authentication is removed for public testing.
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

// Retrieve required parameters.
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
if (!$date || !$client) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
    exit;
}
$date = date('Y-m-d', strtotime($date));

// Retrieval mode: return all checked indicator IDs.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations_red 
              WHERE client_id = $client AND date = '$date'";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    $selected = [];
    while ($row = mysqli_fetch_assoc($qry)) {
        $selected[] = intval($row['pcmid']);
    }
    echo json_encode(['status' => 'success', 'selected' => $selected]);
    exit;
}

// Update/Insert/Delete mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;
$checked = isset($_GET['checked']) ? $_GET['checked'] : null;
if (!$selectedValue || $checked === null) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or checked']);
    exit;
}

// Allowed indicator IDs for this group.
$allowed = [257,258,259,263,264,265,266,267,268,269,270,271,272,260,261,262];
if (!in_array($selectedValue, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid indicator value']);
    exit;
}

if ($checked === "true") {
    // Insert if not already present.
    $query = "SELECT * FROM evaluations_red 
              WHERE client_id = $client AND date = '$date' AND pcmid = $selectedValue";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) == 0) {
        $insertQuery = "INSERT INTO evaluations_red 
                        (client_id, page, pcmid, value, comment, date, user_id)
                        VALUES ($client, 1, $selectedValue, NULL, '', '$date', $user_id)";
        $insert = mysqli_query($link, $insertQuery);
        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Inserted checkbox for indicator ' . $selectedValue]);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Checkbox already inserted']);
    }
} elseif ($checked === "false") {
    // Delete the record.
    $deleteQuery = "DELETE FROM evaluations_red 
                    WHERE client_id = $client AND date = '$date' AND pcmid = $selectedValue";
    $delete = mysqli_query($link, $deleteQuery);
    if (!$delete) {
        echo json_encode(['status' => 'error', 'message' => 'Database delete error: ' . mysqli_error($link)]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Deleted checkbox for indicator ' . $selectedValue]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid checked parameter']);
}
?>
