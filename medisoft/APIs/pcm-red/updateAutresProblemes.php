<?php
    /**
     * updateAutresProblemes.php
     * 
     * API endpoint to update, insert, or retrieve the "Autres problèmes" text input.
     * This endpoint works with the evaluations_red table.
     *
     * For update/insert mode (default):
     *   Expected GET parameters:
     *     - value: (int) The indicator ID (must be 289)
     *     - date: (string) Date in a parseable format (e.g., "2025-03-03")
     *     - client: (int) Client ID
     *     - service: (int) Service ID (optional; not used in this table)
     *     - type: must be "text"
     *     - data: (string) The text entered by the user.
     *
     * For retrieval mode:
     *   Expected GET parameters:
     *     - action: "get"
     *     - date, client, (service optional)
     *
     * Response:
     *   - In update/insert mode: JSON with status and message.
     *   - In retrieval mode: JSON with status and a "record" object containing "pcmid" and "value".
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust path if needed.
    session_start();

    // For testing, we do not enforce authentication.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve common parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $service = isset($_GET['service']) ? intval($_GET['service']) : 0; // Not used

    if (!$date || !$client) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
        exit;
    }
    $date = date('Y-m-d', strtotime($date));

    // Allowed indicator for this section.
    $allowed = [289];

    // Retrieval mode: If action=get, return the saved record for indicator 289.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        $query = "SELECT pcmid, value FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid = 289
                  LIMIT 1";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) > 0) {
            $row = mysqli_fetch_assoc($qry);
            echo json_encode([
                'status' => 'success',
                'record' => [
                    'pcmid' => intval($row['pcmid']),
                    'value' => $row['value']
                ]
            ]);
        } else {
            echo json_encode(['status' => 'success', 'record' => null]);
        }
        exit;
    }

    // Update/Insert mode:
    $selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
    $type = isset($_GET['type']) ? $_GET['type'] : null;

    if (!$selectedValue || !$type) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or type']);
        exit;
    }

    // Validate that the indicator is allowed.
    if (!in_array($selectedValue, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Indicator not allowed in this section']);
        exit;
    }

    if ($type === "text") {
        $data = isset($_GET['data']) ? $_GET['data'] : "";
        // Check if a record exists for this indicator.
        $query = "SELECT * FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date'
                    AND pcmid = $selectedValue";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        if (mysqli_num_rows($qry) > 0) {
            // Update the record.
            $updateQuery = "UPDATE evaluations_red 
                            SET value = '" . mysqli_real_escape_string($link, $data) . "'
                            WHERE client_id = $client 
                              AND date = '$date'
                              AND pcmid = $selectedValue";
            $update = mysqli_query($link, $updateQuery);
            if (!$update) {
                echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Updated text input for indicator ' . $selectedValue]);
        } else {
            // Insert a new record.
            $insertQuery = "INSERT INTO evaluations_red 
                            (client_id, page, pcmid, value, comment, date, user_id)
                            VALUES ($client, 1, $selectedValue, '" . mysqli_real_escape_string($link, $data) . "', '', '$date', $user_id)";
            $insert = mysqli_query($link, $insertQuery);
            if (!$insert) {
                echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Inserted text input for indicator ' . $selectedValue]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid type parameter']);
    }
?>
