<?php
/**
 * updatePaludisme.php
 * 
 * API to insert, update, or retrieve paludisme/maladie fébrile related evaluations.
 * Covers indicator IDs 39–43.
 * 
 * GET parameters:
 *   - action=get     => retrieve all related fields
 *   - pcmid: ID to insert/update (39–43)
 *   - value: 1 to check, 0 to uncheck
 *   - date, client, service
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php');
session_start();

$user_id = $_SESSION['user_id'] ?? 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// 🔄 GET: retrieve all paludisme values
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations 
              WHERE client_id = $client 
              AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid BETWEEN 39 AND 43";
    $result = mysqli_query($link, $query);
    $checked = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $checked[] = intval($row['pcmid']);
    }
    echo json_encode(['status' => 'success', 'checked' => $checked]);
    exit;
}

// ✅ Update/Insert checkbox
$pcmid = isset($_GET['pcmid']) ? intval($_GET['pcmid']) : null;
$value = isset($_GET['value']) ? intval($_GET['value']) : null;

if (!in_array($pcmid, range(39, 43)) || ($value !== 0 && $value !== 1)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid pcmid or value']);
    exit;
}

// Exists?
$exists = mysqli_query($link, "SELECT id FROM evaluations 
    WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");

if (mysqli_num_rows($exists) > 0) {
    if ($value === 0) {
        mysqli_query($link, "DELETE FROM evaluations 
            WHERE client_id = $client AND date = '$date' AND user_id = $user_id AND pcmid = $pcmid");
        echo json_encode(['status' => 'success', 'message' => 'Unchecked']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Already checked']);
    }
} else {
    if ($value === 1) {
        $insert = "INSERT INTO evaluations 
            (client_id, page, pcmid, value, comment, date, user_id)
            VALUES ($client, 1, $pcmid, '1', '', '$date', $user_id)";
        mysqli_query($link, $insert);
        echo json_encode(['status' => 'success', 'message' => 'Checked']);
    } else {
        echo json_encode(['status' => 'success', 'message' => 'Already unchecked']);
    }
}
?>
