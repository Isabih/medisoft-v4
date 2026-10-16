<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function cashPreviewResponse(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    cashPreviewResponse(405, [
        'status' => 'error',
        'message' => 'Method not allowed',
    ]);
}

if (
    empty($_SESSION['valid_user']) ||
    empty($_SESSION['user_id'])
) {
    cashPreviewResponse(401, [
        'status' => 'error',
        'message' => 'Authentication required',
    ]);
}

// Initially restrict financial information to verified roles.
if (
    ($_SESSION['adm'] ?? null) !== 'admin' &&
    ($_SESSION['acc'] ?? null) !== 'accountant'
) {
    cashPreviewResponse(403, [
        'status' => 'error',
        'message' => 'Access denied',
    ]);
}

$clientId = filter_var(
    $_GET['client_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$date = trim((string) ($_GET['date'] ?? ''));

$parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

if (
    !$clientId ||
    !$parsed ||
    $parsed->format('Y-m-d') !== $date
) {
    cashPreviewResponse(422, [
        'status' => 'error',
        'message' => 'Valid client_id and date are required',
    ]);
}

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/CashPaymentService.php';

try {
    $pdo = (new Database())->connect();

    $service = new CashPaymentService($pdo);

    $result = $service->preview(
        (int) $clientId,
        $date
    );

    cashPreviewResponse(200, [
        'status' => 'success',
        'data' => $result,
    ]);

} catch (Throwable $e) {
    error_log('Cash preview error: ' . $e->getMessage());

    cashPreviewResponse(500, [
        'status' => 'error',
        'message' => 'Unable to validate cash payment',
    ]);
}
