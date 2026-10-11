<?php
/**
 * 002 - appointments become module-owned.
 *
 * Until 2026-09-23 an NCD appointment was written to ncd_appointments AND mirrored into
 * Medisoft's appointement (service 10), and the worklist/calendar/reports read the
 * mirror. From now on only ncd_appointments is written and read. So that nothing
 * booked directly in Medisoft for service 10 (by reception, or before the module
 * existed) disappears from the NCD screens, every such row that is not already in
 * ncd_appointments is copied in once, keyed source_key = 'medisoft_appt:<id>'.
 * Rows already imported by the old bulk sync ('medisoft_appt_<id>') or mirrored by
 * the old push (same patient + date) are left alone. Idempotent; reads the host,
 * writes only ncd_appointments.
 */
declare(strict_types=1);

return [
    'name' => 'import_medisoft_ncd_appointments',
    'owns' => [],

    'up' => function (array $ctx): ?string {
        /** @var PDO $pdo */
        $pdo = $ctx['pdo'];
        $st = $pdo->query("SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'appointement'");
        $cols = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
        if (!$cols) { return 'no appointement table in this database - nothing to import'; }
        foreach (['id', 'client_id', 'app_date', 'service'] as $need) {
            if (!isset($cols[$need])) { return "appointement has no $need column - nothing imported"; }
        }
        $deleted = isset($cols['deleted']) ? 'COALESCE(ap.deleted, 0) = 0' : '1=1';
        $status  = isset($cols['status'])
            ? "CASE WHEN ap.status = 1 THEN 'arrived' WHEN ap.status = 2 THEN 'missed' ELSE 'booked' END"
            : "'booked'";
        $time    = isset($cols['app_time']) ? "COALESCE(ap.app_time, '08:00:00')" : "'08:00:00'";
        $before  = (int) $pdo->query('SELECT COUNT(*) FROM ncd_appointments')->fetchColumn();
        $sql = "INSERT INTO ncd_appointments (patient_id, appointment_date, appointment_time, visit_type, status, created_at, updated_at, source_key)
                SELECT p.id, ap.app_date, $time, 'ncd_followup', $status, NOW(), NOW(), CONCAT('medisoft_appt:', ap.id)
                  FROM appointement ap
                  JOIN ncd_patients p ON p.medisoft_patient_id = ap.client_id
                 WHERE ap.service = 10 AND $deleted AND ap.app_date IS NOT NULL AND ap.app_date > '1970-01-01'
                   AND NOT EXISTS (SELECT 1 FROM ncd_appointments x WHERE x.patient_id = p.id AND x.appointment_date = ap.app_date)
                   AND NOT EXISTS (SELECT 1 FROM ncd_appointments y WHERE y.source_key IN (CONCAT('medisoft_appt_', ap.id), CONCAT('medisoft_appt:', ap.id)))";
        if (($why = guard_statement($sql, $ctx['reserved'])) !== null) { throw new RuntimeException('GUARD refused: ' . $why); }
        $n = $pdo->exec($sql);
        $after = (int) $pdo->query('SELECT COUNT(*) FROM ncd_appointments')->fetchColumn();
        return "$n Medisoft NCD appointment(s) copied into ncd_appointments ($before -> $after rows)";
    },

    // Data migration: nothing structural to verify; adopt() may record it as done.
    'verify' => fn(PDO $pdo) => true,
];
