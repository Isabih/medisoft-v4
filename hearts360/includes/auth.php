<?php

declare(strict_types=1);
/**
 * Identity, roles and request gating - Medisoft's session is the only identity.
 *
 * Rewritten 2026-09-22 when the module's own users/sessions tables were retired.
 * The module lives inside the Medisoft install and shares its PHP session:
 * authentificating.php sets $_SESSION['user_id'|'valid_user'|'name'|'post'],
 * logout.php clears them. There is no token, no cookie of our own, no CSRF
 * secret: a request is authenticated iff the Medisoft session says so.
 *
 * Roles follow the house "simple clinical rule" (see the Medisoft module
 * convention), derived from users.post:
 *   nurse, midwife, doctor, dentist, admin, titulaire  -> full clinical access
 *   laboratin                                          -> full (lab work is part of the flow)
 *   pharmacist                                         -> stock / dispensing only
 *   manager, accountant, Verification                  -> reports only (GET)
 *   anything else                                      -> no access (403)
 * The same lists live in assets/js/app.js - change both together.
 *
 * NCD_PUBLIC_ENDPOINT may be defined by an endpoint BEFORE bootstrap to skip the
 * gate (only api/me.php, which must answer 200 with nulls so the UI can learn
 * the login state).
 */

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') { @session_start(); }

const NCD_ROLE_FULL     = ['nurse', 'midwife', 'doctor', 'dentist', 'admin', 'titulaire', 'laboratin'];
const NCD_ROLE_STOCK    = ['pharmacist'];
const NCD_ROLE_REPORTS  = ['manager', 'accountant', 'verification'];

/** Module role for a Medisoft post: admin | clinician | nurse | lab | pharmacy | viewer | null. */
function ncd_role_for_post(?string $post): ?string
{
    $p = strtolower(trim((string) $post));
    if ($p === '') { return null; }
    if (in_array($p, ['admin', 'titulaire'], true)) { return 'admin'; }
    if (in_array($p, ['doctor', 'dentist'], true)) { return 'clinician'; }
    if (in_array($p, ['nurse', 'midwife'], true)) { return 'nurse'; }
    if ($p === 'laboratin') { return 'lab'; }
    if (in_array($p, NCD_ROLE_STOCK, true)) { return 'pharmacy'; }
    if (in_array($p, NCD_ROLE_REPORTS, true)) { return 'viewer'; }
    return null;
}

function display_role_label(?string $role, ?string $educationLevel = null): ?string
{
    $edu = strtolower(trim((string) $educationLevel));
    if ($edu !== '' && strpos($edu, 'nurse') !== false) { return 'Nurse'; }
    $code = strtolower(trim((string) $role));
    if ($code === '') { return $educationLevel ? ucwords(trim((string) $educationLevel)) : null; }
    $labels = ['admin' => 'System Admin', 'clinician' => 'Clinician', 'nurse' => 'Nurse', 'lab' => 'Lab', 'pharmacy' => 'Pharmacy',
               'viewer' => 'Viewer', 'titulaire' => 'Titulaire', 'midwife' => 'Midwife', 'doctor' => 'Doctor', 'laboratin' => 'Lab',
               'pharmacist' => 'Pharmacy', 'manager' => 'Manager', 'accountant' => 'Accountant'];
    return $labels[$code] ?? ucwords(str_replace(['_', '-'], ' ', $code));
}

/** Always on: there is no build mode any more - Medisoft's login is the gate. */
function auth_enabled(): bool { return true; }

/**
 * The signed-in Medisoft user, hydrated from the host users table, or null.
 * Keys: id, username, full_name (and fullname), post, role (module role),
 * medisoft_role, education_level, levels, signature, display_role.
 */
