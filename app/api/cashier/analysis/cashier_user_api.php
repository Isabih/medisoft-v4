<?php
// app/api/cashier/cashier_user_total_api.php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

require_once __DIR__ . '/../../../models/cashier/CashierUserModel.php';
require_once __DIR__ . '/../../../controllers/cashier/CashierUserController.php';

try {
    $db = (new Database())->connect();

    $model = new CashierUserModel($db);
    $controller = new CashierUserController($model);

    echo json_encode($controller->handle($_GET), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'Server error',
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}