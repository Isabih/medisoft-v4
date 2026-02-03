<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/vitals/NcdsClientController.php';

$db = (new Database())->connect();
$controller = new ClientController($db);

$action = $_GET['action'] ?? '';

if ($action === 'todayClients') {
    $controller->fetchTodayClients();
}