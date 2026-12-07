<?php
declare(strict_types=1);

/*
 * Local IremboPay merchant approval.
 * CLI only. Never expose as a web endpoint.
 *
 * Commands:
 *   php scripts/local_irembo_approval.php install
 *   php scripts/local_irembo_approval.php status
 *   php scripts/local_irembo_approval.php approve ACTOR EVIDENCE_REFERENCE
 *   php scripts/local_irembo_approval.php revoke ACTOR REASON
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/link2.php';
require_once dirname(__DIR__) . '/app/logics/LocalIremboSettings.php';

function approvalFingerprint(array $s): string
{
    $data = [
        'fosa' => (string) ($s['fosa_id'] ?? ''),
        'merchant' => (string) ($s['payment_account_identifier'] ?? ''),
        'item' => (string) ($s['item_code'] ?? ''),
        'public' => (string) ($s['public_key'] ?? ''),
        'secret' => (string) ($s['secret_key'] ?? ''),
        'callback' => (string) ($s['callback_url'] ?? ''),
    ];

    return hash(
        'sha256',
        json_encode($data, JSON_THROW_ON_ERROR)
    );
}

function approvalAuthorization(array $settings): void
{
    $path = dirname(__DIR__) .
        '/app/config/private/local-irembo-merchant.php';

    if (!is_file($path)) {
        throw new RuntimeException(
            'Independent merchant authorization file is missing.'
        );
    }

    $authorization = require $path;

    if (!is_array($authorization)) {
        throw new RuntimeException('Invalid merchant authorization.');
    }

    $expectedFosa = (string) ($settings['fosa_id'] ?? '');
    $expectedMerchant = (string) (
        $settings['payment_account_identifier'] ?? ''
    );

    if (
        $expectedFosa === '' ||
        $expectedMerchant === '' ||
        !hash_equals(
            $expectedFosa,
            (string) ($authorization['fosa_id'] ?? '')
        ) ||
        !hash_equals(
            $expectedMerchant,
            (string) ($authorization['payment_account_identifier'] ?? '')
        )
    ) {
        throw new RuntimeException(
            'Merchant authorization does not match this FOSA.'
        );
    }
}

try {
    $command = $argv[1] ?? '';
    $actor = trim((string) ($argv[2] ?? ''));
    $reference = trim((string) ($argv[3] ?? ''));

    $pdo = (new Database())->connect();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $db = (string) $pdo->query(
        'SELECT DATABASE()'
    )->fetchColumn();

    $facility = MedisoftFacilityPaymentConfig::load();
    $fosa = (string) ($facility['HEALTH_CENTER_FOSA_ID'] ?? '');

    if ($db === '' || $fosa === '') {
        throw new RuntimeException('Facility identity unavailable.');
    }

    if ($command === 'install') {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS local_irembo_approval_audit (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                fosa_id VARCHAR(20) NOT NULL,
                merchant VARCHAR(150) NOT NULL,
                action ENUM('APPROVE','REVOKE') NOT NULL,
                credential_fingerprint CHAR(64) NOT NULL,
                actor VARCHAR(100) NOT NULL,
                evidence_reference VARCHAR(500) NOT NULL,
                created_at TIMESTAMP NOT NULL
                    DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_fosa_created (fosa_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        echo "PASS: Merchant approval audit table installed.\n";
        exit(0);
    }

    if ($command === 'status') {
        echo "Database: {$db}\n";
        echo "FOSA: {$fosa}\n";

        $row = $pdo->query(
            "SELECT active_mode, local_verified
             FROM irembo_payment_mode WHERE id = 1"
        )->fetch(PDO::FETCH_ASSOC);

        echo "Mode: " . ($row['active_mode'] ?? 'MISSING') . "\n";
        echo "Approved flag: " .
            ($row['local_verified'] ?? 'MISSING') . "\n";

        $merchant = $pdo->query(
            "SELECT fosa_id, payment_account_identifier, is_enabled
             FROM local_irembo_settings WHERE id = 1"
        )->fetch(PDO::FETCH_ASSOC);

        echo "Merchant: " .
            ($merchant['payment_account_identifier'] ?? 'MISSING') .
            "\n";

        echo "Merchant enabled: " .
            ($merchant['is_enabled'] ?? 'MISSING') .
            "\n";

        echo "Authorization file: " .
            (is_file(
                dirname(__DIR__) .
                '/app/config/private/local-irembo-merchant.php'
            ) ? 'EXISTS' : 'MISSING') .
            "\n";

        exit(0);
    }

    if (!in_array($command, ['approve', 'revoke'], true)) {
        throw new InvalidArgumentException(
            'Use install, status, approve or revoke.'
        );
    }

    if (
        !preg_match('/^[A-Za-z0-9._@-]{3,100}$/', $actor) ||
        strlen($reference) < 12 ||
        strlen($reference) > 500
    ) {
        throw new InvalidArgumentException(
            'Valid actor and evidence reference are required.'
        );
    }

    $pdo->beginTransaction();

    $mode = $pdo->query(
        "SELECT id FROM irembo_payment_mode
         WHERE id = 1 FOR UPDATE"
    )->fetchColumn();

    if ($mode === false) {
        throw new RuntimeException('Payment mode row missing.');
    }

    $merchant = $pdo->query(
        "SELECT fosa_id, payment_account_identifier
         FROM local_irembo_settings
         WHERE id = 1 FOR UPDATE"
    )->fetch(PDO::FETCH_ASSOC);

    if (
        !$merchant ||
        !hash_equals($fosa, (string) $merchant['fosa_id'])
    ) {
        throw new RuntimeException('Merchant FOSA mismatch.');
    }

    $pending = (int) $pdo->query(
        "SELECT COUNT(*) FROM payment_transactions
         WHERE gateway_source = 'local'
           AND status = 'PENDING'"
    )->fetchColumn();

    if ($pending > 0) {
        throw new RuntimeException(
            'Pending Local payments require reconciliation first.'
        );
    }

    $settings = LocalIremboSettings::get(true, $pdo);

    if (!$settings) {
        throw new RuntimeException('Local settings unavailable.');
    }

    $fingerprint = approvalFingerprint($settings);

    if ($command === 'approve') {
        approvalAuthorization($settings);

        foreach ([
            'payment_account_identifier',
            'item_code',
            'public_key',
            'secret_key',
            'callback_url'
        ] as $field) {
            if (trim((string) ($settings[$field] ?? '')) === '') {
                throw new RuntimeException(
                    'Merchant credentials are incomplete.'
                );
            }
        }

        // The independent authorization must identify the exact
        // credential version being approved.
        $authorizationFile = dirname(__DIR__) .
            '/app/config/private/local-irembo-merchant.php';

        $authorization = require $authorizationFile;

        $authorizedFingerprint = strtolower(trim(
            (string) ($authorization['credential_fingerprint'] ?? '')
        ));

        if (
            !preg_match('/^[a-f0-9]{64}$/', $authorizedFingerprint) ||
            !hash_equals($authorizedFingerprint, $fingerprint)
        ) {
            throw new RuntimeException(
                'Independent authorization does not match the saved credentials.'
            );
        }

        $authorizedEvidence = trim(
            (string) ($authorization['evidence_reference'] ?? '')
        );

        if (
            $authorizedEvidence === '' ||
            !hash_equals($authorizedEvidence, $reference)
        ) {
            throw new RuntimeException(
                'Approval evidence does not match the authorization.'
            );
        }

        // Approval evidence can be recorded, but must not
        // authorize live settlement until provider responses
        // and receipt verification have passed their tests.
        $pdo->exec(
            "UPDATE local_irembo_settings
             SET is_enabled = 0 WHERE id = 1"
        );

        $pdo->exec(
            "UPDATE irembo_payment_mode
             SET local_verified = 0 WHERE id = 1"
        );
    } else {
        $pdo->exec(
            "UPDATE local_irembo_settings
             SET is_enabled = 0 WHERE id = 1"
        );

        $pdo->exec(
            "UPDATE irembo_payment_mode
             SET local_verified = 0 WHERE id = 1"
        );
    }

    $audit = $pdo->prepare(
        "INSERT INTO local_irembo_approval_audit
         (fosa_id, merchant, action,
          credential_fingerprint, actor, evidence_reference)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $audit->execute([
        $fosa,
        (string) $settings['payment_account_identifier'],
        strtoupper($command),
        $fingerprint,
        $actor,
        $reference,
    ]);

    $pdo->commit();

    echo "PASS: Merchant {$command} recorded.\n";
    echo "FOSA: {$fosa}\n";
    echo "Database: {$db}\n";

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "STOP: " . $e->getMessage() . "\n");
    exit(1);
}
