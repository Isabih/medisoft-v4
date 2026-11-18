<?php
// app/api/cashier/analysis/deleted_report_api.php
declare(strict_types=1);

session_start();
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/../../../../link2.php"; // must define $pdo (PDO)
require_once __DIR__ . "/../../../models/cashier/DeletedReportModel.php";
require_once __DIR__ . "/../../../controllers/cashier/DeletedReportController.php";

try {
    $db = (new Databasee())->getConnection();
    // $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $model = new DeletedReportModel($db);
    $controller = new DeletedReportController($model);

    $action = strtolower(trim((string)($_GET["action"] ?? "list")));

    switch ($action) {
        case "list":
            echo json_encode($controller->listByDate($_GET, $_SESSION), JSON_UNESCAPED_UNICODE);
            break;

        default:
            http_response_code(400);
            echo json_encode(["ok" => false, "error" => "Unknown action"], JSON_UNESCAPED_UNICODE);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["ok" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}