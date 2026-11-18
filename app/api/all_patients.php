<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");

// Initialize our APIs
include_once(__DIR__ . '/../controllers/initialize.php');

$database = new Databasee();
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
      } elseif (isset($_GET['code'])) {
        $data = $client->readById($_GET['code']);
        if ($data) {
          echo json_encode($data);
        } else {
          http_response_code(404);
          echo json_encode(["error" => "Client not found"]);
        }
      } elseif (isset($_GET['anc_code'])) {
        $data = $client->readByIdANC($_GET['anc_code']);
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
      if (!isset($_GET['client_id'])) {
        http_response_code(400);
        echo json_encode(["error" => "Client ID is required"]);
        exit;
      }
      $data = json_decode(file_get_contents("php://input"), true);
      $result = $client->update($_GET['client_id'], $data);
      if ($result) {
        echo json_encode(["message" => "Client updated"]);
      } else {
        http_response_code(400);
        echo json_encode(["error" => "Update failed"]);
      }
      break;
    case 'DELETE':
      if (!isset($_GET['code'])) {
        http_response_code(400);
        echo json_encode(["error" => "Client ID is required"]);
        exit;
      }
      if ($client->delete($_GET['code'])) {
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
