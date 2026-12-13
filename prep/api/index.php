<?php
// PrEP Management module - standalone API.
// Records live in prep_records (workflow_type='prep-management') so
// data stays interoperable with the hivcare module; this file has no hivcare dependency.
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const PREP_TYPE = 'prep-management';

function prep_body(): array
{
    $b = json_decode(file_get_contents('php://input'), true);
    return is_array($b) ? $b : [];
}
function prep_records_all(): array
{
    $pdo = prep_pdo();
    $stmt = $pdo->prepare("SELECT w.*, p.patient_code AS linked_patient_code, p.full_name AS linked_name, p.sex AS linked_sex, p.date_of_birth AS linked_dob
        FROM prep_records w
        LEFT JOIN prep_clients p ON p.id = w.client_id
        WHERE w.workflow_type = ? ORDER BY w.record_date DESC, w.updated_at DESC");
    $stmt->execute([PREP_TYPE]);
    $out = [];
    while ($row = $stmt->fetch()) {
        $data = json_decode($row['data_json'] ?? 'null', true) ?: [];
        $out[] = [
            'id' => $row['id'],
            'clientId' => $row['linked_patient_code'] ?: (string) $row['client_id'],
            'type' => $row['workflow_type'],
            'recordDate' => $row['record_date'],
            'status' => $row['status'],
            'patientName' => $row['patient_name'],
            'clientName' => $data['prepClientName'] ?? $row['patient_name'] ?? $row['linked_name'] ?? '',
            'clientSex' => $data['prepSex'] ?? $row['linked_sex'] ?? '',
            'clientDob' => $data['prepDateOfBirth'] ?? $row['linked_dob'] ?? '',
            'summary' => $row['summary'],
            'data' => $data,
            'createdAt' => $row['created_at'],
            'updatedAt' => $row['updated_at'],
        ];
    }
    return $out;
}

/* Identity helpers for the PrEP client registry. A client may appear once as a
   registered row (MS-123 / PREP-00001) and once through visit records keyed by
   UPID/UIC; these helpers treat shared identifiers, Medisoft file number, or
   exact name+DOB/name+phone as the same logical client. */
function prep_norm_key($v): string
{
    return strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $v)));
}
function prep_client_identity_keys(array $c): array
{
    $ids = [];
    $add = function (string $type, $value) use (&$ids): void {
        $v = prep_norm_key($value);
        if ($v !== '' && $v !== '0') { $ids[$type . ':' . $v] = true; }
    };
    // UIC, UPID, NIDA and legacy client keys are all person identifiers here -
    // using one pid namespace lets a UIC-keyed visit match a registry row keyed by MS-/PREP-.
    foreach (['key', 'uic', 'upid', 'nida'] as $f) { $add('pid', $c[$f] ?? ''); }
    foreach ((array) ($c['_aliases'] ?? []) as $alias) { $add('pid', $alias); }
    $add('ms', $c['medisoftId'] ?? '');
    $add('ms', $c['registrationNumber'] ?? '');
    $name = prep_norm_key($c['name'] ?? '');
    $dob = trim((string) ($c['dob'] ?? ''));
    $phone = preg_replace('/\D+/', '', (string) ($c['phone'] ?? ''));
    if ($name !== '' && $dob !== '') { $ids['nd:' . $name . '|' . $dob] = true; }
    if ($name !== '' && $phone !== '') { $ids['np:' . $name . '|' . $phone] = true; }
    return array_keys($ids);
}
function prep_client_merge_rows(array $a, array $b): array
{
    $out = $a;
    foreach ($b as $k => $v) {
        if (str_starts_with($k, '_')) { continue; }
        if ($v === null || $v === '') { continue; }
        if (!array_key_exists($k, $out) || $out[$k] === null || $out[$k] === '') { $out[$k] = $v; }
    }
    // The registered PrEP/Medisoft row is authoritative for identifiers. Keep
    // the replaced value as a hidden alias so older visit rows still resolve to
    // the same deduplicated client.
    if (!empty($b['_registry'])) {
        foreach (['uic', 'upid', 'nida', 'medisoftId', 'registrationNumber'] as $f) {
            $v = trim((string) ($b[$f] ?? ''));
            if ($v === '') { continue; }
            // Do not replace a real UIC with the patient-code fallback used when UPID is absent.
            if ($f === 'uic' && empty($b['upid']) && trim((string) ($out[$f] ?? '')) !== '') { continue; }
            $cur = trim((string) ($out[$f] ?? ''));
            if ($cur !== '' && prep_norm_key($cur) !== prep_norm_key($v)) {
                $aliases = array_values(array_filter((array) ($out['_aliases'] ?? []), fn($x) => prep_norm_key($x) !== ''));
                $seen = array_map('prep_norm_key', $aliases);
                if (!in_array(prep_norm_key($cur), $seen, true)) { $aliases[] = $cur; }
                $out['_aliases'] = $aliases;
            }
            $out[$f] = $v;
        }
        foreach (['phone', 'district', 'sector', 'cell', 'village', 'province'] as $f) {
            if (!empty($b[$f])) { $out[$f] = $b[$f]; }
        }
    }
    foreach (['_registryOutcome', '_registry'] as $meta) {
        if (!empty($b[$meta]) && empty($out[$meta])) { $out[$meta] = $b[$meta]; }
    }
    return $out;
}
/* Union rows that share any identity key, then merge each connected group.
   This also catches transitive duplicates (row A shares a UIC with B, while B
   shares the Medisoft file number with C) without an O(n²) client scan. */
/**
 * 13 Dec 2026: the PrEP client list, one row per PERSON - visit records and registry rows merged on all their
 * identifiers (UIC / UPID / client code / Medisoft number / name+DOB...). Used by the Clients page AND the
 * dashboard, so both show the same number of clients (the dashboard counted each identifier separately: 38
 * clients against 34 in the list). $recordMap receives record id => client key.
 */
