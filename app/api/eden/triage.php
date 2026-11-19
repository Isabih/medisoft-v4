<?php
declare(strict_types=1);
require_once __DIR__ . '/../../eden/Api.php';
require_once __DIR__ . '/../../eden/VisitRepository.php';
require_once __DIR__ . '/../../../link2.php';

Api::boot();

function tStr(array $a, string $k, int $max, string $label): string
{
    $v = trim((string) ($a[$k] ?? ''));
    if ($v === '' || strlen($v) > $max) {
        throw new InvalidArgumentException("$label is required (max $max characters).");
    }
    return $v;
}
function tNum(array $a, string $k, float $min, float $max, string $label, bool $int = false): int|float
{
    $v = $a[$k] ?? null;
    if (!is_numeric($v) || ($int && (float) (int) $v != (float) $v)) {
        throw new InvalidArgumentException("$label must be " . ($int ? 'a whole number.' : 'numeric.'));
    }
    if ($v < $min || $v > $max) {
        throw new InvalidArgumentException("$label must be between $min and $max.");
    }
    return $int ? (int) $v : (float) $v;
}
function tDate(array $a, string $k, string $label): string
{
    $v = tStr($a, $k, 80, $label);
    try { new DateTimeImmutable($v); } catch (Throwable) {
        throw new InvalidArgumentException("$label must be a valid ISO date and time.");
    }
    return $v;
}

function normalizeRecord(array $r): array
{
    $bp = $r['blood_pressure'] ?? null;
    if (!is_array($bp)) {
        throw new InvalidArgumentException('blood_pressure must be an object.');
    }
    $symptoms = $r['symptoms'] ?? null;
    if (!is_array($symptoms) || $symptoms === []) {
        throw new InvalidArgumentException('At least one symptom is required.');
    }

    $sym = [];
    foreach ($symptoms as $s) {
        if (!is_array($s)) {
            throw new InvalidArgumentException('Each symptom must be an object.');
        }
        $sym[] = [
            'name' => tStr($s, 'name', 150, 'Symptom name'),
            'icd_code' => tStr($s, 'icd_code', 40, 'Symptom ICD code'),
            'start_date' => tDate($s, 'start_date', 'Symptom start date'),
            'severity' => tStr($s, 'severity', 40, 'Symptom severity'),
        ];
    }

    return [
        'weight' => tNum($r, 'weight', 0.1, 500, 'Weight'),
        'height' => tNum($r, 'height', 1, 300, 'Height'),
        'blood_pressure' => [
            'systol' => tNum($bp, 'systol', 20, 300, 'Systolic pressure', true),
            'diastol' => tNum($bp, 'diastol', 10, 200, 'Diastolic pressure', true),
            'category' => tStr($bp, 'category', 80, 'Blood pressure category'),
        ],
        'body_temperature' => tNum($r, 'body_temperature', 20, 50, 'Body temperature'),
        'heart_rate' => tNum($r, 'heart_rate', 1, 300, 'Heart rate', true),
        'respiratory_rate' => tNum($r, 'respiratory_rate', 1, 150, 'Respiratory rate', true),
        'oxygen_saturation' => tNum($r, 'oxygen_saturation', 0, 100, 'Oxygen saturation'),
        'pain_score' => tNum($r, 'pain_score', 0, 10, 'Pain score', true),
        'priority_level' => tStr($r, 'priority_level', 40, 'Priority level'),
        'mode_of_arrival' => tStr($r, 'mode_of_arrival', 80, 'Mode of arrival'),
        'gender' => tStr($r, 'gender', 30, 'Gender'),
        'symptoms' => $sym,
        'triage_notes' => tStr($r, 'triage_notes', 3000, 'Triage notes'),
        'practitioner_notes' => tStr($r, 'practitioner_notes', 3000, 'Practitioner notes'),
        'triage_date' => tDate($r, 'triage_date', 'Triage date'),
    ];
}

try {
    $in = Api::body();
    $authCode = trim((string) ($in['auth_code'] ?? ''));
    if ($authCode === '') {
        Api::fail('auth_code is required.', 422);
    }

    // Only allow triage for visits started by this user.
    $db = (new Database())->connect();
    $own = $db->prepare('SELECT 1 FROM eden_care_visits WHERE auth_code = :a AND created_by = :u LIMIT 1');
    $own->execute([':a' => $authCode, ':u' => (int) $_SESSION['user_id']]);
    if (!$own->fetchColumn()) {
        Api::fail('No Eden Care visit found for this authorization.', 404);
    }

    $records = $in['triage'] ?? null;
    if (!is_array($records) || $records === [] || count($records) > 10) {
        Api::fail('triage must be an array of 1 to 10 records.', 422);
    }
    $clean = array_map(
        fn($r) => is_array($r) ? normalizeRecord($r) : throw new InvalidArgumentException('Each triage record must be an object.'),
        $records
    );

    $res = (new GinjaClient())->submitTriage($authCode, $clean);
    (new VisitRepository($db))->markTriageSubmitted($authCode);

    Api::ok([
        'message' => (string) ($res['message'] ?? 'Triage submitted successfully.'),
        'request_id' => $res['request_id'] ?? null,
    ]);
} catch (Throwable $e) {
    Api::handle($e);
}
