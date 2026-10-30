<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin']);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode([
        'status' => 'error',
        'message' => 'Method not allowed.',
    ]));
}

PaymentApiSecurity::requireCsrf();

require_once __DIR__ . '/../../logics/MedisoftFacilityPaymentConfig.php';
require_once __DIR__ . '/../../logics/MedisoftInstallationProvisioningClient.php';
require_once __DIR__ . '/../../logics/MedisoftInstallationConfigWriter.php';
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

try {
    $body = json_decode(
        file_get_contents('php://input'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($body)) {
        throw new InvalidArgumentException('Invalid request.');
    }

    $action = $body['action'] ?? '';

    if (!in_array(
        $action,
        ['status', 'request', 'complete', 'verify'],
        true
    )) {
        throw new InvalidArgumentException('Invalid activation action.');
    }

    $config = MedisoftFacilityPaymentConfig::load();

    $fosa = (string) $config['HEALTH_CENTER_FOSA_ID'];
    $code = trim((string) $config['HEALTH_CENTER_CODE']);
    $token = trim((string) $config['HEALTH_CENTER_SYNC_TOKEN']);

    if ($fosa === '' || !preg_match('/^[0-9]{4,20}$/', $fosa)) {
        throw new RuntimeException('Invalid local Health Center FOSA ID.');
    }

    $hasCode = $code !== '';
    $hasToken = $token !== '';

    if ($hasCode !== $hasToken) {
        throw new RuntimeException(
            'Incomplete facility credentials. Administrator assistance required.'
        );
    }

    $configured = $hasCode && $hasToken;

    if ($action === 'status') {
        echo json_encode([
            'status' => 'success',
            'fosa_id' => $fosa,
            'configured' => $configured,
            'message' => $configured
                ? 'Credentials installed. Use Verify Connection.'
                : 'Activation is required.',
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    if ($action === 'verify') {
        if (!$configured) {
            throw new RuntimeException(
                'Health Center activation is required.'
            );
        }

        $result = (new MedisoftCentralPaymentClient())
            ->request('GET', '/health-center/config');

        $center = $result['health_center'] ?? [];

        if (
            !hash_equals($code, (string) ($center['code'] ?? '')) ||
            !hash_equals($code, (string) (
                $center['payment_account_identifier'] ?? ''
            )) ||
            empty($center['is_active']) ||
            empty($center['payment_ready'])
        ) {
            throw new RuntimeException(
                'Facility identity or payment readiness verification failed.'
            );
        }

        echo json_encode([
            'status' => 'success',
            'fosa_id' => $fosa,
            'configured' => true,
            'message' => 'Health Center connection verified.',
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    if ($configured) {
        throw new RuntimeException(
            'Credentials already exist. Existing activation preserved.'
        );
    }

    if ($action === 'request') {
        $result = MedisoftInstallationProvisioningClient::
            requestEnrollment();

        echo json_encode([
            'status' => 'success',
            'fosa_id' => $fosa,
            'activation_status' => $result['status'],
            'message' => $result['message'],
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    // Complete only retrieves credentials for a centrally
    // approved installation using its signed private key.
    $approved = MedisoftInstallationProvisioningClient::
        fetchApprovedConfiguration();

    $approvedFosa = str_pad(
        (string) $approved['fosa_id'],
        4,
        '0',
        STR_PAD_LEFT
    );

    if (!hash_equals($fosa, $approvedFosa)) {
        throw new RuntimeException(
            'Approved Health Center FOSA does not match this installation.'
        );
    }

    $installed = MedisoftInstallationConfigWriter::
        install($approved);

    echo json_encode([
        'status' => 'success',
        'fosa_id' => $fosa,
        'configured' => true,
        'message' => $installed
            ? 'Credentials installed. Please verify the connection.'
            : 'Existing matching credentials preserved.',
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    $reference = bin2hex(random_bytes(6));

    error_log(
        '[Irembo activation ' . $reference . '] ' .
        get_class($e) . ': ' . $e->getMessage()
    );

    http_response_code(
        $e instanceof InvalidArgumentException ? 422 : 409
    );

    echo json_encode([
        'status' => 'error',
        'reference' => $reference,
        'message' => 'Activation could not be completed. ' .
            'Check the installation approval or contact the administrator.',
    ]);
}
