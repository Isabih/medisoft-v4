<?php
declare(strict_types=1);

require_once __DIR__ . '/../../link2.php';
require_once __DIR__ . '/../../app/eden/VisitStartReservation.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("FAIL: " . $message);
    }

    echo "PASS: " . $message . PHP_EOL;
}

$db = new Database(true);
$pdo = $db->connect();

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
    throw new RuntimeException('MySQL driver required for these tests.');
}

/*
 * TEMPORARY tables shadow the production table names
 * only within this database connection.
 */
$pdo->exec("
    CREATE TEMPORARY TABLE eden_care_visit_requests (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        facility_code VARCHAR(100) NOT NULL,
        auth_code VARCHAR(255) NOT NULL,
        provider_visit_code VARCHAR(100) NOT NULL,
        patient_id INT NULL,
        created_by INT NOT NULL,
        status ENUM(
            'reserved','sending','accepted','confirmed','uncertain','rejected'
        ) NOT NULL DEFAULT 'reserved',
        visit_code VARCHAR(100) NULL,
        last_http_status SMALLINT UNSIGNED NULL,
        ginja_task_id VARCHAR(255) NULL,
        ginja_visit_id VARCHAR(128) NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_eden_facility_auth (facility_code, auth_code),
        UNIQUE KEY uq_eden_provider_visit (
            facility_code, provider_visit_code
        )
    ) ENGINE=InnoDB
");

$pdo->exec("
    CREATE TEMPORARY TABLE eden_care_visits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NULL,
        member_number VARCHAR(50) NOT NULL,
        session_id VARCHAR(64) NULL,
        auth_code VARCHAR(255) NOT NULL,
        visit_code VARCHAR(100) NULL,
        ginja_visit_id VARCHAR(128) NULL UNIQUE,
        provider_visit_code VARCHAR(100) NOT NULL,
        visit_type VARCHAR(30) NULL,
        cover_status VARCHAR(50) NULL,
        product_name VARCHAR(150) NULL,
        benefit_balance DECIMAL(14,2) NULL,
        cause_of_visit VARCHAR(100) NULL,
        registered_gender VARCHAR(30) NULL,
        visit_start_date VARCHAR(40) NULL,
        created_by INT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_visit_code (visit_code)
    ) ENGINE=InnoDB
");

$service = new VisitStartReservation($pdo);

echo "===== RESERVATION TESTS =====\n";

$first = $service->reserve(
    'TEST-FACILITY',
    'TEST-AUTH-001',
    1001,
    10
);

check($first['status'] === 'reserved', 'Initial reservation created');

check(
    str_starts_with($first['provider_visit_code'], 'MED-'),
    'Provider visit code generated'
);

$repeat = $service->reserve(
    'TEST-FACILITY',
    'TEST-AUTH-001',
    1001,
    10
);

check(
    $repeat['provider_visit_code'] === $first['provider_visit_code'],
    'Repeated reservation reuses original code'
);

$identityRejected = false;

try {
    $service->reserve('TEST-FACILITY', 'TEST-AUTH-001', 9999, 10);
} catch (RuntimeException) {
    $identityRejected = true;
}

check($identityRejected, 'Different patient cannot reuse authorization');

echo "\n===== CONFIRMATION TESTS =====\n";

$id = (int) $first['id'];

check($service->markSending($id), 'Reserved visit moves to sending');
check(!$service->markSending($id), 'Duplicate sending blocked');

$confirmed = $service->confirm(
    $id,
    'TEST-GINJA-VISIT-001',
    [
        'member_number' => 'TEST-MEMBER-001',
        'visit_type' => 'OUTPATIENT',
        'cause_of_visit' => 'Illness',
        'registered_gender' => 'Female',
        'visit_start_date' => '2026-10-28T10:00:00.000Z'
    ],
    201
);

check($confirmed['status'] === 'confirmed', 'Visit confirmed');

$visitCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM eden_care_visits"
)->fetchColumn();

check($visitCount === 1, 'One confirmed visit persisted');

check(!$service->markSending($id), 'Confirmed visit cannot be resent');

echo "\n===== UNCERTAIN STATE TESTS =====\n";

$second = $service->reserve(
    'TEST-FACILITY',
    'TEST-AUTH-002',
    1002,
    10
);

