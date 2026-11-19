<?php

/**
 * updateOtherProblems.php
 * 
 * Handles insert/update/retrieve of "Autres problèmes" indicators (pcmid 180–189)
 * Includes value and optional comment (for pcmid 189).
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
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid, value, comment FROM evaluations 
              WHERE client_id = $client AND date = '$date' AND user_id = $user_id 
              AND pcmid IN (180, 181, 182, 183, 184, 185, 186, 187, 188, 189, 395)";
    $result = mysqli_query($link, $query);
    $data = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $data[intval($row['pcmid'])] = [
            'value' => $row['value'],
            'comment' => $row['comment']
        ];
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
$value = $_GET['value'] ?? null;
$comment = isset($_GET['comment']) ? mysqli_real_escape_string($link, $_GET['comment']) : '';

if (!$pcmid || $value === null) {
    echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value']);
    exit;
}

$exists = mysqli_query($link, "SELECT id FROM evaluations 
    WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    if ($value === '0' || $value === '') {
        mysqli_query($link, "DELETE FROM evaluations 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
    } else {
        mysqli_query($link, "UPDATE evaluations 
            SET value = '$value', comment = '$comment' 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    }
} else {
    if ($value !== '' && $value !== '0') {
        $insert = "INSERT INTO evaluations 
            (client_id, page, pcmid, value, comment, date, user_id) 
            VALUES ($client, 1, $pcmid, '$value', '$comment', '$date', $user_id)";
        mysqli_query($link, $insert);
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'No insert performed']);
    }
}
