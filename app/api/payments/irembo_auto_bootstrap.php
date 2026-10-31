<?php

declare(strict_types=1);

require_once __DIR__ . '/../../logics/PaymentApiSecurity.php';

PaymentApiSecurity::requireStaff(['admin', 'accountant']);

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
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

try {
    $local = MedisoftFacilityPaymentConfig::load();
    $fosa = (string) $local['HEALTH_CENTER_FOSA_ID'];

    // First try the approved, signed connection.
    try {
        $result = (new MedisoftCentralPaymentClient())
            ->request('GET', '/health-center/config');

        $center = $result['health_center'] ?? [];

        if (
            !is_array($center) ||
            !hash_equals(
                $fosa,
                (string) ($center['fosa_id'] ?? '')
            )
        ) {
            throw new RuntimeException(
                'FOSA mismatch. Payment activation blocked.'
            );
        }

        if (empty($center['payment_ready'])) {
            echo json_encode([
                'status' => 'not_ready',
                'message' =>
                    'Health Center is connected but payments are not enabled.',
            ]);
            exit;
        }

        echo json_encode([
            'status' => 'ready',
            'message' => 'IremboPay connected successfully.',
            'fosa_id' => $fosa,
        ]);
        exit;

    } catch (Throwable $connectionError) {
        // An approved installation with a payment-connection
        // failure must never attempt a fresh enrollment.
        if (str_contains(
            $connectionError->getMessage(),
            'FOSA mismatch'
        )) {
            throw $connectionError;
        }

        $installationStatus =
            MedisoftInstallationProvisioningClient::enrollmentStatus();

        if ($installationStatus === 'pending') {
            echo json_encode([
                'status' => 'pending',
                'message' =>
                    'Installation awaiting central administrator approval.',
            ]);
            exit;
        }

        if ($installationStatus !== 'unregistered') {
            throw $connectionError;
        }

        // Only an explicit central unregistered response
        // permits the enrollment request below.
    }

    // Never submit registration repeatedly on every page refresh.
    // This is a per-session cooldown, not an approval decision.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $last = (int) (
        $_SESSION['irembo_auto_enrollment_attempt'] ?? 0
    );

    if ($last > 0 && time() - $last < 600) {
        echo json_encode([
            'status' => 'pending',
            'message' =>
                'Installation not yet authorized. Check central approval.',
        ]);
        exit;
    }

    $registration =
        MedisoftInstallationProvisioningClient::requestEnrollment();

    // Apply the cooldown only after central registration responds.
    // Failed requests must not be presented as successfully pending.
    $_SESSION['irembo_auto_enrollment_attempt'] = time();

    echo json_encode([
        'status' => 'pending',
        'message' =>
            'Installation registration submitted or already exists. ' .
            'Awaiting central administrator approval.',
        'registration_status' => $registration['status'],
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    $reference = bin2hex(random_bytes(6));

    error_log(
        '[Irembo bootstrap ' . $reference . '] ' .
        get_class($e) . ': ' . $e->getMessage()
    );

    http_response_code(503);

    echo json_encode([
        'status' => 'error',
        'reference' => $reference,
        'message' =>
            'IremboPay connection unavailable. ' .
            'No payment has been created.',
    ]);
}
