<?php
declare(strict_types=1);

require_once __DIR__ . '/Env.php';

final class GinjaException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus = 502,
        private readonly array $details = []
    ) {
        parent::__construct($message);
    }

    public function httpStatus(): int { return $this->httpStatus; }
    public function details(): array { return $this->details; }
}

final class GinjaClient
{
    public const VISIT_TYPES = ['Outpatient', 'Inpatient', 'Dental', 'Optical', 'Maternity', 'Wellness'];

    /** Step 2: send OTP to the member (Bearer token). */
    public function sendOtp(string $memberNumber): array
    {
        if (!preg_match('/^[A-Za-z0-9-]{3,50}$/', $memberNumber)) {
            throw new InvalidArgumentException('Member number may contain only letters, numbers and hyphens (3-50).');
        }
        return $this->bearerPost(
            Env::required('GINJA_SP_BASE_URL'),
            Env::get('GINJA_SEND_OTP_ENDPOINT', '/api/visits/send-otp'),
            ['member_number' => $memberNumber]
        );
    }

    /** Step 3: verify OTP (Bearer token). */
    public function verifyOtp(string $sessionId, string $otp, string $visitType): array
    {
        if ($sessionId === '') {
            throw new InvalidArgumentException('Session ID is required.');
        }
        if (!preg_match('/^[0-9]{4,12}$/', $otp)) {
            throw new InvalidArgumentException('OTP must contain 4 to 12 digits.');
        }
        if (!in_array($visitType, self::VISIT_TYPES, true)) {
            throw new InvalidArgumentException('Invalid visit type. Allowed: ' . implode(', ', self::VISIT_TYPES) . '.');
        }
        return $this->bearerPost(
            Env::required('GINJA_SP_BASE_URL'),
            Env::get('GINJA_VERIFY_OTP_ENDPOINT', '/api/visits/verify-otp'),
            ['session_id' => $sessionId, 'otp' => $otp, 'visit_type' => $visitType]
        );
    }

    /** Step 4: start the visit (x-api-key). */
    public function startVisit(array $payload): array
    {
        return $this->request(
            'POST',
            $this->url(
                Env::required('GINJA_CLAIM_ENGINE_BASE_URL'),
                Env::get('GINJA_START_VISIT_ENDPOINT', '/app/v1/service_provider/visits/')
            ),
            $payload,
            ['x-api-key: ' . Env::required('GINJA_CLAIM_ENGINE_API_KEY')]
        );
    }

    /** Step 5: submit triage records (x-api-key). Body must be a JSON array. */
    public function submitTriage(string $authCode, array $records): array
    {
        $template = Env::get('GINJA_TRIAGE_ENDPOINT_TEMPLATE', '/app/v1/service_provider/visits/{auth_code}/triage');
        $endpoint = str_replace('{auth_code}', rawurlencode($authCode), $template);
        if ($endpoint === $template) {
            throw new RuntimeException('GINJA_TRIAGE_ENDPOINT_TEMPLATE must contain {auth_code}.');
        }
        return $this->request(
            'POST',
            $this->url(Env::required('GINJA_CLAIM_ENGINE_BASE_URL'), $endpoint),
            array_values($records),
            ['x-api-key: ' . Env::required('GINJA_CLAIM_ENGINE_API_KEY')]
        );
    }

    /* ---------------- internals ---------------- */

    private function bearerPost(string $base, string $endpoint, array $payload): array
    {
        $url = $this->url($base, $endpoint);
        try {
            return $this->request('POST', $url, $payload, ['Authorization: Bearer ' . $this->token()]);
        } catch (GinjaException $e) {
            if ($e->httpStatus() !== 401) {
                throw $e;
            }
            @unlink($this->cacheFile());
            return $this->request('POST', $url, $payload, ['Authorization: Bearer ' . $this->token(true)]);
        }
    }

    private function token(bool $force = false): string
    {
        if (!$force && is_readable($this->cacheFile())) {
            $c = json_decode((string) @file_get_contents($this->cacheFile()), true);
            if (is_array($c) && !empty($c['access_token']) && (int) ($c['expires_at'] ?? 0) > time() + 60) {
                return (string) $c['access_token'];
            }
        }

        $r = $this->request(
            'POST',
            $this->url(
                Env::required('GINJA_AUTH_BASE_URL'),
                Env::get('GINJA_LOGIN_ENDPOINT', '/api/v1/auth/login')
            ),
            [
                'email' => Env::required('GINJA_USERNAME'),
                'password' => Env::required('GINJA_PASSWORD'),
                'remember_me' => false,
            ],
            []
        );

        $token = trim((string) ($r['access_token'] ?? ''));
        if ($token === '') {
            throw new GinjaException('Ginja login did not return an access token.', 502);
        }

        $dir = dirname($this->cacheFile());
        if (is_dir($dir) || @mkdir($dir, 0700, true)) {
            $tmp = $this->cacheFile() . '.tmp';
            $json = json_encode([
                'access_token' => $token,
                'expires_at' => time() + max(60, (int) ($r['expires_in'] ?? 3600)),
            ]);
            if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
                @chmod($tmp, 0600);
                @rename($tmp, $this->cacheFile());
            }
        }
        return $token;
    }

    private function cacheFile(): string
    {
        return Env::get('GINJA_TOKEN_CACHE_FILE', '/opt/lampp/var/medisoft/easyclaim/ginja_token.json');
    }

    private function url(string $base, string $endpoint): string
    {
        return rtrim($base, '/') . '/' . ltrim($endpoint, '/');
    }

    private function request(string $method, string $url, array $payload, array $extraHeaders): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => max(1, (int) Env::get('GINJA_CONNECT_TIMEOUT', '10')),
            CURLOPT_TIMEOUT => max(1, (int) Env::get('GINJA_REQUEST_TIMEOUT', '30')),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'Content-Type: application/json'], $extraHeaders),
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            error_log('[Eden] connection failed: ' . $err);
            throw new GinjaException('Unable to reach Eden Care. Please try again.', 502);
        }

        $data = json_decode($raw, true);

        if ($status < 200 || $status >= 300) {
            error_log('[Eden] HTTP ' . $status . ' from ' . parse_url($url, PHP_URL_PATH) . ': ' . substr($raw, 0, 1000));
            throw new GinjaException($this->errorMessage($data, $status), $status >= 400 && $status < 600 ? $status : 502, is_array($data) ? $data : []);
        }

        if (!is_array($data)) {
            error_log('[Eden] non-JSON success response: ' . substr($raw, 0, 300));
            throw new GinjaException('Eden Care returned an unexpected response.', 502);
        }
        return $data;
    }

    private function errorMessage(mixed $d, int $status): string
    {
        if (is_string($d) && trim($d) !== '') {
            return trim($d);
        }
        if (is_array($d)) {
            if (!empty($d['message']) && is_string($d['message'])) {
                $m = $d['message'];
                $detail = $d['errors'][0]['detail'] ?? null;
                return is_string($detail) && $detail !== '' ? "$m: $detail" : $m;
            }
            if (!empty($d['detail'])) {
                if (is_string($d['detail'])) {
                    return $d['detail'];
                }
                if (isset($d['detail'][0]['msg']) && is_string($d['detail'][0]['msg'])) {
                    return $d['detail'][0]['msg'];
                }
            }
        }
        return "Eden Care request failed (HTTP $status).";
    }
}
