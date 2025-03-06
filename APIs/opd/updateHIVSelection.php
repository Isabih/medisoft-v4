<?php
    /**
     * updateHIVSelection.php
     *
     * API endpoint to update or insert an HIV screening selection.
     * HIV screening selections correspond to indicator IDs:
     *    28: Positif
     *    29: Négatif
     *    30: Pas fait
     *
     * Expected GET parameters:
     *   - value: (int) Selected indicator id (must be 28, 29, or 30)
     *   - date: (string) Date (e.g., "2025-03-03")
     *   - client: (int) Client ID
     *   - service: (int) Service ID
     *
     * Response:
     *   JSON object with status and message.
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust the path as necessary.
    session_start();

    // NOTE: Authentication check removed for public access/testing.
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

    // Validate that the selected value is one of the valid HIV screening indicator IDs
    if (!in_array($selectedValue, [28, 29, 30])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid selection for HIV screening']);
        exit;
    }

    // Check if an evaluation record already exists for this client, date, and group (indicator_id in 28,29,30)
    $query = "SELECT * FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND user_id = $user_id 
                AND indicator_id IN (28,29,30)";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($qry) > 0) {
        // Update the existing record with the new HIV screening selection.
        $updateQuery = "UPDATE evaluations_old 
                        SET indicator_id = $selectedValue 
                        WHERE client_id = $client 
                          AND date = '$date' 
                          AND user_id = $user_id 
                          AND indicator_id IN (28,29,30)";
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated HIV screening selection to ' . $selectedValue]);
    } else {
        // Insert a new record for HIV screening selection.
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
?>
