<?php
/* =============================================================================
   /api/noid.php - clients registered in the FP module WITHOUT an ID document
   -----------------------------------------------------------------------------
   "FP Registrations > Register new client" first asks whether the client has an
   ID. A client WITH an ID goes through the full registration (api/registry.php).
   A client WITHOUT one (minor, lost or never issued ID, undocumented...) is
   saved here, in their own table, with the reason and - for a minor - the
   guardian, so the person can be found again and linked to Medisoft/UPID later
   once a document exists.

   GET                 - { stats: {total, today}, rows: [...] }  filter: q
   POST {...}          - register one (validated here). 201 + the new row.
                         422 on a missing required field.
   ============================================================================= */
require __DIR__ . '/config.php';
require __DIR__ . '/_noid_schema.php';     /* the table definition (shared with migration 019) */
require __DIR__ . '/_registry_link.php';   /* queue + patient payload helpers shared with Start consultation */

function noid_age(?string $dob): ?int
{
    $ts = $dob ? strtotime($dob) : false;
    if ($ts === false) return null;
    $y = (int) floor((time() - $ts) / 31557600);
    return ($y >= 0 && $y < 130) ? $y : null;
}

function noid_row(array $r): array
{
    $addr = array_filter(array_map(fn($k) => trim((string) ($r[$k] ?? '')), ['village', 'cell', 'sector', 'district']), fn($v) => $v !== '');
    return [
        'id'            => (int) $r['id'],
        'clientCode'    => $r['client_code'],
        'name'          => $r['full_name'],
        'givenName'     => $r['given_name'],
        'familyName'    => $r['family_name'],
        'district'      => $r['district'],
        'sector'        => $r['sector'],
        'cell'          => $r['cell'],
        'village'       => $r['village'],
        'sex'           => $r['sex'],
        'dob'           => $r['date_of_birth'],
        'age'           => noid_age($r['date_of_birth']),
        'phone'         => $r['phone'] ?: null,
        'reason'        => $r['reason_no_id'],
        'method'        => $r['method'] ?? null,
        'guardianName'  => $r['guardian_name'] ?: null,
        'guardianPhone' => $r['guardian_phone'] ?: null,
        'address'       => implode(', ', $addr),
        'notes'         => $r['notes'] ?: null,
        'registered'    => $r['enrolled_date'],
        'status'        => $r['status'],
    ];
}

const NOID_REASONS = ['minor', 'lost', 'never_issued', 'foreigner', 'refused', 'other'];

$pdo = db();
fp_noid_ensure($pdo);   /* creates / upgrades the table on first use; migration 019 does the same */
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $q = trim((string) ($_GET['q'] ?? ''));
    $sql = 'SELECT * FROM fp_no_id_clients';
    $args = [];
    if ($q !== '') {
        $sql .= ' WHERE full_name LIKE ? OR phone LIKE ? OR client_code LIKE ? OR guardian_name LIKE ?';
        $args = array_fill(0, 4, '%' . $q . '%');
    }
    $sql .= ' ORDER BY id DESC LIMIT 500';
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $rows = array_map('noid_row', $st->fetchAll());
    $total = (int) $pdo->query('SELECT COUNT(*) FROM fp_no_id_clients')->fetchColumn();
    $today = (int) $pdo->query('SELECT COUNT(*) FROM fp_no_id_clients WHERE enrolled_date = CURDATE()')->fetchColumn();
    json_ok(['stats' => ['total' => $total, 'today' => $today], 'rows' => $rows]);
}

if ($method !== 'POST') json_error('Method not allowed', 405);

$b = request_body();
$s = fn(string $k, int $max) => mb_substr(trim((string) ($b[$k] ?? '')), 0, $max);
$action = (string) ($b['action'] ?? 'create');

/* Start consultation: the same rules as the other FP lists' button.
   A client without ID has no Medisoft patient yet, so the FIRST start creates one
   (patients + upid_patients with a temporary UPID, as Medisoft does for a client
   without a national ID), enrols the client in FP and links the two
   (fp_no_id_clients.patient_id). Every start then puts the client in today's FP
   queue (if not queued yet) and returns what openConsultationFor() needs. */
