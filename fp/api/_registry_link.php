<?php
/* =============================================================================
   fp/api/_registry_link.php - register an FP client in Medisoft AND in FP
   -----------------------------------------------------------------------------
   Side-effect free library (functions only; it needs PDO handed in). Used by
   api/registry.php (the registration itself) and api/registry-link.php (Start
   consultation).

   WHAT ONE REGISTRATION WRITES, in a single transaction (all or nothing):
     1. patients          the Medisoft patient, exactly the way reception does it
                          (app/models/Patient.php + PatientController.php): real
                          insurance, card number, department / zone, chef of
                          household (MUSA) and the full address
     2. upid_patients     the UPID mapping (document type NID | UPI | TEMPID)
     3. fp_registry_clients  the FP register row, with patient_id
     4. fp_enrollments    the FP enrolment (what api/clients.php POST writes)
     5. clientts          today's FP queue entry (service 4, next token)
   A failure in any step rolls everything back - no half-registered clients.

   Document types follow Medisoft's own registration (registration.js):
     National ID               -> upid_patients.document_type 'NID'
     passport/other + temp UPID-> 'TEMPID', nida = document_number = the temp UPID
     passport/other + real UPID-> 'UPI',    nida = document_number = the UPID

   Insurance rules mirror the registration form (registration.js):
     musa            category 1-3        needs identifier, chef, zone (Z/HZ/HD)
     rssb            15 %                needs identifier (card id), department
     mmi             15 %
     indigent        (stored as the 0 % row, as Patient::getInsuranceId does)
     prisoner        100 %               department = police station
     prive           0 %
     everything else 0,5,10,15,20,25,50,100 %
   ============================================================================= */

/** A registration for this person already exists (race between the check and the insert). */
class FpDuplicateRegistration extends RuntimeException {}

