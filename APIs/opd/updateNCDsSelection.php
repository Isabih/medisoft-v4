<?php
    /**
     * updateNCDsSelection.php
     * 
     * API endpoint to update, insert, or retrieve an NCDs screening selection.
     * NCDs screening selections correspond to indicator IDs:
     *   31: Positif (with comment from the input box)
     *   32: Négatif
     *   33: Pas fait
     *   34: Pas Applicable
     * 
     * For update/insert mode (default):
     *   Expected GET parameters:
     *     - value: (int) Selected indicator id (must be one of 31,32,33,34)
     *     - date: (string) Date (e.g., "2025-03-03")
     *     - client: (int) Client ID
     *     - service: (int) Service ID
     *     - comment: (string) Optional comment (only applicable for indicator 31)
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
    include('../../link.php'); // Adjust path if needed.
    session_start();

    // For testing, authentication is removed.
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

    // Retrieval mode: return the current NCDs selection and comment (if any).
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT indicator_id, comment FROM evaluations_old 
                  WHERE client_id = $client 
                    AND date = '$date' 
                    AND user_id = $user_id 
                    AND indicator_id IN (31,32,33,34)
                  LIMIT 1";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) > 0) {
            $row = mysqli_fetch_assoc($qry);
            echo json_encode(['status' => 'success', 'selected' => intval($row['indicator_id']), 'comment' => $row['comment']]);
        } else {
            echo json_encode(['status' => 'success', 'selected' => null, 'comment' => '']);
        }
        exit;
    }

    // Update/insert mode:
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    if (!$selectedValue) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
        exit;
    }
    if (!in_array($selectedValue, [31,32,33,34])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid selection for NCDs screening']);
        exit;
    }

    // Get comment (if provided) for indicator 31.
    $comment = isset($_GET['comment']) ? $_GET['comment'] : '';

    // Check if a record already exists for this client, date, and group (NCDs screening).
    $query = "SELECT * FROM evaluations_old 
              WHERE client_id = $client 
                AND date = '$date' 
                AND user_id = $user_id 
                AND indicator_id IN (31,32,33,34)";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($qry) > 0) {
        // Update existing record.
        if ($selectedValue == 31) {
            // For Positif, update both the indicator_id and the comment.
            $updateQuery = "UPDATE evaluations_old 
                            SET indicator_id = $selectedValue, comment = '" . mysqli_real_escape_string($link, $comment) . "'
                            WHERE client_id = $client 
                              AND date = '$date' 
                              AND user_id = $user_id 
                              AND indicator_id IN (31,32,33,34)";
        } else {
            // For other options, update the indicator_id and clear comment.
            $updateQuery = "UPDATE evaluations_old 
                            SET indicator_id = $selectedValue, comment = ''
                            WHERE client_id = $client 
                              AND date = '$date' 
                              AND user_id = $user_id 
                              AND indicator_id IN (31,32,33,34)";
        }
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated NCDs screening selection to ' . $selectedValue]);
    } else {
        // Insert new record.
        if ($selectedValue == 31) {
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
        echo json_encode(['status' => 'success', 'message' => 'Inserted new NCDs screening selection with ' . $selectedValue]);
    }
?>
