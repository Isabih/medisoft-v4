<?php
require_once __DIR__ . '/../models/Diagnostic.php';
require_once __DIR__ . '/../models/SecDiagnostic.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header("Content-Type: application/json");

class OrdersAPI
{
    private $diagModel;
    private $ordersModel;

    public function __construct()
    {
        $this->diagModel = new Diagnostic();
        $this->diagModel = new SecDiagnostic();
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
                if (isset($_GET['client_id']) && isset($_GET['diag_id']) && isset($_GET['date'])) {
                    $this->updateDiagnostic($_GET['client_id'], $_GET['diag_id'], $_GET['date']);
                } else {
                    http_response_code(400);
                    echo json_encode(["message" => "Missing parameters"]);
                }
                break;
            case 'DELETE':
                // You can implement DELETE logic if needed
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

        // First insert the order
        $orderData = [
            "client_id" => $input['client_id'] ?? null,
            "diag_id" => $input['diag_id'] ?? null,
            "date" => $input['date'] ?? date('Y-m-d'),
            "user" => $input['user'] ?? null,
            "online" => $input['online'] ?? date('F-Y'),
            "rhie_status" => $input['rhie_status'] ?? 'finished',
        ];

        // $orderResult = $this->ordersModel->insertOrder($orderData);
        $diagResult = $this->diagModel->insertdiagnostic($orderData);

        if ($diagResult['status'] === 'success') {
            http_response_code(201);
            echo json_encode(["message" => "Order created", "diag_client_id" => $diagResult['diag_client_id']]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error inserting order", "error" => $diagResult['message']]);
        }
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
        $orders = $this->diagModel->getSecDiag($client_id, $date, $service);

        // Check if the orders were successfully fetched
        if ($orders === false) {
            http_response_code(500);
            echo json_encode(["message" => "Error fetching orders"]);
            return;
        }

        // Return the orders as JSON
        echo json_encode($orders);
    }

    private function updateDiagnostic($client_id, $diag_id, $date)
    {
        // Get raw JSON input
        $data = json_decode(file_get_contents("php://input"), true);

        // Check if all required fields are present
        if (!isset($data['client_id'], $data['diag_id'], $data['date'])) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Missing required parameters"]);
            return;
        }

        // Sanitize inputs
        $client_id = filter_var($data['client_id'], FILTER_SANITIZE_NUMBER_INT);
        $diag_id = filter_var($data['diag_id'], FILTER_SANITIZE_NUMBER_INT);
        $date = filter_var($data['date'], FILTER_SANITIZE_STRING);

        // Validate inputs
        if (!is_numeric($client_id) || !is_numeric($diag_id) || empty($date)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Invalid input format"]);
            return;
        }

        // Call model method to update
        $result = $this->diagModel->updateDiagnostic($client_id, $diag_id, $date);

        // Send appropriate response
        if ($result['status'] === 'success') {
            http_response_code(200);
            echo json_encode($result);
        } else {
            http_response_code(500);
            echo json_encode($result);
        }
    }
}

$api = new OrdersAPI();
$api->handleRequest();
