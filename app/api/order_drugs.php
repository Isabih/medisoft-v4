<?php
require_once __DIR__ . '/reception_guard.php';   // 12 Nov 2026: reception cannot delete consultation items
/* A JSON API must not print PHP warnings: on a newer PHP (Ubuntu) one stray notice in front of the JSON makes the
   browser fail to read the answer even though the order was saved ("Failed to submit drug order"). Log them instead. */
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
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
    $med = json_decode(file_get_contents("php://input"), true);

    switch ($method) {
      case 'POST':
        $this->handleFullInsert(); // 🔄 Our new combined method
        break;
      case 'PUT':
        $this->updateMed($med);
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
      "type" => $input['type-encounter'] ?? null,
      "upid" => $input['upid'] ?? null,
      "order_id" => $order_id,
      "client_id" => $input['client_id'],
      "date" => $input['date'] ?? date('Y-m-d'),
      "rhie_status" => $input['rhie_status'] ?? 0,
    ];

    $encounterResult = $this->ordersModel->insertEncounter($encounterData);

    if ($encounterResult['status'] !== 'success') {
      $this->ordersModel->cancelFailedMedOrder($order_id);   // do not keep a billed line (and used stock) the user was told failed
      http_response_code(500);
      echo json_encode(["message" => "Encounter insert failed", "error" => $encounterResult['message']]);
      return;
    }
    // Step 3: Insert Posologie
    $posoData = [
      "order_id" => $order_id,
      "client_id" => $input['client_id'] ?? null,
      "prod_id" => $input['item'] ?? null,
      "item" => $input['item_poso'] ?? null,
      "posologie" => $input['posologie'] ?? null,
      "duration" => $input['duration'] ?? null,
      "date" => $input['date'] ?? date('Y-m-d'),
    ];


    $posoResult = $this->ordersModel->insertPosologie($posoData);

    if ($posoResult['status'] !== 'success') {
      $this->ordersModel->cancelFailedMedOrder($order_id);   // same: undo the order and give the stock back
      http_response_code(500);
      echo json_encode(["message" => "Posologie insert failed", "error" => $posoResult['message']]);
      return;
    }

    // 🎉 Final success response
    http_response_code(201);
    echo json_encode([
      "status" => "success",
      "message" => "Order, encounter, and posologie created",
      "order_id" => $order_id,
      "encounter_id" => $encounterResult['encounter_id'],
      "posologie_id" => $posoResult['posologie_id']
    ]);
  }

  private function updateMed($med)
  {
    if (!$med || empty($med['order_id']) || empty($med['client_id'])) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Missing required fields: order_id and client_id"]);
      return;
    }

    $medData = [
      "client_id" => $med['client_id'],
      "order_id" => $med['order_id'],
      "date" => $med['date'] ?? date('Y-m-d'),
    ];

    // Call the model method to perform the soft delete
    $result = $this->ordersModel->updateMed($medData);

    if (is_array($result) && isset($result['status']) && $result['status'] === 'success') {
      http_response_code(200);
      echo json_encode($result);
    } else {
      http_response_code(500);
      echo json_encode([
        "status" => "error",
        "message" => $result['message'] ?? "Failed to update med"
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

    $client_id = filter_var($_GET['client_id'], FILTER_SANITIZE_NUMBER_INT);
    if (!is_numeric($client_id) || $client_id <= 0) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid client ID"]);
      return;
    }

    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $service = isset($_GET['service']) ? $_GET['service'] : null;

    if ($date && !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid date format. Use YYYY-MM-DD."]);
      return;
    }

    if ($service && !is_numeric($service)) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid service ID"]);
      return;
    }

    $orders = $this->ordersModel->getDrugOrders($client_id, $date, $service);

    if ($orders === false || empty($orders)) {
      http_response_code(404);
      echo json_encode(["message" => "No orders found"]);
      return;
    }

    echo json_encode($orders);
  }
}

$api = new OrdersAPI();
$api->handleRequest();