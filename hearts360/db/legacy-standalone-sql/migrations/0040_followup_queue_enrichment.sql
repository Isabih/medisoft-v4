-- =====================================================================
-- 0040_followup_queue_enrichment.sql
-- ---------------------------------------------------------------------
-- Makes the Follow-up page operational against real data.
--
--   1. Adds followup_events.last_sms_note  (used by the action modal; the
--      column existed in the v1 baseline but was dropped in the v2 schema,
--      so seed_dummy.php / the UI drifted away from the table -> fix here).
--   2. Rebuilds v_followup_queue with the clinical + demographic columns the
--      registry table renders (condition, last BP, last BS, age/sex, last
--      visit gap, assigned CHW, residence) and de-duplicates to the LATEST
--      event per (patient, issue_type).
--   3. Seeds the queue from the current derived patient state so the page is
--      populated immediately:
--         - ltfu          program_enrollments.care_status = lost_to_follow_up
--         - missed        a missed appointment in the last 90 days
--         - uncontrolled  active condition flagged uncontrolled, or latest
--                         vitals above target
--      Each insert is guarded by NOT EXISTS so it never duplicates an open
--      event. Ongoing maintenance is handled by bin/generate_followups.php
--      (wired into the nightly recompute cron).
--
-- MariaDB-compatible (XAMPP). No window functions; ADD COLUMN IF NOT EXISTS.
-- =====================================================================

-- 1. Restore last_sms_note ------------------------------------------------
--    Portable "ADD COLUMN IF NOT EXISTS": works on MySQL (no IF NOT EXISTS
--    for ADD COLUMN) and MariaDB alike by checking information_schema first.
SET @fu_has_note := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'followup_events'
    AND COLUMN_NAME = 'last_sms_note'
);
SET @fu_note_ddl := IF(@fu_has_note = 0,
  'ALTER TABLE followup_events ADD COLUMN last_sms_note TEXT NULL AFTER feedback',
  'DO 0');
PREPARE fu_note_stmt FROM @fu_note_ddl;
EXECUTE fu_note_stmt;
DEALLOCATE PREPARE fu_note_stmt;

-- 2. Enriched queue view --------------------------------------------------
CREATE OR REPLACE VIEW v_followup_queue AS
SELECT
  fe.id,
  fe.patient_id,
  p.patient_code,
  p.full_name,
  p.phone,
  p.sex,
  p.date_of_birth,
  TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE())          AS age,
  e.care_status,
  fe.issue_type,
  fe.outreach_status,
  fe.due_date,
  fe.risk_rank,
  fe.feedback,
  fe.last_sms_note,
  fe.appointment_id,
  fe.assigned_chw_id,
  fe.created_at,
  fe.updated_at,
  cond.condition_label,
  lv.systolic_bp,
  lv.diastolic_bp,
  lv.fbs_mg_dl,
  lv.rbs_mg_dl,
  lv.measured_at                                            AS vitals_at,
  lvz.last_visit_date,
  DATEDIFF(CURDATE(), lvz.last_visit_date)                 AS days_since_visit,
  chw.full_name                                            AS chw_name,
  chw.phone                                                AS chw_phone,
  au.name                                                  AS village,
  p.address_line
FROM followup_events fe
JOIN ( SELECT patient_id, issue_type, MAX(id) AS max_id
         FROM followup_events
        GROUP BY patient_id, issue_type ) latest
       ON latest.max_id = fe.id
JOIN patients p ON p.id = fe.patient_id
LEFT JOIN program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
LEFT JOIN v_latest_vitals lv    ON lv.patient_id = p.id
LEFT JOIN ( SELECT patient_id, MAX(encounter_date) AS last_visit_date
              FROM encounters
             WHERE status = 'closed' AND voided_at IS NULL
             GROUP BY patient_id ) lvz ON lvz.patient_id = p.id
LEFT JOIN users chw       ON chw.id = fe.assigned_chw_id
LEFT JOIN admin_units au  ON au.id  = p.admin_unit_id
LEFT JOIN ( SELECT pc.patient_id,
                   GROUP_CONCAT(DISTINCT UPPER(cc.code) ORDER BY cc.code SEPARATOR '+') AS condition_label
              FROM patient_conditions pc
              JOIN condition_catalog cc ON cc.id = pc.condition_id
             WHERE pc.status = 'active'
             GROUP BY pc.patient_id ) cond ON cond.patient_id = p.id;

-- 3. Seed the queue from current derived state ----------------------------

-- 3a. Lost to follow-up: enrollment already flagged by the recompute cron.
INSERT INTO followup_events
        (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
SELECT  p.id, 'ltfu', CURDATE(), 2, 'needs-human-action', NOW(), NOW()
FROM patients p
JOIN program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
WHERE e.care_status = 'lost_to_follow_up'
  AND NOT EXISTS ( SELECT 1 FROM followup_events fe
                    WHERE fe.patient_id = p.id
                      AND fe.issue_type = 'ltfu'
                      AND fe.outreach_status <> 'completed' );

-- 3b. Missed appointments in the last 90 days (one event per patient).
INSERT INTO followup_events
        (patient_id, appointment_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
SELECT  a.patient_id, MAX(a.id), 'missed', CURDATE(), 1, 'needs-human-action', NOW(), NOW()
FROM appointments a
JOIN program_enrollments e ON e.patient_id = a.patient_id AND e.program = 'ncd'
WHERE a.status = 'missed'
  AND a.appointment_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
  AND e.care_status NOT IN ('transferred','deceased')
  AND NOT EXISTS ( SELECT 1 FROM followup_events fe
                    WHERE fe.patient_id = a.patient_id
                      AND fe.issue_type = 'missed'
                      AND fe.outreach_status <> 'completed' )
GROUP BY a.patient_id;

-- 3c. Uncontrolled: cached condition control_status.
INSERT INTO followup_events
        (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
SELECT  p.id, 'uncontrolled', CURDATE(), 3, 'needs-human-action', NOW(), NOW()
FROM patients p
JOIN program_enrollments e ON e.patient_id = p.id AND e.program = 'ncd'
JOIN patient_conditions pc ON pc.patient_id = p.id AND pc.status = 'active' AND pc.control_status = 'uncontrolled'
WHERE e.care_status NOT IN ('transferred','deceased')
  AND NOT EXISTS ( SELECT 1 FROM followup_events fe
                    WHERE fe.patient_id = p.id
                      AND fe.issue_type = 'uncontrolled'
                      AND fe.outreach_status <> 'completed' )
GROUP BY p.id;

-- 3d. Uncontrolled fallback: latest vitals above target (catches patients
--     whose cached control_status has not been recomputed yet).
INSERT INTO followup_events
        (patient_id, issue_type, due_date, risk_rank, outreach_status, created_at, updated_at)
SELECT  lv.patient_id, 'uncontrolled', CURDATE(), 3, 'needs-human-action', NOW(), NOW()
FROM v_latest_vitals lv
JOIN program_enrollments e ON e.patient_id = lv.patient_id AND e.program = 'ncd'
WHERE e.care_status NOT IN ('transferred','deceased')
  AND ( lv.systolic_bp >= 140 OR lv.diastolic_bp >= 90
        OR lv.rbs_mg_dl >= 200 OR lv.fbs_mg_dl >= 126 )
  AND NOT EXISTS ( SELECT 1 FROM followup_events fe
                    WHERE fe.patient_id = lv.patient_id
                      AND fe.issue_type = 'uncontrolled'
                      AND fe.outreach_status <> 'completed' );
