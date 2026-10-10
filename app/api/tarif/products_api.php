<?php
// app/api/tarif/products_api.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../controllers/tarif/ProductController.php';

header('Content-Type: application/json');

$controller = new ProductController();

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'list':
        echo json_encode($controller->list());
        break;

    case 'add':
        $controller->store();
        echo json_encode(['status' => 'success']);
        break;

    case 'update':
        $controller->update();
        echo json_encode(['status' => 'updated']);
        break;

    case 'delete':
        $controller->delete();
        echo json_encode(['status' => 'deleted']);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}