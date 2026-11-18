<?php
// app/api/cashier/analysis/paid_item_report_api.php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../../link2.php';
require_once __DIR__ . '/../../../models/cashier/PaidItemReportModel.php';
require_once __DIR__ . '/../../../controllers/cashier/PaidItemReportController.php';

$db = (new Database())->connect();

$model = new PaidItemReportModel($db);
$controller = new PaidItemReportController($model);

$input = array_merge($_GET, $_POST);

$action = $input['action'] ?? 'report';

if ($action === 'periods') {
    echo json_encode($controller->getPeriods());
    exit;
}

echo json_encode($controller->handle($input));
