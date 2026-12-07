<?php
/* =============================================================================
   /api/registry.php - clients registered from inside the FP module
   -----------------------------------------------------------------------------
   The FP counterpart of the NCD module's patient registration
   (hearts360/api/patients.php + screening.js "Register new patient").

   GET                      - the list for the "FP Registrations" page:
                              { stats: {...}, rows: [...] }
                              filters: q, status (Active|Discharged),
                                       days (1|7|30), from, to
   GET ?lookup=<number>     - "is this person already known?" Checks this table
                              AND the Medisoft register (patients / upid_patients)
                              by National ID, UPID, passport or other ID number.
                              { fp: {...}|null, medisoft: {...}|null }
   POST {...}               - register a client (validated again here; the form's
                              checks are only convenience). 201 + the new row.
                              409 {code: 'duplicate'|'medisoft_exists'} when the
                              person is already on file.

   The form is the FULL Medisoft registration (same required fields, same
   insurance rules - see api/_registry_link.php), so one POST writes the Medisoft
   patient, the UPID mapping, the FP register row, the FP enrolment and today's
   FP queue entry in a single transaction. The answer carries `patientId`,
   `queue` and `client` (what openConsultationFor() needs, for "Start
   consultation").
   Start consultation for an older row lives in api/registry-link.php.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_registry_schema.php';
require __DIR__ . '/_registry_link.php';

fp_registry_ensure(db());

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* ---- helpers --------------------------------------------------------------- */

function reg_age(?string $dob): ?int {
    if (!$dob || $dob === '0000-00-00') return null;
    $ts = strtotime($dob);
    if ($ts === false) return null;
    $years = (int)floor((time() - $ts) / 31557600);
    return ($years >= 0 && $years < 130) ? $years : null;
}

function reg_row(array $r): array {
    $address = array_filter(array_map(
        fn($k) => trim((string)($r[$k] ?? '')),
        ['village', 'cell', 'sector', 'district']
    ), fn($v) => $v !== '');
    return [
        'id'           => (int)$r['id'],
        'clientCode'   => $r['client_code'],
        'name'         => $r['full_name'],
        'sex'          => $r['sex'],
        'dob'          => $r['date_of_birth'],
        'age'          => reg_age($r['date_of_birth']),
        'phone'        => $r['phone'] ?: null,
        'docType'      => $r['doc_type'],
        'nationalId'   => $r['national_id'] ?: null,
        'passportNo'   => $r['passport_no'] ?: null,
        'otherId'      => $r['other_id'] ?: null,
        'upid'         => $r['upid'] ?: null,
        'upidTemporary'=> (bool)$r['upid_temporary'],
        'nationality'  => $r['nationality'] ?: null,
        'country'      => $r['country_of_residence'] ?: null,
        'province'     => $r['province'] ?: null,
        'district'     => $r['district'] ?: null,
        'sector'       => $r['sector'] ?: null,
        'cell'         => $r['cell'] ?: null,
        'village'      => $r['village'] ?: null,
        'address'      => $address ? implode(', ', $address) : null,
        'enrolled'     => $r['enrolled_date'],
        'status'       => $r['status'],
        'registeredBy' => $r['registered_by_name'] ?: null,
        'createdAt'    => $r['created_at'],
        /* Medisoft link: linked = a Medisoft patient exists for this client
           (always true for rows registered with the full form; older rows may
           be unlinked, or linked with placeholder insurance - profileComplete
           false - and are left as they are). */
        'patientId'       => !empty($r['patient_id']) ? (int)$r['patient_id'] : null,
        'linked'          => !empty($r['patient_id']),
        'profileComplete' => (int)($r['profile_complete'] ?? 0) === 1,
        'insurance'       => $r['insurance'] ?? null,
        'insuranceNumber' => $r['insurance_number'] ?? null,
        /* the client's FP method once a consultation has been completed (fp_enrollments) */
        'method'          => !empty($r['fp_method']) ? $r['fp_method'] : null,
        'methodLabel'     => !empty($r['fp_method_label']) ? $r['fp_method_label'] : null,
        /* patients.client_id of the linked Medisoft patient (null when the patient has none) */
        'patientClientId' => (isset($r['patient_client_id']) && trim((string)$r['patient_client_id']) !== '' && (string)$r['patient_client_id'] !== '0')
                                ? (string)$r['patient_client_id'] : null,
    ];
}

/** 409 with a machine-readable code, so the form can explain instead of just failing. */
function reg_conflict(string $message, string $code, array $extra = []): never {
    http_response_code(409);
    echo json_encode(array_merge(['ok' => false, 'error' => $message, 'code' => $code], $extra),
        JSON_UNESCAPED_UNICODE);
    exit;
}

