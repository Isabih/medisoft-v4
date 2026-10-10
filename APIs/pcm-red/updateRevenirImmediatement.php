<?php

/**
 * updateRevenirImmediatement.php
 * 
 * API to handle insert/update/delete and retrieve operations for "Quand revenir Immédiatement".
 * Works with table: evaluations_red
 * 
 * Supported operations:
 * - Insert/update on checkbox checked (checked=true)
 * - Delete on checkbox unchecked (checked=false)
 * - Retrieve on GET[action=get]
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php');
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$date = isset($_GET['date']) ? $_GET['date'] : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : 0;

if (!$date || !$client) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: date or client']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Allowed indicators for "Quand revenir Immédiatement"
$allowed = [293, 294, 295, 296, 297, 298];

// ✅ Retrieval
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations_red 
              WHERE client_id = $client 
              AND date = '$date'
              AND pcmid IN (" . implode(",", $allowed) . ")";
    $result = mysqli_query($link, $query);

    if (!$result) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($link)]);
        exit;
    }

    $selected = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $selected[] = intval($row['pcmid']);
    }

    echo json_encode(['status' => 'success', 'selected' => $selected]);
    exit;
}

// ✅ Insert / Delete
$selectedValue = isset($_GET['value']) ? intval($_GET['value']) : null;
$checked = isset($_GET['checked']) ? $_GET['checked'] : null;

if (!$selectedValue || $checked === null) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters: value or checked']);
    exit;
}

if (!in_array($selectedValue, $allowed)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid indicator value']);
    exit;
}

if ($checked === "true") {
    // Insert if not exists
    $checkQuery = "SELECT id FROM evaluations_red 
                   WHERE client_id = $client 
                   AND date = '$date' 
                   AND pcmid = $selectedValue";
    $exists = mysqli_query($link, $checkQuery);

    if (mysqli_num_rows($exists) === 0) {
        $insertQuery = "INSERT INTO evaluations_red (client_id, page, pcmid, value, comment, date, user_id) 
                        VALUES ($client, 1, $selectedValue, NULL, '', '$date', $user_id)";
        $insert = mysqli_query($link, $insertQuery);

        if (!$insert) {
            echo json_encode(['status' => 'error', 'message' => 'Insert error: ' . mysqli_error($link)]);
            exit;
        }

        echo json_encode(['status' => 'success', 'message' => 'Inserted indicator ' . $selectedValue]);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Indicator ' . $selectedValue . ' already exists']);
    }
} elseif ($checked === "false") {
    // Delete if exists
    $deleteQuery = "DELETE FROM evaluations_red 
                    WHERE client_id = $client 
                    AND date = '$date' 
                    AND pcmid = $selectedValue";
    $delete = mysqli_query($link, $deleteQuery);

    if (!$delete) {
        echo json_encode(['status' => 'error', 'message' => 'Delete error: ' . mysqli_error($link)]);
        exit;
    }

    echo json_encode(['status' => 'success', 'message' => 'Deleted indicator ' . $selectedValue]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid checked value']);
}
