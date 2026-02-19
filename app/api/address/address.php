<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type, API-KEY");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");

// Hide errors in production
ini_set('display_errors', 0);
error_reporting(E_ALL);


$headers = getallheaders();

if (!isset($headers['API-KEY']) || $headers['API-KEY'] !== "your_secret_key") {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access"
    ]);
    exit;
}

require_once __DIR__ . '/../../controllers/address/address_controller.php';


$controller = new AddressController();
$method = $_SERVER['REQUEST_METHOD'];

try {

    if ($method === 'GET') {

        if (isset($_GET['fosaid'])) {
            echo $controller->getAddressByFosaId($_GET['fosaid']);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "FOSAID is required"
            ]);
        }

    } elseif ($method === 'POST') {

        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            echo json_encode([
                "status" => "error",
                "message" => "Invalid JSON input"
            ]);
            exit;
        }

        echo $controller->updateAddress($data);

    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid request method"
        ]);
    }

} catch (Exception $e) {

    echo json_encode([
        "status" => "error",
        "message" => "Server error"
    ]);
}
