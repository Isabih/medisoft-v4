<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ✅ Correct paths using __DIR__
require_once __DIR__ . '/../../models/reports/ReportconsxModel.php';
require_once __DIR__ . '/../../../reports/ReportconsxController.php';

header("Content-Type: application/json");

$controller = new ReportconsxController();

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'getUsers':
        echo json_encode($controller->getUsers());
        break;

    case 'getReport':
        echo json_encode($controller->getReport($_GET));
        break;

    default:
        echo json_encode([
            "status" => "error",
            "message" => "Invalid action"
        ]);
}