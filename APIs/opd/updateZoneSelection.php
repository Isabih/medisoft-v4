<?php
/**
     * updateZoneSelection.php
     * 
     * API endpoint to update or insert a Zone selection.
     * Zone selections correspond to indicator IDs: 39, 40, 41.
     * 
     * Expected GET parameters:
     *   - value: (int) Selected indicator id (must be one of 39, 40, 41)
     *   - date: (string) Date in a parseable format (e.g., 2025-03-03)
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

    // Ensure the user is authenticated.
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
        exit;
    }

    // Retrieve and validate parameters.
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : null;
    $user_id = $_SESSION['user_id'];

    if (!$selectedValue || !$date || !$client || !$service) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
        exit;
    }

    $date = date('Y-m-d', strtotime($date));

    // Ensure the value is valid for Zone (39, 40, or 41)
    if (!in_array($selectedValue, [39, 40, 41])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid selection for zone']);
        exit;
    }

    // Check for an existing evaluation record for this client, date, and user 
    // where the indicator is one of the zone options.
    $query = "SELECT * FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND user_id = $user_id 
                AND indicator_id IN (39,40,41)";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($qry) > 0) {
        // Update the existing record with the new zone selection.
        $updateQuery = "UPDATE evaluations_old 
                        SET indicator_id = $selectedValue 
                        WHERE client_id = $client 
                          AND date = '$date' 
                          AND user_id = $user_id 
                          AND indicator_id IN (39,40,41)";
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated zone selection to ' . $selectedValue]);
    } else {
        // Insert a new record if none exists.
        $insertQuery = "INSERT INTO evaluations_old 
                        (client_id, page, indicator_id, value, comment, date, service, user_id)
                        VALUES ($client, 1, $selectedValue, NULL, '', '$date', $service, $user_id)";
        $insert = mysqli_query($link, $insertQuery);
        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Inserted new zone selection with ' . $selectedValue]);
}
?>
