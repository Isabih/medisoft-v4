<?php

declare(strict_types=1);

require_once __DIR__ . '/MedisoftInstallationIdentity.php';

final class MedisoftInstallationProvisioningClient
{
    private const API_BASE =
        'https://irembopay.asyncafrica.com/api';

    private static function request(
        string $method,
        string $path,
        ?array $body = null,
        array $headers = []
    ): array {
        $url = self::API_BASE . $path;

        $headers = array_merge([
            'Accept: application/json',
            'Content-Type: application/json',
        ], $headers);

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException(
                'Cannot initialize provisioning connection.'
            );
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ];

        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $body,
                JSON_THROW_ON_ERROR
            );
        }

        curl_setopt_array($ch, $options);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException(
                'Central provisioning connection failed: ' .
                $error
            );
        }

        $json = json_decode($raw, true);

        if (!is_array($json)) {
            throw new RuntimeException(
                'Invalid central provisioning response.'
            );
        }

        return [
            'http_status' => $status,
            'body' => $json,
        ];
    }

    public static function requestEnrollment(): array
    {
        $installation =
            MedisoftInstallationIdentity::loadOrCreate();

        $identity = $installation['identity'];

        $response = self::request(
            'POST',
            '/health-center/installations/request',
            [
                'installation_id' =>
                    $identity['installation_id'],
                'fosa_id' =>
                    $identity['fosa_id'],
                'public_key' =>
                    $identity['public_key'],
            ]
        );

        if ($response['http_status'] === 202) {
            return [
                'status' => 'pending',
                'message' =>
                    'Installation awaiting administrator approval.',
            ];
        }

        if ($response['http_status'] === 409) {
            return [
                'status' => 'existing',
                'message' =>
                    'Installation already registered. Existing identity preserved.',
            ];
        }

        throw new RuntimeException(
            'Installation enrollment rejected (HTTP ' .
            $response['http_status'] . ').'
        );
    }

    public static function fetchApprovedConfiguration(): array
    {
        $installation =
            MedisoftInstallationIdentity::loadOrCreate();

        $identity = $installation['identity'];

        $path = '/health-center/installations/config';
        $requestUri = '/api' . $path;

        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $message = implode("\n", [
            'GET',
            $requestUri,
            $timestamp,
            $nonce,
            hash('sha256', ''),
        ]);

        $privateKeyContents = file_get_contents(
            $installation['private_key_file']
        );

        if ($privateKeyContents === false) {
            throw new RuntimeException(
                'Installation private key unavailable.'
            );
        }

        $privateKey = openssl_pkey_get_private(
            $privateKeyContents
        );

        unset($privateKeyContents);

        if ($privateKey === false) {
            throw new RuntimeException(
                'Invalid installation private key.'
            );
        }

        if (!openssl_sign(
            $message,
            $signature,
            $privateKey,
            OPENSSL_ALGO_SHA256
        )) {
            throw new RuntimeException(
                'Installation request signing failed.'
            );
        }

        $response = self::request(
            'GET',
            $path,
            null,
            [
                'X-Medisoft-Installation-Id: ' .
                    $identity['installation_id'],
                'X-Fosa-Id: ' . $identity['fosa_id'],
                'X-Medisoft-Timestamp: ' . $timestamp,
                'X-Medisoft-Nonce: ' . $nonce,
                'X-Medisoft-Signature: ' .
                    base64_encode($signature),
            ]
        );

        if ($response['http_status'] !== 200) {
            throw new RuntimeException(
                'Central installation authorization failed (HTTP ' .
                $response['http_status'] . ').'
            );
        }

        $body = $response['body'];

        if (
            ($body['status'] ?? null) !== 'success' ||
            !is_array($body['health_center'] ?? null) ||
            !is_array($body['credentials'] ?? null)
        ) {
            throw new RuntimeException(
                'Invalid approved configuration response.'
            );
        }

        $fosa = trim((string) (
            $body['health_center']['fosa_id'] ?? ''
        ));

        if (!hash_equals(
            (string) $identity['fosa_id'],
            $fosa
        )) {
            throw new RuntimeException(
                'Central and local facility FOSA mismatch.'
            );
        }

        $code = trim((string) (
            $body['health_center']['code'] ?? ''
        ));

        $token = trim((string) (
            $body['credentials']['sync_token'] ?? ''
        ));

        if ($code === '' || $token === '') {
            throw new RuntimeException(
                'Central facility credentials incomplete.'
            );
        }

        return [
            'code' => $code,
            'sync_token' => $token,
            'fosa_id' => $fosa,
        ];
    }
}
