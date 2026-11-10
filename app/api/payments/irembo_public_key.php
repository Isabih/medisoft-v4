<?php
declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentMode.php';
require_once __DIR__ . '/../../logics/LocalIremboGateway.php';
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

try {
    $pdo = (new Database())->connect();

    $mode = IremboPaymentMode::current($pdo);

    if ($mode === 'local') {
        // Does not contact the Central server.
        // Rejects Local mode unless the merchant is approved.
        $gateway = new LocalIremboGateway($pdo);

        $publicKey = trim($gateway->publicKey());

        if (!preg_match(
            '/^pk_live_[A-Za-z0-9]+$/',
            $publicKey
        )) {
            throw new RuntimeException(
                'Invalid Local IremboPay public key.'
            );
        }

        echo json_encode([
            'status' => 'success',
            'mode' => 'local',
            'public_key' => $publicKey,
        ], JSON_THROW_ON_ERROR);

        exit;
    }

    // Existing Central merchant verification.
    $response = (new MedisoftCentralPaymentClient())
        ->request('GET', '/health-center/config');

    $hc = $response['health_center'] ?? [];

    if (!is_array($hc)) {
        throw new RuntimeException(
            'Invalid Central facility configuration.'
        );
    }

    $code = trim((string) ($hc['code'] ?? ''));
    $account = trim((string) (
        $hc['payment_account_identifier'] ?? ''
    ));
    $publicKey = trim((string) (
        $hc['irembopay_public_key'] ?? ''
    ));

    if (
        $code === '' ||
        $account === '' ||
        !hash_equals($code, $account) ||
        empty($hc['is_active']) ||
        empty($hc['payment_ready']) ||
        !preg_match('/^pk_live_[A-Za-z0-9]+$/', $publicKey)
    ) {
        throw new RuntimeException(
            'Central merchant verification failed.'
        );
    }

    echo json_encode([
        'status' => 'success',
        'mode' => 'central',
        'health_center' => (string) ($hc['name'] ?? ''),
        'health_center_code' => $code,
        'public_key' => $publicKey,
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log(
        'Irembo public key verification: ' . $e->getMessage()
    );

    http_response_code(503);

    echo json_encode([
        'status' => 'error',
        'message' =>
            'Verified IremboPay merchant configuration unavailable.',
    ]);
}
