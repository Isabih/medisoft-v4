<?php
// exam_api.php
header("Content-Type: application/json");
session_start();

// Adjust the include path according to your project structure.
include(__DIR__ . '/../../../link.php');

$response = [];

// Instead of failing for an unauthenticated user, assign a default for testing purposes.
if (!isset($_SESSION['name'])) {
    // For development/testing you can set a default user.
    $_SESSION['name'] = 'Demo User';
}

$required = ['product', 'id', 'insu', 'date', 'service'];
foreach ($required as $param) {
    if (!isset($_GET[$param])) {
        $response = [
            "status"  => "error",
            "message" => "Missing parameter: $param"
        ];
        echo json_encode($response);
        exit;
    }
}

$prod    = $_GET['product'];
$act     = isset($_GET['act']) ? $_GET['act'] : '';
$id      = $_GET['id'];
$insu    = $_GET['insu'];
$date    = $_GET['date'];
$service = $_GET['service'];
$period  = date("F-Y", strtotime($date));

$user = $_SESSION['name'];

// Get user id from users table
$select_query = "SELECT * FROM users WHERE fullname='$user'";
$select_query_run = mysqli_query($link, $select_query);
if ($select_query_run && mysqli_num_rows($select_query_run) > 0) {
    $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
    $uid = $row['id'];
} else {
    $response = [
        "status"  => "error",
        "message" => "Error in user SELECT query: " . mysqli_error($link)
    ];
    echo json_encode($response);
    exit;
}

// Check for duplicate order entry
$prices = "SELECT client_id, item, type, quantity, unityp, date, insured, user 
           FROM orders 
           WHERE type IN('laboratoire','consultation') 
             AND quantity=1 
             AND item='$prod' 
             AND client_id='$id' 
             AND date='$date' 
             AND user='$uid'";
$retvalprices = mysqli_query($link, $prices);
if (!$retvalprices) {
    $response = [
        "status"  => "error",
        "message" => "Error in duplicate check query: " . mysqli_error($link)
    ];
    echo json_encode($response);
    exit;
}

if (mysqli_num_rows($retvalprices) > 0) {
    $rowpd = mysqli_fetch_array($retvalprices, MYSQLI_ASSOC);
    $typ = $rowpd['type'];
    // Duplicate found; return error message and the order type.
    $response = [
        "status"  => "error",
        "message" => "Item already Added !!!",
        "type"    => $typ
    ];
    echo json_encode($response);
    exit;
}

// Get the act details to calculate the tariff.
$priceQuery = "SELECT type, ta, tb, tc, td, te, insured 
               FROM acts 
               WHERE act_id='$prod'";
$retvalprice = mysqli_query($link, $priceQuery);
if (!$retvalprice) {
    $response = [
        "status"  => "error",
        "message" => "Error fetching act details: " . mysqli_error($link)
    ];
    echo json_encode($response);
    exit;
}

if ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
    $actType    = $rowp['type'];
    $ta         = $rowp['ta'];
    $tb         = $rowp['tb'];
    $tc         = $rowp['tc'];
    $td         = $rowp['td'];
    $te         = $rowp['te'];
    $actInsured = $rowp['insured'];
} else {
    $response = [
        "status"  => "error",
        "message" => "No act found with the provided product id."
    ];
    echo json_encode($response);
    exit;
}

// Determine tariff based on the provided insurance ($insu)
$tarif = 0;
switch ($insu) {
    case "MUSA":
        $tarif = $ta;
        break;
    case "MEDIPLAN":
        $tarif = $td;
        break;
    case "SANLAM":
        $tarif = $td;
        break;
    case "RADIANT":
        $tarif = $td;
        break;
    case "RSSB":
        $tarif = $tc;
        break;
    case "MMI":
        $tarif = $tb;
        break;
    case "UR":
        $tarif = $tb;
        break;
    case "INDIGENT":
        $tarif = $te;
        break;
    case "COMPASSION":
        $tarif = $te;
        break;
    case "PRIVE":
        $tarif = $te;
        break;
    case "PRIME":
        $tarif = $td;
        break;
    case "UBF":
        $tarif = $td;
        break;
    case "ALIGHT/UNHCR":
        $tarif = $ta;
        break;
    case "PRISONER":
        $tarif = $te;
        break;
    case "EDEN CARE":
        $tarif = $td;
        break;
    default:
        $tarif = $ta;
}

// Generate voucher number if the act is insured
$vn = 0;
if ($actInsured == 1) {
    $no = 0;
    $numberQuery = "SELECT voucher_no FROM orders WHERE period='$period' ORDER BY voucher_no DESC LIMIT 1";
    $retvalmed1 = mysqli_query($link, $numberQuery);
    if ($retvalmed1 && $rowNum = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
        $no = $rowNum['voucher_no'];
    }

    $azQuery = "SELECT DISTINCT voucher_no FROM orders 
                WHERE client_id='$id' AND period='$period' AND date='$date' AND insured=1 
                ORDER BY voucher_no DESC LIMIT 1";
    $az = mysqli_query($link, $azQuery);
    if ($az && $rowAz = mysqli_fetch_array($az, MYSQLI_ASSOC)) {
        $numb = $rowAz['voucher_no'];
    } else {
        $numb = 0;
    }

    $vn = ($numb == 0) ? ($no + 1) : $numb;
} else {
    $vn = 0;
}

$status = 'finished';

// Insert the new order
$insertQuery = "INSERT INTO orders (client_id, item, type, unityp, period, date, status, insured, user) 
                VALUES ($id, '$prod', '$actType', $tarif, '$period', '$date', '$status', '$actInsured', '$uid')";
$insertResult = mysqli_query($link, $insertQuery);
if (!$insertResult) {
    $response = [
        "status"  => "error",
        "message" => "Error inserting order: " . mysqli_error($link)
    ];
    echo json_encode($response);
    exit;
}

// Retrieve the order id (assuming the latest order matching these parameters)
$orderQuery = "SELECT order_id FROM orders 
               WHERE item='$prod' AND date='$date' AND type='$actType' AND user='$uid' 
               ORDER BY order_id DESC LIMIT 1";
$orderResult = mysqli_query($link, $orderQuery);
if ($orderResult && $orderRow = mysqli_fetch_array($orderResult, MYSQLI_ASSOC)) {
    $oid = $orderRow['order_id'];
} else {
    $oid = null;
}

// Update the order with the service information
$updateQuery = "UPDATE orders SET service=$service 
                WHERE item='$prod' AND client_id='$id' AND date='$date' AND user='$uid'";
$updateResult = mysqli_query($link, $updateQuery);
if (!$updateResult) {
    $response = [
        "status"  => "error",
        "message" => "Error updating service: " . mysqli_error($link)
    ];
    echo json_encode($response);
    exit;
}

// Optionally, store the product in the session if needed
$_SESSION['prod'] = $prod;

// Return a success JSON response with useful details
$response = [
    "status"     => "success",
    "message"    => "Order processed successfully.",
    "order_id"   => $oid,
    "order_type" => $actType,
    "voucher_no" => $vn,
    "tarif"      => $tarif
];
echo json_encode($response);
exit;