function reg_find_fp(string $number): ?array {
    $st = db()->prepare(
        "SELECT * FROM fp_registry_clients
         WHERE national_id = ? OR passport_no = ? OR other_id = ?
            OR (upid = ? AND upid_temporary = 0)
         ORDER BY id LIMIT 1");
    $st->execute([$number, $number, $number, $number]);
    $r = $st->fetch();
    return $r ?: null;
}

/** The same person in the host (Medisoft) register, by ID document number or UPID. */
function reg_find_medisoft(string $number): ?array {
    try {
        $st = db()->prepare(
            "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age,
                    p.sex AS raw_sex, p.tel, up.upid,
                    (SELECT e.enrolled_date FROM fp_enrollments e WHERE e.patient_id = p.patient_id LIMIT 1) AS fp_enrolled
             FROM patients p
             LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
             WHERE p.nida = ? OR up.document_number = ? OR up.upid = ?
             ORDER BY p.patient_id LIMIT 1");
        $st->execute([$number, $number, $number]);
        $r = $st->fetch();
    } catch (Throwable $e) {
        return null;   /* a host-schema difference must not block registration */
    }
    if (!$r) return null;
    return [
        'patientId' => (int)$r['patient_id'],
        'name'      => patient_name($r),
        'sex'       => map_sex($r['raw_sex']),
        'age'       => age_int($r['raw_age']),
        'phone'     => $r['tel'] ?: null,
        'upid'      => $r['upid'] ?: null,
        'inFp'      => !empty($r['fp_enrolled']),
    ];
}

function reg_str(array $b, string $k, int $max): ?string {
    $v = trim((string)($b[$k] ?? ''));
    if ($v === '') return null;
    return mb_substr(preg_replace('/\s+/u', ' ', $v), 0, $max);
}

/* =============================================================================
   GET
   ============================================================================= */
if ($method === 'GET') {

    /* ---- lookup ---------------------------------------------------------- */
    if (isset($_GET['lookup'])) {
        $n = trim((string)$_GET['lookup']);
        if ($n === '') json_error('lookup value required', 422);
        $fp = reg_find_fp($n);
        json_ok([
            'fp'       => $fp ? reg_row($fp) : null,
            'medisoft' => reg_find_medisoft($n),
        ]);
    }

    /* ---- list + stats ---------------------------------------------------- */
    $where = []; $args = [];
    if (!empty($_GET['q'])) {
        $like = '%' . $_GET['q'] . '%';
        $where[] = "(full_name LIKE ? OR phone LIKE ? OR client_code LIKE ? OR upid LIKE ?
                     OR national_id LIKE ? OR passport_no LIKE ? OR other_id LIKE ?)";
        array_push($args, $like, $like, $like, $like, $like, $like, $like);
    }
    if (!empty($_GET['status']) && in_array($_GET['status'], ['Active', 'Discharged'], true)) {
        $where[] = 'status = ?'; $args[] = $_GET['status'];
    }
    if (!empty($_GET['days']) && ctype_digit((string)$_GET['days'])) {
        $where[] = 'enrolled_date >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
        $args[] = max(0, (int)$_GET['days'] - 1);
    }
    if (!empty($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'])) { $where[] = 'enrolled_date >= ?'; $args[] = $_GET['from']; }
    if (!empty($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']))   { $where[] = 'enrolled_date <= ?'; $args[] = $_GET['to']; }

    /* patients.client_id is the Medisoft client code. Not every install has the column,
       so it is only selected when it exists. The lookup is a subquery so the unqualified
       column names in $where keep meaning fp_registry_clients. */
    $hasClientCol = false;
    try {
        $hasClientCol = (int)db()->query("SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients' AND COLUMN_NAME = 'client_id'")->fetchColumn() > 0;
    } catch (Throwable $e) { $hasClientCol = false; }
    $clientColSql = $hasClientCol
        ? ', (SELECT p.client_id FROM patients p WHERE p.patient_id = fp_registry_clients.patient_id LIMIT 1) AS patient_client_id'
        : '';
    $methodSql = ', (SELECT e.current_method FROM fp_enrollments e WHERE e.patient_id = fp_registry_clients.patient_id LIMIT 1) AS fp_method'
               . ', (SELECT e.current_method_label FROM fp_enrollments e WHERE e.patient_id = fp_registry_clients.patient_id LIMIT 1) AS fp_method_label';
    $sql = 'SELECT fp_registry_clients.*' . $clientColSql . $methodSql . ' FROM fp_registry_clients'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY enrolled_date DESC, id DESC LIMIT 1000';
    $st = db()->prepare($sql);
    $st->execute($args);
    $rows = array_map('reg_row', $st->fetchAll());

    /* Stats describe the whole register, not the filtered page, so the cards
       keep their meaning while a filter is applied. */
    $s = db()->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(enrolled_date = CURDATE()), 0) AS today,
                COALESCE(SUM(enrolled_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')), 0) AS this_month,
                COALESCE(SUM(sex = 'Female'), 0) AS female,
                COALESCE(SUM(sex = 'Male'), 0) AS male,
                COALESCE(SUM(status = 'Active'), 0) AS active,
                COALESCE(SUM(status = 'Discharged'), 0) AS discharged,
                COALESCE(SUM(patient_id IS NULL), 0) AS unlinked,
                COALESCE(SUM(patient_id IS NOT NULL AND profile_complete = 0), 0) AS incomplete
         FROM fp_registry_clients")->fetch();
    json_ok(['stats' => array_map('intval', $s), 'rows' => $rows]);
}

/* =============================================================================
   POST - register (Medisoft patient + FP register + FP enrolment + today's queue)
   ============================================================================= */
if ($method === 'POST') {
    $b = request_body();
    $pdo = db();

    /* ---- insurance first: it decides which other fields are required ---------- */
    $insurance = reg_str($b, 'insurance', 40);
    if (!$insurance) json_error('Select the insurance.', 422);
    $known = fp_insurance_names($pdo);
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
    if (!in_array($pct, fp_insurance_percentages($insurance), true)) {
        json_error($isMusa ? 'That category is not available for MUSA.' : 'That percentage is not available for this insurance.', 422);
    }
    $insurancePatientId = fp_insurance_patient_id($pdo, $insurance, $pct);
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

    $country     = reg_str($b, 'country_of_residence', 80);
    $nationality = reg_str($b, 'nationality', 80);
    if (!$country)     json_error('Country of residence is required.', 422);
    if (!$nationality) json_error('Nationality is required.', 422);
    $district = reg_str($b, 'district', 80);
    $sector   = reg_str($b, 'sector', 80);
    $cell     = reg_str($b, 'cell', 80);
    if (!$district) json_error('District is required.', 422);
    if (!$sector)   json_error('Sector is required.', 422);
    if (!$cell)     json_error('Cell is required.', 422);
    $village  = reg_str($b, 'village', 80);

    $idOrNull = fn($k) => (isset($b[$k]) && ctype_digit((string)$b[$k]) && (int)$b[$k] > 0) ? (int)$b[$k] : null;
    /* Medisoft stores the address as unit ids (patients.district ... village are NOT NULL ints) */
    foreach (['district_id' => 'District', 'sector_id' => 'Sector', 'cell_id' => 'Cell'] as $k => $label) {
        if (!$idOrNull($k)) json_error($label . ' must be picked from the list.', 422);
    }

    /* ---- already on file? --------------------------------------------------
       This register first, then the host register. A temporary placeholder UPID
       is never a reason to refuse. An older FP row that never reached Medisoft
       (patient_id NULL) is not a duplicate: it is completed by this registration. */
    $keys = array_values(array_filter([$nid ?: null, $passport, $other, $upidTemp ? null : $upid]));
    $adoptId = null;
    foreach ($keys as $k) {
        $dupe = reg_find_fp($k);
        if (!$dupe) continue;
        if (empty($dupe['patient_id']) && ($adoptId === null || $adoptId === (int)$dupe['id'])) { $adoptId = (int)$dupe['id']; continue; }
        reg_conflict('This client is already registered in the FP register.', 'duplicate',
            ['existing' => reg_row($dupe)]);
    }
    foreach ($keys as $k) {
        $host = reg_find_medisoft($k);
        if ($host) {
            reg_conflict('This person is already in the Medisoft register - enroll them from the search instead of registering again.',
                'medisoft_exists', ['existing' => $host]);
        }
    }

    $data = [
        'full_name' => $fullName, 'given_name' => $givenName, 'family_name' => $familyName,
        'sex' => $sex, 'date_of_birth' => $dob, 'phone' => $phone,
        'doc_type' => $docType, 'national_id' => $nid ?: null, 'passport_no' => $passport, 'other_id' => $other,
        'upid' => $upid, 'upid_temporary' => $upidTemp,
        'country_of_residence' => $country, 'nationality' => $nationality,
        'province' => reg_str($b, 'province', 80), 'district' => $district, 'sector' => $sector, 'cell' => $cell, 'village' => $village,
        'district_id' => $idOrNull('district_id'), 'sector_id' => $idOrNull('sector_id'),
        'cell_id' => $idOrNull('cell_id'), 'village_id' => $idOrNull('village_id'),
        'insurance' => $insurance, 'insurance_number' => $insNumber, 'insurance_patient_id' => $insurancePatientId,
        'department' => $department, 'famille' => $famille, 'chef' => $chef,
        'father_name' => reg_str($b, 'father_name', 100), 'prisoner' => 0,   /* the prisoner FLAG is a MUSA-only checkbox in Medisoft; not asked here */
    ];

    try {
        $res = fp_register_client($pdo, $data, current_provider_id(), current_provider_name(), $adoptId);
    } catch (FpDuplicateRegistration $e) {
        $dupe = $nid ? reg_find_fp($nid) : null;
        reg_conflict('This client is already registered in the FP register.', 'duplicate',
            $dupe ? ['existing' => reg_row($dupe)] : []);
    } catch (Throwable $e) {
        json_error('Could not register the client: ' . $e->getMessage(), 500);
    }

    $st = $pdo->prepare('SELECT * FROM fp_registry_clients WHERE id = ?');
    $st->execute([$res['regId']]);
    http_response_code(201);
    echo json_encode([
        'ok'        => true,
        'data'      => reg_row($st->fetch()),
        'patientId' => $res['patientId'],
        'queue'     => $res['queue'],
        'client'    => fp_client_payload($res['patientId'], $res['queue']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

json_error('Method not allowed', 405);
