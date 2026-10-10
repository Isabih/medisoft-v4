<?php
// app/api/cashier/debts/debt2_api.php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../models/cashier/CashierdebtsReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/CashierdebtsReportController.php';

try {
  $db = (new Database())->connect();

    $model = new CashierdebtsReportModel($db);
    $controller = new CashierdebtsReportController($model);

    $action = strtolower(trim((string)($_GET["action"] ?? "list")));

    switch ($action) {
        case "list":
            echo json_encode($controller->list(), JSON_UNESCAPED_UNICODE);
            break;

        case "pay":
            if ($_SERVER["REQUEST_METHOD"] !== "POST") {
                http_response_code(405);
                echo json_encode(["ok" => false, "error" => "POST required"]);
                break;
            }
            echo json_encode($controller->pay($_POST, $_SESSION), JSON_UNESCAPED_UNICODE);
            break;

        case "product_add":
            if ($_SERVER["REQUEST_METHOD"] !== "POST") {
                http_response_code(405);
                echo json_encode(["ok" => false, "error" => "POST required"]);
                break;
            }
            echo json_encode($controller->productCreate($_POST, $_SESSION), JSON_UNESCAPED_UNICODE);
            break;

        case "product_delete":
            if ($_SERVER["REQUEST_METHOD"] !== "POST") {
                http_response_code(405);
                echo json_encode(["ok" => false, "error" => "POST required"]);
                break;
            }
            echo json_encode($controller->productDelete($_POST, $_SESSION), JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(["ok" => false, "error" => "Unknown action"]);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => $e->getMessage()]);
}