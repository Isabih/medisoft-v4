<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);


/**
 * updateSuivi.php
 * Handles insert, update, and retrieve for "Suivi" section (pcmid 203–209).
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

if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $data = [];
    $query = "SELECT pcmid, value, comment FROM evaluations WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid BETWEEN 203 AND 209";
    $result = mysqli_query($link, $query);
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
// $value = $_GET['value'] ?? null;

if ($value === '' || $value === 'null') {
    $value_sql = "NULL";
} else {
    $value_sql = floatval($value);
}
$comment = $_GET['comment'] ?? '';

if (!$pcmid || ($value === null && $comment === '')) {
    echo json_encode(['status' => 'error', 'message' => 'Missing pcmid or value/comment']);
    exit;
}

$check = mysqli_query($link, "SELECT id FROM evaluations WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($check) > 0) {

    if (($value === '0' || $value === '' || $value === 'null') && $comment === '') {

        $delete = "DELETE FROM evaluations 
                   WHERE client_id = $client 
                   AND date = '$date' 
                   AND user_id = $user_id 
                   AND pcmid = $pcmid";

        if (!mysqli_query($link, $delete)) {
            die("DELETE ERROR: " . mysqli_error($link));
        }

        echo json_encode(['status' => 'success', 'message' => 'Deleted']);

    } else {

        $update = "UPDATE evaluations 
                   SET value = $value_sql, comment = '$comment' 
                   WHERE client_id = $client 
                   AND date = '$date' 
                   AND user_id = $user_id 
                   AND pcmid = $pcmid";

        if (!mysqli_query($link, $update)) {
            die("UPDATE ERROR: " . mysqli_error($link));
        }

        echo json_encode(['status' => 'success', 'message' => 'Updated']);
    }

} else {

    if ($value !== '' || $comment !== '') {

        $insert = "INSERT INTO evaluations 
                   (client_id, page, pcmid, value, comment, date, user_id) 
                   VALUES ($client, 1, $pcmid, $value_sql, '$comment', '$date', $user_id)";

        if (!mysqli_query($link, $insert)) {
            die("INSERT ERROR: " . mysqli_error($link));
        }

        echo json_encode(['status' => 'success', 'message' => 'Inserted']);

    } else {
        echo json_encode(['status' => 'success', 'message' => 'No insert needed']);
    }
}