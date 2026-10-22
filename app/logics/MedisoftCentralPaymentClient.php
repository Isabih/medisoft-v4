<?php

declare(strict_types=1);

final class MedisoftCentralPaymentClient
{
    private const BASE = 'https://irembopay.asyncafrica.com/api';
    private const HOST = 'irembopay.asyncafrica.com';

    private array $config;

    public function __construct()
    {
        require_once __DIR__ . '/MedisoftFacilityPaymentConfig.php';

        $this->config = MedisoftFacilityPaymentConfig::load();

        if (!preg_match(
            '/^[0-9]{1,20}$/',
            $this->fosa()
        )) {
            throw new RuntimeException('Invalid facility FOSA ID.');
        }
    }

    private function fosa(): string
    {
        return trim((string) (
            $this->config['HEALTH_CENTER_FOSA_ID'] ?? ''
        ));
    }

    private function hasLegacyAuth(): bool
    {
        return !empty($this->config['HEALTH_CENTER_CODE'])
            && !empty($this->config['HEALTH_CENTER_SYNC_TOKEN']);
    }

    private function storageDir(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'C:/xampp/medisoft-private/irembopay';
        }

        return '/var/lib/medisoft/irembopay';
    }

    private function prepareOpenSSL(): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || getenv('OPENSSL_CONF')) {
            return;
        }

        foreach ([
            'C:/xampp/php/extras/ssl/openssl.cnf',
            'C:/xampp/apache/conf/openssl.cnf',
        ] as $file) {
            if (is_file($file)) {
                putenv('OPENSSL_CONF=' . $file);
                return;
            }
        }
    }

    private function uuid(): string
    {
        $bytes = random_bytes(16);

        $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
        $bytes[8] = chr((ord($bytes[8]) & 63) | 128);

        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-'
            . substr($hex, 8, 4) . '-'
            . substr($hex, 12, 4) . '-'
            . substr($hex, 16, 4) . '-'
            . substr($hex, 20);
    }

    private function saveIdentity(string $file, array $identity): void
    {
        $json = json_encode(
            $identity,
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT
        );

        if (file_put_contents($file, $json, LOCK_EX) === false) {
            throw new RuntimeException('Cannot save installation identity.');
        }

        @chmod($file, 0600);
    }

    private function installation(): array
    {
        $this->prepareOpenSSL();

        $dir = $this->storageDir();
        $identityFile = $dir . '/installation.json';
        $keyFile = $dir . '/installation.key';

        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new RuntimeException('Cannot create private storage.');
        }

        if (
            is_link($dir) ||
            is_link($identityFile) ||
            is_link($keyFile)
        ) {
            throw new RuntimeException('Unsafe installation storage.');
        }

        if (!is_file($identityFile) && !is_file($keyFile)) {
            $key = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ]);

            if (
                $key === false ||
                !openssl_pkey_export($key, $private)
            ) {
                throw new RuntimeException('Cannot generate installation key.');
            }

            $details = openssl_pkey_get_details($key);
            $public = $details['key'] ?? null;

            if (!is_string($public)) {
                throw new RuntimeException('Cannot generate public key.');
            }

            $identity = [
                'installation_id' => $this->uuid(),
                'fosa_id' => $this->fosa(),
                'public_key' => $public,
                'registered' => false,
            ];

            if (file_put_contents($keyFile, $private, LOCK_EX) === false) {
                throw new RuntimeException('Cannot save installation key.');
            }

            @chmod($keyFile, 0600);
            $this->saveIdentity($identityFile, $identity);
        }

<<<<<<< HEAD
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-Fosa-Id: ' . $this->setting('HEALTH_CENTER_FOSA_ID'),
            'X-Sync-Token: ' . $this->setting('HEALTH_CENTER_SYNC_TOKEN'),
