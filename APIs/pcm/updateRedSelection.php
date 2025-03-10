<?php
    /**
     * updateRedSelection.php
     * 
     * API endpoint to update, delete, or retrieve a Red checkbox selection.
     * This endpoint handles selections in the evaluations_red table for red checkboxes.
     * 
     * For update mode (toggle checkbox state):
     *   Expected GET parameters:
     *     - action: "update"
     *     - value: (int) the pcmid (e.g., 220 for NC or 221 for AC)
     *     - date: (string) Date in a parseable format (e.g., "2025-03-03")
     *     - client: (int) Client ID
     *     - checked: (int) 1 if the checkbox is checked, 0 if unchecked.
     * 
     * For retrieval mode:
     *   Expected GET parameters:
     *     - action: "get"
     *     - value: (int) the pcmid
     *     - date: (string) Date
     *     - client: (int) Client ID
     * 
     * Response:
     *   - In update mode, returns a JSON object with status and message.
     *   - In retrieval mode, returns a JSON object with a "checked" boolean.
     */

    header('Content-Type: application/json');
    error_reporting(1);
    include('../../link.php'); // Adjust path if needed.
    session_start();

    // For testing, authentication is not required.
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

    // Retrieve common parameters.
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $client = isset($_GET['client']) ? intval($_GET['client']) : null;
    $value = isset($_GET['value']) ? intval($_GET['value']) : null;

    if (!$date || !$client || !$value) {
        echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date, client, or value']);
        exit;
    }
    $date = date('Y-m-d', strtotime($date));

    // Check mode: update or get.
    if (isset($_GET['action']) && $_GET['action'] === 'get') {
        // Retrieval mode: check if a record exists for this client, date, and pcmid.
        $query = "SELECT * FROM evaluations_red 
                  WHERE client_id = $client 
                    AND date = '$date' 
                    AND pcmid = $value";
        $qry = mysqli_query($link, $query);
        if (!$qry) {
            echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
            exit;
        }
        $checked = (mysqli_num_rows($qry) > 0) ? true : false;
        echo json_encode(['status' => 'success', 'checked' => $checked]);
        exit;
    } elseif (isset($_GET['action']) && $_GET['action'] === 'update') {
        // Update mode: we require a "checked" parameter.
        if (!isset($_GET['checked'])) {
            echo json_encode(['status' => 'error', 'message' => 'Missing required parameter: checked']);
            exit;
        }
        $checked = intval($_GET['checked']); // 1 for checked, 0 for unchecked.
        
        if ($checked === 1) {
            // Insert record if not exists.
            $selectQuery = "SELECT * FROM evaluations_red 
                            WHERE client_id = $client 
                              AND date = '$date' 
                              AND pcmid = $value";
            $selectQry = mysqli_query($link, $selectQuery);
            if (!$selectQry) {
                echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
                exit;
            }
            if (mysqli_num_rows($selectQry) == 0) {
                $insertQuery = "INSERT INTO evaluations_red (client_id, date, pcmid, user_id)
                                VALUES ($client, '$date', $value, $user_id)";
                $insert = mysqli_query($link, $insertQuery);
                if (!$insert) {
                    echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
                    exit;
                }
                echo json_encode(['status' => 'success', 'message' => 'Inserted record for pcmid ' . $value]);
                exit;
            } else {
                echo json_encode(['status' => 'success', 'message' => 'Record already exists for pcmid ' . $value]);
                exit;
            }
        } else {
            // Delete record if exists.
            $deleteQuery = "DELETE FROM evaluations_red 
                            WHERE client_id = $client 
                              AND date = '$date' 
                              AND pcmid = $value";
            $delete = mysqli_query($link, $deleteQuery);
            if (!$delete) {
                echo json_encode(['status' => 'error', 'message' => 'Database delete error: ' . mysqli_error($link)]);
                exit;
            }
            echo json_encode(['status' => 'success', 'message' => 'Deleted record for pcmid ' . $value]);
            exit;
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid action parameter']);
        exit;
    }
?>
