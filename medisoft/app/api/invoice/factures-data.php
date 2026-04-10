<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../link2.php';

require_once __DIR__ . '/../../controllers/invoice/FacturesController.php';
require_once __DIR__ . '/../../models/invoice/FacturesModel.php';


try {

    $controller = new FacturesController($link);

    $data = $controller->getFactures();

    echo json_encode([
        "status" => "success",
        "data" => $data
    ]);
} catch (Exception $e) {

    echo json_encode([
        "status" => "success",
        "count" => count($data),
        "data" => $data
    ]);
}