<?php
    /**
     * updateAllaitement.php
     * 
     * API endpoint for the "Evaluer l'allaitement" section.
     * This endpoint works with the evaluations_yellow table.
     *
     * Functionality:
     * - Update/Insert/Delete mode (default):
     *     * When a checkbox is checked (parameter "checked" = "true"), insert a record with the given indicator ID.
     *     * When a checkbox is unchecked ("checked" = "false"), delete the record.
     *
     * - Retrieval mode:
     *     When the GET parameter action=get is passed (with date and client),
     *     the endpoint returns an array of all indicator IDs (pcmid) currently stored for this client and date.
     *
     * Expected GET parameters for update/insert/delete:
     *     - value: (int) The indicator ID (allowed IDs: 361, 362, 363, 364, 365, 366, 367, 368, 369, 370)
     *     - date: (string) The date in a parseable format (e.g., "2025-03-03")
     *     - client: (int) Client ID
     *     - service: (int) Service ID (optional)
     *     - checked: ("true" or "false") Indicates whether the checkbox is checked or unchecked.
     *
     * Expected GET parameters for retrieval mode:
     *     - action: "get"
     *     - date, client
     *
     * Response:
     *     In update/insert/delete mode: JSON with status and message.
     *     In retrieval mode: JSON with status and a "selected" array containing all checked indicator IDs.
     */

    header('Content-Type: application/json');
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    include('../../../link.php'); // Adjust path if needed.
    session_start();

    // For testing purposes, authentication is not enforced.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve required parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : 0; // Optional; not used in this table

    if (!$date || !$client) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
        exit;
    }

    $date = date('Y-m-d', strtotime($date));

    // Define the allowed indicator IDs for this section.
    $allowed = [361, 362, 363, 364, 365, 366, 367, 368, 369, 370];

    // Retrieval mode: If action=get, return all checked indicator IDs for this client and date.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid FROM evaluations_yellow 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid IN (" . implode(",", $allowed) . ")";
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

    // Update/Insert/Delete mode:
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    $checked = isset($_GET['checked']) ? $_GET['checked'] : null;

    if (!$selectedValue || $checked === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or checked']);
        exit;
    }

    // Validate allowed indicator.
    if (!in_array($selectedValue, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid indicator value']);
        exit;
    }

    if ($checked === "true") {
        // Insert mode: Insert if record not exists.
        $query = "SELECT * FROM evaluations_yellow 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid = $selectedValue";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) == 0) {
            $insertQuery = "INSERT INTO evaluations_yellow 
                            (client_id, page, pcmid, value, comment, date, user_id)
                            VALUES ($client, 1, $selectedValue, NULL, '', '$date', $user_id)";
            $insert = mysqli_query($link, $insertQuery);
            if (!$insert) {
                echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Inserted checkbox for indicator ' . $selectedValue]);
        } else {
            echo json_encode(['status' => 'success', 'message' => 'Checkbox already inserted for indicator ' . $selectedValue]);
        }
    } elseif ($checked === "false") {
        // Delete mode: Delete the record if it exists.
        $deleteQuery = "DELETE FROM evaluations_yellow 
                        WHERE client_id = $client 
                          AND date = '$date'
                          AND pcmid = $selectedValue";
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