/** Title-case a name the way Medisoft's registration does (formatName). */
function fp_link_title(?string $v): ?string
{
    $v = trim((string)$v);
    if ($v === '') return null;
    return mb_convert_case(mb_strtolower($v, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Allowed percentages / categories per insurance, as the Medisoft form offers
 * them. Names are compared lower-case.
 * @return int[]
 */
function fp_insurance_percentages(string $insurance): array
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

/**
 * insurance_patients.id for an insurance name + percentage (category for MUSA)
 * - port of Patient::getInsuranceId. Null when the scheme / row does not exist.
 */
function fp_insurance_patient_id(PDO $pdo, string $insurance, int $percentage): ?int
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
function fp_insurance_names(PDO $pdo): array
{
    try {
        return array_map('strval', $pdo->query('SELECT insurance FROM insurances ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        return [];
    }
}

/** The facility's FOSA id: Medisoft stores it in patients.section (hidden field of the registration form). */
function fp_facility_fosaid(PDO $pdo): int
{
    try {
        $v = $pdo->query('SELECT fosaid FROM address ORDER BY address_id LIMIT 1')->fetchColumn();
        return $v ? (int)$v : 1;
    } catch (Throwable $e) {
        return 1;
    }
}

/** Existing Medisoft patient for these identifying numbers (national id / document no / UPID), or null. */
function fp_link_find_patient(PDO $pdo, array $r): ?int
{
    $keys = [];
    foreach (['national_id', 'passport_no', 'other_id', 'upid'] as $k) {
        $v = trim((string)($r[$k] ?? ''));
        if ($v !== '') $keys[$v] = true;
    }
    $keys = array_keys($keys);
    if (!$keys) return null;
    $in = implode(',', array_fill(0, count($keys), '?'));
    $st = $pdo->prepare(
        "SELECT p.patient_id
         FROM patients p
         LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
         WHERE p.nida IN ($in) OR up.document_number IN ($in) OR up.upid IN ($in)
         ORDER BY p.patient_id LIMIT 1");
    $st->execute(array_merge($keys, $keys, $keys));
    $id = $st->fetchColumn();
    return $id ? (int)$id : null;
}

/** Add today's PF queue entry (clientts) the way Patient::insertService does. */
function fp_link_queue_today(PDO $pdo, int $patientId, int $serviceId, ?int $userId, ?string $date = null): array
{
    $date = $date ?: date('Y-m-d');
    $st = $pdo->prepare(
        'SELECT mouvement_id, token, deleted FROM clientts
         WHERE client_id = ? AND service_id = ? AND date = ? ORDER BY mouvement_id DESC LIMIT 1');
    $st->execute([$patientId, $serviceId, $date]);
    $row = $st->fetch();
    if ($row) {
        if ((int)$row['deleted'] === 1) {
            $pdo->prepare('UPDATE clientts SET deleted = 0, time = NOW() WHERE mouvement_id = ?')
                ->execute([(int)$row['mouvement_id']]);
            return ['queued' => true, 'already' => false, 'token' => (int)$row['token']];
        }
        return ['queued' => false, 'already' => true, 'token' => (int)$row['token']];
    }
    $st = $pdo->prepare('SELECT MAX(token) FROM clientts WHERE service_id = ? AND date = ?');
    $st->execute([$serviceId, $date]);
    $token = ((int)$st->fetchColumn()) + 1;
    $pdo->prepare(
        'INSERT INTO clientts (client_id, service_id, token, date, time, user_id) VALUES (?,?,?,?,NOW(),?)')
        ->execute([$patientId, $serviceId, $token, $date, $userId ?: 1]);
    return ['queued' => true, 'already' => false, 'token' => $token];
}

/**
 * Register one client everywhere, in one transaction (see the file header).
 *
 * $c (already validated by api/registry.php):
 *   full_name given_name family_name sex('Female'|'Male') date_of_birth phone
 *   doc_type('nid'|'passport'|'other') national_id passport_no other_id
 *   upid upid_temporary country_of_residence nationality province
 *   district sector cell village (names)  district_id sector_id cell_id village_id
 *   insurance insurance_number insurance_patient_id department famille chef
 *   father_name prisoner
 * $adoptId: id of an UNLINKED fp_registry_clients row (an older registration
 *   that never reached Medisoft) to complete instead of inserting a new row.
 *
 * @return array{regId:int, clientCode:string, patientId:int, upid:?string, queue:array}
 * @throws FpDuplicateRegistration the National ID is already registered
 * @throws RuntimeException        anything else (everything rolled back)
 */
function fp_register_client(PDO $pdo, array $c, ?int $userId, ?string $userName, ?int $adoptId = null): array
{
    $pdo->beginTransaction();
    try {
        $given  = fp_link_title($c['given_name'] ?? '')  ?? '';
        $family = fp_link_title($c['family_name'] ?? '') ?? '';
        $bene   = fp_link_title(trim($given . ' ' . $family)) ?: fp_link_title($c['full_name']);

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
                (int)($c['district_id'] ?? 0), fp_facility_fosaid($pdo), (int)($c['sector_id'] ?? 0),
                (int)($c['cell_id'] ?? 0), (int)($c['village_id'] ?? 0),
                $nida, $c['famille'] ?: null, $c['insurance_number'], (int)$c['insurance_patient_id'],
                $c['department'] ?: 'Z', $family, $given, $bene, fp_link_title($c['chef'] ?? null),
                fp_link_title($c['father_name'] ?? null),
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

        /* 3. the FP register row */
        $vals = [
            $bene, $given !== '' ? $given : $c['given_name'], $family !== '' ? $family : $c['family_name'], $c['sex'], $c['date_of_birth'], $c['phone'],
            $c['doc_type'], $c['national_id'] ?: null, $c['passport_no'], $c['other_id'],
            $upid, !empty($c['upid_temporary']) ? 1 : 0, $c['country_of_residence'], $c['nationality'],
            $c['province'], $c['district'], $c['sector'], $c['cell'], $c['village'],
            $c['district_id'], $c['sector_id'], $c['cell_id'], $c['village_id'],
            $c['insurance'], $c['insurance_number'],
        ];
        $regId = null; $code = null;
        if ($adoptId) {
            $st = $pdo->prepare('SELECT client_code FROM fp_registry_clients WHERE id = ? AND patient_id IS NULL FOR UPDATE');
            $st->execute([$adoptId]);
            $code = $st->fetchColumn();
            if ($code === false) throw new RuntimeException('That registration was linked in the meantime.');
            try {
                $pdo->prepare(
                    "UPDATE fp_registry_clients SET
                        full_name=?, given_name=?, family_name=?, sex=?, date_of_birth=?, phone=?,
                        doc_type=?, national_id=?, passport_no=?, other_id=?,
                        upid=?, upid_temporary=?, country_of_residence=?, nationality=?,
                        province=?, district=?, sector=?, cell=?, village=?,
                        district_id=?, sector_id=?, cell_id=?, village_id=?,
                        insurance=?, insurance_number=?,
                        patient_id=?, linked_at=NOW(), linked_by=?,
                        profile_complete=1, profile_completed_at=NOW(), profile_completed_by=?
                      WHERE id = ?")
                    ->execute(array_merge($vals, [$pid, $userId, $userId, $adoptId]));
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') throw new FpDuplicateRegistration('Already registered.');
                throw $e;
            }
            $regId = $adoptId;
        } else {
            $sql = "INSERT INTO fp_registry_clients
                      (client_code, full_name, given_name, family_name, sex, date_of_birth, phone,
                       doc_type, national_id, passport_no, other_id,
                       upid, upid_temporary, country_of_residence, nationality,
                       province, district, sector, cell, village,
                       district_id, sector_id, cell_id, village_id,
                       insurance, insurance_number,
                       enrolled_date, status, registered_by, registered_by_name,
                       patient_id, linked_at, linked_by,
                       profile_complete, profile_completed_at, profile_completed_by)
                    VALUES (?,?,?,?,?,?,?, ?,?,?,?, ?,?,?,?, ?,?,?,?,?, ?,?,?,?, ?,?,
                            CURDATE(),'Active',?,?, ?,NOW(),?, 1,NOW(),?)";
            for ($try = 0; $try < 6 && $regId === null; $try++) {
                $code = 'FP' . ($c['sex'] === 'Female' ? 'F' : 'M') . random_int(100000, 999999);
                try {
                    $pdo->prepare($sql)->execute(array_merge([$code], $vals, [$userId, $userName, $pid, $userId, $userId]));
                    $regId = (int)$pdo->lastInsertId();
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    /* unique violation: the client code (retry) or the National ID (a duplicate) */
                    $nidTaken = false;
                    if (!empty($c['national_id'])) {
                        $q = $pdo->prepare('SELECT 1 FROM fp_registry_clients WHERE national_id = ? LIMIT 1');
                        $q->execute([$c['national_id']]);
                        $nidTaken = (bool)$q->fetchColumn();
                    }
                    if ($nidTaken) throw new FpDuplicateRegistration('Already registered.');
                }
            }
            if ($regId === null) throw new RuntimeException('Could not allocate a client code. Try again.');
        }

        /* 4. FP enrolment (same row api/clients.php POST writes) */
        $pdo->prepare(
            "INSERT INTO fp_enrollments (patient_id, upid, status, enrolled_date)
             VALUES (?,?, 'Active', CURDATE())
             ON DUPLICATE KEY UPDATE
                status        = 'Active',
                enrolled_date = COALESCE(enrolled_date, CURDATE())")
            ->execute([$pid, $upid]);

        /* 5. today's FP queue */
        $queue = fp_link_queue_today($pdo, $pid, FP_SERVICE_ID, $userId);

        $pdo->commit();
        return ['regId' => $regId, 'clientCode' => (string)$code, 'patientId' => $pid, 'upid' => $upid, 'queue' => $queue];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof FpDuplicateRegistration || $e instanceof RuntimeException) throw $e;
        throw new RuntimeException($e->getMessage(), 0, $e);
    }
}

/** What the consultation screen needs to open this client (same shape as a worklist row). */
function fp_client_payload(int $patientId, ?array $queue = null): array
{
    $st = db()->prepare(
        "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary, p.age AS raw_age,
                p.sex AS raw_sex, p.tel,
                (SELECT up.upid FROM upid_patients up WHERE up.patient_id = p.patient_id LIMIT 1) AS upid,
                (SELECT c.visits FROM clientts c
                  WHERE c.client_id = p.patient_id AND c.service_id = ? AND c.date = CURDATE() AND c.deleted = 0
                  ORDER BY c.mouvement_id DESC LIMIT 1) AS visit_code
         FROM patients p WHERE p.patient_id = ?");
    $st->execute([FP_SERVICE_ID, $patientId]);
    $p = $st->fetch();
    if (!$p) json_error('The linked Medisoft patient no longer exists.', 404);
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
