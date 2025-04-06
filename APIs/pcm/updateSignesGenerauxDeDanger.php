<?php
/**
 * updateSignesGenerauxDeDanger.php
 * 
 * Handles insert, update, or retrieval of danger sign indicators (pcmid 1–6)
 * 
 * GET parameters:
 *  - action: "get" for retrieval
 *  - id: pcmid value (required)
 *  - value: 1 (checked) or 0 (unchecked) [only for insert/update]
 *  - date: Y-m-d format
 *  - client: client ID (int)
 *  - service: service ID (int)
 * 
 * Response:
 *  - JSON status + message or { pcmid: true/false } in retrieval
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php');
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;
$pcmid = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$date || !$client || !$service || !$pcmid) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// Retrieval
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT value FROM evaluations 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid = $pcmid
              LIMIT 1";
    $result = mysqli_query($link, $query);
    if (!$result) {
        echo json_encode(['status' => 'error', 'message' => 'DB error: ' . mysqli_error($link)]);
        exit;
    }
    $value = mysqli_num_rows($result) > 0 ? mysqli_fetch_assoc($result)['value'] : null;
    echo json_encode(['status' => 'success', 'value' => $value == 1]);
    exit;
}

// Insert/Update
$value = isset($_GET['value']) ? intval($_GET['value']) : null;
if ($value !== 0 && $value !== 1) {
    echo json_encode(['status' => 'error', 'message' => 'Missing or invalid value']);
    exit;
}

$exists = mysqli_query($link, "SELECT id FROM evaluations WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    $update = mysqli_query($link, "UPDATE evaluations SET value = '$value' WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
    echo json_encode(['status' => $update ? 'success' : 'error', 'message' => $update ? 'Updated' : 'Update failed']);
} else {
    $insert = mysqli_query($link, "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, user_id) VALUES ($client, 1, $pcmid, '$value', '', '$date', $user_id)");
    echo json_encode(['status' => $insert ? 'success' : 'error', 'message' => $insert ? 'Inserted' : 'Insert failed']);
}
?>
