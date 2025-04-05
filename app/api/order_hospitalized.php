<?php
require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/../models/Hospitalized.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");

class OrdersAPI
{
  private $hospitalModel;
  private $ordersModel;

  public function __construct()
  {
    $this->ordersModel = new Orders();
    $this->hospitalModel = new Hospitalized();
  }

  public function handleRequest()
  {
    $method = $_SERVER['REQUEST_METHOD'];
    $input = json_decode(file_get_contents("php://input"), true);

    switch ($method) {
      case 'POST':
        $this->handlePost($input);
        break;
      case 'PUT':
        // You can implement PUT logic if needed
        break;
      case 'DELETE':
        // You can implement DELETE logic if needed
        break;
      case 'GET':
        // You can implement GET logic if needed
        break;
      default:
        http_response_code(405);
        echo json_encode(["message" => "Method not allowed"]);
        break;
    }
  }

  private function handlePost($input)
  {
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    // First insert the order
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
      echo json_encode(["message" => "Error inserting order", "error" => $orderResult['message']]);
      return;
    }

    $order_id = $orderResult['order_id'];

    // Then insert the hospital record with order_id
    $hospitalData = [
      "entry_date" => $input['entry_date'] ?? date('Y-m-d'),
      "exit_date" => $input['exit_date'] ?? date('Y-m-d'),
      "client_id" => $input['client_id'] ?? null,
      "order_id" => $order_id,
      "date" => $input['date'] ?? date('Y-m-d'),
      "user" => $input['user'] ?? null,
    ];

    $hospitalResult = $this->hospitalModel->insertHospital($hospitalData);

    if ($hospitalResult['status'] !== 'success') {
      http_response_code(500);
      echo json_encode([
        "message" => "Order created but hospital insert failed",
        "order_id" => $order_id,
        "error" => $hospitalResult['message']
      ]);
      return;
    }

    // Success response
    http_response_code(201);
    echo json_encode([
      "message" => "Order and hospital record created successfully",
      "order_id" => $order_id,
      "id_hosp" => $hospitalResult['id_hosp'] ?? null
    ]);
  }
}

$api = new OrdersAPI();
$api->handleRequest();