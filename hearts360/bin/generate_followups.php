<?php
/**
 * Follow-up queue generator.
 *
 * Derives the open follow-up queue from real patient state and upserts rows
 * into followup_events, so the Follow-up page always reflects who currently
 * needs outreach. Mirrors the seeding done once by migration 0040, but is
 * safe to run repeatedly (every insert is NOT EXISTS guarded, so human
 * progress on existing events is never overwritten).
 *
 * Cohorts (outreach — patients NOT currently attending):
 *   - missed        a module booking in the last 3 months with no visit that day
 *   - ltfu          program_enrollments.care_status = 'lost_to_follow_up' (no contact in 12 months)
 *   - no_reading    under care, enrolled > 3 months, no BP/glucose reading in 3 months
 * (Uncontrolled-but-attending patients are a clinical concern handled at the visit,
 *  not an outreach cohort, so they are intentionally NOT queued here.)
 *
 * Run standalone (Windows Task Scheduler / cron):
 *   php C:\xampp\htdocs\hie\medisoft\hearts360\bin\generate_followups.php
 *
 * Or let the nightly recompute cron call generate_followups($pdo) after it
 * has refreshed care_status / missed appointments (see bin/recompute_status.php).
 */
declare(strict_types=1);

/**
 * Upsert the three follow-up cohorts. Returns a per-cohort count of new events.
 */
function generate_followups(PDO $pdo, int $missedWindowDays = 90): array
{
    /* 2026-09-30, one rule set (includes/cohort_rules.php):
         ltfu        care_status = lost_to_follow_up (no contact in 12 months, set by recompute_status)
         missed      a module booking in the last 3 months with no visit that day (ncd_missed_sql)
         no_reading  under care, enrolled > 3 months, no BP/glucose in 3 months
       The old 'dropout' cohort is folded into ltfu. */
    require_once __DIR__ . '/../includes/bootstrap.php';
    ncd_materialise_readings();
    $log = [];

    // ltfu -----------------------------------------------------------------
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT p.id, 'ltfu', CURDATE(), 3, 'needs-human-action', NOW(), NOW()
         FROM ncd_patients p
         JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         WHERE e.care_status IN ('lost_to_follow_up', 'dropped_out')
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = p.id
                               AND fe.issue_type IN ('ltfu', 'dropout')
                               AND fe.outreach_status <> 'completed' )"
    );
    $stmt->execute();
    $log['ltfu_created'] = $stmt->rowCount();

    // missed ---------------------------------------------------------------
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, appointment_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT m.patient_id,
                (SELECT MAX(a.id) FROM ncd_appointments a WHERE a.patient_id = m.patient_id AND a.appointment_date = m.missed_date),
                'missed', m.missed_date, 2, 'needs-human-action', NOW(), NOW()
         FROM (" . ncd_missed_sql() . ") m
         JOIN ncd_program_enrollments e ON e.patient_id = m.patient_id AND e.program = 'ncd'
         WHERE e.care_status NOT IN ('transferred','deceased')
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = m.patient_id
                               AND fe.issue_type = 'missed'
                               AND fe.outreach_status <> 'completed' )"
    );
    $stmt->execute();
    $log['missed_created'] = $stmt->rowCount();

    // no_reading -----------------------------------------------------------
    $care = ncd_care_status_expr('e.care_status', 'lc.last_contact');
    $reading = ncd_reading_status_expr('enr2.enrolled_on', 'lr.measured_at', 'lr.systolic_bp', 'lr.diastolic_bp', 'lr.blood_glucose', true);
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT p.id, 'no_reading', CURDATE(), 2, 'needs-human-action', NOW(), NOW()
         FROM ncd_patients p
         JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = p.medisoft_patient_id
         LEFT JOIN (" . ncd_latest_reading_sql() . ") lr ON lr.pid = p.medisoft_patient_id
         LEFT JOIN (" . ncd_enrolment_sql() . ") enr2 ON enr2.pid = p.medisoft_patient_id
         WHERE p.deleted_at IS NULL AND p.medisoft_patient_id IS NOT NULL
           AND ($care) = 'active' AND ($reading) = 'no_recent_reading'
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = p.id
                               AND fe.issue_type IN ('no_reading', 'missed')
                               AND fe.outreach_status <> 'completed' )"
    );
    $stmt->execute();
    $log['no_reading_created'] = $stmt->rowCount();

    return $log;
}

// --- Auto-run only when executed directly (not when required by recompute) ---
$__direct = (php_sapi_name() === 'cli')
    && isset($argv[0])
    && realpath($argv[0]) === realpath(__FILE__);

if ($__direct) {
    $dbConfig = require __DIR__ . '/../config/database.php';
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $dbConfig['host'], $dbConfig['port'], $dbConfig['database'], $dbConfig['charset']);
    try {
        $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        fwrite(STDERR, "DB connection failed: " . $e->getMessage() . "\n");
        exit(1);
    }

    $log = generate_followups($pdo);

    try {
        $pdo->prepare("INSERT INTO ncd_audit_log (action, entity_type, metadata, created_at)
                       VALUES ('generate_followups','batch', :meta, NOW())")
            ->execute(['meta' => json_encode($log)]);
    } catch (Throwable $e) { /* non-fatal */ }

    echo '[' . date('c') . "] generate_followups: " . json_encode($log) . "\n";
}
