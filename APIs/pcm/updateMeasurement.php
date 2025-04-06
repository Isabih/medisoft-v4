<?php
/**
 * updateMeasurement.php
 * 
 * Handles insert/update for measurement indicators like Taille.
 * Expected GET or POST parameters:
 * - client_id (int)
 * - date (string: yyyy-mm-dd)
 * - pcmid (int) : indicator ID, e.g., 211 for Taille
 * - value (string/float)
 * - service (int)
 */

header('Content-Type: application/json');
include('../../link.php');
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;

$clientId = isset($_REQUEST['client_id']) ? intval($_REQUEST['client_id']) : null;
$pcmid = isset($_REQUEST['pcmid']) ? intval($_REQUEST['pcmid']) : null;
$date = isset($_REQUEST['date']) ? $_REQUEST['date'] : null;
$value = isset($_REQUEST['value']) ? trim($_REQUEST['value']) : null;
$service = isset($_REQUEST['service']) ? intval($_REQUEST['service']) : null;

if (!$clientId || !$pcmid || !$date || $value === null || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields']);
    exit;
}

$date = date('Y-m-d', strtotime($date));

// Check if record exists
$checkQuery = "SELECT * FROM evaluations WHERE client_id = $clientId AND date = '$date' AND pcmid = $pcmid";
$result = mysqli_query($link, $checkQuery);

if (!$result) {
    echo json_encode(['status' => 'error', 'message' => mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($result) > 0) {
    // Update
    $update = "UPDATE evaluations SET value = '$value' WHERE client_id = $clientId AND date = '$date' AND pcmid = $pcmid";
    $res = mysqli_query($link, $update);
    if ($res) {
        echo json_encode(['status' => 'success', 'message' => 'Value updated']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($link)]);
    }
} else {
    // Insert
    $insert = "INSERT INTO evaluations (client_id, pcmid, value, comment, date, service, user_id) 
               VALUES ($clientId, $pcmid, '$value', '', '$date', $service, $user_id)";
    $res = mysqli_query($link, $insert);
    if ($res) {
        echo json_encode(['status' => 'success', 'message' => 'Value inserted']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($link)]);
    }
}
?>
