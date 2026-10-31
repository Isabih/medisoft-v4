<?php
declare(strict_types=1);

/* EDEN WORKLIST AUTOMATIC ELIGIBILITY V1 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function edenWLReply(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if (empty($_SESSION['valid_user'])) {
    edenWLReply(401, ['success' => false, 'message' => 'Login required.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    edenWLReply(405, ['success' => false, 'message' => 'POST required.']);
}

$body = json_decode(file_get_contents('php://input'), true);

$patientId = filter_var(
    is_array($body) ? ($body['patient_id'] ?? null) : null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (!$patientId) {
    edenWLReply(422, ['success' => false, 'message' => 'Invalid patient ID.']);
}

/* EDEN WORKLIST CONFIG FIX V2 */
function edenWLConfig(string $key): string {
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        $envFile = __DIR__ . '/../../.env';

        if (!is_readable($envFile)) {
            throw new RuntimeException(
                'Eden Care configuration unavailable.'
            );
        }

        foreach (file($envFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $line = trim($line);

            if (
                $line === '' ||
                str_starts_with($line, '#') ||
                !str_contains($line, '=')
            ) {
                continue;
            }

            [$name, $value] = array_map(
                'trim',
                explode('=', $line, 2)
            );

            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
                continue;
            }

            if (
                strlen($value) >= 2 &&
                in_array($value[0], ["'", '"'], true) &&
                $value[-1] === $value[0]
            ) {
                $value = substr($value, 1, -1);
            }

            $settings[$name] = $value;
        }
    }

    $environment = getenv($key);

    if (
        $environment !== false &&
        trim((string)$environment) !== ''
    ) {
        return trim((string)$environment);
    }

    return trim((string)($settings[$key] ?? ''));
}

function edenWLUrl(string $base, string $path): string {
    $parsed = parse_url($base);

    if (
        !is_array($parsed) ||
        strtolower((string)($parsed['scheme'] ?? '')) !== 'https' ||
        empty($parsed['host']) ||
        isset($parsed['user']) ||
        isset($parsed['pass']) ||
        isset($parsed['query']) ||
        isset($parsed['fragment']) ||
        !str_starts_with($path, '/') ||
        str_starts_with($path, '//') ||
        preg_match('/[?#\\\\]/', $path)
    ) {
        throw new RuntimeException('Invalid Eden Care URL configuration.');
    }

    return rtrim($base, '/') . $path;
}

function edenWLHttp(
    string $url,
    string $method,
    ?array $body = null,
    array $headers = [],
    bool $form = false
): array {
    $curl = curl_init($url);

    if ($curl === false) {
        throw new RuntimeException('Cannot start provider request.');
    }

    $headers[] = 'Accept: application/json';

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers
    ];

    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = $form
            ? http_build_query($body)
            : json_encode($body, JSON_THROW_ON_ERROR);

        $headers[] = $form
            ? 'Content-Type: application/x-www-form-urlencoded'
            : 'Content-Type: application/json';

        $options[CURLOPT_HTTPHEADER] = $headers;
    }

    curl_setopt_array($curl, $options);

    try {
        $raw = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($raw === false || strlen((string)$raw) > 131072) {
            throw new RuntimeException('Provider unavailable.');
        }
    } finally {
        curl_close($curl);
    }

    $decoded = json_decode((string)$raw, true);

    if (!is_array($decoded)) {
        throw new RuntimeException('Unexpected provider response.');
    }

    return [$status, $decoded];
}

function edenWLToken(): string {
    $cached = $_SESSION['edencare_worklist_token'] ?? null;

    if (
        is_array($cached) &&
        ($cached['expires_at'] ?? 0) > time() + 30
    ) {
        return (string)$cached['token'];
    }

    $url = edenWLUrl(
        edenWLConfig('EDENCARE_BASE_URL'),
        edenWLConfig('EDENCARE_LOGIN_ENDPOINT')
    );

    [$status, $data] = edenWLHttp(
        $url,
        'POST',
        [
            'username' => edenWLConfig('EDENCARE_USERNAME'),
            'password' => edenWLConfig('EDENCARE_PASSWORD')
        ],
        [],
        true
    );

    $token = $data['access_token']
        ?? $data['data']['access_token']
        ?? null;

    if (
        $status < 200 || $status >= 300 ||
        !is_string($token) || $token === ''
    ) {
        throw new RuntimeException('Provider authentication failed.');
    }

    $ttl = max(60, min(3600, (int)($data['expires_in'] ?? 300)));

    $_SESSION['edencare_worklist_token'] = [
        'token' => $token,
        'expires_at' => time() + $ttl
    ];

    return $token;
}