function current_user(): ?array
{
    static $cached = false;
    static $value = null;
    if ($cached) { return $value; }
    $cached = true;

    $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
    $valid = trim((string) ($_SESSION['valid_user'] ?? ''));
    if ($uid <= 0 || $valid === '') { return $value = null; }

    $u = ['id' => $uid, 'username' => $valid, 'full_name' => (string) ($_SESSION['name'] ?? $valid), 'post' => (string) ($_SESSION['post'] ?? '')];
    try {
        $rows = run_select('SELECT id, username, fullname, post, role, education_level, levels, signature FROM users WHERE id = :id LIMIT 1', ['id' => $uid]);
        if ($rows) {
            $r = $rows[0];
            $u['username']        = (string) ($r['username'] ?? $u['username']);
            $u['full_name']       = trim((string) ($r['fullname'] ?? '')) ?: $u['full_name'];
            $u['post']            = (string) ($r['post'] ?? $u['post']);
            $u['medisoft_role']   = $r['role'] ?? null;
            $u['education_level'] = $r['education_level'] ?? null;
            $u['levels']          = $r['levels'] ?? null;
            $u['signature']       = $r['signature'] ?? null;
        }
    } catch (Throwable $e) { /* session values are enough to identify the user */ }
    $u['fullname']     = $u['full_name'];
    $u['role']         = ncd_role_for_post($u['post']);
    $u['display_role'] = display_role_label($u['post'], $u['education_level'] ?? null);
    return $value = $u;
}

/** Strip nothing sensitive is loaded, but keep the old name for callers. */
function public_user(array $user): array
{
    unset($user['password'], $user['password_hash'], $user['signature']);
    return $user;
}

/**
 * Cheap same-origin check for state-changing requests. Browsers send
 * Sec-Fetch-Site on every fetch; a cross-site POST carrying the Medisoft
 * session cookie is refused. Requests without the header (old browsers, CLI
 * tools on the LAN) pass - the session cookie is SameSite=Lax anyway.
 */
function verify_same_origin(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) { return; }
    $site = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($site !== '' && !in_array($site, ['same-origin', 'same-site', 'none'], true)) {
        json_error('Cross-site request refused', 403, ['code' => 'origin']);
    }
}

/** Require a signed-in Medisoft user (401, code:auth) with a module role (403, code:role). */
function require_auth(): ?array
{
    if (defined('NCD_PUBLIC_ENDPOINT')) { return current_user(); }
    $user = current_user();
    if (!$user) {
        json_error('Not signed in to Medisoft', 401, ['code' => 'auth']);
    }
    if (empty($user['role'])) {
        json_error('Your Medisoft account (' . $user['post'] . ') has no access to the NCD module', 403, ['code' => 'role']);
    }
    if ($user['role'] === 'viewer' && !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'OPTIONS'], true)) {
        json_error('Your Medisoft account can view NCD reports but not record care', 403, ['code' => 'role']);
    }
    verify_same_origin();
    return $user;
}

/** Require one of the given module roles (admin | clinician | nurse | lab | pharmacy | viewer). */
function require_role(array $roles): ?array
{
    $user = require_auth();
    if (!$user || !in_array($user['role'], $roles, true)) {
        json_error('Insufficient permissions', 403, ['code' => 'role', 'required' => $roles]);
    }
    return $user;
}

/** CSRF is covered by verify_same_origin(); kept for old call sites. */
function verify_csrf(): void { verify_same_origin(); }

/** No module-level facility scoping any more: writes fall back to the first active ncd_facilities row. */
function current_facility_id(): ?int
{
    static $fid = false;
    if ($fid !== false) { return $fid; }
    try {
        $rows = run_select('SELECT id FROM ncd_facilities WHERE COALESCE(is_active, 1) = 1 ORDER BY id LIMIT 1');
        $fid = isset($rows[0]['id']) ? (int) $rows[0]['id'] : null;
    } catch (Throwable $e) { $fid = null; }
    return $fid;
}

/** Medisoft users.id of the signed-in user, or null. This is what every *_by / clinician_id column stores now. */
function current_user_id(): ?int
{
    $user = current_user();
    return isset($user['id']) ? (int) $user['id'] : null;
}

