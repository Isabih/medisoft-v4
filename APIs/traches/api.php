<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");

// Initialize our APIs
include_once('../core/initialize.php');

$database = new Database();
$db = $database->getConnection();
$client = new Client($db);

$method = $_SERVER['REQUEST_METHOD'];
$path_info = $_SERVER["PATH_INFO"] ?? parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$request = explode("/", trim($path_info, "/"));

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['search'])) {
                echo json_encode($client->search($_GET['search']));
            } elseif (isset($request[1])) {
                $data = $client->readById($request[1]);
                if ($data) {
                    echo json_encode($data);
                } else {
                    http_response_code(404);
                    echo json_encode(["error" => "Client not found"]);
                }
            } else {
                echo json_encode($client->read());
            }
            break;
        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);
            if (!$data || !isset($data['nida'], $data['beneficiary'], $data['tel'])) {
                http_response_code(400);
                echo json_encode(["error" => "Missing required fields"]);
                exit;
            }
            $result = $client->create($data);
            if ($result === true) {
                echo json_encode(["message" => "Client added"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => $result]);
            }
            break;
        case 'PUT':
            if (!isset($request[1])) {
                http_response_code(400);
                echo json_encode(["error" => "Client ID is required"]);
                exit;
            }
            $data = json_decode(file_get_contents("php://input"), true);
            $result = $client->update($request[1], $data);
            if ($result) {
                echo json_encode(["message" => "Client updated"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Update failed"]);
            }
            break;
        case 'DELETE':
            if (!isset($request[1])) {
                http_response_code(400);
                echo json_encode(["error" => "Client ID is required"]);
                exit;
            }
            if ($client->delete($request[1])) {
                echo json_encode(["message" => "Client deleted"]);
            } else {
                http_response_code(400);
                echo json_encode(["error" => "Deletion failed"]);
            }
            break;
        default:
            http_response_code(405);
            echo json_encode(["error" => "Method Not Allowed"]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => "Internal Server Error", "details" => $e->getMessage()]);
}
