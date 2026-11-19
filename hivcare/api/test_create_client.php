<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'id' => '',
    'givenName' => 'Test',
    'familyName' => 'Client',
    'sex' => 'Male',
    'dob' => '2000-01-01',
    'phone' => '0780000000',
    'nationalId' => '1198880000000000',
    'upid' => '240501-1234-5678',
    'service' => 'HIV Follow-up',
    'sendToWaitingService' => 'HIV Follow-up'
];

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ClientController.php';

$controller = new ClientController();
try {
    $controller->store();
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
