<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
http_response_code(409);

echo json_encode([
    'status' => 'error',
    'message' => 'Direct payment is disabled. Use Cashier Payment Review.'
]);
exit;
