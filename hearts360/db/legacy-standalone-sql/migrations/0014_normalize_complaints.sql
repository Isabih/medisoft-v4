-- 0014 Normalize the complaints subsystem.
--   1. onset_window lookup replaces free-text encounter_symptoms.onset
--   2. role VARCHAR -> ENUM
--   3. drop redundant is_red_flag (derivable from role) and the dead note column
--   4. split the per-visit assessment (no_complaints_today + symptom_assessment_note)
--      out of encounters into a 1:1 encounter_complaint_assessment table
-- MySQL-safe: guarded against information_schema so it is idempotent.

-- ── 1. Onset lookup vocabulary ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS onset_window (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label      VARCHAR(80) NOT NULL UNIQUE,
  applies_to ENUM('symptom','red_flag','both') NOT NULL DEFAULT 'both',
  sort_order SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT IGNORE INTO onset_window (label, applies_to, sort_order) VALUES
  ('Today','both',1), ('1–3 days','both',2), ('4–7 days','both',3),
  ('1–4 weeks','symptom',4), ('More than 1 month','symptom',5),
  ('Now / today','red_flag',1), ('More than 1 week','red_flag',6), ('Unknown','red_flag',7);

-- ── 2. encounter_symptoms.onset_id (+ backfill from the old text column) ─────
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND COLUMN_NAME='onset_id');
SET @ddl := IF(@s=0, 'ALTER TABLE encounter_symptoms ADD COLUMN onset_id BIGINT UNSIGNED NULL AFTER onset', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Backfill onset_id from the legacy text column while it still exists.
SET @hasOnset := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND COLUMN_NAME='onset');
SET @ddl := IF(@hasOnset>0, 'UPDATE encounter_symptoms es JOIN onset_window ow ON ow.label = es.onset SET es.onset_id = ow.id WHERE es.onset_id IS NULL', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- FK for onset_id.
SET @s := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND CONSTRAINT_NAME='fk_es_onset');
SET @ddl := IF(@s=0, 'ALTER TABLE encounter_symptoms ADD CONSTRAINT fk_es_onset FOREIGN KEY (onset_id) REFERENCES onset_window(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Drop the legacy onset text column.
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND COLUMN_NAME='onset');
SET @ddl := IF(@s>0, 'ALTER TABLE encounter_symptoms DROP COLUMN onset', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ── 3a. role -> ENUM (normalise any stray values first) ──────────────────────
UPDATE encounter_symptoms SET role='chief' WHERE role IS NULL OR role NOT IN ('chief','symptom','red_flag');
ALTER TABLE encounter_symptoms MODIFY COLUMN role ENUM('chief','symptom','red_flag') NOT NULL DEFAULT 'chief';

-- ── 3b. drop redundant is_red_flag (derive from role) and the dead note column ─
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND COLUMN_NAME='is_red_flag');
SET @ddl := IF(@s>0, 'ALTER TABLE encounter_symptoms DROP COLUMN is_red_flag', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounter_symptoms' AND COLUMN_NAME='note');
SET @ddl := IF(@s>0, 'ALTER TABLE encounter_symptoms DROP COLUMN note', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- ── 4. Split assessment into encounter_complaint_assessment (1:1) ────────────
CREATE TABLE IF NOT EXISTS encounter_complaint_assessment (
  encounter_id        BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  no_complaints_today TINYINT(1) NULL DEFAULT NULL,
  assessment_note     TEXT NULL,
  updated_at          TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_eca_enc FOREIGN KEY (encounter_id) REFERENCES encounters(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Migrate existing data (only when the source columns still exist).
SET @hasNote := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounters' AND COLUMN_NAME='symptom_assessment_note');
SET @ddl := IF(@hasNote>0,
  'INSERT IGNORE INTO encounter_complaint_assessment (encounter_id, no_complaints_today, assessment_note)
     SELECT id, no_complaints_today, symptom_assessment_note FROM encounters
     WHERE no_complaints_today IS NOT NULL OR (symptom_assessment_note IS NOT NULL AND symptom_assessment_note <> '''')',
  'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Drop the moved columns from encounters.
SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounters' AND COLUMN_NAME='symptom_assessment_note');
SET @ddl := IF(@s>0, 'ALTER TABLE encounters DROP COLUMN symptom_assessment_note', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='encounters' AND COLUMN_NAME='no_complaints_today');
SET @ddl := IF(@s>0, 'ALTER TABLE encounters DROP COLUMN no_complaints_today', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
