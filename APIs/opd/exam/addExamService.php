<?php
/**
 * addExamService.php
 * API endpoint to add an exam service for a client.
 * Expected POST parameters:
 *   - product (int) : Product ID
 *   - act (string) : Act description
 *   - client_id (int) : Client ID
 *   - insu (string) : Insurance type
 *   - date (string) : Date of service (YYYY-MM-DD)
 *   - service (int) : Service ID
 * 
 * Response:
 *   JSON with success or error message.
 */

header('Content-Type: application/json');
ini_set('display_errors', 1); // Enable displaying of errors
ini_set('display_startup_errors', 1); // Display startup errors
error_reporting(E_ALL); // Report all errors

include('../link.php'); // Database connection

// Start the session
session_start();

// Ensure the user is authenticated
if (!isset($_SESSION['valid_user'])) {
    echo json_encode(['status' => 'error', 'message' => 'User not authenticated']);
    exit;
}

// Retrieve POST parameters
$product = isset($_POST['product']) ? intval($_POST['product']) : null;
$act = isset($_POST['act']) ? $_POST['act'] : null;
$client_id = isset($_POST['id']) ? intval($_POST['id']) : null;
$insu = isset($_POST['insu']) ? $_POST['insu'] : null;
$date = isset($_POST['date']) ? $_POST['date'] : null;
$service = isset($_POST['service']) ? intval($_POST['service']) : null;

if (!$product || !$act || !$client_id || !$insu || !$date || !$service) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required parameters']);
    exit;
}

// Get the user ID from the session
$user = $_SESSION['name'];
$select_query = "SELECT id FROM users WHERE fullname='$user'";
$select_query_run = mysqli_query($link, $select_query);

if (!$select_query_run) {
    echo json_encode(['status' => 'error', 'message' => 'Error in the SELECT query: ' . mysqli_error($link)]);
    exit;
}

$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
$user_id = $row['id'];

// Prevent duplication: check if the product is already added
$check_query = "SELECT * FROM orders WHERE client_id = '$client_id' AND item = '$product' AND date = '$date' AND user = '$user_id'";
$check_run = mysqli_query($link, $check_query);
if (!$check_run) {
    echo json_encode(['status' => 'error', 'message' => 'Error checking existing service: ' . mysqli_error($link)]);
    exit;
}

if (mysqli_num_rows($check_run) > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Item already added']);
    exit;
}

// Get the price based on insurance type
$price_query = "SELECT ta, tb, tc, td, te, insured FROM acts WHERE act_id = '$product'";
$price_run = mysqli_query($link, $price_query);

if (!$price_run) {
    echo json_encode(['status' => 'error', 'message' => 'Error fetching price data: ' . mysqli_error($link)]);
    exit;
}

$price_data = mysqli_fetch_array($price_run, MYSQLI_ASSOC);

switch ($insu) {
    case 'MUSA': $price = $price_data['ta']; break;
    case 'MEDIPLAN': $price = $price_data['td']; break;
    case 'SANLAM': $price = $price_data['td']; break;
    case 'RSSB': $price = $price_data['tc']; break;
    case 'MMI': $price = $price_data['tb']; break;
    case 'PRIVE': $price = $price_data['te']; break;
    default: $price = $price_data['ta']; break;
}

// Insert the service into the orders table
$period = date("F-Y", strtotime($date));
$status = 'finished';
$insert_query = "INSERT INTO orders (client_id, item, type, unityp, period, date, status, insured, user)
                 VALUES ('$client_id', '$product', '$act', '$price', '$period', '$date', '$status', '$price_data[insured]', '$user_id')";

$insert_run = mysqli_query($link, $insert_query);

if (!$insert_run) {
    echo json_encode(['status' => 'error', 'message' => 'Error inserting service: ' . mysqli_error($link)]);
    exit;
}

echo json_encode(['status' => 'success', 'message' => 'Service added successfully']);
?>
