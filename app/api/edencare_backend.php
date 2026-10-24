<?php
declare(strict_types=1);

/**
 * Medisoft - Eden Care / Ginja API integration
 *
 * Single-file backend for:
 * - Member OTP authorization
 * - OTP verification
 * - Eligibility checking
 * - Visit creation
 * - Triage submission
 *
 * PHP 8.3+
 *
 * IMPORTANT:
 * API credentials must be configured in the server environment.
 * Live integration is disabled by default.
 */

ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* --------------------------------------------------
   CONFIGURATION
-------------------------------------------------- */

function edenEnv(string $key, string $default = ''): string
{
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        $envFile = dirname(__DIR__, 2) . '/.env';

        if (is_readable($envFile)) {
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
    }

    $value = getenv($key);

    if ($value !== false && trim((string) $value) !== '') {
        return trim((string) $value);
    }

    return trim((string) ($settings[$key] ?? $default));
}

function edenRequiredEnv(string $key): string
{
    $value = edenEnv($key);

    if ($value === '') {
        throw new RuntimeException(
            "Missing Eden Care configuration: {$key}"
        );
    }

    return $value;
}

/* --------------------------------------------------
   JSON RESPONSES
-------------------------------------------------- */

function edenResponse(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function edenError(int $status, string $message): never
{
    edenResponse($status, [
        'success' => false,
        'message' => $message
    ]);
}

/* --------------------------------------------------
   REQUEST VALIDATION
-------------------------------------------------- */

function edenBody(): array
{
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) {
        edenError(413, 'Request too large.');
    }

    $raw = file_get_contents('php://input', false, null, 0, 65537);

    if ($raw === false || strlen($raw) > 65536) {
        edenError(413, 'Request too large.');
    }

    try {
        $body = json_decode(
            $raw,
            true,
            32,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException) {
        edenError(400, 'Invalid JSON request.');
    }

    if (!is_array($body) || array_is_list($body)) {
        edenError(400, 'Expected a JSON object.');
    }

    return $body;
}

function edenField(array $body, string $key, int $max = 255): string
{
    $value = $body[$key] ?? null;

    if (
        !is_string($value) ||
        trim($value) === '' ||
        strlen($value) > $max
    ) {
        edenError(422, "Invalid or missing {$key}.");
    }

    return trim($value);
}

/* --------------------------------------------------
   URL BUILDER
-------------------------------------------------- */

function edenUrl(string $base, string $endpoint): string
{
    if (!str_starts_with($base, 'https://')) {
        throw new RuntimeException(
            'An HTTPS API base URL is required.'
        );
    }

    if (
        !str_starts_with($endpoint, '/') ||
        str_starts_with($endpoint, '//') ||
        preg_match('/[?#\\\\]/', $endpoint)
    ) {
        throw new RuntimeException(
            'Invalid configured API endpoint.'
        );
    }

    return rtrim($base, '/') . $endpoint;
}

/* --------------------------------------------------
   HTTP CLIENT
-------------------------------------------------- */

function edenHttp(
    string $method,
    string $url,
    ?array $payload = null,
    array $headers = [],
    bool $form = false
): array {

    $curl = curl_init($url);

    if ($curl === false) {
        throw new RuntimeException(
            'Unable to initialize HTTP request.'
        );
    }

    $headers[] = 'Accept: application/json';

    $options = [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($payload !== null) {
        $headers[] = $form
            ? 'Content-Type: application/x-www-form-urlencoded'
            : 'Content-Type: application/json';

        $options[CURLOPT_POSTFIELDS] = $form
            ? http_build_query($payload)
            : json_encode($payload, JSON_THROW_ON_ERROR);
    }

    $options[CURLOPT_HTTPHEADER] = $headers;

    curl_setopt_array($curl, $options);

    try {
        $response = curl_exec($curl);

        $status = (int) curl_getinfo(
            $curl,
            CURLINFO_HTTP_CODE
        );

        if ($response === false) {
            throw new RuntimeException(
                'Eden Care connection failed.'
            );
        }
    } finally {
        curl_close($curl);
    }

    try {
        $data = json_decode(
            (string) $response,
            true,
            32,
            JSON_THROW_ON_ERROR
        );
    } catch (JsonException) {
        throw new RuntimeException(
            'The provider returned invalid JSON.'
        );
    }

    if (!is_array($data)) {
        throw new RuntimeException(
            'Unexpected provider response.'
        );
    }

    return [$status, $data];
}

/* --------------------------------------------------
   AUTHENTICATION
-------------------------------------------------- */

function edenToken(string $system, bool $refresh = false): string
{
    $cacheKey = 'edencare_' . $system . '_token';

    $cache = $_SESSION[$cacheKey] ?? null;

    if (
        !$refresh &&
        is_array($cache) &&
        ($cache['expires_at'] ?? 0) > time() + 45
    ) {
        return (string) $cache['token'];
    }

    if ($system === 'ginja') {

        $url = edenUrl(
            edenRequiredEnv('GINJA_AUTH_BASE_URL'),
            edenEnv(
                'GINJA_LOGIN_ENDPOINT',
                '/api/v1/auth/login'
            )
        );

        $payload = [
            'email' => edenRequiredEnv('GINJA_USERNAME'),
            'password' => edenRequiredEnv('GINJA_PASSWORD'),
            'remember_me' => false
        ];

        // Confirm JSON login format against the provider contract.
        [$status, $data] = edenHttp(
            'POST',
            $url,
            $payload
        );

    } else {

        $url = edenUrl(
            edenRequiredEnv('EDENCARE_BASE_URL'),
            edenRequiredEnv('EDENCARE_LOGIN_ENDPOINT')
        );

        [$status, $data] = edenHttp(
            'POST',
            $url,
            [
                'username' => edenRequiredEnv('EDENCARE_USERNAME'),
                'password' => edenRequiredEnv('EDENCARE_PASSWORD')
            ],
            [],
            true
        );
    }

    $token = $data['access_token']
        ?? $data['data']['access_token']
        ?? null;

    if (
        $status < 200 ||
        $status >= 300 ||
        !is_string($token) ||
        $token === ''
    ) {
        throw new RuntimeException(
            'Eden Care authentication failed.'
        );
    }

    $ttl = max(
        60,
        min(3600, (int) ($data['expires_in'] ?? 300))
    );

    $_SESSION[$cacheKey] = [
        'token' => $token,
        'expires_at' => time() + $ttl
    ];

    return $token;
}

/* --------------------------------------------------
   AUTHENTICATED REQUESTS
-------------------------------------------------- */

function edenAuthorized(
    string $system,
    string $base,
    string $endpoint,
    string $method,
    ?array $payload = null
): array {

    $url = edenUrl($base, $endpoint);

    for ($attempt = 0; $attempt < 2; $attempt++) {

        [$status, $data] = edenHttp(
            $method,
            $url,
            $payload,
            [
                'Authorization: Bearer ' .
                edenToken($system, $attempt === 1)
            ]
        );

        if ($status !== 401) {
            return [$status, $data];
        }
    }

    return [$status, $data];
}

/* --------------------------------------------------
   CLAIM ENGINE
-------------------------------------------------- */

function edenClaim(
    string $endpoint,
    array $payload
): array {

    return edenHttp(
        'POST',
        edenUrl(
            edenRequiredEnv('GINJA_CLAIM_ENGINE_BASE_URL'),
            $endpoint
        ),
        $payload,
        [
            'x-api-key: ' .
            edenRequiredEnv('GINJA_CLAIM_ENGINE_API_KEY')
        ]
    );
}

/* --------------------------------------------------
   LOCAL ACCESS SECURITY
-------------------------------------------------- */

function edenRequireLogin(): void
{
    $sessionKey = edenEnv(
        'EDENCARE_SESSION_USER_KEY',
        'user_id'
    );

    if (empty($_SESSION[$sessionKey])) {
        edenError(401, 'Medisoft login required.');
    }

    if (edenEnv('EDENCARE_FACILITY_ID') === '') {
        edenError(
            503,
            'Eden Care facility is not configured.'
        );
    }
}

function edenRequireCsrf(): void
{
    $expected = (string) (
        $_SESSION['edencare_csrf'] ?? ''
    );

    $given = (string) (
        $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''
    );

    if (
        $expected === '' ||
        $given === '' ||
        !hash_equals($expected, $given)
    ) {
        edenError(403, 'Invalid security token.');
    }
}

/* --------------------------------------------------
   PROVIDER RESPONSE
-------------------------------------------------- */

function edenProviderResponse(array $result): never
{
    [$status, $data] = $result;

    if ($status >= 200 && $status < 300) {
        edenResponse(200, [
            'success' => true,
            'provider_status' => $status,
            'data' => $data
        ]);
    }

    edenResponse(502, [
        'success' => false,
        'provider_status' => $status,
        'message' => 'Eden Care rejected the request.'
    ]);
}

/* --------------------------------------------------
   ROUTER
-------------------------------------------------- */

try {

    edenRequireLogin();

    $method = strtoupper(
        (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')
    );

    /* CSRF INITIALIZATION */

    if ($method === 'GET') {

        if (($_GET['action'] ?? '') !== 'csrf') {
            edenError(405, 'Use POST for operations.');
        }

        if (empty($_SESSION['edencare_csrf'])) {
            $_SESSION['edencare_csrf'] = bin2hex(
                random_bytes(32)
            );
        }

        edenResponse(200, [
            'success' => true,
            'csrf_token' => $_SESSION['edencare_csrf'],
            'enabled' => edenEnv('EDENCARE_ENABLED') === '1',
            'write_enabled' =>
                edenEnv('EDENCARE_ENABLE_WRITE') === '1'
        ]);
    }

    if ($method !== 'POST') {
        edenError(405, 'Method not allowed.');
    }

    edenRequireCsrf();

    if (edenEnv('EDENCARE_ENABLED') !== '1') {
        edenError(
            503,
            'Eden Care integration is disabled.'
        );
    }

    $body = edenBody();
    $action = edenField($body, 'action', 50);

    /* --------------------------------------
       SEND OTP
    -------------------------------------- */

    if ($action === 'send_otp') {

        $member = edenField(
            $body,
            'member_number',
            50
        );

        if (
            !preg_match(
                '/^[A-Za-z0-9-]{3,50}$/',
                $member
            )
        ) {
            edenError(422, 'Invalid member number.');
        }

        $result = edenAuthorized(
            'ginja',
            edenRequiredEnv('GINJA_SP_BASE_URL'),
            edenEnv(
                'GINJA_SEND_OTP_ENDPOINT',
                '/api/visits/send-otp'
            ),
            'POST',
            ['member_number' => $member]
        );

        if ($result[0] >= 200 && $result[0] < 300) {
            $response = $result[1];
            $providerData = is_array($response['data'] ?? null)
                ? $response['data']
                : $response;

            $sessionId = (string) (
                $providerData['session_id']
                ?? $providerData['sessionId']
                ?? ''
            );

            if ($sessionId === '') {
                edenError(502, 'Ginja did not return an OTP session ID.');
            }

            $_SESSION['edencare_member_number'] = $member;
            $_SESSION['edencare_otp_session_id'] = $sessionId;
            $_SESSION['edencare_otp_started_at'] = time();

            unset(
                $_SESSION['edencare_authorization_code'],
                $_SESSION['edencare_eligibility_checked'],
                $_SESSION['edencare_visit_started']
            );
        }

        edenProviderResponse($result);
    }

    /* --------------------------------------
       VERIFY OTP
    -------------------------------------- */

    if ($action === 'verify_otp') {

        $otp = edenField($body, 'otp', 12);
        $sessionId = edenField($body, 'session_id');

        $visitType = strtolower(
            edenField($body, 'visit_type', 30)
        );

        $types = [
            'outpatient' => 'Outpatient',
            'inpatient' => 'Inpatient',
            'dental' => 'Dental',
            'optical' => 'Optical',
            'maternity' => 'Maternity',
            'wellness' => 'Wellness'
        ];

        $savedSessionId = (string) (
            $_SESSION['edencare_otp_session_id'] ?? ''
        );

        $startedAt = (int) (
            $_SESSION['edencare_otp_started_at'] ?? 0
        );

        if (
            !preg_match('/^\d{4,12}$/', $otp) ||
            !isset($types[$visitType]) ||
            empty($_SESSION['edencare_member_number']) ||
            $savedSessionId === '' ||
            !hash_equals($savedSessionId, $sessionId) ||
            $startedAt <= 0 ||
            time() - $startedAt > 600
        ) {
            edenError(
                422,
                'OTP session is invalid or expired. Request a new code.'
            );
        }

        $result = edenAuthorized(
            'ginja',
            edenRequiredEnv('GINJA_SP_BASE_URL'),
            edenEnv(
                'GINJA_VERIFY_OTP_ENDPOINT',
                '/api/visits/verify-otp'
            ),
            'POST',
            [
                'session_id' => $sessionId,
                'otp' => $otp,
                'visit_type' => $types[$visitType]
            ]
        );

        // Never retain an old authorization after another OTP attempt.
        unset(
            $_SESSION['edencare_authorization_code'],
            $_SESSION['edencare_eligibility_checked']
        );

        if ($result[0] >= 200 && $result[0] < 300) {

            $data = $result[1];

            $providerData = is_array($data['data'] ?? null)
                ? $data['data']
                : [];

            $code = $providerData['auth_code']
                ?? $providerData['authorization_code']
                ?? $data['auth_code']
                ?? $data['authorization_code']
                ?? null;

            if (!is_string($code) || trim($code) === '') {
                edenError(
                    502,
                    'Ginja OTP verification did not return an authorization code.'
                );
            }

            $code = trim($code);

            $_SESSION['edencare_authorization_code'] = $code;
            $_SESSION['edencare_verified_member_number'] =
                (string) $_SESSION['edencare_member_number'];
            $_SESSION['edencare_verified_facility_id'] =
                edenRequiredEnv('EDENCARE_FACILITY_ID');

            // Do not expose the authorization code in debug logs.
        }

        edenProviderResponse($result);
    }

    /* --------------------------------------
       CHECK ELIGIBILITY
    -------------------------------------- */

    if ($action === 'check_eligibility') {

        $authCode = edenField(
            $body,
            'auth_code'
        );

        $verifiedCode = (string) (
            $_SESSION['edencare_authorization_code'] ?? ''
        );

        if (
            $verifiedCode === '' ||
            !hash_equals($verifiedCode, $authCode)
        ) {
            edenError(
                403,
                'Authorization has not been verified.'
            );
        }

        $template = edenRequiredEnv(
            'EDENCARE_ELIGIBILITY_ENDPOINT'
        );

        if (!str_contains($template, '{auth_code}')) {
            throw new RuntimeException(
                'Eligibility endpoint configuration is invalid.'
            );
        }

        $endpoint = str_replace(
            '{auth_code}',
            rawurlencode($authCode),
            $template
        );

        $result = edenAuthorized(
            'eden',
            edenRequiredEnv('EDENCARE_BASE_URL'),
            $endpoint,
            'GET'
        );

        if ($result[0] >= 200 && $result[0] < 300) {
            $eligibility = $result[1];

            $member = is_array($eligibility['member'] ?? null)
                ? $eligibility['member']
                : [];

            $authStatus = strtolower(trim(
                (string) ($eligibility['auth_status'] ?? '')
            ));

            $coverStatus = strtolower(trim(
                (string) ($member['cover_status'] ?? '')
            ));

            $eligible = (
                $authStatus === 'approved'
                && $coverStatus === 'active'
            );

            if ($eligible) {
                $_SESSION['edencare_eligibility_checked'] = $authCode;
            } else {
                unset($_SESSION['edencare_eligibility_checked']);
            }

            edenResponse(200, [
                'success' => true,
                'eligible' => $eligible,
                'data' => $eligibility,
                'message' => $eligible
                    ? 'Member is eligible.'
                    : 'Member is not eligible.'
            ]);
        }

        unset($_SESSION['edencare_eligibility_checked']);
        edenProviderResponse($result);
    }

    /* --------------------------------------
       START VISIT
    -------------------------------------- */

    if ($action === 'start_visit') {

        if (edenEnv('EDENCARE_ENABLE_WRITE') !== '1') {
            edenError(
                403,
                'Live visit creation is disabled.'
            );
        }

        $authCode = edenField(
            $body,
            'authorization_code'
        );

        if (
            !hash_equals(
                (string) (
                    $_SESSION['edencare_authorization_code'] ?? ''
                ),
                $authCode
            )
        ) {
            edenError(
                403,
                'Authorization code not verified.'
            );
        }

        if (
            !hash_equals(
                (string) (
                    $_SESSION['edencare_eligibility_checked'] ?? ''
                ),
                $authCode
            )
        ) {
            edenError(
                403,
                'Eligibility has not been checked.'
            );
        }

        // Temporary safeguard until the exact eligibility
        // approval rules are verified against Eden Care.
        /* Eligibility was verified against Eden Care above.
         * Never trust frontend eligibility confirmation.
         */

        $providerVisitCode = edenField(
            $body,
            'provider_visit_code',
            100
        );

        $cause = edenField(
            $body,
            'cause_of_visit',
            30
        );

        $gender = edenField(
            $body,
            'registered_gender',
            30
        );

        $currency = edenField(
            $body,
            'billing_currency',
            3
        );

        if (
            !in_array(
                $cause,
                ['Illness', 'Injury', 'Accident'],
                true
            ) ||
            !in_array(
                $gender,
                ['Male', 'Female', 'Other'],
                true
            ) ||
            $currency !== edenRequiredEnv(
                'EDENCARE_BILLING_CURRENCY'
            )
        ) {
            edenError(
                422,
                'Invalid visit information.'
            );
        }

        $providerCode = edenRequiredEnv('GINJA_PROVIDER_CODE');

        if (!preg_match('/^[A-Za-z0-9_-]{3,100}$/', $providerCode)) {
            edenError(503, 'Invalid configured provider code.');
        }

        if (!preg_match('/^[A-Za-z0-9_-]{3,80}$/', $providerVisitCode)) {
            edenError(422, 'Invalid provider visit code.');
        }

        $payload = [
            'provider_code' => $providerCode,
            'provider_visit_code' => $providerVisitCode,
            'authorization_code' => $authCode,
            'cause_of_visit' => $cause,
            'registered_gender' => $gender,
            'billing_currency' => $currency,
            'visit_start_date' => gmdate('Y-m-d\\TH:i:s.000\\Z')
        ];

        foreach (
            [
                'member_number',
                'visit_type',
                'referral_code',
                'referral_comments'
            ] as $field
        ) {
            if (
                isset($body[$field]) &&
                is_string($body[$field]) &&
                strlen($body[$field]) <= 255
            ) {
                $payload[$field] = trim($body[$field]);
            }
        }

        $result = edenClaim(
            edenEnv(
                'GINJA_START_VISIT_ENDPOINT',
                '/app/v1/service_provider/visits/'
            ),
            $payload
        );

        if ($result[0] >= 200 && $result[0] < 300) {
            $_SESSION['edencare_visit_started'] = $authCode;
        }

        edenProviderResponse($result);
    }

    /* --------------------------------------
       SUBMIT TRIAGE
    -------------------------------------- */

    if ($action === 'submit_triage') {

        if (edenEnv('EDENCARE_ENABLE_WRITE') !== '1') {
            edenError(
                403,
                'Live triage submission is disabled.'
            );
        }

        $authCode = edenField(
            $body,
            'auth_code'
        );

        if (
            !hash_equals(
                (string) (
                    $_SESSION['edencare_visit_started'] ?? ''
                ),
                $authCode
            )
        ) {
            edenError(
                403,
                'Visit has not been started.'
            );
        }

        $records = $body['triage'] ?? null;

        if (
            !is_array($records) ||
            !array_is_list($records) ||
            count($records) < 1 ||
            count($records) > 20
        ) {
            edenError(
                422,
                'Invalid triage records.'
            );
        }

        foreach ($records as $record) {
            if (
                !is_array($record) ||
                array_is_list($record)
            ) {
                edenError(
                    422,
                    'Invalid triage record.'
                );
            }
        }

        $template = edenEnv(
            'GINJA_TRIAGE_ENDPOINT_TEMPLATE',
            '/app/v1/service_provider/visits/{auth_code}/triage'
        );

        if (!str_contains($template, '{auth_code}')) {
            throw new RuntimeException(
                'Invalid triage endpoint configuration.'
            );
        }

        $endpoint = str_replace(
            '{auth_code}',
            rawurlencode($authCode),
            $template
        );

        edenProviderResponse(
            edenClaim($endpoint, $records)
        );
    }

    edenError(422, 'Unknown Eden Care action.');

} catch (Throwable $exception) {

    // Never log access tokens, passwords or patient details.
    error_log(
        '[EdenCare] Backend exception type: ' .
        get_class($exception)
    );

    edenError(
        502,
        'Eden Care request failed. Check server configuration and API compatibility.'
    );
}
