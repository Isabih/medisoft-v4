<?php
/* =============================================================================
   /api/registry.php - register a client in Medisoft from inside the Eye-care module
   -----------------------------------------------------------------------------
   The Eye-care counterpart of fp/api/registry.php (the "Register new client" form), minus the
   FP register and enrolment: Eye-care keeps no register of its own.

   GET ?lookup=<number>   "is this person already known?" Checks the Medisoft register (patients /
                          upid_patients) by National ID, UPID, passport or other ID number.
                          { medisoft: {patientId, name, sex, age, phone, upid, inEye}|null }
   POST {...}             register a client (validated again here; the form's checks are only a
                          convenience). 201 + { patientId, queue, client }.
                          409 {code:'medisoft_exists', existing} when the person is already on file.

   The form is the FULL Medisoft registration (same required fields, same insurance rules - see
   api/_registry.php), so one POST writes the Medisoft patient, the UPID mapping and today's
   Eye-care queue entry in a single transaction. THIS ENDPOINT WRITES HOST TABLES (patients,
   upid_patients, clientts), exactly as reception's registration and the FP module do.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_registry.php';

eye_require_writer();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function reg_str(array $b, string $k, int $max): ?string {
    $v = trim((string)($b[$k] ?? ''));
    if ($v === '') return null;
    return mb_substr(preg_replace('/\s+/u', ' ', $v), 0, $max);
}

/** 409 with a machine-readable code, so the form can explain instead of just failing. */
function reg_conflict(string $message, string $code, array $extra = []): never {
    eye_discard_stray_output();
    http_response_code(409);
    echo json_encode(array_merge(['ok' => false, 'error' => $message, 'code' => $code], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

/** Already seen by Eye-care at some date? */
function reg_in_eye(PDO $pdo, int $patientId): bool {
    $st = $pdo->prepare('SELECT 1 FROM clientts WHERE client_id = ? AND service_id = ? AND (deleted IS NULL OR deleted = 0) LIMIT 1');
    $st->execute([$patientId, EYE_SERVICE_ID]);
    return (bool)$st->fetchColumn();
}

if ($method === 'GET') {
    $n = trim((string)($_GET['lookup'] ?? ''));
    if ($n === '') json_error('lookup value required', 422);
    $host = null;
    try { $host = eye_find_patient(db(), [$n]); } catch (Throwable $e) { $host = null; }   /* a host-schema difference must not block registration */
    if ($host) $host['inEye'] = reg_in_eye(db(), $host['patientId']);
    json_ok(['medisoft' => $host]);
}

if ($method !== 'POST') json_error('Method not allowed', 405);
require_json_write();
$b = request_body();
$pdo = db();

/* ---- insurance first: it decides which other fields are required ---------- */
$insurance = reg_str($b, 'insurance', 40);
if (!$insurance) json_error('Select the insurance.', 422);
$known = eye_insurance_names($pdo);
$match = null;
foreach ($known as $k) if (strcasecmp($k, $insurance) === 0) { $match = $k; break; }
if ($match === null) json_error('This insurance is not set up in Medisoft.', 422);
$insurance = $match;                       /* the spelling Medisoft stores */
$insName = strtolower($insurance);

$isMusa = $insName === 'musa';
$isRssb = $insName === 'rssb';
$isPrisoner = $insName === 'prisoner';

$pct = $b['percentage'] ?? null;
if ($pct === null || $pct === '' || !is_numeric($pct)) {
    json_error($isMusa ? 'Select the category.' : 'Select the percentage.', 422);
}
$pct = (int)$pct;
if (!in_array($pct, eye_insurance_percentages($insurance), true)) {
    json_error($isMusa ? 'That category is not available for MUSA.' : 'That percentage is not available for this insurance.', 422);
}
$insurancePatientId = eye_insurance_patient_id($pdo, $insurance, $pct);
if (!$insurancePatientId) json_error('That insurance / ' . ($isMusa ? 'category' : 'percentage') . ' is not set up in Medisoft.', 422);

$insNumber = reg_str($b, 'insurance_number', 80);
if (!$insNumber) json_error('Insurance / card number is required.', 422);

$identifier = reg_str($b, 'identifier', 50);
if (($isMusa || $isRssb) && !$identifier) {
    json_error($isMusa ? 'Head of household identifier is required.' : 'RSSB card ID is required.', 422);
}
$chef = null; $famille = null; $department = 'Z';
if ($isMusa) {
    $chef = reg_str($b, 'chef', 150);
    if (!$chef) json_error('Chef of household is required for MUSA.', 422);
    $zone = (string)($b['zone'] ?? 'Z');
    if ($zone === '') $zone = 'Z';
    if (!in_array($zone, ['Z', 'HZ', 'HD'], true)) json_error('Select the zone (Zone, Hors Zone or Hors District).', 422);
    $department = $zone;
    $f = preg_replace('/\D/', '', (string)($b['cbhi_nida'] ?? ''));   /* member NID, as Medisoft's `famille` */
    $famille = $f !== '' ? mb_substr($f, 0, 50) : null;
} elseif ($isRssb) {
    $department = reg_str($b, 'department', 80) ?: 'Z';
} elseif ($isPrisoner) {
    $station = reg_str($b, 'station', 80);
    if (!$station) json_error('Select the police station.', 422);
    $department = $station;
}

/* ---- the person ------------------------------------------------------------ */
$givenName  = reg_str($b, 'given_name', 150);
$familyName = reg_str($b, 'family_name', 150);
$fullName = reg_str($b, 'full_name', 200) ?: trim(($givenName ?? '') . ' ' . ($familyName ?? ''));
if (!$givenName)  json_error('Given name is required.', 422);
if (!$familyName) json_error('Family name is required.', 422);
if (!$fullName) json_error('Full name is required.', 422);

$sex = (string)($b['sex'] ?? '');
if (!in_array($sex, ['Female', 'Male'], true)) json_error('Select the sex.', 422);

$dob = (string)($b['date_of_birth'] ?? '');
$dobTs = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) ? strtotime($dob) : false;
if ($dobTs === false || date('Y-m-d', $dobTs) !== $dob) json_error('A valid date of birth is required.', 422);
if ($dob > date('Y-m-d')) json_error('Date of birth cannot be in the future.', 422);
if ($dob < '1900-01-01') json_error('Date of birth is not plausible.', 422);

$phone = reg_str($b, 'phone', 30);
if (!$phone) json_error('Phone number is required.', 422);

$docType = (string)($b['doc_type'] ?? 'nid');
if (!in_array($docType, ['nid', 'passport', 'other'], true)) json_error('Unknown ID document type.', 422);

$nid      = preg_replace('/\D/', '', (string)($b['national_id'] ?? ''));
$passport = reg_str($b, 'passport_no', 30);
$other    = reg_str($b, 'other_id', 60);
if ($docType === 'nid') {
    if (strlen($nid) !== 16) json_error('National ID must be 16 digits.', 422);
    $passport = null; $other = null;
} elseif ($docType === 'passport') {
    if (!$passport) json_error('Passport number is required.', 422);
    $nid = ''; $other = null;
} else {
    if (!$other) json_error('The other ID document number is required.', 422);
    $nid = ''; $passport = null;
}

$upid = reg_str($b, 'upid', 40);
if (!$upid) json_error('UPID is required.', 422);
$upidTemp = !empty($b['upid_temporary']) ? 1 : 0;

/* The address is stored as Medisoft unit ids (patients.district ... village are NOT NULL ints); the names are only for the pickers. */
$idOrNull = fn($k) => (isset($b[$k]) && ctype_digit((string)$b[$k]) && (int)$b[$k] > 0) ? (int)$b[$k] : null;
foreach (['district_id' => 'District', 'sector_id' => 'Sector', 'cell_id' => 'Cell'] as $k => $label) {
    if (!$idOrNull($k)) json_error($label . ' must be picked from the list.', 422);
}



/* ---- already in the Medisoft register? ------------------------------------
   A temporary placeholder UPID is never a reason to refuse. */
$keys = array_values(array_filter([$nid ?: null, $passport, $other, $upidTemp ? null : $upid]));
$host = $keys ? eye_find_patient($pdo, $keys) : null;
if ($host) {
    $host['inEye'] = reg_in_eye($pdo, $host['patientId']);
    reg_conflict('This person is already in the Medisoft register - use the search to open or queue them instead of registering again.',
        'medisoft_exists', ['existing' => $host]);
}

$data = [
    'full_name' => $fullName, 'given_name' => $givenName, 'family_name' => $familyName,
    'sex' => $sex, 'date_of_birth' => $dob, 'phone' => $phone,
    'doc_type' => $docType, 'national_id' => $nid ?: null,
    'upid' => $upid, 'upid_temporary' => $upidTemp,
    'district_id' => $idOrNull('district_id'), 'sector_id' => $idOrNull('sector_id'),
    'cell_id' => $idOrNull('cell_id'), 'village_id' => $idOrNull('village_id'),
    'insurance_number' => $insNumber, 'insurance_patient_id' => $insurancePatientId,
    'department' => $department, 'famille' => $famille, 'chef' => $chef,
    'father_name' => reg_str($b, 'father_name', 100), 'prisoner' => 0,   /* the prisoner FLAG is a MUSA-only checkbox in Medisoft; not asked here */
];

try {
    $res = eye_register_client($pdo, $data, current_provider_id());
} catch (Throwable $e) {
    error_log('[eye] register: ' . $e->getMessage());
    json_error('Could not register the client: nothing was saved.', 500, 'server');
}

eye_discard_stray_output();
http_response_code(201);
echo json_encode(['ok' => true, 'data' => [
    'patientId' => $res['patientId'],
    'queue'     => $res['queue'],
    'client'    => eye_client_payload($pdo, $res['patientId'], $res['queue']),
]], JSON_UNESCAPED_UNICODE);
