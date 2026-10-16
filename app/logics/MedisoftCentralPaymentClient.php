<?php

declare(strict_types=1);

final class MedisoftCentralPaymentClient
{
    private array $config;

    public function __construct()
    {
        $file = __DIR__ . '/../config/irembo.central.php';

        if (!is_file($file)) {
            throw new RuntimeException('Central payment configuration is missing.');
        }

        $settings = require $file;

        if (!is_array($settings)) {
            throw new RuntimeException('Invalid central payment configuration.');
        }

        $this->config = $settings;
    }

    private function setting(string $key): string
    {
        $value = trim((string) ($this->config[$key] ?? ''));

        if ($value === '') {
            throw new RuntimeException('Missing central payment configuration: ' . $key);
        }

        return $value;
    }

    public function request(
        string $method,
        string $path,
        ?array $payload = null
    ): array {
        $base = rtrim($this->setting('CENTRAL_API_URL'), '/');

        $parts = parse_url($base);

        if (!is_array($parts) ||
            ($parts['scheme'] ?? '') !== 'https' ||
            strtolower((string) ($parts['host'] ?? '')) !== 'irembopay.asyncafrica.com' ||
            isset($parts['user'], $parts['pass']) ||
            isset($parts['query']) ||
            isset($parts['fragment']) ||
            isset($parts['port']) ||
            ($parts['path'] ?? '') !== '/api') {
            throw new RuntimeException('Unrecognized central payment API URL.');
        }

        if (!in_array($method, ['GET', 'POST'], true) ||
            !in_array($path, [
                '/health-center/payments/create',
                '/health-center/payments/sync',
                '/health-center/payments/lookup',
            ], true)) {
            throw new InvalidArgumentException('Unsupported central payment request.');
        }

        $url = $base . $path;

        if ($path === '/health-center/payments/lookup') {
            if (
                $method !== 'GET' ||
                !is_array($payload) ||
                !isset($payload['local_bill_id']) ||
                !is_string($payload['local_bill_id']) ||
                !preg_match('/^MED-[1-9][0-9]*$/', $payload['local_bill_id'])
            ) {
                throw new InvalidArgumentException(
                    'Invalid central payment lookup request.'
                );
            }

            $url .= '?' . http_build_query(
                ['local_bill_id' => $payload['local_bill_id']],
                '',
                '&',
                PHP_QUERY_RFC3986
            );

            $payload = null;
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Health-Center-Code: ' . $this->setting('HEALTH_CENTER_CODE'),
            'X-Fosa-Id: ' . $this->setting('HEALTH_CENTER_FOSA_ID'),
            'X-Sync-Token: ' . $this->setting('HEALTH_CENTER_SYNC_TOKEN'),
        ];

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException('Could not initialize central payment request.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode(
                $payload,
                JSON_THROW_ON_ERROR
            );
        }

        curl_setopt_array($ch, $options);

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException(
                'Central payment connection uncertain. Keep the payment pending for reconciliation.'
            );
        }

        $response = json_decode($raw, true);

        if ($status < 200 || $status >= 300 ||
            !is_array($response) ||
            !is_array($response['data'] ?? null)) {
            throw new RuntimeException(
                'Central payment request unsuccessful (HTTP ' . $status .
                '). Keep the payment pending for reconciliation.'
            );
        }

        return $response['data'];
    }
}
