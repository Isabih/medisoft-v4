<?php
declare(strict_types=1);
require_once __DIR__ . '/../../eden/Api.php';

Api::boot();
try {
    $member = trim((string) (Api::body()['member_number'] ?? ''));
    $r = (new GinjaClient())->sendOtp($member);

    $sessionId = (string) Api::pick($r, ['data.session_id', 'session_id']);
    if ($sessionId === '') {
        throw new GinjaException('Send OTP did not return a session ID.', 502);
    }

    Api::ok([
        'session_id' => $sessionId,
        'otp_expires_in' => (int) (Api::pick($r, ['data.otp_expires_in']) ?? 600),
        'member' => [
            'name' => Api::pick($r, ['data.patient_info.name']),
            'phone_hint' => substr((string) Api::pick($r, ['data.patient_info.phone']), -3),
        ],
    ]);
} catch (Throwable $e) {
    Api::handle($e);
}
