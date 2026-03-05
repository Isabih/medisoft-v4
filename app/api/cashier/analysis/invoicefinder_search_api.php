<?php
// app/api/cashier/analysis/invoicefinder_search_api.php

header('Content-Type: application/json; charset=utf-8');

session_start();

require_once __DIR__ . '/../../../../link2.php';

require_once __DIR__ . '/../../../models/cashier/InvoicefinderSearchModel.php';
require_once __DIR__ . '/../../../controllers/cashier/InvoicefinderSearchController.php';

$db = (new Database())->connect();

$model = new InvoicefinderSearchModel($db);
$controller = new InvoicefinderSearchController($model);

$result = $controller->handle($_SERVER['REQUEST_METHOD'], $_GET, $_POST, $_SESSION);

