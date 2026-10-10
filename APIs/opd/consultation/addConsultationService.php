<?php

/**
 * addConsultationService.php
 * 
 * API endpoint to add consultation service for a client.
 * Expected POST parameters:
 *   - client_id (int)
 *   - act (string) : The act description (consultation service)
 *   - qtty (int) : Quantity
 *   - insu (string) : Insurance type
 *   - date (string) : Date of consultation (YYYY-MM-DD)
 *   - service (int) : Service ID
 * 
 * Response:
 *   JSON with success or error message.
 */

header('Content-Type: application/json');
ini_set('display_errors', 1); // Enable displaying of errors
ini_set('display_startup_errors', 1); // Display startup errors
error_reporting(E_ALL); // Report all errors
include(__DIR__ . '/../../../link.php'); // Adjust the link to your database connection

// Start the session
session_start();

// Check if the user is authenticated
if (!isset($_SESSION['valid_user'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
    exit;
}

// Retrieve POST parameters
$client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : null;
$act = isset($_POST['act']) ? $_POST['act'] : null;
$qtty = isset($_POST['qtty']) ? intval($_POST['qtty']) : null;
$insu = isset($_POST['insu']) ? $_POST['insu'] : null;
$date = isset($_POST['date']) ? $_POST['date'] : null;
$service = isset($_POST['service']) ? intval($_POST['service']) : null;

if (!$client_id || !$act || !$qtty || !$insu || !$date || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// Get the act details from the database
$priceQuery = "SELECT act_id, ta, tb, tc, td, te, insured, type FROM acts WHERE act LIKE '%$act%' LIMIT 1";
$retvalprice = mysqli_query($link, $priceQuery);
if (!$retvalprice) {
    echo json_encode(['status' => 'error', 'message' => 'Could not retrieve act data: ' . mysqli_error($link)]);
    exit;
}

$rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC);
$item_id = $rowp['act_id'];
$ta = $rowp['ta'];
$tb = $rowp['tb'];
$tc = $rowp['tc'];
$td = $rowp['td'];
$te = $rowp['te'];
$insured = $rowp['insured'];
$type = $rowp['type'];

// Determine the price based on insurance type
switch ($insu) {
    case 'MUSA':
    case 'ALIGHT/UNHCR':
        $tarif = $ta;
        break;
    case 'MMI':
    case 'UR':
        $tarif = $tb;
        break;
    case 'RSSB':
        $tarif = $tc;
        break;
    case 'PRIVE':
    case 'PRISONER':
        $tarif = $te;
        break;
    case 'SANLAM':
    case 'UBF':
    case 'EDEN CARE':
        $tarif = $td;
        break;
    default:
        $tarif = $ta;
        $insured = 0;
        break;
}

// Check if the service is already added for this client and date
$existingQuery = "SELECT * FROM orders WHERE item = '$item_id' AND client_id = $client_id AND date = '$date'";
$retval = mysqli_query($link, $existingQuery);
if (!$retval) {
    echo json_encode(['status' => 'error', 'message' => 'Error checking for existing service: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($retval) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Item already added!']);
} else {
    // Insert the service into orders
    $period = date("F-Y", strtotime($date));
    $status = 'finished';
    $user_id = $_SESSION['user_id']; // Now we ensure user_id is available

    $insertQuery = "INSERT INTO orders(client_id, item, quantity, unityp, period, date, service, insured, status, type, user)
                    VALUES($client_id, $item_id, $qtty, $tarif, '$period', '$date', $service, $insured, '$status', '$type', $user_id)";
    $insertResult = mysqli_query($link, $insertQuery);
    if (!$insertResult) {
        echo json_encode(['status' => 'error', 'message' => 'Error inserting service: ' . mysqli_error($link)]);
        exit;
    }

    // Optional: Check for UPID and handle it if needed
    $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$client_id'");
    if ($upid = mysqli_fetch_array($upids, MYSQLI_ASSOC)) {
        // You can process further if UPID exists
    }

    echo json_encode(['status' => 'success', 'message' => 'Service added successfully']);
}
