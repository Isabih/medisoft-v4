<?php
require __DIR__ . '/../includes/bootstrap.php';

/* Ported 2026-09-01 from the sibling app at htdocs/hearts360 (its screening
   module - modal, register page, this endpoint). The screening_sessions and
   screenings tables already existed in hearts360_v2: both apps' migration
   lineages were applied to this database (see schema_migrations). The one
   functional change from the source is current_local_user_id() for the
   screened_by FK. */

/**
 * NCD screening sub-module (opportunistic screening modal — OPD, community, DHIS2 parity).
 *
 *   GET  ?patient_id=|patient_code=[&limit=20]
 *        → screening sessions (newest first) with their bp/bs rows.
 *
 *   POST {
 *     patient|patient_id|patient_code,            -- required
 *     encounter_id?, source? (opd|ncd|community|outreach|dhis2), source_key?,
 *     weight_kg?, height_cm?, waist_cm?, spo2?,
 *     systolic_bp?, diastolic_bp?,                -- both or neither
 *     blood_sugar_mg_dl?, glucose_test_method?,   -- method required with sugar
 *     tobacco_smoking?, alcohol_drinking?,        -- booleans (gates)
 *     smoking_status?, smoking_duration?,         -- sub-answers when tobacco = yes
 *     alcohol_level?, alcohol_duration?,          -- sub-answers when alcohol = yes
 *     urination_problem?,                         -- cancer info (yes → refer note)
 *     chronic_history?,                           -- gate for the disease breakdown
 *     chronic_cancer?, chronic_hiv?, chronic_kidney?, chronic_liver?,
 *     chronic_respiratory?, chronic_other_cvd?,   -- sub-answers when history = yes
 *     htn_case_type?, on_htn_medication?, dm_case_type?, on_dm_medication?,
 *     referred?, referred_to?, notes?,
 *     book_confirmation? (bool), confirmation_date? (Y-m-d, default +7 days)
 *   }
 *        → creates 1 screening_sessions row + up to 2 screenings rows (bp/bs),
 *          computes DHIS2-tracker-parity statuses server-side, optionally books
 *          bp_confirmation / bs_confirmation appointments for raised results.
 *
 * Status rules mirror the MOH DHIS2 "NCD tracker" program rules (program
 * L4DxA2Y3mqQ option sets), so a future push to the tracker is a 1:1 copy.
 */

/** BP category — verified against the MOH tracker's own program rules:
 *  Emergency ≥180 sys (dia >110 kept sensible — MOH's dia clause is a typo);
 *  Hypertension 140–179 sys or 90–109 dia; Pre Hypertension 130–139 sys;
 *  Hypotension <90 sys / <60 dia; Normal otherwise (128/82 → Normal). */
function screening_bp_status(?float $sys, ?float $dia): ?string
{
    if ($sys === null || $dia === null) return null;
    if ($sys >= 180 || $dia > 110)  return 'Emergency Hypertension';
    if ($sys >= 140 || $dia >= 90)  return 'Hypertension';
    if ($sys < 90   || $dia < 60)   return 'Hypotension';
    if ($sys >= 130)                return 'Pre Hypertension';
    return 'Normal';
}

/** Blood sugar category — MOH tracker parity (mg/dl):
 *  fasting 70–100 Normal / 101–125 Pre / ≥126 Diabetes;
 *  random 70–140 Normal / 141–199 Pre / ≥200 Diabetes; <70 Hypo; ≥400 Emergency. */
function screening_bs_status(?float $bs, string $method): ?string
{
    if ($bs === null) return null;
    if ($bs >= 400) return 'Emergency Hyperglycemia';
    if ($bs < 70)   return 'HypoGlycemia';
    if ($method === 'fasting') {
        if ($bs >= 126) return 'Diabetes';
        if ($bs > 100)  return 'Pre-diabetes';
    } else { // random
        if ($bs >= 200) return 'Diabetes';
        if ($bs > 140)  return 'Pre-diabetes';
    }
    return 'Normal';
}

/** BMI category — MOH tracker parity: <18.5 Underweight, 18.5–24.9 Normal,
 *  25–29.9 Overweight, 30–39.9 Obesity, >=40 Severe obesity. */
function screening_bmi_status(?float $bmi): ?string
{
    if ($bmi === null) return null;
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25)   return 'Normal';
    if ($bmi < 30)   return 'Overweight';
    if ($bmi < 40)   return 'Obesity';
    return 'Severe obesity';
}

/** Waist circumference — MOH tracker parity: Normal M ≤94 / F ≤80;
 *  Abnormal M ≥102 / F ≥88; the band in between gets NO status (borderline). */
function screening_wc_status(?float $wc, string $sex): ?string
{
    if ($wc === null) return null;
    $f = (strcasecmp($sex, 'Female') === 0);
    if ($wc >= ($f ? 88 : 102)) return 'Abnormal';
    if ($wc <= ($f ? 80 : 94))  return 'Normal';
    return null; // borderline band — tracker leaves it blank
}

/** SpO2 — MOH tracker parity: ≥95 Normal, <95 'High risk'. */
function screening_spo2_status(?int $spo2): ?string
{
    if ($spo2 === null) return null;
    return ($spo2 < 95) ? 'High risk' : 'Normal';
}

/** Age eligibility check — Males 40+, Females 35+ for BP/BS screening */
function screening_meets_age_criteria(?string $sex, ?string $dob): ?bool
{
    if (!$sex || !$dob) return null;
    
    $birthDate = new DateTime($dob);
    $today      = new DateTime();
    $age        = $today->diff($birthDate)->y;
    
    $isFemale   = (strcasecmp($sex, 'Female') === 0);
    $minAge     = $isFemale ? 35 : 40;
    
    return $age >= $minAge;
}

/** Recommendation — DHIS2 '... measure taken' parity. */
function screening_recommendation(?string $status): ?string
{
    if ($status === null) return null;
    if (stripos($status, 'Emergency') !== false) {
        return 'Immediate reference to the health facility';
    }
    if (in_array($status, ['Hypertension', 'Diabetes', 'HypoGlycemia', 'Hypotension'], true)) {
        return 'Enroll in NCD Clinic or Transfer to HC';
    }
    if (in_array($status, ['Pre Hypertension', 'Pre-diabetes'], true)) {
        return 'Counselling and Screening every year';
    }
    return 'Screening every year';
}

