<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

    $response = (new MedisoftCentralPaymentClient())
        ->request('GET', '/health-center/config');

    $hc = $response['health_center'] ?? [];

    if (!is_array($hc)) {
        throw new RuntimeException('Invalid facility configuration.');
    }

    $code = trim((string) ($hc['code'] ?? ''));

    $account = trim(
        (string) ($hc['payment_account_identifier'] ?? '')
    );

    $publicKey = trim(
        (string) ($hc['irembopay_public_key'] ?? '')
    );

    if (
        $code === '' ||
        $account === '' ||
        !hash_equals($code, $account) ||
        empty($hc['is_active']) ||
        empty($hc['payment_ready']) ||
        !preg_match('/^pk_live_[A-Za-z0-9]+$/', $publicKey)
    ) {
        throw new RuntimeException(
            'Merchant verification failed.'
        );
    }

    echo json_encode([
        'status' => 'success',
        'health_center' => (string) ($hc['name'] ?? ''),
        'health_center_code' => $code,
        'public_key' => $publicKey,
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log(
        'Irembo public key verification: ' .
        $e->getMessage()
    );

    http_response_code(503);

    echo json_encode([
        'status' => 'error',
        'message' => 'Verified IremboPay configuration unavailable.',
    ]);
}
