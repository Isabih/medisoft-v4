<?php
declare(strict_types=1);

require_once __DIR__ .
    '/../../app/eden/GinjaSandboxStartVisit.php';

function verify(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("FAIL: {$message}");
    }

    echo "PASS: {$message}\n";
}

function mustReject(callable $callback): bool
{
    try {
        $callback();
    } catch (InvalidArgumentException) {
        return true;
    }

    return false;
}

$payload = GinjaSandboxStartVisit::buildPayload(
    'TEST-SESSION',
    'TEST-AUTH',
    'Outpatient',
    'RWF',
    'Illness'
);

verify(
    $payload['session_id'] === 'TEST-SESSION',
    'Verified session included'
);

verify(
    $payload['auth_code'] === 'TEST-AUTH',
    'Authorization code included'
);

verify(
    $payload['visit_type'] === 'Outpatient',
    'Sandbox visit type included'
);

verify(
    $payload['billing_currency'] === 'RWF',
    'Billing currency included'
);

verify(
    !isset($payload['provider_visit_code']),
    'Unsupported provider visit code excluded'
);

verify(
    mustReject(fn() =>
        GinjaSandboxStartVisit::buildPayload(
            '', 'TEST-AUTH', 'Outpatient'
        )
    ),
    'Missing session rejected'
);

verify(
    mustReject(fn() =>
        GinjaSandboxStartVisit::buildPayload(
            'TEST-SESSION', '', 'Outpatient'
        )
    ),
    'Missing authorization rejected'
);

verify(
    mustReject(fn() =>
        GinjaSandboxStartVisit::buildPayload(
            'TEST-SESSION', 'TEST-AUTH', 'OUTPATIENT'
        )
    ),
    'Incorrect visit type rejected'
);

verify(
    mustReject(fn() =>
        GinjaSandboxStartVisit::buildPayload(
            'TEST-SESSION', 'TEST-AUTH', 'Maternity'
        )
    ),
    'Unsupported sandbox visit type rejected'
);

echo "\nALL SANDBOX REQUEST TESTS PASSED\n";
