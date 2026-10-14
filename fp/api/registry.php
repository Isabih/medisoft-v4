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

   Writes only fp_registry_clients. The host register is read, never written.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_registry_schema.php';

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

    $sql = 'SELECT * FROM fp_registry_clients'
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
                COALESCE(SUM(status = 'Discharged'), 0) AS discharged
         FROM fp_registry_clients")->fetch();
    json_ok(['stats' => array_map('intval', $s), 'rows' => $rows]);
}

/* =============================================================================
   POST - register
   ============================================================================= */
if ($method === 'POST') {
    $b = request_body();

    $fullName = reg_str($b, 'full_name', 200);
    if (!$fullName) json_error('Full name is required.', 422);

    $sex = (string)($b['sex'] ?? '');
    if (!in_array($sex, ['Female', 'Male'], true)) json_error('Select the sex.', 422);

    $dob = (string)($b['date_of_birth'] ?? '');
    $dobTs = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) ? strtotime($dob) : false;
    if ($dobTs === false || date('Y-m-d', $dobTs) !== $dob) json_error('A valid date of birth is required.', 422);
    if ($dob > date('Y-m-d')) json_error('Date of birth cannot be in the future.', 422);
    if ($dob < '1900-01-01') json_error('Date of birth is not plausible.', 422);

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

    $phone = reg_str($b, 'phone', 30);

    /* ---- already on file? --------------------------------------------------
       Same order as the NCD form: this register first, then the host register.
       A temporary placeholder UPID is never a reason to refuse. */
    $keys = array_values(array_filter([$nid ?: null, $passport, $other, $upidTemp ? null : $upid]));
    foreach ($keys as $k) {
        $dupe = reg_find_fp($k);
        if ($dupe) {
            reg_conflict('This client is already registered in the FP register.', 'duplicate',
                ['existing' => reg_row($dupe)]);
        }
    }
    foreach ($keys as $k) {
        $host = reg_find_medisoft($k);
        if ($host) {
            reg_conflict('This person is already in the Medisoft register - enroll them from the search instead of registering again.',
                'medisoft_exists', ['existing' => $host]);
        }
    }

    $idOrNull = fn($k) => (isset($b[$k]) && ctype_digit((string)$b[$k]) && (int)$b[$k] > 0) ? (int)$b[$k] : null;

    $sql = "INSERT INTO fp_registry_clients
              (client_code, full_name, sex, date_of_birth, phone, doc_type, national_id, passport_no, other_id,
               upid, upid_temporary, country_of_residence, nationality, province, district, sector, cell, village,
               district_id, sector_id, cell_id, village_id, enrolled_date, status, registered_by, registered_by_name)
            VALUES (?,?,?,?,?,?,?,?,?, ?,?,?,?,?,?,?,?,?, ?,?,?,?,CURDATE(),'Active',?,?)";
    $params = fn(string $code) => [
        $code, $fullName, $sex, $dob, $phone, $docType, $nid ?: null, $passport, $other,
        $upid, $upidTemp, $country, $nationality, reg_str($b, 'province', 80), $district, $sector, $cell, $village,
        $idOrNull('district_id'), $idOrNull('sector_id'), $idOrNull('cell_id'), $idOrNull('village_id'),
        current_provider_id(), current_provider_name(),
    ];

    $id = null;
    for ($try = 0; $try < 6 && $id === null; $try++) {
        $code = 'FP' . ($sex === 'Female' ? 'F' : 'M') . random_int(100000, 999999);
        try {
            db()->prepare($sql)->execute($params($code));
            $id = (int)db()->lastInsertId();
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            /* 23000 = unique violation: either the code (retry with a new one)
               or the National ID (someone registered it a moment ago). */
            if ($nid) {
                $dupe = reg_find_fp($nid);
                if ($dupe) reg_conflict('This client is already registered in the FP register.', 'duplicate',
                    ['existing' => reg_row($dupe)]);
            }
        }
    }
    if ($id === null) json_error('Could not allocate a client code. Try again.', 500);

    $st = db()->prepare('SELECT * FROM fp_registry_clients WHERE id = ?');
    $st->execute([$id]);
    http_response_code(201);
    echo json_encode(['ok' => true, 'data' => reg_row($st->fetch())], JSON_UNESCAPED_UNICODE);
    exit;
}

json_error('Method not allowed', 405);
