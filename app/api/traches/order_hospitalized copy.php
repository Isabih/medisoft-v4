<?php
require_once __DIR__ . '/../models/Orders.php';

header("Content-Type: application/json");

class OrdersAPI
{
  private $hospitalModel;

  public function __construct()
  {
    $this->hospitalModel = new Hospitalized();
    $this->ordersModel = new Orders();
  }

  public function handleRequest()
  {
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
      case 'POST':
        $this->insertHospital();
        $this->insertOrder();
        break;
      case 'PUT':
        $this->updateHospital();
        $this->updateOrder();
        break;
      case 'DELETE':
        $this->deleteHospital();
        $this->deleteOrder();
        break;
      case 'GET':
        $this->getHospital();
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
  
  private function insertHospital()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    $data = [
      "entry_date" => $_POST['entry_date'] ?? date('Y-m-d'), //13
      "exit_date" => $_POST['exit_date'] ?? date('Y-m-d'), //14
      "client_id" => $input['client_id'] ?? null,
      "date" => $input['date'] ?? date('Y-m-d'),
      "user" => $input['user'] ?? null,
    ];

    $result = $this->hospitalModel->insertHospital($data);
    if ($result['status'] === 'success') {
      http_response_code(201);
      echo json_encode(["message" => "Order created", "order_id" => $result['order_id']]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error inserting order", "error" => $result['message']]);
    }
  }

  private function updateHospital()
  {
    $input = json_decode(file_get_contents("php://input"), true);
    if (!$input || !isset($input['id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid input, ID required"]);
      return;
    }

    $result = $this->hospitalModel->updateHospital($input);
    if ($result) {
      echo json_encode(["message" => "Order updated successfully"]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error updating order"]);
    }
  }

  private function deleteHospital()
  {
    parse_str(file_get_contents("php://input"), $input);
    if (!isset($input['id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Order ID required"]);
      return;
    }

    $result = $this->hospitalModel->deleteHospital($input['id']);
    if ($result) {
      echo json_encode(["message" => "Order deleted successfully"]);
    } else {
      http_response_code(500);
      echo json_encode(["message" => "Error deleting order"]);
    }
  }

  private function getHospital()
  {
    if (!isset($_GET['client_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Client ID required"]);
      return;
    }

    $client_id = $_GET['client_id'];
    $date = $_GET['date'] ?? null;

    $hospital = $this->hospitalModel->getHospital($client_id, $date);
    echo json_encode($hospital);
  }
}

$api = new OrdersAPI();
$api->handleRequest();
