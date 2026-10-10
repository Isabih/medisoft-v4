<?php

/**
 * getConsultationData.php
 * 
 * API endpoint to retrieve consultation data for a client.
 * Expected GET parameters:
 *   - client_id (int)
 *   - date (string)
 * 
 * Response:
 *   JSON with consultation details.
 */

header('Content-Type: application/json');
include(__DIR__ . '/../../../link.php');

// Retrieve GET parameters
$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : null;
$date = isset($_GET['date']) ? $_GET['date'] : null;

if (!$client_id || !$date) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// Retrieve consultation data
$consultationQuery = "SELECT * FROM orders, acts WHERE orders.client_id = $client_id AND orders.item = acts.act_id AND orders.type = 'consultation' AND orders.date = '$date'";
$retval = mysqli_query($link, $consultationQuery);
if (!$retval) {
    echo json_encode(['status' => 'error', 'message' => 'Error fetching consultations']);
    exit;
}

$consultations = [];
while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $consultations[] = [
        'act' => $row['act'],
        'quantity' => $row['quantity'],
        'unityp' => $row['unityp'],
        'total' => $row['unityp'] * $row['quantity'],
    ];
}

echo json_encode(['status' => 'success', 'consultations' => $consultations]);
