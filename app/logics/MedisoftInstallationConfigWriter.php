<?php

declare(strict_types=1);

final class MedisoftInstallationConfigWriter
{
    public static function install(array $configuration): bool
    {
        $directory = dirname(__DIR__) . '/config/private';
        $destination = $directory . '/health-center-auth.php';

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0700, true) &&
                !is_dir($directory)) {
                throw new RuntimeException(
                    'Cannot create private configuration directory.'
                );
            }
        }

        if (is_link($directory)) {
            throw new RuntimeException(
                'Private configuration directory cannot be a symbolic link.'
            );
        }

        $code = trim((string) ($configuration['code'] ?? ''));
        $token = trim((string) ($configuration['sync_token'] ?? ''));

        if ($code === '' || $token === '') {
            throw new RuntimeException(
                'Provisioned facility configuration is incomplete.'
            );
        }

        if (is_file($destination)) {
            $existing = require $destination;

            if (!is_array($existing)) {
                throw new RuntimeException(
                    'Existing facility configuration is invalid.'
                );
            }

            if (
                hash_equals(
                    (string) ($existing['code'] ?? ''),
                    $code
                ) &&
                hash_equals(
                    (string) ($existing['sync_token'] ?? ''),
                    $token
                )
            ) {
                return false;
            }

            throw new RuntimeException(
                'Different facility credentials already exist. Refusing replacement.'
            );
        }

        $contents = "<?php\n\nreturn " .
            var_export([
                'code' => $code,
                'sync_token' => $token,
            ], true) .
            ";\n";

        $temporary = tempnam($directory, '.irembopay-');

        if ($temporary === false) {
            throw new RuntimeException(
                'Cannot create temporary configuration file.'
            );
        }

        try {
            if (@chmod($temporary, 0600) === false &&
                DIRECTORY_SEPARATOR !== '\\') {
                throw new RuntimeException(
                    'Cannot secure temporary configuration.'
                );
            }

            if (file_put_contents(
                $temporary,
                $contents,
                LOCK_EX
            ) === false) {
                throw new RuntimeException(
                    'Cannot write facility configuration.'
                );
            }

            // Never replace existing credentials.
            // Hard linking makes this exclusive on supported
            // local filesystems.
            if (!link($temporary, $destination)) {
                throw new RuntimeException(
                    'Cannot install configuration without replacing an existing file.'
                );
            }

            return true;
        } finally {
            @unlink($temporary);
        }
    }
}
