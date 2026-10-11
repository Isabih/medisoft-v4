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
 *   - missed        a 'missed' appointment in the last N days
 *   - ltfu          program_enrollments.care_status = 'lost_to_follow_up'
 *   - dropout       program_enrollments.care_status = 'dropped_out'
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
    $log = [];

    // ltfu -----------------------------------------------------------------
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT p.id, 'ltfu', CURDATE(), 2, 'needs-human-action', NOW(), NOW()
         FROM ncd_patients p
         JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         WHERE e.care_status = 'lost_to_follow_up'
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = p.id
                               AND fe.issue_type = 'ltfu'
                               AND fe.outreach_status <> 'completed' )"
    );
    $stmt->execute();
    $log['ltfu_created'] = $stmt->rowCount();

    // missed ---------------------------------------------------------------
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, appointment_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT a.patient_id, MAX(a.id), 'missed', CURDATE(), 1, 'needs-human-action', NOW(), NOW()
         FROM ncd_appointments a
         JOIN ncd_program_enrollments e ON e.patient_id = a.patient_id AND e.program = 'ncd'
         WHERE a.status = 'missed'
           AND a.appointment_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
           AND e.care_status NOT IN ('transferred','deceased')
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = a.patient_id
                               AND fe.issue_type = 'missed'
                               AND fe.outreach_status <> 'completed' )
         GROUP BY a.patient_id"
    );
    $stmt->execute(['days' => $missedWindowDays]);
    $log['missed_created'] = $stmt->rowCount();

    // dropout --------------------------------------------------------------
    // Disengaged beyond the dropout window (care_status maintained by the
    // care-status recompute). Distinct from LTFU (shorter gap) and missed (recent).
    $stmt = $pdo->prepare(
        "INSERT INTO ncd_followup_events
                (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
         SELECT p.id, 'dropout', CURDATE(), 3, 'needs-human-action', NOW(), NOW()
         FROM ncd_patients p
         JOIN ncd_program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
         WHERE e.care_status = 'dropped_out'
           AND NOT EXISTS ( SELECT 1 FROM ncd_followup_events fe
                             WHERE fe.patient_id = p.id
                               AND fe.issue_type = 'dropout'
                               AND fe.outreach_status <> 'completed' )"
    );
    $stmt->execute();
    $log['dropout_created'] = $stmt->rowCount();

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
