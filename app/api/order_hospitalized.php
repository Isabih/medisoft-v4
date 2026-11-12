<?php
require_once __DIR__ . '/reception_guard.php';   // 12 Nov 2026: reception cannot delete consultation items
require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/../models/Hospitalized.php';
ini_set('display_errors', 0);   // a JSON API must not print warnings into its answer; they go to the error log
ini_set('log_errors', 1);
ini_set('display_startup_errors', 0);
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

    // Read input ONCE
    $raw = file_get_contents("php://input");
    $data = json_decode($raw, true);

    switch ($method) {
      case 'POST':
        $this->handlePost($data);
        break;

      case 'PUT':
        $this->updateHosp($data);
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


  private function handlePost($input)
  {
    if (!$input) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid JSON input"]);
      return;
    }

    if (($input['action'] ?? '') === 'set_exit') {
      $result = $this->hospitalModel->setExitDate((int) ($input['id_hosp'] ?? 0), (int) ($input['client_id'] ?? 0), (string) ($input['exit_date'] ?? ''));
      http_response_code(($result['status'] ?? '') === 'success' ? 200 : 400);
      echo json_encode($result);
      return;
    }

    // Calculate quantity as the number of days between entry_date and exit_date (inclusive)
    $entryDate = isset($input['entry_date']) ? new DateTime($input['entry_date']) : new DateTime();
    $exitDate = isset($input['exit_date']) ? new DateTime($input['exit_date']) : new DateTime();
    // $interval = $entryDate->diff($exitDate);
    // $days = $interval->days + 1; // add 1 to include the entry date itself
    $interval = $entryDate->diff($exitDate);
    $days = max($interval->days, 1);
    // Ensure days is at least 1 to avoid zero or negative quantities
    if ($days < 1) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid date range. Entry date must be before exit date."]);
      return;
    }

    // First insert the order
    $orderData = [
      "client_id" => $input['client_id'] ?? null,
      "item" => $input['item'] ?? null,
      "type" => $input['type'] ?? null,
      "quantity" => $days, // calculated quantity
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
      "entry_date" => $entryDate->format('Y-m-d'),
      "exit_date" => $exitDate->format('Y-m-d'),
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

  private function getOrders()
  {
    // Check if the client_id is set in the GET request
    if (!isset($_GET['client_id'])) {
      http_response_code(400);
      echo json_encode(["message" => "Client ID required"]);
      return;
    }

    // Sanitize and validate the client_id (ensure it's numeric)
    $client_id = filter_var($_GET['client_id'], FILTER_SANITIZE_NUMBER_INT);
    if (!is_numeric($client_id) || $client_id <= 0) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid client ID"]);
      return;
    }

    // Sanitize the date and service parameters (if present)
    $date = isset($_GET['date']) ? $_GET['date'] : null;
    $service = isset($_GET['service']) ? $_GET['service'] : null;

    // Validate the date format (YYYY-MM-DD)
    if ($date && !preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid date format. Use YYYY-MM-DD."]);
      return;
    }

    // Sanitize service parameter if present (ensure it's numeric)
    if ($service && !is_numeric($service)) {
      http_response_code(400);
      echo json_encode(["message" => "Invalid service ID"]);
      return;
    }

    // Get orders from the model (this assumes you have a method `getHospitalOrders`)
    $orders = $this->ordersModel->getHospitalOrders($client_id, $date, $service);

    // Check if the orders were successfully fetched
    if ($orders === false) {
      http_response_code(500);
      echo json_encode(["message" => "Error fetching orders"]);
      return;
    }

    // Return the orders as JSON
    echo json_encode($orders);
  }

  private function updateHosp($hosp)
  {
    if (!$hosp || empty($hosp['order_id']) || empty($hosp['client_id'])) {
      http_response_code(400);
      echo json_encode(["status" => "error", "message" => "Missing required fields: order_id and client_id"]);
      return;
    }

    $hospData = [
      "client_id" => $hosp['client_id'],
      "order_id" => $hosp['order_id'],
      "date" => $hosp['date'] ?? date('Y-m-d'),
    ];

    // Call the model method to perform the soft delete
    $result = $this->ordersModel->updateHosp($hospData);

    if (is_array($result) && isset($result['status']) && $result['status'] === 'success') {
      http_response_code(200);
      echo json_encode($result);
    } else {
      http_response_code(500);
      echo json_encode([
        "status" => "error",
        "message" => $result['message'] ?? "Failed to update hosp"
      ]);
    }
  }
}

$api = new OrdersAPI();
$api->handleRequest();
