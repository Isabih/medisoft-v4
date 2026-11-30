<?php
/**
 * Test script to verify HIV Care client API is working
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/controllers/ClientController.php';
    $controller = new ClientController();
    $controller->index();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
