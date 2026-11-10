<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function paymentResponse(int $httpCode, array $data): void
{
    http_response_code($httpCode);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    paymentResponse(405, [
        'status' => 'error',
        'message' => 'Method not allowed',
    ]);
}

if (
    empty($_SESSION['valid_user']) ||
    empty($_SESSION['user_id'])
) {
    paymentResponse(401, [
        'status' => 'error',
        'message' => 'Authentication required',
    ]);
}

$clientId = filter_var(
    $_GET['client_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$date = trim((string) ($_GET['date'] ?? ''));

if (!$clientId || $date === '') {
    paymentResponse(422, [
        'status' => 'error',
        'message' => 'Valid client_id and date are required',
    ]);
}

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/PaymentStatusService.php';

try {
    $pdo = (new Database())->connect();

    $service = new PaymentStatusService($pdo);

    $result = $service->getStatus(
        (int) $clientId,
        $date
    );

    paymentResponse(200, [
        'status' => 'success',
        'data' => $result,
    ]);

} catch (InvalidArgumentException $e) {
    paymentResponse(422, [
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);

} catch (Throwable $e) {
    error_log('Payment status API error: ' . $e->getMessage());

    paymentResponse(500, [
        'status' => 'error',
        'message' => 'Unable to retrieve payment status',
    ]);
}
