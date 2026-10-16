<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');

    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed',
    ]);

    exit;
}

// Initially allow only confirmed financial roles.
PaymentApiSecurity::requireStaff([
    'admin',
    'accountant',
]);

echo json_encode([
    'status' => 'success',
    'csrf_token' => PaymentApiSecurity::csrfToken(),
]);
