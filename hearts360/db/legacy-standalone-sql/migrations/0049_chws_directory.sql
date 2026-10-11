-- =====================================================================
-- 0049_chws_directory.sql
-- ---------------------------------------------------------------------
-- Adds a Community Health Worker (CHW) directory, managed in Settings, and
-- repoints followup_events.assigned_chw_id at it so the Follow-up "Assign CHW"
-- action links a real CHW record (not a login user / free text).
--
--   1. chws table (name, phone, area, facility, active).
--   2. Repoint followup_events.assigned_chw_id FK  users(id) -> chws(id):
--        - null any orphan values (there are none in practice),
--        - drop the existing FK by whatever name it has (portable),
--        - add the new FK to chws.
--   3. Rebuild v_followup_queue so chw_name / chw_phone come from chws.
--
-- MySQL/MariaDB compatible (no ADD/DROP ... IF [NOT] EXISTS; dynamic SQL for
-- the FK drop so it works regardless of the constraint's name).
-- =====================================================================

-- 1. CHW directory --------------------------------------------------------
CREATE TABLE IF NOT EXISTS chws (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(160) NOT NULL,
  phone         VARCHAR(40)  NULL,
  area          VARCHAR(160) NULL,            -- village / cell / zone covered
  facility_id   BIGINT UNSIGNED NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_chws_active (is_active, full_name),
  CONSTRAINT fk_chws_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 2. Repoint the assigned_chw_id foreign key ------------------------------
-- Clear any value that would not resolve against the (currently empty) chws
-- table so the new FK can be added cleanly.
UPDATE followup_events
   SET assigned_chw_id = NULL
 WHERE assigned_chw_id IS NOT NULL
   AND assigned_chw_id NOT IN (SELECT id FROM chws);

-- Drop the existing FK on assigned_chw_id, whatever it is named.
SET @fk_name := (
  SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME = 'followup_events'
     AND COLUMN_NAME = 'assigned_chw_id'
     AND REFERENCED_TABLE_NAME IS NOT NULL
   LIMIT 1
);
SET @drop_fk := IF(@fk_name IS NOT NULL,
  CONCAT('ALTER TABLE followup_events DROP FOREIGN KEY ', @fk_name),
  'DO 0');
PREPARE drop_fk_stmt FROM @drop_fk;
EXECUTE drop_fk_stmt;
DEALLOCATE PREPARE drop_fk_stmt;

-- Add the new FK -> chws.
ALTER TABLE followup_events
  ADD CONSTRAINT fk_fu_chw_dir FOREIGN KEY (assigned_chw_id) REFERENCES chws(id) ON DELETE SET NULL;

-- 3. Rebuild the queue view so CHW name/phone come from the directory ------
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
LEFT JOIN chws chw        ON chw.id = fe.assigned_chw_id
LEFT JOIN admin_units au  ON au.id  = p.admin_unit_id
LEFT JOIN ( SELECT pc.patient_id,
                   GROUP_CONCAT(DISTINCT UPPER(cc.code) ORDER BY cc.code SEPARATOR '+') AS condition_label
              FROM patient_conditions pc
              JOIN condition_catalog cc ON cc.id = pc.condition_id
             WHERE pc.status = 'active'
             GROUP BY pc.patient_id ) cond ON cond.patient_id = p.id;
