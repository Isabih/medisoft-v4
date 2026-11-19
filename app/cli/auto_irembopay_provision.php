<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../logics/MedisoftInstallationIdentity.php';
require_once __DIR__ . '/../logics/MedisoftInstallationProvisioningClient.php';
require_once __DIR__ . '/../logics/MedisoftInstallationConfigWriter.php';
require_once __DIR__ . '/../logics/MedisoftFacilityPaymentConfig.php';

$provision = in_array('--provision', $argv, true);

try {
    $config = MedisoftFacilityPaymentConfig::load();

    $fosa = trim((string) (
        $config['HEALTH_CENTER_FOSA_ID'] ?? ''
    ));

    $code = trim((string) (
        $config['HEALTH_CENTER_CODE'] ?? ''
    ));

    $token = trim((string) (
        $config['HEALTH_CENTER_SYNC_TOKEN'] ?? ''
    ));

    if ($fosa === '') {
        throw new RuntimeException(
            'Local FOSA ID is missing.'
        );
    }

    echo "Local FOSA: {$fosa}\n";

    if ($code !== '' && $token !== '') {
        echo "Payment credentials: PRESENT\n";
        echo "Existing credentials: PRESERVED\n";
        echo "Provisioning: NOT REQUIRED\n";
        echo "Note: Central authorization was not tested.\n";
        exit(0);
    }

    if ($code !== '' || $token !== '') {
        throw new RuntimeException(
            'Partial credentials detected. Automatic replacement refused.'
        );
    }

    echo "Payment credentials: MISSING\n";

    if (!$provision) {
        echo "Read-only check completed.\n";
        echo "Use --provision for enrollment or retrieval.\n";
        exit(0);
    }

    $installation =
        MedisoftInstallationIdentity::loadOrCreate();

    $identity = $installation['identity'];

    if (!hash_equals(
        $fosa,
        str_pad(
            (string) $identity['fosa_id'],
            4,
            '0',
            STR_PAD_LEFT
        )
    )) {
        throw new RuntimeException(
            'Installation identity FOSA mismatch.'
        );
    }

    echo "Installation identity: READY\n";

    // Try retrieving credentials before requesting
    // registration. Existing approved installations
    // should not need to register again.
    try {
        $approved =
            MedisoftInstallationProvisioningClient::
                fetchApprovedConfiguration();
    } catch (RuntimeException $e) {
        // Authorization failures are not proof that
        // an installation is unregistered.
        // Preserve the existing identity and attempt
        // enrollment without generating another key.
        echo "Configuration not yet available.\n";

        $enrollment =
            MedisoftInstallationProvisioningClient::
                requestEnrollment();

        echo "Enrollment: " .
            $enrollment['status'] . "\n";

        echo "Central administrator approval may be required.\n";
        exit(2);
    }

    $approvedFosa = str_pad(
        (string) $approved['fosa_id'],
        4,
        '0',
        STR_PAD_LEFT
    );

    if (!hash_equals($fosa, $approvedFosa)) {
        throw new RuntimeException(
            'Approved configuration FOSA mismatch.'
        );
    }

    $installed =
        MedisoftInstallationConfigWriter::install(
            $approved
        );

    echo $installed
        ? "Facility configuration installed successfully.\n"
        : "Existing matching configuration preserved.\n";

} catch (Throwable $e) {
    fwrite(
        STDERR,
        "Provisioning stopped: " .
        $e->getMessage() . PHP_EOL
    );

    exit(1);
}
