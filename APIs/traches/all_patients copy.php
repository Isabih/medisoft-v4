<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization");

// initialize our APIs
include_once('../core/initialize.php');

$database = new Database();
$db = $database->getConnection();
// $client = new Client($db);

$method = $_SERVER['REQUEST_METHOD'];
$path_info = $_SERVER["PATH_INFO"] ?? parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

if (!$path_info) {
  echo json_encode(["error" => "Not Found"]);
  exit;
}

try {
  switch ($method) {
    case 'GET':
      if (isset($_GET['search'])) {
        $search = '%' . $_GET['search'] . '%';
        $stmt = $db->prepare("SELECT * FROM clients WHERE beneficiary LIKE ? OR tel LIKE ? OR nida LIKE ? OR insurance_code LIKE ? ");
        $stmt->execute([$search, $search, $search, $search]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
      } elseif (isset($request[1])) {
        $stmt = $db->prepare("SELECT * FROM clients WHERE client_id = ?");
        $stmt->execute([$request[1]]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($client) {
          echo json_encode($client);
        } else {
          http_response_code(404);
          echo json_encode(["error" => "Client not found"]);
        }
      } else {
        $stmt = $db->query("SELECT * FROM clients");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
      }
      break;
    case 'POST':
      $data = json_decode(file_get_contents("php://input"), true);
      if (!isset($data['nida'], $data['beneficiary'], $data['tel'])) {
        http_response_code(400);
        echo json_encode(["error" => "Missing required fields"]);
        exit;
      }
      $stmt = $db->prepare("INSERT INTO clients (nida, beneficiary, tel) VALUES (?, ?, ?)");
      $stmt->execute([$data['nida'], $data['beneficiary'], $data['tel']]);
      echo json_encode(["message" => "Client added", "id" => $db->lastInsertId()]);
      break;
    case 'PUT':
      if (!isset($request[1])) {
        http_response_code(400);
        echo json_encode(["error" => "Client ID is required"]);
        exit;
      }
      $data = json_decode(file_get_contents("php://input"), true);
      $stmt = $db->prepare("UPDATE clients SET beneficiary = ?, tel = ? WHERE client_id = ?");
      $stmt->execute([$data['beneficiary'], $data['tel'], $request[1]]);
      echo json_encode(["message" => "Client updated"]);
      break;
    case 'DELETE':
      if (!isset($request[1])) {
        http_response_code(400);
        echo json_encode(["error" => "Client ID is required"]);
        exit;
      }
      $stmt = $db->prepare("DELETE FROM clients WHERE client_id = ?");
      $stmt->execute([$request[1]]);
      echo json_encode(["message" => "Client deleted"]);
      break;
    default:
      http_response_code(405);
      echo json_encode(["error" => "Method Not Allowed"]);
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(["error" => "Internal Server Error", "details" => $e->getMessage()]);
}
