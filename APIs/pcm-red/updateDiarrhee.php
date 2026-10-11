<?php

/**
 * updateDiarrhee.php
 * Handles insert, update, and retrieve for Diarrhée section (indicators 240–254).
 */

header('Content-Type: application/json');
error_reporting(1);
include(__DIR__ . '/../../link.php');
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

// Fetch Mode
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $data = [];
    $query = "SELECT pcmid, value, comment FROM evaluations_red WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid BETWEEN 240 AND 254";
    $result = mysqli_query($link, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $data[] = [
            'pcmid' => intval($row['pcmid']),
            'value' => $row['value'],
            'comment' => $row['comment']
        ];
    }
    echo json_encode(['status' => 'success', 'selected' => $data]);
    exit;
}

// Update or Insert
$pcmid = isset($_GET['value']) ? intval($_GET['value']) : null;
$type = $_GET['type'] ?? 'checkbox';
$days = $_GET['days'] ?? '';

if (!$pcmid) {
    echo json_encode(['status' => 'error', 'message' => 'Missing indicator value']);
    exit;
}

// Special handling for Diarrhée radio group (pcmid 240 only)
if ($type === 'radio_oui_no' && $pcmid == 240) {
    $existing = mysqli_query($link, "SELECT id FROM evaluations_red WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = 240");

    if (mysqli_num_rows($existing) > 0) {
        if ($days === '' || $days === null) {
            // User selected "Oui" — clear value
            mysqli_query($link, "UPDATE evaluations_red SET value = '', comment = '' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = 240");
        } else {
            mysqli_query($link, "UPDATE evaluations_red SET value = '$days', comment = '' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = 240");
        }
    } else {
        $insertValue = ($days === '' || $days === null) ? "" : $days;
        mysqli_query($link, "INSERT INTO evaluations_red (client_id, page, pcmid, value, comment, date, user_id) VALUES ($client, 1, 240, '$insertValue', '', '$date', $user_id)");
    }
    echo json_encode(['status' => 'success', 'message' => 'Diarrhée radio updated']);
    exit;
}

// Checkbox or other updates (240-254 except 240 radio)
$checked = $_GET['checked'] ?? 'false';
$exists = mysqli_query($link, "SELECT id FROM evaluations_red WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if ($checked === 'true') {
    if (mysqli_num_rows($exists) == 0) {
        mysqli_query($link, "INSERT INTO evaluations_red (client_id, page, pcmid, value, comment, date, user_id) VALUES ($client, 1, $pcmid, '1', '', '$date', $user_id)");
    }
    echo json_encode(['status' => 'success', 'message' => 'Checked']);
} else {
    if (mysqli_num_rows($exists) > 0) {
        mysqli_query($link, "DELETE FROM evaluations_red WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
    }
    echo json_encode(['status' => 'success', 'message' => 'Unchecked']);
}
exit;
