<?php
/**
 * updateTBSelection.php
 * 
 * API endpoint to update or insert a TB screening selection.
 * TB screening selections correspond to indicator IDs: 26 (Y = Presumptive TB) and 27 (N = Not Presumptive).
 * 
 * Expected GET parameters:
 *   - value: (int) Selected indicator id (must be either 26 or 27)
 *   - date: (string) Date in a parseable format
 *   - client: (int) Client ID
 *   - service: (int) Service ID
 * 
 * Response:
 *   JSON object with status and message.
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php'); // Adjust path if needed.
session_start();

// NOTE: Removed authentication check for public access.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

if (!$selectedValue || !$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Ensure the value is valid for TB screening (26 for Y, 27 for N)
if (!in_array($selectedValue, [26, 27])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid selection for TB screening']);
    exit;
}

$query = "SELECT * FROM evaluations_old 
          WHERE client_id = $client 
            AND date = '$date' 
            AND user_id = $user_id 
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
                      AND user_id = $user_id 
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
?>
