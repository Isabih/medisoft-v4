<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['route'] = 'clients';
$_SESSION['valid_user'] = 'test';
$_SESSION['user_id'] = 1;
$_SESSION['post'] = 'Admin';
$_SESSION['login_time'] = 'now';

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ClientController.php';

// Mock the input
$data = json_encode([
    'givenName' => 'Test',
    'familyName' => 'Direct',
    'sex' => 'Female',
    'dob' => '2000-01-01',
    'phone' => '0780000000',
    'nationalId' => '1198880000000000',
    'upid' => '240501-1234-5678',
    'service' => 'HIV Follow-up',
    'sendToWaitingService' => 'HIV Follow-up'
]);
file_put_contents('php://memory', $data);
// We can't write to php://input. Let's mock hiv_input() instead.
function mock_hiv_input() {
    global $data;
    return json_decode($data, true);
}
// But wait, we can't redefine a function.
// Let's just modify $_POST? No, hiv_input reads php://input.
