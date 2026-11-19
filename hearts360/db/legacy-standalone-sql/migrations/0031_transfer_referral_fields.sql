-- 0031_transfer_referral_fields.sql
-- Transfer / Referral tab: add the clinical + lifecycle metadata the Open Care
-- Modal collects but the baseline transfers table could not store, expand the
-- status enum so rejected/returned referrals are representable, and link the
-- transfer back to the referring user and the driving diagnosis.
--
-- MySQL-compatible + idempotent: MySQL (XAMPP) does NOT support
-- "ADD COLUMN IF NOT EXISTS" (that is MariaDB syntax), so each column is added
-- only when information_schema shows it absent. Safe to re-run. AFTER clauses are
-- intentionally omitted (column position is cosmetic) so the script never depends
-- on another column's name/position.

-- Helper pattern per column: add it only if it does not already exist.
SET @t := 'transfers';

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='transfer_type')=0,
  'ALTER TABLE transfers ADD COLUMN transfer_type VARCHAR(60) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='diagnosis_id')=0,
  'ALTER TABLE transfers ADD COLUMN diagnosis_id BIGINT UNSIGNED NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='clinical_summary')=0,
  'ALTER TABLE transfers ADD COLUMN clinical_summary TEXT NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='receiving_contact')=0,
  'ALTER TABLE transfers ADD COLUMN receiving_contact VARCHAR(160) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='transport_mode')=0,
  'ALTER TABLE transfers ADD COLUMN transport_mode VARCHAR(60) NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='include_vitals')=0,
  'ALTER TABLE transfers ADD COLUMN include_vitals TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='include_medications')=0,
  'ALTER TABLE transfers ADD COLUMN include_medications TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='include_labs')=0,
  'ALTER TABLE transfers ADD COLUMN include_labs TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='notify_facility')=0,
  'ALTER TABLE transfers ADD COLUMN notify_facility TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='referring_user_id')=0,
  'ALTER TABLE transfers ADD COLUMN referring_user_id BIGINT UNSIGNED NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='sent_at')=0,
  'ALTER TABLE transfers ADD COLUMN sent_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='accepted_at')=0,
  'ALTER TABLE transfers ADD COLUMN accepted_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='completed_at')=0,
  'ALTER TABLE transfers ADD COLUMN completed_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=@t AND COLUMN_NAME='returned_at')=0,
  'ALTER TABLE transfers ADD COLUMN returned_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @s; EXECUTE s; DEALLOCATE PREPARE s;

-- Expand the status enum so rejected / returned referrals are valid (idempotent).
ALTER TABLE transfers
  MODIFY COLUMN status ENUM(
    'pending','sent','accepted','rejected','completed','cancelled','returned'
  ) NOT NULL DEFAULT 'pending';

-- FK: referring user → users (loose, ON DELETE SET NULL). Wrapped so a re-run
-- does not error if the constraint already exists.
SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
            WHERE CONSTRAINT_SCHEMA = DATABASE()
              AND TABLE_NAME = 'transfers'
              AND CONSTRAINT_NAME = 'fk_tr_referring_user');
SET @sql := IF(@fk = 0,
  'ALTER TABLE transfers ADD CONSTRAINT fk_tr_referring_user FOREIGN KEY (referring_user_id) REFERENCES users(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- FK: driving diagnosis → encounter_diagnoses (ON DELETE SET NULL).
SET @fk2 := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE()
               AND TABLE_NAME = 'transfers'
               AND CONSTRAINT_NAME = 'fk_tr_diagnosis');
SET @sql2 := IF(@fk2 = 0,
  'ALTER TABLE transfers ADD CONSTRAINT fk_tr_diagnosis FOREIGN KEY (diagnosis_id) REFERENCES encounter_diagnoses(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;
