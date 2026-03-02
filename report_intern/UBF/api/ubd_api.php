<?php
//ubd/api/ubd_api.php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../models/UbfModel.php';
require_once __DIR__ . '/../controllers/UbfController.php';

// Initialize database connection
// $database = new Database();
// $db = $database->connect();
$db = (new $database)->connect();

// if (!$db) {
//     http_response_code(500);
//     echo json_encode(['status'=>500,'message'=>'Database connection failed','data'=>null]);
//     exit();
// }

// Initialize controller
$controller = new UbfController($db);

// Get the request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Handle different actions
if ($method == 'GET') {
    switch($action) {
        case 'detailed_summary':
            $controller->getDetailedSummary();
            break;
        case 'category_breakdown':
            $controller->getCategoryBreakdown();
            break;
        case 'period_breakdown':
            $controller->getPeriodBreakdown();
            break;
        case 'all':
        default:
            $controller->getAllUBFData();
            break;
    }
} else {
    http_response_code(405);
    echo json_encode([
                'status' => 405,
        'message' => 'Method not allowed'
    ]);
}
?>