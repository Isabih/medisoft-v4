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

  public function handleRequest()
  {
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
      case 'POST':
        $this->handleFullInsert(); // 🔄 Our new combined method
        break;
      default:
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        break;
    }
  }

  private function handleFullInsert()
  {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    // Step 1: Insert Order
    $orderData = [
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

    $orderResult = $this->ordersModel->insertOrder($orderData);

    if ($orderResult['status'] !== 'success') {
      http_response_code(500);
      echo json_encode(["message" => "Order insert failed", "error" => $orderResult['message']]);
      return;
    }

    $order_id = $orderResult['order_id'];

    // Step 2: Insert Encounter
    $encounterData = [
      "encount_id" => $input['encount_id'] ?? null,
      "type" => $input['type-enc'] ?? null,
      "upid" => $input['upid'] ?? null,
      "order_id" => $order_id,
      "date" => $input['date'] ?? date('Y-m-d'),
      "rhie_status" => $input['rhie_status'] ?? 'pending',
    ];

    $encounterResult = $this->ordersModel->insertEncounter($encounterData);

    if ($encounterResult['status'] !== 'success') {
      http_response_code(500);
      echo json_encode(["message" => "Encounter insert failed", "error" => $encounterResult['message']]);
      return;
    }
    // Step 3: Insert Posologie
    $posoData = [
      "order_id" => $order_id,
      "client_id" => $input['client_id'] ?? null,
      "prod_id" => $input['prod_id'] ?? null,
      "item" => $input['item'] ?? null,
      "posologie" => $input['posologie'] ?? null,
      "duration" => $input['duration'] ?? null,
      "date" => $input['date'] ?? date('Y-m-d'),
    ];
    // make correction in this json for testing in postman
    // {
    //     "client_id": "1",

    //     "date": "2025-04-05",
    //     "encount_id": "E001",
    //     "type": "drug",
    //     "upid": "U123",
    //     "rhie_status": "active"

   

    $posoResult = $this->ordersModel->insertPosologie($posoData);

    if ($posoResult['status'] !== 'success') {
      http_response_code(500);
      echo json_encode(["message" => "Posologie insert failed", "error" => $posoResult['message']]);
      return;
    }

    // 🎉 Final success response
    http_response_code(201);
    echo json_encode([
      "message" => "Order, encounter, and posologie created",
      "order_id" => $order_id,
      "encounter_id" => $encounterResult['encounter_id'],
      "posologie_id" => $posoResult['posologie_id']
    ]);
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
