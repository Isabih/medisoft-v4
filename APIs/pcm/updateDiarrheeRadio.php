<?php
/**
     * updateDiarrheeRadio.php
     *
     * API endpoint to update, insert, or retrieve the Diarrhée radio selection.
     * Allowed indicator IDs:
     *   240: Oui
     *   241: No
     *
     * For update/insert mode (default):
     *   Expected GET parameters:
     *     - value: (int) Selected indicator id (240 for Oui, 241 for No)
     *     - date: (string) Date in a parseable format (e.g., "2025-03-03")
     *     - client: (int) Client ID
     *     - service: (int) Service ID (optional)
     *     - If value==241, an additional parameter "days" is expected containing the number of days.
     *
     * For retrieval mode:
     *   Expected GET parameters:
     *     - action: "get"
     *     - date, client, (service optional)
     *
     * Response:
     *   - In update/insert mode: JSON with status and message.
     *   - In retrieval mode: JSON with status, "selected" (indicator id), and "days" (if available, only for indicator 241).
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust path if needed.
    session_start();

    // For testing purposes, authentication is not enforced.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve common parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : 0; // optional

    if (!$date || !$client) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
        exit;
    }
    $date = date('Y-m-d', strtotime($date));

    // Define allowed indicator IDs.
    $allowed = [240, 241];

    // Retrieval mode.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid, value FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid IN (" . implode(",", $allowed) . ")
                  LIMIT 1";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) > 0) {
            $row = mysqli_fetch_assoc($qry);
            echo json_encode([
                'status'   => 'success',
                'selected' => intval($row['pcmid']),
                'days'     => $row['value'] // May be null if not applicable.
            ]);
        } else {
            echo json_encode(['status' => 'success', 'selected' => null, 'days' => ""]);
        }
        exit;
    }

    // Update/Insert mode.
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    if (!$selectedValue) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: value']);
        exit;
    }

    // Validate selected value.
    if (!in_array($selectedValue, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid selection for Diarrhée radio']);
        exit;
    }

    // For "No" (indicator 241), get the days value.
    $days = "";
    if ($selectedValue === 241) {
        $days = isset($_GET['days']) ? $_GET['days'] : "";
    }

    // Check if a record exists for this question (record with pcmid in [240,241]) for this client and date.
    $query = "SELECT * FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date'
                AND pcmid IN (240,241)";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }

    if (mysqli_num_rows($qry) > 0) {
        // Update the existing record.
        if ($selectedValue === 240) {
            // When "Oui" is selected, update pcmid to 240 and clear the days value.
            $updateQuery = "UPDATE evaluations_red 
                            SET pcmid = 240, value = NULL
                            WHERE client_id = $client 
                              AND date = '$date'
                              AND pcmid IN (240,241)";
        } else {
            // When "No" is selected, update pcmid to 241 and update value with days.
            $updateQuery = "UPDATE evaluations_red 
                            SET pcmid = 241, value = '" . mysqli_real_escape_string($link, $days) . "'
                            WHERE client_id = $client 
                              AND date = '$date'
                              AND pcmid IN (240,241)";
        }
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated Diarrhée selection to ' . $selectedValue]);
    } else {
        // Insert a new record.
        if ($selectedValue === 240) {
            $insertQuery = "INSERT INTO evaluations_red 
                            (client_id, page, pcmid, value, comment, date, user_id)
                            VALUES ($client, 1, 240, NULL, '', '$date', $user_id)";
        } else {
            $insertQuery = "INSERT INTO evaluations_red 
                            (client_id, page, pcmid, value, comment, date, user_id)
                            VALUES ($client, 1, 241, '" . mysqli_real_escape_string($link, $days) . "', '', '$date', $user_id)";
        }
        $insert = mysqli_query($link, $insertQuery);
        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Inserted Diarrhée selection as ' . $selectedValue]);
    }
?>