function screening_num($v): ?float
{
    return ($v === null || $v === '' || !is_numeric($v)) ? null : (float) $v;
}

function screening_bool($v): ?int
{
    if ($v === null || $v === '') return null;
    return filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ? 1 : 0;
}

/**
 * Read one visit-level row per Medisoft patient/date/service. ANC measurements
 * are merged below by visit key so a shared ANC visit cannot appear twice.
 */
function medisoft_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        MEDISOFT_HOST,
        defined('MEDISOFT_PORT') ? MEDISOFT_PORT : '3306',
        MEDISOFT_DB
    );
    $pdo = new PDO($dsn, MEDISOFT_USER, MEDISOFT_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ]);
    return $pdo;
}

function medisoft_screening_rows(string $q, string $source, string $days, ?string $from, ?string $to, int $limit = 300): array
{
    $pdo = medisoft_db();
    $db = MEDISOFT_DB;
    $where = [];
    $args = [];
    if ($q !== '') {
        $where[] = "(CONCAT_WS(' ', mp.given_name, mp.family_name) LIKE :mq OR CONCAT('MS-', mp.patient_id) LIKE :mq OR CAST(mp.patient_id AS CHAR) LIKE :mq OR mp.tel LIKE :mq)";
        $args['mq'] = '%' . $q . '%';
    }
    $where[] = '((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 40) OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 35))';
    $where[] = "TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''";
    $serviceMap = ['opd' => [1], 'ncd' => [2], 'anc' => [3], 'fp' => [4], 'community' => [5]];
    if ($source !== '' && !isset($serviceMap[$source]) && $source !== 'anc') return [];
    if (isset($serviceMap[$source])) {
        $where[] = 'vs.service IN (' . implode(',', $serviceMap[$source]) . ')';
    }
    if ($days === '1') $where[] = 'DATE(vs.date) = CURDATE()';
    elseif ($days === '7') $where[] = 'vs.date >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
    elseif ($days === '30') $where[] = 'vs.date >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 'vs.date >= :mf'; $args['mf'] = $from . ' 00:00:00'; }
    if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $where[] = 'vs.date <= :mt'; $args['mt'] = $to . ' 23:59:59'; }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $sql = "SELECT mp.patient_id, mp.patient_id AS client_id, up.upid,
                   CONCAT('MS-', mp.patient_id) AS patient_code,
                   CONCAT_WS(' ', mp.given_name, mp.family_name) AS full_name, mp.sex,
                   TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) AS age, mp.age AS date_of_birth, mp.tel AS phone,
                   DATE(vs.date) AS visit_date,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('systolic','systolic bp') THEN vs.value END) AS systolic_bp,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('diastolic','diastolic bp') THEN vs.value END) AS diastolic_bp,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('poids','weight') THEN vs.value END) AS weight_kg,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('height','taille') THEN vs.value END) AS height_cm,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('bg','blood sugar','blood glucose','glycemie') THEN vs.value END) AS blood_sugar_mg_dl,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('oxygene','oxygen','spo2','spo2 (%)') THEN vs.value END) AS spo2,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('rate','pulse','heart rate') THEN vs.value END) AS pulse,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('temperature','temp') THEN vs.value END) AS temperature,
                   MAX(CASE WHEN LOWER(v.vitael) IN ('respiratory rate','respiration rate','rr') THEN vs.value END) AS respiratory_rate,
                   CASE vs.service WHEN 1 THEN 'opd' WHEN 2 THEN 'ncd' WHEN 3 THEN 'anc'
                                   WHEN 4 THEN 'fp' WHEN 5 THEN 'community' ELSE 'other' END AS source
            FROM `$db`.vital_sign vs
            LEFT JOIN `$db`.vitael_sign v ON v.id = vs.vital_id
            JOIN `$db`.patients mp ON mp.patient_id = vs.patient_id
            LEFT JOIN (SELECT patient_id, MAX(upid) AS upid FROM `$db`.upid_patients GROUP BY patient_id) up ON up.patient_id = mp.patient_id
            $whereSql
            GROUP BY mp.patient_id, up.upid, mp.given_name, mp.family_name, mp.sex, mp.age, mp.tel,
                     DATE(vs.date), vs.service
            HAVING systolic_bp IS NOT NULL AND diastolic_bp IS NOT NULL
            ORDER BY visit_date DESC, patient_code ASC
            LIMIT $limit";
    $st = $pdo->prepare($sql);
    foreach ($args as $key => $value) $st->bindValue(':' . $key, $value);
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $ancWhere = [];
    $ancArgs = [];
    if ($q !== '') {
        $ancWhere[] = "(CONCAT_WS(' ', mp.given_name, mp.family_name) LIKE :aq OR CONCAT('MS-', mp.patient_id) LIKE :aq OR CAST(mp.patient_id AS CHAR) LIKE :aq OR mp.tel LIKE :aq)";
        $ancArgs['aq'] = '%' . $q . '%';
    }
    $ancWhere[] = '((mp.sex = 1 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 40) OR (mp.sex = 2 AND TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) >= 35))';
    $ancWhere[] = "TRIM(CONCAT_WS(' ', mp.given_name, mp.family_name)) <> ''";
    if ($source && $source !== 'anc') return $rows;
    if ($days === '1') $ancWhere[] = 'DATE(av.created_at) = CURDATE()';
    elseif ($days === '7') $ancWhere[] = 'av.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
    elseif ($days === '30') $ancWhere[] = 'av.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $ancWhere[] = 'av.created_at >= :af'; $ancArgs['af'] = $from . ' 00:00:00'; }
    if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $ancWhere[] = 'av.created_at <= :at'; $ancArgs['at'] = $to . ' 23:59:59'; }
    $ancSql = "SELECT mp.patient_id, mp.patient_id AS client_id, up.upid,
                      CONCAT('MS-', mp.patient_id) AS patient_code,
                      CONCAT_WS(' ', mp.given_name, mp.family_name) AS full_name, mp.sex,
                      TIMESTAMPDIFF(YEAR, mp.age, CURDATE()) AS age, mp.age AS date_of_birth, mp.tel AS phone,
                      DATE(av.created_at) AS visit_date, NULL AS systolic_bp, NULL AS diastolic_bp, av.bp,
                      av.weight_kg, av.height_cm, av.muac_cm AS muac, av.rr, av.hr AS pulse,
                      av.temperature, 'anc' AS source
               FROM `$db`.anc_vitals av
               JOIN `$db`.patients mp ON mp.patient_id = av.patient_id
               LEFT JOIN (SELECT patient_id, MAX(upid) AS upid FROM `$db`.upid_patients GROUP BY patient_id) up ON up.patient_id = mp.patient_id" .
               ($ancWhere ? ' WHERE ' . implode(' AND ', $ancWhere) . " AND NULLIF(TRIM(av.bp), '') IS NOT NULL" : " WHERE NULLIF(TRIM(av.bp), '') IS NOT NULL") .
               ' ORDER BY visit_date DESC, patient_code ASC LIMIT 300';
    $ast = $pdo->prepare($ancSql);
    foreach ($ancArgs as $key => $value) $ast->bindValue(':' . $key, $value);
    $ast->execute();
    foreach (($ast->fetchAll(PDO::FETCH_ASSOC) ?: []) as $anc) {
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)\s*$/', (string) ($anc['bp'] ?? ''), $bp)) {
            $anc['systolic_bp'] = (float) $bp[1];
            $anc['diastolic_bp'] = (float) $bp[2];
        }
        $key = $anc['patient_id'] . '|' . $anc['visit_date'] . '|anc';
        $found = false;
        foreach ($rows as &$row) {
            if ($row['patient_id'] . '|' . $row['visit_date'] . '|' . $row['source'] === $key) {
                foreach (['systolic_bp', 'diastolic_bp', 'weight_kg', 'height_cm'] as $field) {
                    if ($row[$field] === null && $anc[$field] !== null) $row[$field] = $anc[$field];
                }
                $row['muac'] = $anc['muac'];
                $found = true;
                break;
            }
        }
        unset($row);
        if (!$found) $rows[] = $anc;
    }
    return $rows;
}

