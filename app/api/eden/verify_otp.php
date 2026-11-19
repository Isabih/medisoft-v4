<?php
declare(strict_types=1);
require_once __DIR__ . '/../../eden/Api.php';

Api::boot();
try {
    $in = Api::body();
    $sessionId = trim((string) ($in['session_id'] ?? ''));
    $otp = trim((string) ($in['otp'] ?? ''));
    $visitType = trim((string) ($in['visit_type'] ?? ''));
    $member = trim((string) ($in['member_number'] ?? ''));

    $r = (new GinjaClient())->verifyOtp($sessionId, $otp, $visitType);

    // Log key names only (no values) to confirm the response shape once.
    if (is_array($r['data'] ?? null)) {
        error_log('[Eden verify] data keys: ' . implode(',', array_keys($r['data'])));
    }

    $authCode = (string) Api::pick($r, ['data.auth_code', 'data.authorization_code', 'auth_code', 'authorization_code']);
    if ($authCode === '') {
        throw new GinjaException('Verify OTP did not return an authorization code.', 502);
    }

    $eligible = Api::pick($r, ['data.eligibility.eligible', 'data.eligible', 'eligibility.eligible']);
    $result = [
        'auth_code' => $authCode,
        'visit_type' => $visitType,
        'eligible' => $eligible === null ? true : filter_var($eligible, FILTER_VALIDATE_BOOLEAN),
        'benefit_balance' => Api::pick($r, ['data.eligibility.benefit_balance', 'data.benefit_balance']),
        'cover_status' => Api::pick($r, ['data.eligibility.cover_status', 'data.cover_status']),
        'product_name' => Api::pick($r, ['data.eligibility.product_name', 'data.product_name']),
    ];

    // Remember server-side what was verified, so start_visit can't be fed an arbitrary auth code.
    $_SESSION['eden_auth'][$authCode] = $result + [
        'member_number' => $member,
        'session_id' => $sessionId,
        'verified_at' => time(),
    ];

    Api::ok($result);
} catch (Throwable $e) {
    Api::handle($e);
}