$secondId = (int) $second['id'];

check($service->markSending($secondId), 'Second visit enters sending');

$service->markUncertain($secondId);

$status = $pdo->prepare(
    "SELECT status FROM eden_care_visit_requests WHERE id = ?"
);

$status->execute([$secondId]);

check(
    $status->fetchColumn() === 'uncertain',
    'Unconfirmed visit preserved as uncertain'
);

check(
    !$service->markSending($secondId),
    'Uncertain visit cannot be automatically resent'
);



echo "\n===== ACCEPTED TASK TESTS =====\n";

$async = $service->reserve(
    'TEST-FACILITY',
    'TEST-AUTH-ASYNC-001',
    1100,
    10
);

$asyncId = (int)$async['id'];

check(
    $service->markSending($asyncId),
    'Async reservation enters sending'
);

check(
    $service->markAccepted($asyncId, 'TEST-TASK-001'),
    'HTTP 202 task moves sending to accepted'
);

$taskQuery = $pdo->prepare(
    "SELECT status, ginja_task_id, last_http_status
     FROM eden_care_visit_requests WHERE id = ?"
);

$taskQuery->execute([$asyncId]);
$taskRow = $taskQuery->fetch(PDO::FETCH_ASSOC);

check(
    $taskRow['status'] === 'accepted' &&
    $taskRow['ginja_task_id'] === 'TEST-TASK-001' &&
    (int)$taskRow['last_http_status'] === 202,
    'Task identity, accepted state and HTTP status persisted'
);

check(
    !$service->markSending($asyncId),
    'Accepted task cannot be submitted again'
);

check(
    !$service->markAccepted($asyncId, 'TEST-TASK-002'),
    'Accepted task cannot be overwritten'
);

$taskQuery->execute([$asyncId]);
$unchanged = $taskQuery->fetch(PDO::FETCH_ASSOC);

check(
    $unchanged['ginja_task_id'] === 'TEST-TASK-001',
    'Original accepted task ID preserved'
);

$earlyConfirmRejected = false;

try {
    $service->confirm(
        $asyncId,
        'UNVERIFIED-VISIT',
        ['member_number' => 'TEST-MEMBER'],
        202
    );
} catch (Throwable $e) {
    $earlyConfirmRejected = true;
}

check(
    $earlyConfirmRejected,
    'Accepted task cannot be confirmed without reconciliation'
);

$noVisit = $pdo->prepare(
    "SELECT COUNT(*) FROM eden_care_visits
     WHERE visit_code = ?"
);
$noVisit->execute(['UNVERIFIED-VISIT']);

check(
    (int)$noVisit->fetchColumn() === 0,
    'Unverified accepted task creates no confirmed visit'
);

$invalidTaskRejected = false;

try {
    $service->markAccepted($asyncId, '');
} catch (InvalidArgumentException $e) {
    $invalidTaskRejected = true;
}

check(
    $invalidTaskRejected,
    'Empty task ID rejected'
);


echo "\n===== SANDBOX CONFIRMATION TESTS =====\n";

$sandbox = $service->reserve(
    'TEST-FACILITY',
    'TEST-SANDBOX-AUTH-001',
    1201,
    10
);

$sandboxId = (int)$sandbox['id'];

check(
    $service->markSending($sandboxId),
    'Sandbox reservation enters sending'
);

$verifiedSandbox = [
    'ginja_visit_id' => 'TEST-SANDBOX-ID-001',
    'visit_code' => null,
    'member_number' => 'TEST-SANDBOX-MEMBER',
    'status' => 'open'
];

$sandboxDetails = [
    'member_number' => 'TEST-SANDBOX-MEMBER',
    'visit_type' => 'Outpatient',
    'cause_of_visit' => 'Illness'
];

$confirmedSandbox = $service->confirmSandbox(
    $sandboxId,
    $verifiedSandbox,
    $sandboxDetails
);

check(
    $confirmedSandbox['status'] === 'confirmed',
    'Sandbox visit confirmed'
);

check(
    $confirmedSandbox['ginja_visit_id'] === 'TEST-SANDBOX-ID-001',
    'Real sandbox visit ID persisted'
);

check(
    $confirmedSandbox['visit_code'] === null,
    'Optional sandbox visit code remains NULL'
);

