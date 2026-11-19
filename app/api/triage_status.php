<?php
require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../controllers/TriageStatusController.php';

$db = new Database();
$conn = $db->connect();

$controller = new TriageStatusController($conn);

if (isset($_GET['from']) && isset($_GET['to'])) {
    $controller->getTriageStatusByDateRange($_GET['from'], $_GET['to']);
} else {
    echo json_encode(["error" => "Missing date parameters"]);
}