/**
 * Self-healing schema (2026-09-20): on a facility install where this module's
 * migrations were never run, screening_sessions doesn't exist yet and every
 * save/list here fails with "Table 'screening_sessions' doesn't exist". Rather
 * than requiring someone to run `php sql/migrate.php` by hand on every new
 * facility box, create it automatically on first use of this endpoint.
 *
 * DDL is copied verbatim from sql/create_screening_sessions.sql - not
 * reinvented - so it stays byte-identical to what that migration file would
 * do, and running that migration later (or on a box that already has the
 * table) is a harmless no-op either way.
 *
 * The `screenings` table itself predates this module and is assumed already
 * present (see the file header comment above), but it's missing columns this
 * module's queries need until sql/migrations/0061_screening_result_link.sql
 * has run too - same guarded ADD COLUMN IF NOT EXISTS pattern as that file,
 * so both pieces self-heal together instead of failing halfway through a save
 * with "Unknown column 'session_id'".
 */
function ensure_screening_tables(): void
{
    static $checked = false;
    if ($checked) return; // cheap either way (metadata-only), but no need to repeat within one request
    $checked = true;

    // Schema is owned by db/migrations (001 baseline creates ncd_screening_sessions,
    // the companion columns and the FK). The DDL below is only a safety net for a
    // database that somehow predates the runner - it never runs on a migrated one.
    if (table_exists('ncd_screening_sessions') && column_exists('ncd_screenings', 'session_id')) { return; }

    $pdo = db();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS ncd_screening_sessions (
          id                   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          patient_id           BIGINT UNSIGNED NOT NULL,
          facility_id          BIGINT UNSIGNED NULL,
          encounter_id         BIGINT UNSIGNED NULL,
          screened_by          BIGINT UNSIGNED NULL,
          screened_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          source               ENUM('opd', 'ncd', 'community', 'outreach', 'anc', 'fp', 'nutrition', 'dhis2') NULL DEFAULT 'opd',
          source_key           VARCHAR(255) NULL,
          weight_kg            DECIMAL(5,2) NULL,
          height_cm            DECIMAL(5,1) NULL,
          bmi                  DECIMAL(5,2) NULL,
          bmi_status           VARCHAR(50) NULL,
          obesity_case_type    ENUM('new', 'known', 'na') NULL,
          waist_cm             DECIMAL(5,1) NULL,
          wc_status            VARCHAR(50) NULL,
          spo2                 SMALLINT UNSIGNED NULL,
          spo2_status          VARCHAR(50) NULL,
          glucose_test_method  ENUM('random', 'fasting') NULL,
          tobacco_smoking      TINYINT(1) NULL,
          smoking_status       VARCHAR(100) NULL,
          smoking_duration     VARCHAR(50) NULL,
          alcohol_drinking     TINYINT(1) NULL,
          alcohol_level        VARCHAR(100) NULL,
          alcohol_duration     VARCHAR(50) NULL,
          urination_problem    TINYINT(1) NULL,
          chronic_history      TINYINT(1) NULL,
          chronic_cancer       TINYINT(1) NULL,
          chronic_hiv          TINYINT(1) NULL,
          chronic_kidney       TINYINT(1) NULL,
          chronic_liver        TINYINT(1) NULL,
          chronic_respiratory  TINYINT(1) NULL,
          chronic_other_cvd    TINYINT(1) NULL,
          referred             TINYINT(1) NOT NULL DEFAULT 0,
          referred_to          VARCHAR(255) NULL,
          notes                TEXT NULL,
          created_at           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at           TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_session_patient (patient_id, screened_at),
          INDEX idx_session_facility (facility_id, screened_at),
          INDEX idx_session_source (source, screened_at),
          INDEX idx_session_screened_by (screened_by),
          UNIQUE KEY uq_source_key (source_key),
          CONSTRAINT ncd_fk_session_patient FOREIGN KEY (patient_id) REFERENCES ncd_patients(id) ON DELETE CASCADE,
          CONSTRAINT ncd_fk_session_facility FOREIGN KEY (facility_id) REFERENCES ncd_facilities(id) ON DELETE SET NULL,
          CONSTRAINT ncd_fk_session_encounter FOREIGN KEY (encounter_id) REFERENCES ncd_encounters(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    // Companion columns on `screenings` (sql/migrations/0061_screening_result_link.sql).
    // MySQL has no ADD COLUMN IF NOT EXISTS, so check information_schema first,
    // same guard that migration file itself uses.
    $addColumnIfMissing = static function (string $column, string $ddl) use ($pdo): void {
        $exists = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ncd_screenings' AND COLUMN_NAME = " . $pdo->quote($column)
        )->fetchColumn();
        if ($exists === 0) {
            try { $pdo->exec("ALTER TABLE ncd_screenings ADD COLUMN $ddl"); } catch (Throwable $e) { /* best-effort */ }
        }
    };
    $addColumnIfMissing('session_id', 'session_id BIGINT UNSIGNED NULL AFTER patient_id');
    $addColumnIfMissing('status_label', 'status_label VARCHAR(50) NULL');
    $addColumnIfMissing('case_type', "case_type ENUM('new','known','na') NULL");
    $addColumnIfMissing('on_medication', 'on_medication TINYINT(1) NULL');

    $hasIndex = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ncd_screenings' AND INDEX_NAME = 'idx_screen_session'"
    )->fetchColumn();
    if ($hasIndex === 0) {
        try { $pdo->exec("ALTER TABLE ncd_screenings ADD INDEX idx_screen_session (session_id, screening_type)"); } catch (Throwable $e) { /* best-effort */ }
    }

    $hasFk = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ncd_screenings' AND CONSTRAINT_NAME IN ('fk_screen_session','ncd_fk_screen_session')"
    )->fetchColumn();
    if ($hasFk === 0) {
        // Same tolerance as the migration file: skip silently if pre-existing
        // orphaned session_id values would make the FK fail. The column and
        // index above are the part this module actually depends on.
        try { $pdo->exec("ALTER TABLE ncd_screenings ADD CONSTRAINT ncd_fk_screen_session FOREIGN KEY (session_id) REFERENCES ncd_screening_sessions(id) ON DELETE CASCADE"); } catch (Throwable $e) { /* best-effort */ }
    }
}

