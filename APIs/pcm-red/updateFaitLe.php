<?php
/**
 * updateFaitLe.php
 *
 * Handles insert/update and retrieval of "Fait le" evaluation indicators (IDs 301–306).
 *
 * Expected GET params:
 *  - value: indicator ID
 *  - date: date in Y-m-d
 *  - client: client ID
 *  - service: service ID
 *  - checked: "true"/"false" (for insert/update)
 *  - action: "get" (to retrieve checked indicators)
 */

header('Content-Type: application/json');
error_reporting(1);
include('../../link.php');
session_start();

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
$date = isset($_GET['date']) ? date('Y-m-d', strtotime($_GET['date'])) : null;
$client = isset($_GET['client']) ? intval($_GET['client']) : null;
$service = isset($_GET['service']) ? intval($_GET['service']) : null;

if (!$date || !$client || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters (date, client, service)']);
    exit;
}

// 📦 Handle data retrieval
if (isset($_GET['action']) && $_GET['action'] === 'get') {
    $query = "SELECT pcmid FROM evaluations 
              WHERE client_id = $client AND date = '$date' 
              AND user_id = $user_id 
              AND pcmid BETWEEN 301 AND 306";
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

// 🔄 Handle insert/update
$indicator_id = isset($_GET['value']) ? intval($_GET['value']) : null;
$isChecked = isset($_GET['checked']) && $_GET['checked'] === 'true';

if (!$indicator_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing indicator ID (value)']);
    exit;
}

// Check if record exists
$check = "SELECT id FROM evaluations 
          WHERE client_id = $client 
          AND date = '$date' 
          AND user_id = $user_id 
          AND pcmid = $indicator_id";
$exists = mysqli_query($link, $check);

if (!$exists) {
    echo json_encode(['status' => 'error', 'message' => 'Check failed: ' . mysqli_error($link)]);
    exit;
}

if ($isChecked) {
    if (mysqli_num_rows($exists) > 0) {
        echo json_encode(['status' => 'success', 'message' => 'Already checked']);
    } else {
        $insert = "INSERT INTO evaluations (client_id, page, pcmid, value, comment, date, service, user_id) 
                   VALUES ($client, 1, $indicator_id, NULL, '', '$date', $service, $user_id)";
        if (mysqli_query($link, $insert)) {
            echo json_encode(['status' => 'success', 'message' => 'Indicator ' . $indicator_id . ' inserted']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Insert failed: ' . mysqli_error($link)]);
        }
    }
} else {
    $delete = "DELETE FROM evaluations 
               WHERE client_id = $client 
               AND date = '$date' 
               AND user_id = $user_id 
               AND pcmid = $indicator_id";
    if (mysqli_query($link, $delete)) {
        echo json_encode(['status' => 'success', 'message' => 'Indicator ' . $indicator_id . ' unchecked']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Delete failed: ' . mysqli_error($link)]);
    }
}
?>
