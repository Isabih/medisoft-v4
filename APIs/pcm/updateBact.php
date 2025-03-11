<?php
    /**
     * updateBact.php
     *
     * API endpoint to handle bacterial infection/serious illness checkboxes.
     * This endpoint works with the evaluations_red table.
     *
     * Functionality:
     * - Update/Insert mode (default): 
     *     When a checkbox is checked (parameter "checked" = "true"), insert a record with the given indicator ID.
     *     When a checkbox is unchecked ("checked" = "false"), delete the record.
     *
     * - Retrieval mode:
     *     When the GET parameter action=get is passed, return an array of all indicator IDs (pcmid)
     *     currently stored for the given client and date.
     *
     * Expected GET parameters for update/insert/delete:
     *     - value: (int) The indicator ID (e.g., 223, 224, 226, ... 239)
     *     - date: (string) The date (e.g., "2025-03-03")
     *     - client: (int) The client ID
     *     - service: (int) Service ID (if applicable; may be ignored in this table)
     *     - checked: ("true" or "false") Indicates whether the box is being checked or unchecked.
     *
     * Expected GET parameters for retrieval mode:
     *     - action: "get"
     *     - date, client (service can be omitted)
     *
     * Response:
     *     In update/insert/delete mode: JSON with status and message.
     *     In retrieval mode: JSON with status and a "selected" array containing all checked indicator IDs.
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust path as necessary.
    session_start();

    // For testing purposes, authentication is not enforced.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve common parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;

    if (!$date || !$client) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
        exit;
    }

    $date = date('Y-m-d', strtotime($date));

    // Retrieval mode: If action=get, return all checked indicator IDs for this client and date.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date'";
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
    $service = isset($_GET['service']) ? intval($_GET['service']) : 0; // Service optional here.
    $checked = isset($_GET['checked']) ? $_GET['checked'] : null;

    if (!$selectedValue || $checked === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or checked']);
        exit;
    }

    // For safety, you might want to validate that the indicator id is within your allowed set.
    // Allowed indicator IDs (for example): 223, 224, 226, 228, 229, 230, 231, 232, 233, 234, 235, 236, 237, 238, 239
    $allowed = [223,224,226,228,229,230,231,232,233,234,235,236,237,238,239];
    if (!in_array($selectedValue, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid indicator value']);
        exit;
    }

    if ($checked === "true") {
        // Insert mode: Insert a new record if not already present.
        $query = "SELECT * FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date' 
                    AND pcmid = $selectedValue";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) == 0) {
            // Not present: Insert it.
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
        // Delete mode: Delete the record if it exists.
        $deleteQuery = "DELETE FROM evaluations_red 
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
