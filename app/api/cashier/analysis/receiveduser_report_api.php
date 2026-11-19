<?php
// app/api/cashier/receiveduser/receiveduser_report_api.php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

// Load model + controller
require_once __DIR__ . '/../../../models/cashier/ReceiveduserReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/ReceiveduserReportController.php';

try {
    // Adjust depending on your link2.php variable name
   $db = (new Database())->connect();

$model = new ReceiveduserReportModel($db);
$controller = new ReceiveduserReportController($model);

$input = array_merge($_GET, $_POST);

echo json_encode($controller->handle($input));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'data' => null,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}