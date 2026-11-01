<?php

declare(strict_types=1);
require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
PaymentApiSecurity::requireCsrf();
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentService.php';
try {
    $v = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
    $pdo = (new Database())->connect();
    $connectedDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();

    if (
        !defined('DB_NAME') ||
        !hash_equals((string) DB_NAME, $connectedDatabase)
    ) {
        throw new RuntimeException('Wrong database.');
    }

    require_once __DIR__ . '/../../logics/MedisoftFacilityPaymentConfig.php';
    MedisoftFacilityPaymentConfig::load();
    require_once __DIR__ . '/../../logics/IremboPaymentMode.php';
    // The payment service selects the configured gateway.
    // Local activation remains protected by LocalIremboGateway.
    IremboPaymentMode::current($pdo);

    $result = (new IremboPaymentService($pdo))->initiate(
        (int) ($v['client_id'] ?? 0), (string) ($v['date'] ?? ''),
        (string) ($v['snapshot_hash'] ?? ''), (string) ($v['phone'] ?? ''),
        (string) ($v['idempotency_key'] ?? '')
    );
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    $reference = bin2hex(random_bytes(6));

    error_log(
        '[Irembo ' . $reference . '] ' .
        get_class($e) . ': ' . $e->getMessage()
    );

    http_response_code(
        $e instanceof InvalidArgumentException ? 422 : 409
    );

    echo json_encode([
        'status' => 'error',
        'message' => $e instanceof InvalidArgumentException
            ? $e->getMessage()
            : 'Payment could not be started. Check the existing payment status before trying again.',
        'reference' => $reference,
    ], JSON_THROW_ON_ERROR);
}