check(
    !$service->markSending($sandboxId),
    'Confirmed sandbox visit cannot be resubmitted'
);

$visitStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM eden_care_visits
     WHERE ginja_visit_id = ? AND visit_code IS NULL"
);
$visitStmt->execute(['TEST-SANDBOX-ID-001']);

check(
    (int)$visitStmt->fetchColumn() === 1,
    'Exactly one sandbox visit persisted'
);

$repeat = $service->confirmSandbox(
    $sandboxId,
    $verifiedSandbox,
    $sandboxDetails
);

check(
    $repeat['status'] === 'confirmed',
    'Identical confirmation is idempotent'
);

$wrongIdRejected = false;

try {
    $wrong = $verifiedSandbox;
    $wrong['ginja_visit_id'] = 'DIFFERENT-VISIT';

    $service->confirmSandbox(
        $sandboxId,
        $wrong,
        $sandboxDetails
    );
} catch (Throwable) {
    $wrongIdRejected = true;
}

check(
    $wrongIdRejected,
    'Conflicting sandbox visit ID rejected'
);

$secondSandbox = $service->reserve(
    'TEST-FACILITY',
    'TEST-SANDBOX-AUTH-002',
    1202,
    10
);

$secondSandboxId = (int)$secondSandbox['id'];

check(
    $service->markSending($secondSandboxId),
    'Second sandbox reservation enters sending'
);

$duplicateRejected = false;

try {
    $service->confirmSandbox(
        $secondSandboxId,
        $verifiedSandbox,
        $sandboxDetails
    );
} catch (Throwable) {
    $duplicateRejected = true;
}

check(
    $duplicateRejected,
    'Duplicate external visit ID rejected'
);

$secondStatus = $pdo->prepare(
    "SELECT status FROM eden_care_visit_requests WHERE id = ?"
);
$secondStatus->execute([$secondSandboxId]);

check(
    $secondStatus->fetchColumn() === 'sending',
    'Failed duplicate confirmation rolled back'
);

$wrongMemberRejected = false;

try {
    $wrong = $verifiedSandbox;
    $wrong['member_number'] = 'OTHER-MEMBER';

    $service->confirmSandbox(
        $secondSandboxId,
        $wrong,
        $sandboxDetails
    );
} catch (Throwable) {
    $wrongMemberRejected = true;
}

check(
    $wrongMemberRejected,
    'Sandbox member mismatch rejected'
);

echo "\n===== INVALID CONFIRMATION TESTS =====\n";

$third = $service->reserve(
    'TEST-FACILITY',
    'TEST-AUTH-003',
    1003,
    10
);

$thirdId = (int) $third['id'];

$rejectedPremature = false;

try {
    $service->confirm(
        $thirdId,
        'TEST-GINJA-VISIT-003',
        ['member_number' => 'TEST-MEMBER-003'],
        201
    );
} catch (RuntimeException) {
    $rejectedPremature = true;
}

check(
    $rejectedPremature,
    'Reserved visit cannot be confirmed before sending'
);

check(
    $service->markSending($thirdId),
    'Third visit enters sending'
);

$rejectedHttpStatus = false;

try {
    $service->confirm(
        $thirdId,
        'TEST-GINJA-VISIT-003',
        ['member_number' => 'TEST-MEMBER-003'],
        500
    );
} catch (InvalidArgumentException) {
    $rejectedHttpStatus = true;
}

check(
    $rejectedHttpStatus,
    'HTTP 500 cannot confirm a visit'
);

$rejectedMissingCode = false;

try {
    $service->confirm(
        $thirdId,
        '',
        ['member_number' => 'TEST-MEMBER-003'],
        201
    );
} catch (InvalidArgumentException) {
    $rejectedMissingCode = true;
}

check(
    $rejectedMissingCode,
    'Missing Ginja visit code rejected'
);

$stillSending = $pdo->prepare(
    "SELECT status FROM eden_care_visit_requests WHERE id = ?"
);
$stillSending->execute([$thirdId]);

check(
    $stillSending->fetchColumn() === 'sending',
    'Invalid confirmations do not mark visit confirmed'
);

$service->markUncertain($thirdId);

echo "\nALL RESERVATION TESTS PASSED\n";

