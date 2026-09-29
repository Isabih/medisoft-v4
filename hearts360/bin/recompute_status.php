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

$ltfuDays = (int) setting($pdo, 'ltfu_threshold_days', 90);
$dropMonths = (int) setting($pdo, 'dropout_threshold_months', 12);
$log = [];

// 1. Mark past, still-booked appointments as missed.
$stmt = $pdo->prepare("UPDATE ncd_appointments SET status = 'missed', updated_at = NOW()
                       WHERE status = 'booked' AND appointment_date < CURDATE()");
$stmt->execute();
$log['appointments_missed'] = $stmt->rowCount();

// 2. Refresh last_visit_at from the most recent closed (non-void) encounter.
//    v2-native: care_status + last_visit_at live on program_enrollments, and the
//    encounter state column is `status` (not `encounter_status`).
$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     SET e.last_visit_at = (
        SELECT MAX(en.encounter_date) FROM ncd_encounters en
        WHERE en.patient_id = e.patient_id AND en.status = 'closed' AND en.voided_at IS NULL
     ), e.updated_at = NOW()
     WHERE e.program = 'ncd' AND e.care_status NOT IN ('transferred','deceased')"
);
$stmt->execute();
$log['last_visit_refreshed'] = $stmt->rowCount();

// 3. Dropped out: no completed visit in > N months. Only affects living, non-transferred.
//    Guard on enrollment_date so brand-new registrations are never auto-dropped.
$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     SET e.care_status = 'dropped_out', e.updated_at = NOW()
     WHERE e.program = 'ncd'
       AND e.care_status IN ('active','lost_to_follow_up')
       AND (e.last_visit_at IS NULL OR e.last_visit_at < DATE_SUB(NOW(), INTERVAL :months MONTH))
       AND e.enrollment_date < DATE_SUB(CURDATE(), INTERVAL :months2 MONTH)"
);
$stmt->execute(['months' => $dropMonths, 'months2' => $dropMonths]);
$log['dropped_out'] = $stmt->rowCount();

// 4. Lost to follow-up: overdue by > N days but inside the dropout window.
$stmt = $pdo->prepare(
    "UPDATE ncd_program_enrollments e
     SET e.care_status = 'lost_to_follow_up', e.updated_at = NOW()
     WHERE e.program = 'ncd'
       AND e.care_status = 'active'
       AND e.last_visit_at IS NOT NULL
       AND e.last_visit_at < DATE_SUB(NOW(), INTERVAL :days DAY)
       AND e.last_visit_at >= DATE_SUB(NOW(), INTERVAL :months MONTH)"
);
$stmt->execute(['days' => $ltfuDays, 'months' => $dropMonths]);
$log['lost_to_follow_up'] = $stmt->rowCount();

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
