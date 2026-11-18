<?php
//app/api/cashier/analysis/invoicefinder_search_api.php
// This API endpoint allows searching for receipt details based on receipt_id

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';

require_once __DIR__ . '/../../../models/cashier/InvoicefinderSearchModel.php';
require_once __DIR__ . '/../../../controllers/cashier/InvoicefinderSearchController.php';

$db = (new Database())->connect();

$model = new InvoicefinderSearchModel($db);
$controller = new InvoicefinderSearchController($model);

$result = $controller->handle($_GET);

if (isset($result['status']) && is_int($result['status'])) {
    http_response_code($result['status']);
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
