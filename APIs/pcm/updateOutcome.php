<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
include(__DIR__ . '/../../link.php');
session_start();

if (!$link) {
    die(json_encode(['status' => 'error', 'message' => mysqli_connect_error()]));
}

$user_id = $_SESSION['user_id'] ?? 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service || !$user_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit;
}

// ===== GET DATA =====
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $data = [];

    $query = "SELECT pcmid, value FROM evaluations 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid BETWEEN 404 AND 408";

    $res = mysqli_query($link, $query);

    if (!$res) {
        die(json_encode(['status' => 'error', 'message' => mysqli_error($link)]));
    }

    while ($row = mysqli_fetch_assoc($res)) {
    $data[intval($row['pcmid'])] = intval($row['value']); // ✅ IMPORTANT
}

    echo json_encode(['status' => 'success', 'data' => $data]);
    exit;
}

// ===== UPDATE / INSERT =====
$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
$value = isset($_GET['value']) ? intval($_GET['value']) : 0;

if (!$pcmid) {
    echo json_encode(['status' => 'error', 'message' => 'Missing pcmid']);
    exit;
}

// enforce only one selection (optional but recommended)
if ($value == 1) {
    mysqli_query($link, "
        UPDATE evaluations 
        SET value = 0 
        WHERE client_id = $client 
        AND date = '$date' 
        AND user_id = $user_id 
        AND pcmid BETWEEN 404 AND 408
    ");
}

// check if exists
$check = mysqli_query($link, "
    SELECT id FROM evaluations 
    WHERE client_id = $client 
    AND date = '$date' 
    AND user_id = $user_id 
    AND pcmid = $pcmid
");

if (!$check) {
    die(json_encode(['status' => 'error', 'message' => mysqli_error($link)]));
}

if (mysqli_num_rows($check) > 0) {
    $update = "
        UPDATE evaluations 
        SET value = $value 
        WHERE client_id = $client 
        AND date = '$date' 
        AND user_id = $user_id 
        AND pcmid = $pcmid
    ";

    if (!mysqli_query($link, $update)) {
        die(json_encode(['status' => 'error', 'message' => mysqli_error($link)]));
    }

    echo json_encode(['status' => 'success', 'message' => 'Updated']);
} else {
    $insert = "
        INSERT INTO evaluations (client_id, page, pcmid, value, date, user_id) 
        VALUES ($client, 1, $pcmid, $value, '$date', $user_id)
    ";

    if (!mysqli_query($link, $insert)) {
        die(json_encode(['status' => 'error', 'message' => mysqli_error($link)]));
    }

    echo json_encode(['status' => 'success', 'message' => 'Inserted']);
}