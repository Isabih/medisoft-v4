<?php

/**
 * updateNutritionEvaluation.php
 * 
 * Handles retrieval and update of alimentation-related evaluations (pcmid 169–179).
 * Supports:
 * - Radio/Checkbox: use 'value' parameter (0/1 or numeric)
 * - Input/Select fields: use 'value' or 'comment' based on field type
 * 
 * GET parameters:
 * - action=get  -> fetch all data
 * - pcmid       -> indicator id (169–179)
 * - value       -> value for input/checkbox/radio (optional)
 * - comment     -> text for select/text (optional)
 * - client, date, service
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
    $data = [];
    $query = "SELECT pcmid, value, comment FROM evaluations 
              WHERE client_id = $client AND date = '$date' AND user_id = $user_id 
              AND pcmid BETWEEN 169 AND 179";
    $result = mysqli_query($link, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $data[$row['pcmid']] = $row['comment'] !== '' ? $row['comment'] : $row['value'];
    }
    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
$value = $_GET['value'] ?? null;
$comment = $_GET['comment'] ?? '';

if (!$pcmid || ($value === null && $comment === '')) {
    echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value/comment']);
    exit;
}

// Determine field type
$isCommentField = in_array($pcmid, [173, 176, 177]);

// Check if record exists
$check = mysqli_query($link, "SELECT id FROM evaluations 
    WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($check) > 0) {
    if ($value === '0' || $value === '' || $value === 'null') {
        // Delete record if deselected or cleared
        mysqli_query($link, "DELETE FROM evaluations 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Deleted']);
    } else {
        // Update value or comment
        $query = $isCommentField
            ? "UPDATE evaluations SET comment = '$comment' 
               WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid"
            : "UPDATE evaluations SET value = '$value' 
               WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid";

        mysqli_query($link, $query);
        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    }
} else {
    // Insert
    if (($isCommentField && $comment !== '') || (!$isCommentField && $value !== '')) {
        $query = "INSERT INTO evaluations 
            (client_id, page, pcmid, value, comment, date, user_id) 
            VALUES ($client, 1, $pcmid, " . ($isCommentField ? "NULL" : "'$value'") . ", 
            " . ($isCommentField ? "'$comment'" : "''") . ", '$date', $user_id)";
        mysqli_query($link, $query);
        echo json_encode(['status' => 'success', 'message' => 'Inserted']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'No insert performed']);
    }
}