if ($action === 'start') {
    $id = (int) ($b['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM fp_no_id_clients WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) json_error('Client not found.', 404);
    if ($r['status'] === 'Discharged') json_error('This client is discharged. Reactivate the client first.', 409);

    $uid = current_provider_id();
    $pid = (int) ($r['patient_id'] ?? 0);
    if ($pid > 0) {
        $c = $pdo->prepare('SELECT 1 FROM patients WHERE patient_id = ?');
        $c->execute([$pid]);
        if (!$c->fetchColumn()) $pid = 0;
    }

    $pdo->beginTransaction();
    try {
        if ($pid <= 0) {
            $ipid = fp_insurance_patient_id($pdo, 'PRIVE', 0);
            if (!$ipid) throw new RuntimeException('The PRIVE insurance row is missing in this Medisoft.');

            /* ids of the address units, by name (0 when not chosen / not found) */
            $one = function (string $sql, array $a) use ($pdo): int {
                $q = $pdo->prepare($sql);
                $q->execute($a);
                return (int) $q->fetchColumn();
            };
            $dId = $r['district'] ? $one('SELECT district_id FROM districts_client WHERE district = ? LIMIT 1', [$r['district']]) : 0;
            $sId = ($r['sector'] && $dId) ? $one('SELECT sector_id FROM sectors_client WHERE sector = ? AND district_id = ? LIMIT 1', [$r['sector'], $dId]) : 0;
            $cId = ($r['cell'] && $sId) ? $one('SELECT cell_id FROM cells_client WHERE cell = ? AND sector_id = ? LIMIT 1', [$r['cell'], $sId]) : 0;
            $vId = ($r['village'] && $cId) ? $one('SELECT village_id FROM villages WHERE village = ? AND cell_id = ? LIMIT 1', [$r['village'], $cId]) : 0;

            /* temporary UPID, Medisoft's own format YYMMDD-NNNN-NNNN, unique */
            $upid = '';
            for ($t = 0; $t < 20; $t++) {
                $upid = date('ymd') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
                $q = $pdo->prepare('SELECT 1 FROM upid_patients WHERE upid = ? OR document_number = ? LIMIT 1');
                $q->execute([$upid, $upid]);
                if (!$q->fetchColumn()) break;
                $upid = '';
            }
            if ($upid === '') throw new RuntimeException('Could not allocate a temporary UPID.');

            $given = fp_link_title($r['given_name']) ?? '';
            $family = fp_link_title($r['family_name']) ?? '';
            $pdo->prepare(
                "INSERT INTO patients
                   (district, section, sector, cellule, village, nida, famille, insurance_code, insurance_id,
                    department_aff, family_name, given_name, beneficiary, chef,
                    marital_status, father_name, mother_name, spouse_name,
                    age, sex, tel, num_affiliation, serie, adherent, disability, prisoner,
                    created_at, updated_at)
                 VALUES (?,?,?,?,?,?,?,?,?, ?,?,?,?,?, NULL,?,NULL,NULL, ?,?,?,NULL,NULL,NULL,0,0, NOW(),NOW())")
                ->execute([
                    $dId, fp_facility_fosaid($pdo), $sId, $cId, $vId,
                    $upid, null, '', $ipid,
                    'Z', $family, $given, trim($given . ' ' . $family), null,
                    null,
                    $r['date_of_birth'], $r['sex'] === 'Male' ? 1 : 2, $r['phone'],
                ]);
            $pid = (int) $pdo->lastInsertId();
            if ($pid <= 0) throw new RuntimeException('Could not create the Medisoft patient.');

            $pdo->prepare('INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status) VALUES (?,?,?,?,?,1)')
                ->execute([$upid, 'TEMPID', $upid, $pid, $pid]);
            $pdo->prepare('UPDATE fp_no_id_clients SET patient_id = ? WHERE id = ?')->execute([$pid, $id]);
        } else {
            $q = $pdo->prepare('SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1');
            $q->execute([$pid]);
            $upid = (string) $q->fetchColumn();
        }

        /* FP enrolment (what api/clients.php POST writes) */
        $pdo->prepare(
            "INSERT INTO fp_enrollments (patient_id, upid, status, enrolled_date)
             VALUES (?,?, 'Active', CURDATE())
             ON DUPLICATE KEY UPDATE status = 'Active', enrolled_date = COALESCE(enrolled_date, CURDATE())")
            ->execute([$pid, $upid]);

        $queue = fp_link_queue_today($pdo, $pid, FP_SERVICE_ID, $uid);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        json_error('Could not start the consultation: ' . $e->getMessage(), 500);
    }
    json_ok(fp_client_payload($pid, $queue));
}

/* Discharge / reactivate */
if ($action === 'status') {
    $status = (string) ($b['status'] ?? '');
    if (!in_array($status, ['Active', 'Discharged'], true)) json_error('Bad status.', 422);
    $st = $pdo->prepare('UPDATE fp_no_id_clients SET status = ? WHERE id = ?');
    $st->execute([$status, (int) ($b['id'] ?? 0)]);
    json_ok(['updated' => $st->rowCount()]);
}

$given  = $s('givenName', 150);
$family = $s('familyName', 150);
$sex    = $s('sex', 10);
$dob    = $s('dateOfBirth', 10);
$reason = $s('reason', 40);
$phone  = preg_replace('/[^0-9+]/', '', $s('phone', 30));
$fpMethod = $s('method', 40);
if ($fpMethod !== '' && !preg_match('/^[A-Za-z0-9_]{1,40}$/', $fpMethod)) json_error('Bad FP method.', 422);

if ($given === '' || $family === '') json_error('Given name and family name are required.', 422);
if (!in_array($sex, ['Female', 'Male'], true)) json_error('Choose the sex.', 422);
$d = DateTime::createFromFormat('Y-m-d', $dob);
if (!$d || $d->format('Y-m-d') !== $dob || $dob > date('Y-m-d')) json_error('Enter a valid date of birth.', 422);
if (!in_array($reason, NOID_REASONS, true)) json_error('Choose why the client has no ID.', 422);
/* Guardian details are optional (the form no longer asks for them). */

$name = trim($given . ' ' . $family);
$editId = $action === 'update' ? (int) ($b['id'] ?? 0) : 0;
$dupe = $pdo->prepare('SELECT client_code FROM fp_no_id_clients WHERE full_name = ? AND date_of_birth = ? AND id <> ? LIMIT 1');
$dupe->execute([$name, $dob, $editId]);
if ($c = $dupe->fetchColumn()) json_error('This client is already registered without ID (' . $c . ').', 409);

/* Edit an existing client */
if ($action === 'update') {
    if ($editId <= 0) json_error('Missing client.', 422);
    $st = $pdo->prepare('UPDATE fp_no_id_clients SET given_name=?, family_name=?, full_name=?, sex=?, date_of_birth=?, phone=?, reason_no_id=?, method=?,
        district=?, sector=?, cell=?, village=? WHERE id = ?');
    $st->execute([$given, $family, $name, $sex, $dob, $phone !== '' ? $phone : null, $reason, $fpMethod !== '' ? $fpMethod : null,
        $s('district', 80) ?: null, $s('sector', 80) ?: null, $s('cell', 80) ?: null, $s('village', 80) ?: null, $editId]);
    $row = $pdo->prepare('SELECT * FROM fp_no_id_clients WHERE id = ?');
    $row->execute([$editId]);
    $r = $row->fetch();
    if (!$r) json_error('Client not found.', 404);
    json_ok(['client' => noid_row($r)]);
}

$uid   = current_provider_id();
$uname = current_provider_name();
$cols  = ['given_name', 'family_name', 'full_name', 'sex', 'date_of_birth', 'phone', 'reason_no_id', 'method',
          'guardian_name', 'guardian_phone', 'guardian_id_no', 'district', 'sector', 'cell', 'village',
          'notes', 'enrolled_date', 'registered_by', 'registered_by_name', 'client_code'];
$ins = $pdo->prepare('INSERT INTO fp_no_id_clients (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');

for ($try = 0; $try < 5; $try++) {
    $code = 'FPN' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    try {
        $ins->execute([
            $given, $family, $name, $sex, $dob, $phone !== '' ? $phone : null, $reason, $fpMethod !== '' ? $fpMethod : null,
            $s('guardianName', 200) ?: null, preg_replace('/[^0-9+]/', '', $s('guardianPhone', 30)) ?: null,
            $s('guardianIdNo', 40) ?: null,
            $s('district', 80) ?: null, $s('sector', 80) ?: null, $s('cell', 80) ?: null, $s('village', 80) ?: null,
            $s('notes', 2000) ?: null, date('Y-m-d'), $uid, $uname, $code,
        ]);
        $id = (int) $pdo->lastInsertId();
        $row = $pdo->prepare('SELECT * FROM fp_no_id_clients WHERE id = ?');
        $row->execute([$id]);
        http_response_code(201);
        json_ok(['client' => noid_row($row->fetch())]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') throw $e;   /* code collision: try another */
    }
}
json_error('Could not create a client code, please try again.', 500);