try {
    require_once __DIR__ . '/../../link.php';

    if (!isset($dbh) || !($dbh instanceof PDO)) {
        throw new RuntimeException('Database unavailable.');
    }

    $stmt = $dbh->prepare(
        "SELECT id, status, auth_code, facility_code,
                provider_visit_code, visit_code, ginja_visit_id, created_at
         FROM eden_care_visit_requests
         WHERE patient_id = ?
         ORDER BY id DESC
         LIMIT 1"
    );
    $stmt->execute([$patientId]);
    $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reservation) {
        edenWLReply(200, [
            'success' => true,
            'visit_status' => 'no_reservation',
            'eligibility_status' => 'verification_required'
        ]);
    }

    $visitStatus = (string)$reservation['status'];

    if ($visitStatus === 'confirmed') {
        $ginjaId = trim((string)($reservation['ginja_visit_id'] ?? ''));
        $visitCode = trim((string)($reservation['visit_code'] ?? ''));

        if ($ginjaId !== '') {
            $check = $dbh->prepare(
                "SELECT COUNT(*) FROM eden_care_visits
                 WHERE patient_id = ?
                   AND auth_code = ?
                   AND provider_visit_code = ?
                   AND ginja_visit_id = ?"
            );

            $check->execute([
                $patientId,
                $reservation['auth_code'],
                $reservation['provider_visit_code'],
                $ginjaId
            ]);
        } elseif ($visitCode !== '') {
            $check = $dbh->prepare(
                "SELECT COUNT(*) FROM eden_care_visits
                 WHERE patient_id = ?
                   AND auth_code = ?
                   AND provider_visit_code = ?
                   AND visit_code = ?"
            );

            $check->execute([
                $patientId,
                $reservation['auth_code'],
                $reservation['provider_visit_code'],
                $visitCode
            ]);
        }

        if (
            ($ginjaId === '' && $visitCode === '') ||
            (int)$check->fetchColumn() !== 1
        ) {
            $visitStatus = 'integrity_error';
        }
    }

    $eligibility = 'verification_required';

    /*
     * Conservative temporary reuse window:
     * the reservation timestamp is not a provider token expiry.
     * Older authorizations require explicit verification.
     */
    $authCode = trim((string)$reservation['auth_code']);

    if (
        $authCode !== '' &&
        $visitStatus !== 'integrity_error'
    ) {
        $cacheKey = 'eden_wl_' . hash(
            'sha256',
            (string)$reservation['id'] . ':' .
            (string)$reservation['auth_code']
        );

        $cached = $_SESSION[$cacheKey] ?? null;

        if (
            is_array($cached) &&
            (int)($cached['expires_at'] ?? 0) > time()
        ) {
            $eligibility = (string)$cached['status'];
        } else {
            $template = edenWLConfig('EDENCARE_ELIGIBILITY_ENDPOINT');
            $authCode = (string)$reservation['auth_code'];

            if (
                $authCode === '' ||
                !str_contains($template, '{auth_code}')
            ) {
                throw new RuntimeException('Invalid eligibility configuration.');
            }

            $endpoint = str_replace(
                '{auth_code}',
                rawurlencode($authCode),
                $template
            );

            $url = edenWLUrl(
                edenWLConfig('EDENCARE_BASE_URL'),
                $endpoint
            );

            $token = edenWLToken();

            [$status, $response] = edenWLHttp(
                $url,
                'GET',
                null,
                ['Authorization: Bearer ' . $token]
            );

            if ($status === 401) {
                unset($_SESSION['edencare_worklist_token']);
                $token = edenWLToken();
                [$status, $response] = edenWLHttp(
                    $url,
                    'GET',
                    null,
                    ['Authorization: Bearer ' . $token]
                );
            }

            if ($status >= 200 && $status < 300) {
                $authStatus = strtolower(trim(
                    (string)($response['auth_status'] ?? '')
                ));

                $member = $response['member'] ?? null;
                $coverStatus = is_array($member)
                    ? strtolower(trim((string)($member['cover_status'] ?? '')))
                    : '';

                $eligibility =
                    $authStatus === 'approved' && $coverStatus === 'active'
                    ? 'eligible'
                    : (
                        in_array($authStatus, ['rejected', 'denied', 'expired'], true) ||
                        in_array($coverStatus, ['inactive', 'expired'], true)
                        ? 'ineligible'
                        : 'verification_required'
                    );
            } elseif (in_array($status, [400, 403, 404, 410, 422], true)) {
                $eligibility = 'verification_required';
            } else {
                $eligibility = 'check_failed';
            }

            $_SESSION[$cacheKey] = [
                'status' => $eligibility,
                'expires_at' => time() + 300
            ];
        }
    }

    edenWLReply(200, [
        'success' => true,
        'visit_status' => $visitStatus,
        'eligibility_status' => $eligibility,
        'reservation_id' => (int)$reservation['id']
    ]);

} catch (Throwable $error) {
    error_log(
        '[EdenWorklist] ' .
        get_class($error) .
        ': ' .
        $error->getMessage()
    );

    edenWLReply(503, [
        'success' => false,
        'message' => 'Eden Care status temporarily unavailable.'
    ]);
}
