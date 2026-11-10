<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/link2.php';
require_once dirname(__DIR__) . '/app/logics/LocalIremboApproval.php';

function stopApproval(string $message): never
{
    fwrite(STDERR, "STOP: {$message}\n");
    exit(1);
}

function approvalTableExists(PDO $pdo): bool
{
    $stmt = $pdo->query(
        "SELECT COUNT(*)
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'local_irembo_approval_audit'"
    );

    return (int) $stmt->fetchColumn() === 1;
}

try {
    $command = strtolower(trim((string) ($argv[1] ?? '')));
    $actor = trim((string) ($argv[2] ?? ''));
    $evidence = trim((string) ($argv[3] ?? ''));

    if (!in_array(
        $command,
        ['install', 'status', 'approve', 'revoke'],
        true
    )) {
        stopApproval(
            'Usage: php local_irembo_approval.php ' .
            'install|status|approve|revoke'
        );
    }

    $pdo = (new Database())->connect();

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $db = (string) $pdo->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    $facility = MedisoftFacilityPaymentConfig::load();

    $fosa = (string) (
        $facility['HEALTH_CENTER_FOSA_ID'] ?? ''
    );

    if ($db === '' || $fosa === '') {
        throw new RuntimeException(
            'Database or facility identity unavailable.'
        );
    }

    if ($command === 'install') {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS
             local_irembo_approval_audit (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT
                    PRIMARY KEY,
                fosa_id VARCHAR(20) NOT NULL,
                merchant VARCHAR(150) NOT NULL,
                action ENUM('APPROVE','REVOKE') NOT NULL,
                credential_fingerprint CHAR(64) NOT NULL,
                actor VARCHAR(100) NOT NULL,
                evidence_reference VARCHAR(500) NOT NULL,
                created_at TIMESTAMP NOT NULL
                    DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_local_approval_fosa
                    (fosa_id, created_at)
             ) ENGINE=InnoDB
               DEFAULT CHARSET=utf8mb4"
        );

        echo "PASS: Merchant approval audit table ready.\n";
        exit(0);
    }

    $mode = $pdo->query(
        "SELECT active_mode, local_verified
         FROM irembo_payment_mode
         WHERE id = 1"
    )->fetch(PDO::FETCH_ASSOC);

    $merchant = $pdo->query(
        "SELECT fosa_id,
                payment_account_identifier,
                is_enabled
         FROM local_irembo_settings
         WHERE id = 1"
    )->fetch(PDO::FETCH_ASSOC);

    if ($command === 'status') {
        echo "Database: {$db}\n";
        echo "FOSA: {$fosa}\n";

        echo "Mode: " .
            ($mode['active_mode'] ?? 'MISSING') . "\n";

        echo "Approved flag: " .
            ($mode['local_verified'] ?? 'MISSING') . "\n";

        echo "Merchant: " .
            ($merchant['payment_account_identifier']
                ?? 'MISSING') . "\n";

        echo "Merchant enabled: " .
            ($merchant['is_enabled'] ?? 'MISSING') . "\n";

        $authPath = dirname(__DIR__) .
            '/app/config/private/local-irembo-merchant.php';

        echo "Authorization file: " .
            (is_file($authPath) ? 'EXISTS' : 'MISSING') .
            "\n";

        if (
            !$mode ||
            !$merchant ||
            (int) $mode['local_verified'] !== 1 ||
            (int) $merchant['is_enabled'] !== 1
        ) {
            echo "Activation: BLOCKED\n";
            exit(0);
        }

        try {
            $settings = LocalIremboSettings::get(
                true,
                $pdo
            );

            if (!$settings) {
                throw new RuntimeException(
                    'Merchant settings missing.'
                );
            }

            LocalIremboApproval::check($pdo, $settings);

            echo "Activation: APPROVED\n";
        } catch (Throwable $e) {
            echo "Activation: BLOCKED\n";
            echo "Reason: Authorization verification failed.\n";
        }

        exit(0);
    }

    // Administrative changes require privileged CLI access.
    if (
        DIRECTORY_SEPARATOR !== '\\' &&
        function_exists('posix_geteuid') &&
        posix_geteuid() !== 0
    ) {
        throw new RuntimeException(
            'Use sudo for merchant approval changes.'
        );
    }

    if (
        !preg_match('/^[A-Za-z0-9._@-]{3,100}$/', $actor) ||
        strlen($evidence) < 12 ||
        strlen($evidence) > 500
    ) {
        throw new InvalidArgumentException(
            'Valid actor and evidence reference required.'
        );
    }

    if (!approvalTableExists($pdo)) {
        throw new RuntimeException(
            'Approval audit table missing. Run install first.'
        );
    }

    $pdo->beginTransaction();

    $mode = $pdo->query(
        "SELECT active_mode, local_verified
         FROM irembo_payment_mode
         WHERE id = 1
         FOR UPDATE"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$mode) {
        throw new RuntimeException(
            'Payment mode row missing.'
        );
    }

    $merchant = $pdo->query(
        "SELECT fosa_id,
                payment_account_identifier,
                is_enabled
         FROM local_irembo_settings
         WHERE id = 1
         FOR UPDATE"
    )->fetch(PDO::FETCH_ASSOC);

    if (
        !$merchant ||
        !hash_equals(
            $fosa,
            (string) $merchant['fosa_id']
        )
    ) {
        throw new RuntimeException(
            'Saved merchant does not belong to this FOSA.'
        );
    }

    $settings = LocalIremboSettings::get(
        true,
        $pdo
    );

    if (!$settings) {
        throw new RuntimeException(
            'Merchant settings are missing.'
        );
    }

    if ($command === 'approve') {
        // Existing Local invoices must be reconciled
        // before changing the approved merchant state.
        $pending = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM payment_transactions
             WHERE gateway_source = 'local'
               AND status = 'PENDING'"
        )->fetchColumn();

        if ($pending > 0) {
            throw new RuntimeException(
                'Pending Local invoices require reconciliation.'
            );
        }

        // Verify independently authorized merchant,
        // FOSA, fingerprint and evidence reference.
        $auth = LocalIremboApproval::authorization(
            $settings
        );

        if (!hash_equals(
            $auth['evidence_reference'],
            $evidence
        )) {
            throw new RuntimeException(
                'Approval evidence reference mismatch.'
            );
        }

        foreach ([
            'payment_account_identifier',
            'item_code',
            'public_key',
            'secret_key',
            'callback_url'
        ] as $field) {
            if (
                trim((string) ($settings[$field] ?? '')) === ''
            ) {
                throw new RuntimeException(
                    'Incomplete merchant configuration.'
                );
            }
        }

        if (
            !filter_var(
                (string) $settings['callback_url'],
                FILTER_VALIDATE_URL
            ) ||
            strtolower((string) parse_url(
                (string) $settings['callback_url'],
                PHP_URL_SCHEME
            )) !== 'https'
        ) {
            throw new RuntimeException(
                'A valid HTTPS callback URL is required.'
            );
        }

        LocalIremboApproval::record(
            $pdo,
            'APPROVE',
            $settings,
            $actor,
            $evidence
        );

        // Verify the newly recorded approval in
        // the same transaction before enabling.
        LocalIremboApproval::check($pdo, $settings);

        $pdo->exec(
            "UPDATE local_irembo_settings
             SET is_enabled = 1
             WHERE id = 1"
        );

        $pdo->exec(
            "UPDATE irembo_payment_mode
             SET local_verified = 1
             WHERE id = 1"
        );

    } else {
        // Revoke first and retain audit history.
        $pdo->exec(
            "UPDATE local_irembo_settings
             SET is_enabled = 0
             WHERE id = 1"
        );

        $pdo->exec(
            "UPDATE irembo_payment_mode
             SET local_verified = 0
             WHERE id = 1"
        );

        LocalIremboApproval::record(
            $pdo,
            'REVOKE',
            $settings,
            $actor,
            $evidence
        );
    }

    $pdo->commit();

    echo "PASS: Local merchant {$command} recorded.\n";
    echo "Database: {$db}\n";
    echo "FOSA: {$fosa}\n";

    echo "Merchant: " .
        $merchant['payment_account_identifier'] .
        "\n";

    echo "Run status to verify activation.\n";

} catch (Throwable $e) {
    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    stopApproval($e->getMessage());
}
