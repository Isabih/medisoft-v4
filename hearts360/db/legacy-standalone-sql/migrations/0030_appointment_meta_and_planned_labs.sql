-- 0030 Next Appointment tab: store the metadata the UI collects (instructions,
-- provider, facility, diagnosis) plus a child table linking the labs PLANNED for
-- the next visit to the appointment (kept separate from today's lab_orders).
-- MySQL has no "ADD COLUMN IF NOT EXISTS", so each add is information_schema
-- guarded to stay idempotent/safe — matching the project's migration style.

-- 1. instructions ----------------------------------------------------------
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'instructions');
SET @ddl := IF(@s = 0, 'ALTER TABLE appointments ADD COLUMN instructions TEXT NULL AFTER reason', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. provider_id -----------------------------------------------------------
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'provider_id');
SET @ddl := IF(@s = 0, 'ALTER TABLE appointments ADD COLUMN provider_id BIGINT UNSIGNED NULL AFTER instructions', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- 3. facility_id -----------------------------------------------------------
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'facility_id');
SET @ddl := IF(@s = 0, 'ALTER TABLE appointments ADD COLUMN facility_id BIGINT UNSIGNED NULL AFTER provider_id', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. diagnosis_id ----------------------------------------------------------
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'diagnosis_id');
SET @ddl := IF(@s = 0, 'ALTER TABLE appointments ADD COLUMN diagnosis_id BIGINT UNSIGNED NULL AFTER facility_id', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- 5. Extend visit_type so the UI's "Counselling" option is representable
--    (bp_confirmation / bs_confirmation already cover BP/BS confirmation visits).
ALTER TABLE appointments
  MODIFY COLUMN visit_type ENUM(
    'ncd_followup','bp_confirmation','bs_confirmation','lab_review',
    'refill','urgent','transfer_review','counselling'
  ) NOT NULL DEFAULT 'ncd_followup';

-- 6. Planned labs for the next visit (distinct from today's lab_orders).
CREATE TABLE IF NOT EXISTS appointment_planned_labs (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  appointment_id  BIGINT UNSIGNED NOT NULL,
  lab_test_id     BIGINT UNSIGNED NULL,          -- FK into catalog when known
  test_name       VARCHAR(160) NOT NULL,         -- free-text fallback / label
  created_at      TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_apl_appt (appointment_id),
  CONSTRAINT fk_apl_appt FOREIGN KEY (appointment_id)
    REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Optional FK appointments.facility_id -> facilities(id) (guarded).
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'appointments'
              AND CONSTRAINT_NAME = 'fk_appt_facility_meta');
SET @ddl := IF(@fk = 0,
  'ALTER TABLE appointments ADD CONSTRAINT fk_appt_facility_meta FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
