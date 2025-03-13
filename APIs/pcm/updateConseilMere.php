<?php
    /**
     * updateConseilMere.php
     * 
     * API endpoint to update, insert, or retrieve the "Conseiller la mère" checkboxes.
     * This endpoint works with the evaluations_red table.
     *
     * Functionality:
     * - In update/insert/delete mode (default):
     *   * When a checkbox is checked (parameter "checked" = "true"), a record is inserted
     *     with the given indicator ID.
     *   * When a checkbox is unchecked ("checked" = "false"), the corresponding record is deleted.
     *
     * - In retrieval mode:
     *   When the GET parameter action=get is passed (with date and client),
     *   the endpoint returns an array of all indicator IDs (pcmid) that are currently stored.
     *
     * Expected GET parameters for update/insert/delete:
     *   - value: (int) The indicator ID (allowed values: 290, 291, 296, 292)
     *   - date: (string) Date in a parseable format (e.g., "2025-03-03")
     *   - client: (int) Client ID
     *   - service: (int) Service ID (optional; not used in this table)
     *   - checked: ("true" or "false") Indicates whether the box is being checked or unchecked.
     *
     * Expected GET parameters for retrieval mode:
     *   - action: "get"
     *   - date, client, (service optional)
     *
     * Response:
     *   - In update/insert/delete mode: JSON with status and a message.
     *   - In retrieval mode: JSON with status and a "selected" array containing all checked indicator IDs.
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust path if needed.
    session_start();

    // Authentication is not enforced for testing.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve required parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : 0;

    if (!$date || !$client) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
        exit;
    }
    $date = date('Y-m-d', strtotime($date));

    // Define allowed indicator IDs for "Conseiller la mère".
    $allowed = [290, 291, 296, 292];

    // Retrieval mode: Return all stored indicator IDs for this section.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid FROM evaluations_red 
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

    // Update/Insert/Delete mode.
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    $checked = isset($_GET['checked']) ? $_GET['checked'] : null;

    if (!$selectedValue || $checked === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or checked']);
        exit;
    }

    // Validate the selected indicator.
    if (!in_array($selectedValue, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid indicator value']);
        exit;
    }

    if ($checked === "true") {
        // Insert if not already present.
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
            echo json_encode(['status' => 'success', 'message' => 'Checkbox already exists for indicator ' . $selectedValue]);
        }
    } elseif ($checked === "false") {
        // Delete the record.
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
