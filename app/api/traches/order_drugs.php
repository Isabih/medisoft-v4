<?php
require_once __DIR__ . '/../models/Orders.php';

header("Content-Type: application/json");

class OrdersAPI
{
  private $ordersModel;

  public function __construct()
  {
    $this->ordersModel = new Orders();
  }
  // help to insert posologie and encounter in the same time after the order


  public function handleRequest()
  {
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
      case 'POST':
        $this->insertOrder();
        $this->insertEncounter();
        $this->insertPosologie();
        break;
      case 'PUT':
        $this->updateOrder();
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
  private function insertEncounter()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    $data = [
      "encount_id" => $input['encount_id'] ?? null,
      "type" => $input['type'] ?? null,
      "upid" => $input['upid'] ?? null,
      "order_id" => $input['order_id'] ?? null,
      "date" => $input['date'] ?? date('Y-m-d'),
      "rhie_status" => $input['rhie_status'] ?? 'pending',
    ];

    $result = $this->ordersModel->insertEncounter($data);
    if ($result['status'] === 'success') {
      http_response_code(201);
      echo json_encode(["message" => "Encounter created", "encounter_id" => $result['encounter_id']]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error inserting encounter", "error" => $result['message']]);
    }
  }

  private function insertPosologie()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    $data = [
      "order_id" => $input['order_id'] ?? null,
      "posologie" => $input['posologie'] ?? null,
    ];

    $result = $this->ordersModel->insertPosologie($data);
    if ($result['status'] === 'success') {
      http_response_code(201);
      echo json_encode(["message" => "Posologie created", "posologie_id" => $result['posologie_id']]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error inserting posologie", "error" => $result['message']]);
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

    $orders = $this->ordersModel->getDrugOrders($client_id, $date);
    echo json_encode($orders);
  }
}

$api = new OrdersAPI();
$api->handleRequest();
