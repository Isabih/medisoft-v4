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
    array $payload,
    ?string $baseUrl = null
): array {

    return edenHttp(
        'POST',
        edenUrl(
            $baseUrl ?? edenRequiredEnv('GINJA_CLAIM_ENGINE_BASE_URL'),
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
       READ-ONLY VISIT STATUS / RECOVERY
    -------------------------------------- */


    /* EDEN CARE EXISTING VISIT RECOVERY V1 */
    if ($action === 'recover_visit') {
        $patientId = filter_var(
            $body['patient_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $reservationId = filter_var(
            $body['reservation_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $auth = (string) ($_SESSION['edencare_authorization_code'] ?? '');
        $eligibleAuth = (string) ($_SESSION['edencare_eligibility_checked'] ?? '');
        $member = (string) ($_SESSION['edencare_verified_member_number'] ?? '');
        $facility = (string) ($_SESSION['edencare_verified_facility_id'] ?? '');

        if (!$patientId || !$reservationId || !$userId) {
            edenError(422, 'Invalid recovery request.');
        }

        if (
            $auth === '' ||
            $member === '' ||
            $facility === '' ||
            !hash_equals($auth, $eligibleAuth)
        ) {
            edenError(
                403,
                'Verify the original Eden Care authorization and eligibility first.'
            );
        }

        require_once __DIR__ . '/../../link2.php';

        $pdo = (new Database(true))->connect();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare(
            "SELECT id, patient_id, created_by, facility_code,
                    auth_code, status, created_at
             FROM eden_care_visit_requests
             WHERE id = ? AND patient_id = ?
             LIMIT 1"
        );
        $stmt->execute([$reservationId, $patientId]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reservation) {
            edenError(404, 'Existing reservation not found.');
        }

        if ((string) $reservation['status'] !== 'reserved') {
            edenError(
                409,
                'Visit is not reserved. Reconciliation or review may be required.'
            );
        }

        if (
            (int) $reservation['created_by'] !== $userId ||
            !hash_equals((string) $reservation['auth_code'], $auth) ||
            !hash_equals((string) $reservation['facility_code'], $facility)
        ) {
            edenError(
                403,
                'Verified authorization, facility or user does not match the reservation.'
            );
        }

        $patient = $pdo->prepare(
            "SELECT insurance_code
             FROM patients
             WHERE patient_id = ?
             LIMIT 1"
        );
        $patient->execute([$patientId]);
        $savedMember = $patient->fetchColumn();

        if (
            !is_string($savedMember) ||
            trim($savedMember) === '' ||
            !hash_equals(trim($savedMember), trim($member))
        ) {
            edenError(
                409,
                'Patient affiliation does not match the verified Eden Care member.'
            );
        }

        /*
         * Bind to the service registration created on the original
         * reservation date, never automatically select a later visit.
         */
        $registrationDate = substr(
            (string) $reservation['created_at'],
            0,
            10
        );

        $stmt = $pdo->prepare(
            "SELECT service_id, `date`
             FROM clientts
             WHERE client_id = ? AND `date` = ?
             ORDER BY service_id ASC
             LIMIT 2"
        );
        $stmt->execute([$patientId, $registrationDate]);
        $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($services) !== 1) {
            edenError(
                409,
                'Original service registration is missing or ambiguous.'
            );
        }

        $_SESSION['edencare_registered_visit'] = [
            'patient_id' => $patientId,
            'service_id' => (int) $services[0]['service_id'],
            'service_date' => (string) $services[0]['date'],
            'user_id' => $userId,
            'authorization_code' => $auth,
            'member_number' => $member,
            'facility_id' => $facility,
            'bound_at' => time()
        ];

        edenResponse(200, [
            'success' => true,
            'status' => 'reserved',
            'reservation_id' => $reservationId,
            'patient_id' => $patientId,
            'service_id' => (int) $services[0]['service_id'],
            'service_date' => (string) $services[0]['date'],
            'message' => 'Existing visit binding recovered; no Ginja submission made.'
        ]);
    }

    if ($action === 'visit_status') {

        $binding = $_SESSION['edencare_registered_visit'] ?? null;
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if (!is_array($binding)) {
            edenResponse(200, [
                'success' => true,
                'status' => 'no_registration',
                'message' => 'No Eden Care registration in this session.'
            ]);
        }

        $patientId = (int) ($binding['patient_id'] ?? 0);
        $serviceId = (int) ($binding['service_id'] ?? 0);
        $authCode = (string) ($binding['authorization_code'] ?? '');
        $facility = (string) ($binding['facility_id'] ?? '');
        $member = (string) ($binding['member_number'] ?? '');

        if (
            $userId <= 0 ||
            $patientId <= 0 ||
            $serviceId <= 0 ||
            $authCode === '' ||
            $facility === '' ||
            $member === '' ||
            (int) ($binding['user_id'] ?? 0) !== $userId ||
            !hash_equals(
                (string) ($_SESSION['edencare_authorization_code'] ?? ''),
                $authCode
            ) ||
            !hash_equals(
                (string) ($_SESSION['edencare_verified_member_number'] ?? ''),
                $member
            ) ||
            !hash_equals(
                (string) ($_SESSION['edencare_verified_facility_id'] ?? ''),
                $facility
            )
        ) {
            edenError(403, 'Eden Care registration identity does not match.');
        }

        require_once __DIR__ . '/../../link2.php';

        $statusDatabase = new Database(true);
        $statusPdo = $statusDatabase->connect();

        $query = $statusPdo->prepare(
            "SELECT status, visit_code, provider_visit_code
             FROM eden_care_visit_requests
             WHERE facility_code = ?
               AND auth_code = ?
               AND patient_id = ?
               AND created_by = ?
             LIMIT 1"
        );

        $query->execute([
            $facility,
            $authCode,
            $patientId,
            $userId
        ]);

        $reservation = $query->fetch(PDO::FETCH_ASSOC);

        $status = $reservation
            ? (string) $reservation['status']
            : 'not_submitted';

        $visitCode = null;

        if ($status === 'confirmed') {

            $visitCode = (string) ($reservation['visit_code'] ?? '');

            $check = $statusPdo->prepare(
                "SELECT COUNT(*)
                 FROM eden_care_visits
                 WHERE visit_code = ?
                   AND auth_code = ?
                   AND provider_visit_code = ?
                   AND patient_id = ?
                   AND member_number = ?"
            );

            $check->execute([
                $visitCode,
                $authCode,
                (string) $reservation['provider_visit_code'],
                $patientId,
                $member
            ]);

            if (
                $visitCode === '' ||
                (int) $check->fetchColumn() !== 1
            ) {
                $status = 'integrity_error';
                $visitCode = null;
            }
        }

        edenResponse(200, [
            'success' => true,
            'status' => $status,
            'patient_id' => $patientId,
            'service_id' => $serviceId,
            'service_date' => (string) (
                $binding['service_date'] ?? ''
            ),
            'visit_code' => $visitCode,
            'can_submit' => (
                $status === 'not_submitted' ||
                $status === 'reserved'
            ) && edenEnv('EDENCARE_ENABLE_WRITE') === '1'
        ]);
    }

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
                $_SESSION['edencare_visit_started'],
                $_SESSION['edencare_registered_visit'],
                $_SESSION['edencare_verified_member_number'],
                $_SESSION['edencare_verified_facility_id'],
                $_SESSION['edencare_verified_otp_session_id'],
                $_SESSION['edencare_verified_visit_type']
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
            $_SESSION['edencare_eligibility_checked'],
            $_SESSION['edencare_verified_otp_session_id'],
            $_SESSION['edencare_verified_visit_type']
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

            /* GINJA VERIFIED SANDBOX SESSION V1
             * Never associate a returned authorization with
             * a different OTP session or visit type.
             */
            $returnedSessionId = $providerData['session_id'] ?? null;

            if (
                !is_string($returnedSessionId) ||
                $returnedSessionId === '' ||
                !hash_equals($sessionId, $returnedSessionId)
            ) {
                edenError(
                    502,
                    'Ginja verification session does not match.'
                );
            }

            $returnedVisitType = $providerData['visit_type'] ?? null;

            if (
                !is_string($returnedVisitType) ||
                !hash_equals($types[$visitType], $returnedVisitType)
            ) {
                edenError(
                    502,
                    'Ginja verified a different visit type.'
                );
            }

            $_SESSION['edencare_verified_otp_session_id'] = $sessionId;
            $_SESSION['edencare_verified_visit_type'] =
                $types[$visitType];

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

        /*
         * Bind Start Visit to the patient registered in
         * this authenticated Medisoft session.
         */
        $binding = $_SESSION['edencare_registered_visit'] ?? null;

        $sessionUserId = (int) (
            $_SESSION['user_id'] ?? 0
        );

        if (
            !is_array($binding) ||
            $sessionUserId <= 0 ||
            (int) ($binding['user_id'] ?? 0) !== $sessionUserId ||
            (int) ($binding['patient_id'] ?? 0) <= 0 ||
            (int) ($binding['service_id'] ?? 0) <= 0 ||
            (int) ($binding['bound_at'] ?? 0) <= 0 ||
            time() - (int) $binding['bound_at'] > 900 ||
            !hash_equals(
                $authCode,
                (string) ($binding['authorization_code'] ?? '')
            ) ||
            !hash_equals(
                (string) (
                    $_SESSION['edencare_verified_member_number'] ?? ''
                ),
                (string) ($binding['member_number'] ?? '')
            ) ||
            (string) ($binding['member_number'] ?? '') === '' ||
            (string) ($binding['facility_id'] ?? '') === '' ||
            !hash_equals(
                (string) (
                    $_SESSION['edencare_verified_facility_id'] ?? ''
                ),
                (string) ($binding['facility_id'] ?? '')
            )
        ) {
            edenError(
                403,
                'Eden Care patient registration is missing or expired.'
            );
        }

        /*
         * Reserve a stable provider visit code.
         * This code must never come from the browser.
         */
        require_once __DIR__ . '/../eden/VisitStartReservation.php';
        require_once __DIR__ . '/../../link2.php';

        $edenDatabase = new Database(true);
        $edenPdo = $edenDatabase->connect();

        $edenReservation = new VisitStartReservation($edenPdo);

        $reservedVisit = $edenReservation->reserve(
            (string) $binding['facility_id'],
            $authCode,
            (int) $binding['patient_id'],
            $sessionUserId
        );

        if (
            !is_array($reservedVisit) ||
            empty($reservedVisit['id']) ||
            empty($reservedVisit['provider_visit_code'])
        ) {
            throw new RuntimeException(
                'Unable to reserve Eden Care visit.'
            );
        }

        /*
         * The database owns the provider visit code.
         * Never accept this identifier from the browser.
         */
        $providerVisitCode = (string) $reservedVisit['provider_visit_code'];
        $requestId = (int) $reservedVisit['id'];
        $requestStatus = (string) ($reservedVisit['status'] ?? '');

        /*
         * GINJA SANDBOX START VISIT ADAPTER V1
         *
         * Separate from the legacy claims-intake API.
         * Uses sandbox Bearer authentication.
         * Never automatically retries Start Visit.
         */
        if (
            edenEnv('GINJA_START_VISIT_MODE', 'claims_intake')
            === 'sandbox_sp'
        ) {
            require_once __DIR__ .
                '/../eden/GinjaSandboxStartVisit.php';

            require_once __DIR__ .
                '/../eden/GinjaSandboxVisitResponse.php';

            /*
             * Previously confirmed visits must match BOTH
             * local database records. A sandbox visit code
             * may legitimately be NULL.
             */
            if ($requestStatus === 'confirmed') {
                $existingId = (string) (
                    $reservedVisit['ginja_visit_id'] ?? ''
                );

                if ($existingId === '') {
                    edenError(
                        409,
                        'Confirmed sandbox visit ID is missing.'
                    );
                }

                $check = $edenPdo->prepare(
                    "SELECT COUNT(*)
                     FROM eden_care_visits
                     WHERE ginja_visit_id = ?
                       AND patient_id = ?
                       AND member_number = ?
                       AND auth_code = ?
                       AND provider_visit_code = ?
                       AND visit_code <=> ?"
                );

                $check->execute([
                    $existingId,
                    (int) $binding['patient_id'],
                    (string) $binding['member_number'],
                    $authCode,
                    $providerVisitCode,
                    $reservedVisit['visit_code'] ?? null
                ]);

                if ((int) $check->fetchColumn() !== 1) {
                    edenError(
                        409,
                        'Confirmed sandbox records require reconciliation.'
                    );
                }

                $_SESSION['edencare_visit_started'] = $authCode;

                edenResponse(200, [
                    'success' => true,
                    'status' => 'confirmed',
                    'ginja_visit_id' => $existingId,
                    'visit_code' =>
                        $reservedVisit['visit_code'] ?? null,
                    'reservation_id' => $requestId,
                    'message' => 'Existing sandbox visit confirmed.'
                ]);

                exit;
            }

            if ($requestStatus !== 'reserved') {
                edenError(
                    409,
                    'Visit already submitted or awaiting reconciliation. Do not retry.'
                );
            }

            $ginjaSessionId = (string) (
                $_SESSION['edencare_verified_otp_session_id'] ?? ''
            );

            $otpSessionId = (string) (
                $_SESSION['edencare_otp_session_id'] ?? ''
            );

            $verifiedType = (string) (
                $_SESSION['edencare_verified_visit_type'] ?? ''
            );

            if (
                $ginjaSessionId === '' ||
                $otpSessionId === '' ||
                !hash_equals($otpSessionId, $ginjaSessionId) ||
                !in_array(
                    $verifiedType,
                    ['Outpatient', 'Inpatient', 'Optical', 'Dental'],
                    true
                )
            ) {
                edenError(
                    403,
                    'Fresh verified Ginja OTP session required.'
                );
            }

            $cause = edenField($body, 'cause_of_visit', 30);

            $currency = edenEnv(
                'GINJA_BILLING_CURRENCY',
                'RWF'
            );

            try {
                $sandboxPayload =
                    GinjaSandboxStartVisit::buildPayload(
                        $ginjaSessionId,
                        $authCode,
                        $verifiedType,
                        $currency,
                        $cause
                    );
            } catch (InvalidArgumentException $exception) {
                edenError(
                    422,
                    'Invalid sandbox Start Visit information.'
                );
            }

            /*
             * Obtain the Bearer token BEFORE setting sending.
             * Authentication itself does not create a visit.
             */
            $token = edenToken('ginja');

            if (!$edenReservation->markSending($requestId)) {
                edenError(
                    409,
                    'Start Visit already submitted or in progress.'
                );
            }

            /*
             * From this point, an ambiguous outcome requires
             * reconciliation. Do not resubmit automatically.
             */
            try {
                $url = edenUrl(
                    edenRequiredEnv('GINJA_SP_BASE_URL'),
                    '/api/visits/start-visit'
                );

                /*
                 * IMPORTANT: edenHttp is called exactly once.
                 * Do NOT use edenAuthorized here because it
                 * can retry a POST after HTTP 401.
                 */
                [$httpStatus, $response] = edenHttp(
                    'POST',
                    $url,
                    $sandboxPayload,
                    [
                        'Authorization: Bearer ' . $token
                    ]
                );

                if (!is_array($response)) {
                    throw new RuntimeException(
                        'Invalid sandbox Start Visit response.'
                    );
                }

                $verifiedVisit =
                    GinjaSandboxVisitResponse::validate(
                        (int) $httpStatus,
                        $response,
                        (string) $binding['member_number']
                    );

                $confirmed = $edenReservation->confirmSandbox(
                    $requestId,
                    $verifiedVisit,
                    [
                        'member_number' =>
                            (string) $binding['member_number'],
                        'visit_type' => $verifiedType,
                        'cause_of_visit' => $cause,
                        'visit_start_date' =>
                            gmdate('Y-m-d\TH:i:s.000\Z')
                    ]
                );

                $_SESSION['edencare_visit_started'] = $authCode;

                edenResponse(200, [
                    'success' => true,
                    'status' => 'confirmed',
                    'ginja_visit_id' =>
                        $confirmed['ginja_visit_id'],
                    'visit_code' =>
                        $confirmed['visit_code'],
                    'reservation_id' => $requestId,
                    'message' =>
                        'Ginja sandbox visit confirmed.'
                ]);

                exit;

            } catch (Throwable $exception) {
                /*
                 * Even if the response is lost, Ginja may
                 * have processed the POST. Keep retry blocked.
                 */
                try {
                    $edenReservation->markUncertain($requestId);
                } catch (Throwable $ignored) {
                    error_log(
                        '[EdenCare] Unable to mark sandbox visit uncertain.'
                    );
                }

                error_log(
                    '[EdenCare] Sandbox Start Visit failure: ' .
                    get_class($exception)
                );

                edenError(
                    502,
                    'Sandbox Start Visit could not be confirmed. Reconciliation required; do not retry.'
                );
            }
        }



        if ($requestStatus === 'confirmed') {

            /*
             * An existing confirmation is valid only when
             * both database records agree.
             */
            $confirmedCheck = $edenPdo->prepare(
                "SELECT COUNT(*)
                 FROM eden_care_visits
                 WHERE visit_code = ?
                   AND auth_code = ?
                   AND provider_visit_code = ?
                   AND patient_id = ?
                   AND member_number = ?"
            );

            $confirmedCheck->execute([
                (string) ($reservedVisit['visit_code'] ?? ''),
                $authCode,
                $providerVisitCode,
                (int) $binding['patient_id'],
                (string) $binding['member_number']
            ]);

            if (
                empty($reservedVisit['visit_code']) ||
                (int) $confirmedCheck->fetchColumn() !== 1
            ) {
                edenError(
                    409,
                    'Existing visit confirmation requires investigation.'
                );
            }

            $_SESSION['edencare_visit_started'] = $authCode;

            edenProviderResponse([
                200,
                [
                    'success' => true,
                    'status' => 'confirmed',
                    'visit_code' => $reservedVisit['visit_code'],
                    'provider_visit_code' => $providerVisitCode
                ]
            ]);
        }

        if ($requestStatus !== 'reserved') {
            edenError(
                409,
                'Visit already submitted or awaiting reconciliation. Do not retry.'
            );
        }

        $cause = edenField($body, 'cause_of_visit', 30);
        $gender = edenField($body, 'registered_gender', 30);

        $currency = edenEnv(
            'GINJA_BILLING_CURRENCY',
            'RWF'
        );

        if (
            !in_array($cause, ['Illness', 'Injury', 'Accident'], true) ||
            !in_array($gender, ['Male', 'Female', 'Other'], true) ||
            !preg_match('/^[A-Z]{3}$/', $currency)
        ) {
            edenError(422, 'Invalid visit information.');
        }

        $providerCode = edenRequiredEnv('GINJA_PROVIDER_CODE');

        if (
            !preg_match('/^[A-Za-z0-9_-]{3,100}$/', $providerCode) ||
            !preg_match('/^[A-Za-z0-9_-]{3,100}$/', $providerVisitCode)
        ) {
            edenError(503, 'Invalid visit provider configuration.');
        }

        $payload = [
            'provider_code' => $providerCode,
            'provider_visit_code' => $providerVisitCode,
            'authorization_code' => $authCode,
            'member_number' => (string) $binding['member_number'],
            'cause_of_visit' => $cause,
            'registered_gender' => $gender,
            'billing_currency' => $currency,
            'visit_start_date' => gmdate('Y-m-d\TH:i:s.000\Z')
        ];

        if (isset($body['visit_type'])) {
            $visitType = edenField($body, 'visit_type', 30);

            if (!in_array($visitType, ['OUTPATIENT', 'INPATIENT'], true)) {
                edenError(422, 'Invalid visit type.');
            }

            $payload['visit_type'] = $visitType;
        }

        /*
         * Only this atomic state transition permits submission.
         * A repeated request cannot post a second visit.
         */
        if (!$edenReservation->markSending($requestId)) {
            edenError(
                409,
                'Visit submission is already in progress or completed.'
            );
        }

        try {
            $result = edenClaim(
                edenEnv(
                    'GINJA_START_VISIT_ENDPOINT',
                    '/app/v1/service_provider/visits/'
                ),
                $payload,
                edenRequiredEnv('GINJA_START_VISIT_BASE_URL')
            );

            $httpStatus = (int) $result[0];
            $response = $result[1];


            /*
             * GINJA ASYNC START VISIT V1
             *
             * HTTP 202 means accepted for processing, not
             * confirmed. The task ID must be saved before
             * returning to the frontend.
             */
            if ($httpStatus === 202) {
                $taskId = is_array($response)
                    ? ($response['task_id'] ?? null)
                    : null;

                if (
                    !is_string($taskId) ||
                    trim($taskId) === '' ||
                    strlen($taskId) > 255
                ) {
                    $edenReservation->markUncertain($requestId);

                    edenError(
                        502,
                        'Ginja accepted or processed the request, but no valid task ID was returned. Reconciliation required.'
                    );
                }

                $taskId = trim($taskId);

                /*
                 * GINJA ATOMIC ACCEPTED TASK V2
                 *
                 * An HTTP 202 response means accepted for processing.
                 * Update status and task ID atomically so no competing
                 * Start Visit submission can be triggered.
                 *
                 * No confirmed visit is created here.
                 */
                if (!$edenReservation->markAccepted(
                    $requestId,
                    $taskId
                )) {
                    throw new RuntimeException(
                        'Accepted Ginja task could not be persisted.'
                    );
                }

                edenResponse(202, [
                    'success' => true,
                    'status' => 'accepted',
                    'task_id_recorded' => true,
                    'reservation_id' => $requestId,
                    'message' => 'Ginja accepted Start Visit for processing. Confirmation is still pending.'
                ]);
            }

            if (
                $httpStatus < 200 ||
                $httpStatus >= 300 ||
                !is_array($response)
            ) {
                $edenReservation->markUncertain($requestId);

                edenError(
                    502,
                    'Ginja did not confirm the visit. Reconciliation required.'
                );
            }

            /*
             * Support a top-level object, data object,
             * or first object in a data list.
             * Never invent a Ginja visit code.
             */
            $record = $response;

            if (isset($response['data']) && is_array($response['data'])) {
                $record = $response['data'];

                if (array_is_list($record)) {
                    $record = $record[0] ?? [];
                }
            }

            if (!is_array($record)) {
                $record = [];
            }

            /*
             * HTTP 2xx alone is not visit confirmation.
             * Explicit provider failure must never create
             * a confirmed Eden Care visit.
             */
            if (
                ($response['success'] ?? null) === false ||
                ($record['success'] ?? null) === false ||
                ($response['eligible'] ?? null) === false
            ) {
                $edenReservation->markUncertain($requestId);

                edenError(
                    502,
                    'Ginja did not confirm the visit. Reconciliation required.'
                );
            }

            $visitCode = $record['visit_code']
                ?? $response['visit_code']
                ?? null;

            $returnedProviderCode =
                $record['provider_visit_code']
                ?? $response['provider_visit_code']
                ?? null;

            if (
                !is_string($visitCode) ||
                trim($visitCode) === '' ||
                strlen($visitCode) > 100 ||
                (
                    $returnedProviderCode !== null &&
                    (
                        !is_string($returnedProviderCode) ||
                        !hash_equals(
                            $providerVisitCode,
                            $returnedProviderCode
                        )
                    )
                )
            ) {
                $edenReservation->markUncertain($requestId);

                edenError(
                    502,
                    'Ginja response could not be safely confirmed. Reconciliation required.'
                );
            }

            /*
             * Persist only values that are validated or trusted
             * from the existing server session.
             */
            $details = [
                'member_number' => (string) $binding['member_number'],
                'session_id' => null,
                'visit_type' => $payload['visit_type'] ?? null,
                'cover_status' => null,
                'product_name' => null,
                'benefit_balance' => null,
                'cause_of_visit' => $cause,
                'registered_gender' => $gender,
                'visit_start_date' => $payload['visit_start_date']
            ];

            $confirmed = $edenReservation->confirm(
                $requestId,
                trim($visitCode),
                $details,
                $httpStatus
            );

            $_SESSION['edencare_visit_started'] = $authCode;

            edenProviderResponse([
                200,
                [
                    'success' => true,
                    'status' => 'confirmed',
                    'visit_code' => $confirmed['visit_code'],
                    'provider_visit_code' => $providerVisitCode,
                    'patient_id' => (int) $binding['patient_id']
                ]
            ]);

        } catch (Throwable $exception) {
            /*
             * After sending begins, a transport, provider,
             * response or persistence failure is uncertain.
             * Never automatically resubmit the same visit.
             */
            try {
                $edenReservation->markUncertain($requestId);
            } catch (Throwable $reservationException) {
                error_log(
                    '[EdenCare] Unable to record uncertain visit state.'
                );
            }

            error_log(
                '[EdenCare] Start Visit failure type: ' .
                get_class($exception)
            );

            edenError(
                502,
                'Start Visit could not be confirmed. Reconciliation required.'
            );
        }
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

        /*
         * EDEN CARE CONFIRMED TRIAGE GUARD
         * Session authorization alone is insufficient.
         */
        $binding = $_SESSION['edencare_registered_visit'] ?? null;

        if (
            !is_array($binding) ||
            (int) ($binding['patient_id'] ?? 0) <= 0 ||
            (int) ($binding['user_id'] ?? 0) <= 0 ||
            (int) ($binding['user_id'] ?? 0) !==
                (int) ($_SESSION['user_id'] ?? 0) ||
            (string) ($binding['member_number'] ?? '') === '' ||
            (string) ($binding['facility_id'] ?? '') === '' ||
            !hash_equals(
                $authCode,
                (string) ($binding['authorization_code'] ?? '')
            ) ||
            !hash_equals(
                (string) ($_SESSION['edencare_verified_member_number'] ?? ''),
                (string) ($binding['member_number'] ?? '')
            ) ||
            !hash_equals(
                (string) ($_SESSION['edencare_verified_facility_id'] ?? ''),
                (string) ($binding['facility_id'] ?? '')
            )
        ) {
            edenError(
                403,
                'Verified Eden Care patient registration is required.'
            );
        }

        require_once __DIR__ . '/../../link2.php';

        $triageDatabase = new Database(true);
        $triagePdo = $triageDatabase->connect();

        $confirmedVisit = $triagePdo->prepare(
            "SELECT r.id
             FROM eden_care_visit_requests r
             INNER JOIN eden_care_visits v
                ON v.visit_code = r.visit_code
               AND v.auth_code = r.auth_code
               AND v.provider_visit_code = r.provider_visit_code
               AND v.patient_id = r.patient_id
             WHERE r.facility_code = ?
               AND r.auth_code = ?
               AND r.patient_id = ?
               AND r.created_by = ?
               AND v.member_number = ?
               AND r.status = 'confirmed'
               AND r.visit_code IS NOT NULL
             LIMIT 1"
        );

        $confirmedVisit->execute([
            (string) $binding['facility_id'],
            $authCode,
            (int) $binding['patient_id'],
            (int) $binding['user_id'],
            (string) $binding['member_number']
        ]);

        if (!$confirmedVisit->fetchColumn()) {
            edenError(
                409,
                'Eden Care visit is not confirmed in Medisoft.'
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

        /* GINJA TRIAGE VISIT CODE V1
         * Only a confirmed, consistent Medisoft/Ginja visit
         * may be used to construct the Triage endpoint.
         */
        require_once __DIR__ . '/../../link2.php';

        $triagePdo = (new Database(true))->connect();
        $triagePdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $triageStmt = $triagePdo->prepare(
            "SELECT r.visit_code
             FROM eden_care_visit_requests r
             INNER JOIN eden_care_visits v
               ON v.visit_code = r.visit_code
              AND v.auth_code = r.auth_code
              AND v.provider_visit_code = r.provider_visit_code
              AND v.patient_id = r.patient_id
             WHERE r.auth_code = ?
               AND r.status = 'confirmed'
               AND r.visit_code IS NOT NULL
               AND r.visit_code <> ''
             LIMIT 2"
        );

        $triageStmt->execute([$authCode]);
        $triageMatches = $triageStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($triageMatches) !== 1) {
            edenError(
                409,
                'A unique confirmed Ginja visit is required before Triage.'
            );
        }

        $confirmedGinjaVisitCode =
            (string) $triageMatches[0]['visit_code'];

        if (
            $confirmedGinjaVisitCode === '' ||
            strlen($confirmedGinjaVisitCode) > 100
        ) {
            edenError(409, 'Invalid confirmed Ginja visit code.');
        }

        $template = edenEnv(
            'GINJA_TRIAGE_ENDPOINT_TEMPLATE',
            '/app/v1/service_provider/visits/{visit_code}/triage'
        );

        if (!str_contains($template, '{visit_code}')) {
            throw new RuntimeException(
                'Invalid triage endpoint configuration.'
            );
        }

        $endpoint = str_replace(
            '{visit_code}',
            rawurlencode($confirmedGinjaVisitCode),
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
