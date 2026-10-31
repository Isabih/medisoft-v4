<?php
declare(strict_types=1);

final class GinjaSandboxStartVisit
{
    public static function buildPayload(
        string $sessionId,
        string $authCode,
        string $visitType,
        string $currency = 'RWF',
        ?string $cause = null
    ): array {
        $sessionId = trim($sessionId);
        $authCode = trim($authCode);
        $currency = trim($currency);

        if (
            $sessionId === '' ||
            $authCode === '' ||
            strlen($sessionId) > 255 ||
            strlen($authCode) > 255
        ) {
            throw new InvalidArgumentException(
                'Missing or invalid verified Ginja session.'
            );
        }

        if (!in_array($visitType, [
            'Outpatient',
            'Inpatient',
            'Optical',
            'Dental'
        ], true)) {
            throw new InvalidArgumentException(
                'Unsupported Ginja sandbox visit type.'
            );
        }

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException(
                'Invalid billing currency.'
            );
        }

        $payload = [
            'session_id' => $sessionId,
            'visit_type' => $visitType,
            'auth_code' => $authCode,
            'billing_currency' => $currency
        ];

        if ($cause !== null && trim($cause) !== '') {
            $cause = trim($cause);

            if (
                !in_array($cause, [
                    'Illness', 'Injury', 'Accident'
                ], true)
            ) {
                throw new InvalidArgumentException(
                    'Invalid cause of visit.'
                );
            }

            $payload['cause_of_visit'] = $cause;
        }

        return $payload;
    }
}
