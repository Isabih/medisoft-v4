<?php
declare(strict_types=1);

require_once __DIR__ . '/LocalIremboSettings.php';
require_once __DIR__ . '/MedisoftFacilityPaymentConfig.php';

final class LocalIremboApproval
{
    private const AUTH_FILE =
        __DIR__ . '/../config/private/local-irembo-merchant.php';

    public static function fingerprint(array $settings): string
    {
        // Must match LocalIremboGateway and the CLI tool.
        $data = [
            'fosa' => (string) ($settings['fosa_id'] ?? ''),
            'merchant' => (string) (
                $settings['payment_account_identifier'] ?? ''
            ),
            'item' => (string) ($settings['item_code'] ?? ''),
            'public' => (string) ($settings['public_key'] ?? ''),
            'secret' => (string) ($settings['secret_key'] ?? ''),
            'callback' => (string) ($settings['callback_url'] ?? ''),
        ];

        return hash(
            'sha256',
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }

    public static function authorization(
        array $settings
    ): array {
        if (
            !is_file(self::AUTH_FILE) ||
            !is_readable(self::AUTH_FILE)
        ) {
            throw new RuntimeException(
                'Independent merchant authorization is missing.'
            );
        }

        $auth = require self::AUTH_FILE;

        if (!is_array($auth)) {
            throw new RuntimeException(
                'Invalid merchant authorization document.'
            );
        }

        $facility = MedisoftFacilityPaymentConfig::load();

        $fosa = trim((string) (
            $facility['HEALTH_CENTER_FOSA_ID'] ?? ''
        ));

        $merchant = trim((string) (
            $settings['payment_account_identifier'] ?? ''
        ));

        $expectedFingerprint = self::fingerprint($settings);

        if (
            $fosa === '' ||
            $merchant === '' ||
            !hash_equals(
                $fosa,
                (string) ($settings['fosa_id'] ?? '')
            ) ||
            !hash_equals(
                $fosa,
                (string) ($auth['fosa_id'] ?? '')
            ) ||
            !hash_equals(
                $merchant,
                (string) (
                    $auth['payment_account_identifier'] ?? ''
                )
            ) ||
            !hash_equals(
                $expectedFingerprint,
                strtolower((string) (
                    $auth['credential_fingerprint'] ?? ''
                ))
            )
        ) {
            throw new RuntimeException(
                'Merchant, facility or credential authorization mismatch.'
            );
        }

        $evidence = trim((string) (
            $auth['evidence_reference'] ?? ''
        ));

        if (strlen($evidence) < 12) {
            throw new RuntimeException(
                'Independent merchant evidence is missing.'
            );
        }

        return [
            'fosa_id' => $fosa,
            'merchant' => $merchant,
            'fingerprint' => $expectedFingerprint,
            'evidence_reference' => $evidence,
        ];
    }

    public static function check(
        PDO $pdo,
        array $settings
    ): array {
        $authorization = self::authorization($settings);

        $stmt = $pdo->prepare(
            "SELECT action, credential_fingerprint,
                    evidence_reference, actor, created_at
             FROM local_irembo_approval_audit
             WHERE fosa_id = ?
               AND merchant = ?
             ORDER BY id DESC
             LIMIT 1"
        );

        $stmt->execute([
            $authorization['fosa_id'],
            $authorization['merchant'],
        ]);

        $latest = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$latest ||
            $latest['action'] !== 'APPROVE' ||
            !hash_equals(
                $authorization['fingerprint'],
                (string) $latest['credential_fingerprint']
            ) ||
            !hash_equals(
                $authorization['evidence_reference'],
                (string) $latest['evidence_reference']
            )
        ) {
            throw new RuntimeException(
                'Local merchant has no current valid approval.'
            );
        }

        return [
            'approved' => true,
            'fosa_id' => $authorization['fosa_id'],
            'merchant' => $authorization['merchant'],
            'fingerprint' => $authorization['fingerprint'],
            'approved_by' => (string) $latest['actor'],
            'approved_at' => (string) $latest['created_at'],
        ];
    }

    public static function record(
        PDO $pdo,
        string $action,
        array $settings,
        string $actor,
        string $evidence
    ): void {
        $action = strtoupper(trim($action));

        if (!in_array($action, ['APPROVE', 'REVOKE'], true)) {
            throw new InvalidArgumentException(
                'Invalid merchant approval action.'
            );
        }

        if (
            !preg_match('/^[A-Za-z0-9._@-]{3,100}$/', $actor) ||
            strlen($evidence) < 12 ||
            strlen($evidence) > 500
        ) {
            throw new InvalidArgumentException(
                'Valid administrator and evidence reference required.'
            );
        }

        if ($action === 'APPROVE') {
            $auth = self::authorization($settings);

            if (!hash_equals(
                $auth['evidence_reference'],
                $evidence
            )) {
                throw new RuntimeException(
                    'Approval evidence does not match authorization.'
                );
            }
        }

        $fingerprint = self::fingerprint($settings);

        $stmt = $pdo->prepare(
            "INSERT INTO local_irembo_approval_audit
             (fosa_id, merchant, action,
              credential_fingerprint, actor, evidence_reference)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            (string) $settings['fosa_id'],
            (string) $settings['payment_account_identifier'],
            $action,
            $fingerprint,
            $actor,
            $evidence,
        ]);
    }
}
