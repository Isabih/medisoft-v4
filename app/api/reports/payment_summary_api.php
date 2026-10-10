<?php
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../controllers/reports/PaymentSummaryController.php';

header('Content-Type: application/json');

$db = (new Database())->connect();
$controller = new PaymentSummaryController($db);

echo json_encode(
  $controller->handle($_GET),
  JSON_PRETTY_PRINT
);
