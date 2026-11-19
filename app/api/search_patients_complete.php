<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once(__DIR__ . '/../controllers/initialize.php');

$database = new Databasee();
$db = $database->getConnection();
$client = new Client($db);

$service = isset($_GET['service']) ? trim($_GET['service']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date = isset($_GET['date']) ? trim($_GET['date']) : '';

if (!empty($service)) {
    $data = $client->readNotComplete($service, $date, $search);
    if (!empty($data)) {
        echo json_encode(["status" => "success", "data" => $data]);
    } else {
        echo json_encode(["status" => "error", "message" => "No records found"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "No service term provided"]);
}
exit;