function prep_clients_merged(array $records, ?array &$recordMap = null): array
{
    $recordMap = [];
    $clientRows = [];

    // Visit-record identities first. Records are newest-first, so reverse
    // them: the oldest/baseline details seed the row and later visits fill gaps.
    foreach (array_reverse($records) as $r) {
        $d = $r['data'];
        $key = trim((string) ($d['prepUic'] ?? '')) ?: trim((string) ($r['clientId'] ?? '')) ?: (string) $r['id'];
        $clientRows[] = [
            'key' => $key,
            'uic' => $d['prepUic'] ?? '',
            'name' => $d['prepClientName'] ?? $r['clientName'] ?? $r['patientName'] ?? '',
            'sex' => $d['prepSex'] ?? $r['clientSex'] ?? '',
            'dob' => $d['prepDateOfBirth'] ?? $r['clientDob'] ?? '',
            'phone' => $d['prepPhonePrimary'] ?? '',
            'registrationDate' => $d['prepRegistrationDate'] ?? $r['recordDate'] ?? '',
            'registrationNumber' => $d['prepRegistrationNumber'] ?? '',
            'medisoftId' => $d['prepRegistrationNumber'] ?? '',
            'nida' => '',
            'lastVisit' => '',
            'outcome' => '',
            '_registry' => false,
        ];
    }

    // Clients registered through this module (prep_clients, entry_point='PrEP').
    try {
        $pdo = prep_pdo();
        $stmt = $pdo->query("SELECT h.id, h.patient_code, h.full_name, h.sex, h.date_of_birth, h.status AS hp_status,
                COALESCE(NULLIF(h.phone,''), pa.tel) AS phone,
                h.national_id AS upid, h.enrollment_date, h.district AS hp_district,
                pa.patient_id AS medisoft_id, pa.nida,
                dc.district AS district, sc.sector AS sector, cc.cell AS cellule, vc.village AS village
            FROM prep_clients h
            LEFT JOIN patients pa ON pa.patient_id = h.medisoft_patient_id
                OR (h.national_id <> '' AND pa.nida COLLATE utf8mb4_unicode_ci = h.national_id)
                OR pa.beneficiary COLLATE utf8mb4_unicode_ci = h.full_name
            LEFT JOIN districts_client dc ON dc.district_id = pa.district
            LEFT JOIN sectors_client sc ON sc.sector_id = pa.sector
            LEFT JOIN cells_client cc ON cc.cell_id = pa.cellule
            LEFT JOIN villages vc ON vc.village_id = pa.village
            WHERE h.is_active = 1 AND (h.entry_point = 'PrEP' OR h.patient_code LIKE 'PREP-%' OR h.patient_code LIKE 'MS-%')
            ORDER BY h.id");
        $hpSeen = [];
        $exitOutcomes = ['deceased' => '5. Died', 'lost_to_follow_up' => '3. Lost to follow up',
            'transferred' => '4. Transferred out, specify', 'seroconverted' => '6. Seroconversion',
            'discontinued' => '2. Stopped', 'dropped_out' => '7. Refused'];
        foreach ($stmt->fetchAll() as $p) {
            $key = $p['patient_code'];
            if (isset($hpSeen[$key]) && empty($p['medisoft_id'])) { continue; } // keep the best joined row
            $hpSeen[$key] = true;
            $clientRows[] = [
                'key' => $key,
                'uic' => $p['upid'] ?: $key,   // registry UPID becomes the UIC
                'upid' => $p['upid'] ?? '',
                'name' => $p['full_name'] ?? '',
                'sex' => strtoupper(substr((string) ($p['sex'] ?? ''), 0, 1)) ?: ($p['sex'] ?? ''),
                'dob' => $p['date_of_birth'] ?? '',
                'phone' => $p['phone'] ?? '',
                'registrationDate' => $p['enrollment_date'] ?? '',
                'district' => $p['district'] ?? ($p['hp_district'] ?? ''),
                'sector' => $p['sector'] ?? '',
                'cell' => $p['cellule'] ?? '',
                'village' => $p['village'] ?? '',
                'nida' => $p['nida'] ?? '',
                'province' => 'Kigali City',
                'medisoftId' => $p['medisoft_id'] ?? '',
                'registrationNumber' => $p['medisoft_id'] ?: '',
                'lastVisit' => '',
                'outcome' => '',
                '_registry' => true,
                '_registryOutcome' => $exitOutcomes[strtolower((string) ($p['hp_status'] ?? ''))] ?? '',
            ];
        }
    } catch (Throwable $e) { /* registry table/join optional */ }

    $clients = prep_dedupe_client_rows($clientRows);

    // Recompute last visit and latest outcome after identity merging. The
    // identity index lets one scan of the visit records update every alias
    // of the same logical client without duplicating the client row.
    $identityIndex = [];
    foreach ($clients as $clientKey => $c) {
        foreach (prep_client_identity_keys($c) as $identityKey) {
            $identityIndex[$identityKey][] = $clientKey;
        }
    }
    foreach ($records as $r) { // newest-first: first non-empty outcome is the latest
        $d = $r['data'];
        $candidate = [
            'key' => trim((string) ($d['prepUic'] ?? '')) ?: trim((string) ($r['clientId'] ?? '')) ?: (string) $r['id'],
            'uic' => $d['prepUic'] ?? '',
            'name' => $d['prepClientName'] ?? $r['clientName'] ?? $r['patientName'] ?? '',
            'dob' => $d['prepDateOfBirth'] ?? $r['clientDob'] ?? '',
            'phone' => $d['prepPhonePrimary'] ?? '',
            'medisoftId' => $d['prepRegistrationNumber'] ?? '',
            'registrationNumber' => $d['prepRegistrationNumber'] ?? '',
            'nida' => '',
        ];
        $hitKeys = [];
        foreach (prep_client_identity_keys($candidate) as $identityKey) {
            foreach ($identityIndex[$identityKey] ?? [] as $clientKey) { $hitKeys[$clientKey] = true; }
        }
        foreach (array_keys($hitKeys) as $clientKey) {
            if (!array_key_exists($clientKey, $clients)) { continue; }
            if (!isset($recordMap[(string) $r['id']])) { $recordMap[(string) $r['id']] = (string) $clientKey; }
            if (($r['recordDate'] ?? '') > ($clients[$clientKey]['lastVisit'] ?? '')) {
                $clients[$clientKey]['lastVisit'] = $r['recordDate'] ?? '';
            }
            if (($clients[$clientKey]['outcome'] ?? '') === '' && !empty($d['prepClientOutcome'])) {
                $clients[$clientKey]['outcome'] = $d['prepClientOutcome'];
            }
        }
    }
    foreach ($clients as &$c) {
        if (($c['outcome'] ?? '') === '') { $c['outcome'] = $c['_registryOutcome'] ?? ''; }
        // Expose the merged identifier aliases so the browser can link old
        // visit rows (UIC / UPID / registry code / Medisoft file number)
        // to the one deduplicated client row.
        $ids = prep_client_identity_keys($c);
        $c['keys'] = array_values(array_filter(array_map(fn($x) => str_starts_with($x, 'pid:') ? substr($x, 4) : null, $ids)));
        $c['medisoftIds'] = array_values(array_filter(array_map(fn($x) => str_starts_with($x, 'ms:') ? substr($x, 3) : null, $ids)));
        unset($c['_registry'], $c['_registryOutcome'], $c['_aliases']);
    }
    unset($c);
    return $clients;
}

function prep_dedupe_client_rows(array $rows): array
{
    $rows = array_values($rows);
    if (!$rows) { return []; }
    $parent = range(0, count($rows) - 1);
    $find = function ($x) use (&$parent, &$find) {
        if ($parent[$x] !== $x) { $parent[$x] = $find($parent[$x]); }
        return $parent[$x];
    };
    $union = function ($a, $b) use (&$parent, $find): void {
        $ra = $find($a); $rb = $find($b);
        if ($ra !== $rb) { $parent[$rb] = $ra; }
    };
    $seen = [];
    foreach ($rows as $i => $row) {
        foreach (prep_client_identity_keys($row) as $identityKey) {
            if (isset($seen[$identityKey])) { $union($i, $seen[$identityKey]); }
            else { $seen[$identityKey] = $i; }
        }
    }
    $groups = [];
    foreach ($rows as $i => $row) { $groups[$find($i)][] = $i; }
    $out = [];
    foreach ($groups as $indexes) {
        $merged = null;
        foreach ($indexes as $i) {
            $merged = $merged === null ? $rows[$i] : prep_client_merge_rows($merged, $rows[$i]);
        }
        $out[(string) ($merged['key'] ?? ('client-' . count($out)))] = $merged;
    }
    return $out;
}

/** acts.rapid (point-of-care flag) does not exist in every centre's schema -
    returns "<alias.>rapid" when the column is there, otherwise "0 AS rapid" so
    the name-based fallback in $prep_lab_rapid applies instead. */
function prep_acts_rapid_sql(PDO $pdo, string $alias = ''): string
{
    static $has = null;
    if ($has === null) {
        try { $has = (bool) $pdo->query("SHOW COLUMNS FROM acts LIKE 'rapid'")->fetchColumn(); }
        catch (Throwable $e) { $has = false; }
    }
    return $has ? ($alias !== '' ? $alias . '.' : '') . 'rapid' : '0 AS rapid';
}

/** Insert a medisoft `patients` row, filling NOT NULL columns we don't know with safe defaults. */
function prep_insert_patient(PDO $pdo, array $vals): int
{
    static $req = null;
    if ($req === null) {
        $req = $pdo->query("SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'patients'
              AND IS_NULLABLE = 'NO' AND COLUMN_DEFAULT IS NULL
              AND EXTRA NOT LIKE '%auto_increment%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $cols = []; $args = [];
    foreach ($req as $f => $t) {
        $cols[] = $f;
        $args[] = $vals[$f] ?? (preg_match('/int|decimal|float|double|year/i', (string) $t) ? 0 : '');
    }
    $pdo->prepare('INSERT INTO patients (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')
        ->execute($args);
    return (int) $pdo->lastInsertId();
}

/* Fill the patient's address columns from the registration form's admin ids -
   only when the column is empty (0/NULL/''), never overwrites a real address. */
function prep_backfill_address(PDO $pdo, int $pid, array $body): void
{
    if ($pid <= 0) { return; }
    $map = ['district' => 'adminDistrictId', 'sector' => 'adminSectorId',
            'cellule' => 'adminCellId', 'village' => 'adminVillageId'];
    $set = []; $args = [];
    foreach ($map as $col => $key) {
        $v = trim((string) ($body[$key] ?? ''));
        if ($v === '' || $v === '0') { continue; }
        $set[] = "$col = COALESCE(NULLIF($col,''),NULLIF($col,0),?)";
        $args[] = $v;
    }
    if ($set) {
        $args[] = $pid;
        $pdo->prepare('UPDATE patients SET ' . implode(',', $set) . ' WHERE patient_id = ?')->execute($args);
    }
}
/* Medisoft reception registration details - same columns
   app/controllers/PatientController.php + PatientModel->insertPatient write:
   insurance data, marital status, family members, musa/rssb/prisoner extras.
   Fills only EMPTY columns - never overwrites existing patient data. */
function prep_insurance_patient_id(PDO $pdo, string $insurance, string $percentage): int
{
    if ($insurance === '') { return 0; }
    $insuId = (int) $pdo->query('SELECT id FROM insurances WHERE insurance = ' . $pdo->quote($insurance) . ' LIMIT 1')->fetchColumn();
    if (!$insuId) { return 0; }
    if ($insurance === 'musa') {
        return (int) $pdo->query('SELECT id FROM insurance_patients WHERE categorie = ' . $pdo->quote($percentage) . ' AND insu_id = ' . $insuId . ' LIMIT 1')->fetchColumn();
    }
    if ($insurance === 'indigent') {
        return (int) $pdo->query('SELECT id FROM insurance_patients WHERE percentage = 0 AND insu_id = ' . $insuId . ' LIMIT 1')->fetchColumn();
    }
    return (int) $pdo->query('SELECT id FROM insurance_patients WHERE percentage = ' . $pdo->quote($percentage) . ' AND insu_id = ' . $insuId . ' LIMIT 1')->fetchColumn();
}
function prep_fill_patient_details(PDO $pdo, int $pid, array $body): void
{
    if ($pid <= 0) { return; }
    static $pcols = null;
    if ($pcols === null) {
        $pcols = [];
        foreach ($pdo->query('SHOW COLUMNS FROM patients')->fetchAll(PDO::FETCH_COLUMN) as $c) {
            $pcols[strtolower((string) $c)] = $c;
        }
    }
    $ins = trim((string) ($body['insurance'] ?? ''));
    $marMap = ['single' => 1, 'married' => 2, 'divorced' => 3, 'separated' => 4, 'widowed' => 5];
    // department_aff: station (prisoner) / zone (musa) / departement (other) - PatientController rule
    $dep = $ins === 'prisoner' ? trim((string) ($body['station'] ?? ''))
       : ($ins === 'musa' ? trim((string) ($body['zone'] ?? '')) : trim((string) ($body['departement'] ?? '')));
    $map = [
        'family_name'    => trim((string) ($body['lastName'] ?? '')),
        'given_name'     => trim((string) ($body['firstName'] ?? '')),
        'beneficiary'    => trim((string) ($body['beneficiary'] ?? '')),
        'chef'           => trim((string) ($body['chefHousehold'] ?? '')),
        'father_name'    => trim((string) ($body['fatherName'] ?? '')),
        'mother_name'    => trim((string) ($body['motherName'] ?? '')),
        'guardian_name'  => trim((string) ($body['guardianName'] ?? '')),
        'spouse_name'    => trim((string) ($body['spouse'] ?? '')),
        'serie'          => trim((string) ($body['serie'] ?? '')),
        'adherent'       => trim((string) ($body['adherent'] ?? '')),
        'insurance_code' => trim((string) ($body['insuranceNumber'] ?? '')),
        'num_affiliation' => trim((string) ($body['identifier'] ?? '')),
        'famille'        => trim((string) ($body['cbhiNida'] ?? '')),
        'tel'            => trim((string) ($body['phone'] ?? '')),
        'marital_status' => $marMap[strtolower(trim((string) ($body['marital'] ?? '')))] ?? null,
        'department_aff' => $dep !== '' ? $dep : null,
        'disability'     => (!empty($body['disabilityMusa']) || stripos((string) ($body['disability'] ?? ''), 'Yes') === 0) ? 1 : null,
        'prisoner'       => (!empty($body['prisonerFlag']) || $ins === 'prisoner') ? 1 : null,
        'insurance_id'   => prep_insurance_patient_id($pdo, $ins, (string) ($body['percentage'] ?? '')) ?: null,
    ];
    try { $map['section'] = (int) $pdo->query('SELECT fosaid FROM address LIMIT 1')->fetchColumn() ?: null; }
    catch (Throwable $e) { /* fosa optional */ }
    $set = []; $args = [];
    foreach ($map as $col => $v) {
        if ($v === null || $v === '' || !isset($pcols[strtolower($col)])) { continue; }
        $real = $pcols[strtolower($col)];
        $set[] = "$real = COALESCE(NULLIF($real,''),NULLIF($real,0),?)";
        $args[] = $v;
    }
    if ($set) {
        $args[] = $pid;
        $pdo->prepare('UPDATE patients SET ' . implode(',', $set) . ' WHERE patient_id = ?')->execute($args);
    }
    // UPID mapping - same table PatientModel->insertPatient writes
    $upid = trim((string) ($body['upid'] ?? ''));
    if ($upid !== '') {
        $docType = ['national_id' => 'NID', 'upi' => 'UPI', 'upid' => 'UPI'][strtolower((string) ($body['idDocType'] ?? ''))] ?? 'TEMPID';
        try {
            $pdo->prepare("INSERT INTO upid_patients (upid, document_type, document_number, patient_id, client_id, status)
                SELECT ?,?,?,?,?,1 WHERE NOT EXISTS (SELECT 1 FROM upid_patients WHERE upid = ?)")
                ->execute([$upid, $docType, trim((string) ($body['nationalId'] ?? '')), $pid, $pid, $upid]);
        } catch (Throwable $e) { /* upid mapping optional */ }
    }
}

/* Module-owned tables: prep_clients (registry) + prep_records (visit/audit rows).
   Registration still writes the shared Medisoft tables (patients, upid_patients,
   clientts) - only PrEP module data lives here, separate from HIV Care. */
function prep_ensure_schema(): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;
    try {
        $pdo = prep_pdo();
        $pdo->exec("CREATE TABLE IF NOT EXISTS prep_clients (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            patient_code VARCHAR(50) NOT NULL,
            national_id VARCHAR(20) NULL,
            medisoft_patient_id BIGINT UNSIGNED NULL,
            openmrs_tracnet_id VARCHAR(100) NULL,
            full_name VARCHAR(255) NOT NULL,
            sex VARCHAR(10) NOT NULL,
            date_of_birth DATE NOT NULL,
            phone VARCHAR(20) NULL,
            secondary_phone VARCHAR(20) NULL,
            relative_name VARCHAR(255) NULL,
            relative_phone VARCHAR(30) NULL,
            district VARCHAR(100) NULL,
            facility VARCHAR(100) NULL,
            address VARCHAR(255) NULL,
            entry_point VARCHAR(100) NULL,
            diagnosis_date DATE NULL,
            hiv_positive_test_date DATE NULL,
            enrollment_date DATE NULL,
            art_start_date DATE NULL,
            who_stage VARCHAR(50) NULL,
            tb_status VARCHAR(100) NULL,
            pregnancy_status VARCHAR(50) NULL,
            dsdm_group VARCHAR(100) NULL,
            regimen_line VARCHAR(50) NULL,
            regimen VARCHAR(100) NULL,
            adherence VARCHAR(50) NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'active',
            next_appointment_date DATE NULL,
            last_visit_date DATE NULL,
            last_refill_date DATE NULL,
            last_viral_load INT NULL,
            last_viral_load_date DATE NULL,
            next_viral_load_date DATE NULL,
            chw VARCHAR(150) NULL,
            treatment_supporter VARCHAR(150) NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_patient_code (patient_code),
            UNIQUE KEY uq_prep_openmrs_tracnet_id (openmrs_tracnet_id),
            KEY idx_patient_fullname (full_name),
            KEY idx_patient_national_id (national_id),
            KEY idx_patient_medisoft_id (medisoft_patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS prep_records (
            id VARCHAR(50) NOT NULL,
            client_id BIGINT UNSIGNED NULL,
            workflow_type VARCHAR(80) NOT NULL,
            record_date DATE NOT NULL,
            status VARCHAR(30) NOT NULL,
            patient_name VARCHAR(150) NOT NULL DEFAULT '',
            summary VARCHAR(255) NOT NULL DEFAULT '',
            data_json LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_workflow_type_date (workflow_type, record_date),
            KEY idx_workflow_client (client_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // One-time migration: pull this module's rows out of the shared hivcare tables.
        try {
            $hasShared = (bool) $pdo->query("SHOW TABLES LIKE 'hivcare_workflow_records'")->fetchColumn();
            if ($hasShared) {
                $pdo->exec("INSERT INTO prep_records
                        (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json, created_at, updated_at)
                    SELECT w.id, w.client_id, w.workflow_type, w.record_date, w.status, w.patient_name, w.summary, w.data_json, w.created_at, w.updated_at
                    FROM hivcare_workflow_records w
                    WHERE w.workflow_type = 'prep-management'
                      AND NOT EXISTS (SELECT 1 FROM prep_records x WHERE x.id = w.id)");
                $pdo->exec("DELETE w FROM hivcare_workflow_records w
                    WHERE w.workflow_type = 'prep-management'
                      AND EXISTS (SELECT 1 FROM prep_records x WHERE x.id = w.id)");
            }
        } catch (Throwable $e) { error_log('[prep] records migration: ' . $e->getMessage()); }
        try {
            $hasReg = (bool) $pdo->query("SHOW TABLES LIKE 'hiv_patients'")->fetchColumn();
            if ($hasReg) {
                $pdo->exec("INSERT INTO prep_clients
                        (id, patient_code, national_id, medisoft_patient_id, openmrs_tracnet_id, full_name, sex,
                         date_of_birth, phone, secondary_phone, relative_name, relative_phone, district, facility,
                         address, entry_point, diagnosis_date, hiv_positive_test_date, enrollment_date, art_start_date,
                         who_stage, tb_status, pregnancy_status, dsdm_group, regimen_line, regimen, adherence, status,
                         next_appointment_date, last_visit_date, last_refill_date, last_viral_load, last_viral_load_date,
                         next_viral_load_date, chw, treatment_supporter, notes, is_active, created_at, updated_at)
                    SELECT h.id, h.patient_code, h.national_id, h.medisoft_patient_id, h.openmrs_tracnet_id, h.full_name, h.sex,
                         h.date_of_birth, h.phone, h.secondary_phone, h.relative_name, h.relative_phone, h.district, h.facility,
                         h.address, h.entry_point, h.diagnosis_date, h.hiv_positive_test_date, h.enrollment_date, h.art_start_date,
                         h.who_stage, h.tb_status, h.pregnancy_status, h.dsdm_group, h.regimen_line, h.regimen, h.adherence, h.status,
                         h.next_appointment_date, h.last_visit_date, h.last_refill_date, h.last_viral_load, h.last_viral_load_date,
                         h.next_viral_load_date, h.chw, h.treatment_supporter, h.notes, h.is_active, h.created_at, h.updated_at
                    FROM hiv_patients h
                    WHERE (h.entry_point = 'PrEP' OR h.patient_code LIKE 'PREP-%'
                           OR h.id IN (SELECT client_id FROM prep_records WHERE client_id IS NOT NULL))
                      AND NOT EXISTS (SELECT 1 FROM prep_clients x WHERE x.id = h.id)");
            }
        } catch (Throwable $e) { error_log('[prep] clients migration: ' . $e->getMessage()); }
    } catch (Throwable $e) { error_log('[prep] schema init: ' . $e->getMessage()); }
}

$route = trim((string) ($_GET['route'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'];

try {
    prep_ensure_schema();
    // ---- Current Medisoft session user (topbar chip) ----
    if ($method === 'GET' && $route === 'me') {
        if (session_status() === PHP_SESSION_NONE) { session_name('PHPSESSID'); session_start(); }
        prep_json(['ok' => true, 'data' => [
            'name' => $_SESSION['name'] ?? ($_SESSION['valid_user'] ?? null),
            'username' => $_SESSION['valid_user'] ?? null,
            'role' => $_SESSION['post'] ?? null,
            'user_id' => $_SESSION['user_id'] ?? null,
        ]]);
    }

    // ---- Facility code (fosaid) - feeds the insurance eligibility (RHIP) check at registration ----
    if ($method === 'GET' && $route === 'fosaid') {
        $pdo = prep_pdo();
        prep_json(['ok' => true, 'fosaid' => (string) ($pdo->query('SELECT fosaid FROM address LIMIT 1')->fetchColumn() ?: '')]);
    }

    // ---- Facility identity for the HMIS report header (address table, single site row) ----
    if ($method === 'GET' && $route === 'facility') {
        $pdo = prep_pdo();
        $a = $pdo->query('SELECT province, district, hospital, hc, fosaid FROM address LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        prep_json(['ok' => true, 'facility' => [
            'province' => (string) ($a['province'] ?? ''),
            'district' => (string) ($a['district'] ?? ''),
            'subDistrict' => (string) ($a['hospital'] ?? ''),
            'healthFacility' => (string) ($a['hc'] ?? ''),
            'fosaid' => (string) ($a['fosaid'] ?? ''),
        ]]);
    }

    // ---- HMIS export: fills the official 'PrEP Indicators V06112026.xlsx' template ----
    // with the client-computed grid, so the download keeps every fill/border/font.
    if ($method === 'POST' && $route === 'hmis-export') {
        $tpl = __DIR__ . '/../PrEP Indicators V06112026.xlsx';
        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($tpl) || !is_file($autoload)) prep_json(['ok' => false, 'error' => 'Export template or PhpSpreadsheet missing on this server']);
        require_once $autoload;
        $body = prep_body();
        $meta = $body['meta'] ?? [];
        $grid = $body['grid'] ?? [];
        $cols = (int) ($body['cols'] ?? 29);
        $types = $body['types'] ?? ['oral', 'len', 'cab'];
        $inds = $body['inds'] ?? [];
        $month = (string) ($meta['month'] ?? ($body['month'] ?? date('Y-m')));

        $wb = \PhpOffice\PhpSpreadsheet\IOFactory::load($tpl);
        $ws = $wb->getActiveSheet();
        // metadata block (rows 2-6): B labels, C:G values, H:K labels, L:N values
        $ws->setCellValue('C2', $meta['province'] ?? '');
        $ws->setCellValue('L2', $meta['facilities'] ?? '');
        $ws->setCellValue('C3', $meta['district'] ?? '');
        $ws->setCellValue('L3', $meta['rate'] ?? '');
        $ws->setCellValue('C4', $meta['subDistrict'] ?? '');
        $ws->setCellValue('L4', $meta['submitted'] ?? '');
        $ws->setCellValue('C5', $meta['facility'] ?? '');
        $ws->setCellValue('C6', $month);
        // main grid (rows 12-36): offered at row 12, then 8 indicators x 3 type rows
        $num = function ($v) { return is_numeric($v) ? $v + 0 : 0; };
        $off = $grid['offered']['offered'] ?? null;
        if ($off) {
            for ($i = 0; $i < $cols; $i++) $ws->setCellValue([4 + $i, 12], $num($off['c'][$i] ?? 0));
            $ws->setCellValue([33, 12], $num($off['t'] ?? 0));
        }
        $r = 13;
        foreach ($inds as $ind) {
            $k = $ind['k'] ?? '';
            if ($k === 'offered') continue;
            foreach ($types as $ti => $t) {
                $cell = $grid[$k][$t] ?? null;
                if ($cell) {
                    for ($i = 0; $i < $cols; $i++) { $v = $num($cell['c'][$i] ?? 0); if ($v !== 0) $ws->setCellValue([4 + $i, $r + $ti], $v); }
                    $ws->setCellValue([33, $r + $ti], $num($cell['t'] ?? 0));
                }
            }
            $r += 3;
        }
        // summary rows 40-48: per-type totals (C,D,E) + total (F); labels/check prefilled in template
        $sr = 40;
        foreach ($inds as $ind) {
            $k = $ind['k'] ?? '';
            if ($k === 'offered') {
                $ws->setCellValue([6, $sr], $num($grid['offered']['offered']['t'] ?? 0));
            } else {
                $tot = 0;
                foreach ($types as $ti => $t) { $v = $num($grid[$k][$t]['t'] ?? 0); $tot += $v; $ws->setCellValue([3 + $ti, $sr], $v); }
                $ws->setCellValue([6, $sr], $tot);
            }
            $sr++;
        }
        // sign-off (rows 51-54): C prepared-by block, I verified-by block
        $ws->setCellValue('C51', $meta['signName'] ?? '');
        $ws->setCellValue('C52', $meta['signDesignation'] ?? '');
        $ws->setCellValue('C53', $meta['signSignature'] ?? '');
        $ws->setCellValue('C54', $meta['signDate'] ?? '');
        $ws->setCellValue('I51', $meta['verifyName'] ?? '');
        $ws->setCellValue('I52', $meta['verifyDesignation'] ?? '');
        $ws->setCellValue('I53', $meta['verifySignature'] ?? '');
        $ws->setCellValue('I54', $meta['verifyDate'] ?? '');

        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="PrEP Indicators ' . $month . '.xlsx"');
        header('Cache-Control: max-age=0');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($wb))->save('php://output');
        exit;
    }

    // ---- Module settings: working schedule + Rwanda national calendar (auto per year) ----
    if ($route === 'settings') {
        $pdo = prep_pdo();
        $pdo->exec("CREATE TABLE IF NOT EXISTS prep_settings (
            `key` VARCHAR(64) NOT NULL PRIMARY KEY,
            `value` TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $year = (int) ($_GET['year'] ?? date('Y'));
        if ($year < 2020 || $year > 2100) { $year = (int) date('Y'); }

        // Rwanda public holidays - generated for the requested year (stable keys, movable feasts computed)
        $eidFitr = ['2024' => '04-10', '2025' => '03-31', '2026' => '03-20', '2027' => '03-10', '2028' => '02-28', '2029' => '02-15', '2030' => '02-05'];
        $eidAdha = ['2024' => '06-17', '2025' => '06-07', '2026' => '05-27', '2027' => '05-17', '2028' => '05-05', '2029' => '04-25', '2030' => '04-14'];
        $easter = date('Y-m-d', easter_date($year));
        $umuganura = date('Y-m-d', strtotime('first friday of ' . $year . '-08'));
        $generated = [
            ['key' => 'new-year',      'date' => $year . '-01-01', 'name' => "New Year's Day - Umunsi w'Imyaka mishya", 'type' => 'National'],
            ['key' => 'day-after-ny',  'date' => $year . '-01-02', 'name' => 'Day after New Year', 'type' => 'National'],
            ['key' => 'heroes',        'date' => $year . '-02-01', 'name' => "National Heroes' Day - Umunsi w'Intwari", 'type' => 'National'],
            ['key' => 'eid-fitr',      'date' => $year . '-' . ($eidFitr[(string) $year] ?? ''), 'name' => 'Eid al-Fitr (estimated - tentative)', 'type' => 'Religious'],
            ['key' => 'good-friday',   'date' => date('Y-m-d', strtotime($easter . ' -2 days')), 'name' => 'Good Friday', 'type' => 'Religious'],
            ['key' => 'easter-monday', 'date' => date('Y-m-d', strtotime($easter . ' +1 day')), 'name' => 'Easter Monday', 'type' => 'Religious'],
            ['key' => 'kwibuka',       'date' => $year . '-04-07', 'name' => 'Genocide against the Tutsi Memorial Day - Kwibuka', 'type' => 'National'],
            ['key' => 'labour',        'date' => $year . '-05-01', 'name' => "Labour Day - Umunsi w'Umurimo", 'type' => 'National'],
            ['key' => 'eid-adha',      'date' => $year . '-' . ($eidAdha[(string) $year] ?? ''), 'name' => 'Eid al-Adha (estimated - tentative)', 'type' => 'Religious'],
            ['key' => 'independence',  'date' => $year . '-07-01', 'name' => "Independence Day - Umunsi w'Ubwigenge", 'type' => 'National'],
            ['key' => 'liberation',    'date' => $year . '-07-04', 'name' => 'Liberation Day - Umunsi wo Kubohorwa', 'type' => 'National'],
            ['key' => 'umuganura',     'date' => $umuganura, 'name' => "Umuganura Day - Umunsi w'Umuganura (1st Friday of August)", 'type' => 'National'],
            ['key' => 'assumption',    'date' => $year . '-08-15', 'name' => 'Assumption Day', 'type' => 'Religious'],
            ['key' => 'christmas',     'date' => $year . '-12-25', 'name' => 'Christmas Day - Noheli', 'type' => 'Religious'],
            ['key' => 'boxing',        'date' => $year . '-12-26', 'name' => 'Boxing Day', 'type' => 'Religious'],
        ];

        if ($method === 'GET') {
            $st = $pdo->query("SELECT `key`, `value` FROM prep_settings WHERE `key` IN ('workDays','disabledHolidays','extraHolidays','offPeriods','options')");
            $saved = [];
            while ($row = $st->fetch()) { $saved[$row['key']] = json_decode((string) $row['value'], true); }
            $disabled = array_flip((array) ($saved['disabledHolidays'] ?? []));
            $holidays = [];
            foreach ($generated as $h) {
                if ($h['date'] === $year . '-' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $h['date'])) { continue; }
                $h['enabled'] = !isset($disabled[$h['key']]);
                $h['day'] = date('l', strtotime($h['date']));
                $holidays[] = $h;
            }
            prep_json(['ok' => true, 'year' => $year, 'settings' => [
                'workDays'       => $saved['workDays'] ?? [1, 2, 3, 4, 5],
                'holidays'       => $holidays,
                'extraHolidays'  => $saved['extraHolidays'] ?? [],
                'offPeriods'     => $saved['offPeriods'] ?? [],
                'options'        => $saved['options'] ?? [],
            ]]);
        }
        if ($method === 'POST') {
            $body = prep_body();
            $up = $pdo->prepare("INSERT INTO prep_settings (`key`, `value`) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
            if (isset($body['workDays']) && is_array($body['workDays'])) {
                $days = array_values(array_unique(array_filter(array_map('intval', $body['workDays']), fn ($d) => $d >= 0 && $d <= 6)));
                $up->execute(['workDays', json_encode($days)]);
            }
            if (isset($body['disabledHolidays']) && is_array($body['disabledHolidays'])) {
                $keys = array_values(array_unique(array_filter(array_map('strval', $body['disabledHolidays']), fn ($k) => strlen($k) <= 40)));
                $up->execute(['disabledHolidays', json_encode($keys)]);
            }
            if (isset($body['extraHolidays']) && is_array($body['extraHolidays'])) {
                $xs = [];
                foreach ($body['extraHolidays'] as $x) {
                    $d = is_array($x) ? (string) ($x['date'] ?? '') : '';
                    $n = is_array($x) ? trim((string) ($x['name'] ?? '')) : '';
                    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) { $xs[] = ['date' => $d, 'name' => $n ?: 'Holiday']; }
                }
                $up->execute(['extraHolidays', json_encode(array_values($xs))]);
            }
            if (isset($body['offPeriods']) && is_array($body['offPeriods'])) {
                $ops = [];
                foreach ($body['offPeriods'] as $o) {
                    if (!is_array($o)) { continue; }
                    $kind = in_array($o['kind'] ?? '', ['once', 'range', 'monthly'], true) ? $o['kind'] : 'once';
                    $op = ['label' => trim((string) ($o['label'] ?? 'Closure')) ?: 'Closure', 'kind' => $kind];
                    if ($kind === 'once' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($o['date'] ?? ''))) { $op['date'] = $o['date']; }
                    elseif ($kind === 'range' && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($o['from'] ?? '')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($o['to'] ?? ''))) {
                        $op['from'] = $o['from']; $op['to'] = $o['to'];
                    } elseif ($kind === 'monthly') {
                        $op['fromDay'] = max(1, min(31, (int) ($o['fromDay'] ?? 1)));
                        $op['toDay'] = max($op['fromDay'], min(31, (int) ($o['toDay'] ?? $op['fromDay'])));
                    } else { continue; }
                    $op['enabled'] = !empty($o['enabled']);
                    $ops[] = $op;
                }
                $up->execute(['offPeriods', json_encode(array_values($ops))]);
            }
            if (isset($body['options']) && is_array($body['options'])) {
                // Custom PrEP options - {name, minAge, femaleOnly, interval}
                $opts = [];
                foreach ($body['options'] as $o) {
                    if (!is_array($o)) { continue; }
                    $name = trim((string) ($o['name'] ?? ''));
                    if ($name === '' || strlen($name) > 80) { continue; }
                    $opts[] = [
                        'name'       => $name,
                        'minAge'     => max(0, min(120, (int) ($o['minAge'] ?? 0))),
                        'femaleOnly' => !empty($o['femaleOnly']),
                        'interval'   => max(1, min(24, (int) ($o['interval'] ?? 3))),
                    ];
                }
                $up->execute(['options', json_encode(array_values($opts))]);
            }
            prep_json(['ok' => true]);
        }
        prep_fail('Method not allowed', 405);
    }

    // ---- Stats for the dashboard ----
    if ($method === 'GET' && $route === 'stats') {
        $records = prep_records_all();
        /* 12 Dec 2026 - the dashboard figures are now counted the way they are labelled:
           - a VISIT is one client on one day with a visit type (registration-only saves have none, and the same
             visit saved twice the same day was counted twice): Total visits, This month, the chart, Follow-ups;
           - Follow-ups read the visit TYPE ("2. Follow up"); the phase "Initiation" is month 1 of PrEP, not the visit;
           - Clients by sex and Upcoming RVs count each client once (they counted records);
           - sex '1' / '2' (the Medisoft codes) is read as M / F;
           - a client is keyed by the first NON-EMPTY of UIC / client code (`??` let '' be a key of its own). */
        /* 13 Dec 2026: one key per PERSON, the same merging as the Clients page (prep_clients_merged): the
           dashboard counted every identifier of a client as another client (38 against 34 in the list). */
        $mergedClients = prep_clients_merged($records, $recordClientMap);
        $statKey = function (array $r) use ($recordClientMap): string {
            if (isset($recordClientMap[(string) ($r['id'] ?? '')])) { return 'c:' . $recordClientMap[(string) $r['id']]; }
            $d = $r['data'];
            foreach ([$d['prepUic'] ?? '', $d['prepClientKey'] ?? '', $r['clientId'] ?? '', $d['prepClientName'] ?? '', $r['id'] ?? ''] as $k) {
                $k = trim((string) $k);
                if ($k !== '') { return $k; }
            }
            return '';
        };
        $statSex = function ($v): string {
            $s = strtoupper(trim((string) $v));
            if ($s === '1' || str_starts_with($s, 'M') || str_starts_with($s, 'H')) { return 'M'; }
            if ($s === '2' || str_starts_with($s, 'F')) { return 'F'; }
            return '';
        };
        $visitSeen = [];      /* key|date => true */
        $followSeen = [];
        $sexOf = [];          /* key => M/F, latest record wins (records come newest first) */
        $apptOf = [];         /* key => latest appointment date */
        $monthStart = date('Y-m-01');
        $clients = [];
        $outcomes = [];
        $upcoming = 0;
        $overdue = 0;
        $monthVisits = 0;
        $initiations = 0;
        $followups = 0;
        $byOption = [];
        $byPopulation = [];
        $adhGood = 0; $adhPoor = 0;
        $hivPositive = 0;
        $hivTestedKeys = [];
        $hivPositiveKeys = [];
        $bySex = [];
        $monthly = [];
        $today = date('Y-m-d');
        for ($i = 5; $i >= 0; $i--) { $monthly[date('Y-m', strtotime("-$i months"))] = 0; }
        foreach ($records as $r) {
            $d = $r['data'];
            $key = $statKey($r);
            $clients[$key] = true;
            $oc = $d['prepClientOutcome'] ?? '';
            /* 13 Dec 2026: outcomes and adherence are counted per client below (latest value), not per record */
            if (str_starts_with((string) ($d['prepHivTestResult'] ?? ''), 'P')) { $hivPositive++; $hivPositiveKeys[$key] = true; }
            $sex = $statSex($d['prepSex'] ?? ($r['clientSex'] ?? ''));
            if ($sex !== '' && !isset($sexOf[$key])) { $sexOf[$key] = $sex; }
            if (trim((string) ($d['prepHivTestResult'] ?? '')) !== '') { $hivTestedKeys[$key] = true; }
            $vtype = strtolower(trim((string) ($d['prepVisitType'] ?? '')));
            $vphase = strtolower(trim((string) ($d['prepVisitPhase'] ?? '')));
            $vk = $key . '|' . ($r['recordDate'] ?? '');
            if (($vtype !== '' || $vphase !== '') && !isset($visitSeen[$vk])) {     /* one visit per client per day */
                $visitSeen[$vk] = true;
                if (($r['recordDate'] ?? '') >= $monthStart) { $monthVisits++; }
                $rk = substr((string) ($r['recordDate'] ?? ''), 0, 7);
                if (isset($monthly[$rk])) { $monthly[$rk]++; }
                $vt = $vtype !== '' ? $vtype : $vphase;
                if (strpos($vt, 'initiation') !== false || strpos($vt, 'new enrollment') !== false) { $initiations++; }
            }
            if (strpos($vtype !== '' ? $vtype : $vphase, 'follow') !== false) { $followSeen[$vk] = true; }
            $na = trim((string) ($d['nextAppointmentDate'] ?? ''));
            if ($na !== '' && (!isset($apptOf[$key]) || $na > $apptOf[$key])) { $apptOf[$key] = $na; }
        }
        foreach ($sexOf as $sx) { $bySex[$sx] = ($bySex[$sx] ?? 0) + 1; }
        $followups = count($followSeen);
        foreach ($apptOf as $na) { if ($na >= $today) { $upcoming++; } else { $overdue++; } }
        // Per-client aggregates — the cascade/retention must count unique clients,
        // not visit records, or the numbers never reconcile on the dashboard.
        $perClient = [];
        foreach ($records as $r) {
            $d = $r['data'];
            $key = $statKey($r);
            $pc = $perClient[$key] ?? ['tested' => false, 'initiated' => false, 'exit' => false, 'lastOutcome' => '', 'lastDate' => '', 'opt' => '', 'optDate' => '', 'pop' => [], 'adh' => '', 'adhDate' => ''];
            $adhv = strtolower(trim((string) ($d['prepAdherence'] ?? '')));
            if ($adhv !== '' && ($r['recordDate'] ?? '') >= $pc['adhDate']) { $pc['adh'] = $adhv; $pc['adhDate'] = $r['recordDate'] ?? ''; }
            if (trim((string) ($d['prepHivTestResult'] ?? '')) !== '') { $pc['tested'] = true; }
            $vt = strtolower((string) ($d['prepVisitPhase'] ?? $d['prepVisitType'] ?? ''));
            if (strpos($vt, 'initiation') !== false || strpos($vt, 'new enrollment') !== false
                || trim((string) ($d['prepInitiationDate'] ?? '')) !== '') { $pc['initiated'] = true; }
            $oc2 = trim((string) ($d['prepClientOutcome'] ?? ''));
            if ($oc2 !== '' && ($r['recordDate'] ?? '') >= $pc['lastDate']) { $pc['lastOutcome'] = $oc2; $pc['lastDate'] = $r['recordDate'] ?? ''; }
            // option/population at CLIENT level - latest option wins, groups unioned across visits
            $optv = trim((string) ($d['prepSelectedOption'] ?? $d['prepNewOption'] ?? $d['prepCurrentOption'] ?? ''));
            if ($optv !== '' && ($r['recordDate'] ?? '') >= $pc['optDate']) { $pc['opt'] = $optv; $pc['optDate'] = $r['recordDate'] ?? ''; }
            foreach ((array) ($d['prepPopulationGroups'] ?? []) as $pg) { if (trim((string) $pg) !== '') { $pc['pop'][$pg] = true; } }
            $perClient[$key] = $pc;
        }
        $clientsTested = $clientsInitiated = $clientsExited = $clientsRetained = 0;
        $clientsRefused = 0;   /* 12 Dec 2026: clients whose latest outcome is "Refused" */
        foreach ($perClient as $pc) {
            if ($pc['lastOutcome'] !== '') { $outcomes[$pc['lastOutcome']] = ($outcomes[$pc['lastOutcome']] ?? 0) + 1; }
            if ($pc['adh'] !== '') { if (str_starts_with($pc['adh'], '1')) { $adhGood++; } else { $adhPoor++; } }
            if (preg_match('/refus/i', $pc['lastOutcome'])) { $clientsRefused++; }
            if ($pc['tested']) { $clientsTested++; }
            if ($pc['initiated']) { $clientsInitiated++; }
            $isExit = (bool) preg_match('/stop|lost|died|transfer|refus|hiv clinic|seroconv/i', $pc['lastOutcome']);
            if ($isExit) { $clientsExited++; }
            if ($pc['initiated'] && !$isExit) { $clientsRetained++; }
            if ($pc['opt'] !== '') { $byOption[$pc['opt']] = ($byOption[$pc['opt']] ?? 0) + 1; }
            foreach (array_keys($pc['pop']) as $pg) { $byPopulation[$pg] = ($byPopulation[$pg] ?? 0) + 1; }
        }
        prep_json(['ok' => true, 'stats' => [
            'totalVisits' => count($visitSeen),
            'recordsSaved' => count($records),
            'totalClients' => count($mergedClients),   /* every PrEP client (also registered without a visit yet), as on the Clients page */
            'monthVisits' => $monthVisits,
            'initiations' => $initiations,
            'followups' => $followups,
            'upcomingAppointments' => $upcoming,
            'outcomes' => $outcomes,
            'byOption' => $byOption,
            'monthly' => $monthly,
            'byPopulation' => $byPopulation,
            'adherence' => ['good' => $adhGood, 'poor' => $adhPoor],
            'hivPositive' => count($hivPositiveKeys),
            'hivTested' => $clientsTested,
            'bySex' => $bySex,
            'overdueAppointments' => $overdue,
            'clientsInitiated' => $clientsInitiated,
            'clientsRetained' => $clientsRetained,
            'clientsExited' => $clientsExited,
            'clientsRefused' => $clientsRefused,
        ]]);
    }

    // ---- Period report (Reports > Period report) ----
    /* 13 Dec 2026: counted on the server, per PERSON (same merging as the Clients page and the dashboard).
       The page counted saved records (51 "visits", 38 "clients"): a visit saved twice, or registration-only
       saves, counted as visits, and one person under two identifiers as two clients. */
    if ($method === 'GET' && $route === 'period-report') {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : '0000-00-00';
        $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : '9999-12-31';
        $records = prep_records_all();
        prep_clients_merged($records, $map);
        $keyOf = function (array $r) use ($map): string {
            $id = (string) ($r['id'] ?? '');
            if (isset($map[$id])) return 'c:' . $map[$id];
            $d = $r['data'];
            foreach ([$d['prepUic'] ?? '', $d['prepClientKey'] ?? '', $r['clientId'] ?? '', $id] as $k) { $k = trim((string) $k); if ($k !== '') return $k; }
            return $id;
        };
        $visits = []; $clientsSeen = []; $initiated = []; $followDays = [];
        $positive = []; $latestOutcome = []; $latestAdh = [];
        foreach ($records as $r) {
            $date = (string) ($r['recordDate'] ?? '');
            if ($date < $from || $date > $to) continue;
            $d = $r['data']; $k = $keyOf($r);
            $vtype = strtolower(trim((string) ($d['prepVisitType'] ?? ''))) ?: strtolower(trim((string) ($d['prepVisitPhase'] ?? '')));
            if ($vtype !== '') {
                $visits[$k . '|' . $date] = true;
                $clientsSeen[$k] = true;
                if (strpos($vtype, 'follow') !== false) $followDays[$k . '|' . $date] = true;
            }
            /* started PrEP in the period: same test as the dashboard (visit phase / type "initiation" or
               "new enrollment", or an initiation date) */
            $vt2 = strtolower((string) ($d['prepVisitPhase'] ?? '') . ' ' . (string) ($d['prepVisitType'] ?? ''));
            $initDate = trim((string) ($d['prepInitiationDate'] ?? ''));
            if (strpos($vt2, 'initiation') !== false || strpos($vt2, 'new enrollment') !== false
                || ($initDate !== '' && $initDate >= $from && $initDate <= $to)) $initiated[$k] = true;
            if (str_starts_with((string) ($d['prepHivTestResult'] ?? ''), 'P')) $positive[$k] = true;
            $oc = trim((string) ($d['prepClientOutcome'] ?? ''));
            if ($oc !== '' && (!isset($latestOutcome[$k]) || $date >= $latestOutcome[$k][1])) $latestOutcome[$k] = [$oc, $date];
            $ad = strtolower(trim((string) ($d['prepAdherence'] ?? '')));
            if ($ad !== '' && (!isset($latestAdh[$k]) || $date >= $latestAdh[$k][1])) $latestAdh[$k] = [$ad, $date];
        }
        $stopped = 0; $refused = 0; $active = 0;
        foreach ($latestOutcome as [$oc]) {
            if (preg_match('/stop|died|lost|transfer|hiv clinic|seroconv/i', $oc)) $stopped++;
            elseif (preg_match('/refus/i', $oc)) $refused++;
            elseif (preg_match('/active/i', $oc)) $active++;
        }
        $good = 0; $poor = 0;
        foreach ($latestAdh as [$ad]) { if (str_starts_with($ad, '1')) $good++; else $poor++; }
        prep_json(['ok' => true, 'report' => [
            'from' => $from, 'to' => $to,
            'visits' => count($visits), 'clients' => count($clientsSeen),
            'initiations' => count($initiated), 'followups' => count($followDays),
            'hivPositive' => count($positive), 'stopped' => $stopped, 'refused' => $refused, 'active' => $active,
            'adherenceGood' => $good, 'adherencePoor' => $poor,
        ]]);
    }

    // ---- Unique PrEP clients (deduped across UIC, UPID, client code and Medisoft file) ----
    if ($method === 'GET' && $route === 'clients') {
        $records = prep_records_all();
        $q = strtolower(trim((string) ($_GET['q'] ?? '')));
        $clients = prep_clients_merged($records);

        $list = array_values($clients);
        if ($q !== '') {
            $list = array_values(array_filter($list, function ($c) use ($q) {
                return strpos(strtolower($c['name'] . ' ' . $c['uic'] . ' ' . $c['key'] . ' ' . $c['phone']), $q) !== false;
            }));
        }
        usort($list, fn($a, $b) => strcmp($b['lastVisit'], $a['lastVisit']));
        prep_json(['ok' => true, 'clients' => $list]);
    }

    // ---- Records list / single ----
    if ($method === 'GET' && $route === 'records') {
        $records = prep_records_all();
        $client = trim((string) ($_GET['client'] ?? ''));
        if ($client !== '') {
            $records = array_values(array_filter($records, function ($r) use ($client) {
                return ($r['clientId'] ?? '') === $client || ($r['data']['prepUic'] ?? '') === $client;
            }));
        }
        prep_json(['ok' => true, 'records' => $records]);
    }

    // ---- Save a PrEP record ----
    if ($method === 'POST' && $route === 'records') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { prep_fail('Invalid JSON payload', 422); }
        $data = $body['data'] ?? [];
        if (!is_array($data)) { $data = []; }
        /* HIV positive = not a PrEP record. The form locks itself client-side;
           this is the server-side backstop for the same rule. */
        foreach (['prepHivTestResult', 'finalHivResult', 'repeatHivResult', 'prepDiscHivResult'] as $hivKey) {
            $hv = (string) ($data[$hivKey] ?? '');
            if ($hv !== '' && preg_match('/positif|positive/i', $hv) && !preg_match('/n(é|e)gatif|negative/i', $hv)) {
                prep_fail('HIV positive result - this record cannot be saved. Transfer the client to HIV Care.', 422);
            }
        }
        /* Not eligible (weight <35 kg or under 15) may only persist as a closed visit -
           i.e. with an outcome and/or other services recorded. Same rule as the UI gate. */
        $w = (float) (($data['prepCurrentWeight'] ?? '') !== '' ? $data['prepCurrentWeight'] : ($data['prepBaselineWeight'] ?? 0));
        $ageY = (float) (($data['prepCurrentAge'] ?? '') !== '' ? $data['prepCurrentAge'] : ($data['prepAge'] ?? 0));
        $notEligible = ($w > 0 && $w < 35) || ($ageY > 0 && $ageY < 15);
        $closedOut = !empty($data['prepOtherServicesFollowup'])
            || preg_match('/stopped|refus|transf|died|d(é|e)c|seroconv|lost/i', (string) ($data['prepClientOutcome'] ?? ''));
        if ($notEligible && !$closedOut) {
            prep_fail('Client not eligible for PrEP - record the other services provided to close this visit.', 422);
        }
        $id = trim((string) ($body['id'] ?? ''));
        $pdo = prep_pdo();
        // hivcare stores records without a linked prep_clients row; keep client_id nullable
        $col = $pdo->query("SHOW COLUMNS FROM prep_records LIKE 'client_id'")->fetch(PDO::FETCH_ASSOC);
        if ($col && $col['Null'] === 'NO') {
            $pdo->exec('ALTER TABLE prep_records MODIFY client_id BIGINT UNSIGNED NULL DEFAULT NULL');
        }
        if ($id === '') {
            $id = 'PREP-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        }
        $recordDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['recordDate'] ?? '')) ? $body['recordDate']
            : (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['prepVisitDate'] ?? '')) ? $data['prepVisitDate'] : date('Y-m-d'));
        $patientName = trim((string) ($data['prepClientName'] ?? $body['patientName'] ?? ''));
        $summary = $data['prepClientOutcome'] ?? $data['prepEligibilityStatus'] ?? $data['prepVisitType'] ?? 'PrEP visit';

        // resolve prep_clients link when possible
        $clientRowId = null;
        $candidates = array_filter(array_unique([
            $body['clientId'] ?? '', $data['prepClientKey'] ?? '', $data['prepUic'] ?? '', $data['upid'] ?? '',
        ]));
        $lookup = $pdo->prepare("SELECT id FROM prep_clients
            WHERE patient_code = ?
               OR (national_id <> '' AND national_id = ?)
               OR (medisoft_patient_id IS NOT NULL AND medisoft_patient_id = ?)
            LIMIT 1");
        foreach ($candidates as $code) {
            $code = trim((string) $code);
            $mpidLookup = 0;
            if (preg_match('/^MS-(\d+)$/i', $code, $m)) { $mpidLookup = (int) $m[1]; }
            elseif (ctype_digit($code) && strlen($code) <= 10) { $mpidLookup = (int) $code; }
            $lookup->execute([$code, $code, $mpidLookup]);
            $clientRowId = $lookup->fetchColumn();
            if ($clientRowId !== false) { $clientRowId = (int) $clientRowId; break; }
            $clientRowId = null;
        }

        $stmt = $pdo->prepare("INSERT INTO prep_records
            (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (:id, :client_id, :type, :rdate, :status, :pname, :summary, :djson)
            ON DUPLICATE KEY UPDATE
              client_id=VALUES(client_id), record_date=VALUES(record_date), status=VALUES(status),
              patient_name=VALUES(patient_name), summary=VALUES(summary), data_json=VALUES(data_json)");
        $stmt->execute([
            'id' => $id, 'client_id' => $clientRowId, 'type' => PREP_TYPE, 'rdate' => $recordDate,
            'status' => trim((string) ($body['status'] ?? 'Final')) ?: 'Final',
            'pname' => $patientName, 'summary' => (string) $summary,
            'djson' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        prep_json(['ok' => true, 'id' => $id]);
    }

    // ---- Proxy helper: forward a request to a hearts360 endpoint, same session ----
    $h360_proxy = function (string $path, ?array $post = null): void {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $base = rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/medisoft/prep/api/index.php'))), '/');
        if (session_status() === PHP_SESSION_NONE) { session_name('PHPSESSID'); @session_start(); }
        $sessId = session_id() ?: ($_COOKIE['PHPSESSID'] ?? '');
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); } // release lock - hearts360 needs the same session
        $ch = curl_init($scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base . '/hearts360/api/' . $path);
        $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_COOKIE => 'PHPSESSID=' . $sessId];
        if ($post !== null) { $opts[CURLOPT_POST] = true; $opts[CURLOPT_HTTPHEADER] = ['Content-Type: application/json']; $opts[CURLOPT_POSTFIELDS] = json_encode($post); }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE); curl_close($ch);
        while (ob_get_level() > 0) { ob_end_clean(); }
        http_response_code($code ?: 200);
        header('Content-Type: application/json; charset=utf-8');
        echo $resp !== false ? $resp : json_encode(['ok' => false, 'error' => 'hearts360 unreachable']);
        exit;
    };
    if ($method === 'GET' && str_starts_with($route, 'citizen-lookup')) {
        $docNum = trim((string) ($_GET['document_number'] ?? $_GET['nid'] ?? $_GET['nida'] ?? ''));
        $docType = strtoupper(trim((string) ($_GET['document_type'] ?? 'NID'))) ?: 'NID';
        $h360_proxy('citizen-lookup.php?document_number=' . urlencode($docNum) . '&document_type=' . urlencode($docType));
    }

    // ---- UPID generation per Medisoft rules (insurances/create_upids.php) ----
    // Registry documents (NID, PASSPORT…) → HIE getCitizen returns the real UPI.
    // Unknown/other documents → temporary UPID: 'TP' + yymmdd + 8-digit padded
    // next patient id - same format as formatNumberTemp(MAX(client_id)+1).
    if ($method === 'GET' && $route === 'upid-gen') {
        $docNum = trim((string) ($_GET['document_number'] ?? ''));
        $docType = strtoupper(trim((string) ($_GET['document_type'] ?? 'NID'))) ?: 'NID';
        $pdo = prep_pdo();
        $tempUpid = function () use ($pdo) {
            $next = (int) $pdo->query('SELECT COALESCE(MAX(patient_id),0)+1 FROM patients')->fetchColumn();
            return 'TP' . date('ymd') . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
        };
        // Registry lookup only for document types the HIE knows about
        if ($docNum !== '' && in_array($docType, ['NID', 'PASSPORT', 'UPI', 'TEMPID'], true)) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
                . rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/medisoft/prep/api/index.php'))), '/')
                . '/hearts360/api/citizen-lookup.php?document_number=' . urlencode($docNum)
                . '&document_type=' . urlencode($docType);
            if (session_status() === PHP_SESSION_NONE) { session_name('PHPSESSID'); @session_start(); }
            $sessId = session_id() ?: ($_COOKIE['PHPSESSID'] ?? '');
            if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_COOKIE => 'PHPSESSID=' . $sessId,
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            $j = json_decode((string) $resp, true);
            if ($code >= 200 && $code < 300 && !empty($j['ok']) && !empty($j['data'])) {
                $d = $j['data'];
                if (!empty($d['upid'])) {
                    prep_json(['ok' => true, 'upid' => $d['upid'], 'source' => 'registry', 'citizen' => $d]);
                }
                // citizen found but no UPI → still useful for prefilling names
                prep_json(['ok' => true, 'upid' => $tempUpid(), 'source' => 'temp', 'citizen' => $d]);
            }
            // Surface the real registry reason (not found, unreachable, config…) so
            // the UI doesn't claim "not found" when it is e.g. a connectivity issue
            $err = is_array($j) ? trim((string) ($j['error'] ?? '')) : '';
            prep_json(['ok' => true, 'upid' => $tempUpid(), 'source' => 'temp',
                'lookupError' => $err !== '' ? $err : 'Registry unreachable (HTTP ' . $code . ')']);
        }
        prep_json(['ok' => true, 'upid' => $tempUpid(), 'source' => 'temp']);
    }
    if ($method === 'GET' && str_starts_with($route, 'locations')) { $h360_proxy('locations.php?' . preg_replace('/^route=[^&]*&?/', '', $_SERVER['QUERY_STRING'] ?? '')); }
    if ($method === 'GET' && str_starts_with($route, 'patients-search')) { $h360_proxy('worklist.php?q=' . urlencode((string) ($_GET['q'] ?? ''))); }

    // ---- Health facilities list (same ncd_facilities hearts360 uses) ----
    if ($method === 'GET' && $route === 'facilities') {
        $pdo = prep_pdo();
        $rows = [];
        try {
            $rows = $pdo->query("SELECT id, name FROM ncd_facilities WHERE is_active = 1 ORDER BY name")->fetchAll();
        } catch (Throwable $e) { $rows = []; }
        prep_json(['ok' => true, 'facilities' => $rows]);
    }

    // ---- Register a new PrEP client - proxy to hearts360's api/patients.php
    //      so the same field handling + patient code/UPID logic applies ----
    if ($method === 'POST' && $route === 'register-client') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { prep_fail('Invalid JSON payload', 422); }
        $name = trim((string) ($body['fullName'] ?? $body['full_name'] ?? ''));
        if ($name === '') { prep_fail('Client name is required', 422); }

        $h360 = [
            'full_name' => $name,
            'sex' => $body['sex'] ?? null,
            'date_of_birth' => $body['dob'] ?? $body['date_of_birth'] ?? null,
            'phone' => $body['phone'] ?? null,
            'national_id' => $body['nationalId'] ?? $body['national_id'] ?? null,
            'province' => $body['province'] ?? null,
            'district' => $body['district'] ?? null,
            'sector' => $body['sector'] ?? null,
            'cell' => $body['cell'] ?? null,
            'village' => $body['village'] ?? null,
            'emergency_contact_name' => $body['emergencyContactName'] ?? null,
            'emergency_contact_phone' => $body['emergencyContactPhone'] ?? null,
            'emergency_contact_relation' => $body['emergencyContactRelation'] ?? null,
            'enrollment_date' => $body['enrollmentDate'] ?? null,
            'next_appointment_date' => $body['nextAppointmentDate'] ?? null,
            'patient_code' => $body['patientCode'] ?? null,
            'facility_id' => $body['facilityId'] ?? null,
            'assigned_provider' => $body['provider'] ?? null,
            'care_status' => $body['careStatus'] ?? 'active',
        ];
        $h360 = array_filter($h360, fn($v) => $v !== null && $v !== '');

        // Existing Medisoft client? (numeric patient code → patients.patient_id, or NIDA match)
        // Then DON'T create another identifier - reuse the patient file and just post to the worklist.
        $pdo = prep_pdo();
        $mpidPre = 0;
        $codeIn = trim((string) ($body['patientCode'] ?? ''));
        if ($codeIn !== '' && ctype_digit($codeIn)) {
            $mpidPre = (int) $pdo->query('SELECT patient_id FROM patients WHERE patient_id = ' . (int) $codeIn . ' LIMIT 1')->fetchColumn();
        }
        $nidaIn = trim((string) ($body['nationalId'] ?? ''));
        if (!$mpidPre && $nidaIn !== '') {
            $mpidPre = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote($nidaIn) . ' LIMIT 1')->fetchColumn();
        }
        // Existing patient found without a typed NIDA → read it back from the file so
        // national_id / UPID are not left empty in the PrEP registry row
        if ($mpidPre > 0 && $nidaIn === '') {
            $nidaIn = trim((string) $pdo->query('SELECT nida FROM patients WHERE patient_id = ' . (int) $mpidPre . ' LIMIT 1')->fetchColumn());
        }
        if ($mpidPre > 0) {
            // Registration re-visited the file - keep its address columns populated
            prep_backfill_address($pdo, $mpidPre, $body);
            prep_fill_patient_details($pdo, $mpidPre, $body);
            $svc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
            $dup = $pdo->prepare("SELECT mouvement_id, token FROM clientts WHERE client_id = ? AND date = CURDATE() AND discharge = 0 AND service_id = ? LIMIT 1");
            $dup->execute([$mpidPre, $svc]);
            $have = $dup->fetch();
            $token = null;
            if ($have) { $token = (int) $have['token']; }
            else {
                $token = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = CURDATE() AND service_id = ' . $svc)->fetchColumn();
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?, '', CURDATE(), NOW(), NOW(), 1, 0, 0, 0, NOW())")->execute([$mpidPre, $svc, $token]);
            }
            // Keep the PrEP registry row keyed to the SAME Medisoft identity (MS-<id>), not a new code.
            // If this person already has a PREP-code row, reuse that row instead of creating an MS- duplicate.
            try {
                $dobX = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['dob'] ?? '')) ? $body['dob'] : null;
                $sexX = strtoupper(substr((string) ($body['sex'] ?? ''), 0, 1)) ?: null;
                $upidIn = trim((string) ($body['upid'] ?? ''));
                $registryCode = 'MS-' . $mpidPre;
                $codeLookup = $pdo->prepare("SELECT patient_code FROM prep_clients
                    WHERE is_active = 1 AND entry_point = 'PrEP'
                      AND ((medisoft_patient_id IS NOT NULL AND medisoft_patient_id = ?)
                       OR (national_id <> '' AND national_id IN (?, ?)))
                    ORDER BY id LIMIT 1");
                $codeLookup->execute([$mpidPre, $nidaIn, $upidIn]);
                $registryCode = $codeLookup->fetchColumn() ?: $registryCode;
                $pdo->prepare("INSERT INTO prep_clients
                    (patient_code, full_name, sex, date_of_birth, phone, national_id, district, entry_point, medisoft_patient_id, status, is_active, created_at, updated_at)
                    VALUES (?,?,?,?,?,?,?,'PrEP',?,'active',1,NOW(),NOW())
                    ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), phone=VALUES(phone),
                        national_id=VALUES(national_id), medisoft_patient_id=VALUES(medisoft_patient_id), updated_at=NOW()")
                    ->execute([$registryCode, $name, $sexX, $dobX, trim((string) ($body['phone'] ?? '')),
                        $nidaIn ?: ($upidIn ?: null), trim((string) ($body['district'] ?? '')), $mpidPre]);
            } catch (Throwable $e) { error_log('[prep] existing-client persist: ' . $e->getMessage()); }
            prep_json(['ok' => true, 'existing' => true, 'medisoftPatientId' => $mpidPre,
                'patientCode' => (string) $mpidPre, 'worklistTicket' => $token,
                'nida' => $nidaIn, 'upid' => (trim((string) ($body['upid'] ?? '')) ?: $nidaIn),
                'message' => 'Existing Medisoft client - sent to worklist (no new identifier created)']);
        }

        // Call the same hearts360 endpoint (same UPID/code logic), forwarding the session
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . rtrim(dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/medisoft/prep/api/index.php'))), '/')
            . '/hearts360/api/patients.php';
        if (session_status() === PHP_SESSION_NONE) { session_name('PHPSESSID'); @session_start(); }
        $sessId = session_id() ?: ($_COOKIE['PHPSESSID'] ?? '');
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($h360),
            CURLOPT_TIMEOUT => 15,
            CURLOPT_COOKIE => 'PHPSESSID=' . $sessId,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $pj = json_decode((string) $resp, true);
        $h360ok = $code >= 200 && $code < 300 && !empty($pj['ok']);

        // Post the registered client into the PrEP worklist: medisoft `patients`
        // row (if missing) + a clientts ticket for the PrEP service (id 19).
        $pdo = prep_pdo();
        $posted = false;
        try {
            $sexMap = ['Female' => 2, 'Male' => 1, 'F' => 2, 'M' => 1];
            $sex = $sexMap[$body['sex'] ?? ''] ?? 0;
            $nida = trim((string) ($body['nationalId'] ?? ''));
            $first = trim((string) ($body['firstName'] ?? ''));
            $last = trim((string) ($body['lastName'] ?? ''));
            $beneficiary = trim($last . ' ' . $first) ?: $name;
            $dob = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['dob'] ?? '')) ? $body['dob'] : null;
            $upidInput = trim((string) ($body['upid'] ?? ''));
            $existingPrepClient = null;
            try {
                $idsToCheck = array_values(array_unique(array_filter([$nida, $upidInput])));
                if ($idsToCheck) {
                    $inIds = implode(',', array_fill(0, count($idsToCheck), '?'));
                    $st = $pdo->prepare("SELECT id, patient_code, medisoft_patient_id FROM prep_clients
                        WHERE is_active = 1 AND entry_point = 'PrEP' AND national_id <> '' AND national_id IN ($inIds)
                        ORDER BY id LIMIT 1");
                    $st->execute($idsToCheck);
                    $existingPrepClient = $st->fetch() ?: null;
                }
                if (!$existingPrepClient && $dob) {
                    $st = $pdo->prepare("SELECT id, patient_code, medisoft_patient_id FROM prep_clients
                        WHERE is_active = 1 AND entry_point = 'PrEP' AND date_of_birth = ?
                          AND LOWER(TRIM(full_name)) = ? ORDER BY id LIMIT 1");
                    $st->execute([$dob, prep_norm_key($name)]);
                    $existingPrepClient = $st->fetch() ?: null;
                }
            } catch (Throwable $e) { error_log('[prep] duplicate-client check: ' . $e->getMessage()); }
            $mpid = (int) ($existingPrepClient['medisoft_patient_id'] ?? 0);
            $existingPatient = false;
            // Reuse an existing Medisoft patient file: NIDA → exact name → name+phone
            if ($nida !== '') { $mpid = (int) $pdo->query("SELECT patient_id FROM patients WHERE nida = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
            if (!$mpid && $nida !== '') { $mpid = (int) $pdo->query("SELECT patient_id FROM patients WHERE beneficiary = " . $pdo->quote($nida) . " OR CAST(patient_id AS CHAR) = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
            if (!$mpid) {
                $mpid = (int) $pdo->query("SELECT patient_id FROM patients WHERE (beneficiary = " . $pdo->quote($beneficiary) .
                    " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . ") LIMIT 1")->fetchColumn();
            }
            $existingPatient = $mpid > 0;
            // Found by name/code without a typed NIDA → reuse the file's nida so the
            // PrEP registry keeps the client's identifier (UPID = nida below)
            if ($mpid > 0 && $nida === '') {
                $nida = trim((string) $pdo->query('SELECT nida FROM patients WHERE patient_id = ' . (int) $mpid . ' LIMIT 1')->fetchColumn());
            }
            // Same-name/existing file - fill missing address columns with the form's admin ids
            if ($existingPatient) { prep_backfill_address($pdo, $mpid, $body); }
            if (!$mpid) {
                $mpid = prep_insert_patient($pdo, [
                    'beneficiary' => $beneficiary, 'family_name' => $last ?: $name, 'given_name' => $first,
                    'sex' => $sex, 'age' => $dob, 'tel' => trim((string) ($body['phone'] ?? '')), 'nida' => $nida,
                    'village' => $body['adminVillageId'] ?? $body['village'] ?? '', 'cellule' => $body['adminCellId'] ?? $body['cell'] ?? '',
                    'sector' => $body['adminSectorId'] ?? $body['sector'] ?? '', 'district' => $body['adminDistrictId'] ?? $body['district'] ?? '',
                ]);
            }
            prep_fill_patient_details($pdo, $mpid, $body);
            $svc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
            $dup = $pdo->prepare("SELECT mouvement_id FROM clientts WHERE client_id = ? AND date = CURDATE() AND discharge = 0 AND service_id = ? LIMIT 1");
            $dup->execute([$mpid, $svc]);
            if ($dup->fetchColumn()) {
                $posted = $mpid; // already waiting - don't queue twice
            } else {
                $tok = (int) $pdo->query("SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = CURDATE() AND service_id = " . $svc)->fetchColumn();
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?, '', CURDATE(), NOW(), NOW(), 1, 0, 0, 0, NOW())")->execute([$mpid, $svc, $tok]);
                $posted = $mpid;
            }
        } catch (Throwable $e) { error_log('[prep] worklist post: ' . $e->getMessage()); }

        // Persist the PrEP client too - stores the registry UPID as national_id so
        // it can become the client's UIC in the visit form, with address fields.
        $pcodeUsed = '';
        $prepPersisted = false;
        try {
            $upid = ($upidInput ?? trim((string) ($body['upid'] ?? ''))) ?: $nida;
            // Existing registry client → reuse its patient_code (no duplicate row);
            // otherwise an existing Medisoft patient uses MS-<id>, and a brand-new
            // file keeps the generated PrEP code.
            $pcode = !empty($existingPrepClient['patient_code'])
                ? $existingPrepClient['patient_code']
                : (!empty($existingPatient)
                    ? 'MS-' . $mpid
                    : (trim((string) ($body['patientCode'] ?? '')) ?: ('PREP-' . str_pad((string) (((int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM prep_clients')->fetchColumn()) + 1), 5, '0', STR_PAD_LEFT))));
            $pcodeUsed = $pcode;
            $sexL = strtoupper(substr((string) ($body['sex'] ?? ''), 0, 1)) ?: null;
            $hp = $pdo->prepare("INSERT INTO prep_clients
                (patient_code, full_name, sex, date_of_birth, phone, national_id, district, entry_point, medisoft_patient_id, status, is_active, created_at, updated_at)
                VALUES (?,?,?,?,?,?,?,'PrEP',?,'active',1,NOW(),NOW())
                ON DUPLICATE KEY UPDATE full_name=VALUES(full_name), sex=VALUES(sex), date_of_birth=VALUES(date_of_birth),
                    phone=VALUES(phone), national_id=VALUES(national_id), district=VALUES(district),
                    medisoft_patient_id=VALUES(medisoft_patient_id), updated_at=NOW()");
            $hp->execute([$pcode, $name, $sexL, $dob, trim((string) ($body['phone'] ?? '')), $upid,
                trim((string) ($body['district'] ?? '')), $posted ?: null]);
            $prepPersisted = true;
        } catch (Throwable $e) { error_log('[prep] client persist: ' . $e->getMessage()); }

        if ($h360ok) {
            prep_json(['ok' => true, 'id' => $pj['id'] ?? $pj['data']['id'] ?? null,
                'patientCode' => $pcodeUsed ?: ($pj['patient_code'] ?? $pj['data']['patient_code'] ?? ($body['patientCode'] ?? null)),
                'existing' => !empty($existingPatient) || !empty($existingPrepClient), 'medisoftPatientId' => $posted ?: null,
                'nida' => $nida ?? '', 'upid' => $upid ?? '',
                'worklistTicket' => $posted ?: null]);
        }
        // hearts360 may be unreachable, but the module registry row was already
        // persisted above - return it instead of creating the duplicate fallback row.
        if ($prepPersisted) {
            prep_json(['ok' => true, 'id' => null, 'patientCode' => $pcodeUsed,
                'existing' => !empty($existingPatient) || !empty($existingPrepClient), 'medisoftPatientId' => $posted ?: null,
                'nida' => $nida ?? '', 'upid' => $upid ?? '',
                'worklistTicket' => $posted ?: null]);
        }
        // Last-resort fallback only when the registry persist itself failed.
        $pdo = prep_pdo();
        $dob = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['dob'] ?? '')) ? $body['dob'] : null;
        $code = 'PREP-' . str_pad((string) (((int) $pdo->query('SELECT COALESCE(MAX(id),0) FROM prep_clients')->fetchColumn()) + 1), 5, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("INSERT INTO prep_clients
            (patient_code, full_name, sex, date_of_birth, phone, national_id, district, entry_point, status, is_active, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'PrEP', 'active', 1, NOW(), NOW())");
        $stmt->execute([
            $code, $name, trim((string) ($body['sex'] ?? '')), $dob,
            substr(trim((string) ($body['phone'] ?? '')), 0, 20),
            trim((string) ($body['nationalId'] ?? '')),
            trim((string) ($body['district'] ?? '')),
        ]);
        prep_json(['ok' => true, 'id' => (int) $pdo->lastInsertId(), 'patientCode' => $code,
            'existing' => !empty($existingPatient) || !empty($existingPrepClient), 'medisoftPatientId' => $posted ?: null,
            'worklistTicket' => $posted ?: null]);
    }

    // ---- Delete a record ----
    if ($method === 'POST' && $route === 'records/delete') {
        $body = json_decode(file_get_contents('php://input'), true);
        $id = trim((string) ($body['id'] ?? ''));
        if ($id === '') { prep_fail('id required', 422); }
        $pdo = prep_pdo();
        $stmt = $pdo->prepare("DELETE FROM prep_records WHERE id = ? AND workflow_type = ?");
        $stmt->execute([$id, PREP_TYPE]);
        prep_json(['ok' => true]);
    }

    // ---- Exit a client from the PrEP program ----
    // Exit types → prep_clients.status (hearts360 care-status vocabulary) + Code N outcome
    if ($method === 'POST' && $route === 'exit-client') {
        $body = prep_body();
        $exitMap = [
            'died' => ['deceased', '5. Died', 'Died'],
            'lost' => ['lost_to_follow_up', '3. Lost to follow up', 'Lost to follow-up'],
            'transfer' => ['transferred', '4. Transferred out, specify', 'Transfer out'],
            'seroconversion' => ['seroconverted', '6. Seroconversion', 'Seroconversion (HIV+) - sent to HIV Clinic'],
            'discontinuation' => ['discontinued', '2. Stopped', 'Discontinuation'],
            'refused' => ['dropped_out', '7. Refused', 'Refused'],
        ];
        $norm = ['death' => 'died', 'deceased' => 'died', 'ltfu' => 'lost', 'lost_to_follow_up' => 'lost',
            'lost to follow-up' => 'lost', 'transfer_out' => 'transfer', 'transferred' => 'transfer',
            'transferred out' => 'transfer', 'refuse' => 'refused', 'refuse_medication' => 'refused',
            'seroconverted' => 'seroconversion', 'hiv_positive' => 'seroconversion', 'hiv+' => 'seroconversion',
            'discontinue' => 'discontinuation', 'discontinued' => 'discontinuation', 'stopped' => 'discontinuation'];
        $type = strtolower(trim((string) ($body['exitType'] ?? '')));
        $type = $norm[$type] ?? $type;
        if (!isset($exitMap[$type])) { prep_fail('exitType must be one of: died, lost, transfer, seroconversion, discontinuation, refused', 422); }
        [$status, $outcome, $label] = $exitMap[$type];

        $exitDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['exitDate'] ?? '')) ? $body['exitDate'] : date('Y-m-d');
        $destination = trim((string) ($body['destination'] ?? ''));
        if ($type === 'transfer' && $destination === '') { prep_fail('Destination is required for a Transfer out exit', 422); }
        if ($destination !== '') { $outcome .= ' - ' . $destination; }
        $notes = trim((string) ($body['notes'] ?? ''));
        $clientKey = trim((string) ($body['clientKey'] ?? ''));
        $uic = trim((string) ($body['uic'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));
        if ($clientKey === '' && $uic === '' && $name === '') { prep_fail('A client is required - select a client first', 422); }

        $pdo = prep_pdo();
        // Mark the registered PrEP client with the exit care-status
        $hp = null;
        $codes = array_values(array_unique(array_filter([$clientKey, $uic])));
        if ($codes) {
            $in = implode(',', array_fill(0, count($codes), '?'));
            $st = $pdo->prepare("SELECT id, full_name, patient_code, medisoft_patient_id FROM prep_clients
                WHERE patient_code IN ($in) OR (national_id <> '' AND national_id IN ($in)) ORDER BY id LIMIT 1");
            $st->execute(array_merge($codes, $codes));
            $hp = $st->fetch() ?: null;
        }
        if ($hp) {
            $pdo->prepare('UPDATE prep_clients SET status = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$status, $hp['id']]);
            if ($name === '') { $name = (string) $hp['full_name']; }
            if ($clientKey === '') { $clientKey = (string) $hp['patient_code']; }
        }

        // Close any open PrEP worklist ticket for this client
        try {
            $mpid = (int) ($hp['medisoft_patient_id'] ?? 0);
            if ($mpid <= 0 && preg_match('/^MS-(\d+)$/', $clientKey, $m)) { $mpid = (int) $m[1]; }
            if ($mpid > 0) {
                $svc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
                $pdo->prepare("UPDATE clientts SET discharge = 1, token_end = NOW() WHERE client_id = ? AND service_id = ? AND discharge = 0")
                    ->execute([$mpid, $svc]);
            }
        } catch (Throwable $e) { /* optional cleanup */ }

        // Audit trail: an exit record on the PrEP register
        $data = array_filter([
            'prepClientKey' => $clientKey,
            'prepClientName' => $name,
            'prepUic' => $uic !== '' ? $uic : $clientKey,
            'prepVisitDate' => $exitDate,
            'prepVisitType' => 'Exit from PrEP Program',
            'prepClientOutcome' => $outcome,
            'prepExitType' => $type,
            'prepExitDate' => $exitDate,
            'prepExitDestination' => $destination,
            'prepExitHivStatus' => trim((string) ($body['hivStatus'] ?? '')),
            'prepExitHivStatusDate' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['hivStatusDate'] ?? '')) ? $body['hivStatusDate'] : '',
            'prepExitNotes' => $notes,
            'prepVisitComment' => $notes,
        ], fn ($v) => $v !== '' && $v !== null);
        $id = 'PREP-EXIT-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        $stmt = $pdo->prepare("INSERT INTO prep_records
            (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (:id, :client_id, :type, :rdate, 'Final', :pname, :summary, :djson)");
        $stmt->execute([
            'id' => $id, 'client_id' => $hp ? (int) $hp['id'] : null, 'type' => PREP_TYPE,
            'rdate' => $exitDate, 'pname' => $name,
            'summary' => 'Exit from care - ' . $label . ($destination !== '' ? ' → ' . $destination : ''),
            'djson' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        prep_json(['ok' => true, 'id' => $id, 'status' => $status, 'outcome' => $outcome,
            'label' => $label, 'clientUpdated' => (bool) $hp]);
    }

    // ---- Resume an exited client back into the PrEP program ----
    if ($method === 'POST' && $route === 'resume-client') {
        $body = prep_body();
        $clientKey = trim((string) ($body['clientKey'] ?? ''));
        $uic = trim((string) ($body['uic'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));
        if ($clientKey === '' && $uic === '' && $name === '') { prep_fail('A client is required', 422); }

        $pdo = prep_pdo();
        $hp = null;
        $codes = array_values(array_unique(array_filter([$clientKey, $uic])));
        if ($codes) {
            $in = implode(',', array_fill(0, count($codes), '?'));
            $st = $pdo->prepare("SELECT id, full_name, patient_code, medisoft_patient_id, status FROM prep_clients
                WHERE patient_code IN ($in) OR (national_id <> '' AND national_id IN ($in)) ORDER BY id LIMIT 1");
            $st->execute(array_merge($codes, $codes));
            $hp = $st->fetch() ?: null;
        }
        $prevStatus = strtolower((string) ($hp['status'] ?? ''));
        if ($hp) {
            $pdo->prepare("UPDATE prep_clients SET status = 'active', updated_at = NOW() WHERE id = ?")
                ->execute([$hp['id']]);
            if ($name === '') { $name = (string) $hp['full_name']; }
            if ($clientKey === '') { $clientKey = (string) $hp['patient_code']; }
        }

        // Audit trail: a resume record - '1. Active' overrides the exit as the latest outcome
        $resumeDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : date('Y-m-d');
        $data = array_filter([
            'prepClientKey' => $clientKey,
            'prepClientName' => $name,
            'prepUic' => $uic !== '' ? $uic : $clientKey,
            'prepVisitDate' => $resumeDate,
            'prepVisitType' => 'Resumed to PrEP Program',
            'prepClientOutcome' => '1. Active',
            'prepPreviousExitStatus' => $prevStatus,
            'prepResumeReason' => trim((string) ($body['reason'] ?? '')),
        ], fn ($v) => $v !== '' && $v !== null);
        $id = 'PREP-RESUME-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        $stmt = $pdo->prepare("INSERT INTO prep_records
            (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (:id, :client_id, :type, :rdate, 'Final', :pname, :summary, :djson)");
        $stmt->execute([
            'id' => $id, 'client_id' => $hp ? (int) $hp['id'] : null, 'type' => PREP_TYPE,
            'rdate' => $resumeDate, 'pname' => $name,
            'summary' => 'Resumed to PrEP Program' . ($prevStatus !== '' ? ' (was ' . $prevStatus . ')' : ''),
            'djson' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        prep_json(['ok' => true, 'id' => $id, 'status' => 'active',
            'previousStatus' => $prevStatus, 'clientUpdated' => (bool) $hp]);
    }

    // ---- Worklist: today's walk-in tickets (clientts) + PrEP appointments due ----
    if ($method === 'GET' && ($route === 'worklist' || $route === 'queue')) {
        $pdo = prep_pdo();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
        $rows = [];
        // Walk-in / reception tickets for the selected day - PrEP service only
        try {
            $svcId = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
            $stmt = $pdo->prepare("SELECT t.mouvement_id AS ticket_id, t.client_id, t.token, t.service_id,
                    s.service, t.discharge, t.token_start,
                    COALESCE(NULLIF(c.beneficiary,''), NULLIF(pa.beneficiary,''), NULLIF(TRIM(CONCAT_WS(' ', pa.family_name, pa.given_name)), ''), p.full_name) AS client_name,
                    COALESCE(NULLIF(c.sex,''), NULLIF(pa.sex,''), p.sex) AS gender,
                    p.date_of_birth AS dob, COALESCE(c.age, pa.age) AS age,
                    COALESCE(NULLIF(c.tel,''), NULLIF(pa.tel,''), p.phone) AS phone, COALESCE(c.nida, pa.nida) AS nida,
                    (SELECT COUNT(*) FROM orders lo WHERE lo.client_id = t.client_id AND lo.date = t.date
                        AND lo.type = 'laboratoire' AND COALESCE(lo.deleted,0) = 0
                        AND COALESCE(lo.done,0) = 0 AND COALESCE(lo.discharge,0) < 2) AS lab_pending,
                    (SELECT COUNT(*) FROM prep_records w
                        JOIN prep_clients hp ON hp.id = w.client_id
                        WHERE w.workflow_type = 'prep-management' AND w.record_date = t.date
                        AND hp.medisoft_patient_id = t.client_id) AS visit_today
                FROM clientts t
                JOIN services s ON s.id = t.service_id
                LEFT JOIN clients c ON c.client_id = t.client_id
                LEFT JOIN patients pa ON pa.patient_id = t.client_id
                LEFT JOIN prep_clients p ON p.id = (SELECT MAX(p2.id) FROM prep_clients p2 WHERE p2.medisoft_patient_id = t.client_id)
                WHERE t.date = ? AND t.service_id = ? AND (t.deleted = 0 OR t.deleted IS NULL)
                ORDER BY t.token_start ASC, t.mouvement_id ASC LIMIT 500");
            $stmt->execute([$date, $svcId]);
            foreach ($stmt->fetchAll() as $r) {
                $rows[] = [
                    'source' => 'ticket',
                    'ticket_id' => (int) $r['ticket_id'],
                    'client_id' => (int) $r['client_id'],
                    'client_name' => $r['client_name'] ?? '',
                    'gender' => $r['gender'] ?? '',
                    'dob' => $r['dob'] ?: (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($r['age'] ?? '')) ? $r['age'] : ''),
                    'age' => '',
                    'phone' => $r['phone'] ?? '',
                    'nida' => $r['nida'] ?? '',
                    'service' => $r['service'] ?? '',
                    'token' => $r['token'] ?? '',
                    'time' => $r['token_start'] ?? '',
                    'status' => ((int) ($r['lab_pending'] ?? 0)) > 0 ? 'In lab'
                        : (((int) $r['discharge'] === 1) ? 'Served'
                        : (((int) ($r['visit_today'] ?? 0)) > 0 ? 'In service' : 'Waiting')),
                ];
            }
        } catch (Throwable $e) { /* clientts/clients not available */ }

        // PrEP follow-up appointments due on the selected day (from our records)
        foreach (prep_records_all() as $r) {
            $d = $r['data'];
            $rv = $d['nextAppointmentDate'] ?? '';
            if ($rv !== $date) { continue; }
            $rows[] = [
                'source' => 'appointment',
                'ticket_id' => null,
                'client_id' => $r['clientId'],
                'client_name' => $d['prepClientName'] ?? $r['clientName'] ?? $r['patientName'] ?? '',
                'gender' => $d['prepSex'] ?? $r['clientSex'] ?? '',
                'dob' => $d['prepDateOfBirth'] ?? $r['clientDob'] ?? '',
                'phone' => $d['prepPhonePrimary'] ?? '',
                'nida' => '',
                'service' => 'PrEP follow-up',
                'token' => $d['prepMonthNumber'] ?? '',
                'time' => '',
                'status' => 'Expected',
                'uic' => $d['prepUic'] ?? '',
            ];
        }
        $stats = [
            'total' => count($rows),
            'waiting' => count(array_filter($rows, fn($x) => !in_array($x['status'], ['Served', 'Expected'], true))),
            'served' => count(array_filter($rows, fn($x) => $x['status'] === 'Served')),
            'expected' => count(array_filter($rows, fn($x) => $x['status'] === 'Expected')),
        ];
        prep_json(['ok' => true, 'date' => $date, 'worklist' => $rows, 'stats' => $stats]);
    }

    // ---- Demo data: seed / reset (admin) — disabled in production ----
    if ($method === 'POST' && ($route === 'admin/seed-demo' || $route === 'admin/reset-demo')) {
        prep_json(['ok' => false, 'error' => 'Demo data tools are disabled'], 403);
        $pdo = prep_pdo();
        if ($route === 'admin/reset-demo') {
            $n1 = $pdo->exec("DELETE FROM prep_records WHERE workflow_type = 'prep-management' AND data_json LIKE '%\"_demo\":true%'");
            $n2 = $pdo->exec("DELETE FROM prep_clients WHERE patient_code LIKE 'DEMO-%'");
            prep_json(['ok' => true, 'deletedRecords' => $n1, 'deletedClients' => $n2]);
        }

        // Curated cohort - each client exercises a different dashboard widget:
        //   - all 3 PrEP options, all key-population groups, both sexes
        //   - visits spread over the last ~7 months (rising monthly trend)
        //   - mostly good adherence + 2 poor-adherence visits (attention list)
        //   - 1 seroconversion (HIV+ -> Sent to HIV Clinic), 1 lost to follow-up, 1 transfer out
        //   - upcoming RVs + 2 overdue RVs (defaulter tracing)
        // visits: [monthsAgo, visitNo, adherence, hivResult, outcome, nextApptDays]
        $G = '1. Good'; $NEG = 'N - Negative'; $ACT = '1. Active';
        $people = [
            ['Uwase', 'Nadine', 'F', 'AGYW', '1. Oral PrEP (TDF+3TC)', 24, 'active', [
                [6.0, 'M0', '', $NEG, '', 0], [5.0, 'M1', $G, $NEG, '', 0], [3.0, 'M3', $G, $NEG, '', 0], [0.2, 'M6', $G, $NEG, $ACT, 14]]],
            ['Mugisha', 'Eric', 'M', 'MSM', '1. Oral PrEP (TDF+3TC)', 27, 'active', [
                [5.0, 'M0', '', $NEG, '', 0], [4.0, 'M1', $G, $NEG, '', 0], [2.0, 'M3', $G, $NEG, $ACT, 28]]],
            ['Nyirahabimana', 'Claudine', 'F', 'FSW', '2. CAB LA', 29, 'active', [
                [4.0, 'M0', '', $NEG, '', 0], [3.0, 'M1', $G, $NEG, '', 0], [1.0, 'M3', $G, $NEG, $ACT, 10]]],
            ['Habimana', 'Jean', 'M', 'SDC', '1. Oral PrEP (TDF+3TC)', 35, 'active', [
                [6.0, 'M0', '', $NEG, '', 0], [5.0, 'M1', $G, $NEG, '', 0], [2.0, 'M3', '2. Poor', $NEG, $ACT, -9]]],
            ['Umutoni', 'Diane', 'F', 'Index sexual partner', '2. CAB LA', 22, 'active', [
                [3.0, 'M0', '', $NEG, '', 0], [2.0, 'M1', $G, $NEG, '', 0], [0.4, 'M3', $G, $NEG, $ACT, 7]]],
            ['Niyonkuru', 'Patrick', 'M', 'MSM', '3. LEN', 31, 'active', [
                [7.0, 'M0', '', $NEG, '', 0], [1.0, 'M6', $G, $NEG, $ACT, 30]]],
            ['Ishimwe', 'Grace', 'F', 'AGYW', '1. Oral PrEP (TDF+3TC)', 20, 'active', [
                [2.0, 'M0', '', $NEG, '', 0], [1.0, 'M1', $G, $NEG, $ACT, 21]]],
            ['Bizimana', 'Theo', 'M', 'Other high risk', '2. CAB LA', 33, 'active', [
                [1.0, 'M0', '', $NEG, $ACT, 25]]],
            ['Mukamana', 'Josiane', 'F', 'FSW', '1. Oral PrEP (TDF+3TC)', 26, 'seroconverted', [
                [4.0, 'M0', '', $NEG, '', 0], [3.0, 'M1', $G, $NEG, '', 0],
                [0.15, 'M3', $G, 'P - Positive', '6. Seroconversion', 0]]],
            ['Ndayisenga', 'Eric', 'M', 'MSM', '1. Oral PrEP (TDF+3TC)', 28, 'lost_to_follow_up', [
                [5.0, 'M0', '', $NEG, '', 0], [4.0, 'M1', $G, $NEG, '3. Lost to follow up', -45]]],
            ['Uwimana', 'Sandrine', 'F', 'SDC', '1. Oral PrEP (TDF+3TC)', 30, 'transferred', [
                [3.0, 'M0', '', $NEG, '', 0], [2.0, 'M1', $G, $NEG, '4. Transferred out - CHUK Kigali', 0]]],
            ['Nshuti', 'Kevin', 'M', 'MSM', '1. Oral PrEP (TDF+3TC)', 23, 'active', [
                [1.0, 'M0', '', $NEG, '', 0], [0.1, 'M1', '2. Poor', $NEG, $ACT, 18]]],
        ];
        $clients = 0; $visits = 0;
        $ins = $pdo->prepare("INSERT INTO prep_records (id, client_id, workflow_type, record_date, status, patient_name, summary, data_json)
            VALUES (?, ?, 'prep-management', ?, 'Final', ?, ?, ?)");
        $cli = $pdo->prepare("INSERT IGNORE INTO prep_clients (patient_code, full_name, sex, date_of_birth, phone, national_id, district, entry_point, status, is_active, created_at, updated_at)
            VALUES (?,?,?,?,?,?,'Gasabo','PrEP',?,1,NOW(),NOW())");

        foreach ($people as $i => $n) {
            [$last, $first, $sex, $pop, $option, $age, $hpStatus, $vlist] = $n;
            $full = "$first $last";
            $code = 'DEMO-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT);
            $upid = '119' . str_pad((string) (8000000000000000 + $i * 7919), 16, '0', STR_PAD_LEFT);
            $dob = date('Y-m-d', strtotime("-$age years -" . ($i * 37) . ' days'));
            $phone = '078' . str_pad((string) (1000000 + $i * 111111), 8, '0', STR_PAD_LEFT);
            try { $cli->execute([$code, $full, $sex, $dob, $phone, $upid, $hpStatus]); $clients++; } catch (Throwable $e) {}

            $firstVisitDate = date('Y-m-d', strtotime('-' . (int) round($vlist[0][0] * 30) . ' days'));
            foreach ($vlist as $v => $vv) {
                [$monthsAgo, $vno, $adh, $hiv, $outcome, $naDays] = $vv;
                $daysAgo = max(1, (int) round($monthsAgo * 30));
                $vdate = date('Y-m-d', strtotime("-$daysAgo days"));
                $isFirst = $v === 0;
                $sero = $outcome === '6. Seroconversion';
                $d = [
                    '_demo' => true,
                    'prepRegistrationDate' => $firstVisitDate,
                    'prepRegistrationNumber' => 'DEMO' . ($i + 1),
                    'prepEntryPoint' => ['ART services', '2. VCT', '5. OPD', '9. Community health services'][$i % 4],
                    'prepClientName' => $full, 'prepUic' => $upid,
                    'prepResidenceProvince' => 'Kigali City', 'prepResidenceDistrict' => 'Gasabo',
                    'prepResidenceSector' => 'Kinyinya', 'prepResidenceCell' => 'Gasharu', 'prepResidenceVillage' => 'Agatare',
                    'prepPhonePrimary' => $phone,
                    'prepDateOfBirth' => $dob, 'prepSex' => $sex,
                    'prepMaritalStatus' => ['S - Single', 'M - Married', 'C - Coabiting'][$i % 3],
                    'prepLivesWith' => '2. Lives with parents/family members',
                    'prepEducationLevel' => ['2. Primary', '3. Secondary', '4. University'][$i % 3],
                    'prepOccupationCategory' => '9. Domestic worker',
                    'prepBaselineWeight' => 50 + $i * 3,
                    'prepVisitPhase' => $isFirst ? 'Initiation' : 'Follow up',
                    'prepVisitDate' => $vdate,
                    'prepVisitType' => $isFirst ? '1. New enrollment/Initiation' : '2. Follow up',
                    'prepFollowupOption' => $isFirst ? '' : '1. Continuation',
                    'prepPopulationGroups' => [$pop],
                    'prepCurrentAge' => $age, 'prepCurrentWeight' => 50 + $i * 3,
                    'prepPreviousHivResult' => $NEG,
                    'prepPreviousHivTestDate' => date('Y-m-d', strtotime($vdate . ' -90 days')),
                    'prepHivTestResult' => $hiv,
                    'prepSexualIntercourse6Months' => 'Y - Yes',
                    'prepHighRiskSexualBehaviours' => ['3. Inconsistent condom use'],
                    'prepStiSymptomsScreening' => ['16. None'],
                    'prepChronicDisease' => 'N - No', 'prepOnRequest' => 'Y - Yes',
                    'prepSelectedOption' => $option,
                    'prepWillingness' => 'Y - Yes',
                    'prepInitiationDate' => $firstVisitDate,
                    'prepVisitNumber' => $vno,
                    'prepAdherence' => $adh,
                    'prepNonAdherenceReasons' => $adh === '2. Poor' ? ['11. Travelled'] : [],
                    'prepEligibilityStatus' => $sero ? 'N - No' : 'Y - Yes',
                    'prepIneligibilityReason' => $sero ? '2. Seroconversion' : '',
                    'nextAppointmentDate' => $naDays !== 0 ? date('Y-m-d', strtotime(($naDays > 0 ? '+' : '') . "$naDays days")) : '',
                    'prepNextVisitDate' => $naDays > 0 ? date('Y-m-d', strtotime("+$naDays days")) : '',
                    'prepClientOutcome' => $outcome,
                ];
                $ins->execute(['PREP-DEMO-' . ($i + 1) . '-' . $v, null, $vdate, $full, $outcome ?: $ACT, json_encode($d)]);
                $visits++;
            }
        }
        prep_json(['ok' => true, 'clients' => $clients, 'visits' => $visits]);
    }

    // ---- Transfer an HIV-positive client to the HIV Care (ARV) enrollment queue ----
    if ($method === 'POST' && $route === 'transfer-to-hiv') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { prep_fail('Invalid JSON payload', 422); }
        $pdo = prep_pdo();
        $name = trim((string) ($body['name'] ?? ''));
        $nida = trim((string) ($body['nida'] ?? ''));
        $mpid = 0;
        try {
            if ($nida !== '') { $mpid = (int) $pdo->query("SELECT patient_id FROM patients WHERE nida = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
            if (!$mpid && $name !== '') { $mpid = (int) $pdo->query("SELECT patient_id FROM patients WHERE beneficiary = " . $pdo->quote($name) . " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . " LIMIT 1")->fetchColumn(); }
            if (!$mpid) {
                $sexMap = ['Female' => 2, 'Male' => 1, 'F' => 2, 'M' => 1];
                $sex = $sexMap[$body['sex'] ?? ''] ?? 0;
                $dob = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['dob'] ?? '')) ? $body['dob'] : '';
                $mpid = prep_insert_patient($pdo, ['beneficiary' => $name, 'sex' => $sex, 'age' => $dob, 'tel' => trim((string) ($body['phone'] ?? '')), 'nida' => $nida]);
            }
            $svc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%ARV%' LIMIT 1")->fetchColumn() ?: 6);
            $dup = $pdo->prepare("SELECT mouvement_id FROM clientts WHERE client_id = ? AND date = CURDATE() AND discharge = 0 AND service_id = ? LIMIT 1");
            $dup->execute([$mpid, $svc]);
            $already = (bool) $dup->fetchColumn();
            if (!$already) {
                $tok = (int) $pdo->query("SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = CURDATE() AND service_id = " . $svc)->fetchColumn();
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?, '', CURDATE(), NOW(), NOW(), 1, 0, 0, 0, NOW())")->execute([$mpid, $svc, $tok]);
            }
            prep_json(['ok' => true, 'medisoftPatientId' => $mpid, 'alreadyQueued' => $already, 'service' => 'ARV']);
        } catch (Throwable $e) {
            prep_fail('Transfer failed: ' . $e->getMessage(), 500);
        }
    }

    // ---- Post an existing Medisoft client onto today's PrEP worklist ----

    // ---- Internal orientation - same write path as OPD service 1
    //      (APIs/opd/internal_transfer.php): put the client on another service's
    //      worklist (clientts) and log it in internal_transfers, without opening
    //      the destination service.
    if ($method === 'GET' && $route === 'services') {
        $pdo = prep_pdo();
        $rows = $pdo->query('SELECT id, service FROM services WHERE id NOT IN (12,16,17) ORDER BY service ASC')->fetchAll(PDO::FETCH_ASSOC);
        prep_json(['ok' => true, 'services' => array_map(static fn ($r) => ['id' => (int) $r['id'], 'name' => (string) $r['service']], $rows)]);
    }

    if ($method === 'POST' && $route === 'orient-client') {
        $body = prep_body();
        $pdo = prep_pdo();
        $mpid = (int) ($body['clientId'] ?? $body['patientId'] ?? $body['medisoftPatientId'] ?? 0);
        $uic  = trim((string) ($body['uic'] ?? $body['nida'] ?? ''));
        $name = trim((string) ($body['name'] ?? ''));
        if ($mpid <= 0 && $uic !== '') {
            $mpid = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote($uic) . ' LIMIT 1')->fetchColumn();
            if ($mpid <= 0) { try { $mpid = (int) $pdo->query('SELECT patient_id FROM upid_patients WHERE upid = ' . $pdo->quote($uic) . ' LIMIT 1')->fetchColumn(); } catch (Throwable $e) {} }
        }
        if ($mpid <= 0 && $name !== '') {
            $mpid = (int) $pdo->query('SELECT patient_id FROM patients WHERE beneficiary = ' . $pdo->quote($name) . ' OR CONCAT_WS(" ", family_name, given_name) = ' . $pdo->quote($name) . ' LIMIT 1')->fetchColumn();
        }
        $toSvc  = (int) ($body['toServiceId'] ?? 0);
        $reason = trim((string) ($body['reason'] ?? ''));
        if ($mpid <= 0)      { prep_fail('A valid Medisoft client is required - pick a client first', 422); }
        if ($toSvc <= 0)     { prep_fail('Choose the service to orient the client to', 422); }
        if ($reason === '')  { prep_fail('A reason is required for every orientation', 422); }
        $date = date('Y-m-d');
        if (session_status() === PHP_SESSION_NONE) { @session_name('PHPSESSID'); @session_start(); }
        $uid = (int) ($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0) ?: 1;
        if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
        try {
            $dup = $pdo->prepare('SELECT mouvement_id, token FROM clientts WHERE client_id = ? AND date = ? AND service_id = ? AND discharge = 0 LIMIT 1');
            $dup->execute([$mpid, $date, $toSvc]);
            $have = $dup->fetch(PDO::FETCH_ASSOC);
            $tok = null; $visit = null; $already = (bool) $have;
            if ($have) { $tok = (int) $have['token']; }
            else {
                $tok = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = ' . $pdo->quote($date) . ' AND service_id = ' . $toSvc)->fetchColumn();
                $fosaid = str_pad((string) (int) ($pdo->query('SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1')->fetchColumn() ?: 0), 4, '0', STR_PAD_LEFT);
                $visit = 'v-' . date('ymd', strtotime($date)) . '-' . $fosaid . '-' . str_pad((string) $mpid, 6, '0', STR_PAD_LEFT);
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?,?,?, NOW(), NOW(), ?, 0, 0, 0, NOW())")->execute([$mpid, $toSvc, $tok, $visit, $date, $uid]);
            }
            $fromSvc = (int) ($body['fromServiceId'] ?? 0);
            if ($fromSvc <= 0) { $fromSvc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 0); }
            $pdo->prepare('INSERT INTO internal_transfers (client_id, from_service_id, to_service_id, transfer_date, transfer_reason, transferred_by) VALUES (?,?,?,?,?,?)')
                ->execute([(string) $mpid, ($fromSvc ?: null), $toSvc, $date, $reason, $uid]);
            $svcName = (string) ($pdo->query('SELECT service FROM services WHERE id = ' . $toSvc . ' LIMIT 1')->fetchColumn() ?: ('#' . $toSvc));
            prep_json(['ok' => true, 'alreadyQueued' => $already, 'ticket' => $tok, 'service' => $svcName, 'visitCode' => $visit]);
        } catch (Throwable $e) { prep_fail('Orientation failed: ' . $e->getMessage(), 500); }
    }

    if ($method === 'POST' && $route === 'worklist/add') {
        $body = prep_body();
        $pdo = prep_pdo();
        $mpid = (int) ($body['clientId'] ?? $body['patientId'] ?? 0);
        // resolve by nida or name if no numeric id
        if ($mpid <= 0) {
            $nida = trim((string) ($body['nida'] ?? ''));
            if ($nida !== '') { $mpid = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote($nida) . ' LIMIT 1')->fetchColumn(); }
        }
        if ($mpid <= 0) { prep_fail('A valid Medisoft client is required', 422); }
        // Ensure a PrEP registry row exists carrying the client's identifiers -
        // nida/UPID backfilled from the patient file when not supplied
        try {
            $prow = $pdo->query('SELECT beneficiary, nida, sex, age, tel FROM patients WHERE patient_id = ' . (int) $mpid . ' LIMIT 1')->fetch() ?: [];
            $pnida = trim((string) ($body['nida'] ?? '')) ?: trim((string) ($prow['nida'] ?? ''));
            $upid = trim((string) ($body['upid'] ?? '')) ?: $pnida;
            $pname = trim((string) ($body['name'] ?? '')) ?: trim((string) ($prow['beneficiary'] ?? ''));
            $sexX = strtoupper(substr((string) ($body['sex'] ?? ''), 0, 1)) ?: null;
            $dobRaw = trim((string) ($body['dob'] ?? '')) ?: trim((string) ($prow['age'] ?? ''));
            $dobX = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobRaw) ? $dobRaw : null;
            $pdo->prepare("INSERT INTO prep_clients
                (patient_code, full_name, sex, date_of_birth, phone, national_id, entry_point, medisoft_patient_id, status, is_active, created_at, updated_at)
                VALUES (?,?,?,?,?,?,'PrEP',?,'active',1,NOW(),NOW())
                ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),
                    national_id=IF(national_id IS NULL OR national_id='', VALUES(national_id), national_id),
                    medisoft_patient_id=VALUES(medisoft_patient_id), updated_at=NOW()")
                ->execute(['MS-' . $mpid, $pname, $sexX, $dobX,
                    trim((string) ($body['phone'] ?? '')) ?: trim((string) ($prow['tel'] ?? '')),
                    $upid ?: null, $mpid]);
        } catch (Throwable $e) { error_log('[prep] worklist/add registry: ' . $e->getMessage()); }
        $svc = (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
        $dup = $pdo->prepare("SELECT mouvement_id, token FROM clientts WHERE client_id = ? AND date = CURDATE() AND discharge = 0 AND service_id = ? LIMIT 1");
        $dup->execute([$mpid, $svc]);
        $have = $dup->fetch();
        if ($have) { prep_json(['ok' => true, 'ticket' => (int) $have['token'], 'already' => true]); }
        $token = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = CURDATE() AND service_id = ' . $svc)->fetchColumn();
        $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
            VALUES (?,?,?, '', CURDATE(), NOW(), NOW(), 1, 0, 0, 0, NOW())")->execute([$mpid, $svc, $token]);
        prep_json(['ok' => true, 'ticket' => $token, 'clientId' => $mpid]);
    }

    // ---- Mark a worklist ticket served ----
    if ($method === 'POST' && ($route === 'worklist/serve' || $route === 'queue/serve')) {
        $body = json_decode(file_get_contents('php://input'), true);
        $pdo = prep_pdo();
        $ticket = (int) ($body['ticketId'] ?? 0);
        $clientId = (int) ($body['clientId'] ?? 0);
        if ($ticket > 0) {
            $pdo->prepare("UPDATE clientts SET discharge = 1, token_end = NOW() WHERE mouvement_id = ?")->execute([$ticket]);
        } elseif ($clientId > 0) {
            $pdo->prepare("UPDATE clientts SET discharge = 1, token_end = NOW() WHERE client_id = ? AND discharge = 0")->execute([$clientId]);
        }
        prep_json(['ok' => true]);
    }

    /* ───────────── Laboratory - same mechanics as the host lab service ─────────────
       A lab request IS an orders row: type='laboratoire', item=acts.act_id, done=0 -
       it lands on the laboratory's pending list like an OPD request. Results are
       lab_results rows (pos_neg_result: 1=Positive, 3=Negative, 2=other/indeterminate).
       Point-of-care tests (acts.rapid=1) can be resulted here and close the order. */

    // insurance name -> acts price column (same mapping as APIs/opd/exam/addExamService.php)
    $prep_price_col = function (?string $ins): string {
        switch (strtoupper(trim((string) $ins))) {
            case 'MUSA': case 'CBHI': case 'MUTUELLE': case 'ALIGHT/UNHCR': return 'ta';
            case 'RSSB': case 'RAMA': return 'tc';
            case 'MMI': case 'UR': return 'tb';
            case 'MEDIPLAN': case 'SANLAM': case 'RADIANT': case 'PRIME': case 'UBF':
            case 'EDEN CARE': case 'EDENCARE': return 'td';
            case 'INDIGENT': case 'COMPASSION': case 'PRIVE': case 'PRISONER': return 'te';
            default: return 'ta';
        }
    };
    $prep_patient_ins = function (PDO $pdo, int $pid): ?string {
        try {
            return $pdo->query("SELECT i.insurance FROM patients p
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE p.patient_id = " . $pid . " LIMIT 1")->fetchColumn() ?: null;
        } catch (Throwable $e) { return null; }
    };
    $prep_lab_rapid = function (array $a): bool {
        if (isset($a['rapid']) && (int) $a['rapid'] === 1) { return true; }
        $n = (string) ($a['act'] ?? '');
        foreach (['rapid', 'tdr', 'pregnancy test', 'syphilis', 'hepatitis b', 'hepatitis c', 'hiv 1 2'] as $f) {
            if (stripos($n, $f) !== false) { return true; }
        }
        return false;
    };
    $prep_lab_result = function (?array $r): ?array {
        if (!$r) { return null; }
        $v = trim((string) ($r['pos_neg_result'] ?? ''));
        $c = trim((string) ($r['comment'] ?? ''));
        if ($v === '1') { $label = 'Positive'; $tone = 'bad'; }
        elseif ($v === '3') { $label = 'Negative'; $tone = 'ok'; }
        elseif ($v === '2') { $label = ($c !== '' && strcasecmp($c, '2') !== 0) ? $c : 'Indeterminate'; $tone = 'warn'; }
        elseif ($v === '' || $v === '0') { $label = $c !== '' ? $c : 'Recorded'; $tone = 'info'; }
        // single-digit codes (4-9) keep the legacy "Not done" meaning; a real numeric
        // result (e.g. a creatinine "88" stored here) must reach the client as a value.
        elseif (is_numeric($v)) { $label = (ctype_digit($v) && strlen($v) === 1) ? 'Not done' : $v; $tone = 'info'; }
        else { $label = $v; $tone = 'info'; }
        if ($c !== '' && stripos($c, $label . ' - ') === 0) { $c = trim(substr($c, strlen($label) + 3)); }
        return ['code' => $v, 'label' => $label, 'tone' => $tone,
            'comment' => ($c !== '' && strcasecmp($c, $label) !== 0 && $c !== $v) ? $c : ''];
    };
    $prep_service_id = function (PDO $pdo): int {
        return (int) ($pdo->query("SELECT id FROM services WHERE service LIKE '%PrEP%' LIMIT 1")->fetchColumn() ?: 21);
    };
    // Resolve (or create) the Medisoft patients.patient_id from client identifiers -
    // same chain as register-client: NIDA → patient id → name match → create.
    $prep_resolve_patient = function (PDO $pdo, array $body): int {
        $pid = (int) ($body['clientId'] ?? 0);
        if ($pid > 0) { return $pid; }
        $nida = trim((string) ($body['nida'] ?? ''));
        $name = trim((string) ($body['clientName'] ?? ''));
        if ($nida !== '') { $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE nida = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
        if (!$pid && $nida !== '') { $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE CAST(patient_id AS CHAR) = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
        if (!$pid && $name !== '') {
            $pid = (int) $pdo->query("SELECT patient_id FROM patients WHERE beneficiary = " . $pdo->quote($name) .
                " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . " LIMIT 1")->fetchColumn();
        }
        if (!$pid && $name !== '') {
            $sexMap = ['Female' => 2, 'Male' => 1, 'F' => 2, 'M' => 1];
            $pid = prep_insert_patient($pdo, [
                'beneficiary' => $name,
                'sex' => $sexMap[$body['sex'] ?? ''] ?? 0,
                'age' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['dob'] ?? '')) ? $body['dob'] : null,
                'tel' => trim((string) ($body['phone'] ?? '')),
                // patients.nida is NOT NULL + UNIQUE: use a module-tagged placeholder
                // when the client has no national ID on file yet.
                'nida' => $nida !== '' ? $nida : 'PREP' . date('YmdHis') . random_int(100, 999),
            ]);
        }
        return $pid;
    };
    $prep_session_uid = function (PDO $pdo): int {
        if (session_status() === PHP_SESSION_NONE) { @session_name('PHPSESSID'); @session_start(); }
        $name = trim((string) ($_SESSION['name'] ?? ($_SESSION['valid_user'] ?? '')));
        if ($name === '') { return 0; }
        $q = $pdo->prepare("SELECT id FROM users WHERE fullname = ? OR username = ? ORDER BY id LIMIT 1");
        $q->execute([$name, $name]);
        return (int) $q->fetchColumn();
    };

    // ---- Lab exam catalog (acts WHERE type='laboratoire'), priced for the client ----
    if ($method === 'GET' && $route === 'lab-acts') {
        $pdo = prep_pdo();
        $client = (int) ($_GET['client'] ?? 0);
        $col = $client > 0 ? $prep_price_col($prep_patient_ins($pdo, $client)) : 'ta';
        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = "SELECT act_id, act, insured, " . prep_acts_rapid_sql($pdo) . ", {$col} AS price FROM acts WHERE type = 'laboratoire'";
        $args = [];
        if ($q !== '') { $sql .= " AND act LIKE ?"; $args[] = '%' . $q . '%'; }
        $sql .= " ORDER BY act ASC" . ($q !== '' ? " LIMIT 30" : "");
        $st = $pdo->prepare($sql);
        $st->execute($args);
        $all = array_map(fn ($a) => [
            'actId' => (int) $a['act_id'], 'label' => (string) $a['act'],
            'insured' => (int) $a['insured'], 'rapid' => $prep_lab_rapid($a), 'price' => (float) $a['price'],
        ], $st->fetchAll());
        // PrEP quick picks - first catalog hit per keyword group
        $quick = [];
        if ($q === '') {
            foreach (['Hiv 1 2', 'Creatinine', 'Hepatitis b', 'Hepatitis c', 'Pregnancy', 'Syphilis',
                      'Cervical/vaginal/urethral swab', 'Sgpt', 'Glucose', 'Urinalysis'] as $frag) {
                foreach ($all as $a) {
                    if (stripos($a['label'], $frag) !== false && !isset($quick[$a['actId']])) { $quick[$a['actId']] = $a; break; }
                }
            }
        }
        prep_json(['ok' => true, 'acts' => $all, 'quick' => array_values($quick), 'priceColumn' => $col]);
    }

    // ---- This client's lab orders + results for a date ----
    if ($method === 'GET' && $route === 'lab-orders') {
        $pdo = prep_pdo();
        $client = (int) ($_GET['client'] ?? 0);
        // Fallback: resolve from identifiers (same chain as POST - read-only, no create)
        if ($client <= 0) {
            $nida = trim((string) ($_GET['nida'] ?? ''));
            $name = trim((string) ($_GET['clientName'] ?? ''));
            if ($nida !== '') { $client = (int) $pdo->query("SELECT patient_id FROM patients WHERE nida = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
            if (!$client && $nida !== '') { $client = (int) $pdo->query("SELECT patient_id FROM patients WHERE CAST(patient_id AS CHAR) = " . $pdo->quote($nida) . " LIMIT 1")->fetchColumn(); }
            if (!$client && $name !== '') {
                $client = (int) $pdo->query("SELECT patient_id FROM patients WHERE beneficiary = " . $pdo->quote($name) .
                    " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . " LIMIT 1")->fetchColumn();
            }
        }
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
        $any = !empty($_GET['any']); // any=1 → pending orders from the last 30 days, not only today
        if ($client <= 0) { prep_fail('client not found - send the order first or pass clientName/nida', 422); }
        $svc = $prep_service_id($pdo);
        $st = $pdo->prepare("SELECT o.order_id, o.item AS act_id, o.quantity, o.unityp, o.done, o.time, o.service, o.date AS o_date, a.act, a.insured, " . prep_acts_rapid_sql($pdo, 'a') . ",
                r.pos_neg_result, r.comment, r.exam, r.time AS r_time
            FROM orders o
            JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
            LEFT JOIN lab_results r ON r.test_id = (
                SELECT r2.test_id FROM lab_results r2
                WHERE r2.client_id = o.client_id AND r2.exam_id = o.item AND r2.date >= o.date AND COALESCE(r2.deleted,0) = 0
                ORDER BY r2.date DESC, r2.time DESC LIMIT 1)
            WHERE o.client_id = ? AND " . ($any ? "o.date >= DATE_SUB(?, INTERVAL 30 DAY)" : "o.date = ?") . " AND o.type = 'laboratoire' AND o.deleted = 0
            ORDER BY o.time ASC");
        $st->execute([$client, $date]);
        $today = [];
        foreach ($st->fetchAll() as $r) {
            $res = $r['pos_neg_result'] !== null ? $prep_lab_result($r) : null;
            $today[] = [
                'orderId' => (int) $r['order_id'], 'actId' => (int) $r['act_id'], 'label' => (string) $r['act'],
                'rapid' => $prep_lab_rapid($r), 'price' => (float) $r['unityp'], 'quantity' => (int) $r['quantity'],
                'date' => (string) ($r['o_date'] ?? $date),
                'done' => (int) ($r['done'] ?? 0) === 1, 'mine' => (int) $r['service'] === $svc,
                'status' => $res ? 'resulted' : 'pending', 'result' => $res,
            ];
        }
        // earlier results (last 90 days, other dates) - PrEP-service orders only
        $st = $pdo->prepare("SELECT r.exam_id, r.pos_neg_result, r.comment, r.exam, r.date, a.act
            FROM lab_results r
            JOIN acts a ON a.act_id = r.exam_id
            JOIN orders o ON o.client_id = r.client_id AND o.item = r.exam_id AND o.date = r.date
                AND o.type = 'laboratoire' AND o.deleted = 0 AND o.service = ?
            WHERE r.client_id = ? AND r.date <> ? AND r.date >= DATE_SUB(?, INTERVAL 90 DAY)
            ORDER BY r.date DESC LIMIT 20");
        $st->execute([$svc, $client, $date, $date]);
        $earlier = array_map(fn ($r) => ['actId' => (int) $r['exam_id'], 'label' => (string) $r['act'],
            'date' => (string) $r['date'], 'result' => $prep_lab_result($r)], $st->fetchAll());
        prep_json(['ok' => true, 'today' => $today, 'earlier' => $earlier, 'service' => $svc,
            'pendingCount' => count(array_filter($today, fn ($t) => $t['status'] === 'pending'))]);
    }

    // ---- Latest result per exam for a client - feeds eligibility checks (any service) ----
    if ($method === 'GET' && $route === 'lab-latest') {
        $pdo = prep_pdo();
        $client = (int) ($_GET['client'] ?? 0);
        if ($client <= 0) {
            $nida = trim((string) ($_GET['nida'] ?? ''));
            $name = trim((string) ($_GET['clientName'] ?? ''));
            if ($nida !== '') { $client = (int) $pdo->query('SELECT patient_id FROM patients WHERE nida = ' . $pdo->quote($nida) . ' LIMIT 1')->fetchColumn(); }
            if (!$client && $nida !== '') { $client = (int) $pdo->query('SELECT patient_id FROM patients WHERE CAST(patient_id AS CHAR) = ' . $pdo->quote($nida) . ' LIMIT 1')->fetchColumn(); }
            if (!$client && $name !== '') {
                $client = (int) $pdo->query('SELECT patient_id FROM patients WHERE beneficiary = ' . $pdo->quote($name) .
                    " OR CONCAT_WS(' ', family_name, given_name) = " . $pdo->quote($name) . ' LIMIT 1')->fetchColumn();
            }
        }
        if ($client <= 0) { prep_json(['ok' => true, 'results' => []]); }
        // Latest lab_results row per exam - all services (a creatinine done in OPD still counts)
        $st = $pdo->prepare("SELECT r.exam_id, r.pos_neg_result, r.comment, r.exam, r.date, r.time, a.act
            FROM lab_results r
            JOIN acts a ON a.act_id = r.exam_id
            JOIN (SELECT exam_id, MAX(CONCAT(date,' ',time)) AS mx FROM lab_results
                  WHERE client_id = ? AND COALESCE(deleted,0) = 0 GROUP BY exam_id) last
              ON last.exam_id = r.exam_id AND CONCAT(r.date,' ',r.time) = last.mx
            WHERE r.client_id = ? AND COALESCE(r.deleted,0) = 0
            ORDER BY r.date DESC LIMIT 60");
        $st->execute([$client, $client]);
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $rows[] = [
                'actId' => (int) $r['exam_id'], 'label' => (string) ($r['act'] ?: $r['exam']),
                'date' => (string) $r['date'], 'result' => $prep_lab_result($r),
                'comment' => (string) ($r['comment'] ?? ''), 'posNeg' => $r['pos_neg_result'],
            ];
        }
        prep_json(['ok' => true, 'results' => $rows, 'clientId' => $client]);
    }

    // ---- Post lab requests to the laboratory queue (orders type='laboratoire') ----
    if ($method === 'POST' && $route === 'lab-orders') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { prep_fail('Invalid JSON payload', 422); }
        $pdo = prep_pdo();
        $client = $prep_resolve_patient($pdo, $body);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : date('Y-m-d');
        $items = array_values(array_unique(array_filter(array_map('intval', (array) ($body['items'] ?? [])))));
        if ($client <= 0) { prep_fail('Could not identify the client - search & pick a client, or fill name + National ID / UIC in General details', 422); }
        if (!$items) { prep_fail('items (act_id list) required', 422); }
        $pdo = prep_pdo();
        $svc = $prep_service_id($pdo);
        $uid = $prep_session_uid($pdo);
        // The lab workbench resolves patients via today's clientts ticket (reception record) -
        // make sure the PrEP client has one or the technician sees "Client not found".
        try {
            $has = (int) $pdo->query("SELECT COUNT(*) FROM clientts WHERE client_id = " . (int) $client . " AND date = " . $pdo->quote($date) . " AND COALESCE(deleted,0) = 0")->fetchColumn();
            if (!$has) {
                $tok = (int) $pdo->query('SELECT COALESCE(MAX(token),0)+1 FROM clientts WHERE date = ' . $pdo->quote($date) . ' AND service_id = ' . $svc)->fetchColumn();
                $pdo->prepare("INSERT INTO clientts (client_id, service_id, token, visits, date, token_start, time, user_id, discharge, rhie_status, deleted, deleted_at)
                    VALUES (?,?,?, '', ?, NOW(), NOW(), ?, 0, 0, 0, NOW())")->execute([$client, $svc, $tok, $date, $uid ?: 1]);
            }
        } catch (Throwable $e) { /* ticket is best-effort - the orders still land in the queue */ }
        $col = $prep_price_col($prep_patient_ins($pdo, $client));
        $period = date('F-Y', strtotime($date));
        $created = 0; $skipped = 0; $errors = [];
        $dupSt = $pdo->prepare("SELECT order_id FROM orders WHERE type='laboratoire' AND item=? AND client_id=? AND date=? AND deleted=0 LIMIT 1");
        $actSt = $pdo->prepare("SELECT act, insured, {$col} AS price FROM acts WHERE act_id=? AND type='laboratoire' LIMIT 1");
        $insSt = $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, cases, service, period, date, status, insured, user, done, discharge, deleted)
            VALUES (?,?, 'laboratoire', 1, ?, 0, ?, ?, ?, 'finished', ?, ?, 0, 0, 0)");
        foreach ($items as $actId) {
            try {
                $dupSt->execute([$actId, $client, $date]);
                if ($dupSt->fetchColumn()) { $skipped++; continue; }
                $actSt->execute([$actId]);
                $a = $actSt->fetch();
                if (!$a) { $errors[] = "act $actId not a lab test"; continue; }
                $insSt->execute([$client, $actId, (float) $a['price'], $svc, $period, $date, (int) $a['insured'], $uid]);
                $created++;
            } catch (Throwable $e) { $errors[] = "act $actId: " . $e->getMessage(); }
        }
        prep_json(['ok' => true, 'ordered' => $created, 'skipped' => $skipped, 'errors' => $errors,
            'service' => $svc, 'priceColumn' => $col]);
    }

    // ---- Record a point-of-care result (rapid tests only) ----
    if ($method === 'POST' && $route === 'lab-result') {
        $body = json_decode(file_get_contents('php://input'), true);
        if (!is_array($body)) { prep_fail('Invalid JSON payload', 422); }
        $pdo = prep_pdo();
        // orderId path - full lab entry (any exam, pos/neg or panel comment; no rapid restriction)
        if (!empty($body['orderId'])) {
            $oid = (int) $body['orderId'];
            $o = $pdo->prepare("SELECT order_id, client_id, item, date FROM orders WHERE order_id = ? AND type='laboratoire' AND deleted=0");
            $o->execute([$oid]); $ord = $o->fetch();
            if (!$ord) { prep_fail('Order not found', 404); }
            $client = (int) $ord['client_id']; $actId = (int) $ord['item'];
            $date = $ord['date']; $rapidOnly = false;
        } else {
            $client = $prep_resolve_patient($pdo, $body);
            $actId = (int) ($body['actId'] ?? 0);
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : date('Y-m-d');
            $rapidOnly = true;
        }
        $result = (string) ($body['result'] ?? '');
        $comment = trim((string) ($body['comment'] ?? ''));
        // normalize: frontend sends labels; store 1=Pos, 2=Indet, 3=Neg
        if (!in_array($result, ['1', '2', '3'], true)) {
            $result = $result === 'Positive' ? '1' : ($result === 'Indeterminate' ? '2' : ($result === 'Negative' ? '3' : ''));
        }
        if ($result === '' && $comment === '') { prep_fail('result or comment required', 422); }
        if ($client <= 0) { prep_fail('Could not identify the client - search & pick a client, or fill name + National ID / UIC in General details', 422); }
        if ($actId <= 0) { prep_fail('actId required', 422); }
        $svc = $prep_service_id($pdo);
        $a = $pdo->prepare("SELECT act_id, act, " . prep_acts_rapid_sql($pdo) . " FROM acts WHERE act_id = ? AND type='laboratoire' LIMIT 1");
        $a->execute([$actId]);
        $act = $a->fetch();
        if (!$act) { prep_fail('Not a lab test', 404); }
        if ($rapidOnly && !$prep_lab_rapid($act)) { prep_fail('"' . $act['act'] . '" is not a point-of-care test - the laboratory records its result', 403); }
        if (empty($oid)) {
            $o = $pdo->prepare("SELECT order_id FROM orders WHERE client_id=? AND item=? AND type='laboratoire' AND date=? AND deleted=0 LIMIT 1");
            $o->execute([$client, $actId, $date]);
            $oid = (int) $o->fetchColumn();
        }
        if ($oid <= 0 && $rapidOnly) {
            // Rapid test answered at point of care: create the order already done +
            // discharged so it lands in the Lab Report without entering the lab queue.
            $col = $prep_price_col($prep_patient_ins($pdo, $client));
            $ap = $pdo->prepare("SELECT insured, {$col} AS price FROM acts WHERE act_id = ? AND type='laboratoire' LIMIT 1");
            $ap->execute([$actId]);
            $actRow = $ap->fetch() ?: ['insured' => 0, 'price' => 0];
            $ruid = $prep_session_uid($pdo);
            $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, cases, service, period, date, status, insured, user, done, discharge, deleted)
                VALUES (?,?, 'laboratoire', 1, ?, 0, ?, ?, ?, 'finished', ?, ?, 1, 2, 0)")
                ->execute([$client, $actId, (float) $actRow['price'], $svc, date('F-Y', strtotime($date)), $date,
                    (int) $actRow['insured'], $ruid ?: 1]);
            $oid = (int) $pdo->lastInsertId();
        }
        $orderId = $oid;
        if ($orderId <= 0) { prep_fail('No lab order for this exam today - request it first', 409); }
        $label = $result === '1' ? 'Positive' : ($result === '3' ? 'Negative' : ($result === '2' ? 'Indeterminate' : ''));
        $stored = $comment !== '' ? ($label !== '' ? $label . ' - ' . $comment : $comment) : $label;
        $uid = $prep_session_uid($pdo);
        // lab_results convention in this codebase: `exam` = urlencoded user name,
        // `lab_tech` = users.id (the lab dashboard joins it to users.id)
        $uname = urlencode(trim((string) ($_SESSION['name'] ?? 'PrEP nurse')));
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare("SELECT test_id FROM lab_results WHERE client_id=? AND exam_id=? AND date=? LIMIT 1");
            $chk->execute([$client, $actId, $date]);
            if ($chk->fetchColumn()) {
                $pdo->prepare("UPDATE lab_results SET pos_neg_result=?, comment=?, exam=?, lab_tech=?, time=NOW() WHERE client_id=? AND exam_id=? AND date=?")
                    ->execute([$result !== '' ? $result : null, $stored, $uname, $uid, $client, $actId, $date]);
            } else {
                $pdo->prepare("INSERT INTO lab_results (client_id, exam_id, pos_neg_result, service, exam, comment, date, lab_tech, done, deleted)
                    VALUES (?,?,?,?,?,?,?,?,0,0)")
                    ->execute([$client, $actId, $result !== '' ? $result : null, $svc, $uname, $stored, $date, $uid]);
            }
            $pdo->prepare("UPDATE orders SET done = 1 WHERE order_id = ?")->execute([$orderId]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            prep_fail('Could not save result: ' . $e->getMessage(), 500);
        }
        prep_json(['ok' => true, 'orderId' => $orderId, 'label' => $label]);
    }

    // ---- ICD-11 diagnosis search (WHO API proxy; falls back to a built-in list) ----
    if ($method === 'GET' && $route === 'icd11') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) { prep_json(['ok' => true, 'results' => []]); }
        // Local ICD-11-coded chronic disease list - instant answers for the common cases
        $local = [
            '5A11 - Type 2 diabetes mellitus', '5A10 - Type 1 diabetes mellitus', '5A00 - Diabetes mellitus, unspecified',
            'BA00 - Essential hypertension', 'BA02 - Hypertensive heart disease', 'BA01 - Secondary hypertension',
            'CA23 - Asthma', 'CA22 - Chronic obstructive pulmonary disease', 'CA21 - Chronic bronchitis',
            '8A60 - Epilepsy', '8A61 - Seizure disorder', '3A51 - Sickle cell disorders', '3A50 - Thalassaemia',
            'GB61 - Chronic kidney disease stage 3', 'GB62 - Chronic kidney disease stage 4', 'GB63 - Chronic kidney disease stage 5',
            'GB60 - Acute kidney failure', 'BD10 - Heart failure', 'BA80 - Ischaemic heart diseases', 'BA81 - Angina pectoris',
            'BD01 - Stroke', 'BD00 - Cerebrovascular disease', 'BB00 - Cardiomyopathy', 'BC01 - Valvular heart disease',
            '1C62 - Human immunodeficiency virus disease', '1B10 - Tuberculosis', '1B11 - Pulmonary tuberculosis',
            '1E50 - Hepatitis B', '1E51 - Hepatitis C', 'DB93 - Chronic hepatitis', 'DB90 - Liver cirrhosis',
            'DA42 - Peptic ulcer', 'DA44 - Gastric ulcer', 'DA40 - Gastro-oesophageal reflux disease',
            '5A01 - Hypothyroidism', '5A02 - Hyperthyroidism', '5A03 - Thyroiditis',
            '6A00 - Schizophrenia', '6A70 - Depressive episode', '6A71 - Recurrent depressive disorder',
            '6A60 - Bipolar disorder', '6B00 - Generalised anxiety disorder', '6E51 - Intellectual disability',
            '4A85 - Rheumatoid arthritis', '4A41 - Systemic lupus erythematosus', 'FA20 - Osteoarthritis', 'FA30 - Gout',
            '2B60 - Malignant neoplasm of breast', '2C90 - Malignant neoplasm of prostate', '2B25 - Malignant neoplasm of bronchus or lung',
            '2B77 - Cervical cancer', '2B30 - Colorectal cancer', '2C00 - Leukaemia', '2D10 - Lymphoma',
            'DA0D - Inflammatory bowel disease', 'DA96 - Chronic pancreatitis', 'EA85 - Anaemia',
            'EC90 - Chronic skin ulcer', '9A00 - Glaucoma', 'AB10 - Chronic otitis media', 'CA07 - Chronic sinusitis',
        ];
        $items = [];
        foreach ($local as $d) {
            $words = preg_split('/\s+/', $q);
            $hit = true;
            foreach ($words as $w) { if (mb_stripos($d, $w) === false) { $hit = false; break; } }
            if ($hit) { $items[] = $d; }
        }
        // Remote WHO ICD-11 API only when local has nothing - cached per query so repeats are instant
        if (!$items) {
            $cacheKey = sys_get_temp_dir() . '/prep_icd_' . md5(mb_strtolower($q)) . '.json';
            if (is_file($cacheKey) && time() - filemtime($cacheKey) < 86400) {
                prep_json(['ok' => true, 'results' => json_decode(file_get_contents($cacheKey), true) ?: []]);
            }
            $ctx = stream_context_create(['http' => ['timeout' => 4,
                'header' => "Accept: application/json\r\nAPI-Version: v2\r\nAccept-Language: en\r\n"]]);
            foreach ([
                'https://id.who.int/icd/release/11/2024-01/mms/search?q=' . urlencode($q) . '&useFlexisearch=true&flatResult=true&highlightingEnabled=false',
                'https://icd.who.int/browse11/l-m/en/JsonSearch?q=' . urlencode($q) . '&useFlexisearch=true&flatResults=true&includeKeywordResultList=false',
            ] as $u) {
                $raw = @file_get_contents($u, false, $ctx);
                if ($raw === false) { continue; }
                $j = json_decode($raw, true);
                foreach ((array) ($j['destinationEntities'] ?? $j['destination'] ?? []) as $e) {
                    $title = trim(strip_tags((string) ($e['title'] ?? $e['Title'] ?? '')));
                    $code = trim((string) ($e['code'] ?? $e['theCode'] ?? $e['Code'] ?? ''));
                    if ($title !== '') { $items[$code . $title] = ($code !== '' ? $code . ' - ' : '') . $title; }
                }
                if ($items) { break; }
            }
            $items = array_slice(array_values($items), 0, 20);
            @file_put_contents($cacheKey, json_encode($items));
            prep_json(['ok' => true, 'results' => $items]);
        }
        prep_json(['ok' => true, 'results' => array_slice($items, 0, 20)]);
    }

    // ---- Lab report: all PrEP lab orders (like the Laboratory service queue) ----
    if ($method === 'GET' && $route === 'lab-report') {
        $pdo = prep_pdo();
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-01');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : date('Y-m-d');
        $st = $pdo->prepare("SELECT o.order_id, o.client_id, o.item AS act_id, o.quantity, o.unityp, o.done, o.discharge, o.time, o.date, o.service, o.deleted,
                a.act, " . prep_acts_rapid_sql($pdo, 'a') . ", p.beneficiary, p.nida, p.sex, p.age AS dob, p.sector, p.cellule, i.insurance,
                r.pos_neg_result, r.comment AS r_comment, r.exam AS r_exam, r.time AS r_time
            FROM orders o
            JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
            LEFT JOIN patients p ON p.patient_id = o.client_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            LEFT JOIN lab_results r ON r.test_id = (
                SELECT r2.test_id FROM lab_results r2
                WHERE r2.client_id = o.client_id AND r2.exam_id = o.item AND r2.date >= o.date AND COALESCE(r2.deleted,0) = 0
                ORDER BY r2.date DESC, r2.time DESC LIMIT 1)
            WHERE o.service = 21 AND o.type = 'laboratoire' AND o.deleted = 0 AND o.item NOT IN (288)
              AND o.date BETWEEN ? AND ?
            ORDER BY o.date DESC, o.time DESC");
        $st->execute([$from, $to]);
        // Visit + per-exam status (lab_visit_status - same log the lab module writes)
        $visits = []; $exrej = [];
        try {
            $vst = $pdo->prepare('SELECT client_id, date, exam_id, status, reason, note FROM lab_visit_status WHERE date BETWEEN ? AND ? ORDER BY id ASC');
            $vst->execute([$from, $to]);
            foreach ($vst->fetchAll() as $v) {
                $vk = $v['client_id'] . '|' . $v['date'];
                if ($v['exam_id'] === null) { $visits[$vk] = $v['status']; }
                else { $exrej[$vk . '|' . $v['exam_id']] = $v; }
            }
        } catch (Throwable $e) {}
        $rows = [];
        foreach ($st->fetchAll() as $r) {
            $vk = $r['client_id'] . '|' . $r['date'];
            $es = $exrej[$vk . '|' . $r['act_id']] ?? null;
            $res = '';
            if ($r['pos_neg_result'] !== null && $r['pos_neg_result'] !== '') {
                $res = $r['pos_neg_result'] === '1' ? 'Positive' : ($r['pos_neg_result'] === '2' ? 'Indeterminate' : ($r['pos_neg_result'] === '3' ? 'Negative' : $r['pos_neg_result']));
            }
            $hasComment = trim((string) ($r['r_comment'] ?? '')) !== '';
            $hasRes = $res !== '' || $hasComment; // panel exams save a comment only - still a result
            $rows[] = [
                'orderId' => (int) $r['order_id'], 'actId' => (int) $r['act_id'], 'clientId' => $r['client_id'], 'patient' => $r['beneficiary'] ?: $r['client_id'],
                'nida' => $r['nida'] ?? '', 'sex' => $r['sex'] ?? '', 'dob' => $r['dob'] ?? '',
                'insurance' => $r['insurance'] ?? '', 'sector' => $r['sector'] ?? '', 'cell' => $r['cellule'] ?? '',
                'date' => $r['date'], 'time' => $r['time'],
                'exam' => $r['act'], 'rapid' => (int) ($r['rapid'] ?? 0),
                'qty' => (float) $r['quantity'], 'price' => (float) $r['unityp'],
                'done' => (int) $r['done'], 'discharge' => (int) ($r['discharge'] ?? 0),
                'result' => $res, 'resultComment' => $r['r_comment'] ?? '', 'resultBy' => $r['r_exam'] ?? '', 'resultTime' => $r['r_time'] ?? '',
                'visitStatus' => $visits[$vk] ?? 'pending',
                'examStatus' => $es ? $es['status'] : 'pending',
                'rejectReason' => $es['reason'] ?? '', 'rejectNote' => $es['note'] ?? '',
                'status' => ($es && $es['status'] === 'rejected') ? 'Rejected' : ($hasRes ? 'Resulted' : (((int) $r['done']) ? 'Done' : 'Pending')),
            ];
        }
        $stats = ['orders' => count($rows), 'pending' => 0, 'resulted' => 0, 'positive' => 0, 'clients' => 0];
        $seen = [];
        foreach ($rows as $r) {
            $seen[$r['clientId']] = 1;
            if ($r['status'] === 'Resulted') { $stats['resulted']++; if ($r['result'] === 'Positive') $stats['positive']++; } else { $stats['pending']++; }
        }
        $stats['clients'] = count($seen);
        prep_json(['ok' => true, 'rows' => $rows, 'stats' => $stats, 'from' => $from, 'to' => $to]);
    }

    // ---- Lab visit status workflow (same as laboratory lab_status_set.php) ----
    if ($method === 'POST' && $route === 'lab-status') {
        $body = prep_body();
        $pdo = prep_pdo();
        $client = (int) ($body['clientId'] ?? 0);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : '';
        $status = (string) ($body['status'] ?? '');
        $exam = (int) ($body['examId'] ?? 0);
        $reason = (string) ($body['reason'] ?? '');
        $note = trim((string) ($body['note'] ?? ''));
        $user = (int) ($_SESSION['user_id'] ?? 0);
        if ($client <= 0 || $date === '') { prep_fail('clientId and date required', 422); }
        $pdo->exec("CREATE TABLE IF NOT EXISTS lab_visit_status (
            id INT AUTO_INCREMENT PRIMARY KEY, client_id INT NOT NULL, date DATE NOT NULL, exam_id INT NULL,
            status ENUM('pending','progress','completed','rejected') NOT NULL,
            reason VARCHAR(40) NULL, note VARCHAR(250) NULL, user_id INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY lab_vs_idx_visit (client_id,date,id), KEY lab_vs_idx_exam (client_id,date,exam_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        if ($exam > 0) {
            if (!in_array($status, ['rejected', 'pending'], true)) { prep_fail('A test can only be rejected or reopened', 422); }
            if ($status === 'rejected' && !in_array($reason, ['no_sample', 'no_reagents', 'no_payment', 'other'], true)) { prep_fail('A rejection reason is required', 422); }
            if ($status === 'rejected' && $reason === 'other' && $note === '') { prep_fail('Say why the test is rejected', 422); }
            $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire' AND item = ?");
            $chk->execute([$client, $date, $exam]);
            if (!$chk->fetchColumn()) { prep_fail('Exam not on this order', 404); }
        } else {
            if (!in_array($status, ['progress', 'pending', 'completed'], true)) { prep_fail('Bad visit status', 422); }
            $chk = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE client_id = ? AND date = ? AND type = 'laboratoire'");
            $chk->execute([$client, $date]);
            if (!$chk->fetchColumn()) { prep_fail('No lab order for this patient on that day', 404); }
            if ($status === 'completed') {
                $pdo->prepare("UPDATE orders SET discharge = 2 WHERE client_id = ? AND date = ? AND type = 'laboratoire'")->execute([$client, $date]);
            }
        }
        $ins = $pdo->prepare('INSERT INTO lab_visit_status (client_id, date, exam_id, status, reason, note, user_id) VALUES (?,?,?,?,?,?,?)');
        $ins->execute([$client, $date, $exam ?: null, $status, $reason ?: null, $note ?: null, $user]);
        // Receive with a reject list (same as the lab's Receive dialog)
        if ($status === 'progress' && !$exam && is_array($body['rejects'] ?? null)) {
            foreach ($body['rejects'] as $rej) {
                $ins->execute([$client, $date, (int) ($rej['examId'] ?? 0) ?: null, 'rejected', (string) ($rej['reason'] ?? 'other'), (string) ($rej['note'] ?? ''), $user]);
            }
        }
        prep_json(['ok' => true]);
    }

    // ---- Lab exams: exam × insurance pivot (same as laboratory manage_lab_exam.php) ----
    if ($method === 'GET' && $route === 'lab-exams') {
        $pdo = prep_pdo();
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-d');
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : date('Y-m-d');
        $st = $pdo->prepare("SELECT o.item AS act_id, a.act, o.client_id, o.quantity, o.unityp, i.insurance
            FROM orders o
            JOIN acts a ON a.act_id = o.item AND a.type = 'laboratoire'
            LEFT JOIN patients p ON p.patient_id = o.client_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.service = 21 AND o.type = 'laboratoire' AND o.deleted = 0 AND o.item NOT IN (288)
              AND o.date BETWEEN ? AND ?");
        $st->execute([$from, $to]);
        $exams = []; $cells = []; $insurances = []; $patients = []; $patByIns = [];
        $totQty = 0; $totAmt = 0;
        foreach ($st->fetchAll() as $r) {
            $id = (int) $r['act_id']; $ins = $r['insurance'] ?: 'Not insured';
            $q = (float) $r['quantity']; $amt = (float) $r['unityp'] * $q;
            $exams[$id] = $exams[$id] ?? ['name' => $r['act'], 'qty' => 0, 'amount' => 0];
            $exams[$id]['qty'] += $q; $exams[$id]['amount'] += $amt;
            $cells[$id][$ins] = ($cells[$id][$ins] ?? 0) + $q;
            $insurances[$ins] = $insurances[$ins] ?? ['qty' => 0, 'amount' => 0];
            $insurances[$ins]['qty'] += $q; $insurances[$ins]['amount'] += $amt;
            $patients[$r['client_id']] = 1; $patByIns[$ins][$r['client_id']] = 1;
            $totQty += $q; $totAmt += $amt;
        }
        uasort($exams, fn ($a, $b) => $b['qty'] <=> $a['qty']);
        uasort($insurances, fn ($a, $b) => $b['qty'] <=> $a['qty']);
        foreach ($insurances as $n => &$v) { $v['patients'] = count($patByIns[$n] ?? []); }
        prep_json(['ok' => true, 'from' => $from, 'to' => $to,
            'exams' => $exams, 'cells' => $cells, 'insurances' => $insurances,
            'summary' => ['qty' => $totQty, 'amount' => $totAmt, 'patients' => count($patients),
                          'exams' => count($exams), 'insurances' => count($insurances)]]);
    }

    // ---- Lab result-entry panels (same config as the laboratory service) ----
    if ($method === 'GET' && $route === 'lab-panels') {
        $panels = @include __DIR__ . '/../../laboratory/php/lab_panels.php';
        prep_json(['ok' => true, 'panels' => is_array($panels) ? $panels : []]);
    }

    // ---- Pharmacy: dispensing queue (orders type=med/consommable) ----
    if ($method === 'GET' && $route === 'pharm-queue') {
        $pdo = prep_pdo();
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['date'] ?? '')) ? $_GET['date'] : date('Y-m-d');
        $st = $pdo->prepare("SELECT o.order_id, o.client_id, o.item, o.type, o.quantity, o.unityp, o.done, o.time,
                COALESCE(pr.description, cs.name_consommable, CAST(o.item AS CHAR)) AS drug, p.beneficiary, p.sex
            FROM orders o
            LEFT JOIN products pr ON o.type = 'med' AND pr.prod_id = o.item
            LEFT JOIN consommables cs ON o.type = 'consommable' AND cs.id = o.item
            LEFT JOIN patients p ON p.patient_id = o.client_id
            WHERE o.date = ? AND o.type IN ('med','consommable') AND o.deleted = 0 AND o.service = 21
            ORDER BY o.time ASC");
        $st->execute([$date]);
        $visits = [];
        foreach ($st->fetchAll() as $r) {
            $k = $r['client_id'] . '|' . $date;
            $visits[$k] = $visits[$k] ?? ['clientId' => $r['client_id'], 'patient' => $r['beneficiary'] ?: $r['client_id'], 'sex' => $r['sex'] ?? '', 'date' => $date, 'rows' => []];
            $visits[$k]['rows'][] = ['orderId' => (int) $r['order_id'], 'item' => $r['item'], 'type' => $r['type'], 'drug' => $r['drug'],
                'qty' => (int) $r['quantity'], 'price' => (float) $r['unityp'], 'done' => (int) $r['done']];
        }
        prep_json(['ok' => true, 'visits' => array_values($visits), 'date' => $date]);
    }

    // ---- Pharmacy: confirm dispensing (same as dispense.php confirm) ----
    if ($method === 'POST' && $route === 'pharm-dispense') {
        $body = prep_body();
        $pdo = prep_pdo();
        $client = (string) ($body['clientId'] ?? '');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : '';
        $lines = is_array($body['lines'] ?? null) ? $body['lines'] : [];
        if ($client === '' || $date === '') { prep_fail('clientId and date required', 422); }
        $pdo->beginTransaction();
        try {
            $get = $pdo->prepare("SELECT order_id, item, type, quantity, done FROM orders WHERE order_id = ? AND client_id = ? AND date = ? AND deleted = 0 FOR UPDATE");
            $updQ = $pdo->prepare('UPDATE orders SET quantity = ? WHERE order_id = ?');
            $updP = $pdo->prepare('UPDATE products SET qtty = qtty + ? WHERE prod_id = ?');
            $updC = $pdo->prepare('UPDATE consommables SET qtty = qtty + ? WHERE id = ?');
            foreach ($lines as $ln) {
                $oid = (int) ($ln['orderId'] ?? 0); $new = (int) ($ln['qty'] ?? -1);
                if ($oid <= 0 || $new < 0) { continue; }
                $get->execute([$oid, $client, $date]);
                $o = $get->fetch();
                if (!$o || (int) $o['done'] === 2) { continue; }
                $prev = (int) $o['quantity'];
                if ($new > $prev) { $pdo->rollBack(); prep_fail('Quantity for line ' . $oid . ' is above the prescribed ' . $prev, 409); }
                if ($new < $prev) {
                    $updQ->execute([$new, $oid]);
                    if ($o['type'] === 'consommable') { $updC->execute([$prev - $new, (int) $o['item']]); } else { $updP->execute([$prev - $new, (int) $o['item']]); }
                }
            }
            $pdo->prepare("UPDATE orders SET done = 2 WHERE client_id = ? AND date = ? AND type IN ('med','consommable')")->execute([$client, $date]);
            $pdo->commit();
        } catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } prep_fail('Dispense failed: ' . $e->getMessage(), 500); }
        prep_json(['ok' => true]);
    }

    // ---- Pharmacy: products catalog (counter qty + store balance) ----
    if ($method === 'GET' && $route === 'pharm-products') {
        $pdo = prep_pdo();
        $q = trim((string) ($_GET['q'] ?? ''));
        $ledger = (int) $pdo->query('SELECT 1 FROM stock LIMIT 1')->fetchColumn() > 0;
        $bal = [];
        if ($ledger) {
            foreach ($pdo->query('SELECT s.prod_id, s.balance FROM stock s JOIN (SELECT prod_id, MAX(stock_id) AS last_id FROM stock GROUP BY prod_id) t ON t.last_id = s.stock_id')->fetchAll() as $r) { $bal[(int) $r['prod_id']] = (int) $r['balance']; }
        }
        $where = $q !== '' ? ' WHERE description LIKE ' . $pdo->quote('%' . $q . '%') : '';
        $prods = $pdo->query("SELECT prod_id, description, unit_price, qtty, urg_qty, insured FROM products$where ORDER BY description LIMIT 200")->fetchAll();
        $out = array_map(fn ($r) => ['id' => (int) $r['prod_id'], 'name' => $r['description'], 'price' => (float) $r['unit_price'],
            'qtty' => (int) $r['qtty'], 'low' => (int) $r['qtty'] <= (int) $r['urg_qty'], 'store' => $bal[(int) $r['prod_id']] ?? null, 'insured' => (int) $r['insured']], $prods);
        prep_json(['ok' => true, 'products' => $out]);
    }

    // ---- Pharmacy: prescribe meds for a client (orders type=med, service=21) ----
    if ($method === 'POST' && $route === 'pharm-prescribe') {
        $body = prep_body();
        $pdo = prep_pdo();
        $client = $prep_resolve_patient($pdo, $body);
        $items = is_array($body['items'] ?? null) ? $body['items'] : [];
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($body['date'] ?? '')) ? $body['date'] : date('Y-m-d');
        if ($client <= 0) { prep_fail('Could not identify the client', 422); }
        if (!$items) { prep_fail('items[] required', 422); }
        $svc = $prep_service_id($pdo);
        $uid = $prep_session_uid($pdo);
        $added = 0; $errors = [];
        $find = $pdo->prepare("SELECT order_id, quantity FROM orders WHERE client_id=? AND item=? AND type='med' AND date=? AND deleted=0");
        $ins = $pdo->prepare("INSERT INTO orders (client_id, item, type, quantity, unityp, cases, service, period, date, status, insured, user, done, discharge, deleted)
            VALUES (?,?,'med',?,?,0,?,?,?,'finished',?,?,0,0,0)");
        foreach ($items as $it) {
            $pid = (int) ($it['product'] ?? 0); $qty = max(1, (int) ($it['qty'] ?? 1));
            if ($pid <= 0) { continue; }
            $p = $pdo->prepare('SELECT description, unit_price, insured, qtty FROM products WHERE prod_id = ?'); $p->execute([$pid]); $prod = $p->fetch();
            if (!$prod) { $errors[] = "Product #$pid not found"; continue; }
            $find->execute([$client, $pid, $date]);
            if ($find->fetch()) { continue; }
            $ins->execute([$client, $pid, $qty, $prod['unit_price'], $svc, date('F-Y'), $date, (int) $prod['insured'], $uid]); $added++;
        }
        prep_json(['ok' => true, 'prescribed' => $added, 'errors' => $errors]);
    }

    // ---- Pharmacy: store requisition (req + req_code, like dispense requisition.php) ----
    if ($route === 'pharm-req') {
        $pdo = prep_pdo();
        $uid = $prep_session_uid($pdo);
        // the store INNER JOINs users on req_code.user_id - must be a real users.id
        if ($uid <= 0) { $uid = (int) $pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn(); }
        if ($method === 'GET') {
            $action = (string) ($_GET['action'] ?? 'current');
            if ($action === 'pending') {
                // sent to the store (confirm_dist=1) and not yet confirmed by it
                $reqs = $pdo->query("SELECT c.req_number, MIN(c.date) AS date, MAX(c.comment) AS comment, COUNT(DISTINCT r.prod_id) AS `lines`, COALESCE(SUM(r.order_qtty),0) AS units
                    FROM req_code c LEFT JOIN req r ON r.req_number = c.req_number
                    WHERE c.confirm_dist = 1 AND c.confirmed = 0 GROUP BY c.req_number ORDER BY c.req_number DESC LIMIT 50")->fetchAll();
                prep_json(['ok' => true, 'requisitions' => $reqs]);
            }
            if ($action === 'lines') {
                $num = (int) ($_GET['req_number'] ?? 0);
                $st = $pdo->prepare("SELECT DISTINCT r.prod_id, p.description, r.order_qtty, r.prev_qtty, p.qtty AS counter_qty FROM req r LEFT JOIN products p ON p.prod_id = r.prod_id WHERE r.req_number = ? ORDER BY p.description");
                $st->execute([$num]);
                prep_json(['ok' => true, 'lines' => $st->fetchAll()]);
            }
            // current (real logic): latest req_code; if store confirmed it, a new number starts
            $last = $pdo->query('SELECT req_number, confirmed, confirm_dist, date, comment FROM req_code ORDER BY time DESC, req_number DESC LIMIT 1')->fetch();
            if (!$last) {
                $req = ['req_number' => 1, 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false];
                prep_json(['ok' => true, 'req' => $req, 'lines' => []]);
            }
            $agg = $pdo->prepare('SELECT MAX(confirmed) AS confirmed, MAX(confirm_dist) AS sent, MIN(date) AS date, MAX(comment) AS comment FROM req_code WHERE req_number = ?');
            $agg->execute([$last['req_number']]); $a = $agg->fetch();
            $confirmed = (int) $a['confirmed'] > 0;
            $req = $confirmed
                ? ['req_number' => (int) $last['req_number'] + 1, 'is_new' => true, 'date' => date('Y-m-d'), 'comment' => '', 'sent' => false, 'confirmed' => false]
                : ['req_number' => (int) $last['req_number'], 'is_new' => false, 'date' => $a['date'], 'comment' => (string) $a['comment'], 'sent' => (int) $a['sent'] > 0, 'confirmed' => false];
            $lines = [];
            if (!$req['is_new']) {
                $st = $pdo->prepare("SELECT DISTINCT r.prod_id, p.description, r.order_qtty, r.prev_qtty, p.qtty AS counter_qty FROM req r LEFT JOIN products p ON p.prod_id = r.prod_id WHERE r.req_number = ? ORDER BY p.description");
                $st->execute([$req['req_number']]); $lines = $st->fetchAll();
            }
            $req['units'] = array_sum(array_map(fn ($l) => (int) $l['order_qtty'], $lines));
            prep_json(['ok' => true, 'req' => $req, 'lines' => $lines]);
        }
        // POST actions
        $body = prep_body();
        $action = (string) ($body['action'] ?? '');
        $num = (int) ($body['req_number'] ?? 0);
        if ($action === 'send') {
            $pdo->prepare('UPDATE req_code SET confirm_dist = 1 WHERE req_number = ?')->execute([$num]);
            prep_json(['ok' => true]);
        }
        $prod = (int) ($body['product'] ?? 0); $qty = max(0, (int) ($body['qtty'] ?? 0));
        if ($action === 'remove') {
            $pdo->prepare('DELETE FROM req WHERE req_number = ? AND prod_id = ?')->execute([$num, $prod]);
            $pdo->prepare('DELETE FROM req_code WHERE req_number = ? AND prod_id = ?')->execute([$num, $prod]);
            prep_json(['ok' => true]);
        }
        if ($action === 'add') {
            if ($num <= 0 || $prod <= 0 || $qty <= 0) { prep_fail('req_number, product and qtty required', 422); }
            $st = $pdo->prepare('SELECT qtty FROM products WHERE prod_id = ?'); $st->execute([$prod]);
            $prev = (int) ($st->fetchColumn() ?: 0);
            $fid = 1;
            $f = $pdo->prepare("SELECT service_id FROM internal WHERE location = 'Main' LIMIT 1"); $f->execute();
            $fv = $f->fetchColumn();
            if ($fv) { $fid = (int) $fv; }
            $nextId = (int) $pdo->query('SELECT COALESCE(MAX(req_id),0)+1 FROM req')->fetchColumn();
            $pdo->prepare('INSERT INTO req (req_id, req_number, prod_id, prev_qtty, order_qtty, confirmed, date, user_id) VALUES (?,?,?,?,?,0,?,?)')
                ->execute([$nextId, $num, $prod, $prev, $qty, date('Y-m-d'), $uid]);
            $pdo->prepare('INSERT INTO req_code (req_number, facility_id, prod_id, period, date, comment, confirmed, confirm_dist, user_id) VALUES (?,?,?,?,?,?,0,0,?)')
                ->execute([$num, $fid, $prod, date('F-Y'), date('Y-m-d'), (string) ($body['comment'] ?? 'PrEP requisition'), $uid]);
            prep_json(['ok' => true]);
        }
        if ($action === 'update') {
            $pdo->prepare('UPDATE req SET order_qtty = ? WHERE req_number = ? AND prod_id = ?')->execute([$qty, $num, $prod]);
            prep_json(['ok' => true]);
        }
        prep_fail('Unknown action', 400);
    }

    // ---- Pharmacy reports (same queries as dispense reports.php) ----
    if ($method === 'GET' && $route === 'pharm-report') {
        $pdo = prep_pdo();
        $tab = (string) ($_GET['tab'] ?? 'overview');
        if ($tab === 'consumption') {
            $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-01');
            $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : date('Y-m-d');
            $r = $pdo->prepare("SELECT p.description, SUM(o.quantity) AS qty, SUM(o.quantity*o.unityp) AS amount,
                    SUM(CASE WHEN o.done=2 THEN o.quantity ELSE 0 END) AS handed, MAX(o.unityp) AS unityp, p.qtty AS stock
                FROM orders o JOIN products p ON p.prod_id = o.item
                WHERE o.type='med' AND o.service=21 AND o.date BETWEEN ? AND ? GROUP BY p.prod_id ORDER BY qty DESC");
            $r->execute([$from, $to]);
            prep_json(['ok' => true, 'rows' => $r->fetchAll(), 'from' => $from, 'to' => $to]);
        }
        if ($tab === 'daily') {
            $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
            $r = $pdo->prepare("SELECT p.description, DATE(o.date) AS d, SUM(o.quantity) AS qty
                FROM orders o JOIN products p ON p.prod_id = o.item
                WHERE o.type='med' AND o.service=21 AND DATE_FORMAT(o.date,'%Y-%m') = ? GROUP BY p.prod_id, d ORDER BY p.description");
            $r->execute([$month]);
            prep_json(['ok' => true, 'rows' => $r->fetchAll(), 'month' => $month]);
        }
        if ($tab === 'inventory') {
            $r = $pdo->query("SELECT prod_id, description, qtty, urg_qty, unit_price, qtty*unit_price AS val FROM products ORDER BY description")->fetchAll();
            prep_json(['ok' => true, 'rows' => $r]);
        }
        if ($tab === 'requisitions') {
            $r = $pdo->query("SELECT c.req_number, c.date, c.comment, COUNT(r.req_id) AS `lines`, SUM(r.order_qtty) AS units
                FROM req_code c LEFT JOIN req r ON r.req_number = c.req_number
                WHERE c.confirm_dist = 1 GROUP BY c.req_number, c.date, c.comment ORDER BY c.req_number DESC LIMIT 100")->fetchAll();
            prep_json(['ok' => true, 'rows' => $r]);
        }
        if ($tab === 'losses') {
            try { $r = $pdo->query("SELECT perte.*, products.description FROM perte LEFT JOIN products ON products.prod_id = perte.prod_id ORDER BY perte.perte_id DESC LIMIT 200")->fetchAll(); }
            catch (Throwable $e) { $r = []; }
            prep_json(['ok' => true, 'rows' => $r]);
        }
        // overview - like housing.php dashboard
        $ov = [
            'ordered' => (int) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM orders WHERE type='med' AND DATE_FORMAT(date,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")->fetchColumn(),
            'handed_over' => (int) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM orders WHERE type='med' AND done=2 AND DATE_FORMAT(date,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")->fetchColumn(),
            'patients_today' => (int) $pdo->query("SELECT COUNT(DISTINCT client_id) FROM orders WHERE type='med' AND date = CURDATE()")->fetchColumn(),
            'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
            'low_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE qtty <= urg_qty')->fetchColumn(),
            'out_of_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE qtty <= 0')->fetchColumn(),
            'stock_value' => (float) $pdo->query('SELECT COALESCE(SUM(qtty*unit_price),0) FROM products')->fetchColumn(),
            'pending_req' => (int) $pdo->query('SELECT COUNT(DISTINCT req_number) FROM req_code WHERE confirm_dist = 1')->fetchColumn(),
        ];
        prep_json(['ok' => true, 'overview' => $ov]);
    }

    prep_fail('Route not found: ' . $method . ' ' . $route, 404);
} catch (Throwable $e) {
    error_log('[prep] ' . $e->getMessage());
    prep_fail('Server error: ' . $e->getMessage(), 500);
}
