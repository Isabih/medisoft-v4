<?php
declare(strict_types=1);

require_once __DIR__ . '/MedisoftFacilityPaymentConfig.php';

final class LocalIremboSettings
{
    private const TABLE = 'local_irembo_settings';

    private static function db(): PDO
    {
        require_once __DIR__ . '/../../link2.php';
        return (new Database())->connect();
    }

    private static function keyPath(): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return 'C:/xampp/medisoft-private/irembopay/manual-settings.key';
        }

        return '/opt/lampp/medisoft-private/irembopay/manual-settings.key';
    }

    private static function encryptionKey(bool $create = false): string
    {
        $path = self::keyPath();
        $dir = dirname($path);

        if (!is_dir($dir)) {
            if (!$create || !mkdir($dir, 0700, true)) {
                throw new RuntimeException(
                    'Private IremboPay storage unavailable.'
                );
            }
        }

        if (!is_file($path) && $create) {
            $key = random_bytes(32);
            $handle = @fopen($path, 'x');

            if ($handle === false) {
                throw new RuntimeException(
                    'Cannot create private encryption key.'
                );
            }

            try {
                if (fwrite($handle, $key) !== 32 || !fflush($handle)) {
                    throw new RuntimeException('Cannot save encryption key.');
                }
            } finally {
                fclose($handle);
            }

            @chmod($path, 0600);
        }

        $key = @file_get_contents($path);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException(
                'IremboPay encryption key unavailable.'
            );
        }

        return $key;
    }

    public static function migrate(): void
    {
        $sql = file_get_contents(
            __DIR__ .
            '/../../db/migrations/2026_11_01_local_irembo_settings.sql'
        );

        if ($sql === false) {
            throw new RuntimeException('Settings migration missing.');
        }

        self::db()->exec($sql);
    }

    private static function encrypt(string $secret): string
    {
        $iv = random_bytes(12);

        $cipher = openssl_encrypt(
            $secret,
            'aes-256-gcm',
            self::encryptionKey(true),
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($cipher === false) {
            throw new RuntimeException('Credential encryption failed.');
        }

        return base64_encode($iv . $tag . $cipher);
    }

    private static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);

        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Invalid encrypted credentials.');
        }

        $secret = openssl_decrypt(
            substr($raw, 28),
            'aes-256-gcm',
            self::encryptionKey(),
            OPENSSL_RAW_DATA,
            substr($raw, 0, 12),
            substr($raw, 12, 16)
        );

        if ($secret === false) {
            throw new RuntimeException('Credential decryption failed.');
        }

        return $secret;
    }

    public static function get(bool $includeSecret = false, ?PDO $connection = null): ?array
    {
        $db = $connection ?? self::db();

        $stmt = $db->query(
            'SELECT * FROM local_irembo_settings WHERE id = 1'
        );

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $expected = (string)
            MedisoftFacilityPaymentConfig::load()['HEALTH_CENTER_FOSA_ID'];

        if (!hash_equals($expected, (string) $row['fosa_id'])) {
            throw new RuntimeException(
                'Saved IremboPay configuration belongs to another FOSA.'
            );
        }

        if ($includeSecret) {
            $row['secret_key'] = self::decrypt(
                $row['secret_ciphertext']
            );
        }

        unset($row['secret_ciphertext']);

        return $row;
    }

    public static function save(array $input): void
    {
        $fosa = (string)
            MedisoftFacilityPaymentConfig::load()['HEALTH_CENTER_FOSA_ID'];

        $pai = trim((string) ($input['payment_account_identifier'] ?? ''));
        $item = trim((string) ($input['item_code'] ?? ''));
        $public = trim((string) ($input['public_key'] ?? ''));
        $secret = trim((string) ($input['secret_key'] ?? ''));
        $callback = trim((string) ($input['callback_url'] ?? ''));

        if ($pai === '' || $item === '' || $public === '') {
            throw new InvalidArgumentException(
                'Merchant identifier, item code and public key are required.'
            );
        }

        if (strlen($pai) > 150 ||
            strlen($item) > 150 ||
            strlen($public) > 500 ||
            strlen($callback) > 500) {
            throw new InvalidArgumentException('Setting exceeds maximum length.');
        }

        if ($callback === '' ||
            !filter_var($callback, FILTER_VALIDATE_URL) ||
            strtolower((string) parse_url(
                $callback, PHP_URL_SCHEME
            )) !== 'https' ||
            parse_url($callback, PHP_URL_USER) !== null ||
            parse_url($callback, PHP_URL_PASS) !== null) {
            throw new InvalidArgumentException(
                'Callback URL must use HTTPS.'
            );
        }

        $previous = self::get();

        if ($secret === '' && $previous === null) {
            throw new InvalidArgumentException(
                'A secret key is required for initial configuration.'
            );
        }

        $db = self::db();

        if ($secret === '') {
            $encrypted = $db->query(
                'SELECT secret_ciphertext
                 FROM local_irembo_settings WHERE id = 1'
            )->fetchColumn();

            if (!is_string($encrypted) || $encrypted === '') {
                throw new RuntimeException('Stored secret unavailable.');
            }
        } else {
            $encrypted = self::encrypt($secret);
        }

        $db->beginTransaction();

        try {
            // Use the payment-mode row as the shared gateway lock.
            // Invoice reservation must acquire this lock too.
            $modeLock = $db->query(
                'SELECT id
                 FROM irembo_payment_mode
                 WHERE id = 1
                 FOR UPDATE'
            );

            if ($modeLock->fetchColumn() === false) {
                throw new RuntimeException(
                    'Payment mode configuration is missing.'
                );
            }

            // Lock the current merchant configuration.
            $check = $db->query(
                'SELECT fosa_id
                 FROM local_irembo_settings
                 WHERE id = 1
                 FOR UPDATE'
            );

            $savedFosa = $check->fetchColumn();

            if (
                $savedFosa !== false &&
                !hash_equals($fosa, (string) $savedFosa)
            ) {
                throw new RuntimeException(
                    'Existing Local merchant belongs to another FOSA.'
                );
            }

            // Do not replace Local merchant credentials while
            // any Local invoice still requires reconciliation.
            $pending = $db->query(
                "SELECT COUNT(*)
                 FROM payment_transactions
                 WHERE gateway_source = 'local'
                   AND status = 'PENDING'"
            );

            if ((int) $pending->fetchColumn() > 0) {
                throw new RuntimeException(
                    'Cannot change Local merchant settings while ' .
                    'Local payments are pending reconciliation.'
                );
            }

            // The administrator settings form is the local
            // merchant configuration authority.
            // FOSA, encryption and pending-payment protections
            // have already been checked above.
            $db->exec(
                'UPDATE irembo_payment_mode
                 SET local_verified = 1
                 WHERE id = 1'
            );

            $stmt = $db->prepare(
                'INSERT INTO local_irembo_settings
                    (id, fosa_id, payment_account_identifier,
                     item_code, public_key, secret_ciphertext,
                     callback_url, is_enabled)
                 VALUES (1, :fosa, :pai, :item, :public, :secret,
                         :callback, 1)
                 ON DUPLICATE KEY UPDATE
                    payment_account_identifier = VALUES(payment_account_identifier),
                    item_code = VALUES(item_code),
                    public_key = VALUES(public_key),
                    secret_ciphertext = VALUES(secret_ciphertext),
                    callback_url = VALUES(callback_url),
                    is_enabled = 1'
            );

            $stmt->execute([
                ':fosa' => $fosa,
                ':pai' => $pai,
                ':item' => $item,
                ':public' => $public,
                ':secret' => $encrypted,
                ':callback' => $callback === '' ? null : $callback,
            ]);

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $e;
        }
    }
}
