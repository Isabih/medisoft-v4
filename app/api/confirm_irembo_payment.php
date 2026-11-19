<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

http_response_code(503);

echo json_encode([
    'status' => 'error',
    'code' => 'PAYMENT_CONFIRMATION_DISABLED',
    'message' => 'Irembo payment confirmation is temporarily unavailable. Please verify the payment with the cashier.',
]);

exit;
