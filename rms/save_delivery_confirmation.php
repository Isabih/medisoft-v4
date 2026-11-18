<?php
header('Content-Type: application/json');
include(__DIR__ . '/../link.php');
include(__DIR__ . '/delivery_confirmation_save_helper.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON payload']);
    exit;
}

$result = saveDeliveryConfirmationLocal($link, $input);
if ($result['success']) {
    echo json_encode([
        'success' => true,
        'message' => 'Delivery confirmation saved locally',
        'confirmationId' => $result['confirmationId']
    ]);
    exit;
}

http_response_code(500);
echo json_encode(['error' => $result['error']]);
exit;
