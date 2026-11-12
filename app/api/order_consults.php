<?php
require_once __DIR__ . '/reception_guard.php';   // 12 Nov 2026: reception cannot delete consultation items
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
    $consult = json_decode(file_get_contents("php://input"), true);

    switch ($method) {
      case 'POST':
        $this->insertOrder();
        break;
      case 'PUT':
        $this->updateConsult($consult);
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
    } else if ($result['status'] === 'updated') {
      http_response_code(200);
      echo json_encode(["message" => "Order Updated", "message" => $result['message']]);
    } else if ($result['status'] === 'restored') {
      http_response_code(200);
      echo json_encode(["message" => "Order Restored", "message" => $result['message']]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error inserting order", "error" => $result['message']]);
    }
  }

  private function updateOrder()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input || !isset($input['id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid input, ID required"]);
      return;
    }

    $result = $this->ordersModel->updateOrder($input);
    if ($result) {
      echo json_encode(["message" => "Order updated successfully"]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error updating order"]);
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

    $orders = $this->ordersModel->getConsultOrders($client_id, $date);
    echo json_encode($orders);
  }
  private function updateConsult($consult)
  {
    if (!$consult) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Invalid JSON input"]);
      return;
    }

    $consultData = [
      "client_id" => $consult['client_id'] ?? null,
      "order_id" => $consult['order_id'] ?? null,
      "date" => $consult['date'] ?? date('Y-m-d'),
    ];

    $result = $this->ordersModel->updateconsult($consultData);

    if ($result) {
      http_response_code(200);
      echo json_encode(["status" => "success", "message" => "consult updated successfully"]);
    } else {
      http_response_code(500);
      echo json_encode(["status" => "error", "message" => "Failed to update consult"]);
    }
  }
}

$api = new OrdersAPI();
$api->handleRequest();