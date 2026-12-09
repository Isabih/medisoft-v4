<?php
declare(strict_types=1);

require_once __DIR__ .
    '/../../app/eden/GinjaSandboxVisitResponse.php';

function checkCase(string $name, callable $test): void
{
    $test();
    echo "PASS: {$name}\n";
}

function expectFailure(callable $test): void
{
    try {
        $test();
    } catch (RuntimeException) {
        return;
    }

    throw new RuntimeException('Expected rejection did not occur.');
}

$valid = [
    'status' => 'SUCCESS',
    'message' => 'Visit started',
    'data' => [
        'visit' => [
            'id' => 'sandbox-visit-123',
            'member_number' => 'TEST-MEMBER',
            'member_name' => 'Test Patient',
            'visit_date' => '2026-10-30',
            'status' => 'open',
            'type' => 'Outpatient',
            'visit_code' => null
        ]
    ]
];

checkCase('HTTP 200 successful visit', function () use ($valid) {
    $result = GinjaSandboxVisitResponse::validate(
        200, $valid, 'TEST-MEMBER'
    );

    if ($result['ginja_visit_id'] !== 'sandbox-visit-123') {
        throw new RuntimeException('Visit ID mismatch.');
    }
});

checkCase('Optional visit code accepted', function () use ($valid) {
    $result = GinjaSandboxVisitResponse::validate(
        200, $valid, 'TEST-MEMBER'
    );

    if ($result['visit_code'] !== null) {
        throw new RuntimeException('Unexpected visit code.');
    }
});

checkCase('HTTP 401 rejected', function () use ($valid) {
    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            401, $valid, 'TEST-MEMBER'
        )
    );
});

checkCase('Provider error rejected', function () use ($valid) {
    $response = $valid;
    $response['status'] = 'ERROR';

    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            200, $response, 'TEST-MEMBER'
        )
    );
});

checkCase('Wrong member rejected', function () use ($valid) {
    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            200, $valid, 'OTHER-MEMBER'
        )
    );
});

checkCase('Missing visit ID rejected', function () use ($valid) {
    $response = $valid;
    unset($response['data']['visit']['id']);

    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            200, $response, 'TEST-MEMBER'
        )
    );
});

checkCase('Invalid visit code rejected', function () use ($valid) {
    $response = $valid;
    $response['data']['visit']['visit_code'] = '';

    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            200, $response, 'TEST-MEMBER'
        )
    );
});

checkCase('Invalid visit status rejected', function () use ($valid) {
    $response = $valid;
    $response['data']['visit']['status'] = 'unknown';

    expectFailure(fn () =>
        GinjaSandboxVisitResponse::validate(
            200, $response, 'TEST-MEMBER'
        )
    );
});

echo "\nALL SANDBOX RESPONSE TESTS PASSED\n";
