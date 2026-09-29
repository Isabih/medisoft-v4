-- 0039_enrollment_death_fields.sql
-- Death recording: a patient's death is a care-lifecycle event, not a per-visit
-- finding, so it lives on the program enrollment alongside care_status (which
-- already supports the 'deceased' value). Deaths are usually reported after the
-- fact (by family / CHW), with no open encounter, so the patient profile records
-- them directly. This adds the detail columns that profile capture needs.
--
-- MySQL-compatible + idempotent: MySQL (XAMPP) does NOT support
-- "ADD COLUMN IF NOT EXISTS" (MariaDB-only), so each column is added only when
-- information_schema shows it absent. Safe to re-run. AFTER clauses are omitted
-- (column position is cosmetic). The baseline already provides exited_at /
-- exit_reason, which the backend also sets for the generic lifecycle exit.

SET @t := 'program_enrollments';

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='date_of_death')=0,
  'ALTER TABLE program_enrollments ADD COLUMN date_of_death DATE NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='death_cause')=0,
  'ALTER TABLE program_enrollments ADD COLUMN death_cause VARCHAR(255) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='death_report_source')=0,
  'ALTER TABLE program_enrollments ADD COLUMN death_report_source VARCHAR(60) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='death_recorded_by')=0,
  'ALTER TABLE program_enrollments ADD COLUMN death_recorded_by BIGINT UNSIGNED NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- FK: who recorded the death → users (ON DELETE SET NULL). Wrapped so a re-run
-- does not error if the constraint already exists.
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'program_enrollments'
              AND CONSTRAINT_NAME = 'fk_enroll_death_recorder');
SET @sql := IF(@fk = 0,
  'ALTER TABLE program_enrollments ADD CONSTRAINT fk_enroll_death_recorder FOREIGN KEY (death_recorded_by) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
