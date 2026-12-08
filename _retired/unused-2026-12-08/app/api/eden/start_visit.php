<?php
declare(strict_types=1);
require_once __DIR__ . '/../../eden/Api.php';
require_once __DIR__ . '/../../eden/VisitRepository.php';
require_once __DIR__ . '/../../../link2.php';

Api::boot();
try {
    $in = Api::body();

    $authCode = trim((string) ($in['auth_code'] ?? ''));
    $verified = $_SESSION['eden_auth'][$authCode] ?? null;
    if ($authCode === '' || !is_array($verified) || time() - (int) $verified['verified_at'] > 3600) {
        Api::fail('This authorization is not verified in your session. Verify the OTP again.', 403);
    }
    if (!$verified['eligible']) {
        Api::fail('Member is not eligible for this visit.', 422);
    }

    $gender = trim((string) ($in['registered_gender'] ?? ''));
    if (!in_array($gender, ['Male', 'Female'], true)) {
        Api::fail('Registered gender must be Male or Female.', 422);
    }
    $cause = trim((string) ($in['cause_of_visit'] ?? 'Illness'));
    if ($cause === '' || strlen($cause) > 100) {
        Api::fail('Cause of visit is required (max 100 characters).', 422);
    }

    $currency = strtoupper(Env::required('GINJA_BILLING_CURRENCY'));
    if (!preg_match('/^[A-Z]{3}$/', $currency)) {
        throw new RuntimeException('GINJA_BILLING_CURRENCY must be a 3-letter code.');
    }

    $providerVisitCode = 'VISIT-' . bin2hex(random_bytes(4));
    $startDate = gmdate('Y-m-d\TH:i:s.000\Z');

    $ginja = (new GinjaClient())->startVisit([
        'provider_code' => Env::required('GINJA_PROVIDER_CODE'),
        'provider_visit_code' => $providerVisitCode,
        'authorization_code' => $authCode,
        'cause_of_visit' => $cause,
        'registered_gender' => $gender,
        'billing_currency' => $currency,
        'related_visit_code' => null,
        // Ginja's API spells these "refferal"; keep it.
        'refferal_code' => null,
        'refferal_comments' => null,
        'visit_start_date' => $startDate,
    ]);

    $first = $ginja['data'] ?? [];
    if (is_array($first) && array_is_list($first)) {
        $first = $first[0] ?? [];
    }
    $first = is_array($first) ? $first : [];

    $visitCode = trim((string) ($ginja['visit_code'] ?? $first['visit_code'] ?? $first['provider_visit_code'] ?? $providerVisitCode));
    $returnedProviderCode = trim((string) ($first['provider_visit_code'] ?? $providerVisitCode));

    $db = (new Database())->connect();
    (new VisitRepository($db))->insertStarted([
        ':member_number' => $verified['member_number'],
        ':session_id' => $verified['session_id'],
        ':auth_code' => $authCode,
        ':visit_code' => $visitCode,
        ':provider_visit_code' => $returnedProviderCode,
        ':visit_type' => $verified['visit_type'],
        ':cover_status' => $verified['cover_status'],
        ':product_name' => $verified['product_name'],
        ':benefit_balance' => is_numeric($verified['benefit_balance']) ? $verified['benefit_balance'] : null,
        ':cause_of_visit' => $cause,
        ':registered_gender' => $gender,
        ':visit_start_date' => (string) ($first['start_date'] ?? $startDate),
        ':created_by' => (int) $_SESSION['user_id'],
    ]);

    Api::ok([
        'visit_code' => $visitCode,
        'provider_visit_code' => $returnedProviderCode,
        'start_date' => $first['start_date'] ?? $startDate,
    ], 201);
} catch (Throwable $e) {
    Api::handle($e);
}
