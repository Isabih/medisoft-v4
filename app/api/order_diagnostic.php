<?php
require_once __DIR__ . '/../models/Orders.php';
require_once __DIR__ . '/../models/Diagnostic.php';
ini_set('display_errors', 0);   // a JSON API must not print warnings into its answer; they go to the error log
ini_set('log_errors', 1);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

header("Content-Type: application/json");

class OrdersAPI
{
    private $diagModel;
    private $ordersModel;

    public function __construct()
    {
        $this->ordersModel = new Orders();
        $this->diagModel = new Diagnostic();
    }

    public function handleRequest()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $input = json_decode(file_get_contents("php://input"), true);
        $diag = json_decode(file_get_contents("php://input"), true);

        switch ($method) {
            case 'POST':
                $this->handlePost($input);
                break;
            case 'PUT':
                $this->updateDiagnostic($diag);
                // You can implement PUT logic if needed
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
            "diag_id_sec" => $input['diag_id_sec'] ?? null,
            "date" => $input['date'] ?? date('Y-m-d'),
            "ref" => $input['ref'] ?? null,
            "user" => $input['user'] ?? null,
            "online" => $input['online'] ?? date('F-Y'),
            "rhie_status" => $input['rhie_status'] ?? 'finished',
            "service" => $input['service'] ?? null,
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
        $orders = $this->diagModel->getDiagOrders($client_id, $date, $service);

        // Check if the orders were successfully fetched
        if ($orders === false) {
            http_response_code(500);
            echo json_encode(["message" => "Error fetching orders"]);
            return;
        }

        // Return the orders as JSON
        echo json_encode($orders);
    }
    private function updateDiagnostic($diag)
    {
        if (!$diag) {
            http_response_code(400);
            echo json_encode(["message" => "Invalid JSON input"]);
            return;
        }

        $diagData = [
            "client_id" => $diag['client_id'] ?? null,
            "diag_id" => $diag['diag_id'] ?? null,
            "date" => $diag['date'] ?? date('Y-m-d'),
        ];

        // Call model method to update
        $result = $this->diagModel->updateDiagnostic($diagData);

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