=======
        if (!is_file($identityFile) || !is_file($keyFile)) {
            throw new RuntimeException(
                'Incomplete installation identity. Restore original key.'
            );
        }

        $identity = json_decode(
            (string) file_get_contents($identityFile),
            true
        );

        if (
            !is_array($identity) ||
            !hash_equals(
                $this->fosa(),
                (string) ($identity['fosa_id'] ?? '')
            ) ||
            !is_string($identity['installation_id'] ?? null) ||
            !is_string($identity['public_key'] ?? null)
        ) {
            throw new RuntimeException('Installation identity mismatch.');
        }

        $private = file_get_contents($keyFile);
        $key = $private === false
            ? false
            : openssl_pkey_get_private($private);

        if ($key === false) {
            throw new RuntimeException('Installation private key unavailable.');
        }

        $details = openssl_pkey_get_details($key);

        if (
            !is_array($details) ||
            !hash_equals(
                $identity['public_key'],
                (string) ($details['key'] ?? '')
            )
        ) {
            throw new RuntimeException('Installation keys do not match.');
        }

        if (empty($identity['registered'])) {
            $last = (int) ($identity['last_attempt_at'] ?? 0);

            if (time() - $last >= 300) {
                $identity['last_attempt_at'] = time();
                $this->saveIdentity($identityFile, $identity);

                $body = json_encode([
                    'installation_id' => $identity['installation_id'],
                    'fosa_id' => $identity['fosa_id'],
                    'public_key' => $identity['public_key'],
                ], JSON_THROW_ON_ERROR);

                $response = $this->http(
                    'POST',
                    '/health-center/installations/request',
                    ['Accept: application/json', 'Content-Type: application/json'],
                    $body
                );

                if (in_array($response['status'], [202, 409], true)) {
                    $identity['registered'] = true;
                    $this->saveIdentity($identityFile, $identity);
                } else {
                    throw new RuntimeException(
                        'Activation registration unsuccessful (HTTP ' .
                        $response['status'] . ').'
                    );
                }
            } else {
                throw new RuntimeException(
                    'Activation retry paused. Please try again later.'
                );
            }
        }

        $identity['private_key'] = $private;

        return $identity;
    }

    private function signingHeaders(
        array $identity,
        string $method,
        string $path,
        string $body
    ): array {
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));

        $message = implode("\n", [
            $method,
            '/api' . $path,
            $timestamp,
            $nonce,
            hash('sha256', $body),
        ]);

        if (!openssl_sign(
            $message,
            $signature,
            $identity['private_key'],
            OPENSSL_ALGO_SHA256
        )) {
            throw new RuntimeException('Cannot sign payment request.');
        }

        return [
            'X-Medisoft-Installation-Id: ' . $identity['installation_id'],
            'X-Fosa-Id: ' . $this->fosa(),
            'X-Medisoft-Timestamp: ' . $timestamp,
            'X-Medisoft-Nonce: ' . $nonce,
            'X-Medisoft-Signature: ' . base64_encode($signature),
>>>>>>> f905a313753796e3a978e08c93e12cf6d92e5b39
        ];
    }

    private function windowsDnsIp(): ?string
    {
        if (
            PHP_OS_FAMILY !== 'Windows' ||
            !function_exists('shell_exec')
        ) {
            return null;
        }

        $command = 'powershell.exe -NoProfile -NonInteractive -Command '
            . '"Resolve-DnsName -Name irembopay.asyncafrica.com '
            . '-Type A -ErrorAction SilentlyContinue '
            . '| Select-Object -ExpandProperty IPAddress"';

        $output = @shell_exec($command);

        if (!is_string($output)) {
            return null;
        }

        foreach (preg_split('/\r?\n/', $output) as $line) {
            $ip = trim($line);

            if (filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_IPV4
            )) {
                return $ip;
            }
        }

        return null;
    }

    private function http(
        string $method,
        string $path,
        array $headers,
        string $body
    ): array {
        $url = self::BASE . $path;

        $code = trim((string) ($this->config['HEALTH_CENTER_CODE'] ?? ''));
        if ($code !== '') {
            $headers[] = 'X-Health-Center-Code: ' . $code;
        }

        $ch = curl_init($url);

        if ($ch === false) {
            throw new RuntimeException('Cannot initialize central connection.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);

        if ($raw === false && $errno === 6) {
            $ip = $this->windowsDnsIp();

            if ($ip !== null) {
                curl_setopt($ch, CURLOPT_RESOLVE, [
                    self::HOST . ':443:' . $ip,
                ]);

                $raw = curl_exec($ch);
                $errno = curl_errno($ch);
            }
        }

        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException(
                $errno === 6
                    ? 'Cannot resolve central payment server.'
                    : 'Central connection uncertain. Keep payment pending.'
            );
        }

        return [
            'status' => $status,
            'body' => $raw,
        ];
    }

    public function request(
        string $method,
        string $path,
        ?array $payload = null
    ): array {
        $method = strtoupper($method);

        $allowed = [
            '/health-center/payments/create' => 'POST',
            '/health-center/payments/sync' => 'GET',
            '/health-center/payments/lookup' => 'GET',
            '/health-center/config' => 'GET',
        ];

        if (($allowed[$path] ?? null) !== $method) {
            throw new InvalidArgumentException('Unsupported payment request.');
        }

        if ($path === '/health-center/payments/lookup') {
            $bill = $payload['local_bill_id'] ?? null;

            if (
                !is_string($bill) ||
                !preg_match('/^MED-[1-9][0-9]*$/', $bill)
            ) {
                throw new InvalidArgumentException('Invalid bill ID.');
            }

            $path .= '?' . http_build_query([
                'local_bill_id' => $bill,
            ], '', '&', PHP_QUERY_RFC3986);

            $payload = null;
        }

        $body = $payload === null
            ? ''
            : json_encode($payload, JSON_THROW_ON_ERROR);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
        ];

        if ($this->hasLegacyAuth()) {
            $headers[] = 'X-Health-Center-Code: ' .
                trim($this->config['HEALTH_CENTER_CODE']);

            $headers[] = 'X-Fosa-Id: ' . $this->fosa();

            $headers[] = 'X-Sync-Token: ' .
                trim($this->config['HEALTH_CENTER_SYNC_TOKEN']);
        } else {
            $identity = $this->installation();

            $headers = array_merge(
                $headers,
                $this->signingHeaders(
                    $identity,
                    $method,
                    $path,
                    $body
                )
            );
        }

        $response = $this->http(
            $method,
            $path,
            $headers,
            $body
        );

        $status = $response['status'];
        $data = json_decode($response['body'], true);

        if ($status === 401 || $status === 403) {
            throw new RuntimeException(
                'Installation not authorized for this health center.'
            );
        }

        if ($path === '/health-center/config') {
            if (
                $status !== 200 ||
                !is_array($data) ||
                ($data['status'] ?? null) !== 'success' ||
                !is_array($data['health_center'] ?? null)
            ) {
                throw new RuntimeException(
                    'Central facility configuration verification failed.'
                );
            }

            return $data;
        }

        if (
            $status < 200 ||
            $status >= 300 ||
            !is_array($data) ||
            !is_array($data['data'] ?? null)
        ) {
            throw new RuntimeException(
                'Central payment request failed (HTTP ' . $status .
                '). Keep payment pending for reconciliation.'
            );
        }

        return $data['data'];
    }
}
