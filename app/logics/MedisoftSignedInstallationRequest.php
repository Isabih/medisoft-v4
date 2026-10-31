<?php

declare(strict_types=1);

require_once __DIR__ . '/MedisoftInstallationIdentity.php';

final class MedisoftSignedInstallationRequest
{
    public static function headers(
        string $method,
        string $requestUri,
        string $body = ''
    ): array {
        $method = strtoupper($method);

        if (!in_array($method, ['GET', 'POST'], true)) {
            throw new InvalidArgumentException('Unsupported HTTP method.');
        }

        if (
            !str_starts_with($requestUri, '/api/health-center/') ||
            str_contains($requestUri, '#') ||
            str_contains($requestUri, '://')
        ) {
            throw new InvalidArgumentException('Invalid central API path.');
        }

        $installation = MedisoftInstallationIdentity::loadOrCreate();
        $identity = $installation['identity'];

        $installationId = (string) ($identity['installation_id'] ?? '');
        $fosa = (string) ($identity['fosa_id'] ?? '');

        if (
            !preg_match('/^[0-9a-fA-F-]{36}$/', $installationId) ||
            !preg_match('/^[0-9]{1,20}$/', $fosa)
        ) {
            throw new RuntimeException('Invalid installation identity.');
        }

        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $message = implode("\n", [
            $method,
            $requestUri,
            $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);

        $privateKeyFile = $installation['private_key_file'];

        $key = openssl_pkey_get_private(
            'file://' . $privateKeyFile
        );

        if ($key === false) {
            throw new RuntimeException(
                'Approved installation private key unavailable.'
            );
        }

        if (!openssl_sign(
            $message,
            $signature,
            $key,
            OPENSSL_ALGO_SHA256
        )) {
            throw new RuntimeException(
                'Could not sign central payment request.'
            );
        }

        return [
            'X-Medisoft-Installation-Id: ' . $installationId,
            'X-Fosa-Id: ' . $fosa,
            'X-Medisoft-Timestamp: ' . $timestamp,
            'X-Medisoft-Nonce: ' . $nonce,
            'X-Medisoft-Signature: ' . base64_encode($signature),
        ];
    }
}
