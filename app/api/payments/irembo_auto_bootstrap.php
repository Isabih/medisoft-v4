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

require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../logics/IremboPaymentMode.php';
require_once __DIR__ . '/../../logics/LocalIremboGateway.php';
require_once __DIR__ . '/../../logics/MedisoftFacilityPaymentConfig.php';
require_once __DIR__ . '/../../logics/MedisoftInstallationProvisioningClient.php';
require_once __DIR__ . '/../../logics/MedisoftCentralPaymentClient.php';

try {
    $pdo = (new Database())->connect();
    $mode = IremboPaymentMode::current($pdo);

    if ($mode === 'local') {
        // Local mode never contacts Central.
        $approval = $pdo->query(
            "SELECT local_verified
             FROM irembo_payment_mode
             WHERE id = 1"
        )->fetchColumn();

        if ((int) $approval !== 1) {
            echo json_encode([
                'status' => 'not_ready',
                'mode' => 'local',
                'message' =>
                    'Local mode is selected, but the merchant is not approved. ' .
                    'No payment has been created.',
            ], JSON_THROW_ON_ERROR);
            exit;
        }

        $gateway = new LocalIremboGateway($pdo);

        if (!preg_match(
            '/^pk_live_[A-Za-z0-9]+$/',
            $gateway->publicKey()
        )) {
            throw new RuntimeException(
                'Local public key validation failed.'
            );
        }

        echo json_encode([
            'status' => 'ready',
            'mode' => 'local',
            'message' => 'Local IremboPay configuration is ready.',
        ], JSON_THROW_ON_ERROR);
        exit;
    }

    // Existing Central provisioning and readiness logic.
    $local = MedisoftFacilityPaymentConfig::load();
    $fosa = (string) $local['HEALTH_CENTER_FOSA_ID'];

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
                'mode' => 'central',
                'message' => 'Central payments are not enabled.',
            ]);
            exit;
        }

        echo json_encode([
            'status' => 'ready',
            'mode' => 'central',
            'message' => 'Central IremboPay connected.',
            'fosa_id' => $fosa,
        ]);
        exit;

    } catch (Throwable $connectionError) {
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
                'mode' => 'central',
                'message' => 'Awaiting central approval.',
            ]);
            exit;
        }

        if ($installationStatus !== 'unregistered') {
            throw $connectionError;
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $last = (int) (
        $_SESSION['irembo_auto_enrollment_attempt'] ?? 0
    );

    if ($last > 0 && time() - $last < 600) {
        echo json_encode([
            'status' => 'pending',
            'mode' => 'central',
            'message' => 'Check central installation approval.',
        ]);
        exit;
    }

    $registration =
        MedisoftInstallationProvisioningClient::requestEnrollment();

    $_SESSION['irembo_auto_enrollment_attempt'] = time();

    echo json_encode([
        'status' => 'pending',
        'mode' => 'central',
        'message' => 'Awaiting central administrator approval.',
        'registration_status' => $registration['status'],
    ], JSON_THROW_ON_ERROR);

} catch (Throwable $e) {
    error_log('Irembo bootstrap: ' . $e->getMessage());

    http_response_code(503);

    echo json_encode([
        'status' => 'not_ready',
        'message' =>
            'Selected IremboPay gateway is not verified or available. ' .
            'No payment has been created.',
    ]);
}
