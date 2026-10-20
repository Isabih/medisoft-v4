<?php
/* =============================================================================
   eye/api/_registry.php - register a client in Medisoft and put them in today's Eye-care queue
   -----------------------------------------------------------------------------
   Side-effect free library (functions only; it needs PDO handed in). Used by api/registry.php,
   api/queue.php and api/patients.php. Port of fp/api/_registry_link.php without the FP register
   and enrolment tables: Eye-care keeps no register of its own, Medisoft's patient register IS the register.

   WHAT ONE REGISTRATION WRITES, in a single transaction (all or nothing), exactly the rows
   reception's own registration writes (app/models/Patient.php + PatientController.php):
     1. patients        the Medisoft patient: real insurance, card number, department / zone,
                        chef of household (MUSA) and the full address (as unit ids)
     2. upid_patients   the UPID mapping (document type NID | UPI | TEMPID)
     3. clientts        today's Eye-care queue entry (service 3, next token)
   A failure in any step rolls everything back - no half-registered clients.

   Document types follow Medisoft's own registration (registration.js):
     National ID                -> upid_patients.document_type 'NID'
     passport/other + temp UPID -> 'TEMPID', nida = document_number = the temp UPID
     passport/other + real UPID -> 'UPI',    nida = document_number = the UPID

   Insurance rules mirror the registration form (registration.js):
     musa            category 1-3        needs identifier, chef, zone (Z/HZ/HD)
     rssb            15 %                needs identifier (card id), department
     mmi             15 %
     indigent        (stored as the 0 % row, as Patient::getInsuranceId does)
     prisoner        100 %               department = police station
     prive           0 %
     everything else 0,5,10,15,20,25,50,100 %
   ============================================================================= */

