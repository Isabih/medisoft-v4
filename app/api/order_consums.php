<?php
ini_set('display_errors', 0);   // a JSON API must not print warnings into its answer; they go to the error log
ini_set('log_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/../models/Orders.php';

header("Content-Type: application/json");

class OrdersAPI
{
  private $ordersModel;

  public function __construct()
  {
    $this->ordersModel = new Orders();
  }

  public function handleRequest()
  {
    $method = $_SERVER['REQUEST_METHOD'];
    $consum = json_decode(file_get_contents("php://input"), true);


    switch ($method) {
      case 'POST':
        $this->insertOrder();
        break;
      case 'PUT':
        $this->updateConsums($consum);
        break;
      case 'DELETE':
        $this->deleteOrder();
        break;
      case 'GET':
        $this->getOrders();
        break;
      default:
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        break;
    }
  }

  private function insertOrder()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    $data = [
      "client_id" => $input['client_id'] ?? null,
      "item" => $input['item'] ?? null,
      "type" => $input['type'] ?? null,
      "quantity" => $input['quantity'] ?? 1,
      "unityp" => $input['unityp'] ?? null,
      "service" => $input['service'] ?? null,
      "period" => $input['period'] ?? date('F-Y'),
      "date" => $input['date'] ?? date('Y-m-d'),
      "status" => $input['status'] ?? 'finished',
      "insured" => $input['insured'] ?? '',
      "user" => $input['user'] ?? null,
    ];

    $result = $this->ordersModel->insertOrder($data);
    if ($result['status'] === 'success') {
      http_response_code(201);
      echo json_encode(["message" => "Order created", "order_id" => $result['order_id']]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error inserting order", "error" => $result['message']]);
    }
  }

  private function updateConsums($consum)
  {
    if (!$consum || empty($consum['order_id']) || empty($consum['client_id'])) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Missing required fields: order_id and client_id"]);
      return;
    }

    $consumData = [
      "client_id" => $consum['client_id'],
      "order_id" => $consum['order_id'],
      "date" => $consum['date'] ?? date('Y-m-d'),
    ];

    $result = $this->ordersModel->updateConsums($consumData);

    if (is_array($result) && isset($result['status']) && $result['status'] === 'success') {
      http_response_code(200);
      echo json_encode($result);
    } else {
      http_response_code(500);
      echo json_encode([
        "status" => "error",
        "message" => $result['message'] ?? "Failed to update consum"
      ]);
    }
  }

  private function deleteOrder()
  {
    parse_str(file_get_contents("php://input"), $input);
    if (!isset($input['id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Order ID required"]);
      return;
    }

    $result = $this->ordersModel->deleteOrder($input['id']);
    if ($result) {
      echo json_encode(["message" => "Order deleted successfully"]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error deleting order"]);
    }
  }

  private function getOrders()
  {
    if (!isset($_GET['client_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Client ID required"]);
      return;
    }

    $client_id = $_GET['client_id'];
    $date = $_GET['date'] ?? null;
    $service = $_GET['service'] ?? null;

    $orders = $this->ordersModel->getConsumOrders($client_id, $date, $service);
    echo json_encode($orders);
  }
}

$api = new OrdersAPI();
$api->handleRequest();