safe_endpoint(function (): void {
    ensure_screening_tables();
    $method = $_SERVER['REQUEST_METHOD'];
    // (resource label for error reporting is passed as 2nd arg below)

    if ($method === 'GET') {
        // ---- Confirmation cohort mode (Worklist "Raised BP/BS — awaiting") ----
        // Returns worklist-row-shaped objects so the existing renderer maps them
        // 1:1 (vital cell shows the raised screening reading, date = booked
        // confirmation visit when one exists).
        $cohort = query_param('cohort');
        if ($cohort === 'awaiting_bp' || $cohort === 'awaiting_bs') {
            $type = ($cohort === 'awaiting_bp') ? 'bp' : 'bs';
            $vt   = ($type === 'bp') ? 'bp_confirmation' : 'bs_confirmation';
            $rows = run_select(
                "SELECT
                    DATE(ap.appointment_date) AS visit_date,
                    COALESCE(ap.status, 'awaiting confirmation') AS appointment_status,
                    '$vt' AS visit_type,
                    ap.id AS appointment_id,
                    p.id AS patient_id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
                    s.systolic_bp, s.diastolic_bp, s.blood_sugar_mg_dl AS rbs_mg_dl,
                    s.id AS screening_id, s.screened_at,
                    CONCAT(COALESCE(s.status_label, 'Raised'), ' at screening · ',
                           DATE_FORMAT(s.screened_at, '%b %e')) AS conditions_text
                 FROM ncd_screenings s
                 JOIN ncd_patients p ON p.id = s.patient_id AND p.deleted_at IS NULL
                 LEFT JOIN ncd_appointments ap ON ap.id = s.confirmation_appointment_id
                 WHERE s.screening_type = :t AND s.is_raised = 1 AND s.confirmation_status = 'awaiting'
                 ORDER BY s.screened_at DESC
                 LIMIT 200", ['t' => $type]
            );
            json_response(['ok' => true, 'mode' => 'cohort', 'cohort' => $cohort, 'data' => $rows]);
        }

        // ---- Screenings page list mode -----------------------------------------
        // GET ?list=1[&q=][&source=][&result=][&outcome=][&days=] → sessions
        // joined with patient + bp/bs rows + global stat counts for the cards.
        if (query_param('list')) {
            $where = ['p.deleted_at IS NULL'];
            $args  = [];
            $q = trim((string) query_param('q', ''));
            if ($q !== '') {
                $where[] = '(p.full_name LIKE :q OR p.patient_code LIKE :q OR p.phone LIKE :q)';
                $args['q'] = '%' . $q . '%';
            }
            $src = query_param('source');
            if (in_array($src, ['opd', 'ncd', 'community', 'outreach', 'anc', 'fp', 'nutrition', 'dhis2'], true)) {
                $where[] = 's.source = :src';
                $args['src'] = $src;
            }
            $days = query_param('days');
            if ($days === '1')      { $where[] = 'DATE(s.screened_at) = CURDATE()'; }
            elseif ($days === '7')  { $where[] = 's.screened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'; }
            elseif ($days === '30') { $where[] = 's.screened_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'; }
            // Custom date range (inclusive; either bound may be given alone).
            $from = query_param('from'); $to = query_param('to');
            if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $where[] = 's.screened_at >= :df'; $args['df'] = $from . ' 00:00:00'; }
            if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))     { $where[] = 's.screened_at <= :dt'; $args['dt'] = $to . ' 23:59:59'; }
            $result = query_param('result');
            if ($result === 'bp_raised')      { $where[] = 'bp.is_raised = 1'; }
            elseif ($result === 'bs_raised')  { $where[] = 'bs.is_raised = 1'; }
            elseif ($result === 'obesity')    { $where[] = "s.bmi_status IN ('Obesity','Severe obesity')"; }
            elseif ($result === 'normal')     { $where[] = 'COALESCE(bp.is_raised,0) = 0 AND COALESCE(bs.is_raised,0) = 0'; }
            $outcome = query_param('outcome');
            if ($outcome === 'awaiting')       { $where[] = "(bp.confirmation_status = 'awaiting' OR bs.confirmation_status = 'awaiting')"; }
            elseif ($outcome === 'confirmed')  { $where[] = "(bp.confirmation_status = 'confirmed' OR bs.confirmation_status = 'confirmed')"; }
            elseif ($outcome === 'ruled_out')  { $where[] = "COALESCE(bp.confirmation_status,'ruled_out') <> 'awaiting' AND COALESCE(bs.confirmation_status,'ruled_out') <> 'awaiting'
                                                            AND COALESCE(bp.confirmation_status,'ruled_out') <> 'confirmed' AND COALESCE(bs.confirmation_status,'ruled_out') <> 'confirmed'
                                                            AND (bp.id IS NOT NULL OR bs.id IS NOT NULL)"; }
            elseif ($outcome === 'referred')   { $where[] = 's.referred = 1'; }
            $rows = [];
            $localAvailable = true;
            try {
                $rows = run_select(
                    "SELECT s.id, s.screened_at, s.source, s.referred, s.referred_to,
                            s.bmi, s.bmi_status, s.wc_status, s.spo2, s.spo2_status,
                            p.id AS patient_id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
                            bp.systolic_bp, bp.diastolic_bp, bp.status_label AS bp_status, bp.confirmation_status AS bp_conf,
                            bs.blood_sugar_mg_dl, bs.status_label AS bs_status, bs.confirmation_status AS bs_conf,
                            ap.appointment_date AS next_visit, ap.status AS next_visit_status
                     FROM ncd_screening_sessions s
                     JOIN ncd_patients p ON p.id = s.patient_id
                     LEFT JOIN ncd_screenings bp ON bp.session_id = s.id AND bp.screening_type = 'bp'
                     LEFT JOIN ncd_screenings bs ON bs.session_id = s.id AND bs.screening_type = 'bs'
                     LEFT JOIN ncd_appointments ap ON ap.id = COALESCE(bp.confirmation_appointment_id, bs.confirmation_appointment_id)
                     WHERE " . implode(' AND ', $where) . "
                     ORDER BY s.screened_at DESC, s.id DESC LIMIT 300", $args
                );
            } catch (PDOException $e) {
                $localAvailable = false;
                error_log('[screenings] local screening query unavailable: ' . $e->getMessage());
            }
            $medisoftError = null;
            try {
                $medisoftRows = [];
                if (($result === null || $result === '') && ($outcome === null || $outcome === '')) {
                    $medisoftRows = medisoft_screening_rows($q, (string) ($src ?: ''), (string) ($days ?: ''), $from ?: null, $to ?: null);
                }
                foreach ($medisoftRows as &$medisoftRow) {
                    $medisoftRow['screened_at'] = $medisoftRow['visit_date'];
                    $medisoftRow['data_source'] = 'medisoft';
                    $medisoftRow['bmi'] = (is_numeric($medisoftRow['weight_kg'] ?? null) && is_numeric($medisoftRow['height_cm'] ?? null) && (float) $medisoftRow['height_cm'] > 0)
                        ? round((float) $medisoftRow['weight_kg'] / pow((float) $medisoftRow['height_cm'] / 100, 2), 2) : null;
                    $medisoftRow['bmi_status'] = screening_bmi_status($medisoftRow['bmi']);
                    $medisoftRow['bp_status'] = screening_bp_status(
                        is_numeric($medisoftRow['systolic_bp'] ?? null) ? (float) $medisoftRow['systolic_bp'] : null,
                        is_numeric($medisoftRow['diastolic_bp'] ?? null) ? (float) $medisoftRow['diastolic_bp'] : null
                    );
                    $medisoftRow['bs_status'] = screening_bs_status(
                        is_numeric($medisoftRow['blood_sugar_mg_dl'] ?? null) ? (float) $medisoftRow['blood_sugar_mg_dl'] : null,
                        'random'
                    );
                    $medisoftRow['source'] = $medisoftRow['source'] ?: 'other';
                    $medisoftRow['referred'] = 0;
                }
                unset($medisoftRow);
                $rows = array_merge($rows, $medisoftRows);
                usort($rows, static function ($a, $b): int {
                    return strtotime((string) ($b['screened_at'] ?? $b['visit_date'] ?? '')) <=> strtotime((string) ($a['screened_at'] ?? $a['visit_date'] ?? ''));
                });
                $rows = array_slice($rows, 0, 300);
            } catch (Throwable $e) {
                $medisoftError = 'Medisoft vital signs are temporarily unavailable.';
                error_log('[screenings] Medisoft vital signs query failed: ' . $e->getMessage());
            }
            // Global card counts (unfiltered — clicking a card applies the filter).
            $n = function (string $sql): int {
                try {
                    return (int) (run_select($sql)[0]['n'] ?? 0);
                } catch (PDOException $e) {
                    error_log('[screenings] local screening stats unavailable: ' . $e->getMessage());
                    return 0;
                }
            };
            $stats = [
                'total'     => $n("SELECT COUNT(*) AS n FROM ncd_screening_sessions s JOIN ncd_patients p ON p.id = s.patient_id AND p.deleted_at IS NULL"),
                'today'     => $n("SELECT COUNT(*) AS n FROM ncd_screening_sessions s JOIN ncd_patients p ON p.id = s.patient_id AND p.deleted_at IS NULL WHERE DATE(s.screened_at) = CURDATE()"),
                'awaiting'  => $n("SELECT COUNT(DISTINCT s.id) AS n FROM ncd_screening_sessions s JOIN ncd_screenings x ON x.session_id = s.id WHERE x.confirmation_status = 'awaiting'"),
                'confirmed' => $n("SELECT COUNT(DISTINCT s.id) AS n FROM ncd_screening_sessions s JOIN ncd_screenings x ON x.session_id = s.id WHERE x.confirmation_status = 'confirmed'"),
                'ruled'     => $n("SELECT COUNT(DISTINCT s.id) AS n FROM ncd_screening_sessions s JOIN ncd_screenings x ON x.session_id = s.id
                                   WHERE NOT EXISTS (SELECT 1 FROM ncd_screenings y WHERE y.session_id = s.id AND y.confirmation_status IN ('awaiting','confirmed'))"),
                'referred'  => $n("SELECT COUNT(*) AS n FROM ncd_screening_sessions s WHERE s.referred = 1"),
            ];
            if (!$localAvailable) {
                $stats['total'] = count($rows);
                $stats['today'] = count(array_filter($rows, static function (array $row): bool {
                    return substr((string) ($row['screened_at'] ?? ''), 0, 10) === date('Y-m-d');
                }));
            }
            // The cards above only ever counted native screening_sessions rows,
            // but the table beneath them also lists older Medisoft-vitals-sourced
            // screenings (medisoft_screening_rows() above — Family Planning/OPD
            // visits recorded before this NCD module existed). That made "Total
            // screened" undercount whatever the table itself was visibly showing.
            // Fetched unfiltered (not reused from $rows), because these cards are
            // documented as global counts, independent of the person's current
            // search/filter — $rows is empty of Medisoft rows entirely whenever a
            // result/outcome filter is active (see the guard above).
            try {
                // No display cap here (unlike the $rows fetch above, and unlike
                // medisoft_screening_rows()'s own 300-row default) — a true count
                // needs every matching row, not just the newest page of them.
                $medisoftStatsRows = medisoft_screening_rows('', '', '', null, null, 100000);
                $stats['total'] += count($medisoftStatsRows);
                $stats['today'] += count(array_filter($medisoftStatsRows, static function (array $row): bool {
                    return substr((string) ($row['visit_date'] ?? ''), 0, 10) === date('Y-m-d');
                }));
                // These rows have no confirmation-appointment workflow at all (no
                // session_id, no confirmation_status) — they predate it — so only
                // ones that came back genuinely normal are counted as "ruled out /
                // normal"; one showing Hypertension/Pre-diabetes/etc. with no way
                // to know whether it was ever followed up is left out of every
                // outcome bucket rather than guessed into "ruled out".
                $stats['ruled'] += count(array_filter($medisoftStatsRows, static function (array $row): bool {
                    $bp = screening_bp_status(
                        is_numeric($row['systolic_bp'] ?? null) ? (float) $row['systolic_bp'] : null,
                        is_numeric($row['diastolic_bp'] ?? null) ? (float) $row['diastolic_bp'] : null
                    );
                    $bs = screening_bs_status(is_numeric($row['blood_sugar_mg_dl'] ?? null) ? (float) $row['blood_sugar_mg_dl'] : null, 'random');
                    return ($bp === null || $bp === 'Normal') && ($bs === null || $bs === 'Normal');
                }));
            } catch (Throwable $e) {
                error_log('[screenings] Medisoft stats query failed: ' . $e->getMessage());
            }
            json_response(['ok' => true, 'mode' => 'list', 'stats' => $stats, 'data' => $rows,
                           'medisoft' => ['ok' => $medisoftError === null, 'error' => $medisoftError]]);
        }

        $pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
        // patient_resolved lets a caller (screening.js, before showing the vitals
        // form) tell "no history yet" apart from "this code doesn't link to a
        // real patient at all" — both would otherwise return an empty data: [].
        if (!$pid) {
            // Not linked yet — if the code names a real Medisoft patient, hand
            // back their National ID / UPID too, so the caller can pre-fill
            // "Register new patient" instead of leaving staff to look them up
            // and retype them by hand.
            $medisoftLookup = null;
            $rawCode = trim((string) query_param('patient_code'));
            $medisoftId = $rawCode !== '' ? (int) preg_replace('/^MS-/i', '', $rawCode) : 0;
            if ($medisoftId > 0) {
                try {
                    $ms = run_select(
                        "SELECT p.nida,
                                (SELECT MAX(up.upid) FROM " . MEDISOFT_DB . ".upid_patients up WHERE up.patient_id = p.patient_id) AS upid
                           FROM " . MEDISOFT_DB . ".patients p WHERE p.patient_id = :id",
                        ['id' => $medisoftId]
                    );
                    if (!empty($ms[0]) && !empty($ms[0]['nida'])) {
                        $medisoftLookup = ['nida' => $ms[0]['nida'], 'upid' => $ms[0]['upid'] ?: null];
                    }
                } catch (Throwable $e) { /* best-effort only — registration still works without this */ }
            }
            json_response(['ok' => true, 'data' => [], 'patient_resolved' => false, 'medisoft_lookup' => $medisoftLookup]);
        }
        $limit = max(1, min(100, (int) (query_param('limit') ?: 20)));
        $sessions = run_select(
            "SELECT s.id, s.patient_id, s.encounter_id, s.screened_at, s.source, s.source_key,
                    s.weight_kg, s.height_cm, s.bmi, s.bmi_status, s.obesity_case_type, s.waist_cm, s.wc_status,
                    s.spo2, s.spo2_status, s.glucose_test_method, s.tobacco_smoking, s.alcohol_drinking,
                    s.smoking_status, s.smoking_duration, s.alcohol_level, s.alcohol_duration,
                    s.urination_problem, s.chronic_history, s.chronic_cancer, s.chronic_hiv,
                    s.chronic_kidney, s.chronic_liver, s.chronic_respiratory, s.chronic_other_cvd,
                    s.referred, s.referred_to, s.notes, u.fullname AS screened_by_name
             FROM ncd_screening_sessions s LEFT JOIN users u ON u.id = s.screened_by
             WHERE s.patient_id = :p ORDER BY s.screened_at DESC, s.id DESC LIMIT $limit",
            ['p' => $pid]
        );
        if ($sessions) {
            $ids = array_column($sessions, 'id');
            $in  = implode(',', array_map('intval', $ids));
            $rows = run_select(
                "SELECT id, session_id, screening_type, systolic_bp, diastolic_bp, blood_sugar_mg_dl,
                        is_raised, status_label, case_type, on_medication, confirmation_status, confirmation_appointment_id
                 FROM ncd_screenings WHERE session_id IN ($in)"
            );
            $bySession = [];
            foreach ($rows as $r) { $bySession[$r['session_id']][$r['screening_type']] = $r; }
            foreach ($sessions as &$s) {
                $s['bp'] = $bySession[$s['id']]['bp'] ?? null;
                $s['bs'] = $bySession[$s['id']]['bs'] ?? null;
            }
            unset($s);
        }
        json_response(['ok' => true, 'data' => $sessions, 'patient_resolved' => true]);
    }

    if ($method === 'POST') {
        $body = request_json();
        $body['patient_id'] = resolve_patient_id($body);
        require_payload_fields($body, ['patient_id']);
        validate_enum($body, 'source', ['opd', 'ncd', 'community', 'outreach', 'anc', 'fp', 'nutrition', 'dhis2']);
        validate_enum($body, 'glucose_test_method', ['random', 'fasting']);
        validate_enum($body, 'htn_case_type', ['new', 'known', 'na']);
        validate_enum($body, 'dm_case_type', ['new', 'known', 'na']);
        validate_enum($body, 'obesity_case_type', ['new', 'known', 'na']);
        // Risk-factor sub-answers — exact MOH tracker option-set values.
        validate_enum($body, 'smoking_status', ['Active smoker', 'Past smoker', 'Passive smoker']);
        validate_enum($body, 'smoking_duration', ['0-5 years', '6-10 years', '11-15 years', '>15years']);
        validate_enum($body, 'alcohol_level', ['Dink occasionally', 'Ex Drinker']);
        validate_enum($body, 'alcohol_duration', ['0-5 years', '6-10 years', '11-15 years', '>15 years']);

        $sys = screening_num($body['systolic_bp'] ?? null);
        $dia = screening_num($body['diastolic_bp'] ?? null);
        $bs  = screening_num($body['blood_sugar_mg_dl'] ?? null);
        if (($sys === null) !== ($dia === null)) {
            json_response(['ok' => false, 'error' => 'systolic_bp and diastolic_bp must be provided together'], 422);
        }
        if ($bs !== null && empty($body['glucose_test_method'])) {
            json_response(['ok' => false, 'error' => 'glucose_test_method (random|fasting) is required with blood_sugar_mg_dl'], 422);
        }
        if ($sys === null && $bs === null) {
            json_response(['ok' => false, 'error' => 'At least one measurement (BP or blood sugar) is required'], 422);
        }

        $weight = screening_num($body['weight_kg'] ?? null);
        $height = screening_num($body['height_cm'] ?? null);
        $waist  = screening_num($body['waist_cm'] ?? null);
        $spo2   = ($v = screening_num($body['spo2'] ?? null)) !== null ? (int) $v : null;
        $bmi    = ($weight !== null && $height !== null && $height > 0)
                ? round($weight / pow($height / 100, 2), 2) : null;

        $sexRow = run_select('SELECT sex, date_of_birth FROM ncd_patients WHERE id = :p', ['p' => $body['patient_id']]);
        $sex    = $sexRow ? ($sexRow[0]['sex'] ?? 'Unknown') : 'Unknown';
        $dob    = $sexRow ? ($sexRow[0]['date_of_birth'] ?? null) : null;

        // Age eligibility check for BP/BS screening: Males 40+, Females 35+
        if (($sys !== null || $bs !== null) && $dob) {
            $meetsAge = screening_meets_age_criteria($sex, $dob);
            if ($meetsAge === false) {
                $minAge = (strcasecmp($sex, 'Female') === 0) ? 35 : 40;
                json_response(['ok' => false, 
                    'error' => "Age requirement not met. Only " . strtolower($sex) . " clients aged $minAge+ years can be screened for BP and blood sugar.",
                    'patient_sex' => $sex, 'min_age_required' => $minAge], 422);
            }
        }

        $bpStatus  = screening_bp_status($sys, $dia);
        $bsStatus  = screening_bs_status($bs, $body['glucose_test_method'] ?? 'random');
        $bmiStatus = screening_bmi_status($bmi);
        $wcStatus  = screening_wc_status($waist, $sex);
        $o2Status  = screening_spo2_status($spo2);
        $bpRaised  = in_array($bpStatus, ['Hypertension', 'Emergency Hypertension'], true) ? 1 : 0;
        $bsRaised  = in_array($bsStatus, ['Diabetes', 'Emergency Hyperglycemia'], true) ? 1 : 0;

        $result = with_transaction(function (PDO $pdo) use ($body, $sys, $dia, $bs, $weight, $height, $waist, $spo2, $bmi, $bpStatus, $bsStatus, $bmiStatus, $wcStatus, $o2Status, $bpRaised, $bsRaised) {

            // Idempotency for imports: same source_key → return the existing session untouched.
            if (!empty($body['source_key'])) {
                $dup = $pdo->prepare('SELECT id FROM ncd_screening_sessions WHERE source_key = :k LIMIT 1');
                $dup->execute(['k' => $body['source_key']]);
                if ($existing = $dup->fetchColumn()) {
                    return ['session_id' => (int) $existing, 'duplicate' => true];
                }
            }

            $eid = (!empty($body['encounter_id']) && is_numeric($body['encounter_id'])) ? (int) $body['encounter_id'] : null;

            // Sub-answers only persist when their Yes-gate is set (tracker parity).
            $tob  = screening_bool($body['tobacco_smoking'] ?? null);
            $alc  = screening_bool($body['alcohol_drinking'] ?? null);
            $hist = screening_bool($body['chronic_history'] ?? null);

            $pdo->prepare('INSERT INTO ncd_screening_sessions
                (patient_id, facility_id, encounter_id, screened_by, screened_at, source, source_key,
                 weight_kg, height_cm, bmi, bmi_status, obesity_case_type, waist_cm, wc_status, spo2, spo2_status,
                 glucose_test_method, tobacco_smoking, smoking_status, smoking_duration,
                 alcohol_drinking, alcohol_level, alcohol_duration,
                 urination_problem, chronic_history, chronic_cancer, chronic_hiv, chronic_kidney,
                 chronic_liver, chronic_respiratory, chronic_other_cvd,
                 referred, referred_to, notes, created_at)
                VALUES (:p, :f, :e, :by, COALESCE(:at, NOW()), :src, :key,
                        :w, :h, :bmi, :bmis, :obcase, :wc, :wcs, :o2, :o2s,
                        :gm, :tob, :smst, :smdu, :alc, :allv, :aldu,
                        :urin, :hist, :hxca, :hxhiv, :hxkid, :hxliv, :hxresp, :hxcvd,
                        :ref, :refto, :notes, NOW())')
                ->execute([
                    'p' => $body['patient_id'], 'f' => current_facility_id(), 'e' => $eid,
                    /* current_local_user_id, not current_user_id: in this app the
                       session user can be a Medisoft user whose id has no row in
                       the local users table, and screened_by carries an FK to it. */
                    'by' => current_local_user_id(),
                    'at' => $body['screened_at'] ?? null,
                    'src' => $body['source'] ?? 'opd', 'key' => $body['source_key'] ?? null,
                    'w' => $weight, 'h' => $height, 'bmi' => $bmi, 'bmis' => $bmiStatus,
                    'obcase' => (in_array($bmiStatus, ['Obesity', 'Severe obesity'], true)) ? ($body['obesity_case_type'] ?? null) : null,
                    'wc' => $waist, 'wcs' => $wcStatus, 'o2' => $spo2, 'o2s' => $o2Status,
                    'gm' => ($bs !== null) ? ($body['glucose_test_method'] ?? null) : null,
                    'tob' => $tob,
                    'smst' => ($tob === 1) ? ($body['smoking_status'] ?? null) : null,
                    'smdu' => ($tob === 1) ? ($body['smoking_duration'] ?? null) : null,
                    'alc' => $alc,
                    'allv' => ($alc === 1) ? ($body['alcohol_level'] ?? null) : null,
                    'aldu' => ($alc === 1) ? ($body['alcohol_duration'] ?? null) : null,
                    'urin' => screening_bool($body['urination_problem'] ?? null),
                    'hist' => $hist,
                    'hxca' => ($hist === 1) ? screening_bool($body['chronic_cancer'] ?? null) : null,
                    'hxhiv' => ($hist === 1) ? screening_bool($body['chronic_hiv'] ?? null) : null,
                    'hxkid' => ($hist === 1) ? screening_bool($body['chronic_kidney'] ?? null) : null,
                    'hxliv' => ($hist === 1) ? screening_bool($body['chronic_liver'] ?? null) : null,
                    'hxresp' => ($hist === 1) ? screening_bool($body['chronic_respiratory'] ?? null) : null,
                    'hxcvd' => ($hist === 1) ? screening_bool($body['chronic_other_cvd'] ?? null) : null,
                    'ref' => screening_bool($body['referred'] ?? null) ?? 0,
                    'refto' => $body['referred_to'] ?? null,
                    'notes' => isset($body['notes']) ? mb_substr((string) $body['notes'], 0, 500) : null,
                ]);
            $sessionId = (int) $pdo->lastInsertId();

            $bookWanted = screening_bool($body['book_confirmation'] ?? true) ?? 1;
            // Default confirmation date follows urgency: emergency → next day, raised → +7 days.
            $isEmergency = (stripos((string) $bpStatus, 'Emergency') !== false)
                        || (stripos((string) $bsStatus, 'Emergency') !== false);
            $defaultDate = date('Y-m-d', strtotime($isEmergency ? '+1 day' : '+7 days'));
            $confDate    = $body['confirmation_date'] ?? $defaultDate;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $confDate)) { $confDate = $defaultDate; }

            $insScreen = $pdo->prepare('INSERT INTO ncd_screenings
                (patient_id, facility_id, session_id, screening_type, screened_at,
                 systolic_bp, diastolic_bp, blood_sugar_mg_dl, is_raised, status_label,
                 case_type, on_medication, confirmation_status, confirmation_appointment_id, created_at)
                VALUES (:p, :f, :s, :t, NOW(), :sys, :dia, :bs, :raised, :label, :case, :med, :conf, :appt, NOW())');
            $insAppt = $pdo->prepare("INSERT INTO ncd_appointments
                (patient_id, facility_id, appointment_date, visit_type, reason, status, created_at, updated_at)
                VALUES (:p, :f, :d, :vt, :r, 'booked', NOW(), NOW())");

            $mkRow = function (string $type, ?float $s2, ?float $d2, ?float $b2, int $raised, ?string $label, ?string $case, $med)
                use ($pdo, $insScreen, $insAppt, $body, $bookWanted, $confDate, $sessionId): array {
                $apptId = null;
                if ($raised && $bookWanted) {
                    $insAppt->execute([
                        'p' => $body['patient_id'], 'f' => current_facility_id(), 'd' => $confDate,
                        'vt' => $type === 'bp' ? 'bp_confirmation' : 'bs_confirmation',
                        'r' => 'Raised ' . ($type === 'bp' ? 'blood pressure' : 'blood sugar') . ' at screening (' . $label . ')',
                    ]);
                    $apptId = (int) $pdo->lastInsertId();
                }
                $insScreen->execute([
                    'p' => $body['patient_id'], 'f' => current_facility_id(), 's' => $sessionId,
                    't' => $type, 'sys' => $s2, 'dia' => $d2, 'bs' => $b2,
                    'raised' => $raised, 'label' => $label, 'case' => $case,
                    'med' => screening_bool($med), 'conf' => $raised ? 'awaiting' : 'ruled_out', 'appt' => $apptId,
                ]);
                return ['screening_id' => (int) $pdo->lastInsertId(), 'appointment_id' => $apptId];
            };

            $out = ['session_id' => $sessionId];
            if ($sys !== null) {
                $r = $mkRow('bp', $sys, $dia, null, $bpRaised, $bpStatus, $body['htn_case_type'] ?? null, $body['on_htn_medication'] ?? null);
                $out['bp'] = $r + ['status' => $bpStatus, 'raised' => (bool) $bpRaised, 'recommendation' => screening_recommendation($bpStatus)];
            }
            if ($bs !== null) {
                $r = $mkRow('bs', null, null, $bs, $bsRaised, $bsStatus, $body['dm_case_type'] ?? null, $body['on_dm_medication'] ?? null);
                $out['bs'] = $r + ['status' => $bsStatus, 'raised' => (bool) $bsRaised, 'recommendation' => screening_recommendation($bsStatus)];
            }

            return $out;
        });

        if (!empty($result['duplicate'])) {
            json_response(['ok' => true, 'duplicate' => true, 'session_id' => $result['session_id']]);
        }

        audit('record_screening', 'screening_session', $result['session_id'], (int) $body['patient_id'], [
            'source' => $body['source'] ?? 'opd',
            'bp_status' => $bpStatus, 'bs_status' => $bsStatus,
        ]);

        json_response(['ok' => true,
            'bmi' => $bmi, 'bmi_status' => $bmiStatus, 'wc_status' => $wcStatus, 'spo2_status' => $o2Status,
            // Tracker parity: urination problem → cancer measure taken recommendation.
            'urination_refer' => (screening_bool($body['urination_problem'] ?? null) === 1),
        ] + $result, 201);
    }

    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}, 'screenings');