/** Title-case a name the way Medisoft's registration does (formatName). */
function eye_title(?string $v): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    return mb_convert_case(mb_strtolower($v, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Allowed percentages / categories per insurance, as the Medisoft form offers them.
 * @return int[]
 */
function eye_insurance_percentages(string $insurance): array
{
    switch (strtolower(trim($insurance))) {
        case 'musa':     return [1, 2, 3];
        case 'rssb':
        case 'mmi':      return [15];
        case 'indigent':
        case 'prisoner': return [100];
        case 'prive':    return [0];
        default:         return [0, 5, 10, 15, 20, 25, 50, 100];
    }
}

/** insurance_patients.id for an insurance name + percentage (category for MUSA) - port of Patient::getInsuranceId. */
function eye_insurance_patient_id(PDO $pdo, string $insurance, int $percentage): ?int
{
    $st = $pdo->prepare('SELECT id FROM insurances WHERE insurance = ?');
    $st->execute([$insurance]);
    $insuId = $st->fetchColumn();
    if (!$insuId) return null;

    $name = strtolower(trim($insurance));
    if ($name === 'musa') {
        $st = $pdo->prepare('SELECT id FROM insurance_patients WHERE categorie = ? AND insu_id = ? ORDER BY id LIMIT 1');
        $st->execute([$percentage, $insuId]);
    } elseif ($name === 'indigent') {
        $st = $pdo->prepare('SELECT id FROM insurance_patients WHERE percentage = 0 AND insu_id = ? ORDER BY id LIMIT 1');
        $st->execute([$insuId]);
    } else {
        $st = $pdo->prepare('SELECT id FROM insurance_patients WHERE percentage = ? AND insu_id = ? ORDER BY id LIMIT 1');
        $st->execute([$percentage, $insuId]);
    }
    $id = $st->fetchColumn();
    return $id ? (int)$id : null;
}

/** Names of the insurance schemes this Medisoft install has (what the form's dropdown lists). */
function eye_insurance_names(PDO $pdo): array
{
    try {
        return array_map('strval', $pdo->query('SELECT insurance FROM insurances ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/** The facility's FOSA id: Medisoft stores it in patients.section (hidden field of the registration form). */
function eye_facility_fosaid(PDO $pdo): int
{
    try {
        $v = $pdo->query('SELECT fosaid FROM address ORDER BY address_id LIMIT 1')->fetchColumn();
        return $v ? (int)$v : 1;
    } catch (Throwable $e) {
        return 1;
    }
}

/** Existing Medisoft patient for these identifying numbers (national id / document no / UPID), or null. */
function eye_find_patient(PDO $pdo, array $keys): ?array
{
    $keys = array_values(array_unique(array_filter(array_map(fn($k) => trim((string)$k), $keys), fn($k) => $k !== '')));
    if (!$keys) return null;
    $in = implode(',', array_fill(0, count($keys), '?'));
    $st = $pdo->prepare(
        "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age, p.sex AS raw_sex, p.tel,
                (SELECT up.upid FROM upid_patients up WHERE up.patient_id = p.patient_id LIMIT 1) AS upid
         FROM patients p
         LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
         WHERE p.nida IN ($in) OR up.document_number IN ($in) OR up.upid IN ($in)
         ORDER BY p.patient_id LIMIT 1");
    $st->execute(array_merge($keys, $keys, $keys));
    $r = $st->fetch();
    if (!$r) return null;
    return [
        'patientId' => (int)$r['patient_id'],
        'name'      => patient_name($r),
        'sex'       => map_sex($r['raw_sex']),
        'age'       => age_int($r['raw_age']),
        'phone'     => $r['tel'] ?: null,
        'upid'      => $r['upid'] ?: null,
    ];
}

/**
 * Put a client in the Eye-care queue of a day, the way Patient::insertService does:
 * an existing row of the day is reused (un-deleted when it was removed), otherwise the next token is taken.
 * @return array{queued:bool, already:bool, token:int}
 */
function eye_queue_today(PDO $pdo, int $patientId, ?int $userId, ?string $date = null): array
{
    $date = $date ?: date('Y-m-d');
    $st = $pdo->prepare(
        'SELECT mouvement_id, token, deleted FROM clientts
         WHERE client_id = ? AND service_id = ? AND `date` = ? ORDER BY mouvement_id DESC LIMIT 1');
    $st->execute([$patientId, EYE_SERVICE_ID, $date]);
    $row = $st->fetch();
    if ($row) {
        if ((int)$row['deleted'] === 1) {
            $pdo->prepare('UPDATE clientts SET deleted = 0, `time` = NOW() WHERE mouvement_id = ?')
                ->execute([(int)$row['mouvement_id']]);
            return ['queued' => true, 'already' => false, 'token' => (int)$row['token']];
        }
        return ['queued' => false, 'already' => true, 'token' => (int)$row['token']];
    }
    $st = $pdo->prepare('SELECT MAX(token) FROM clientts WHERE service_id = ? AND `date` = ?');
    $st->execute([EYE_SERVICE_ID, $date]);
    $token = ((int)$st->fetchColumn()) + 1;
    $pdo->prepare(
        'INSERT INTO clientts (client_id, service_id, token, `date`, `time`, user_id) VALUES (?,?,?,?,NOW(),?)')
        ->execute([$patientId, EYE_SERVICE_ID, $token, $date, $userId ?: 1]);
    return ['queued' => true, 'already' => false, 'token' => $token];
}

/**
 * Register one client in Medisoft and queue them for Eye-care today, in one transaction (see the file header).
 *
 * $c (already validated by api/registry.php):
 *   full_name given_name family_name sex('Female'|'Male') date_of_birth phone
 *   doc_type('nid'|'passport'|'other') national_id upid upid_temporary
 *   district_id sector_id cell_id village_id insurance_number insurance_patient_id
 *   department famille chef father_name prisoner
 *
 * @return array{patientId:int, upid:string, queue:array}
 * @throws RuntimeException anything that went wrong (everything rolled back)
 */
function eye_register_client(PDO $pdo, array $c, ?int $userId): array
{
    $pdo->beginTransaction();
    try {
        $given  = eye_title($c['given_name'] ?? '')  ?? '';
        $family = eye_title($c['family_name'] ?? '') ?? '';
        $bene   = eye_title(trim($given . ' ' . $family)) ?: eye_title($c['full_name']);

        $isNid = ($c['doc_type'] === 'nid');
        $upid  = (string)$c['upid'];
        if ($isNid) {
            $nida = (string)$c['national_id'];
            $upDocType = 'NID';
        } else {
            $nida = $upid;                                     /* Medisoft keeps the (temp) UPID in nida */
            $upDocType = !empty($c['upid_temporary']) ? 'TEMPID' : 'UPI';
        }

        /* 1. the Medisoft patient */
        $pdo->prepare(
            "INSERT INTO patients
               (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id,
                department_aff, family_name, given_name, beneficiary, chef,
                marital_status, father_name, mother_name, spouse_name,
                age, sex, tel, num_affiliation, serie, adherent, disability, prisoner,
                created_at, updated_at)
             VALUES (?,?,?,?,?,?,?,?,?, ?,?,?,?,?, NULL,?,NULL,NULL, ?,?,?,NULL,NULL,NULL,0,?, NOW(),NOW())")
            ->execute([
                (int)($c['district_id'] ?? 0), eye_facility_fosaid($pdo), (int)($c['sector_id'] ?? 0),
                (int)($c['cell_id'] ?? 0), (int)($c['village_id'] ?? 0),
                $nida, $c['famille'] ?: null, $c['insurance_number'], (int)$c['insurance_patient_id'],
                $c['department'] ?: 'Z', $family, $given, $bene, eye_title($c['chef'] ?? null),
                eye_title($c['father_name'] ?? null),
                $c['date_of_birth'], $c['sex'] === 'Male' ? 1 : 2, $c['phone'],
                !empty($c['prisoner']) ? 1 : 0,
            ]);
        $pid = (int)$pdo->lastInsertId();
        if ($pid <= 0) throw new RuntimeException('Could not create the Medisoft patient.');

        /* 2. UPID mapping (same row Patient::insertPatient writes) */
        $pdo->prepare(
            'INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status)
             VALUES (?,?,?,?,?,1)')
            ->execute([$upid, $upDocType, $nida, $pid, $pid]);

        /* 3. today's Eye-care queue */
        $queue = eye_queue_today($pdo, $pid, $userId);

        $pdo->commit();
        return ['patientId' => $pid, 'upid' => $upid, 'queue' => $queue];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof RuntimeException) throw $e;
        throw new RuntimeException($e->getMessage(), 0, $e);
    }
}

/** A queue row the screens can open straight away (same shape as a worklist row, minus the eye record). */
function eye_client_payload(PDO $pdo, int $patientId, ?array $queue = null): array
{
    $st = $pdo->prepare(
        "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age,
                p.sex AS raw_sex, p.tel,
                (SELECT up.upid FROM upid_patients up WHERE up.patient_id = p.patient_id LIMIT 1) AS upid,
                (SELECT c.visits FROM clientts c
                  WHERE c.client_id = p.patient_id AND c.service_id = ? AND c.`date` = CURDATE() AND (c.deleted IS NULL OR c.deleted = 0)
                  ORDER BY c.mouvement_id DESC LIMIT 1) AS visit_code
         FROM patients p WHERE p.patient_id = ?");
    $st->execute([EYE_SERVICE_ID, $patientId]);
    $p = $st->fetch();
    if (!$p) json_error('The Medisoft patient no longer exists.', 404);
    return [
        'patientId' => (int)$p['patient_id'],
        'upid'      => $p['upid'] ?: ('PID-' . $p['patient_id']),
        'name'      => patient_name($p),
        'age'       => age_int($p['raw_age']),
        'sex'       => map_sex($p['raw_sex']),
        'contact'   => $p['tel'] ?: null,
        'visitCode' => $p['visit_code'] ?: null,
        'queue'     => $queue,
    ];
}
