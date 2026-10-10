<?php
// app/api/cashier/analysis/invoicefinder_report_api.php


header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

require_once __DIR__ . '/../../../models/cashier/InvoicefinderReceiptModel.php';
require_once __DIR__ . '/../../../controllers/cashier/InvoicefinderReceiptController.php';

$db = (new Database())->connect();

$model = new InvoicefinderReceiptModel($db);
$controller = new InvoicefinderReceiptController($model);

$result = $controller->handle($_GET);

if (isset($result['status']) && is_int($result['status'])) {
    http_response_code($result['status']);
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);