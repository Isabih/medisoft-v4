<?php
/**
 * Nightly derived-status maintenance.
 *
 * Recomputes the patient/appointment states that the UI relies on but that no
 * single request can keep current:
 *   - missed appointments  (booked + date in the past)
 *   - last_visit_at        (most recent closed, non-void encounter)
 *   - lost_to_follow_up    (no completed visit for > LTFU days, within 12 months)
 *   - dropped_out          (no completed visit for > 12 months)
 *
 * Schedule (Linux cron):   0 1 * * *  php /var/www/hearts360/bin/recompute_status.php
 * Schedule (Windows Task Scheduler):  php C:\xampp\htdocs\hie\medisoft\hearts360\bin\recompute_status.php
 *
 * Thresholds come from app_settings (ltfu_threshold_days, dropout_threshold_months)
 * with sensible defaults.
 */
declare(strict_types=1);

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

function setting(PDO $pdo, string $key, $default)
{
    $stmt = $pdo->prepare('SELECT setting_value FROM ncd_app_settings WHERE setting_key = :k LIMIT 1');
    $stmt->execute(['k' => $key]);
    $v = $stmt->fetchColumn();
    return ($v === false || $v === null || $v === '') ? $default : $v;
}

require_once __DIR__ . '/../includes/bootstrap.php';   /* cohort rules + db() */

/* 2026-09-30, one rule set (includes/cohort_rules.php). The thresholds are the
   district's, not settings: lost to follow-up = no contact for 12 months, where a
   contact is a Medisoft NCD check-in, a closed module encounter or any reading.
   The old 90-day LTFU and the 12-month "dropped out" states are gone; a stored
   dropped_out is re-read as lost_to_follow_up. ltfu_threshold_days /
   dropout_threshold_months in ncd_app_settings are no longer consulted. */
$log = [];

// 1. Mark past, still-booked appointments as missed.
$stmt = $pdo->prepare("UPDATE ncd_appointments SET status = 'missed', updated_at = NOW()
                       WHERE status = 'booked' AND appointment_date < CURDATE()");
$stmt->execute();
$log['appointments_missed'] = $stmt->rowCount();

// 2. Refresh last_visit_at from the shared last-contact rule.
ncd_materialise_readings();
$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     JOIN ncd_patients p ON p.id = e.patient_id
     LEFT JOIN (" . ncd_last_contact_sql() . ") lc ON lc.pid = p.medisoft_patient_id
     SET e.last_visit_at = lc.last_contact, e.updated_at = NOW()
     WHERE e.program = 'ncd' AND e.care_status NOT IN ('transferred','deceased')
       AND NOT (e.last_visit_at <=> lc.last_contact)"
);
$stmt->execute();
$log['last_visit_refreshed'] = $stmt->rowCount();

// 3. Lost to follow-up: no contact in NCD_UNDER_CARE_MONTHS. Back to active as soon as
//    a contact appears (the register derives this live; here it is stored for the
//    outreach queue and for older screens that read care_status).
$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     SET e.care_status = 'lost_to_follow_up', e.updated_at = NOW()
     WHERE e.program = 'ncd'
       AND e.care_status IN ('active','dropped_out')
       AND (e.last_visit_at IS NULL OR e.last_visit_at < DATE_SUB(CURDATE(), INTERVAL " . NCD_UNDER_CARE_MONTHS . " MONTH))
       AND e.enrollment_date < DATE_SUB(CURDATE(), INTERVAL " . NCD_UNDER_CARE_MONTHS . " MONTH)"
);
$stmt->execute();
$log['lost_to_follow_up'] = $stmt->rowCount();

$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     SET e.care_status = 'active', e.updated_at = NOW()
     WHERE e.program = 'ncd'
       AND e.care_status IN ('lost_to_follow_up','dropped_out')
       AND e.last_visit_at >= DATE_SUB(CURDATE(), INTERVAL " . NCD_UNDER_CARE_MONTHS . " MONTH)"
);
$stmt->execute();
$log['back_in_care'] = $stmt->rowCount();

// 4b. Refresh the follow-up outreach queue from the states recomputed above
//     (lost-to-follow-up, missed appointments, uncontrolled conditions).
try {
    require_once __DIR__ . '/generate_followups.php';
    $log['followups'] = generate_followups($pdo);
} catch (Throwable $e) {
    $log['followups_error'] = $e->getMessage();
}

// 5. Audit the run.
try {
    $pdo->prepare("INSERT INTO ncd_audit_log (action, entity_type, metadata, created_at)
                   VALUES ('recompute_status','batch', :meta, NOW())")
        ->execute(['meta' => json_encode($log)]);
} catch (Throwable $e) { /* non-fatal */ }

echo '[' . date('c') . "] recompute_status: " . json_encode($log) . "\n";

// 6. Nightly full rebuild of the local vitals snapshot FROM the Medisoft view
//    (performance plan step 2). Re-establishes parity every day and picks up
//    in-place edits / physical deletes the incremental path cannot see. Runs
//    last and in its own try/catch so it can never affect the work above.
try {
    require_once __DIR__ . '/../includes/bootstrap.php';
    if (function_exists('ms_vitals_rebuild_full')) {
        $r = ms_vitals_rebuild_full();
        echo '[' . date('c') . "] ms_vitals full rebuild: " . json_encode($r) . "\n";
    }
} catch (Throwable $e) {
    echo '[' . date('c') . "] ms_vitals full rebuild FAILED: " . $e->getMessage() . "\n";
}
