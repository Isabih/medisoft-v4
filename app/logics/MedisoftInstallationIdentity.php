<?php

declare(strict_types=1);

final class MedisoftInstallationIdentity
{
    private static function directory(): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return 'C:/xampp/medisoft-private/irembopay';
        }

        return '/opt/lampp/medisoft-private/irembopay';
    }

    private static function localFosa(): string
    {
        require_once dirname(__DIR__, 2) . '/link2.php';

        $pdo = (new Database())->connect();

        $rows = $pdo->query(
            'SELECT fosaid FROM address LIMIT 2'
        )->fetchAll(PDO::FETCH_COLUMN);

        if (count($rows) !== 1) {
            throw new RuntimeException(
                'Expected exactly one local facility.'
            );
        }

        $fosa = trim((string) $rows[0]);

        if (!preg_match('/^[0-9]{1,20}$/', $fosa)) {
            throw new RuntimeException(
                'Invalid local facility FOSA ID.'
            );
        }

        $normalized = ltrim($fosa, '0');

        return str_pad(
            $normalized === '' ? '0' : $normalized,
            4,
            '0',
            STR_PAD_LEFT
        );
    }

    private static function uuid(): string
    {
        $bytes = random_bytes(16);

        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }

    private static function saveNew(
        string $path,
        string $contents
    ): void {
        $temporary = $path . '.tmp.' . bin2hex(random_bytes(8));

        $handle = fopen($temporary, 'x');

        if ($handle === false) {
            throw new RuntimeException(
                'Cannot create private temporary file.'
            );
        }

        try {
            @chmod($temporary, 0600);

            $length = strlen($contents);
            $written = 0;

            while ($written < $length) {
                $count = fwrite(
                    $handle,
                    substr($contents, $written)
                );

                if ($count === false || $count === 0) {
                    throw new RuntimeException(
                        'Cannot write private file.'
                    );
                }

                $written += $count;
            }

            if (!fflush($handle)) {
                throw new RuntimeException(
                    'Cannot flush private file.'
                );
            }
        } catch (Throwable $e) {
            fclose($handle);
            @unlink($temporary);
            throw $e;
        }

        fclose($handle);

        // Never overwrite an existing identity component.
        if (file_exists($path)) {
            @unlink($temporary);
            throw new RuntimeException(
                'Existing identity file cannot be replaced.'
            );
        }

        if (!rename($temporary, $path)) {
            @unlink($temporary);
            throw new RuntimeException(
                'Cannot finalize private identity file.'
            );
        }
    }

    public static function loadOrCreate(): array
    {
        $directory = self::directory();

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0700, true) &&
                !is_dir($directory)) {
                throw new RuntimeException(
                    'Cannot create installation storage.'
                );
            }
        }

        $lockFile = $directory . '/installation.lock';
        $lock = fopen($lockFile, 'c');

        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException(
                'Cannot lock installation identity.'
            );
        }

        try {
            // Preserve access for the dedicated payment service group.
            // On Windows, filesystem ACLs control access.
            if (DIRECTORY_SEPARATOR !== '\\') {
                @chmod($lockFile, 0660);
            }

            $identityFile = $directory . '/installation.json';
            $keyFile = $directory . '/installation.key';

            $fosa = self::localFosa();

            if (is_file($identityFile) && is_file($keyFile)) {
                $identity = json_decode(
                    file_get_contents($identityFile),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($identity) ||
                    !isset(
                        $identity['installation_id'],
                        $identity['fosa_id'],
                        $identity['public_key']
                    ) ||
                    !is_string($identity['installation_id']) ||
                    !preg_match(
                        '/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/i',
                        $identity['installation_id']
                    ) ||
                    !hash_equals(
                        $fosa,
                        (string) $identity['fosa_id']
                    )) {
                    throw new RuntimeException(
                        'Installation identity or FOSA mismatch.'
                    );
                }

                $privateKey = openssl_pkey_get_private(
                    file_get_contents($keyFile)
                );

                if ($privateKey === false) {
                    throw new RuntimeException(
                        'Invalid installation private key.'
                    );
                }

                $details = openssl_pkey_get_details($privateKey);

                if (!is_array($details) ||
                    ($details['type'] ?? null) !== OPENSSL_KEYTYPE_EC ||
                    ($details['ec']['curve_name'] ?? null) !== 'prime256v1' ||
                    !hash_equals(
                        (string) ($identity['public_key'] ?? ''),
                        (string) ($details['key'] ?? '')
                    )) {
                    throw new RuntimeException(
                        'Installation key pair mismatch.'
                    );
                }

                return [
                    'identity' => $identity,
                    'private_key_file' => $keyFile,
                    'created' => false,
                ];
            }

            if (file_exists($identityFile) ||
                file_exists($keyFile)) {
                throw new RuntimeException(
                    'Incomplete identity. Recovery required.'
                );
            }

            $key = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ]);

            if ($key === false ||
                !openssl_pkey_export($key, $privateKey)) {
                throw new RuntimeException(
                    'Installation key generation failed.'
                );
            }

            $details = openssl_pkey_get_details($key);

            if (!is_array($details) ||
                empty($details['key'])) {
                throw new RuntimeException(
                    'Public key generation failed.'
                );
            }

            $identity = [
                'installation_id' => self::uuid(),
                'fosa_id' => $fosa,
                'public_key' => $details['key'],
            ];

            self::saveNew($keyFile, $privateKey);

            self::saveNew(
                $identityFile,
                json_encode(
                    $identity,
                    JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT
                )
            );

            return [
                'identity' => $identity,
                'private_key_file' => $keyFile,
                'created' => true,
            ];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