/** Same as current_user_id(): there is no separate local user table any more. */
function current_local_user_id(): ?int { return current_user_id(); }

/** Legacy names from the token era - a token never exists now. */
function bearer_token(): ?string { return null; }
function used_cookie_auth(): bool { return false; }
function session_lifetime_seconds(): int { return 28800; }

/** Module sign-in is gone: Medisoft's login.php is the only way in. */
function auth_login(string $email, string $password): array
{
    json_error('Sign in through Medisoft (login.php); the NCD module has no separate login', 410, ['code' => 'auth']);
}

/** Logout is Medisoft's logout.php (it ends the shared session). Nothing to do here. */
function auth_logout(): void {}

/** Sync new NCD clients from Medisoft to Hearts360 */
function sync_new_ncd_clients(): void
{
    try {
        $pdo = db();
        $cols = run_select(
            "SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'view_ncd_clients'",
            ['db' => MEDISOFT_DB]
        );
        $colSet = array_flip(array_filter(array_map(static fn($r) => (string) ($r['column_name'] ?? $r['COLUMN_NAME'] ?? ''), $cols)));
        $nameCol = isset($colSet['patient_name']) ? 'patient_name' : (isset($colSet['name']) ? 'name' : 'patient_name');
        $phoneCol = isset($colSet['telephone']) ? 'telephone' : (isset($colSet['phone']) ? 'phone' : 'telephone');
        $dobCol = isset($colSet['date_of_birth']) ? 'date_of_birth' : (isset($colSet['dob']) ? 'dob' : null);
        $firstVisitCol = isset($colSet['first_ncd_visit']) ? 'first_ncd_visit' : (isset($colSet['last_visit_date']) ? 'last_visit_date' : null);
        
        $stmt = $pdo->query("
            SELECT v.*, mp.beneficiary AS ms_beneficiary, mp.family_name AS ms_family_name, mp.given_name AS ms_given_name, mp.tel AS ms_tel
            FROM (SELECT patient_id, MAX(" . $nameCol . ") AS " . $nameCol
                . ", MAX(gender) AS gender"
                . ($dobCol ? (", MAX(" . $dobCol . ") AS " . $dobCol) : '')
                . ", MAX(" . $phoneCol . ") AS " . $phoneCol
                . ($firstVisitCol ? (", MAX(" . $firstVisitCol . ") AS " . $firstVisitCol) : '')
                . " FROM " . MEDISOFT_DB . ".view_ncd_clients GROUP BY patient_id) v
            LEFT JOIN " . MEDISOFT_DB . ".patients mp ON mp.patient_id = v.patient_id
            LEFT JOIN ncd_patients p ON p.medisoft_patient_id = v.patient_id
            WHERE p.id IS NULL
        ");
        
        $missing = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$missing) return;
        
        $pdo->beginTransaction();
        $defaultFacilityId = (int) ($pdo->query("SELECT id FROM ncd_facilities WHERE COALESCE(is_active,1)=1 ORDER BY id LIMIT 1")->fetchColumn() ?: 1);
        
        $insPatient = $pdo->prepare("
            INSERT INTO ncd_patients 
            (patient_code, full_name, sex, phone, date_of_birth, medisoft_patient_id, is_active, created_at, updated_at)
            VALUES (:code, :name, :sex, :phone, :dob, :mid, 1, NOW(), NOW())
        ");
        
        $insEnroll = $pdo->prepare("
            INSERT INTO ncd_program_enrollments 
            (patient_id, facility_id, program, enrollment_date, care_status, is_active, created_at, updated_at)
            VALUES (:pid, :facility_id, 'ncd', :dt, 'active', 1, NOW(), NOW())
        ");

        foreach ($missing as $row) {
            $sex = 'Unknown';
            $genderRaw = (string) ($row['gender'] ?? '');
            if ($genderRaw === '1') { $sex = 'Male'; }
            elseif ($genderRaw === '2') { $sex = 'Female'; }
            elseif (stripos($genderRaw, 'Male') !== false) { $sex = 'Male'; }
            elseif (stripos($genderRaw, 'Female') !== false) { $sex = 'Female'; }
            
            $dob = $dobCol ? ($row[$dobCol] ?? null) : null;
            if (!$dob || !strtotime($dob)) { $dob = null; }
            
            $enrolDate = $firstVisitCol ? ($row[$firstVisitCol] ?? null) : null;
            if (!$enrolDate || !strtotime($enrolDate)) { $enrolDate = date('Y-m-d'); }

            $code = (string) $row['patient_id'];
            $name = $row[$nameCol] ?? null;
            if (!$name || trim((string) $name) === '') {
                $name = $row['ms_beneficiary'] ?? trim((string) (($row['ms_family_name'] ?? '') . ' ' . ($row['ms_given_name'] ?? '')));
            }
            $phone = ($row[$phoneCol] ?? null) ?: ($row['ms_tel'] ?? null);

            $insPatient->execute([
                ':code' => $code,
                ':name' => ($name && trim((string) $name) !== '') ? $name : ('MS-' . $row['patient_id']),
                ':sex'  => $sex,
                ':phone'=> $phone ?: null,
                ':dob'  => $dob,
                ':mid'  => $row['patient_id']
            ]);
            
            $newPid = $pdo->lastInsertId();
            
            $insEnroll->execute([
                ':pid' => $newPid,
                ':facility_id' => $defaultFacilityId,
                ':dt'  => $enrolDate
            ]);
        }
        
        $pdo->commit();

        // Clean up any mismatched patients no longer in Medisoft NCD service.
        // Only empty stubs are removed - see sync_prune_stale_ncd_patients().
        sync_prune_stale_ncd_patients();
    } catch (\Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("sync_new_ncd_clients error: " . $e->getMessage());
        /* A Medisoft view_ncd_clients that exists but cannot run here (missing
           DEFINER, old database name) or is missing: this is what leaves the
           worklist empty while the cards still count patients. Repair it and
           enrol once more (2026-09-23). The enrolment is idempotent: only
           patients not enrolled yet are inserted. */
        static $healed = false;
        if (!$healed && $e instanceof PDOException) {
            $healed = true;
            try {
                require_once __DIR__ . '/host_views.php';
                if (ncd_is_host_view_error($e)) {
                    $fixed = array_filter(ncd_host_views_repair(db()), fn($r) => $r['state'] === 'repaired')
                           + array_filter(ncd_host_views_create(db())['views'], fn($r) => $r['state'] === 'created');
                    if ($fixed) {
                        $GLOBALS['ncd_healed_in_request'] = true;   // an endpoint that failed on stale columns runs once more
                        if (function_exists('table_columns')) { table_columns('', '', true); }   // column lists read before the fix are stale
                        error_log('sync_new_ncd_clients: fixed ' . implode(', ', array_keys($fixed)) . ' - enrolling again');
                        sync_new_ncd_clients();
                    }
                }
            } catch (\Throwable $t) { error_log('sync_new_ncd_clients self-heal failed: ' . $t->getMessage()); }
        }
    }
}

/**
 * Prune local patients that are no longer present in Medisoft's NCD view.
 *
 * SAFETY REWRITE 2026-09-05. This replaced an unconditional statement:
 *
 *     DELETE FROM patients
 *     WHERE medisoft_patient_id IS NOT NULL
 *       AND medisoft_patient_id NOT IN (SELECT patient_id FROM <medisoft>.view_ncd_clients)
 *
 * Twelve foreign keys onto `patients` are ON DELETE CASCADE (encounters,
 * prescriptions, lab_orders, lab_results, appointments, screening_sessions,
 * patient_conditions, followup_events, encounter_diagnoses,
 * encounter_consumables, patient_identifiers, program_enrollments), so that one
 * statement destroyed a patient's entire clinical record the moment the view
 * stopped listing them. `vitals` has NO foreign key at all, so its rows were
 * left behind pointing at an id that no longer existed - which is where the
 * 5,143 orphaned vitals came from (5,649 rows, only 506 still resolve). Those
 * orphans cannot be recovered through the encounter route: measured live,
 * ZERO of them have an encounter_id that still resolves, because the encounters
 * cascaded away with the patient.
 *
 * view_ncd_clients is not a safe authority for deletion. Measured 2026-09-05:
 * it omits Epiphanie Nyirahabimana (medisoft 9618), who is a real Medisoft
 * patient with an `ncds` row and who carries, in this app, one encounter, one
 * vitals reading, two prescriptions (one already pushed to Medisoft as order
 * 301365), three appointments and a lab order. The old statement would have
 * destroyed all of it on the next login that also had a new client to insert.
 *
 * A patient carrying ANY clinical footprint is now never deleted; only genuinely
 * empty stubs are pruned, which is all the cleanup was ever for. Whatever is
 * kept is named in the error log so the mismatch stays visible.
 *
 * NOTE: the caller returns early when there are no new clients to insert, so
 * this runs only on a sync that actually inserted somebody - unchanged from the
 * original control flow, deliberately, to keep the performance profile the same.
 */
function sync_prune_stale_ncd_patients(): void
{
    $pdo = db();

    $candidates = $pdo->query("
        SELECT id, medisoft_patient_id, full_name
        FROM ncd_patients
        WHERE medisoft_patient_id IS NOT NULL
          AND medisoft_patient_id NOT IN (
              SELECT patient_id FROM " . MEDISOFT_DB . ".view_ncd_clients
          )
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (!$candidates) { return; }

    // Any row in one of these means a human recorded something for this patient.
    // program_enrollments is deliberately absent: sync_new_ncd_clients() creates
    // one for EVERY patient it inserts, so it is never evidence of care.
    $clinicalTables = [
        'encounters', 'vitals', 'prescriptions', 'lab_orders', 'lab_results',
        'appointments', 'screening_sessions', 'screenings', 'patient_conditions',
        'followup_events', 'encounter_diagnoses', 'encounter_consumables',
        'outreach_log', 'dispensing', 'transfers',
    ];

    $checks = [];
    foreach ($clinicalTables as $t) {
        $t = ncd_t($t);
        if (table_exists($t) && column_exists($t, 'patient_id')) {
            $checks[] = "(SELECT COUNT(*) FROM `" . $t . "` WHERE patient_id = ?)";
        }
    }

    // If we cannot prove a patient is empty, delete nothing. Failing closed here
    // costs a stale row; failing open costs a patient's record.
    if (!$checks) {
        error_log('[sync] prune skipped: no clinical tables available to prove emptiness');
        return;
    }

    $footprint = $pdo->prepare('SELECT ' . implode(' + ', $checks) . ' AS n');
    $del       = $pdo->prepare('DELETE FROM ncd_patients WHERE id = :pid');

    $preserved = [];
    $removed   = 0;

    foreach ($candidates as $c) {
        $pid = (int) $c['id'];
        $footprint->execute(array_fill(0, count($checks), $pid));
        if ((int) $footprint->fetchColumn() > 0) {
            $preserved[] = $c['medisoft_patient_id'] . ' ' . $c['full_name'];
            continue;
        }
        $del->execute(['pid' => $pid]);
        $removed++;
    }

    if ($preserved) {
        error_log('[sync] kept ' . count($preserved) . ' patient(s) absent from view_ncd_clients but carrying clinical data: '
            . implode('; ', array_slice($preserved, 0, 20)));
    }
    if ($removed) {
        error_log('[sync] pruned ' . $removed . ' empty patient stub(s) no longer in view_ncd_clients');
    }
}



