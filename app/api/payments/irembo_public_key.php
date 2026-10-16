<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';
PaymentApiSecurity::requireStaff(['admin', 'accountant']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    require_once __DIR__ . '/../../../link2.php';

    $pdo = (new Database())->connect();
    $config = require __DIR__ . '/../../config/irembo.central.php';

    $address = $pdo->query(
        'SELECT hc, fosaid FROM address LIMIT 1'
    )->fetch(PDO::FETCH_ASSOC);

    if (!$address) {
        throw new RuntimeException('Health Center not configured.');
    }

    $localFosa = trim((string) $address['fosaid']);
    $configuredFosa = trim(
        (string) ($config['HEALTH_CENTER_FOSA_ID'] ?? '')
    );

    if (
        $localFosa === '' ||
        $configuredFosa === '' ||
        !hash_equals($configuredFosa, $localFosa)
    ) {
        throw new RuntimeException('Health Center identity mismatch.');
    }

    $code = trim((string) ($config['HEALTH_CENTER_CODE'] ?? ''));
    $token = trim((string) ($config['HEALTH_CENTER_SYNC_TOKEN'] ?? ''));
    $base = rtrim((string) ($config['CENTRAL_API_URL'] ?? ''), '/');

    if (
        $code === '' ||
        $token === '' ||
        !str_starts_with($base, 'https://')
    ) {
        throw new RuntimeException('Central configuration unavailable.');
    }

    $ch = curl_init($base . '/health-center/config');

    if ($ch === false) {
        throw new RuntimeException('Connection unavailable.');
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-Health-Center-Code: ' . $code,
            'X-Sync-Token: ' . $token,
            'X-Fosa-Id: ' . $localFosa,
        ],
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $status !== 200) {
        throw new RuntimeException('Central verification failed.');
    }

    $data = json_decode($response, true);
    $hc = $data['health_center'] ?? [];

    $publicKey = trim(
        (string) ($hc['irembopay_public_key'] ?? '')
    );

    if (
        !is_array($hc) ||
        !hash_equals($code, (string) ($hc['code'] ?? '')) ||
        !hash_equals(
            $code,
            (string) ($hc['payment_account_identifier'] ?? '')
        ) ||
        $publicKey === '' ||
        empty($hc['payment_ready']) ||
        empty($hc['is_active'])
    ) {
        throw new RuntimeException('Merchant verification failed.');
    }

    echo json_encode([
        'status' => 'success',
        'health_center' => $hc['name'],
        'health_center_code' => $code,
        'public_key' => $publicKey,
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log('Irembo public key verification: ' . $e->getMessage());

    http_response_code(503);

    echo json_encode([
        'status' => 'error',
        'message' => 'Verified IremboPay configuration unavailable.',
    ]);
}
