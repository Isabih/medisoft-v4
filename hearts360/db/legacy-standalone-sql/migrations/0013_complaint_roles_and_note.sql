-- 0013 Persist the full complaints assessment: classify each encounter_symptoms
-- row (chief complaint / additional symptom / red flag) and store the visit-level
-- symptom assessment note on the encounter. Guarded for MySQL idempotency.

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encounter_symptoms' AND COLUMN_NAME = 'role');
SET @ddl := IF(@s = 0, "ALTER TABLE encounter_symptoms ADD COLUMN role VARCHAR(20) NULL DEFAULT 'chief' AFTER symptom_id", 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @s := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'encounters' AND COLUMN_NAME = 'symptom_assessment_note');
SET @ddl := IF(@s = 0, 'ALTER TABLE encounters ADD COLUMN symptom_assessment_note TEXT NULL', 'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;
