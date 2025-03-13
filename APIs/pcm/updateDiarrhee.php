<?php
/**
 * updateDiarrhee.php
 *
 * API endpoint to handle "Diarrhée" checkboxes.
 * This endpoint works with the evaluations_red table.
 *
 * Functionality:
 * - For type="checkbox": When a checkbox is checked (checked="true") insert a record,
 *   when unchecked (checked="false") delete it.
 * - For type="radio_oui_no": This branch handles the special Oui/No radio buttons.
 *   It always works on indicator 240. When "Oui" is selected, no days value is provided;
 *   when "No" is selected, the parameter "days" holds the number of days.
 *   In either case, if a record exists for indicator 240, it is updated (its "value" field
 *   is set to the provided days string, which is empty for "Oui"); otherwise, a new record is inserted.
 *
 * - In retrieval mode (action=get), the endpoint returns all records for allowed indicators.
 *
 * Allowed indicators for this section: 240, 243, 244, 245, 246, 247, 248, 249, 250, 251, 252, 253, 254.
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php'); // Adjust path if needed.
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : 0; // optional

if (!$date || !$client) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Allowed indicator IDs for Diarrhée section.
$allowed = [240,243,244,245,246,247,248,249,250,251,252,253,254];

// Retrieval mode.
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid, value FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date'
                AND pcmid IN (" . implode(',', $allowed) . ")";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    $records = [];
    while ($row = mysqli_fetch_assoc($qry)) {
        $records[] = [
            'pcmid' => intval($row['pcmid']),
            'value' => $row['value']
        ];
    }
    echo json_encode(['status' => 'success', 'selected' => $records]);
    exit;
}

// Update/Insert/Delete mode.
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
$type = isset($_GET['type']) ? $_GET['type'] : null;

if (!$selectedValue || !$type) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or type']);
    exit;
}

if (!in_array($selectedValue, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Indicator not allowed in this section']);
    exit;
}

// --- New branch for radio Oui/No ---
if ($type === "radio_oui_no") {
    // For the Oui/No pair, we always work on indicator 240.
    // Parameter "days" is passed; if empty then "Oui" was selected,
    // if non-empty then "No" was selected.
    $days = isset($_GET['days']) ? $_GET['days'] : "";
    $query = "SELECT * FROM evaluations_red 
              WHERE client_id = $client 
                AND date = '$date' 
                AND pcmid = 240";
    $qry = mysqli_query($link, $query);
    if (!$qry) {
        echo json_encode(['status' => 'error', 'message' => 'Database query error: ' . mysqli_error($link)]);
        exit;
    }
    if (mysqli_num_rows($qry) > 0) {
        // Update the record with new days value (empty for Oui, non-empty for No).
        $updateQuery = "UPDATE evaluations_red 
                        SET value = '" . mysqli_real_escape_string($link, $days) . "'
                        WHERE client_id = $client 
                          AND date = '$date'
                          AND pcmid = 240";
        $update = mysqli_query($link, $updateQuery);
        if (!$update) {
            echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Updated Diarrhée record (240) with days: ' . $days]);
    } else {
        // Insert new record.
        $insertQuery = "INSERT INTO evaluations_red 
                        (client_id, page, pcmid, value, comment, date, user_id)
                        VALUES ($client, 1, 240, '" . mysqli_real_escape_string($link, $days) . "', '', '$date', $user_id)";
        $insert = mysqli_query($link, $insertQuery);
        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Database insert error: ' . mysqli_error($link)]);
            exit;
        }
        echo json_encode(['status' => 'success', 'message' => 'Inserted Diarrhée record (240) with days: ' . $days]);
    }
    exit;
}

// Existing branch for type="checkbox"
if ($type === "checkbox") {
    $checked = isset($_GET['checked']) ? $_GET['checked'] : null;
    if ($checked === null) {
        echo json_encode(['status' => 'error', 'message' => 'Missing parameter: checked']);
        exit;
    }
    if ($checked === "true") {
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
            echo json_encode(['status' => 'success', 'message' => 'Checkbox already inserted for indicator ' . $selectedValue]);
        }
    } elseif ($checked === "false") {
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
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid type parameter']);
?>
