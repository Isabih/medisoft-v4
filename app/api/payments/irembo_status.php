<?php

declare(strict_types=1);
require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); exit; }
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentService.php';
try {
    $pdo = (new Database())->connect();
    $result = (new IremboPaymentService($pdo))->currentStatus(
        (int) ($_GET['client_id'] ?? 0), (string) ($_GET['date'] ?? '')
    );
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('Irembo status: ' . $e->getMessage());
    http_response_code(409);
    echo json_encode(['status' => 'error', 'message' => 'Unable to verify Irembo status.']);
}
