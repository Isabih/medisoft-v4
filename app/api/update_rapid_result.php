<?php
require_once __DIR__ . '/../models/Orders.php';
header("Content-Type: application/json");

class RapidResultAPI
{
  private $ordersModel;

  public function __construct()
  {
    $this->ordersModel = new Orders();
  }

  public function handleRequest()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
      http_response_code(405);
      echo json_encode(["status" => "error", "message" => "Method not allowed"]);
      return;
    }

    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input || !isset($input['order_id'], $input['client_id'], $input['date'], $input['result'])) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Missing required fields"]);
      return;
    }

    $result = $this->ordersModel->upsertRapidResult($input);

    if ($result['status'] === 'success') {
      echo json_encode(["status" => "success", "message" => "Rapid result saved"]);
    } else if ($result['status'] === 'not_found') {
      http_response_code(404);
      echo json_encode(["status" => "error", "message" => $result['message']]);
    } else {
      http_response_code(500);
      echo json_encode(["status" => "error", "message" => $result['message']]);
    }
  }
}

$api = new RapidResultAPI();
$api->handleRequest();
