<?php

/**
 * updateFaitLe.php
 * 
 * API to insert, update, and retrieve evaluation data for the "Fait le (date): résultats" section.
 * This handles pcmid values from 301 to 306.
 */

header('Content-Type: application/json');
include(__DIR__ . '/../../link.php');
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;
$type = $_GET['type'] ?? 'checkbox';
$action = $_GET['action'] ?? null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters.']);
    exit;
}

$valid_pcmids = range(301, 306);

// === RETRIEVE CHECKED PCMIDS ===
if ($action === 'get') {
    $query = "SELECT pcmid FROM evaluations_red 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid IN (" . implode(',', $valid_pcmids) . ")";

    $result = mysqli_query($link, $query);
    $selected = [];

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $selected[] = intval($row['pcmid']);
        }
    }

    echo json_encode(['status' => 'success', 'selected' => $selected]);
    exit;
}

// === INSERT OR DELETE ===
$pcmid = isset($_GET['value']) ? intval($_GET['value']) : null;
$isChecked = ($_GET['checked'] ?? 'false') === 'true';

if (!$pcmid || !in_array($pcmid, $valid_pcmids)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid pcmid']);
    exit;
}

if ($isChecked) {
    // Check if exists
    $check = "SELECT id FROM evaluations_red 
              WHERE client_id = $client AND date = '$date' AND pcmid = $pcmid AND user_id = $user_id";
    $result = mysqli_query($link, $check);

    if (mysqli_num_rows($result) > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Already exists']);
        exit;
    }

    // Insert new record
    $insert = "INSERT INTO evaluations_red (client_id, page, pcmid, value, comment, date, user_id) 
               VALUES ($client, 1, $pcmid, '', '', '$date', $user_id)";
    if (mysqli_query($link, $insert)) {
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . mysqli_error($link)]);
    }
} else {
    // Delete record
    $delete = "DELETE FROM evaluations_red 
               WHERE client_id = $client AND date = '$date' AND pcmid = $pcmid AND user_id = $user_id";
    if (mysqli_query($link, $delete)) {
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Delete failed: ' . mysqli_error($link)]);
    }
}
